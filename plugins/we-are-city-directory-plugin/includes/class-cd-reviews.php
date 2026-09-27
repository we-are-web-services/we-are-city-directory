<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Star ratings & reviews, built on WordPress's native comment system rather than a
 * separate table — the cd_listing post type already supports comments (moderation,
 * spam handling, threading controls all come for free). Reviews are kept flat (no
 * replies) via reviews.php's own wp_list_comments() call, so every comment on a
 * listing is a genuine top-level review and always carries a rating.
 */
class CD_Reviews {

	const META_KEY = 'cd_rating';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_migrate' ), 5 );
		add_filter( 'comments_template', array( __CLASS__, 'comments_template' ) );
		add_action( 'comment_form_logged_in_after', array( __CLASS__, 'rating_field' ) );
		add_action( 'comment_form_after_fields', array( __CLASS__, 'rating_field' ) );
		add_filter( 'preprocess_comment', array( __CLASS__, 'validate' ) );
		add_action( 'comment_post', array( __CLASS__, 'save_rating' ), 10, 3 );

		add_action( 'wp_insert_comment', array( __CLASS__, 'recalculate_from_comment' ), 10, 2 );
		add_action( 'transition_comment_status', array( __CLASS__, 'on_status_transition' ), 10, 3 );
		// deleted_comment fires after the row is already gone, so the WP_Comment object
		// it passes as the 2nd arg is the only way recalculate_from_comment can still see
		// which post to recalculate — accepted_args must be 2, not the add_action default of 1.
		add_action( 'deleted_comment', array( __CLASS__, 'recalculate_from_comment' ), 10, 2 );
	}

	const TYPES_OPTION = 'cd_reviews_types';

	/**
	 * Per-type switches (Phase 49), set in Settings → Reviews & Ratings: "reviews" (the review
	 * form and the list of reviews) and "ratings" (stars, on the form, the listing, cards, sorting
	 * and the structured data). Both are off unless turned on — the owner wants to avoid friction
	 * from bad reviews, so nothing shows for a type until it's switched on there. A site that had
	 * the old site-wide switch on gets both on for every type, once (maybe_migrate()).
	 *
	 * @return array{reviews:bool, ratings:bool}
	 */
	public static function type_settings( $post_type ) {
		$all = get_option( self::TYPES_OPTION, array() );
		$own = is_array( $all ) && isset( $all[ $post_type ] ) ? (array) $all[ $post_type ] : array();
		return array(
			'reviews' => ! empty( $own['reviews'] ),
			'ratings' => ! empty( $own['reviews'] ) && ! empty( $own['ratings'] ),
		);
	}

	/** Reviews (the form and the list) are on for this type. */
	public static function reviews_on( $post_type ) {
		return $post_type && self::type_settings( $post_type )['reviews'];
	}

	/** Star ratings are on for this type (they need reviews on too). */
	public static function ratings_on( $post_type ) {
		return $post_type && self::type_settings( $post_type )['ratings'];
	}

	/**
	 * Star ratings for a type, or — with no type — whether any type has them on (used where a
	 * setting or sort option is offered site-wide, e.g. a block's "Minimum rating").
	 */
	public static function enabled( $post_type = null ) {
		if ( null !== $post_type ) {
			return self::ratings_on( $post_type );
		}
		foreach ( CD_Directory_Types::all( true ) as $type ) {
			if ( self::ratings_on( $type['post_type'] ) ) {
				return true;
			}
		}
		return false;
	}

	/** The old site-wide switch, carried over once to every type. */
	public static function maybe_migrate() {
		if ( false !== get_option( self::TYPES_OPTION, false ) ) {
			return;
		}
		$on  = (bool) get_option( 'cd_reviews_enabled', 0 );
		$all = array();
		foreach ( CD_Directory_Types::all( false ) as $type ) {
			$all[ $type['post_type'] ] = array( 'reviews' => $on ? 1 : 0, 'ratings' => $on ? 1 : 0 );
		}
		update_option( self::TYPES_OPTION, $all );
	}

	public static function sanitize_types( $value ) {
		$out = array();
		foreach ( CD_Directory_Types::all( false ) as $type ) {
			$row                      = is_array( $value ) && isset( $value[ $type['post_type'] ] ) ? (array) $value[ $type['post_type'] ] : array();
			$out[ $type['post_type'] ] = array(
				'reviews' => empty( $row['reviews'] ) ? 0 : 1,
				'ratings' => empty( $row['ratings'] ) ? 0 : 1,
			);
		}
		return $out;
	}

	public static function comments_template( $template ) {
		if ( ! self::reviews_on( get_post_type() ) || ! CD_Directory_Types::is_registered( get_post_type() ) || ! is_singular() ) {
			return $template;
		}
		return CD_Template_Loader::locate( 'reviews.php', $template );
	}

	/**
	 * Hooked to two different core actions because WP's default comment form only fires
	 * one of them depending on whether the current user is logged in or a guest — both
	 * are wired, each a no-op outside a cd_listing page, and the static guard below
	 * prevents printing twice on a theme where both happen to fire.
	 */
	public static function rating_field() {
		if ( ! self::ratings_on( get_post_type() ) || ! CD_Directory_Types::is_registered( get_post_type() ) ) {
			return;
		}
		// Guard against printing twice if a theme happens to fire both hooks this targets.
		static $printed = false;
		if ( $printed ) {
			return;
		}
		$printed = true;

		include CD_PLUGIN_DIR . 'templates/rating-field.php';
	}

	public static function validate( $commentdata ) {
		if ( ! isset( $commentdata['comment_post_ID'] ) || ! CD_Directory_Types::is_registered( get_post_type( $commentdata['comment_post_ID'] ) ) ) {
			return $commentdata;
		}

		$post_type = get_post_type( $commentdata['comment_post_ID'] );
		if ( ! self::reviews_on( $post_type ) ) {
			wp_die(
				esc_html__( 'Reviews are currently disabled for this directory.', 'city-directory' ),
				esc_html__( 'Review Error', 'city-directory' ),
				array( 'back_link' => true, 'response' => 403 )
			);
		}

		$rating = isset( $_POST[ self::META_KEY ] ) ? (int) $_POST[ self::META_KEY ] : 0;
		if ( self::ratings_on( $post_type ) && ( $rating < 1 || $rating > 5 ) ) {
			wp_die(
				esc_html__( 'Please choose a star rating (1-5) before submitting your review.', 'city-directory' ),
				esc_html__( 'Review Error', 'city-directory' ),
				array( 'back_link' => true, 'response' => 400 )
			);
		}

		$post_id = (int) $commentdata['comment_post_ID'];
		$existing = get_comments(
			array(
				'post_id'     => $post_id,
				'number'      => 1,
				'status'      => 'all',
				'user_id'     => get_current_user_id() ?: 0,
				'author_email' => get_current_user_id() ? '' : ( $commentdata['comment_author_email'] ?? '' ),
			)
		);
		if ( ! empty( $existing ) ) {
			wp_die(
				esc_html__( 'You have already reviewed this listing.', 'city-directory' ),
				esc_html__( 'Review Error', 'city-directory' ),
				array( 'back_link' => true, 'response' => 400 )
			);
		}

		return $commentdata;
	}

	public static function save_rating( $comment_id, $approved, $commentdata ) {
		if ( ! CD_Directory_Types::is_registered( get_post_type( $commentdata['comment_post_ID'] ) ) ) {
			return;
		}
		$rating = isset( $_POST[ self::META_KEY ] ) ? (int) $_POST[ self::META_KEY ] : 0;
		if ( $rating >= 1 && $rating <= 5 && self::ratings_on( get_post_type( $commentdata['comment_post_ID'] ) ) ) {
			add_comment_meta( $comment_id, self::META_KEY, $rating, true );
		}
	}

	public static function on_status_transition( $new_status, $old_status, $comment ) {
		if ( $new_status === $old_status ) {
			return;
		}
		self::recalculate_from_comment( $comment->comment_ID, $comment );
	}

	/**
	 * @param int          $comment_id
	 * @param WP_Comment|null $comment Passed directly by some hooks (deleted_comment,
	 *                                 transition_comment_status) to avoid a lookup of a
	 *                                 row that may already be gone.
	 */
	public static function recalculate_from_comment( $comment_id, $comment = null ) {
		$comment = $comment ?: get_comment( $comment_id );
		if ( ! $comment ) {
			return;
		}
		$post_id = (int) $comment->comment_post_ID;
		if ( ! CD_Directory_Types::is_registered( get_post_type( $post_id ) ) ) {
			return;
		}
		self::recalculate( $post_id );
	}

	public static function recalculate( $post_id ) {
		global $wpdb;

		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT AVG(cm.meta_value + 0) AS avg_rating, COUNT(*) AS cnt
				FROM {$wpdb->comments} c
				INNER JOIN {$wpdb->commentmeta} cm ON cm.comment_id = c.comment_ID AND cm.meta_key = %s
				WHERE c.comment_post_ID = %d AND c.comment_approved = '1'",
				self::META_KEY,
				$post_id
			)
		);

		CD_DB::update_rating( $post_id, $row->avg_rating, (int) $row->cnt );
	}

	public static function rating_for_comment( $comment_id ) {
		$value = get_comment_meta( $comment_id, self::META_KEY, true );
		return $value ? (int) $value : 0;
	}

	/**
	 * wp_list_comments() callback — renders one review flatly (no reply markup, no
	 * nesting), since reviews.php never offers a reply link and every review is a
	 * genuine top-level comment.
	 */
	public static function render_comment( $comment, $args, $depth ) {
		$rating = self::rating_for_comment( $comment->comment_ID );
		?>
		<li id="comment-<?php comment_ID(); ?>" <?php comment_class( 'cd-review' ); ?>>
			<div class="cd-review-header">
				<?php echo get_avatar( $comment, 48 ); ?>
				<div>
					<span class="cd-review-author"><?php comment_author(); ?></span>
					<?php if ( $rating && self::ratings_on( get_post_type( $comment->comment_post_ID ) ) ) : ?>
						<span class="cd-review-stars" aria-hidden="true"><?php echo esc_html( str_repeat( '★', $rating ) . str_repeat( '☆', 5 - $rating ) ); ?></span>
					<?php endif; ?>
					<span class="cd-review-date"><?php echo esc_html( get_comment_date( '', $comment ) ); ?></span>
				</div>
			</div>
			<?php if ( '0' === $comment->comment_approved ) : ?>
				<p class="cd-review-pending"><?php esc_html_e( 'Your review is awaiting moderation.', 'city-directory' ); ?></p>
			<?php endif; ?>
			<div class="cd-review-content"><?php comment_text(); ?></div>
		</li>
		<?php
	}

	/**
	 * Whole-star display only (no half-stars) — simple and accurate enough for a
	 * count-and-average summary; the exact figure is still available via the title attr.
	 */
	public static function stars_html( $avg, $count ) {
		if ( ! $count ) {
			return '<span class="cd-rating cd-rating-empty">' . esc_html__( 'No reviews yet', 'city-directory' ) . '</span>';
		}

		$filled = (int) round( (float) $avg );
		$stars  = str_repeat( '★', max( 0, min( 5, $filled ) ) ) . str_repeat( '☆', 5 - max( 0, min( 5, $filled ) ) );

		return sprintf(
			'<span class="cd-rating" title="%s"><span class="cd-rating-stars" aria-hidden="true">%s</span> <span class="cd-rating-count">%s</span></span>',
			esc_attr( sprintf( __( '%1$s out of 5', 'city-directory' ), number_format_i18n( (float) $avg, 1 ) ) ),
			esc_html( $stars ),
			esc_html(
				sprintf(
					/* translators: %d: number of reviews */
					_n( '(%d review)', '(%d reviews)', $count, 'city-directory' ),
					$count
				)
			)
		);
	}
}

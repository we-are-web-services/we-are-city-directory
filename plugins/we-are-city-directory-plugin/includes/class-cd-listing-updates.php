<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Listing updates (Phase 71): a user who owns a listing can post short updates from that listing's
 * page, much like a page post on Facebook, and pick a category (news, employee spotlight, sale...).
 * An update is an item of the Posts type (`cd_post`) whose post_parent is the listing. It shows on
 * that listing's page and in the Posts list.
 *
 * - Login and a verified email are required. Only the listing's owner can post to it; an
 *   administrator can post to any listing (or to none, from the dashboard, for site-wide news).
 * - A user's update waits for approval (status pending). An administrator's update is published.
 * - Each package has "Posts per week" (CD_Packages::post_limit_reached); the listing's package
 *   decides. Administrators are never limited.
 */
class CD_Listing_Updates {

	/** The Posts type's post type. */
	const POST_TYPE = 'cd_post';

	const ACTION = 'cd_submit_update';

	public static function init() {
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle_submit' ) );
		add_action( 'admin_post_nopriv_' . self::ACTION, array( __CLASS__, 'handle_submit' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_metabox' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( __CLASS__, 'save_metabox' ), 10, 2 );
	}

	/* ------------------------------------------------------------------ who can post where */

	/** Listing types an update can be posted from (every directory type except Posts itself). */
	public static function parent_post_types() {
		$types = array();
		foreach ( CD_Directory_Types::all( true ) as $type ) {
			if ( self::POST_TYPE !== $type['post_type'] ) {
				$types[] = $type['post_type'];
			}
		}
		return $types;
	}

	/** True when $user_id may post an update on $listing (published, not a Post, and theirs unless admin). */
	public static function can_post_to( $user_id, $listing ) {
		if ( ! $user_id || ! $listing instanceof WP_Post || 'publish' !== $listing->post_status ) {
			return false;
		}
		if ( ! in_array( $listing->post_type, self::parent_post_types(), true ) ) {
			return false;
		}
		return user_can( $user_id, 'manage_options' ) || (int) $listing->post_author === (int) $user_id;
	}

	/** Published listings the user can post from. */
	public static function listings_for_user( $user_id ) {
		$args = array(
			'post_type'      => self::parent_post_types(),
			'post_status'    => 'publish',
			'posts_per_page' => 200,
			'orderby'        => 'title',
			'order'          => 'ASC',
		);
		if ( ! user_can( $user_id, 'manage_options' ) ) {
			$args['author'] = (int) $user_id;
		}
		return get_posts( $args );
	}

	/* ------------------------------------------------------------------ submitting */

	public static function handle_submit() {
		$listing_id = (int) ( $_POST['cd_listing_id'] ?? 0 );
		$listing    = $listing_id ? get_post( $listing_id ) : null;
		// An administrator may post with no listing (site-wide news) from the Add Post page.
		$site_wide  = ! $listing_id && current_user_can( 'manage_options' );
		$back       = $listing ? get_permalink( $listing ) : ( $site_wide && wp_get_referer() ? wp_get_referer() : home_url( '/' ) );

		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( wp_login_url( $back ) );
			exit;
		}
		if ( ! isset( $_POST['cd_update_nonce'] ) || ! wp_verify_nonce( $_POST['cd_update_nonce'], 'cd_submit_update' ) ) {
			wp_die( esc_html__( 'The form expired. Please go back, reload the page and try again.', 'city-directory' ), '', array( 'response' => 403, 'back_link' => true ) );
		}

		$user_id = get_current_user_id();
		if ( ! CD_Email_Verification::is_verified( $user_id ) ) {
			wp_safe_redirect( add_query_arg( 'cd_update', 'verify', $back ) . '#cd-updates' );
			exit;
		}
		if ( ! $site_wide && ! self::can_post_to( $user_id, $listing ) ) {
			wp_die( esc_html__( 'You can only create posts on your own published listings.', 'city-directory' ), '', array( 'response' => 403, 'back_link' => true ) );
		}

		$title = sanitize_text_field( wp_unslash( $_POST['cd_update_title'] ?? '' ) );
		$body  = wp_kses_post( wp_unslash( $_POST['cd_update_body'] ?? '' ) );
		$cat   = (int) ( $_POST['cd_update_category'] ?? 0 );
		$tax   = CD_Directory_Types::category_tax( self::POST_TYPE );
		if ( '' === $title || '' === trim( wp_strip_all_tags( $body ) ) || ! $cat || ! term_exists( $cat, $tax ) || ! in_array( $cat, wp_list_pluck( self::category_choices(), 'term_id' ), true ) ) {
			wp_safe_redirect( add_query_arg( 'cd_update', 'error', $back ) . '#cd-updates' );
			exit;
		}

		$is_admin = user_can( $user_id, 'manage_options' );
		$package  = $listing ? CD_Subscriptions::get_package_for_listing( $listing->ID ) : null;
		if ( ! $is_admin && $package && CD_Packages::post_limit_reached( $user_id, $package ) ) {
			wp_safe_redirect( add_query_arg( 'cd_update', 'limit', $back ) . '#cd-updates' );
			exit;
		}

		// A user's update always waits for approval; an administrator's goes live. Filterable.
		$status = apply_filters( 'cd_update_status', $is_admin ? 'publish' : 'pending', $listing, $user_id );

		$post_id = wp_insert_post(
			array(
				'post_type'    => self::POST_TYPE,
				'post_title'   => $title,
				'post_content' => $body,
				'post_status'  => $status,
				'post_author'  => $user_id,
				'post_parent'  => $listing ? $listing->ID : 0,
			),
			true
		);
		if ( is_wp_error( $post_id ) ) {
			wp_safe_redirect( add_query_arg( 'cd_update', 'error', $back ) . '#cd-updates' );
			exit;
		}
		wp_set_object_terms( $post_id, array( $cat ), $tax );

		wp_safe_redirect( add_query_arg( 'cd_update', 'publish' === $status ? 'live' : 'pending', $back ) . '#cd-updates' );
		exit;
	}

	/* ------------------------------------------------------------------ showing them */

	/** Published updates posted from a listing, newest first. */
	public static function updates_for( $listing_id, $limit = 10 ) {
		return get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'post_parent'    => (int) $listing_id,
				'posts_per_page' => (int) $limit,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);
	}

	/** The "Updates" section on a listing page: the posting form (when allowed) and the list. */
	public static function render_section( $listing_id ) {
		$listing = get_post( $listing_id );
		if ( ! $listing || ! in_array( $listing->post_type, self::parent_post_types(), true ) ) {
			return '';
		}
		$updates  = self::updates_for( $listing_id );
		$can_post = self::can_post_to( get_current_user_id(), $listing );
		$message  = self::message_for( sanitize_key( wp_unslash( $_GET['cd_update'] ?? '' ) ) );
		if ( ! $updates && ! $can_post && ! $message ) {
			return '';
		}

		ob_start();
		echo '<section class="cd-updates" id="cd-updates">';
		printf( '<h3 class="cd-updates-heading">%s</h3>', esc_html( $can_post ? __( 'Create Post', 'city-directory' ) : __( 'Posts', 'city-directory' ) ) );
		if ( $message ) {
			printf( '<p class="cd-notice cd-updates-message" role="status">%s</p>', esc_html( $message ) );
		}
		if ( $can_post ) {
			printf( '<p class="cd-updates-intro">%s</p>', esc_html( self::intro_text() ) );
			echo self::render_form( $listing ); // phpcs:ignore -- escaped inside render_form().
			if ( $updates ) {
				printf( '<h4 class="cd-updates-subheading">%s</h4>', esc_html__( 'Recent Posts', 'city-directory' ) );
			}
		}
		foreach ( $updates as $update ) {
			$terms = get_the_terms( $update->ID, CD_Directory_Types::category_tax( self::POST_TYPE ) );
			echo '<article class="cd-update">';
			if ( $terms && ! is_wp_error( $terms ) ) {
				printf( '<span class="cd-update-category">%s</span> ', esc_html( $terms[0]->name ) );
			}
			printf( '<time class="cd-update-date" datetime="%s">%s</time>', esc_attr( get_the_date( 'c', $update ) ), esc_html( get_the_date( '', $update ) ) );
			printf( '<h4 class="cd-update-title"><a href="%s">%s</a></h4>', esc_url( get_permalink( $update ) ), esc_html( get_the_title( $update ) ) );
			echo '<div class="cd-update-body">' . wp_kses_post( wpautop( $update->post_content ) ) . '</div>';
			echo '</article>';
		}
		echo '</section>';
		return ob_get_clean();
	}

	/**
	 * The categories the current user can pick on a post (Phase 122): never Uncategorized, and the
	 * ones marked Administrators Only only for an administrator.
	 *
	 * @return WP_Term[]
	 */
	public static function category_choices() {
		$terms = get_terms( array( 'taxonomy' => CD_Directory_Types::category_tax( self::POST_TYPE ), 'hide_empty' => false ) );
		if ( is_wp_error( $terms ) || ! $terms ) {
			return array();
		}
		$is_admin      = current_user_can( 'manage_options' );
		$choices  = array();
		foreach ( $terms as $term ) {
			// Matched by slug or name (not through CD_Listing_Form::uncategorized_term_id(), which would make one).
			if ( 0 === strpos( $term->slug, 'uncategorized' ) || 'uncategorized' === strtolower( $term->name ) ) {
				continue;
			}
			if ( ! $is_admin && CD_Category_Meta::admin_only( $term->term_id ) ) {
				continue;
			}
			$choices[] = $term;
		}
		return $choices;
	}

	/** What Create Post does, in plain words, for the listing owner (or administrator) looking at the form. */
	public static function intro_text() {
		$text = __( 'Share news with the people who visit your listing: a sale, an event, a new hire, a thank-you. Choose a category, add a title and your message. Your post shows on this listing\'s page and in the site\'s Posts.', 'city-directory' );
		if ( current_user_can( 'manage_options' ) ) {
			return $text . ' ' . __( 'Posts you create go live right away, with no weekly limit.', 'city-directory' );
		}
		return $text . ' ' . __( 'Posts are reviewed before they appear, and your package may limit how many you can create each week.', 'city-directory' );
	}

	protected static function message_for( $code ) {
		$messages = array(
			'pending' => __( 'Thanks! Your post has been submitted and is awaiting approval.', 'city-directory' ),
			'live'    => __( 'Your post is published.', 'city-directory' ),
			'limit'   => __( 'You have reached the number of posts your plan allows per week. Please try again later.', 'city-directory' ),
			'error'   => __( 'Your post was not saved. Please add a title, some text and a category.', 'city-directory' ),
			'verify'  => __( 'Please verify your email address before creating a post.', 'city-directory' ),
		);
		return $messages[ $code ] ?? '';
	}

	/**
	 * The posting form. On a listing page $listing is that listing. On the Add Post page (administrators
	 * only) $listing is null and $listings fills a "Posted from" picker whose first choice is no
	 * listing, for site-wide news.
	 */
	protected static function render_form( $listing, array $listings = array() ) {
		$cats = self::category_choices();
		if ( ! $cats ) {
			return '';
		}
		ob_start();
		?>
		<form class="cd-update-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>" />
			<?php wp_nonce_field( 'cd_submit_update', 'cd_update_nonce' ); ?>
			<?php if ( $listing ) : ?>
				<input type="hidden" name="cd_listing_id" value="<?php echo esc_attr( $listing->ID ); ?>" />
			<?php else : ?>
				<p>
					<label for="cd-update-listing"><?php esc_html_e( 'Posted From', 'city-directory' ); ?></label><br />
					<select id="cd-update-listing" name="cd_listing_id">
						<option value="0"><?php esc_html_e( 'None (site-wide post)', 'city-directory' ); ?></option>
						<?php foreach ( $listings as $item ) : ?>
							<option value="<?php echo esc_attr( $item->ID ); ?>"><?php echo esc_html( get_the_title( $item ) ); ?></option>
						<?php endforeach; ?>
					</select><br />
					<span class="description"><?php esc_html_e( 'The post shows on that listing\'s page. Leave on None for news that belongs to the whole site.', 'city-directory' ); ?></span>
				</p>
			<?php endif; ?>
			<p>
				<label for="cd-update-category"><?php esc_html_e( 'Category', 'city-directory' ); ?></label><br />
				<select id="cd-update-category" name="cd_update_category" required>
					<?php foreach ( $cats as $cat ) : ?>
						<option value="<?php echo esc_attr( $cat->term_id ); ?>"><?php echo esc_html( $cat->name ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<p>
				<label for="cd-update-title"><?php esc_html_e( 'Title', 'city-directory' ); ?></label><br />
				<input type="text" id="cd-update-title" name="cd_update_title" maxlength="150" required />
			</p>
			<p>
				<label for="cd-update-body"><?php esc_html_e( 'What would you like to share?', 'city-directory' ); ?></label><br />
				<textarea id="cd-update-body" name="cd_update_body" rows="4" required></textarea>
			</p>
			<p><button type="submit" class="cd-button"><?php esc_html_e( 'Create Post', 'city-directory' ); ?></button>
			<?php if ( ! current_user_can( 'manage_options' ) ) : ?>
				<span class="cd-update-note"><?php esc_html_e( 'Posts are reviewed before they appear.', 'city-directory' ); ?></span>
			<?php endif; ?></p>
		</form>
		<?php
		return ob_get_clean();
	}

	/**
	 * The Add Post page for an administrator (Phase 120): the same short form as a listing's own
	 * "Create Post" box (category, title, text), plus a "Posted From" picker. A post is not a
	 * listing: no package, no address or map pin, and one category only.
	 */
	public static function render_add_post_form() {
		$message = self::message_for( sanitize_key( wp_unslash( $_GET['cd_update'] ?? '' ) ) );
		$form    = self::render_form( null, self::listings_for_user( get_current_user_id() ) );
		$out     = '<div class="cd-add-post">';
		if ( $message ) {
			$out .= sprintf( '<p class="cd-notice cd-updates-message" role="status">%s</p>', esc_html( $message ) );
		}
		$out .= '' !== $form ? $form : '<p>' . esc_html__( 'Add at least one Posts category (Listings > Posts > Categories) before posting.', 'city-directory' ) . '</p>';
		return $out . '</div>';
	}

	/** Shown on the Add Post page (to anyone but an administrator) in place of the old form. */
	public static function render_add_post_notice() {
		ob_start();
		echo '<div class="cd-add-post-notice">';
		echo '<p>' . esc_html__( 'Posts are created from your own listing. Open one of your listings and use "Create Post" there.', 'city-directory' ) . '</p>';
		$listings = self::listings_for_user( get_current_user_id() );
		if ( $listings ) {
			echo '<ul>';
			foreach ( $listings as $listing ) {
				printf( '<li><a href="%s#cd-updates">%s</a></li>', esc_url( get_permalink( $listing ) ), esc_html( get_the_title( $listing ) ) );
			}
			echo '</ul>';
		} else {
			echo '<p>' . esc_html__( 'You do not have a published listing yet. Once one of your listings is published you can create posts from it.', 'city-directory' ) . '</p>';
		}
		echo '</div>';
		return ob_get_clean();
	}

	/* ------------------------------------------------------------------ admin screen */

	public static function add_metabox() {
		add_meta_box( 'cd_update_listing', __( 'Posted from listing', 'city-directory' ), array( __CLASS__, 'render_metabox' ), self::POST_TYPE, 'side' );
	}

	public static function render_metabox( $post ) {
		$listings = get_posts(
			array(
				'post_type'      => self::parent_post_types(),
				'post_status'    => 'publish',
				'posts_per_page' => 500,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
		wp_nonce_field( 'cd_save_update_listing', 'cd_update_listing_nonce' );
		echo '<select name="cd_update_listing" style="width:100%"><option value="0">' . esc_html__( 'None (site-wide post)', 'city-directory' ) . '</option>';
		foreach ( $listings as $listing ) {
			printf( '<option value="%d" %s>%s</option>', (int) $listing->ID, selected( (int) $post->post_parent, (int) $listing->ID, false ), esc_html( get_the_title( $listing ) ) );
		}
		echo '</select><p class="description">' . esc_html__( 'The post shows on that listing\'s page. Leave on None for news that belongs to the whole site.', 'city-directory' ) . '</p>';
	}

	public static function save_metabox( $post_id, $post ) {
		if ( ! isset( $_POST['cd_update_listing_nonce'] ) || ! wp_verify_nonce( $_POST['cd_update_listing_nonce'], 'cd_save_update_listing' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$parent = (int) ( $_POST['cd_update_listing'] ?? 0 );
		if ( $parent && ! in_array( get_post_type( $parent ), self::parent_post_types(), true ) ) {
			return;
		}
		if ( (int) $post->post_parent !== $parent ) {
			global $wpdb;
			$wpdb->update( $wpdb->posts, array( 'post_parent' => $parent ), array( 'ID' => (int) $post_id ) );
			clean_post_cache( $post_id );
		}
	}
}

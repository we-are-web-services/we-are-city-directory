<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Auto-posts a listing to a Facebook Page the moment it's first published — one Page per site
 * (matching this plugin's single-city-per-install scope), opt-in per directory type. Same
 * no-SDK/no-Composer wp_remote_* convention as CD_Stripe; the Page Access Token is entered
 * manually in Settings rather than through an OAuth "Connect" flow (see CD_Admin_Settings'
 * Facebook section) — this plugin has no public HTTPS callback URL to build one against, and a
 * manually-generated long-lived Page Access Token needs no Facebook App Review for a Page the
 * site owner already administers.
 */
class CD_Facebook {

	const API_BASE = 'https://graph.facebook.com/v19.0';

	/**
	 * Post meta set on every listing the CSV and Google Places imports create. Imported listings
	 * are never auto-posted — not when inserted, and not when an imported draft is published later
	 * (one at a time or via the Places Import History bulk-publish) — so importing a whole city
	 * can't flood the Page with hundreds of posts. Set through wp_insert_post()'s meta_input, which
	 * WordPress saves before it fires transition_post_status, so it's already there for the check.
	 */
	const IMPORTED_META = '_cd_imported';

	/** Post meta holding the last failed attempt's message and time, shown on the listing's edit screen. */
	const ERROR_META = '_cd_facebook_error';

	const REPOST_ACTION = 'cd_facebook_repost';

	public static function init() {
		add_action( 'transition_post_status', array( __CLASS__, 'maybe_post_on_publish' ), 10, 3 );
		add_action( 'wp_ajax_' . self::REPOST_ACTION, array( __CLASS__, 'ajax_repost' ) );
		add_action( 'post_submitbox_start', array( __CLASS__, 'render_publish_box_button' ) );
	}

	/**
	 * The "Post to Facebook again" / "Post to Facebook now" button, in the Publish box at the bottom
	 * (the same place as other "Duplicate This" style links). Administrators only, only on a published
	 * listing of a type with Facebook auto-post switched on; the server checks again in ajax_repost().
	 */
	public static function render_publish_box_button( $post = null ) {
		$post = $post instanceof WP_Post ? $post : get_post();
		if ( ! $post || 'publish' !== $post->post_status || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$type = CD_Directory_Types::get( $post->post_type );
		if ( ! $type || empty( $type['facebook_autopost'] ) ) {
			return;
		}
		global $wpdb;
		$table  = CD_DB::table_name( $post->post_type );
		$posted = (bool) $wpdb->get_var( $wpdb->prepare( "SELECT facebook_post_id FROM {$table} WHERE listing_id = %d", $post->ID ) ); // phpcs:ignore -- $table is derived from a registered post_type.
		?>
		<div class="cd-facebook-publish-action">
			<button type="button" class="button cd-facebook-repost-button" data-post="<?php echo esc_attr( $post->ID ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( self::REPOST_ACTION ) ); ?>" data-posted="<?php echo $posted ? '1' : '0'; ?>">
				<?php echo $posted ? esc_html__( 'Post to Facebook again', 'city-directory' ) : esc_html__( 'Post to Facebook now', 'city-directory' ); ?>
			</button>
			<span class="cd-facebook-repost-message" role="status"></span>
		</div>
		<?php
	}

	/**
	 * "Post to Facebook again" / "Post to Facebook now" on the listing's edit screen. Administrators
	 * only (manage_options) and only for a published listing. Posts straight away, whether or not the
	 * listing has posted before and even for an imported one (an administrator choosing it is the
	 * point); the earlier Facebook post stays on the Page and the listing now points at the new one.
	 */
	public static function ajax_repost() {
		check_ajax_referer( self::REPOST_ACTION, 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Only an administrator can post to Facebook from here.', 'city-directory' ) ), 403 );
		}
		$post = get_post( absint( $_POST['post_id'] ?? 0 ) );
		if ( ! $post || ! CD_Directory_Types::is_registered( $post->post_type ) ) {
			wp_send_json_error( array( 'message' => __( 'That listing was not found.', 'city-directory' ) ), 404 );
		}
		if ( 'publish' !== $post->post_status ) {
			wp_send_json_error( array( 'message' => __( 'Publish the listing first; Facebook needs its public address.', 'city-directory' ) ), 400 );
		}
		if ( ! self::is_configured() ) {
			wp_send_json_error( array( 'message' => __( 'Add the Facebook Page ID and Page Access Token in Settings first.', 'city-directory' ) ), 400 );
		}
		$result = self::publish_listing( $post );
		if ( is_wp_error( $result ) ) {
			/* translators: %s: Facebook's own error message */
			wp_send_json_error( array( 'message' => sprintf( __( 'Facebook refused the post: %s', 'city-directory' ), $result->get_error_message() ) ), 502 );
		}
		global $wpdb;
		$table = CD_DB::table_name( $post->post_type );
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT facebook_post_id, facebook_posted_at FROM {$table} WHERE listing_id = %d", $post->ID ), ARRAY_A ); // phpcs:ignore -- $table is derived from a registered post_type.
		wp_send_json_success(
			array(
				'message' => __( 'Posted to Facebook.', 'city-directory' ),
				'date'    => mysql2date( get_option( 'date_format' ), $row['facebook_posted_at'] ?? current_time( 'mysql' ) ),
				'url'     => ! empty( $row['facebook_post_id'] ) ? 'https://www.facebook.com/' . rawurlencode( $row['facebook_post_id'] ) : '',
			)
		);
	}

	public static function page_id() {
		return get_option( 'cd_facebook_page_id', '' );
	}

	public static function access_token() {
		return get_option( 'cd_facebook_page_access_token', '' );
	}

	public static function is_configured() {
		return '' !== self::page_id() && '' !== self::access_token();
	}

	/**
	 * Fires on every real status transition, not on every save while already published (unlike
	 * save_post, which fires regardless of whether the status actually changed) — that alone
	 * still wouldn't stop a listing from posting twice if it's ever unpublished and republished,
	 * so the real once-only guard is the existing facebook_post_id check. A second post is made
	 * only by an administrator, with the "Post to Facebook again" button on the listing's edit screen.
	 */
	public static function maybe_post_on_publish( $new_status, $old_status, $post ) {
		if ( 'publish' !== $new_status || 'publish' === $old_status ) {
			return;
		}
		if ( ! self::is_configured() ) {
			return;
		}

		$type = CD_Directory_Types::get( $post->post_type );
		if ( ! $type || empty( $type['facebook_autopost'] ) ) {
			return;
		}
		if ( get_post_meta( $post->ID, self::IMPORTED_META, true ) ) {
			return;
		}

		// Not posted yet: the public Add form and the editors attach the Featured Image just after
		// the status changes, so posting here would find no photo and fall back to a plain link post
		// (Facebook then shows the site's logo). Wait until the whole save has finished.
		self::$queue[ $post->ID ] = true;
		if ( ! self::$queue_hooked ) {
			self::$queue_hooked = true;
			add_action( 'shutdown', array( __CLASS__, 'process_queue' ) );
		}
	}

	/** Listings waiting for the end of the request, by ID. */
	protected static $queue = array();

	protected static $queue_hooked = false;

	/**
	 * Runs once the request is finished (shutdown): by now the listing's Featured Image and details
	 * are saved. Rechecks everything the status change checked, on the listing as it is now.
	 */
	public static function process_queue() {
		$ids         = self::$queue;
		self::$queue = array();
		foreach ( array_keys( $ids ) as $id ) {
			$post = get_post( $id );
			if ( ! $post || 'publish' !== $post->post_status ) {
				continue;
			}
			global $wpdb;
			$table   = CD_DB::table_name( $post->post_type );
			$already = $wpdb->get_var( $wpdb->prepare( "SELECT facebook_post_id FROM {$table} WHERE listing_id = %d", $post->ID ) ); // phpcs:ignore -- $table is derived from a registered post_type, not request input.
			if ( $already ) {
				continue;
			}
			self::publish_listing( $post );
		}
	}

	/**
	 * Keeps Facebook's own message (never the token) so the listing's edit screen can show why
	 * the post did not go out, instead of the same "not yet posted" line a waiting listing gets.
	 */
	protected static function remember_error( $post_id, $message ) {
		update_post_meta(
			$post_id,
			self::ERROR_META,
			array(
				'message' => sanitize_text_field( (string) $message ),
				'time'    => current_time( 'mysql' ),
			)
		);
	}

	/**
	 * Posts a photo (with the listing's own permalink in the caption) when the listing has a
	 * featured image, since this site has no Open Graph tags anywhere for Facebook's own link
	 * scraper to build a preview card from — falls back to a plain link post otherwise. Never
	 * lets a Facebook failure block the actual publish: any error is logged and swallowed (it is also
	 * returned as a WP_Error, for the admin button), and
	 * the listing simply keeps showing "not yet posted" (see CD_Metabox) as the visible signal.
	 */
	public static function publish_listing( WP_Post $post ) {
		$message = self::build_message( $post );
		$image_url = has_post_thumbnail( $post ) ? wp_get_attachment_image_url( get_post_thumbnail_id( $post ), 'full' ) : '';

		// The Featured Image with the listing title across it (Settings > Facebook); the plain
		// Featured Image is used when that is switched off or cannot be drawn.
		if ( $image_url && CD_Facebook_Image::is_enabled() ) {
			$titled    = CD_Facebook_Image::build( $post );
			$image_url = $titled ? $titled : $image_url;
		}

		if ( $image_url ) {
			$result = self::request(
				self::page_id() . '/photos',
				array(
					'url'     => $image_url,
					'caption' => $message,
				)
			);
		} else {
			$result = self::request(
				self::page_id() . '/feed',
				array(
					'message' => $message,
					'link'    => get_permalink( $post ),
				)
			);
		}

		if ( is_wp_error( $result ) ) {
			error_log( 'City Directory: Facebook auto-post failed for listing #' . $post->ID . ': ' . $result->get_error_message() ); // phpcs:ignore -- deliberate diagnostic logging for a background/non-fatal failure, matching this plugin's other best-effort integrations.
			self::remember_error( $post->ID, $result->get_error_message() );
			return $result;
		}

		$facebook_post_id = $result['post_id'] ?? $result['id'] ?? '';
		if ( '' === $facebook_post_id ) {
			self::remember_error( $post->ID, __( 'Facebook answered without a post ID.', 'city-directory' ) );
			return new WP_Error( 'cd_facebook_no_id', __( 'Facebook answered without a post ID.', 'city-directory' ) );
		}
		delete_post_meta( $post->ID, self::ERROR_META );

		// A brand-new listing published on its very first save (a no-moderation front-end
		// submission, or the block editor's first "Publish", which saves the Listing Details box
		// in a separate request just after) has no details row yet at this point, so a plain
		// UPDATE would match nothing: the post ID would be lost, the edit screen would say "Not
		// yet posted", and the once-only guard above would re-post it if it were ever republished.
		// Create the row instead; CD_DB::save_details() then finds it and updates it without
		// touching these two columns.
		global $wpdb;
		$table = CD_DB::table_name( $post->post_type );
		$data  = array(
			'facebook_post_id'   => $facebook_post_id,
			'facebook_posted_at' => current_time( 'mysql' ),
		);
		$has_row = $wpdb->get_var( $wpdb->prepare( "SELECT listing_id FROM {$table} WHERE listing_id = %d", $post->ID ) ); // phpcs:ignore -- $table is derived from a registered post_type.
		if ( $has_row ) {
			$wpdb->update( $table, $data, array( 'listing_id' => $post->ID ) );
		} else {
			$wpdb->insert( $table, $data + array( 'listing_id' => $post->ID, 'created_at' => current_time( 'mysql' ), 'updated_at' => current_time( 'mysql' ) ) );
		}
		return true;
	}

	/**
	 * Facebook shows plain text only, so HTML entities (&hellip;, &amp;, &nbsp;, &#8217;) are turned
	 * into the characters they stand for. WordPress stores some of them in titles and adds &hellip;
	 * when it shortens text; left alone they appear on the Page as typed.
	 */
	protected static function plain( $text ) {
		$text = html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		return trim( preg_replace( '/[ \t\x{00A0}]+/u', ' ', $text ) );
	}

	protected static function build_message( WP_Post $post ) {
		$excerpt = has_excerpt( $post ) ? $post->post_excerpt : wp_trim_words( wp_strip_all_tags( $post->post_content ), 40, '…' );
		/* translators: 1: directory type's singular name, e.g. "Business"; 2: the site's name, e.g. "We Are Goliad TX" */
		$intro   = sprintf( __( 'There\'s a New %1$s on %2$s!', 'city-directory' ), CD_Directory_Types::singular_name( $post ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) );
		$parts   = array_filter( array( $intro, self::plain( $post->post_title ), self::plain( $excerpt ), get_permalink( $post ) ) );
		return implode( "\n\n", $parts );
	}

	/**
	 * @return array|WP_Error Decoded JSON body on success.
	 */
	protected static function request( $path, array $params ) {
		$params['access_token'] = self::access_token();

		$response = wp_remote_post(
			self::API_BASE . '/' . ltrim( $path, '/' ),
			array(
				'timeout' => 15,
				'body'    => $params,
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( $code < 200 || $code >= 300 ) {
			$message = $body['error']['message'] ?? __( 'Unknown Facebook error.', 'city-directory' );
			return new WP_Error( 'cd_facebook_api_error', $message, array( 'status' => $code, 'facebook_error' => $body['error'] ?? null ) );
		}

		return $body;
	}
}

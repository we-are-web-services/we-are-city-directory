<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Submitting a listing has always required an account (2026-09-08: guest free-listing
 * submission was removed entirely) — every listing has a real owner from the moment it
 * exists. A visitor with no account registers first, verifies their email, then comes back
 * and submits — two separate steps rather than one combined flow, deliberately: this reuses
 * the plain account-verification email/gate that already existed, instead of needing a new
 * "hold this listing until its owner verifies" mechanism. See CD_Claims for the one remaining
 * path that can still produce an unowned listing (an admin adding one before its real owner
 * signs up) and CD_Listing_Editor for editing an existing one afterward.
 */
class CD_Submission_Form {

	const NONCE_ACTION = 'cd_submit_listing';
	const NONCE_FIELD  = 'cd_submit_listing_nonce';

	const REGISTER_NONCE_ACTION = 'cd_register_to_submit';
	const REGISTER_NONCE_FIELD  = 'cd_register_nonce';

	public static function init() {
		add_shortcode( 'cd_submit_listing', array( __CLASS__, 'render_form' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_submission' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_registration' ) );
	}

	public static function render_form( $atts ) {
		$checkout = CD_Checkout::maybe_render_checkout();
		if ( null !== $checkout ) {
			return $checkout;
		}

		$edit = CD_Listing_Editor::maybe_render_edit();
		if ( null !== $edit ) {
			return $edit;
		}

		if ( ! is_user_logged_in() ) {
			ob_start();
			include CD_PLUGIN_DIR . 'templates/content-register-form.php';
			return ob_get_clean();
		}

		if ( ! CD_Email_Verification::is_verified( get_current_user_id() ) ) {
			ob_start();
			include CD_PLUGIN_DIR . 'templates/content-verification-required.php';
			return ob_get_clean();
		}

		$atts      = shortcode_atts( array( 'post_type' => '' ), (array) $atts );
		$post_type = $atts['post_type'] && CD_Directory_Types::get( $atts['post_type'] )
			? $atts['post_type']
			: CD_Directory_Types::default_post_type();
		$type      = CD_Directory_Types::get( $post_type );

		if ( CD_Listing_Updates::POST_TYPE === $post_type ) {
			return current_user_can( 'manage_options' ) ? CD_Listing_Updates::render_add_post_form() : CD_Listing_Updates::render_add_post_notice();
		}

		if ( ! CD_Directory_Types::can_add( $post_type ) ) {
			/* translators: %s: plural type name, e.g. "Points of Interest" */
			return '<p class="cd-notice">' . esc_html( sprintf( __( 'Only administrators can add %s on this site.', 'city-directory' ), $type['name_plural'] ) ) . '</p>';
		}

		$categories    = get_terms( array( 'taxonomy' => CD_Directory_Types::category_tax( $post_type ), 'hide_empty' => false ) );
		$custom_fields = CD_Custom_Fields::for_type( $post_type );
		$packages      = CD_Packages::for_type( $post_type );
		$message       = null;

		if ( isset( $_GET['cd_submitted'] ) ) {
			if ( '1' === $_GET['cd_submitted'] ) {
				$message = __( 'Thanks! Your listing has been submitted and is awaiting review.', 'city-directory' );
			} elseif ( 'location' === ( $_GET['cd_error'] ?? '' ) ) {
				/* translators: %s: semicolon-separated list of accepted cities, e.g. "Goliad, TX; Berclair, TX" */
				$message = sprintf( __( 'That address isn\'t in a city this website covers. Accepted: %s.', 'city-directory' ), CD_Locations::allowed_locations_label() );
			} else {
				$message = __( 'There was a problem submitting your listing. Please check the form — a package selection is required.', 'city-directory' );
			}
		}

		ob_start();
		include CD_PLUGIN_DIR . 'templates/content-submission-form.php';
		return ob_get_clean();
	}

	/**
	 * Registering here doesn't log the visitor straight into a completed submission — see this
	 * file's own doc-comment for why that's deliberate. It just creates the account and sends
	 * them back to find the "please verify" message instead of the form.
	 */
	public static function handle_registration() {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! isset( $_POST[ self::REGISTER_NONCE_FIELD ] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( $_POST[ self::REGISTER_NONCE_FIELD ], self::REGISTER_NONCE_ACTION ) ) {
			wp_die( esc_html__( 'Security check failed. Please go back and try again.', 'city-directory' ), '', array( 'response' => 400 ) );
		}

		// Bot checks (Phase 113): the timing token, then reCAPTCHA when the site has keys, then a
		// per-visitor hourly limit.
		$guard = CD_Form_Guard::check();
		if ( is_wp_error( $guard ) ) {
			wp_die( esc_html( $guard->get_error_message() ), '', array( 'response' => 400, 'back_link' => true ) );
		}

		$recaptcha = CD_Recaptcha::verify_request( 'register' );
		if ( is_wp_error( $recaptcha ) ) {
			wp_die( esc_html( $recaptcha->get_error_message() ), '', array( 'response' => 400, 'back_link' => true ) );
		}
		$turnstile = CD_Turnstile::verify_request( 'register' );
		if ( is_wp_error( $turnstile ) ) {
			wp_die( esc_html( $turnstile->get_error_message() ), '', array( 'response' => 400, 'back_link' => true ) );
		}
		if ( CD_Form_Guard::over_limit() ) {
			wp_die( esc_html( CD_Form_Guard::limit_message() ), '', array( 'response' => 429, 'back_link' => true ) );
		}

		$user_id = CD_Email_Verification::register_account(
			sanitize_text_field( wp_unslash( $_POST['cd_register_name'] ?? '' ) ),
			sanitize_email( wp_unslash( $_POST['cd_register_email'] ?? '' ) ),
			(string) ( $_POST['cd_register_password'] ?? '' )
		);

		if ( is_wp_error( $user_id ) ) {
			wp_die( esc_html( $user_id->get_error_message() ), '', array( 'response' => 400, 'back_link' => true ) );
		}

		CD_Form_Guard::record();
		wp_set_current_user( $user_id );
		wp_set_auth_cookie( $user_id );

		wp_safe_redirect( add_query_arg( 'cd_registered', '1', wp_get_referer() ) );
		exit;
	}

	public static function handle_submission() {
		if ( 'POST' !== $_SERVER['REQUEST_METHOD'] || ! isset( $_POST[ self::NONCE_FIELD ] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( $_POST[ self::NONCE_FIELD ], self::NONCE_ACTION ) ) {
			wp_die( esc_html__( 'Security check failed. Please go back and try again.', 'city-directory' ), '', array( 'response' => 400 ) );
		}

		$recaptcha = CD_Recaptcha::verify_request( 'submit_listing' );
		if ( is_wp_error( $recaptcha ) ) {
			wp_die( esc_html( $recaptcha->get_error_message() ), '', array( 'response' => 400, 'back_link' => true ) );
		}
		$turnstile = CD_Turnstile::verify_request( 'submit_listing' );
		if ( is_wp_error( $turnstile ) ) {
			wp_die( esc_html( $turnstile->get_error_message() ), '', array( 'response' => 400, 'back_link' => true ) );
		}

		// Defensive backstops — render_form() already gates both of these before the form is
		// even shown, but handle_submission() re-checks in case of a direct POST.
		if ( ! is_user_logged_in() ) {
			wp_die( esc_html__( 'Please log in or create an account before submitting a listing.', 'city-directory' ), '', array( 'response' => 403, 'back_link' => true ) );
		}
		if ( ! CD_Email_Verification::is_verified( get_current_user_id() ) ) {
			wp_die(
				wp_kses(
					sprintf(
						/* translators: %s: resend verification link */
						__( 'Please verify your email address before submitting a listing. Didn\'t get the email? <a href="%s">Resend it</a>.', 'city-directory' ),
						esc_url( add_query_arg( 'cd_resend_verification', '1' ) )
					),
					array( 'a' => array( 'href' => array() ) )
				),
				'',
				array( 'response' => 403, 'back_link' => true )
			);
		}

		$post_type = sanitize_key( wp_unslash( $_POST['cd_post_type'] ?? '' ) );
		if ( ! CD_Directory_Types::get( $post_type ) ) {
			wp_die( esc_html__( 'Unknown custom post type.', 'city-directory' ), '', array( 'response' => 400 ) );
		}

		if ( ! CD_Directory_Types::can_add( $post_type ) ) {
			wp_die( esc_html__( 'Only administrators can add this kind of listing on this site.', 'city-directory' ), '', array( 'response' => 403, 'back_link' => true ) );
		}

		// Posts are made from a listing (Phase 71) or the Add Post form (Phase 120), never through this
		// listing form: a post has no package, address or map pin.
		if ( CD_Listing_Updates::POST_TYPE === $post_type ) {
			wp_die( esc_html__( 'Posts are added from your own listing page. Open one of your listings and use "Create Post".', 'city-directory' ), '', array( 'response' => 403, 'back_link' => true ) );
		}

		$title = sanitize_text_field( wp_unslash( $_POST['cd_title'] ?? '' ) );
		$body  = wp_kses_post( wp_unslash( $_POST['cd_description'] ?? '' ) );

		$package_id = (int) ( $_POST['cd_package'] ?? 0 );
		$package    = $package_id ? CD_Packages::get( $package_id ) : null;

		// Only a package this type actually offers (Directory Type → Packages) — a hand-built POST
		// can't pick one that isn't on the form.
		if ( '' === $title || ! $package || ! $package['active'] || ! CD_Packages::is_offered_for_type( $package_id, $post_type ) ) {
			wp_safe_redirect( add_query_arg( 'cd_submitted', '0', wp_get_referer() ) );
			exit;
		}

		$missing = CD_Custom_Fields::missing_required( $post_type, array(), $package_id );
		if ( $missing ) {
			wp_die(
				/* translators: %s: comma-separated field labels */
				esc_html( sprintf( __( 'Please fill in the required fields: %s.', 'city-directory' ), implode( ', ', $missing ) ) ),
				'',
				array( 'response' => 400, 'back_link' => true )
			);
		}
		// Field rules (Phase 50: patterns, date limits) — checked before the listing is created.
		$invalid = CD_Custom_Fields::invalid_values( $post_type, CD_Custom_Fields::sanitize_submitted( $post_type, $package_id ), $package_id );
		if ( $invalid ) {
			wp_die( esc_html( implode( ' ', $invalid ) ), '', array( 'response' => 400, 'back_link' => true ) );
		}

		// Every image is checked (size, type, landscape featured image, how many) before the listing
		// is created, so a rejected image never leaves a half-made listing behind.
		$gallery_limit = CD_Directory_Types::gallery_limit( $post_type, $package_id );
		$images_ok     = CD_Images::validate_request( $post_type, $package_id, $gallery_limit );
		if ( is_wp_error( $images_ok ) ) {
			wp_die( esc_html( $images_ok->get_error_message() ), '', array( 'response' => 400, 'back_link' => true ) );
		}

		// Admins are trusted to override this — same bypass the admin metabox already gets.
		if ( ! current_user_can( 'manage_options' ) ) {
			$location = CD_Locations::submitted_city_state();
			if ( ! CD_Locations::is_allowed( $location['city'], $location['state'] ) ) {
				wp_safe_redirect( add_query_arg( array( 'cd_submitted' => '0', 'cd_error' => 'location' ), wp_get_referer() ) );
				exit;
			}
		}

		$is_paid = ! CD_Packages::is_free( $package );

		// A paid listing always starts as a draft — CD_Subscriptions is the only thing that
		// ever moves it to pending/publish, and only once Stripe actually confirms payment.
		$status = $is_paid
			? 'draft'
			: ( get_option( 'cd_require_moderation', 1 ) ? 'pending' : 'publish' );

		$post_id = wp_insert_post(
			array(
				'post_type'    => $post_type,
				'post_title'   => $title,
				'post_content' => $body,
				'post_status'  => $status,
				'post_author'  => get_current_user_id(),
			),
			true
		);

		if ( is_wp_error( $post_id ) ) {
			wp_safe_redirect( add_query_arg( 'cd_submitted', '0', wp_get_referer() ) );
			exit;
		}

		CD_Listing_Form::save_categories( $post_id, $post_type );

		$fields = CD_Metabox::collect_fields_from_request( $post_type, $package_id );
		CD_DB::save_details( $post_id, $post_type, $fields );
		CD_Custom_Fields::handle_uploads( $post_id, $post_type, $package_id );

		// No subscription row exists yet at this point (created just below), so the just-chosen
		// package's limit is passed in directly.
		CD_Listing_Form::save_images( $post_id, $gallery_limit );

		if ( $is_paid ) {
			CD_Subscriptions::create_pending_subscription( $post_id, get_current_user_id(), $package_id );
			wp_safe_redirect( add_query_arg( 'cd_checkout', $post_id, wp_get_referer() ) );
		} else {
			CD_Subscriptions::assign_free_package( $post_id, get_current_user_id(), $package_id );
			wp_safe_redirect( add_query_arg( 'cd_submitted', '1', wp_get_referer() ) );
		}
		exit;
	}

	/** Stores the submitted cd_featured_image as the listing's featured image (CD_Images rules apply). */
	public static function handle_image_upload( $post_id ) {
		$attachment_id = CD_Images::upload( 'cd_featured_image', $post_id, 'featured' );
		if ( ! is_wp_error( $attachment_id ) ) {
			set_post_thumbnail( $post_id, $attachment_id );
		}
	}

	/**
	 * Finds a published Page containing the [cd_submit_listing] shortcode — used to build a
	 * working "Edit Listing" link from the My Listings dashboard, since editing piggybacks on
	 * the same shortcode/page the same way checkout already does (?cd_checkout=), but (unlike
	 * checkout, which always redirects from the referring submission page itself) a dashboard
	 * link has no such referrer to build from. Cached for the current request only.
	 */
	public static function find_submission_page_url() {
		static $url = null;
		if ( null !== $url ) {
			return $url;
		}

		global $wpdb;
		$page_id = $wpdb->get_var(
			"SELECT ID FROM {$wpdb->posts}
			WHERE post_type = 'page' AND post_status = 'publish'
			AND ( post_content LIKE '%[cd_submit_listing%' OR post_content LIKE '%wp:city-directory/submit-listing%' OR post_content LIKE '%cd_divi_submit_listing%' )
			ORDER BY ID ASC LIMIT 1"
		);

		$url = $page_id ? get_permalink( $page_id ) : home_url( '/' );
		return $url;
	}

	/** A published Page with the My Listings manager (shortcode or block), or '' (Phase 51). */
	public static function find_my_listings_url() {
		global $wpdb;
		$page_id = $wpdb->get_var(
			"SELECT ID FROM {$wpdb->posts}
			WHERE post_type = 'page' AND post_status = 'publish'
			AND ( post_content LIKE '%[cd_my_subscription%' OR post_content LIKE '%wp:city-directory/my-subscription%' OR post_content LIKE '%cd_divi_my_subscription%' )
			ORDER BY ID ASC LIMIT 1"
		);
		return $page_id ? (string) get_permalink( $page_id ) : '';
	}
}

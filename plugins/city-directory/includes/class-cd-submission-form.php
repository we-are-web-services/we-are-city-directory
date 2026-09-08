<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CD_Submission_Form {

	const NONCE_ACTION = 'cd_submit_listing';
	const NONCE_FIELD  = 'cd_submit_listing_nonce';

	public static function init() {
		add_shortcode( 'cd_submit_listing', array( __CLASS__, 'render_form' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_submission' ) );
	}

	public static function render_form( $atts ) {
		$checkout = CD_Checkout::maybe_render_checkout();
		if ( null !== $checkout ) {
			return $checkout;
		}

		$atts      = shortcode_atts( array( 'post_type' => '' ), (array) $atts );
		$post_type = $atts['post_type'] && CD_Directory_Types::get( $atts['post_type'] )
			? $atts['post_type']
			: CD_Directory_Types::default_post_type();
		$type      = CD_Directory_Types::get( $post_type );

		$categories    = get_terms( array( 'taxonomy' => CD_Directory_Types::category_tax( $post_type ), 'hide_empty' => false ) );
		$custom_fields = CD_Custom_Fields::for_type( $post_type );
		$packages      = CD_Packages::all( true );
		$message       = null;

		if ( isset( $_GET['cd_submitted'] ) ) {
			$message = ( '1' === $_GET['cd_submitted'] )
				? __( 'Thanks! Your listing has been submitted and is awaiting review.', 'city-directory' )
				: __( 'There was a problem submitting your listing. Please check the form — a package selection is required.', 'city-directory' );
		}

		ob_start();
		include CD_PLUGIN_DIR . 'templates/content-submission-form.php';
		return ob_get_clean();
	}

	public static function handle_submission() {
		if ( 'POST' !== $_SERVER['REQUEST_METHOD'] || ! isset( $_POST[ self::NONCE_FIELD ] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( $_POST[ self::NONCE_FIELD ], self::NONCE_ACTION ) ) {
			wp_die( esc_html__( 'Security check failed. Please go back and try again.', 'city-directory' ), '', array( 'response' => 400 ) );
		}

		// A guest (no account at all) submitting a free listing is unaffected — verification
		// is inherently an account-level gate. A logged-in submitter, though, always has an
		// account that could/should be verified, paid or free package alike.
		if ( is_user_logged_in() && ! CD_Email_Verification::is_verified( get_current_user_id() ) ) {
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
			wp_die( esc_html__( 'Unknown directory type.', 'city-directory' ) );
		}

		$title = sanitize_text_field( wp_unslash( $_POST['cd_title'] ?? '' ) );
		$body  = wp_kses_post( wp_unslash( $_POST['cd_description'] ?? '' ) );

		$package_id = (int) ( $_POST['cd_package'] ?? 0 );
		$package    = $package_id ? CD_Packages::get( $package_id ) : null;

		if ( '' === $title || ! $package || ! $package['active'] ) {
			wp_safe_redirect( add_query_arg( 'cd_submitted', '0', wp_get_referer() ) );
			exit;
		}

		$is_paid = ! CD_Packages::is_free( $package );

		if ( $is_paid && ! is_user_logged_in() ) {
			wp_die( esc_html__( 'Please log in before selecting a paid package.', 'city-directory' ), '', array( 'back_link' => true ) );
		}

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
				'post_author'  => get_current_user_id() ?: 0,
			),
			true
		);

		if ( is_wp_error( $post_id ) ) {
			wp_safe_redirect( add_query_arg( 'cd_submitted', '0', wp_get_referer() ) );
			exit;
		}

		if ( ! empty( $_POST['cd_category'] ) ) {
			$category_ids = array_map( 'absint', (array) $_POST['cd_category'] );
			if ( $package['max_categories'] > 0 ) {
				$category_ids = array_slice( $category_ids, 0, $package['max_categories'] );
			}
			wp_set_object_terms( $post_id, $category_ids, CD_Directory_Types::category_tax( $post_type ) );
		}

		$fields = CD_Metabox::collect_fields_from_request( $post_type );
		CD_DB::save_details( $post_id, $post_type, $fields );

		if ( ! empty( $_FILES['cd_featured_image']['name'] ) ) {
			self::handle_image_upload( $post_id );
		}

		if ( $is_paid ) {
			CD_Subscriptions::create_pending_subscription( $post_id, get_current_user_id(), $package_id );
			wp_safe_redirect( add_query_arg( 'cd_checkout', $post_id, wp_get_referer() ) );
		} else {
			CD_Subscriptions::assign_free_package( $post_id, get_current_user_id() ?: 0, $package_id );
			wp_safe_redirect( add_query_arg( 'cd_submitted', '1', wp_get_referer() ) );
		}
		exit;
	}

	protected static function handle_image_upload( $post_id ) {
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';

		$attachment_id = media_handle_upload( 'cd_featured_image', $post_id );
		if ( ! is_wp_error( $attachment_id ) ) {
			set_post_thumbnail( $post_id, $attachment_id );
		}
	}
}

<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One shared token mechanism backing two different email-confirmation flows: verifying a new
 * account's email address, and confirming a listing claim (which also verifies the account's
 * email in the same click, if it wasn't already — see CD_Claims::submit_claim()). Both are the
 * same underlying primitive: prove you control this email address.
 */
class CD_Email_Verification {

	const META_KEY        = '_cd_email_verified';
	const TOKEN_TTL_HOURS  = 48;

	/**
	 * Set by CD_Claims right before wp_insert_user() when a claim is submitted alongside a
	 * brand-new account, so on_user_register() doesn't also fire its own separate account-
	 * verification email — the claim's own confirmation email already does both jobs in one
	 * link, and sending a second, different email at the same moment would just be confusing.
	 */
	protected static $suppress_registration_email = false;

	public static function table_name() {
		global $wpdb;
		return $wpdb->prefix . 'cd_verification_tokens';
	}

	public static function init() {
		add_action( 'user_register', array( __CLASS__, 'on_user_register' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_requests' ) );
	}

	public static function is_verified( $user_id ) {
		return (bool) get_user_meta( $user_id, self::META_KEY, true );
	}

	public static function suppress_next_registration_email() {
		self::$suppress_registration_email = true;
	}

	/**
	 * Shared account-creation validation, used by every "create an account as part of doing
	 * something else" flow in this plugin (listing submission, listing claims) so the rules
	 * (valid/available email, minimum password length) can't drift between them. Does not
	 * suppress the registration email itself — callers that need that (CD_Claims, since its own
	 * confirmation email already verifies the account in one click) call
	 * suppress_next_registration_email() themselves first.
	 *
	 * @return int|WP_Error
	 */
	public static function register_account( $name, $email, $password ) {
		if ( ! is_email( $email ) ) {
			return new WP_Error( 'cd_invalid_email', __( 'Please enter a valid email address.', 'city-directory' ) );
		}
		if ( email_exists( $email ) ) {
			return new WP_Error(
				'cd_email_exists',
				sprintf(
					/* translators: %s: email address */
					__( 'An account already exists for %s — please log in instead.', 'city-directory' ),
					$email
				)
			);
		}
		if ( strlen( $password ) < 8 ) {
			return new WP_Error( 'cd_weak_password', __( 'Please choose a password of at least 8 characters.', 'city-directory' ) );
		}

		$username = sanitize_user( current( explode( '@', $email ) ) . '-' . wp_generate_password( 4, false ), true );
		return wp_insert_user(
			array(
				'user_login'   => $username,
				'user_email'   => $email,
				'user_pass'    => $password,
				'display_name' => $name ?: $email,
			)
		);
	}

	public static function on_user_register( $user_id ) {
		update_user_meta( $user_id, self::META_KEY, 0 );

		if ( self::$suppress_registration_email ) {
			self::$suppress_registration_email = false;
			return;
		}
		self::send_account_verification_email( $user_id );
	}

	public static function handle_requests() {
		if ( isset( $_GET['cd_verify'] ) ) {
			self::handle_verify_token( sanitize_text_field( wp_unslash( $_GET['cd_verify'] ) ) );
			return;
		}

		if ( isset( $_GET['cd_resend_verification'] ) && is_user_logged_in() && ! self::is_verified( get_current_user_id() ) ) {
			self::send_account_verification_email( get_current_user_id() );
			// Deliberately not wp_get_referer() — this is a plain <a href> link, not a form
			// POST, so there's no _wp_http_referer fallback, and the browser's Referer header
			// isn't guaranteed to be sent at all. remove_query_arg()/add_query_arg() with no
			// url argument operate on the current request's own URI instead, which is always
			// correct here since the link is always rendered on the very page it should return to.
			$back = remove_query_arg( 'cd_resend_verification' );
			wp_safe_redirect( add_query_arg( 'cd_verification_resent', '1', $back ) );
			exit;
		}
	}

	protected static function handle_verify_token( $token ) {
		global $wpdb;
		$row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM ' . self::table_name() . ' WHERE token = %s AND used_at IS NULL AND expires_at > %s',
				$token,
				current_time( 'mysql' )
			),
			ARRAY_A
		);

		if ( ! $row ) {
			wp_die(
				esc_html__( 'This verification link is invalid or has expired. Please request a new one and try again.', 'city-directory' ),
				esc_html__( 'Verification Link Expired', 'city-directory' ),
				array( 'response' => 400, 'back_link' => true )
			);
		}

		$wpdb->update( self::table_name(), array( 'used_at' => current_time( 'mysql' ) ), array( 'id' => $row['id'] ) );
		update_user_meta( $row['user_id'], self::META_KEY, 1 );

		if ( 'claim' === $row['purpose'] && $row['claim_id'] ) {
			$claim = CD_Claims::get( (int) $row['claim_id'] );
			CD_Claims::confirm_claim( (int) $row['claim_id'] );
			$redirect = $claim ? get_permalink( $claim['listing_id'] ) : home_url( '/' );
			wp_safe_redirect( add_query_arg( 'cd_claim_confirmed', '1', $redirect ) );
			exit;
		}

		wp_safe_redirect( add_query_arg( 'cd_email_verified', '1', home_url( '/' ) ) );
		exit;
	}

	public static function generate_token( $user_id, $purpose, $claim_id = null, $ttl_hours = self::TOKEN_TTL_HOURS ) {
		global $wpdb;
		$token = wp_generate_password( 32, false, false );
		$wpdb->insert(
			self::table_name(),
			array(
				'user_id'    => $user_id,
				'token'      => $token,
				'purpose'    => $purpose,
				'claim_id'   => $claim_id,
				'expires_at' => current_datetime()->modify( "+{$ttl_hours} hours" )->format( 'Y-m-d H:i:s' ),
				'created_at' => current_time( 'mysql' ),
			)
		);
		return $token;
	}

	public static function send_account_verification_email( $user_id ) {
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return;
		}

		$token = self::generate_token( $user_id, 'account' );
		$link  = add_query_arg( 'cd_verify', $token, home_url( '/' ) );

		// The admin's own wording, when set on Listings → Emails (Phase 50).
		list( $subject, $body ) = CD_Emails::apply(
			'account_verification',
			sprintf( __( 'Please verify your email for %s', 'city-directory' ), get_bloginfo( 'name' ) ),
			sprintf(
				/* translators: 1: display name, 2: verification link, 3: site name */
				__( "Hi %1\$s,\n\nPlease confirm your email address by clicking the link below:\n\n%2\$s\n\nThis link expires in 48 hours.\n\n— %3\$s", 'city-directory' ),
				$user->display_name,
				$link,
				get_bloginfo( 'name' )
			),
			array( 'user_name' => $user->display_name, 'verify_url' => $link )
		);
		CD_Emails::mail( $user->user_email, $subject, $body );
	}

	/**
	 * Sent when a claim is submitted — confirms the account's email (if not already
	 * verified) and, by the act of clicking it, stands in as the claimant's attestation that
	 * they're the rightful owner and accept the site's Terms & Conditions. Always sent to the
	 * account's own registered email, never to whatever the claim form's own "email" field
	 * says — that field is just contact info shown to the reviewing admin.
	 */
	public static function send_claim_verification_email( $user_id, $claim_id ) {
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return;
		}

		$claim   = CD_Claims::get( $claim_id );
		$listing = $claim ? get_post( $claim['listing_id'] ) : null;
		$type    = $listing ? CD_Directory_Types::singular_name( $listing, true ) : strtolower( __( 'Listing', 'city-directory' ) );
		$what    = $listing
			/* translators: 1: type name, lowercase, 2: listing title */
			? sprintf( __( 'this %1$s ("%2$s")', 'city-directory' ), $type, html_entity_decode( $listing->post_title, ENT_QUOTES, 'UTF-8' ) )
			/* translators: %s: type name, lowercase */
			: sprintf( __( 'this %s', 'city-directory' ), $type );

		$token = self::generate_token( $user_id, 'claim', $claim_id );
		$link  = add_query_arg( 'cd_verify', $token, home_url( '/' ) );

		$terms_url  = CD_Admin_Settings::terms_page_url();
		$terms_line = $terms_url
			? sprintf( __( ' and our Terms & Conditions (%s)', 'city-directory' ), $terms_url )
			: '';

		list( $subject, $body ) = CD_Emails::apply(
			'claim_confirmation',
			/* translators: %s: type name, lowercase, e.g. "event" */
			sprintf( __( 'Confirm your %s claim', 'city-directory' ), $type ),
			sprintf(
				/* translators: 1: display name, 2: confirmation link, 3: optional terms clause, 4: e.g. 'this event ("Farmers Market")' */
				__( "Hi %1\$s,\n\nBy clicking the link below, you confirm that you are the rightful owner of %4\$s%3\$s.\n\n%2\$s\n\nThis link expires in 48 hours. If you didn't request this, you can safely ignore this email.", 'city-directory' ),
				$user->display_name,
				$link,
				$terms_line,
				$what
			),
			array(
				'user_name'     => $user->display_name,
				'listing_title' => $listing ? html_entity_decode( $listing->post_title, ENT_QUOTES, 'UTF-8' ) : '',
				'verify_url'    => $link,
			)
		);
		CD_Emails::mail( $user->user_email, $subject, $body );
	}
}

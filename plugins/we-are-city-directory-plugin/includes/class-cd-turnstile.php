<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cloudflare Turnstile: a second, independent bot check that runs next to reCAPTCHA (CD_Recaptcha).
 * Added Phase 119 after a bot kept creating accounts, claims, contact messages and reports on
 * wearegoliadtx.com with reCAPTCHA v3 scoring it 0.9 ("human").
 *
 * Same convention as reCAPTCHA and the other third-party keys: with no site key and secret key
 * saved, nothing is loaded or required and verify_request() always passes. With keys, a form
 * is accepted only if it passes every check that is configured (timing token, reCAPTCHA, Turnstile).
 *
 * Turnstile's own script renders the widget into every .cf-turnstile div and adds a hidden
 * cf-turnstile-response field to the form, so no extra JavaScript of ours is needed. The
 * login form is left alone (reCAPTCHA only): the bot signs up, it does not log in.
 */
class CD_Turnstile {

	const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
	const SCRIPT_URL = 'https://challenges.cloudflare.com/turnstile/v0/api.js';

	public static function site_key() {
		return trim( (string) get_option( 'cd_turnstile_site_key', '' ) );
	}

	public static function secret_key() {
		return trim( (string) get_option( 'cd_turnstile_secret_key', '' ) );
	}

	/**
	 * Add Listing skips the check for people who can publish others' posts (administrators and
	 * editors; David, 2026-12-15). They are trusted, and the bot this guards against makes ordinary
	 * Subscriber accounts. Every other form, and every other user, is checked as before. The same
	 * test hides the widget and skips the server check, so the two always agree.
	 */
	public static function is_exempt( $action ) {
		return 'submit_listing' === $action && is_user_logged_in() && current_user_can( 'edit_others_posts' );
	}

	public static function is_configured() {
		return '' !== self::site_key() && '' !== self::secret_key();
	}

	/**
	 * Checks the token Turnstile put in $_POST['cf-turnstile-response'] against Cloudflare:
	 * a real success flag and the expected action name (so a token from one form cannot be
	 * replayed on another). Always passes when Turnstile is not configured. Tokens are
	 * single use, so Cloudflare refuses a replayed one.
	 *
	 * @return true|WP_Error
	 */
	public static function verify_request( $expected_action ) {
		if ( ! self::is_configured() || self::is_exempt( $expected_action ) ) {
			return true;
		}

		$token = sanitize_text_field( wp_unslash( $_POST['cf-turnstile-response'] ?? '' ) );
		if ( '' === $token ) {
			return new WP_Error( 'cd_turnstile_missing', __( 'Please complete the security check and try again.', 'city-directory' ) );
		}

		$response = wp_remote_post(
			self::VERIFY_URL,
			array(
				'timeout' => 10,
				'body'    => array(
					'secret'   => self::secret_key(),
					'response' => $token,
					'remoteip' => (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ),
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			// Same choice as CD_Recaptcha: a network failure reaching Cloudflare must not lock out
			// real visitors. The timing token and reCAPTCHA still apply.
			return true;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( empty( $body['success'] ) ) {
			return new WP_Error( 'cd_turnstile_failed', __( 'The security check failed. Please reload the page and try again.', 'city-directory' ) );
		}
		if ( ! empty( $body['action'] ) && $body['action'] !== $expected_action ) {
			return new WP_Error( 'cd_turnstile_failed', __( 'The security check failed. Please reload the page and try again.', 'city-directory' ) );
		}

		return true;
	}

	/**
	 * The widget for inside a protected <form>; empty string when Turnstile is not configured,
	 * so a template can call it unconditionally. "Managed" mode (the default) lets Cloudflare
	 * choose: nothing visible for most visitors, a checkbox for suspicious ones.
	 */
	public static function form_markup( $action ) {
		if ( ! self::is_configured() || self::is_exempt( $action ) ) {
			return '';
		}
		return sprintf(
			'<div class="cf-turnstile cd-turnstile" data-sitekey="%1$s" data-action="%2$s"></div>',
			esc_attr( self::site_key() ),
			esc_attr( $action )
		);
	}
}

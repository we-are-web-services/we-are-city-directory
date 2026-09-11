<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Google reCAPTCHA v3 — invisible, score-based bot protection for this plugin's most
 * bot-exposed front-end entry points: account registration, listing submission, and the
 * custom login form (CD_Login). Same "credentials gate the feature" convention already used
 * for Stripe/Google Maps/Facebook elsewhere in this plugin: with no site/secret key
 * configured, every one of these forms behaves exactly as it did before this existed — no
 * script loaded, no token required, verify_request() always passes.
 */
class CD_Recaptcha {

	const VERIFY_URL = 'https://www.google.com/recaptcha/api/siteverify';

	public static function site_key() {
		return trim( (string) get_option( 'cd_recaptcha_site_key', '' ) );
	}

	public static function secret_key() {
		return trim( (string) get_option( 'cd_recaptcha_secret_key', '' ) );
	}

	public static function score_threshold() {
		$threshold = (float) get_option( 'cd_recaptcha_threshold', 0.5 );
		return ( $threshold > 0 && $threshold <= 1 ) ? $threshold : 0.5;
	}

	public static function is_configured() {
		return '' !== self::site_key() && '' !== self::secret_key();
	}

	/**
	 * Verifies the token a protected form's own submit handler just received in
	 * $_POST['cd_recaptcha_token'] against Google's siteverify endpoint — checked for a real
	 * success flag, the expected action name (so a token minted for one form can't be
	 * replayed against another), and a score at least the owner's configured threshold.
	 * Always passes when reCAPTCHA isn't configured at all, matching this plugin's
	 * no-op-until-configured convention for every other third-party credential.
	 *
	 * @return true|WP_Error
	 */
	public static function verify_request( $expected_action ) {
		if ( ! self::is_configured() ) {
			return true;
		}

		$token = sanitize_text_field( wp_unslash( $_POST['cd_recaptcha_token'] ?? '' ) );
		if ( '' === $token ) {
			return new WP_Error( 'cd_recaptcha_missing', __( 'Security check failed. Please try again.', 'city-directory' ) );
		}

		$response = wp_remote_post(
			self::VERIFY_URL,
			array(
				'timeout' => 10,
				'body'    => array(
					'secret'   => self::secret_key(),
					'response' => $token,
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			// A real network failure reaching Google shouldn't itself lock out a legitimate
			// visitor — fail open rather than blocking every submission because Google's
			// endpoint (or this site's own outbound network) is briefly unreachable.
			return true;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( empty( $body['success'] ) ) {
			return new WP_Error( 'cd_recaptcha_failed', __( 'Security check failed. Please try again.', 'city-directory' ) );
		}
		if ( isset( $body['action'] ) && $body['action'] !== $expected_action ) {
			return new WP_Error( 'cd_recaptcha_failed', __( 'Security check failed. Please try again.', 'city-directory' ) );
		}
		if ( (float) ( $body['score'] ?? 0 ) < self::score_threshold() ) {
			return new WP_Error( 'cd_recaptcha_low_score', __( 'This submission looks automated and was blocked. If you believe this is a mistake, please contact us directly.', 'city-directory' ) );
		}

		return true;
	}

	/**
	 * The one hidden input a protected <form> needs — a no-op (empty string) when reCAPTCHA
	 * isn't configured, so a template can always call this unconditionally rather than
	 * wrapping every call site in its own is_configured() check. city-directory-recaptcha.js
	 * finds every .cd-recaptcha-token input on the page, reads its data-cd-recaptcha-action,
	 * and fills in the real token right before its form actually submits.
	 */
	public static function form_markup( $action ) {
		if ( ! self::is_configured() ) {
			return '';
		}
		return sprintf(
			'<input type="hidden" name="cd_recaptcha_token" class="cd-recaptcha-token" value="" data-cd-recaptcha-action="%s" />',
			esc_attr( $action )
		);
	}
}

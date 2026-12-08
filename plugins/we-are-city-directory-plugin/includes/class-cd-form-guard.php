<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Bot protection for the forms that create accounts and claims (the claim form and the
 * registration form), which work without any reCAPTCHA keys. Added Phase 75 after
 * wearegoliadtx.com was hit by about 40 fake accounts and 26 fake claims in four days.
 *
 * Three checks, all server side (a bot that posts straight to the form never runs our JS):
 *  1. A trap field hidden from people (honeypot) that only a bot fills in.
 *  2. A signed timing token printed into the form: a post with no valid token, one sent less
 *     than MIN_SECONDS after the page was built, or one older than MAX_SECONDS, is refused.
 *  3. A per-visitor limit on how many accounts or claims one address can create per hour.
 *
 * reCAPTCHA (CD_Recaptcha) stays the strongest check and is still used when configured.
 */
class CD_Form_Guard {

	const TRAP_FIELD   = 'cd_hp_website';
	const TOKEN_FIELD  = 'cd_form_token';
	const MIN_SECONDS  = 4;
	const MAX_SECONDS  = 2 * DAY_IN_SECONDS;
	const HOURLY_LIMIT = 3;

	/** The hidden trap field plus the signed timing token, for inside a <form>. */
	public static function form_markup() {
		$time = time();
		$sig  = self::sign( $time );
		return sprintf(
			'<div class="cd-contact-hp" aria-hidden="true"><label for="%1$s">%2$s</label><input type="text" id="%1$s" name="%1$s" tabindex="-1" autocomplete="off" /></div>'
			. '<input type="hidden" name="%3$s" value="%4$s" />',
			esc_attr( self::TRAP_FIELD ),
			esc_html__( 'Leave this empty', 'city-directory' ),
			esc_attr( self::TOKEN_FIELD ),
			esc_attr( $time . '.' . $sig )
		);
	}

	/**
	 * Checks the trap field and the timing token of the current POST.
	 *
	 * @return true|WP_Error 'cd_guard_trap' means a bot filled the trap (callers should pretend
	 *                       it worked); any other code is a normal refusal.
	 */
	public static function check() {
		if ( '' !== trim( (string) ( $_POST[ self::TRAP_FIELD ] ?? '' ) ) ) {
			return new WP_Error( 'cd_guard_trap', __( 'Security check failed. Please try again.', 'city-directory' ) );
		}

		$token = (string) wp_unslash( $_POST[ self::TOKEN_FIELD ] ?? '' );
		$parts = explode( '.', $token, 2 );
		if ( 2 !== count( $parts ) || ! ctype_digit( $parts[0] ) || ! hash_equals( self::sign( (int) $parts[0] ), $parts[1] ) ) {
			return new WP_Error( 'cd_guard_token', __( 'Security check failed. Please reload the page and try again.', 'city-directory' ) );
		}

		$age = time() - (int) $parts[0];
		if ( $age < self::MIN_SECONDS ) {
			return new WP_Error( 'cd_guard_fast', __( 'That was too fast. Please wait a few seconds and try again.', 'city-directory' ) );
		}
		if ( $age > self::MAX_SECONDS ) {
			return new WP_Error( 'cd_guard_old', __( 'This page has expired. Please reload it and try again.', 'city-directory' ) );
		}

		return true;
	}

	/** True when this visitor has already created HOURLY_LIMIT accounts or claims in the last hour. */
	public static function over_limit() {
		return (int) get_transient( self::limit_key() ) >= self::HOURLY_LIMIT;
	}

	/** Counts one account or claim made by this visitor. Call after it was actually created. */
	public static function record() {
		set_transient( self::limit_key(), (int) get_transient( self::limit_key() ) + 1, HOUR_IN_SECONDS );
	}

	public static function limit_message() {
		return __( 'Too many sign-ups from your connection in a short time. Please try again in an hour.', 'city-directory' );
	}

	protected static function limit_key() {
		return 'cd_guard_' . md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) );
	}

	protected static function sign( $time ) {
		return hash_hmac( 'sha256', 'cd-form-guard|' . (int) $time, wp_salt( 'auth' ) );
	}
}

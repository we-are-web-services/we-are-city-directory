<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A branded front-end alternative to wp-login.php — [cd_login], authenticating via
 * wp_signon() so a visitor never has to leave this site's own styling to log in. Deliberately
 * an alternative, not a replacement: wp-login.php itself is untouched and still reachable
 * directly, per the owner's explicit choice — this only gives this plugin's own forms a
 * nicer "Log in" link to point at when a page with this shortcode exists.
 */
class CD_Login {

	const NONCE_ACTION = 'cd_login';
	const NONCE_FIELD  = 'cd_login_nonce';

	public static function init() {
		add_shortcode( 'cd_login', array( __CLASS__, 'render_form' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_login' ) );
	}

	public static function render_form() {
		if ( is_user_logged_in() ) {
			return sprintf(
				'<p>%s</p>',
				wp_kses(
					sprintf(
						/* translators: %s: logout URL */
						__( 'You\'re already logged in. <a href="%s">Log out</a>', 'city-directory' ),
						esc_url( wp_logout_url( home_url( '/' ) ) )
					),
					array( 'a' => array( 'href' => array() ) )
				)
			);
		}

		$error = null;
		if ( isset( $_GET['cd_login_error'] ) ) {
			$error = __( 'Incorrect username/email or password. Please try again.', 'city-directory' );
		} elseif ( isset( $_GET['cd_login_blocked'] ) ) {
			$error = __( 'Security check failed. Please try again.', 'city-directory' );
		}

		ob_start();
		include CD_PLUGIN_DIR . 'templates/content-login-form.php';
		return ob_get_clean();
	}

	public static function handle_login() {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! isset( $_POST[ self::NONCE_FIELD ] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( $_POST[ self::NONCE_FIELD ], self::NONCE_ACTION ) ) {
			wp_die( esc_html__( 'Security check failed. Please go back and try again.', 'city-directory' ), '', array( 'response' => 400 ) );
		}

		$recaptcha = CD_Recaptcha::verify_request( 'login' );
		if ( is_wp_error( $recaptcha ) ) {
			wp_safe_redirect( add_query_arg( 'cd_login_blocked', '1', wp_get_referer() ) );
			exit;
		}

		$user = wp_signon(
			array(
				'user_login'    => sanitize_text_field( wp_unslash( $_POST['cd_login_username'] ?? '' ) ),
				'user_password' => (string) ( $_POST['cd_login_password'] ?? '' ),
				'remember'      => ! empty( $_POST['cd_login_remember'] ),
			),
			is_ssl()
		);

		if ( is_wp_error( $user ) ) {
			wp_safe_redirect( add_query_arg( 'cd_login_error', '1', wp_get_referer() ) );
			exit;
		}

		// Mirrors wp_login_url()'s own redirect_to parameter — CD_Submission_Form's "Log in"
		// link (see find_login_page_url()'s caller in content-register-form.php) carries the
		// page the visitor actually wanted back here as cd_redirect, so a successful login
		// sends them on to finish what they came to do rather than stranding them on this page.
		$redirect_to = ! empty( $_POST['cd_login_redirect'] )
			? esc_url_raw( wp_unslash( $_POST['cd_login_redirect'] ) )
			: ( wp_get_referer() ?: home_url( '/' ) );

		wp_safe_redirect( $redirect_to );
		exit;
	}

	/**
	 * Finds a published Page containing the [cd_login] shortcode — same pattern and same
	 * reasoning as CD_Submission_Form::find_submission_page_url(), used to build a working
	 * "Log in" link from this plugin's own forms without the owner having to configure the
	 * URL anywhere. Falls back to null (callers fall back to wp_login_url()) when the owner
	 * hasn't placed this shortcode on any page yet. Cached for the current request only.
	 */
	public static function find_login_page_url() {
		static $url = null;
		static $resolved = false;
		if ( $resolved ) {
			return $url;
		}
		$resolved = true;

		global $wpdb;
		$page_id = $wpdb->get_var(
			"SELECT ID FROM {$wpdb->posts}
			WHERE post_type = 'page' AND post_status = 'publish'
			AND ( post_content LIKE '%[cd_login%' OR post_content LIKE '%cd_divi_login%' )
			ORDER BY ID ASC LIMIT 1"
		);

		$url = $page_id ? get_permalink( $page_id ) : null;
		return $url;
	}
}

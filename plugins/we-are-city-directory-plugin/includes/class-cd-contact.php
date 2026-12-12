<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * "Contact this business" — a built-in message form on each claimed listing that emails the
 * listing's owner, so a business can be reached without its email address ever appearing on the
 * page (where spam bots would harvest it). Replaces what GeoDirectory needs a form plugin (Ninja
 * Forms) for; nothing here depends on one.
 *
 * Shown only when the listing has a real business owner: never on a listing that's still
 * claimable (CD_Claims::is_claimable() — no owner, or owned by an admin with "can be claimed"
 * checked), since there's nobody to send to yet; the Claim box shows there instead. An admin-owned
 * listing with claiming turned off *is* the admin's own, so its messages go to the admin.
 *
 * Plain wp_mail() with a Reply-To of the visitor, so the owner just hits Reply; the site's mail
 * plugin (Postmark) delivers it. Guarded by the site's reCAPTCHA (when configured)
 * and a per-IP hourly limit.
 */
class CD_Contact {

	const NONCE_ACTION   = 'cd_contact_business';
	const NONCE_FIELD    = 'cd_contact_nonce';
	const HOURLY_LIMIT   = 5;
	const MESSAGE_MAX    = 5000;

	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'handle_submit' ) );
	}

	public static function enabled() {
		return (bool) get_option( 'cd_contact_enabled', 1 );
	}

	/**
	 * The owner's WP_User to send to, or null when this listing shouldn't show a contact form.
	 */
	public static function recipient( $post ) {
		if ( ! self::enabled() || ! $post instanceof WP_Post || 'publish' !== $post->post_status ) {
			return null;
		}
		if ( ! CD_Directory_Types::is_registered( $post->post_type ) || CD_Claims::is_claimable( $post ) ) {
			return null;
		}
		$owner = get_userdata( (int) $post->post_author );
		return $owner && is_email( $owner->user_email ) ? $owner : null;
	}

	/**
	 * Shared by single-listing.php and the [cd_listing_contact] dynamic tag/block, same as the
	 * claim box. Hidden from the owner themselves — there's no one for them to message.
	 */
	public static function render_box( $post ) {
		$owner = self::recipient( $post );
		if ( ! $owner || ( is_user_logged_in() && get_current_user_id() === (int) $owner->ID ) ) {
			return '';
		}

		$singular = CD_Directory_Types::singular_name( $post );
		$current  = wp_get_current_user();

		ob_start();
		include CD_PLUGIN_DIR . 'templates/contact-box.php';
		return ob_get_clean();
	}

	public static function handle_submit() {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! isset( $_POST[ self::NONCE_FIELD ] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( $_POST[ self::NONCE_FIELD ], self::NONCE_ACTION ) ) {
			wp_die( esc_html__( 'Security check failed. Please go back and try again.', 'city-directory' ), '', array( 'response' => 400, 'back_link' => true ) );
		}

		$post  = get_post( (int) ( $_POST['cd_listing_id'] ?? 0 ) );
		$owner = self::recipient( $post );
		if ( ! $owner ) {
			/* translators: %s: type name, lowercase */
			wp_die( esc_html( sprintf( __( 'This %s can\'t be contacted through the site.', 'city-directory' ), $post ? CD_Directory_Types::singular_name( $post, true ) : strtolower( __( 'Listing', 'city-directory' ) ) ) ), '', array( 'response' => 404, 'back_link' => true ) );
		}
		$back = get_permalink( $post );

		$guard = CD_Form_Guard::check();
		if ( is_wp_error( $guard ) ) {
			wp_die( esc_html( $guard->get_error_message() ), '', array( 'response' => 400, 'back_link' => true ) );
		}

		$recaptcha = CD_Recaptcha::verify_request( 'contact' );
		if ( is_wp_error( $recaptcha ) ) {
			wp_die( esc_html( $recaptcha->get_error_message() ), '', array( 'response' => 400, 'back_link' => true ) );
		}
		$turnstile = CD_Turnstile::verify_request( 'contact' );
		if ( is_wp_error( $turnstile ) ) {
			wp_die( esc_html( $turnstile->get_error_message() ), '', array( 'response' => 400, 'back_link' => true ) );
		}

		$name    = sanitize_text_field( wp_unslash( $_POST['cd_contact_name'] ?? '' ) );
		$email   = sanitize_email( wp_unslash( $_POST['cd_contact_email'] ?? '' ) );
		$phone   = sanitize_text_field( wp_unslash( $_POST['cd_contact_phone'] ?? '' ) );
		$message = trim( sanitize_textarea_field( wp_unslash( $_POST['cd_contact_message'] ?? '' ) ) );

		if ( '' === $name || ! is_email( $email ) || '' === $message ) {
			wp_die( esc_html__( 'Please enter your name, a valid email address, and a message.', 'city-directory' ), '', array( 'response' => 400, 'back_link' => true ) );
		}
		if ( mb_strlen( $message ) > self::MESSAGE_MAX ) {
			/* translators: %d: maximum number of characters */
			wp_die( esc_html( sprintf( __( 'Please keep your message under %d characters.', 'city-directory' ), self::MESSAGE_MAX ) ), '', array( 'response' => 400, 'back_link' => true ) );
		}

		$limit_key = 'cd_contact_' . md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) );
		$sent      = (int) get_transient( $limit_key );
		if ( $sent >= self::HOURLY_LIMIT ) {
			wp_die( esc_html__( 'You\'ve sent several messages in a short time. Please try again in an hour.', 'city-directory' ), '', array( 'response' => 429, 'back_link' => true ) );
		}

		if ( ! self::send( $post, $owner, $name, $email, $phone, $message ) ) {
			wp_die( esc_html__( 'Sorry, your message couldn\'t be sent right now. Please try again later.', 'city-directory' ), '', array( 'response' => 500, 'back_link' => true ) );
		}
		set_transient( $limit_key, $sent + 1, HOUR_IN_SECONDS );

		wp_safe_redirect( add_query_arg( 'cd_contact_sent', '1', $back ) . '#cd-contact' );
		exit;
	}

	protected static function send( WP_Post $post, WP_User $owner, $name, $email, $phone, $message ) {
		$site_name = html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' );
		$title     = html_entity_decode( $post->post_title, ENT_QUOTES, 'UTF-8' );

		$lines = array(
			/* translators: %s: owner's display name */
			sprintf( __( 'Hi %s,', 'city-directory' ), $owner->display_name ),
			'',
			/* translators: 1: listing title, 2: site name */
			sprintf( __( 'Someone sent a message about "%1$s" through %2$s.', 'city-directory' ), $title, $site_name ),
			'',
			/* translators: %s: sender name */
			sprintf( __( 'From: %s', 'city-directory' ), $name ),
			/* translators: %s: sender email */
			sprintf( __( 'Email: %s', 'city-directory' ), $email ),
		);
		if ( '' !== $phone ) {
			/* translators: %s: sender phone */
			$lines[] = sprintf( __( 'Phone: %s', 'city-directory' ), $phone );
		}
		$lines[] = '';
		$lines[] = $message;
		$lines[] = '';
		$lines[] = '—';
		$lines[] = __( 'Reply to this email to answer them directly.', 'city-directory' );
		/* translators: %s: listing URL */
		/* translators: 1: type name, lowercase, 2: listing URL */
		$lines[] = sprintf( __( 'Your %1$s: %2$s', 'city-directory' ), CD_Directory_Types::singular_name( $post, true ), get_permalink( $post ) );

		// Strip anything that could break out of the header line before it goes into Reply-To.
		$reply_name = trim( str_replace( array( "\r", "\n", '"', '<', '>' ), '', $name ) );

		// The visitor's own message isn't editable, but it follows the Plain/Branded setting.
		return CD_Emails::mail(
			$owner->user_email,
			/* translators: 1: site name, 2: listing title */
			sprintf( __( '[%1$s] New message about %2$s', 'city-directory' ), $site_name, $title ),
			implode( "\n", $lines ),
			array( sprintf( 'Reply-To: "%s" <%s>', $reply_name, $email ) )
		);
	}
}

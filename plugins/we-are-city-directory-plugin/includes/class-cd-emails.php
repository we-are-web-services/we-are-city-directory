<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Email wording and look (Phase 50), modelled on GeoDirectory's editable email templates.
 *
 * - **Editable text:** every email this plugin sends has a key. On Listings → Emails the admin can
 *   replace its subject and/or body, using [#tags#] such as [#listing_title#] and
 *   [#listing_url#]. A blank box keeps the built-in wording, which stays in the code (and
 *   translatable) exactly as before.
 * - **Plain or Branded:** Plain (the default, and how every email looked before) is plain text.
 *   Branded wraps the same text in a simple HTML layout with the site's logo and brand color. It
 *   still goes out through wp_mail(), so the site's mail plugin (Postmark) delivers it either way.
 *
 * mail() is the one place the plugin calls wp_mail(), so the format applies to every email.
 */
class CD_Emails {

	const OPTION    = 'cd_email_templates';
	const PAGE_SLUG = 'cd-emails';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ), 31 );
		add_action( 'admin_post_cd_save_emails', array( __CLASS__, 'handle_save' ) );
		add_action(
			'admin_enqueue_scripts',
			static function () {
				if ( self::PAGE_SLUG === sanitize_key( $_GET['page'] ?? '' ) ) {
					wp_enqueue_style( 'cd-admin', CD_PLUGIN_URL . 'assets/css/city-directory-admin.css', array( 'dashicons' ), CD_VERSION );
				}
			}
		);
	}

	/** @return array<string, array{label:string, to:string, tags:string[]}> */
	public static function registry() {
		$listing = array( 'listing_title', 'listing_url', 'edit_url', 'type' );
		return array(
			'listing_pending'      => array( 'label' => __( 'Listing awaiting review', 'city-directory' ), 'to' => 'admin', 'tags' => array_merge( $listing, array( 'details' ) ) ),
			'listing_live'         => array( 'label' => __( 'Listing published without review', 'city-directory' ), 'to' => 'admin', 'tags' => array_merge( $listing, array( 'details' ) ) ),
			'listing_edited'       => array( 'label' => __( 'Owner edited a live listing', 'city-directory' ), 'to' => 'admin', 'tags' => array_merge( $listing, array( 'user_name', 'details' ) ) ),
			'listing_approved'     => array( 'label' => __( 'Listing approved (to its owner)', 'city-directory' ), 'to' => 'user', 'tags' => array_merge( $listing, array( 'user_name' ) ) ),
			'claim_pending'        => array( 'label' => __( 'Claim awaiting review', 'city-directory' ), 'to' => 'admin', 'tags' => array_merge( $listing, array( 'details', 'claims_url' ) ) ),
			'claim_auto'           => array( 'label' => __( 'Claim approved automatically', 'city-directory' ), 'to' => 'admin', 'tags' => array_merge( $listing, array( 'details', 'claims_url' ) ) ),
			'claim_approved'       => array( 'label' => __( 'Claim approved (to the claimant)', 'city-directory' ), 'to' => 'user', 'tags' => array_merge( $listing, array( 'user_name' ) ) ),
			'claim_rejected'       => array( 'label' => __( 'Claim not approved (to the claimant)', 'city-directory' ), 'to' => 'user', 'tags' => array_merge( $listing, array( 'user_name', 'reason' ) ) ),
			'review_admin'         => array( 'label' => __( 'New review (to the admin)', 'city-directory' ), 'to' => 'admin', 'tags' => array_merge( $listing, array( 'details', 'manage_url' ) ) ),
			'review_owner'         => array( 'label' => __( 'New review (to the owner)', 'city-directory' ), 'to' => 'user', 'tags' => array_merge( $listing, array( 'details', 'review_url', 'user_name' ) ) ),
			'listing_reported'     => array( 'label' => __( 'Listing reported', 'city-directory' ), 'to' => 'admin', 'tags' => array( 'listing_title', 'listing_url', 'reason', 'message', 'reporter', 'reports_url' ) ),
			'plan_ended'           => array( 'label' => __( 'Paid plan ended, listing moved to free (to the owner)', 'city-directory' ), 'to' => 'user', 'tags' => array_merge( $listing, array( 'user_name', 'package' ) ) ),
			'listing_deleted'      => array( 'label' => __( 'Owner deleted a listing', 'city-directory' ), 'to' => 'admin', 'tags' => array( 'listing_title', 'type', 'user_name' ) ),
			'account_verification' => array( 'label' => __( 'Confirm your email (new account)', 'city-directory' ), 'to' => 'user', 'tags' => array( 'user_name', 'verify_url' ) ),
			'claim_confirmation'   => array( 'label' => __( 'Confirm your claim', 'city-directory' ), 'to' => 'user', 'tags' => array( 'user_name', 'listing_title', 'verify_url' ) ),
		);
	}

	public static function tag_help() {
		return array(
			'site_name'     => __( 'The site title', 'city-directory' ),
			'site_url'      => __( 'The home page address', 'city-directory' ),
			'listing_title' => __( "The listing's name", 'city-directory' ),
			'listing_url'   => __( "The listing's page", 'city-directory' ),
			'edit_url'      => __( "The listing's edit screen", 'city-directory' ),
			'type'          => __( 'The type, e.g. Business', 'city-directory' ),
			'details'       => __( 'The built-in summary lines (who, package, rating, …)', 'city-directory' ),
			'user_name'     => __( "The recipient's or owner's name", 'city-directory' ),
			'claims_url'    => __( 'The Claims screen', 'city-directory' ),
			'manage_url'    => __( "The review's edit screen", 'city-directory' ),
			'review_url'    => __( 'The review on the listing page', 'city-directory' ),
			'reason'        => __( 'The reason given', 'city-directory' ),
			'message'       => __( "The reporter's note", 'city-directory' ),
			'reporter'      => __( "The reporter's name and email", 'city-directory' ),
			'reports_url'   => __( 'The Reports screen', 'city-directory' ),
			'verify_url'    => __( 'The confirmation link', 'city-directory' ),
			'package'       => __( 'The package the listing is now on', 'city-directory' ),
		);
	}

	public static function settings() {
		$saved = get_option( self::OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();
		return array_merge(
			array(
				'format'    => 'plain',
				'logo'      => '',
				'footer'    => '',
				'templates' => array(),
			),
			$saved
		);
	}

	/**
	 * The subject and body to send: the admin's own wording for this email when set (with its
	 * [#tags#] filled in), otherwise the built-in wording passed in.
	 *
	 * @return array{0:string, 1:string}
	 */
	public static function apply( $key, $subject, $body, array $tags = array() ) {
		$template = self::settings()['templates'][ $key ] ?? array();
		$tags     = array_merge(
			array(
				'site_name' => html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ),
				'site_url'  => home_url( '/' ),
			),
			$tags
		);
		$fill = static function ( $text ) use ( $tags ) {
			return preg_replace_callback(
				'/\[#([a-z_]+)#\]/',
				static fn( $m ) => array_key_exists( $m[1], $tags ) ? (string) $tags[ $m[1] ] : '',
				$text
			);
		};
		if ( ! empty( $template['subject'] ) ) {
			$subject = $fill( $template['subject'] );
		}
		if ( ! empty( $template['body'] ) ) {
			$body = $fill( $template['body'] );
		}
		return array( $subject, $body );
	}

	/**
	 * Sends one email in the chosen format. Every email this plugin sends comes through here.
	 *
	 * @param string|string[] $to
	 * @param string[]        $headers
	 */
	public static function mail( $to, $subject, $body, array $headers = array() ) {
		$settings = self::settings();
		if ( 'branded' !== $settings['format'] ) {
			return wp_mail( $to, $subject, $body, $headers );
		}
		$headers[] = 'Content-Type: text/html; charset=UTF-8';
		return wp_mail( $to, $subject, self::branded_html( $subject, $body, $settings ), $headers );
	}

	/** The Branded layout: the plain text, made safe and linked, in a simple branded frame. */
	public static function branded_html( $subject, $body, array $settings ) {
		$color = CD_Assets::primary_color() ?: '#185fa5';
		$logo  = $settings['logo'];
		if ( ! $logo && function_exists( 'get_custom_logo' ) && get_theme_mod( 'custom_logo' ) ) {
			$logo = (string) wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'medium' );
		}
		$site  = html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' );
		$text  = make_clickable( nl2br( esc_html( $body ) ) );
		$brand = $logo ? '<img src="' . esc_url( $logo ) . '" alt="' . esc_attr( $site ) . '" style="max-height:48px;max-width:220px;border:0" />' : '<span style="font-size:20px;font-weight:bold;color:#ffffff">' . esc_html( $site ) . '</span>';
		$foot  = '' !== $settings['footer'] ? nl2br( esc_html( $settings['footer'] ) ) : esc_html( $site ) . ' · <a href="' . esc_url( home_url( '/' ) ) . '" style="color:#666666">' . esc_html( preg_replace( '#^https?://#', '', home_url() ) ) . '</a>';
		return '<!DOCTYPE html><html><head><meta charset="UTF-8" /><title>' . esc_html( $subject ) . '</title></head>'
			. '<body style="margin:0;padding:0;background:#f4f5f7">'
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f5f7;padding:24px 0"><tr><td align="center">'
			. '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:8px;overflow:hidden;font-family:Helvetica,Arial,sans-serif">'
			. '<tr><td style="background:' . esc_attr( $color ) . ';padding:18px 24px">' . $brand . '</td></tr>'
			. '<tr><td style="padding:24px;font-size:15px;line-height:1.55;color:#222222">' . $text . '</td></tr>'
			. '<tr><td style="padding:14px 24px;border-top:1px solid #eeeeee;font-size:12px;color:#666666">' . $foot . '</td></tr>'
			. '</table></td></tr></table></body></html>';
	}

	/* ------------------------------------------------------------------ *
	 * Listings → Emails
	 * ------------------------------------------------------------------ */

	public static function add_menu() {
		add_submenu_page(
			CD_Directory_Types::MENU_SLUG,
			__( 'Emails', 'city-directory' ),
			__( 'Emails', 'city-directory' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to change emails.', 'city-directory' ), '', array( 'response' => 403 ) );
		}
		$settings = self::settings();
		include CD_PLUGIN_DIR . 'templates/admin/emails.php';
	}

	public static function handle_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to change emails.', 'city-directory' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'cd_save_emails' );
		$raw       = (array) wp_unslash( $_POST['cd_emails'] ?? array() );
		$templates = array();
		foreach ( array_keys( self::registry() ) as $key ) {
			$subject = sanitize_text_field( $raw['templates'][ $key ]['subject'] ?? '' );
			$body    = sanitize_textarea_field( $raw['templates'][ $key ]['body'] ?? '' );
			if ( '' !== $subject || '' !== $body ) {
				$templates[ $key ] = array( 'subject' => $subject, 'body' => $body );
			}
		}
		update_option(
			self::OPTION,
			array(
				'format'    => 'branded' === ( $raw['format'] ?? '' ) ? 'branded' : 'plain',
				'logo'      => esc_url_raw( trim( (string) ( $raw['logo'] ?? '' ) ) ),
				'footer'    => sanitize_textarea_field( (string) ( $raw['footer'] ?? '' ) ),
				'templates' => $templates,
			),
			false
		);
		wp_safe_redirect( add_query_arg( array( 'page' => self::PAGE_SLUG, 'saved' => 1 ), admin_url( 'admin.php' ) ) );
		exit;
	}
}

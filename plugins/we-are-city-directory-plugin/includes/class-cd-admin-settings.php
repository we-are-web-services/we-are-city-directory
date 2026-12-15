<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CD_Admin_Settings {

	const OPTION_GROUP = 'cd_settings';
	const PAGE_SLUG    = 'city-directory-settings';

	/**
	 * Every API key / ID / token field on this page, with the label shown in warnings. A browser's
	 * password manager sees a text box followed by a password box (Facebook Page ID + Page Access
	 * Token, reCAPTCHA site key + secret key, Stripe keys) as a login form and fills in the admin's
	 * saved WordPress username and password — which would then be saved as "credentials" and sent
	 * to Facebook, Google or Stripe. credential_attrs() stops the autofill; guard_credential()
	 * refuses to save the admin's own login in any of them; clear_saved_logins() removes one that
	 * was already saved before these guards existed.
	 */
	protected static function credential_fields() {
		return array(
			'cd_google_maps_api_key'         => __( 'Google Maps API Key', 'city-directory' ),
			'cd_facebook_page_id'            => __( 'Facebook Page ID', 'city-directory' ),
			'cd_facebook_page_access_token'  => __( 'Facebook Page Access Token', 'city-directory' ),
			'cd_recaptcha_site_key'          => __( 'reCAPTCHA Site Key', 'city-directory' ),
			'cd_recaptcha_secret_key'        => __( 'reCAPTCHA Secret Key', 'city-directory' ),
			'cd_turnstile_site_key'          => __( 'Turnstile Site Key', 'city-directory' ),
			'cd_turnstile_secret_key'        => __( 'Turnstile Secret Key', 'city-directory' ),
			'cd_anthropic_api_key'           => __( 'Anthropic API Key', 'city-directory' ),
			'cd_github_access_token'         => __( 'GitHub Access Token', 'city-directory' ),
			'cd_stripe_secret_key_test'      => __( 'Stripe Secret Key (Test)', 'city-directory' ),
			'cd_stripe_publishable_key_test' => __( 'Stripe Publishable Key (Test)', 'city-directory' ),
			'cd_stripe_webhook_secret_test'  => __( 'Stripe Webhook Secret (Test)', 'city-directory' ),
			'cd_stripe_secret_key_live'      => __( 'Stripe Secret Key (Live)', 'city-directory' ),
			'cd_stripe_publishable_key_live' => __( 'Stripe Publishable Key (Live)', 'city-directory' ),
			'cd_stripe_webhook_secret_live'  => __( 'Stripe Webhook Secret (Live)', 'city-directory' ),
		);
	}

	/**
	 * Attributes that keep browsers and password managers from filling a key/token field.
	 * Browsers ignore autocomplete="off" on password inputs, but honor "new-password" (a field for
	 * a new secret, never the saved login); the data-* flags are LastPass, 1Password, Bitwarden
	 * and Dashlane's own "don't touch this field" markers.
	 */
	protected static function credential_attrs( $secret ) {
		return sprintf(
			' autocomplete="%s" spellcheck="false" data-lpignore="true" data-1p-ignore="true" data-bwignore="true" data-form-type="other"',
			$secret ? 'new-password' : 'off'
		);
	}

	/**
	 * True when $value is the current admin's own WordPress password, username or email.
	 */
	protected static function is_own_login( $value ) {
		$value = trim( (string) $value );
		$user  = wp_get_current_user();
		if ( '' === $value || ! $user->exists() ) {
			return false;
		}
		return 0 === strcasecmp( $value, $user->user_login )
			|| 0 === strcasecmp( $value, $user->user_email )
			|| wp_check_password( $value, $user->user_pass, $user->ID );
	}

	/**
	 * sanitize_option_{$option} filter (after the field's own sanitizer) for every credential field.
	 */
	public static function guard_credential( $value, $option ) {
		if ( self::is_own_login( $value ) ) {
			$fields = self::credential_fields();
			add_settings_error(
				self::OPTION_GROUP,
				$option,
				/* translators: %s: field label, e.g. "Facebook Page Access Token" */
				sprintf( __( '%s was not saved: it matched your WordPress login, probably filled in by your browser\'s password manager. Paste the real value from the service instead.', 'city-directory' ), $fields[ $option ] ?? $option )
			);
			return '';
		}
		return $value;
	}

	/**
	 * Runs when the Settings page opens: clears any credential field that already holds the
	 * current admin's login (saved before guard_credential() existed) and says which ones.
	 *
	 * @return string[] Labels of the fields that were cleared.
	 */
	protected static function clear_saved_logins() {
		$cleared = array();
		foreach ( self::credential_fields() as $option => $label ) {
			if ( self::is_own_login( get_option( $option, '' ) ) ) {
				update_option( $option, '' );
				$cleared[] = $label;
			}
		}
		return $cleared;
	}

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	/**
	 * The same Google Maps + Places bundle the front-end uses, loaded here too so the Service
	 * Area fields' city-search boxes work — CD_Assets::enqueue_google_maps_script() is the
	 * shared piece that actually knows the API-key gate and script URL.
	 */
	public static function enqueue( $hook ) {
		if ( ! isset( $_GET['page'] ) || self::PAGE_SLUG !== $_GET['page'] ) {
			return;
		}
		wp_enqueue_script( 'cd-map', CD_PLUGIN_URL . 'assets/js/city-directory-map.js', array(), CD_VERSION, true );
		CD_Assets::enqueue_google_maps_script();
		// The chosen-city chips in Additional Accepted Cities are styled here.
		wp_enqueue_style( 'cd-admin', CD_PLUGIN_URL . 'assets/css/city-directory-admin.css', array(), CD_VERSION );

		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
		wp_add_inline_script( 'wp-color-picker', "jQuery(function($){ $('.cd-color-picker').wpColorPicker(); });" );
	}

	public static function add_menu() {
		add_submenu_page(
			CD_Directory_Types::MENU_SLUG,
			__( 'We Are City Hub Settings', 'city-directory' ),
			__( 'Settings', 'city-directory' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	public static function register_settings() {
		foreach ( array_keys( self::credential_fields() ) as $credential_option ) {
			add_filter( "sanitize_option_{$credential_option}", array( __CLASS__, 'guard_credential' ), 20, 2 );
		}
		register_setting( self::OPTION_GROUP, 'cd_primary_city', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( self::OPTION_GROUP, 'cd_primary_state', array( 'sanitize_callback' => array( __CLASS__, 'sanitize_state' ) ) );
		register_setting( self::OPTION_GROUP, CD_Redirects::CUSTOM_OPTION, array( 'sanitize_callback' => array( 'CD_Redirects', 'sanitize_custom' ) ) );
		register_setting( self::OPTION_GROUP, 'cd_additional_cities', array( 'sanitize_callback' => array( __CLASS__, 'sanitize_additional_cities' ) ) );
		register_setting( self::OPTION_GROUP, 'cd_primary_color', array( 'sanitize_callback' => array( __CLASS__, 'sanitize_hex_color' ), 'default' => '' ) );
		register_setting( self::OPTION_GROUP, 'cd_google_maps_api_key', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( self::OPTION_GROUP, 'cd_default_search_radius_km', array( 'sanitize_callback' => 'absint', 'default' => 25 ) );
		register_setting( self::OPTION_GROUP, 'cd_max_image_mb', array( 'sanitize_callback' => array( __CLASS__, 'sanitize_image_mb' ), 'default' => CD_Images::DEFAULT_MAX_MB ) );
		register_setting( self::OPTION_GROUP, 'cd_cluster_color_small', array( 'sanitize_callback' => array( __CLASS__, 'sanitize_hex_color' ), 'default' => '#1a73e8' ) );
		register_setting( self::OPTION_GROUP, 'cd_cluster_color_medium', array( 'sanitize_callback' => array( __CLASS__, 'sanitize_hex_color' ), 'default' => '#f9ab00' ) );
		register_setting( self::OPTION_GROUP, 'cd_cluster_color_large', array( 'sanitize_callback' => array( __CLASS__, 'sanitize_hex_color' ), 'default' => '#ea4335' ) );
		register_setting( self::OPTION_GROUP, 'cd_cluster_radius', array( 'sanitize_callback' => 'absint', 'default' => 60 ) );
		register_setting( self::OPTION_GROUP, 'cd_results_per_page', array( 'sanitize_callback' => 'absint', 'default' => 20 ) );
		register_setting( self::OPTION_GROUP, 'cd_require_moderation', array( 'sanitize_callback' => 'absint', 'default' => 1 ) );
		register_setting( self::OPTION_GROUP, CD_Reviews::TYPES_OPTION, array( 'sanitize_callback' => array( 'CD_Reviews', 'sanitize_types' ), 'default' => array() ) );
		register_setting( self::OPTION_GROUP, 'cd_claims_require_admin_review', array( 'sanitize_callback' => 'absint', 'default' => 1 ) );
		register_setting( self::OPTION_GROUP, 'cd_terms_page_id', array( 'sanitize_callback' => 'absint', 'default' => 0 ) );
		register_setting( self::OPTION_GROUP, 'cd_contact_enabled', array( 'sanitize_callback' => 'absint', 'default' => 1 ) );
		register_setting( self::OPTION_GROUP, 'cd_favourites_enabled', array( 'sanitize_callback' => 'absint', 'default' => 1 ) );
		register_setting( self::OPTION_GROUP, 'cd_notify_admin', array( 'sanitize_callback' => 'absint', 'default' => 1 ) );
		register_setting( self::OPTION_GROUP, 'cd_notify_admin_email', array( 'sanitize_callback' => 'sanitize_email' ) );
		register_setting( self::OPTION_GROUP, 'cd_notify_owners', array( 'sanitize_callback' => 'absint', 'default' => 1 ) );
		register_setting( self::OPTION_GROUP, 'cd_facebook_page_id', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( self::OPTION_GROUP, 'cd_facebook_page_access_token', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( self::OPTION_GROUP, 'cd_facebook_title_image', array( 'sanitize_callback' => 'absint', 'default' => 1 ) );
		register_setting( self::OPTION_GROUP, 'cd_recaptcha_site_key', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( self::OPTION_GROUP, 'cd_recaptcha_secret_key', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( self::OPTION_GROUP, 'cd_turnstile_site_key', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( self::OPTION_GROUP, 'cd_turnstile_secret_key', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( self::OPTION_GROUP, CD_Listing_Stats::OPTION_PROPERTY, array( 'sanitize_callback' => array( __CLASS__, 'sanitize_ga_property' ) ) );
		register_setting( self::OPTION_GROUP, CD_Listing_Stats::OPTION_KEY, array( 'sanitize_callback' => array( 'CD_Listing_Stats', 'sanitize_key' ) ) );
		register_setting( self::OPTION_GROUP, 'cd_recaptcha_threshold', array( 'sanitize_callback' => array( __CLASS__, 'sanitize_recaptcha_threshold' ), 'default' => 0.5 ) );
		register_setting( self::OPTION_GROUP, 'cd_use_ai_descriptions', array( 'sanitize_callback' => 'absint', 'default' => 0 ) );
		register_setting( self::OPTION_GROUP, 'cd_anthropic_api_key', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( self::OPTION_GROUP, 'cd_anthropic_model', array( 'sanitize_callback' => 'sanitize_text_field', 'default' => 'claude-sonnet-5' ) );
		register_setting( self::OPTION_GROUP, 'cd_github_access_token', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( self::OPTION_GROUP, 'cd_stripe_mode', array( 'sanitize_callback' => 'sanitize_text_field', 'default' => 'test' ) );
		foreach ( array( 'test', 'live' ) as $mode ) {
			register_setting( self::OPTION_GROUP, "cd_stripe_secret_key_{$mode}", array( 'sanitize_callback' => 'sanitize_text_field' ) );
			register_setting( self::OPTION_GROUP, "cd_stripe_publishable_key_{$mode}", array( 'sanitize_callback' => 'sanitize_text_field' ) );
			register_setting( self::OPTION_GROUP, "cd_stripe_webhook_secret_{$mode}", array( 'sanitize_callback' => 'sanitize_text_field' ) );
		}

		add_settings_section( 'cd_location', __( 'Service Area', 'city-directory' ), array( __CLASS__, 'section_location' ), self::PAGE_SLUG );
		add_settings_section( 'cd_branding', __( 'Branding', 'city-directory' ), '__return_false', self::PAGE_SLUG );
		add_settings_section( 'cd_main', __( 'Map & Search', 'city-directory' ), '__return_false', self::PAGE_SLUG );
		add_settings_section( 'cd_redirects', __( 'Redirects', 'city-directory' ), array( __CLASS__, 'section_redirects' ), self::PAGE_SLUG );
		add_settings_field( CD_Redirects::CUSTOM_OPTION, __( 'Old addresses', 'city-directory' ), array( __CLASS__, 'field_redirects' ), self::PAGE_SLUG, 'cd_redirects' );
		add_settings_section( 'cd_images', __( 'Listing Images', 'city-directory' ), array( __CLASS__, 'section_images' ), self::PAGE_SLUG );
		add_settings_field( 'cd_max_image_mb', __( 'Max Image File Size', 'city-directory' ), array( __CLASS__, 'field_image_mb' ), self::PAGE_SLUG, 'cd_images' );
		add_settings_section( 'cd_clustering', __( 'Map Marker Clustering', 'city-directory' ), array( __CLASS__, 'section_clustering' ), self::PAGE_SLUG );
		add_settings_section( 'cd_reviews', __( 'Reviews & Ratings', 'city-directory' ), '__return_false', self::PAGE_SLUG );
		add_settings_section( 'cd_claims', __( 'Listing Claims', 'city-directory' ), '__return_false', self::PAGE_SLUG );
		add_settings_section( 'cd_notifications', __( 'Email Notifications', 'city-directory' ), array( __CLASS__, 'section_notifications' ), self::PAGE_SLUG );
		add_settings_section( 'cd_facebook', __( 'Facebook Auto-Post', 'city-directory' ), array( __CLASS__, 'section_facebook' ), self::PAGE_SLUG );
		add_settings_section( 'cd_recaptcha', __( 'reCAPTCHA', 'city-directory' ), array( __CLASS__, 'section_recaptcha' ), self::PAGE_SLUG );
		add_settings_section( 'cd_turnstile', __( 'Cloudflare Turnstile', 'city-directory' ), array( __CLASS__, 'section_turnstile' ), self::PAGE_SLUG );
		add_settings_section( 'cd_listing_stats', __( 'Listing Stats (Google Analytics)', 'city-directory' ), array( __CLASS__, 'section_listing_stats' ), self::PAGE_SLUG );
		add_settings_section( 'cd_stripe', __( 'Stripe (Paid Packages)', 'city-directory' ), array( __CLASS__, 'section_stripe' ), self::PAGE_SLUG );
		add_settings_section( 'cd_ai_descriptions', __( 'AI Business Descriptions (Import from Google Places)', 'city-directory' ), array( __CLASS__, 'section_ai_descriptions' ), self::PAGE_SLUG );
		add_settings_section( 'cd_updates', __( 'Automatic Updates', 'city-directory' ), array( __CLASS__, 'section_updates' ), self::PAGE_SLUG );

		add_settings_field(
			'cd_primary_city',
			__( 'Primary City', 'city-directory' ),
			array( __CLASS__, 'field_primary_city' ),
			self::PAGE_SLUG,
			'cd_location'
		);
		add_settings_field(
			'cd_primary_state',
			__( 'Primary State', 'city-directory' ),
			array( __CLASS__, 'field_primary_state' ),
			self::PAGE_SLUG,
			'cd_location'
		);
		add_settings_field(
			'cd_additional_cities',
			__( 'Additional Accepted Cities', 'city-directory' ),
			array( __CLASS__, 'field_additional_cities' ),
			self::PAGE_SLUG,
			'cd_location'
		);
		add_settings_field(
			'cd_primary_color',
			__( 'Primary / Brand Color', 'city-directory' ),
			array( __CLASS__, 'field_primary_color' ),
			self::PAGE_SLUG,
			'cd_branding'
		);
		add_settings_field(
			'cd_google_maps_api_key',
			__( 'Google Maps API Key', 'city-directory' ),
			array( __CLASS__, 'field_api_key' ),
			self::PAGE_SLUG,
			'cd_main'
		);
		add_settings_field(
			'cd_default_search_radius_km',
			__( 'Default Search Radius (km)', 'city-directory' ),
			array( __CLASS__, 'field_radius' ),
			self::PAGE_SLUG,
			'cd_main'
		);
		add_settings_field(
			'cd_results_per_page',
			__( 'Results Per Page', 'city-directory' ),
			array( __CLASS__, 'field_per_page' ),
			self::PAGE_SLUG,
			'cd_main'
		);
		add_settings_field(
			'cd_require_moderation',
			__( 'Front-End Submissions', 'city-directory' ),
			array( __CLASS__, 'field_moderation' ),
			self::PAGE_SLUG,
			'cd_main'
		);
		add_settings_field(
			CD_Reviews::TYPES_OPTION,
			__( 'Reviews and Star Ratings', 'city-directory' ),
			array( __CLASS__, 'field_reviews_types' ),
			self::PAGE_SLUG,
			'cd_reviews'
		);
		add_settings_field(
			'cd_claims_require_admin_review',
			__( 'Approval', 'city-directory' ),
			array( __CLASS__, 'field_claims_require_admin_review' ),
			self::PAGE_SLUG,
			'cd_claims'
		);
		add_settings_field(
			'cd_contact_enabled',
			__( 'Contact Form', 'city-directory' ),
			array( __CLASS__, 'field_contact_enabled' ),
			self::PAGE_SLUG,
			'cd_claims'
		);
		add_settings_field(
			'cd_favourites_enabled',
			__( 'Favourites', 'city-directory' ),
			array( __CLASS__, 'field_favourites_enabled' ),
			self::PAGE_SLUG,
			'cd_claims'
		);
		add_settings_field(
			'cd_terms_page_id',
			__( 'Terms & Conditions Page', 'city-directory' ),
			array( __CLASS__, 'field_terms_page' ),
			self::PAGE_SLUG,
			'cd_claims'
		);
		add_settings_field(
			'cd_notify_admin',
			__( 'Admin Notifications', 'city-directory' ),
			array( __CLASS__, 'field_notify_admin' ),
			self::PAGE_SLUG,
			'cd_notifications'
		);
		add_settings_field(
			'cd_notify_admin_email',
			__( 'Send Admin Notifications To', 'city-directory' ),
			array( __CLASS__, 'field_notify_admin_email' ),
			self::PAGE_SLUG,
			'cd_notifications'
		);
		add_settings_field(
			'cd_notify_owners',
			__( 'Listing Owner Notifications', 'city-directory' ),
			array( __CLASS__, 'field_notify_owners' ),
			self::PAGE_SLUG,
			'cd_notifications'
		);
		add_settings_field(
			'cd_cluster_color_small',
			__( 'Small Cluster Color (< 10 listings)', 'city-directory' ),
			array( __CLASS__, 'field_cluster_color_small' ),
			self::PAGE_SLUG,
			'cd_clustering'
		);
		add_settings_field(
			'cd_cluster_color_medium',
			__( 'Medium Cluster Color (10-99 listings)', 'city-directory' ),
			array( __CLASS__, 'field_cluster_color_medium' ),
			self::PAGE_SLUG,
			'cd_clustering'
		);
		add_settings_field(
			'cd_cluster_color_large',
			__( 'Large Cluster Color (100+ listings)', 'city-directory' ),
			array( __CLASS__, 'field_cluster_color_large' ),
			self::PAGE_SLUG,
			'cd_clustering'
		);
		add_settings_field(
			'cd_cluster_radius',
			__( 'Cluster Radius (px)', 'city-directory' ),
			array( __CLASS__, 'field_cluster_radius' ),
			self::PAGE_SLUG,
			'cd_clustering'
		);
		add_settings_field(
			'cd_facebook_page_id',
			__( 'Facebook Page ID', 'city-directory' ),
			array( __CLASS__, 'field_facebook_page_id' ),
			self::PAGE_SLUG,
			'cd_facebook'
		);
		add_settings_field(
			'cd_facebook_page_access_token',
			__( 'Page Access Token', 'city-directory' ),
			array( __CLASS__, 'field_facebook_page_access_token' ),
			self::PAGE_SLUG,
			'cd_facebook'
		);
		add_settings_field(
			'cd_facebook_title_image',
			__( 'Title On The Image', 'city-directory' ),
			array( __CLASS__, 'field_facebook_title_image' ),
			self::PAGE_SLUG,
			'cd_facebook'
		);
		add_settings_field(
			'cd_recaptcha_site_key',
			__( 'Site Key', 'city-directory' ),
			array( __CLASS__, 'field_recaptcha_site_key' ),
			self::PAGE_SLUG,
			'cd_recaptcha'
		);
		add_settings_field(
			'cd_recaptcha_secret_key',
			__( 'Secret Key', 'city-directory' ),
			array( __CLASS__, 'field_recaptcha_secret_key' ),
			self::PAGE_SLUG,
			'cd_recaptcha'
		);
		add_settings_field(
			'cd_recaptcha_threshold',
			__( 'Score Threshold', 'city-directory' ),
			array( __CLASS__, 'field_recaptcha_threshold' ),
			self::PAGE_SLUG,
			'cd_recaptcha'
		);
		add_settings_field(
			'cd_turnstile_site_key',
			__( 'Site Key', 'city-directory' ),
			array( __CLASS__, 'field_turnstile_site_key' ),
			self::PAGE_SLUG,
			'cd_turnstile'
		);
		add_settings_field(
			'cd_turnstile_secret_key',
			__( 'Secret Key', 'city-directory' ),
			array( __CLASS__, 'field_turnstile_secret_key' ),
			self::PAGE_SLUG,
			'cd_turnstile'
		);
		add_settings_field(
			CD_Listing_Stats::OPTION_PROPERTY,
			__( 'GA4 Property ID', 'city-directory' ),
			array( __CLASS__, 'field_ga_property' ),
			self::PAGE_SLUG,
			'cd_listing_stats'
		);
		add_settings_field(
			CD_Listing_Stats::OPTION_KEY,
			__( 'Service Account Key', 'city-directory' ),
			array( __CLASS__, 'field_ga_key' ),
			self::PAGE_SLUG,
			'cd_listing_stats'
		);
		add_settings_field(
			'cd_stripe_mode',
			__( 'Mode', 'city-directory' ),
			array( __CLASS__, 'field_stripe_mode' ),
			self::PAGE_SLUG,
			'cd_stripe'
		);
		foreach ( array( 'test', 'live' ) as $mode ) {
			add_settings_field(
				"cd_stripe_secret_key_{$mode}",
				sprintf( __( 'Secret Key (%s)', 'city-directory' ), ucfirst( $mode ) ),
				array( __CLASS__, 'field_stripe_secret_key' ),
				self::PAGE_SLUG,
				'cd_stripe',
				array( 'mode' => $mode )
			);
			add_settings_field(
				"cd_stripe_publishable_key_{$mode}",
				sprintf( __( 'Publishable Key (%s)', 'city-directory' ), ucfirst( $mode ) ),
				array( __CLASS__, 'field_stripe_publishable_key' ),
				self::PAGE_SLUG,
				'cd_stripe',
				array( 'mode' => $mode )
			);
			add_settings_field(
				"cd_stripe_webhook_secret_{$mode}",
				sprintf( __( 'Webhook Signing Secret (%s)', 'city-directory' ), ucfirst( $mode ) ),
				array( __CLASS__, 'field_stripe_webhook_secret' ),
				self::PAGE_SLUG,
				'cd_stripe',
				array( 'mode' => $mode )
			);
		}

		add_settings_field(
			'cd_use_ai_descriptions',
			__( 'Enable', 'city-directory' ),
			array( __CLASS__, 'field_use_ai_descriptions' ),
			self::PAGE_SLUG,
			'cd_ai_descriptions'
		);
		add_settings_field(
			'cd_anthropic_api_key',
			__( 'Anthropic (Claude) API Key', 'city-directory' ),
			array( __CLASS__, 'field_anthropic_api_key' ),
			self::PAGE_SLUG,
			'cd_ai_descriptions'
		);
		add_settings_field(
			'cd_anthropic_model',
			__( 'Claude Model', 'city-directory' ),
			array( __CLASS__, 'field_anthropic_model' ),
			self::PAGE_SLUG,
			'cd_ai_descriptions'
		);

		add_settings_field(
			'cd_github_access_token',
			__( 'GitHub Access Token', 'city-directory' ),
			array( __CLASS__, 'field_github_access_token' ),
			self::PAGE_SLUG,
			'cd_updates'
		);

		self::register_extra_fields();
	}

	public static function sanitize_state( $value ) {
		$value = strtoupper( sanitize_text_field( $value ) );
		return array_key_exists( $value, CD_Locations::us_states() ) ? $value : '';
	}

	/**
	 * Re-normalizes every line to "City, ST" (title-cased city, uppercased state) and drops any
	 * malformed line outright, rather than saving whatever was typed as-is — CD_Locations parses
	 * this same option back apart on every request, so keeping it clean here means that parsing
	 * never has to guess at odd casing/spacing saved by a previous version of this form.
	 */
	public static function sanitize_additional_cities( $value ) {
		$lines = array();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $value ) as $line ) {
			$line = trim( sanitize_text_field( $line ) );
			if ( '' === $line ) {
				continue;
			}
			$parts = array_map( 'trim', explode( ',', $line, 2 ) );
			if ( count( $parts ) < 2 || '' === $parts[0] || ! array_key_exists( strtoupper( $parts[1] ), CD_Locations::us_states() ) ) {
				continue;
			}
			$lines[] = $parts[0] . ', ' . strtoupper( $parts[1] );
		}
		return implode( "\n", $lines );
	}

	public static function section_location() {
		printf(
			'<p class="description">%s</p>',
			esc_html__( 'Every listing submission must have an address in one of these cities — a single-city hub, per the product scope. Leave Primary City/State blank to accept any address (e.g. during initial setup).', 'city-directory' )
		);
	}

	/**
	 * Settings added from Phase 46 on, declared as data (extra_fields()) rather than one
	 * register_setting() + add_settings_field() + field_*() renderer each. Each entry: section,
	 * label, type (text, number, checkbox, select, color, url, textarea), default, and optionally
	 * options, help, placeholder, and new_section (title) to open a section first.
	 */
	public static function extra_fields() {
		return array(
			'cd_distance_unit'       => array(
				'section' => 'cd_main',
				'label'   => __( 'Distance Unit', 'city-directory' ),
				'type'    => 'select',
				'options' => array( 'km' => __( 'Kilometres', 'city-directory' ), 'mi' => __( 'Miles', 'city-directory' ) ),
				'default' => 'km',
				'help'    => __( 'Used for the search radius choices, the default radius above, and "X away" on cards.', 'city-directory' ),
			),
			'cd_map_language'        => array(
				'section'     => 'cd_main',
				'label'       => __( 'Map Language', 'city-directory' ),
				'type'        => 'text',
				'default'     => '',
				'placeholder' => 'en',
				'help'        => __( "A language code such as en or es for the map's labels. Blank follows each visitor's browser.", 'city-directory' ),
			),
			'cd_map_style'           => array(
				'section' => 'cd_main',
				'label'   => __( 'Map Look', 'city-directory' ),
				'type'    => 'select',
				'options' => CD_Map_Styles::choices(),
				'default' => 'default',
				'help'    => __( "The colors of the Google map on every page. Every look except Google's default also hides Google's own business icons, so your listings' pins stand out.", 'city-directory' ),
			),
			'cd_map_style_custom'    => array(
				'section'     => 'cd_main',
				'label'       => __( 'Custom Map Style', 'city-directory' ),
				'type'        => 'textarea',
				'default'     => '',
				'placeholder' => '[ { "featureType": "water", "stylers": [ { "color": "#7f9ac0" } ] } ]',
				'help'        => __( 'Used when Map Look is Custom. Paste a style in Google\'s JSON format (for example from Google\'s Map Styling Wizard). If it is not valid, the map uses Google\'s default.', 'city-directory' ),
			),
			'cd_map_lazy_load'       => array(
				'section' => 'cd_main',
				'label'   => __( 'Load Maps When Scrolled Into View', 'city-directory' ),
				'type'    => 'checkbox',
				'default' => 1,
				'help'    => __( "A map further down the page isn't drawn until the visitor scrolls near it, which makes pages quicker to open.", 'city-directory' ),
			),
			'cd_reports_enabled'     => array(
				'section' => 'cd_claims',
				'label'   => __( 'Report This Listing', 'city-directory' ),
				'type'    => 'checkbox',
				'default' => 1,
				'help'    => __( 'A small "Report this listing" form on every listing page (wrong details, closed, duplicate, spam…). Reports appear under Reports and are emailed to the admin address below.', 'city-directory' ),
			),
			'cd_owner_delete'        => array(
				'section'     => 'cd_owners',
				'new_section' => __( 'Listing Owners', 'city-directory' ),
				'label'       => __( 'Owners Can Delete Listings', 'city-directory' ),
				'type'        => 'checkbox',
				'default'     => 0,
				'help'        => __( 'Adds a "Delete Listing" button to My Listings and the edit form. It asks the owner to confirm, cancels any paid subscription first, moves the listing to the trash (you can restore it from there) and emails you. Admins can always delete listings.', 'city-directory' ),
			),
			'cd_fbbox_height'        => array(
				'section' => 'cd_owners',
				'label'   => __( 'Facebook Posts Box Height (px)', 'city-directory' ),
				'type'    => 'number',
				'default' => 600,
				'help'    => __( 'How tall the "Facebook Posts" box is once opened, from 300 to 1000. The width fits the page up to 500. Which listings get the box is set by adding the "Facebook Posts" field to a type and ticking its packages.', 'city-directory' ),
			),
			'cd_notify_owner_edits'  => array(
				'section' => 'cd_owners',
				'label'   => __( 'Email Me When Owners Edit', 'city-directory' ),
				'type'    => 'checkbox',
				'default' => 1,
				'help'    => __( "Emails the admin address (under Email Notifications) when an owner edits a listing that's already live, listing what changed. Needs Admin notifications on.", 'city-directory' ),
			),
			'cd_default_marker_icon' => array(
				'section'     => 'cd_main',
				'label'       => __( 'Default Map Marker Image', 'city-directory' ),
				'type'        => 'url',
				'default'     => '',
				'placeholder' => 'https://',
				'help'        => __( "An image URL (a small PNG or SVG, about 32×32) for markers whose category has no icon, image or color of its own. Blank uses Google's red pin.", 'city-directory' ),
			),
		);
	}

	protected static function register_extra_fields() {
		foreach ( self::extra_fields() as $key => $field ) {
			if ( ! empty( $field['new_section'] ) ) {
				add_settings_section( $field['section'], $field['new_section'], '__return_false', self::PAGE_SLUG );
			}
			register_setting(
				self::OPTION_GROUP,
				$key,
				array(
					'default'           => $field['default'],
					'sanitize_callback' => static fn( $value ) => self::sanitize_extra( $field, $value ),
				)
			);
			add_settings_field( $key, $field['label'], array( __CLASS__, 'field_extra' ), self::PAGE_SLUG, $field['section'], array( 'key' => $key, 'label_for' => $key ) );
		}
	}

	protected static function sanitize_extra( array $field, $value ) {
		switch ( $field['type'] ) {
			case 'checkbox':
				return empty( $value ) ? 0 : 1;
			case 'number':
				return '' === $value || null === $value ? $field['default'] : absint( $value );
			case 'select':
				return array_key_exists( (string) $value, $field['options'] ) ? (string) $value : $field['default'];
			case 'color':
				return self::sanitize_hex_color( $value );
			case 'url':
				return esc_url_raw( trim( (string) $value ) );
			case 'textarea':
				return sanitize_textarea_field( (string) $value );
			default:
				return sanitize_text_field( (string) $value );
		}
	}

	/** One value from extra_fields(), with its declared default. */
	public static function get( $key ) {
		$fields = self::extra_fields();
		return get_option( $key, $fields[ $key ]['default'] ?? '' );
	}

	public static function field_extra( $args ) {
		$key   = $args['key'];
		$field = self::extra_fields()[ $key ];
		$value = get_option( $key, $field['default'] );
		switch ( $field['type'] ) {
			case 'checkbox':
				printf( '<label><input type="checkbox" id="%1$s" name="%1$s" value="1" %2$s /> %3$s</label>', esc_attr( $key ), checked( 1, (int) $value, false ), esc_html__( 'Yes', 'city-directory' ) );
				break;
			case 'select':
				printf( '<select id="%1$s" name="%1$s">', esc_attr( $key ) );
				foreach ( $field['options'] as $option => $label ) {
					printf( '<option value="%s"%s>%s</option>', esc_attr( $option ), selected( (string) $value, (string) $option, false ), esc_html( $label ) );
				}
				echo '</select>';
				break;
			case 'textarea':
				printf( '<textarea id="%1$s" name="%1$s" rows="6" class="large-text">%2$s</textarea>', esc_attr( $key ), esc_textarea( (string) $value ) );
				break;
			case 'color':
				printf( '<input type="text" id="%1$s" name="%1$s" value="%2$s" class="cd-color-picker" />', esc_attr( $key ), esc_attr( (string) $value ) );
				break;
			default:
				printf(
					'<input type="%1$s" id="%2$s" name="%2$s" value="%3$s" class="%4$s" placeholder="%5$s" %6$s />',
					'number' === $field['type'] ? 'number' : ( 'url' === $field['type'] ? 'url' : 'text' ),
					esc_attr( $key ),
					esc_attr( (string) $value ),
					'number' === $field['type'] ? 'small-text' : 'regular-text',
					esc_attr( $field['placeholder'] ?? '' ),
					'number' === $field['type'] ? 'min="0"' : ''
				);
		}
		if ( ! empty( $field['help'] ) ) {
			echo '<p class="description">' . esc_html( $field['help'] ) . '</p>';
		}
	}

	public static function field_primary_city() {
		// One box that is both the saved city and its search: with a Google Maps API key, typing
		// shows city suggestions (city-directory-map.js → bindPrimaryCitySearch()), and choosing one
		// puts just the city name here and sets Primary State. Without a key it's a plain text box.
		printf(
			'<input type="text" id="cd_primary_city" class="regular-text" name="cd_primary_city" value="%s" placeholder="%s" autocomplete="off" />
			<p class="description">%s</p>',
			esc_attr( get_option( 'cd_primary_city', '' ) ),
			esc_attr__( 'Start typing a city, e.g. Goliad', 'city-directory' ),
			esc_html__( 'With a Google Maps API key (below), pick your city from the suggestions and the state is filled in for you. You can also just type the city name and choose the state yourself.', 'city-directory' )
		);
	}

	public static function field_primary_state() {
		$selected = get_option( 'cd_primary_state', '' );
		echo '<select id="cd_primary_state" name="cd_primary_state"><option value="">' . esc_html__( '— None —', 'city-directory' ) . '</option>';
		foreach ( CD_Locations::us_states() as $code => $name ) {
			printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $code ), selected( $selected, $code, false ), esc_html( $name ) );
		}
		echo '</select>';
	}

	public static function field_additional_cities() {
		$saved = (string) get_option( 'cd_additional_cities', '' );
		// With a Google Maps key the script turns the textarea into chips. Do that on the server
		// too, so the saved cities never show as a plain text box while Maps is still loading.
		// If Maps never loads, the script puts the textarea back (see bindAdditionalCitiesSearch).
		$enhanced = '' !== trim( (string) CD_Geocoding::api_key() );
		$chips    = '';
		if ( $enhanced ) {
			foreach ( preg_split( '/\r\n|\r|\n/', $saved ) as $line ) {
				$line = trim( $line );
				if ( '' !== $line ) {
					$chips .= '<li class="cd-city-chip"><span>' . esc_html( $line ) . '</span></li>';
				}
			}
		}
		printf(
			'<div class="cd-city-chips" id="cd_additional_cities_box">
				<ul id="cd_additional_cities_list" class="cd-additional-cities-list">%s</ul>
				<input type="text" id="cd_additional_cities_search" placeholder="%s" autocomplete="off" />
			</div>
			<textarea name="cd_additional_cities" id="cd_additional_cities" rows="4" cols="40" placeholder="%s"%s>%s</textarea>
			<p class="description">%s</p>',
			$chips, // Already escaped above.
			esc_attr__( 'Search for a city to add…', 'city-directory' ),
			esc_attr__( "Berclair, TX\nFannin, TX", 'city-directory' ),
			$enhanced ? ' hidden' : '',
			esc_textarea( $saved ),
			esc_html__( 'One "City, State" per line — small outlying towns considered part of this community. Not neighborhoods within the primary city; those aren\'t supported. With a Google Maps API key configured, search for a city above instead of typing lines by hand.', 'city-directory' )
		);
	}

	public static function section_redirects() {
		echo '<p>' . esc_html__( "Send visitors from an address this site used to have (for example from before a move to this plugin) to where it is now. This only applies to an address that would otherwise say Page not found, so it can never take over a working page. GeoDirectory's category and tag addresses are translated automatically and need no entry here.", 'city-directory' ) . '</p>';
	}

	public static function field_redirects() {
		printf(
			'<textarea name="%1$s" rows="8" class="large-text code" placeholder="%2$s">%3$s</textarea>
			<p class="description">%4$s</p>',
			esc_attr( CD_Redirects::CUSTOM_OPTION ),
			esc_attr( "/login/ => /log-in/\n/profile/ => /my-listings/" ),
			esc_textarea( get_option( CD_Redirects::CUSTOM_OPTION, '' ) ),
			esc_html__( 'One per line: the old address, then =>, then the new address (a path on this site such as /log-in/, or a full web address). Lines starting with # are ignored.', 'city-directory' )
		);
	}

	public static function field_api_key() {
		$value = get_option( 'cd_google_maps_api_key', '' );
		printf(
			'<input type="text" class="regular-text" name="cd_google_maps_api_key" value="%s" placeholder="AIza…"' . self::credential_attrs( false ) . ' />
			<p class="description">%s</p>',
			esc_attr( $value ),
			esc_html__( 'Enable three APIs on this key\'s Google Cloud project: Maps JavaScript API, Geocoding API, and Places API (New). The older "Places API" isn\'t needed. Restricting the key to just those APIs is fine, but don\'t add a website (HTTP referrer) restriction: geocoding and the Google Places import run from this server, not the browser, and would be blocked.', 'city-directory' )
		);
	}

	public static function sanitize_image_mb( $value ) {
		$value = round( (float) $value, 2 );
		return $value > 0 ? min( 20, max( 0.25, $value ) ) : CD_Images::DEFAULT_MAX_MB;
	}

	public static function section_images() {
		echo '<p>' . esc_html(
			sprintf(
				/* translators: 1: max pixel size, e.g. 1920, 2: recommended width, 3: recommended height */
				__( 'Applies to every Featured Image, Additional Image and Image Upload field on the listing forms. Photos wider or taller than %1$dpx are scaled down to %1$dpx, in the browser before uploading and again when stored, so a phone photo usually ends up around 300–600 KB and fits well under the limit. Featured images must be landscape; %2$d × %3$d is recommended.', 'city-directory' ),
				CD_Images::MAX_DIMENSION,
				1920,
				1080
			)
		) . '</p>';
	}

	public static function field_image_mb() {
		printf(
			'<input type="number" min="0.25" max="20" step="0.25" name="cd_max_image_mb" value="%1$s" class="small-text" /> MB <p class="description">%2$s</p>',
			esc_attr( (string) get_option( 'cd_max_image_mb', CD_Images::DEFAULT_MAX_MB ) ),
			esc_html(
				sprintf(
					/* translators: %s: the server's own upload limit, e.g. "64 MB" */
					__( 'Per image, after the automatic resize. 2 MB is recommended. Your server allows uploads up to %s, so a higher setting than that has no effect.', 'city-directory' ),
					size_format( wp_max_upload_size() )
				)
			)
		);
	}

	public static function field_radius() {
		printf(
			'<input type="number" min="1" name="cd_default_search_radius_km" value="%d" class="small-text" /> %s',
			(int) get_option( 'cd_default_search_radius_km', 25 ),
			esc_html( 'mi' === CD_Units::unit() ? __( 'miles', 'city-directory' ) : __( 'km', 'city-directory' ) )
		);
	}

	public static function field_per_page() {
		printf(
			'<input type="number" min="1" name="cd_results_per_page" value="%d" />',
			(int) get_option( 'cd_results_per_page', 20 )
		);
	}

	public static function field_moderation() {
		printf(
			'<label><input type="checkbox" name="cd_require_moderation" value="1" %s /> %s</label>',
			checked( 1, (int) get_option( 'cd_require_moderation', 1 ), false ),
			esc_html__( 'Hold front-end listing submissions for admin approval before publishing', 'city-directory' )
		);
	}

	/** One row per type: its own Reviews and Star ratings switches (Phase 49). */
	public static function field_reviews_types() {
		echo '<table class="widefat striped" style="max-width:560px"><thead><tr><th>' . esc_html__( 'Custom post type', 'city-directory' ) . '</th><th>' . esc_html__( 'Reviews', 'city-directory' ) . '</th><th>' . esc_html__( 'Star ratings', 'city-directory' ) . '</th></tr></thead><tbody>';
		foreach ( CD_Directory_Types::all( false ) as $type ) {
			$settings = CD_Reviews::type_settings( $type['post_type'] );
			$name     = CD_Reviews::TYPES_OPTION . '[' . $type['post_type'] . ']';
			printf(
				'<tr><td>%1$s</td><td><label><input type="checkbox" name="%2$s[reviews]" value="1" %3$s /> %4$s</label></td><td><label><input type="checkbox" name="%2$s[ratings]" value="1" %5$s /> %6$s</label></td></tr>',
				esc_html( $type['name_plural'] ),
				esc_attr( $name ),
				checked( $settings['reviews'], true, false ),
				esc_html__( 'Allow reviews', 'city-directory' ),
				checked( $settings['ratings'], true, false ),
				esc_html__( 'Show star ratings', 'city-directory' )
			);
		}
		echo '</tbody></table>';
		echo '<p class="description">' . esc_html__( 'Both are off unless you switch them on for a type. Star ratings need reviews on. With reviews off, the review form and existing reviews are hidden and new ones are refused even if sent directly. To close reviews on just one listing, use that listing\'s own Discussion setting in the editor.', 'city-directory' ) . '</p>';
	}

	public static function field_claims_require_admin_review() {
		printf(
			'<label><input type="checkbox" name="cd_claims_require_admin_review" value="1" %s /> %s</label>
			<p class="description">%s</p>',
			checked( 1, (int) get_option( 'cd_claims_require_admin_review', 1 ), false ),
			esc_html__( 'Require manual admin approval for listing claims', 'city-directory' ),
			esc_html__( 'When off, a claim is approved automatically the moment the claimant confirms it by email — no admin action needed. When on (default), confirming a claim only moves it into the Claims review queue.', 'city-directory' )
		);
	}

	public static function section_notifications() {
		printf(
			'<p class="description">%s</p>',
			esc_html__( 'Sent through WordPress\'s normal wp_mail(), so they go out through whatever mail plugin this site uses (e.g. Postmark) — that plugin also decides the "From" address. Their wording and the Plain/Branded look are set on Listings → Emails. Account and claim confirmation emails are always sent and aren\'t affected by these settings.', 'city-directory' )
		);
	}

	public static function field_notify_admin() {
		printf(
			'<label><input type="checkbox" name="cd_notify_admin" value="1" %s /> %s</label>
			<p class="description">%s</p>',
			checked( 1, (int) get_option( 'cd_notify_admin', 1 ), false ),
			esc_html__( 'Email the admin about new activity', 'city-directory' ),
			esc_html__( 'A listing is waiting for review (or went live without needing one), a claim is waiting for review (or was auto-approved), or a new review is posted. Changes you make yourself while logged in as an admin — including CSV and Google Places imports — never send these.', 'city-directory' )
		);
	}

	public static function field_notify_admin_email() {
		printf(
			'<input type="email" class="regular-text" name="cd_notify_admin_email" value="%s" placeholder="%s" />
			<p class="description">%s</p>',
			esc_attr( get_option( 'cd_notify_admin_email', '' ) ),
			esc_attr( get_option( 'admin_email' ) ),
			esc_html__( 'Leave blank to use the site\'s Administration Email Address (Settings → General).', 'city-directory' )
		);
	}

	public static function field_notify_owners() {
		printf(
			'<label><input type="checkbox" name="cd_notify_owners" value="1" %s /> %s</label>
			<p class="description">%s</p>',
			checked( 1, (int) get_option( 'cd_notify_owners', 1 ), false ),
			esc_html__( 'Email listing owners about their listings', 'city-directory' ),
			esc_html__( 'Their listing is approved and live, their claim is approved or rejected, or a new review on their listing is published. Replaces WordPress\'s own generic "new comment" emails for listing reviews.', 'city-directory' )
		);
	}

	public static function field_contact_enabled() {
		printf(
			'<label><input type="checkbox" name="cd_contact_enabled" value="1" %s /> %s</label>
			<p class="description">%s</p>',
			checked( 1, (int) get_option( 'cd_contact_enabled', 1 ), false ),
			esc_html__( 'Show a "Contact" form on claimed listings', 'city-directory' ),
			esc_html__( 'Visitors can message the business from its listing page; it\'s emailed to the listing owner\'s account email, which is never shown on the page. Not shown on listings that are still claimable (they show the Claim box instead). Protected by reCAPTCHA when configured, and a limit of 5 messages per visitor per hour.', 'city-directory' )
		);
	}

	public static function field_favourites_enabled() {
		printf(
			'<input type="hidden" name="cd_favourites_enabled" value="0" /><label><input type="checkbox" name="cd_favourites_enabled" value="1" %s /> %s</label>
			<p class="description">%s</p>',
			checked( 1, (int) get_option( 'cd_favourites_enabled', 1 ), false ),
			esc_html__( 'Show a thumbs-up on listings so visitors can keep favourites', 'city-directory' ),
			esc_html__( 'No account or login: each visitor\'s picks are kept in their own browser only (up to 100), and nothing is stored on this site. They see them on the Favourites page. A display can also hide the button with its own "Thumbs-up" card setting.', 'city-directory' )
		);
	}

	public static function field_terms_page() {
		$selected = (int) get_option( 'cd_terms_page_id', 0 );
		printf( '<select name="cd_terms_page_id"><option value="0">%s</option>', esc_html__( '— None —', 'city-directory' ) );
		foreach ( get_pages( array( 'sort_column' => 'post_title' ) ) as $page ) {
			printf( '<option value="%1$d" %2$s>%3$s</option>', $page->ID, selected( $selected, $page->ID, false ), esc_html( $page->post_title ) );
		}
		echo '</select>
			<p class="description">' . esc_html__( 'Linked from the claim-confirmation email and the claim form, if set.', 'city-directory' ) . '</p>';
	}

	/**
	 * @return string|null The Terms page's permalink, or null if none is configured.
	 */
	public static function terms_page_url() {
		$page_id = (int) get_option( 'cd_terms_page_id', 0 );
		if ( ! $page_id ) {
			return null;
		}
		$url = get_permalink( $page_id );
		return $url ?: null;
	}

	public static function sanitize_hex_color( $value ) {
		$value = sanitize_hex_color( $value );
		return $value ?: '';
	}

	public static function section_clustering() {
		printf(
			'<p class="description">%s</p>',
			esc_html__( 'Nearby listings on the map collapse into a numbered cluster marker, colored by how many listings it contains, rather than overlapping individual pins.', 'city-directory' )
		);
	}

	public static function field_primary_color() {
		printf(
			'<input type="text" class="cd-color-picker" name="cd_primary_color" value="%s" />
			<p class="description">%s</p>',
			esc_attr( CD_Assets::primary_color() ),
			esc_html__( 'Recolors the hub\'s buttons, active tabs and highlights, with any theme. With the We Are City Hub theme it also recolors the site\'s links, and it\'s the same setting as that theme\'s Customizer → We Are City Hub Branding color, so changing it in either place changes both. Clear it to go back to the default blue.', 'city-directory' )
		);
	}

	public static function field_cluster_color_small() {
		printf(
			'<input type="text" class="cd-color-picker" name="cd_cluster_color_small" value="%s" />',
			esc_attr( get_option( 'cd_cluster_color_small', '#1a73e8' ) )
		);
	}

	public static function field_cluster_color_medium() {
		printf(
			'<input type="text" class="cd-color-picker" name="cd_cluster_color_medium" value="%s" />',
			esc_attr( get_option( 'cd_cluster_color_medium', '#f9ab00' ) )
		);
	}

	public static function field_cluster_color_large() {
		printf(
			'<input type="text" class="cd-color-picker" name="cd_cluster_color_large" value="%s" />',
			esc_attr( get_option( 'cd_cluster_color_large', '#ea4335' ) )
		);
	}

	public static function field_cluster_radius() {
		printf(
			'<input type="number" min="10" max="200" name="cd_cluster_radius" value="%d" />
			<p class="description">%s</p>',
			(int) get_option( 'cd_cluster_radius', 60 ),
			esc_html__( 'How close markers (in pixels, at the current zoom level) need to be before they merge into a cluster. Higher = more aggressive clustering.', 'city-directory' )
		);
	}

	public static function section_facebook() {
		printf(
			'<p class="description">%s</p>',
			esc_html__( 'Every listing of a custom post type with "Auto-post new listings to Facebook" enabled (Custom Post Types → edit a type) posts to this one Facebook Page the moment it\'s first published — one Page per site, matching this plugin\'s single-city-per-install scope. Generate a long-lived Page Access Token via Facebook\'s Graph API Explorer, using a Facebook App you create once in Meta for Developers (no App Review needed for a Page you personally admin) — it needs the pages_manage_posts and pages_read_engagement permissions.', 'city-directory' )
		);
	}

	public static function field_facebook_page_id() {
		printf(
			'<input type="text" class="regular-text" name="cd_facebook_page_id" value="%s" placeholder="%s"' . self::credential_attrs( false ) . ' />',
			esc_attr( get_option( 'cd_facebook_page_id', '' ) ),
			esc_attr__( 'Numbers only, e.g. 123456789012345', 'city-directory' )
		);
	}

	public static function field_facebook_page_access_token() {
		printf(
			'<input type="password" class="regular-text" name="cd_facebook_page_access_token" value="%s" placeholder="%s"' . self::credential_attrs( true ) . ' />',
			esc_attr( get_option( 'cd_facebook_page_access_token', '' ) ),
			esc_attr__( 'Paste your Page Access Token (starts with EAA…)', 'city-directory' )
		);
	}

	public static function field_facebook_title_image() {
		printf(
			'<label><input type="checkbox" name="cd_facebook_title_image" value="1" %s /> %s</label><p class="description">%s</p>',
			checked( 1, (int) get_option( 'cd_facebook_title_image', 1 ), false ),
			esc_html__( 'Put the listing title on its Featured Image in Facebook posts', 'city-directory' ),
			esc_html__( 'The image is darkened and the title is written across it in white. Turn this off to post the Featured Image as it is. Applies to every type.', 'city-directory' )
		);
	}

	public static function sanitize_recaptcha_threshold( $value ) {
		$value = (float) $value;
		return ( $value > 0 && $value <= 1 ) ? $value : 0.5;
	}

	public static function section_recaptcha() {
		printf(
			'<p class="description">%s</p>',
			esc_html__( 'Google reCAPTCHA v3 — invisible, score-based bot protection for account registration, listing submission, and this plugin\'s own login form (add the [cd_login] shortcode to any Page to use it as an alternative to the default WordPress login screen). Get a site key and secret key from https://www.google.com/recaptcha/admin (choose "reCAPTCHA v3"). Leave both blank to leave every one of these forms exactly as they behave today, with no CAPTCHA at all.', 'city-directory' )
		);
	}

	public static function field_recaptcha_site_key() {
		printf(
			'<input type="text" class="regular-text" name="cd_recaptcha_site_key" value="%s" placeholder="%s"' . self::credential_attrs( false ) . ' />',
			esc_attr( get_option( 'cd_recaptcha_site_key', '' ) ),
			esc_attr__( 'Paste your site key (starts with 6L…)', 'city-directory' )
		);
	}

	public static function field_recaptcha_secret_key() {
		printf(
			'<input type="password" class="regular-text" name="cd_recaptcha_secret_key" value="%s" placeholder="%s"' . self::credential_attrs( true ) . ' />',
			esc_attr( get_option( 'cd_recaptcha_secret_key', '' ) ),
			esc_attr__( 'Paste your secret key (starts with 6L…)', 'city-directory' )
		);
	}

	public static function field_recaptcha_threshold() {
		printf(
			'<input type="number" min="0.1" max="1" step="0.1" name="cd_recaptcha_threshold" value="%s" />
			<p class="description">%s</p>',
			esc_attr( CD_Recaptcha::score_threshold() ),
			esc_html__( 'reCAPTCHA v3 scores every visitor from 0.0 (almost certainly a bot) to 1.0 (almost certainly human), with no visible checkbox or challenge either way. A submission scoring below this is blocked. 0.5 is Google\'s own suggested default — raise it if spam is still getting through, lower it if real visitors are being blocked.', 'city-directory' )
		);
	}

	public static function section_turnstile() {
		printf(
			'<p class="description">%s</p>',
			esc_html__( 'Cloudflare Turnstile is a second bot check that works together with reCAPTCHA. Most visitors see nothing; suspicious ones get a small checkbox. It covers account registration, listing submission, claims, contact messages and reports (not the login form). A form is accepted only if every check you have turned on passes. Get a free site key and secret key in the Cloudflare dashboard under Turnstile (add this site\'s domain, widget mode "Managed"). Leave both blank to leave Turnstile off.', 'city-directory' )
		);
	}

	public static function field_turnstile_site_key() {
		printf(
			'<input type="text" class="regular-text" name="cd_turnstile_site_key" value="%s" placeholder="%s"' . self::credential_attrs( false ) . ' />',
			esc_attr( get_option( 'cd_turnstile_site_key', '' ) ),
			esc_attr__( 'Paste your site key (starts with 0x…)', 'city-directory' )
		);
	}

	public static function field_turnstile_secret_key() {
		printf(
			'<input type="password" class="regular-text" name="cd_turnstile_secret_key" value="%s" placeholder="%s"' . self::credential_attrs( true ) . ' />',
			esc_attr( get_option( 'cd_turnstile_secret_key', '' ) ),
			esc_attr__( 'Paste your secret key (starts with 0x…)', 'city-directory' )
		);
	}

	public static function section_listing_stats() {
		printf(
			'<p class="description">%s</p>',
			esc_html__( 'Shows a "Listing Stats" box (page views, visitors, where visits came from) on a listing page to its owner when the listing is Featured, and to administrators on any listing. It reads Google Analytics 4 through a read-only service account. In Google Cloud, turn on the "Google Analytics Data API", create a service account and a JSON key, then in Google Analytics add the service account\'s email as a Viewer on this site\'s property. Paste the property ID and the whole JSON key here. Leave both blank to leave the box off.', 'city-directory' )
		);
		if ( CD_Listing_Stats::is_configured() ) {
			printf(
				'<p><strong>%s</strong> %s</p>',
				esc_html__( 'Saved. Service account:', 'city-directory' ),
				esc_html( CD_Listing_Stats::service_account_email() )
			);
		}
	}

	public static function sanitize_ga_property( $value ) {
		return preg_replace( '/\D+/', '', (string) $value );
	}

	public static function field_ga_property() {
		printf(
			'<input type="text" class="regular-text" name="%s" value="%s" placeholder="%s"' . self::credential_attrs( false ) . ' />',
			esc_attr( CD_Listing_Stats::OPTION_PROPERTY ),
			esc_attr( CD_Listing_Stats::property_id() ),
			esc_attr__( 'Numbers only, from Admin > Property details', 'city-directory' )
		);
	}

	public static function field_ga_key() {
		$saved = null !== CD_Listing_Stats::credentials();
		printf(
			'<textarea class="large-text code" rows="4" name="%s" placeholder="%s"' . self::credential_attrs( true ) . '></textarea><p class="description">%s</p>',
			esc_attr( CD_Listing_Stats::OPTION_KEY ),
			esc_attr( $saved ? __( 'A key is saved. Paste a new key here only to replace it.', 'city-directory' ) : __( 'Paste the whole JSON key file', 'city-directory' ) ),
			esc_html__( 'The key is never shown again after saving.', 'city-directory' )
		);
	}

	public static function section_stripe() {
		$webhook_url = rest_url( 'city-directory/v1/stripe-webhook' );
		printf(
			'<p class="description">%s<br /><code>%s</code></p>',
			esc_html__( 'Point a webhook endpoint at your Stripe Dashboard (Developers → Webhooks) to this URL, listening for: customer.subscription.created, customer.subscription.updated, customer.subscription.deleted, invoice.paid, invoice.payment_failed.', 'city-directory' ),
			esc_html( $webhook_url )
		);
	}

	public static function field_stripe_mode() {
		$mode = get_option( 'cd_stripe_mode', 'test' );
		printf(
			'<select name="cd_stripe_mode">
				<option value="test" %s>%s</option>
				<option value="live" %s>%s</option>
			</select>
			<p class="description">%s</p>',
			selected( $mode, 'test', false ),
			esc_html__( 'Test', 'city-directory' ),
			selected( $mode, 'live', false ),
			esc_html__( 'Live', 'city-directory' ),
			esc_html__( 'Which set of keys below is actually used for checkout right now.', 'city-directory' )
		);
	}

	public static function field_stripe_secret_key( $args ) {
		$option = "cd_stripe_secret_key_{$args['mode']}";
		printf(
			'<input type="password" class="regular-text" name="%1$s" value="%2$s" placeholder="sk_%3$s_…"' . self::credential_attrs( true ) . ' />',
			esc_attr( $option ),
			esc_attr( get_option( $option, '' ) ),
			esc_attr( $args['mode'] )
		);
	}

	public static function field_stripe_publishable_key( $args ) {
		$option = "cd_stripe_publishable_key_{$args['mode']}";
		printf(
			'<input type="text" class="regular-text" name="%1$s" value="%2$s" placeholder="pk_%3$s_…"' . self::credential_attrs( false ) . ' />',
			esc_attr( $option ),
			esc_attr( get_option( $option, '' ) ),
			esc_attr( $args['mode'] )
		);
	}

	public static function field_stripe_webhook_secret( $args ) {
		$option = "cd_stripe_webhook_secret_{$args['mode']}";
		printf(
			'<input type="password" class="regular-text" name="%1$s" value="%2$s" placeholder="whsec_…"' . self::credential_attrs( true ) . ' />',
			esc_attr( $option ),
			esc_attr( get_option( $option, '' ) )
		);
	}

	public static function section_ai_descriptions() {
		printf(
			'<p class="description">%s</p>',
			esc_html__( 'Optional — used by Custom Post Types → Import from Google Places when writing each imported business\'s description. When off, or with no API key set, the plain summary Google itself provides is used instead (or a blank description, if Google has none). Get an API key from console.anthropic.com → API Keys.', 'city-directory' )
		);
	}

	public static function field_use_ai_descriptions() {
		printf(
			'<label><input type="checkbox" name="cd_use_ai_descriptions" value="1" %s /> %s</label>',
			checked( 1, (int) get_option( 'cd_use_ai_descriptions', 0 ), false ),
			esc_html__( 'Use Claude AI to write imported listings\' descriptions', 'city-directory' )
		);
	}

	public static function field_anthropic_api_key() {
		printf(
			'<input type="password" class="regular-text" name="cd_anthropic_api_key" value="%s" placeholder="sk-ant-…"' . self::credential_attrs( true ) . ' />',
			esc_attr( get_option( 'cd_anthropic_api_key', '' ) )
		);
	}

	public static function field_anthropic_model() {
		printf(
			'<input type="text" class="regular-text" name="cd_anthropic_model" value="%s" placeholder="claude-sonnet-5" />
			<p class="description">%s</p>',
			esc_attr( get_option( 'cd_anthropic_model', 'claude-sonnet-5' ) ),
			esc_html__( 'Current model IDs are listed at docs.anthropic.com/en/docs/about-claude/models — claude-sonnet-5 is a good, inexpensive default for short listing descriptions.', 'city-directory' )
		);
	}

	/**
	 * CD_Updates (city-directory.php) is what actually reads this option — this field just
	 * gives the owner somewhere to paste the token, same "credentials gate the feature, stored
	 * as a plain option, read where it's needed" convention as every other integration on this
	 * page (Stripe, reCAPTCHA, Facebook, Google Maps).
	 */
	public static function section_updates() {
		printf(
			'<p class="description">%s</p>',
			esc_html__( 'This plugin and the companion theme each check their own GitHub repository for updates (we-are-web-services/we-are-city-directory-plugin and we-are-web-services/we-are-city-directory-theme — lean mirrors kept in sync with the real development repo) and let you install them the same way as any WordPress.org plugin, right from the Plugins/Themes screen. Both repos are private, so a GitHub personal access token is required here for the check itself to work — generate a fine-grained token while signed in to the GitHub account that owns these repositories (we-are-web-services), with read-only Contents access on just those two (GitHub → Settings → Developer settings → Personal access tokens → Fine-grained tokens). The same token is used by both the plugin and the theme.', 'city-directory' )
		);
	}

	public static function field_github_access_token() {
		printf(
			'<input type="password" class="regular-text" name="cd_github_access_token" value="%s" placeholder="github_pat_…"' . self::credential_attrs( true ) . ' />',
			esc_attr( get_option( 'cd_github_access_token', '' ) )
		);
	}

	public static function render_page() {
		$cleared = self::clear_saved_logins();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'We Are City Hub Settings', 'city-directory' ); ?></h1>
			<?php
			// This page isn't under WordPress's own Settings menu, which is the only place core
			// prints settings errors/"Settings saved" on its own.
			settings_errors( self::OPTION_GROUP );
			// Standard pages the plugin needs to find but cannot (Phase 61): information only.
			foreach ( CD_Standard_Pages::status_notes() as $standard_page_note ) {
				echo '<div class="notice notice-warning"><p>' . esc_html( $standard_page_note ) . '</p></div>';
			}
			?>
			<?php if ( $cleared ) : ?>
				<div class="notice notice-warning">
					<p>
						<?php
						printf(
							/* translators: %s: comma-separated field labels */
							esc_html__( 'Cleared: %s. They held your WordPress login, most likely filled in by your browser\'s password manager. Paste the real values from each service and save. If any of these were saved while holding your password, consider changing your WordPress password.', 'city-directory' ),
							esc_html( implode( ', ', $cleared ) )
						);
						?>
					</p>
				</div>
			<?php endif; ?>
			<form method="post" action="options.php" autocomplete="off">
				<?php
				settings_fields( self::OPTION_GROUP );
				do_settings_sections( self::PAGE_SLUG );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}
}

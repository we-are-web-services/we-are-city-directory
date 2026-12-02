<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Icons (Phase 55): Dashicons (WordPress's own set) and Font Awesome Free 7, bundled in
 * assets/vendor/font-awesome. Every icon the site shows — categories, badges, custom fields —
 * is stored as a class string and drawn through html():
 *   "dashicons-store"          → <span class="dashicons dashicons-store">
 *   "fa-solid fa-mug-hot"      → <i class="fa-solid fa-mug-hot">  (also fa-regular, fa-brands)
 *   "fi:pack/icon"           → one of the owner's Flaticon icons (CD_Flaticon, Phase 112), drawn as a one-color mask
 * A directory type's own icon stays Dashicons-only: WordPress's admin menu can't show anything else.
 *
 * Font Awesome is registered under the handle "cd-font-awesome", the same handle the companion
 * theme uses for its own copy, so a page never loads it twice. On the front end it's only loaded
 * when the site actually uses a Font Awesome icon somewhere (fa_in_use()); browsers then only
 * download the font files for the styles a page shows.
 */
class CD_Icons {

	const FA_HANDLE   = 'cd-font-awesome';
	const FA_VERSION  = '7.3.1';
	const IN_USE_KEY  = 'cd_fa_in_use';
	const DASHICON_RE = '/^dashicons-[a-z0-9-]+$/';
	const FA_RE       = '/^fa-(solid|regular|brands) fa-[a-z0-9-]+$/';

	public static function init() {
		// Priority 1, before the theme's own registration, so one copy is used on every page.
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register' ), 1 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'register' ), 1 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue_front' ), 20 );
		foreach ( array( 'added_term_meta', 'updated_term_meta', 'deleted_term_meta' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'forget_in_use' ) );
		}
		add_action( 'cd_custom_fields_changed', array( __CLASS__, 'forget_in_use' ) );
	}

	public static function register() {
		wp_register_style( self::FA_HANDLE, CD_PLUGIN_URL . 'assets/vendor/font-awesome/css/all.min.css', array(), self::FA_VERSION );
	}

	public static function is_dashicon( $icon ) {
		return (bool) preg_match( self::DASHICON_RE, (string) $icon );
	}

	public static function is_flaticon( $icon ) {
		return (bool) preg_match( CD_Flaticon::ICON_RE, (string) $icon );
	}

	public static function is_fa( $icon ) {
		return (bool) preg_match( self::FA_RE, (string) $icon );
	}

	/** The icon if it's a valid Dashicon or Font Awesome class string, otherwise ''. */
	public static function sanitize( $icon ) {
		$icon = trim( preg_replace( '/\s+/', ' ', (string) $icon ) );
		return self::is_dashicon( $icon ) || self::is_fa( $icon ) || self::is_flaticon( $icon ) ? $icon : '';
	}

	/** The icon's markup (decorative, hidden from screen readers), or '' for an invalid one. */
	public static function html( $icon, $extra_class = '' ) {
		$icon  = self::sanitize( $icon );
		$extra = $extra_class ? ' ' . $extra_class : '';
		if ( self::is_dashicon( $icon ) ) {
			return '<span class="dashicons ' . esc_attr( $icon . $extra ) . '" aria-hidden="true"></span>';
		}
		if ( self::is_flaticon( $icon ) ) {
			if ( ! CD_Flaticon::exists( $icon ) ) {
				return '';
			}
			$url = esc_url( CD_Flaticon::url_for( $icon ) );
			return '<span class="cd-flat' . esc_attr( $extra ) . '" style="-webkit-mask-image:url(' . $url . ');mask-image:url(' . $url . ')" aria-hidden="true"></span>';
		}
		if ( self::is_fa( $icon ) ) {
			wp_enqueue_style( self::FA_HANDLE ); // In case the page-level check below missed it.
			return '<i class="cd-fa ' . esc_attr( $icon . $extra ) . '" aria-hidden="true"></i>';
		}
		return '';
	}

	/**
	 * Whether any category, badge or custom field uses a Font Awesome icon, cached until one of
	 * them changes.
	 */
	public static function fa_in_use() {
		$cached = get_transient( self::IN_USE_KEY );
		if ( false !== $cached ) {
			return 'yes' === $cached;
		}
		global $wpdb;
		$used = (bool) $wpdb->get_var( "SELECT 1 FROM {$wpdb->termmeta} WHERE ( meta_key = 'cd_icon' AND meta_value LIKE 'fa-%' ) OR ( meta_key = 'cd_badge_style' AND meta_value LIKE '%\"fa-%' ) LIMIT 1" );
		if ( ! $used && class_exists( 'CD_Custom_Fields' ) ) {
			$used = (bool) $wpdb->get_var( 'SELECT 1 FROM ' . CD_Custom_Fields::table_name() . " WHERE settings LIKE '%\"icon\":\"fa-%' LIMIT 1" );
		}
		set_transient( self::IN_USE_KEY, $used ? 'yes' : 'no', DAY_IN_SECONDS );
		return $used;
	}

	public static function forget_in_use() {
		delete_transient( self::IN_USE_KEY );
	}

	public static function maybe_enqueue_front() {
		// A listing page always draws icons (the contact tiles, Phase 82), whatever the site's own fields use.
		$post_types = wp_list_pluck( CD_Directory_Types::all( true ), 'post_type' );
		$on_listing = $post_types && is_singular( $post_types );
		if ( wp_style_is( 'cd-city-directory', 'enqueued' ) && ( $on_listing || self::fa_in_use() ) ) {
			wp_enqueue_style( self::FA_HANDLE );
		}
	}

	/* ------------------------------------------------------------------ *
	 * Picker (admin)
	 * ------------------------------------------------------------------ */

	/**
	 * Everything an icon picker on the current admin screen needs: Font Awesome's stylesheet, the
	 * picker script, and the icon lists (Dashicons inline; Font Awesome's ~2,000 icons as a JSON
	 * file the browser fetches once and caches).
	 */
	public static function enqueue_picker() {
		self::register();
		wp_enqueue_style( 'dashicons' );
		wp_enqueue_style( self::FA_HANDLE );
		wp_enqueue_script( 'cd-icon-picker', CD_PLUGIN_URL . 'assets/js/city-directory-icon-picker.js', array(), CD_VERSION, true );
		wp_localize_script(
			'cd-icon-picker',
			'cdIconPicker',
			array(
				'dashicons' => CD_Directory_Types::dashicon_names(),
				'faUrl'     => CD_PLUGIN_URL . 'assets/vendor/font-awesome/icons.json?ver=' . self::FA_VERSION,
				'flatUrl'   => CD_Flaticon::has_icons() ? CD_Flaticon::index_url() : '',
				'flatBase'  => CD_Flaticon::url(),
				'i18n'      => array(
					'all'        => __( 'All', 'city-directory' ),
					'dashicons'  => __( 'WordPress', 'city-directory' ),
					'solid'      => __( 'Solid', 'city-directory' ),
					'regular'    => __( 'Outline', 'city-directory' ),
					'brands'     => __( 'Brands', 'city-directory' ),
					'flaticon'   => __( 'Flaticon', 'city-directory' ),
					'allPacks'   => __( 'All packs', 'city-directory' ),
					'more'       => __( 'Showing the first %d. Search to find more.', 'city-directory' ),
					'none'       => __( 'No icons match that search.', 'city-directory' ),
					'loading'    => __( 'Loading icons…', 'city-directory' ),
				),
			)
		);
	}
}

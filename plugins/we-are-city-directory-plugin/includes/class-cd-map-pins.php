<?php
/**
 * Map pins with category icons (Phase 110).
 *
 * A pin is drawn on the fly: the owner's teardrop in the TYPE's color (blue businesses, green events, orange
 * non-profits, red points of interest, each changeable), with a solid black icon in the white circle taken from
 * the CATEGORY's Icon field (Font Awesome Solid, bundled as one small SVG file per icon). A category with no
 * icon uses its type's default icon, so a new category never leaves a gap; a category Image still wins (a
 * pin image uploaded on purpose), and a category Color overrides the type color for that category.
 *
 * Also the routes behind the repeatable "new categories get pins" process: list a type's categories with the
 * icon each uses, search the icon names, and set many category icons in one call (administrators only).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CD_Map_Pins {

	const OPTION     = 'cd_type_pins';
	const STYLE      = 'cd_pin_style';
	const TRANSIENT  = 'cd_pin_glyphs';
	const MENU_SLUG  = 'city-directory-map-pins';

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ), 30 );
		add_action( 'admin_post_cd_save_map_pins', array( __CLASS__, 'handle_save' ) );
		add_action( 'added_term_meta', array( __CLASS__, 'maybe_flush' ), 10, 3 );
		add_action( 'updated_term_meta', array( __CLASS__, 'maybe_flush' ), 10, 3 );
		add_action( 'deleted_term_meta', array( __CLASS__, 'maybe_flush' ), 10, 3 );
		add_action( 'update_option_' . self::OPTION, array( __CLASS__, 'flush_cache' ) );
	}

	/* ------------------------------------------------------------------ *
	 * Types: color and default icon
	 * ------------------------------------------------------------------ */

	/** The pin colors of the owner's four pin files, by the seeded types' post types. */
	protected static function default_colors() {
		return array(
			'cd_business'        => '#002868',
			'cd_event'           => '#006837',
			'cd_non-profit'      => '#ff6700',
			'cd_pointofinterest' => '#ff0000',
		);
	}

	protected static function default_icons() {
		return array(
			'cd_business'        => 'store',
			'cd_event'           => 'calendar-days',
			'cd_non-profit'      => 'hand-holding-heart',
			'cd_pointofinterest' => 'landmark',
		);
	}

	/** @return array{color:string,icon:string} for a type: what was saved, else the owner's color and icon, else the brand color and a plain pin. */
	public static function type_settings( $post_type ) {
		$saved  = get_option( self::OPTION, array() );
		$saved  = is_array( $saved ) && isset( $saved[ $post_type ] ) && is_array( $saved[ $post_type ] ) ? $saved[ $post_type ] : array();
		$colors = self::default_colors();
		$icons  = self::default_icons();
		$color  = sanitize_hex_color( (string) ( $saved['color'] ?? '' ) ) ?: ( $colors[ $post_type ] ?? '' );
		$icon   = self::valid_name( (string) ( $saved['icon'] ?? '' ) ) ?: ( $icons[ $post_type ] ?? 'location-dot' );
		return array(
			'color' => $color ?: '#002147',
			'icon'  => self::glyph( $icon ) ? $icon : 'location-dot',
		);
	}

	/* ------------------------------------------------------------------ *
	 * Icons: the bundled Font Awesome Solid files
	 * ------------------------------------------------------------------ */

	public static function dir() {
		return CD_PLUGIN_DIR . 'assets/vendor/fontawesome-solid-svg/';
	}

	/** A Font Awesome icon name (letters, digits, hyphens) or a Flaticon one ("fi:pack/icon"), or '' when it is neither. */
	public static function valid_name( $name ) {
		$name = strtolower( trim( (string) $name ) );
		if ( 0 === strpos( $name, 'fi:' ) ) {
			return preg_match( CD_Flaticon::ICON_RE, $name ) ? $name : '';
		}
		return preg_match( '/^[a-z0-9]+(-[a-z0-9]+)*$/', $name ) ? $name : '';
	}

	/** The icon name from a stored class such as "fa-solid fa-mug-hot", or '' for a Dashicon or anything else. */
	public static function name_from_class( $class ) {
		if ( 0 === strpos( trim( (string) $class ), 'fi:' ) ) {
			return self::valid_name( $class ); // A Flaticon icon is its own name.
		}
		if ( preg_match( '/\bfa-(?:solid|regular|brands)\s+fa-([a-z0-9-]+)/', (string) $class, $m ) ) {
			return self::valid_name( $m[1] );
		}
		return '';
	}

	/**
	 * @return array|null width, height and drawing of an icon: a Font Awesome path, or for a Flaticon icon its clean shapes
	 *                    (markup starting with "<") followed by the viewBox's left and top.
	 */
	public static function glyph( $name ) {
		static $cache = array();
		$name = self::valid_name( $name );
		if ( '' === $name ) {
			return null;
		}
		if ( 0 === strpos( $name, 'fi:' ) ) {
			return CD_Flaticon::glyph( $name );
		}
		if ( array_key_exists( $name, $cache ) ) {
			return $cache[ $name ];
		}
		$file = self::dir() . $name . '.svg';
		$out  = null;
		if ( is_readable( $file ) ) {
			$svg = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			if ( preg_match( '/viewBox="0 0 (\d+) (\d+)"/', $svg, $vb ) && preg_match( '/<path[^>]*\sd="([^"]+)"/', $svg, $d ) ) {
				$out = array( (int) $vb[1], (int) $vb[2], $d[1] );
			}
		}
		$cache[ $name ] = $out;
		return $out;
	}

	/**
	 * Give a category an icon (a Font Awesome Solid name), or clear it with a blank name. Returns false
	 * for a name that is not one of the bundled icons. Callers flush the glyph cache afterwards.
	 */
	public static function set_category_icon( $term_id, $icon ) {
		$icon = trim( (string) $icon );
		if ( '' === $icon ) {
			delete_term_meta( $term_id, CD_Category_Meta::ICON );
			return true;
		}
		$name = self::valid_name( $icon );
		if ( ! $name || ! self::glyph( $name ) ) {
			return false;
		}
		update_term_meta( $term_id, CD_Category_Meta::ICON, 0 === strpos( $name, 'fi:' ) ? $name : 'fa-solid fa-' . $name );
		return true;
	}

	/** Every bundled icon name, sorted (the icon browser lists these). */
	public static function all_icon_names() {
		$names = array();
		foreach ( (array) glob( self::dir() . '*.svg' ) as $file ) {
			$names[] = basename( $file, '.svg' );
		}
		sort( $names );
		return $names;
	}

	/** Icon names containing $q (blank: none), for finding an icon to use. */
	public static function search_icons( $q, $limit = 60 ) {
		$q = strtolower( trim( (string) $q ) );
		if ( '' === $q ) {
			return array();
		}
		$names = array();
		foreach ( (array) glob( self::dir() . '*.svg' ) as $file ) {
			$name = basename( $file, '.svg' );
			if ( false !== strpos( $name, $q ) ) {
				$names[] = $name;
			}
		}
		sort( $names );
		return array_slice( $names, 0, $limit );
	}

	/* ------------------------------------------------------------------ *
	 * What the map script gets (cdSettings)
	 * ------------------------------------------------------------------ */

	public static function style() {
		return 'icon' === get_option( self::STYLE, 'classic' ) ? 'icon' : 'classic';
	}

	/** Every icon a category or a type uses, with its path, so the map can draw any pin without another request. */
	public static function used_glyphs() {
		$cached = get_transient( self::TRANSIENT );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		global $wpdb;
		$names = array();
		foreach ( (array) $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT meta_value FROM {$wpdb->termmeta} WHERE meta_key = %s", CD_Category_Meta::ICON ) ) as $class ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$name = self::name_from_class( $class );
			if ( $name ) {
				$names[ $name ] = true;
			}
		}
		foreach ( CD_Directory_Types::all( false ) as $type ) {
			$names[ self::type_settings( $type['post_type'] )['icon'] ] = true;
		}
		$glyphs = array();
		foreach ( array_keys( $names ) as $name ) {
			$glyph = self::glyph( $name );
			if ( $glyph ) {
				$glyphs[ $name ] = $glyph;
			}
		}
		set_transient( self::TRANSIENT, $glyphs, DAY_IN_SECONDS );
		return $glyphs;
	}

	public static function flush_cache() {
		delete_transient( self::TRANSIENT );
	}

	public static function maybe_flush( $meta_id, $object_id, $meta_key ) {
		if ( CD_Category_Meta::ICON === $meta_key ) {
			self::flush_cache();
		}
	}

	/** The part of cdSettings the pins need. */
	public static function script_settings() {
		$types = array();
		foreach ( CD_Directory_Types::all( false ) as $type ) {
			$types[ $type['post_type'] ] = self::type_settings( $type['post_type'] );
		}
		return array(
			'pinStyle'  => self::style(),
			'pinTypes'  => (object) $types,
			'pinGlyphs' => (object) ( 'icon' === self::style() ? self::used_glyphs() : array() ),
		);
	}

	/* ------------------------------------------------------------------ *
	 * The pin picture (the same drawing the map script makes), for the admin preview
	 * ------------------------------------------------------------------ */

	public static function svg( $color, array $glyph ) {
		list( $w, $h, $d ) = $glyph;
		$box   = 19.5;
		$k     = $box / max( $w, $h );
		$tx    = 25 - $w * $k / 2;
		$ty    = 24.85 - $h * $k / 2;
		$c     = esc_attr( $color );
		$shape = '<path fill="#000" transform="translate(' . round( $tx, 2 ) . ' ' . round( $ty, 2 ) . ') scale(' . round( $k, 5 ) . ')" d="' . esc_attr( $d ) . '"/>';
		if ( 0 === strpos( $d, '<' ) ) { // A Flaticon icon: its clean shapes, moved so the viewBox's corner is the origin.
			$shape = '<g fill="#000" transform="translate(' . round( $tx, 2 ) . ' ' . round( $ty, 2 ) . ') scale(' . round( $k, 5 ) . ') translate(' . round( -(float) ( $glyph[3] ?? 0 ), 4 ) . ' ' . round( -(float) ( $glyph[4] ?? 0 ), 4 ) . ')">' . $d . '</g>';
		}
		return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 50 73" width="38" height="56">'
			. '<path fill="' . $c . '" fill-opacity="0.74" d="M9.83,24.82A15.12,15.12,0,0,1,25,9.75V0A24.92,24.92,0,0,0,0,24.83c0,.32,0,.68.05,1.07A21.27,21.27,0,0,0,2.88,35L25,73V39.88A15.11,15.11,0,0,1,9.83,24.82Z"/>'
			. '<path fill="' . $c . '" d="M25,0V9.75h0a15.07,15.07,0,1,1,0,30.13h0V73L47.12,35A21.27,21.27,0,0,0,50,25.9c0-.39,0-.75,0-1.07A24.92,24.92,0,0,0,25,0Z"/>'
			. '<circle fill="#fff" cx="25" cy="24.85" r="15.49"/>'
			. $shape . '</svg>';
	}

	/** What a category's pin uses: the category color else the type's; the category icon else the type's. */
	public static function category_pin( $post_type, $term_id ) {
		$type  = self::type_settings( $post_type );
		$name  = self::name_from_class( CD_Category_Meta::icon( $term_id ) );
		$color = CD_Category_Meta::color( $term_id ) ?: $type['color'];
		return array(
			'color'    => $color,
			'icon'     => $name && self::glyph( $name ) ? $name : $type['icon'],
			'own_icon' => (bool) ( $name && self::glyph( $name ) ),
		);
	}

	/* ------------------------------------------------------------------ *
	 * REST: the routes behind the repeatable process (administrators only)
	 * ------------------------------------------------------------------ */

	public static function register_routes() {
		$can = static function () {
			return current_user_can( 'manage_options' );
		};
		register_rest_route(
			'city-directory/v1',
			'/pins/categories',
			array(
				'methods'             => 'GET',
				'permission_callback' => $can,
				'callback'            => array( __CLASS__, 'rest_categories' ),
				'args'                => array( 'post_type' => array( 'type' => 'string', 'required' => true ) ),
			)
		);
		register_rest_route(
			'city-directory/v1',
			'/pins/category-icons',
			array(
				'methods'             => 'POST',
				'permission_callback' => $can,
				'callback'            => array( __CLASS__, 'rest_set_icons' ),
			)
		);
		register_rest_route(
			'city-directory/v1',
			'/pins/icons',
			array(
				'methods'             => 'GET',
				'permission_callback' => $can,
				'callback'            => static function ( $request ) {
					return array( 'icons' => self::search_icons( (string) $request->get_param( 'q' ) ) );
				},
			)
		);
	}

	/** A type's categories with the icon each pin uses and whether it is the category's own. */
	public static function rest_categories( $request ) {
		$post_type = sanitize_key( (string) $request->get_param( 'post_type' ) );
		if ( ! CD_Directory_Types::is_registered( $post_type ) ) {
			return new WP_Error( 'cd_bad_type', 'Unknown type.', array( 'status' => 400 ) );
		}
		$terms = get_terms( array( 'taxonomy' => CD_Directory_Types::category_tax( $post_type ), 'hide_empty' => false, 'orderby' => 'name' ) );
		if ( is_wp_error( $terms ) ) {
			return $terms;
		}
		$type = self::type_settings( $post_type );
		$out  = array();
		foreach ( $terms as $term ) {
			$pin   = self::category_pin( $post_type, $term->term_id );
			$out[] = array(
				'id'        => (int) $term->term_id,
				'slug'      => $term->slug,
				'name'      => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ),
				'count'     => (int) $term->count,
				'icon'      => $pin['own_icon'] ? $pin['icon'] : '',
				'pin_icon'  => $pin['icon'],
				'has_image' => '' !== CD_Category_Meta::image_url( $term->term_id ),
			);
		}
		return array( 'post_type' => $post_type, 'type' => $type, 'categories' => $out );
	}

	/**
	 * Body: {"post_type":"cd_business","items":[{"slug":"bakery","icon":"cake-candles"}, ...]}. An icon of ""
	 * clears the category's icon (it then uses its type's). Icons are checked against the bundled set.
	 */
	public static function rest_set_icons( $request ) {
		$post_type = sanitize_key( (string) $request->get_param( 'post_type' ) );
		$items     = $request->get_param( 'items' );
		if ( ! CD_Directory_Types::is_registered( $post_type ) || ! is_array( $items ) ) {
			return new WP_Error( 'cd_bad_request', 'Needs post_type and items.', array( 'status' => 400 ) );
		}
		$tax     = CD_Directory_Types::category_tax( $post_type );
		$updated = 0;
		$skipped = array();
		foreach ( $items as $item ) {
			$slug = sanitize_title( (string) ( $item['slug'] ?? '' ) );
			$term = $slug ? get_term_by( 'slug', $slug, $tax ) : false;
			if ( ! $term ) {
				$skipped[] = array( 'slug' => $slug, 'reason' => 'no such category' );
				continue;
			}
			$icon = (string) ( $item['icon'] ?? '' );
			if ( self::set_category_icon( $term->term_id, $icon ) ) {
				$updated++;
			} else {
				$skipped[] = array( 'slug' => $slug, 'reason' => 'no such icon: ' . $icon );
			}
		}
		self::flush_cache();
		return array( 'updated' => $updated, 'skipped' => $skipped );
	}

	/* ------------------------------------------------------------------ *
	 * Admin screen: Listings > Map Pins
	 * ------------------------------------------------------------------ */

	public static function add_menu() {
		add_submenu_page(
			CD_Directory_Types::MENU_SLUG,
			__( 'Map Pins', 'city-directory' ),
			__( 'Map Pins', 'city-directory' ),
			'manage_options',
			self::MENU_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	public static function handle_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not authorized.', 'city-directory' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'cd_save_map_pins' );
		$saved = array();
		foreach ( CD_Directory_Types::all( false ) as $type ) {
			$key              = $type['post_type'];
			$saved[ $key ] = array(
				'color' => sanitize_hex_color( (string) wp_unslash( $_POST['pin_color'][ $key ] ?? '' ) ) ?: '',
				'icon'  => self::valid_name( (string) wp_unslash( $_POST['pin_icon'][ $key ] ?? '' ) ),
			);
		}
		$bad = 0;
		foreach ( (array) ( $_POST['cat_icon'] ?? array() ) as $post_type => $rows ) {
			if ( ! CD_Directory_Types::is_registered( sanitize_key( $post_type ) ) || ! is_array( $rows ) ) {
				continue;
			}
			foreach ( $rows as $term_id => $icon ) {
				$term_id = (int) $term_id;
				$icon    = (string) wp_unslash( $icon );
				$now     = self::name_from_class( CD_Category_Meta::icon( $term_id ) );
				if ( self::valid_name( $icon ) === $now ) { // unchanged (both blank counts too)
					continue;
				}
				if ( ! self::set_category_icon( $term_id, $icon ) ) {
					$bad++;
				}
			}
		}
		update_option( self::OPTION, $saved );
		update_option( self::STYLE, 'icon' === ( $_POST['pin_style'] ?? '' ) ? 'icon' : 'classic' );
		self::flush_cache();
		wp_safe_redirect( add_query_arg( array( 'page' => self::MENU_SLUG, 'saved' => 1, 'bad_icons' => $bad ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not authorized.', 'city-directory' ), '', array( 'response' => 403 ) );
		}
		wp_enqueue_script( 'cd-pins', CD_PLUGIN_URL . 'assets/js/city-directory-pins.js', array(), CD_VERSION, true );
		wp_enqueue_script( 'cd-map-pins-admin', CD_PLUGIN_URL . 'assets/js/city-directory-map-pins-admin.js', array( 'cd-pins' ), CD_VERSION, true );
		wp_localize_script(
			'cd-map-pins-admin',
			'cdMapPinsAdmin',
			array(
				'icons'    => self::all_icon_names(),
				'svgBase'  => CD_PLUGIN_URL . 'assets/vendor/fontawesome-solid-svg/',
				'termsUrl' => CD_PLUGIN_URL . 'assets/vendor/font-awesome/icons.json?ver=' . CD_Icons::FA_VERSION,
				'flatUrl'  => CD_Flaticon::has_icons() ? CD_Flaticon::index_url() : '',
				'flatBase' => CD_Flaticon::url(),
			)
		);
		include CD_PLUGIN_DIR . 'templates/admin/map-pins.php';
	}
}

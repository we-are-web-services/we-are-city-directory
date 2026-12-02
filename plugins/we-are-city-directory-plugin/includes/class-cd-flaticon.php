<?php
/**
 * Flaticon icons (Phase 112): the owner's own icon packs as one more set in every category icon picker.
 *
 * The icon files are NOT part of the plugin (Flaticon's licence does not allow handing them out, and the plugin is
 * published to a public update repo). They are uploaded on the site itself, under Listings > Map Pins > Flaticon
 * icons, as the zip files Flaticon gives out (only each zip's svg folder is used) or as loose .svg files, and live in
 * wp-content/uploads/cd-flaticon/<pack>/<icon>.svg.
 *
 * Every upload is rebuilt, never copied: the SVG is parsed, only plain shapes (path, circle, ellipse, rect, polygon,
 * g, with a numeric-only transform) are kept, every other element or attribute (script, style, image, links, ids,
 * event handlers) is dropped, and the icon is written back as a small clean file with one viewBox. An icon that
 * needs colors, strokes, clipping or gradients to look right cannot be drawn as a one-color pin icon, so it is
 * skipped and reported rather than imported badly.
 *
 * A category stores such an icon as "fi:<pack>/<icon>" (CD_Icons accepts it next to the Dashicons and Font Awesome
 * classes). Lists and the picker draw it as a one-color mask, so it follows the text color; a map pin draws its
 * shapes in black inside the white circle, like the Font Awesome icons.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CD_Flaticon {

	const SUBDIR       = 'cd-flaticon';
	const ICON_RE      = '/^fi:([a-z0-9]+(?:-[a-z0-9]+)*)\/([a-z0-9]+(?:-[a-z0-9]+)*)$/';
	const MAX_SVG      = 204800; // bytes per icon
	const MAX_ENTRIES  = 3000;   // files looked at in one zip
	const MENU_ACTION  = 'cd_flaticon_import';

	/** Tags kept, with the attributes each may carry. */
	protected static function allowed() {
		return array(
			'g'       => array( 'transform' ),
			'path'    => array( 'd', 'transform' ),
			'circle'  => array( 'cx', 'cy', 'r', 'transform' ),
			'ellipse' => array( 'cx', 'cy', 'rx', 'ry', 'transform' ),
			'rect'    => array( 'x', 'y', 'width', 'height', 'rx', 'ry', 'transform' ),
			'polygon' => array( 'points', 'transform' ),
		);
	}

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
		add_action( 'admin_post_' . self::MENU_ACTION, array( __CLASS__, 'handle_import' ) );
		add_action( 'admin_post_cd_flaticon_delete', array( __CLASS__, 'handle_delete' ) );
	}

	/* ------------------------------------------------------------------ *
	 * Where the files live
	 * ------------------------------------------------------------------ */

	public static function dir() {
		$u = wp_upload_dir( null, false );
		return trailingslashit( $u['basedir'] ) . self::SUBDIR . '/';
	}

	public static function url() {
		$u = wp_upload_dir( null, false );
		return trailingslashit( $u['baseurl'] ) . self::SUBDIR . '/';
	}

	/** @return array{0:string,1:string}|null pack and icon slug from a stored "fi:pack/icon" value. */
	public static function parse( $value ) {
		return preg_match( self::ICON_RE, (string) $value, $m ) ? array( $m[1], $m[2] ) : null;
	}

	public static function file_for( $value ) {
		$p = self::parse( $value );
		return $p ? self::dir() . $p[0] . '/' . $p[1] . '.svg' : '';
	}

	public static function url_for( $value ) {
		$p = self::parse( $value );
		return $p ? self::url() . $p[0] . '/' . $p[1] . '.svg' : '';
	}

	public static function exists( $value ) {
		$file = self::file_for( $value );
		return '' !== $file && is_readable( $file );
	}

	/* ------------------------------------------------------------------ *
	 * Cleaning one SVG (pure: no WordPress calls)
	 * ------------------------------------------------------------------ */

	/**
	 * Rebuild an SVG as a clean one-color icon.
	 *
	 * @return array{w:float,h:float,minx:float,miny:float,inner:string}|string the parts, or a short reason it was refused.
	 */
	public static function clean_svg( $svg ) {
		$svg = (string) $svg;
		if ( '' === $svg || strlen( $svg ) > self::MAX_SVG ) {
			return 'empty or too large';
		}
		if ( false !== stripos( $svg, '<!ENTITY' ) || false !== stripos( $svg, '<script' ) ) {
			return 'not a plain SVG';
		}
		if ( ! class_exists( 'DOMDocument' ) ) {
			return 'the server has no XML support';
		}
		$dom  = new DOMDocument();
		$prev = libxml_use_internal_errors( true );
		$ok   = $dom->loadXML( $svg, LIBXML_NONET | LIBXML_NOBLANKS );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev );
		$root = $ok ? $dom->documentElement : null;
		if ( ! $root || 'svg' !== strtolower( $root->localName ) ) {
			return 'not an SVG';
		}
		if ( ! preg_match( '/^\s*(-?[0-9.]+(?:e-?[0-9]+)?)[\s,]+(-?[0-9.]+(?:e-?[0-9]+)?)[\s,]+([0-9.]+(?:e-?[0-9]+)?)[\s,]+([0-9.]+(?:e-?[0-9]+)?)\s*$/i', (string) $root->getAttribute( 'viewBox' ), $vb ) ) {
			return 'no viewBox';
		}
		$w = (float) $vb[3];
		$h = (float) $vb[4];
		if ( $w <= 0 || $h <= 0 ) {
			return 'bad viewBox';
		}
		$count = 0;
		$inner = '';
		foreach ( $root->childNodes as $child ) {
			$part = self::clean_node( $child, $count );
			if ( is_string( $part ) && 0 === strpos( $part, 'ERR:' ) ) {
				return substr( $part, 4 );
			}
			$inner .= $part;
		}
		if ( 0 === $count ) {
			return 'no shapes';
		}
		return array(
			'w'     => $w,
			'h'     => $h,
			'minx'  => (float) $vb[1],
			'miny'  => (float) $vb[2],
			'inner' => $inner,
		);
	}

	/** One node as clean markup, '' for harmless leftovers (text, comments, title), or "ERR:reason" for anything unsafe or not one-color. */
	protected static function clean_node( $node, &$count ) {
		if ( XML_ELEMENT_NODE !== $node->nodeType ) {
			return '';
		}
		$tag = strtolower( $node->localName );
		if ( in_array( $tag, array( 'title', 'desc', 'metadata' ), true ) ) {
			return '';
		}
		$allowed = self::allowed();
		if ( 'path' === $tag && '' === trim( $node->getAttribute( 'd' ) ) ) {
			return ''; // An empty path draws nothing.
		}
		if ( ! isset( $allowed[ $tag ] ) ) {
			return 'ERR:uses <' . preg_replace( '/[^a-z]/', '', $tag ) . '>';
		}
		// One-color only: no strokes, no "none" fills, no colors other than black.
		$style = strtolower( (string) $node->getAttribute( 'style' ) );
		if ( $node->hasAttribute( 'stroke' ) || false !== strpos( $style, 'stroke' ) || false !== strpos( $style, 'fill:none' ) || false !== strpos( $style, 'fill: none' ) ) {
			return 'ERR:drawn with strokes';
		}
		if ( $node->hasAttribute( 'fill' ) && ! preg_match( '/^(#000|#000000|black|rgb\(\s*0\s*,\s*0\s*,\s*0\s*\))$/i', trim( $node->getAttribute( 'fill' ) ) ) ) {
			return 'ERR:uses colors';
		}
		$attrs = '';
		foreach ( $allowed[ $tag ] as $name ) {
			if ( ! $node->hasAttribute( $name ) ) {
				continue;
			}
			$value = trim( $node->getAttribute( $name ) );
			if ( ! self::attr_ok( $name, $value ) ) {
				return 'ERR:unusual ' . $name;
			}
			$attrs .= ' ' . $name . '="' . htmlspecialchars( $value, ENT_QUOTES ) . '"';
		}
		if ( 'g' !== $tag ) {
			$count++;
		}
		$kids = '';
		foreach ( $node->childNodes as $child ) {
			$part = self::clean_node( $child, $count );
			if ( is_string( $part ) && 0 === strpos( $part, 'ERR:' ) ) {
				return $part;
			}
			$kids .= $part;
		}
		return '<' . $tag . $attrs . ( '' === $kids ? '/>' : '>' . $kids . '</' . $tag . '>' );
	}

	protected static function attr_ok( $name, $value ) {
		if ( strlen( $value ) > self::MAX_SVG ) {
			return false;
		}
		switch ( $name ) {
			case 'd':
				return (bool) preg_match( '/^[MmLlHhVvCcSsQqTtAaZz0-9eE.,\s+-]+$/', $value );
			case 'points':
				return (bool) preg_match( '/^[0-9eE.,\s+-]+$/', $value );
			case 'transform':
				return (bool) preg_match( '/^(matrix|translate|scale|rotate)\([-0-9eE.,\s+]+\)$/', $value );
			default: // cx cy r rx ry x y width height
				return (bool) preg_match( '/^-?[0-9]*\.?[0-9]+(?:[eE][-+]?[0-9]+)?$/', $value );
		}
	}

	/** A clean icon's file contents. */
	public static function build_file( array $parts ) {
		return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="' . self::num( $parts['minx'] ) . ' ' . self::num( $parts['miny'] ) . ' ' . self::num( $parts['w'] ) . ' ' . self::num( $parts['h'] ) . '">' . $parts['inner'] . '</svg>';
	}

	protected static function num( $n ) {
		return rtrim( rtrim( number_format( (float) $n, 4, '.', '' ), '0' ), '.' );
	}

	/* ------------------------------------------------------------------ *
	 * Names
	 * ------------------------------------------------------------------ */

	/** "4583171-farming" or "4583171-farming (1).zip" → "4583171-farming". */
	public static function pack_slug( $name ) {
		$name = preg_replace( '/\.(zip|svg)$/i', '', (string) $name );
		$name = preg_replace( '/\s*\(\d+\)\s*$/', '', $name );
		$slug = strtolower( trim( preg_replace( '/[^a-z0-9]+/i', '-', $name ), '-' ) );
		return $slug;
	}

	/** "030-trailer.svg" → "trailer". */
	public static function icon_slug( $filename ) {
		$base = preg_replace( '/\.svg$/i', '', basename( (string) $filename ) );
		$base = preg_replace( '/^\d+[-_ ]+/', '', $base );
		return strtolower( trim( preg_replace( '/[^a-z0-9]+/i', '-', $base ), '-' ) );
	}

	/** "4583171-farming" → "Farming". */
	public static function base_title( $pack ) {
		$words = preg_replace( '/^\d+-/', '', (string) $pack );
		return str_replace( ' And ', ' and ', ucwords( str_replace( '-', ' ', $words ) ) );
	}

	/* ------------------------------------------------------------------ *
	 * Importing
	 * ------------------------------------------------------------------ */

	/**
	 * Add icons to a pack from [ filename => svg text ].
	 *
	 * @return array{added:int,skipped:array<int,array{file:string,reason:string}>}
	 */
	public static function add_icons( $pack, array $files ) {
		$pack = self::pack_slug( $pack );
		$out  = array( 'added' => 0, 'skipped' => array() );
		if ( '' === $pack ) {
			$out['skipped'][] = array( 'file' => '', 'reason' => 'no pack name' );
			return $out;
		}
		$dir = self::dir() . $pack . '/';
		if ( ! wp_mkdir_p( $dir ) ) {
			$out['skipped'][] = array( 'file' => '', 'reason' => 'could not create the uploads folder' );
			return $out;
		}
		$seen = array();
		ksort( $files );
		foreach ( $files as $filename => $text ) {
			$slug = self::icon_slug( $filename );
			if ( '' === $slug ) {
				$out['skipped'][] = array( 'file' => (string) $filename, 'reason' => 'no usable name' );
				continue;
			}
			$parts = self::clean_svg( $text );
			if ( is_string( $parts ) ) {
				$out['skipped'][] = array( 'file' => (string) $filename, 'reason' => $parts );
				continue;
			}
			$target = $slug;
			// The same name twice in one upload (hat, hat-1 are different; "hat" twice is not): re-uploading replaces, a clash inside one upload gets a number.
			$n = 2;
			while ( isset( $seen[ $pack . '/' . $target ] ) ) {
				$target = $slug . '-' . $n++;
			}
			$seen[ $pack . '/' . $target ] = true;
			file_put_contents( $dir . $target . '.svg', self::build_file( $parts ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			$out['added']++;
		}
		return $out;
	}

	/** Read a Flaticon zip: every <anything>/svg/*.svg becomes an icon of the pack named after the zip. */
	public static function import_zip( $path, $zip_name ) {
		$result = array( 'pack' => self::pack_slug( $zip_name ), 'added' => 0, 'skipped' => array() );
		if ( ! class_exists( 'ZipArchive' ) ) {
			$result['skipped'][] = array( 'file' => $zip_name, 'reason' => 'the server cannot open zip files; upload the .svg files instead' );
			return $result;
		}
		$zip = new ZipArchive();
		if ( true !== $zip->open( $path ) ) {
			$result['skipped'][] = array( 'file' => $zip_name, 'reason' => 'not a readable zip' );
			return $result;
		}
		$files = array();
		$limit = min( $zip->numFiles, self::MAX_ENTRIES );
		for ( $i = 0; $i < $limit; $i++ ) {
			$stat = $zip->statIndex( $i );
			$name = isset( $stat['name'] ) ? (string) $stat['name'] : '';
			if ( ! preg_match( '#(^|/)svg/[^/]+\.svg$#i', $name ) || false !== strpos( $name, '..' ) ) {
				continue;
			}
			if ( ! empty( $stat['size'] ) && $stat['size'] > self::MAX_SVG ) {
				$result['skipped'][] = array( 'file' => basename( $name ), 'reason' => 'too large' );
				continue;
			}
			$text = $zip->getFromIndex( $i );
			if ( false !== $text ) {
				$files[ basename( $name ) ] = $text;
			}
		}
		$zip->close();
		if ( ! $files ) {
			$result['skipped'][] = array( 'file' => $zip_name, 'reason' => 'no svg folder inside' );
			return $result;
		}
		$add               = self::add_icons( $result['pack'], $files );
		$result['added']   = $add['added'];
		$result['skipped'] = array_merge( $result['skipped'], $add['skipped'] );
		return $result;
	}

	/* ------------------------------------------------------------------ *
	 * The list (index.json, rebuilt after every change) and the glyph for a pin
	 * ------------------------------------------------------------------ */

	/** @return array<int,array{id:string,title:string,count:int}> */
	public static function packs() {
		$out = array();
		foreach ( (array) glob( self::dir() . '*', GLOB_ONLYDIR ) as $d ) {
			$id    = basename( $d );
			$count = count( (array) glob( $d . '/*.svg' ) );
			if ( $count ) {
				$out[ $id ] = array( 'id' => $id, 'title' => self::base_title( $id ), 'count' => $count );
			}
		}
		// Two packs with the same name (Flaticon has several "farming" sets) are told apart by their number.
		$titles = array_count_values( wp_list_pluck( $out, 'title' ) );
		foreach ( $out as $id => $pack ) {
			if ( $titles[ $pack['title'] ] > 1 && preg_match( '/^(\d+)-/', $id, $m ) ) {
				$out[ $id ]['title'] .= ' (' . $m[1] . ')';
			}
		}
		uasort( $out, static function ( $a, $b ) {
			return strcasecmp( $a['title'], $b['title'] );
		} );
		return array_values( $out );
	}

	/** Rewrite index.json: what the pickers load. Returns the number of icons. */
	public static function rebuild_index() {
		$packs = self::packs();
		$icons = array();
		foreach ( $packs as $pack ) {
			$files = (array) glob( self::dir() . $pack['id'] . '/*.svg' );
			sort( $files );
			foreach ( $files as $file ) {
				$slug    = basename( $file, '.svg' );
				$icons[] = array( $pack['id'], $slug, str_replace( '-', ' ', $slug ) );
			}
		}
		wp_mkdir_p( self::dir() );
		file_put_contents( self::dir() . 'index.json', wp_json_encode( array( 'packs' => $packs, 'icons' => $icons ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( class_exists( 'CD_Map_Pins' ) ) {
			CD_Map_Pins::flush_cache();
		}
		if ( class_exists( 'CD_Icons' ) ) {
			CD_Icons::forget_in_use();
		}
		return count( $icons );
	}

	public static function has_icons() {
		return is_readable( self::dir() . 'index.json' ) && (bool) glob( self::dir() . '*/*.svg' );
	}

	public static function index_url() {
		$file = self::dir() . 'index.json';
		return self::url() . 'index.json?ver=' . ( is_readable( $file ) ? (int) filemtime( $file ) : 0 );
	}

	/** @return array{0:float,1:float,2:string,3:float,4:float}|null width, height, shapes, and the viewBox's left and top. */
	public static function glyph( $value ) {
		static $cache = array();
		if ( array_key_exists( $value, $cache ) ) {
			return $cache[ $value ];
		}
		$file = self::file_for( $value );
		$out  = null;
		if ( $file && is_readable( $file ) ) {
			$parts = self::clean_svg( (string) file_get_contents( $file ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			if ( is_array( $parts ) ) {
				$out = array( $parts['w'], $parts['h'], $parts['inner'], $parts['minx'], $parts['miny'] );
			}
		}
		$cache[ $value ] = $out;
		return $out;
	}

	/** Remove a pack's files; categories that used its icons fall back to their type's icon. */
	public static function delete_pack( $pack ) {
		$pack = self::pack_slug( $pack );
		$dir  = self::dir() . $pack . '/';
		if ( '' === $pack || ! is_dir( $dir ) ) {
			return 0;
		}
		$n = 0;
		foreach ( (array) glob( $dir . '*.svg' ) as $file ) {
			if ( unlink( $file ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
				$n++;
			}
		}
		@rmdir( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
		global $wpdb;
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->termmeta} WHERE meta_key = %s AND meta_value LIKE %s", CD_Category_Meta::ICON, $wpdb->esc_like( 'fi:' . $pack . '/' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		self::rebuild_index();
		return $n;
	}

	/* ------------------------------------------------------------------ *
	 * REST (administrators only): so a pack can be imported without clicking through the screen
	 * ------------------------------------------------------------------ */

	public static function register_routes() {
		$can = static function () {
			return current_user_can( 'manage_options' );
		};
		register_rest_route( 'city-directory/v1', '/flaticon/packs', array( 'methods' => 'GET', 'permission_callback' => $can, 'callback' => static function () {
			return array( 'packs' => self::packs() );
		} ) );
		register_rest_route( 'city-directory/v1', '/flaticon/import', array( 'methods' => 'POST', 'permission_callback' => $can, 'callback' => array( __CLASS__, 'rest_import' ) ) );
	}

	/** POST multipart: file = a Flaticon zip (its own file name names the pack). */
	public static function rest_import( $request ) {
		$files = $request->get_file_params();
		if ( empty( $files['file']['tmp_name'] ) || ! is_readable( $files['file']['tmp_name'] ) ) {
			return new WP_Error( 'cd_no_file', 'Send the zip as multipart field "file".', array( 'status' => 400 ) );
		}
		$res   = self::import_zip( $files['file']['tmp_name'], (string) $files['file']['name'] );
		$total = self::rebuild_index();
		return array( 'pack' => $res['pack'], 'added' => $res['added'], 'skipped' => $res['skipped'], 'icons_on_site' => $total );
	}

	/* ------------------------------------------------------------------ *
	 * The screen's two forms
	 * ------------------------------------------------------------------ */

	public static function handle_import() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not authorized.', 'city-directory' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'cd_flaticon_import' );
		$added   = 0;
		$skipped = 0;
		$packs   = 0;
		$loose   = array();
		$upload  = isset( $_FILES['cd_icons'] ) && is_array( $_FILES['cd_icons'] ) ? $_FILES['cd_icons'] : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$names   = isset( $upload['name'] ) ? (array) $upload['name'] : array();
		foreach ( $names as $i => $name ) {
			$tmp = (string) ( $upload['tmp_name'][ $i ] ?? '' );
			if ( '' === $tmp || ! empty( $upload['error'][ $i ] ) ) {
				continue;
			}
			$name = sanitize_file_name( (string) $name );
			if ( preg_match( '/\.zip$/i', $name ) ) {
				$res      = self::import_zip( $tmp, $name );
				$added   += $res['added'];
				$skipped += count( $res['skipped'] );
				$packs   += $res['added'] ? 1 : 0;
			} elseif ( preg_match( '/\.svg$/i', $name ) ) {
				$loose[ $name ] = (string) file_get_contents( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			}
		}
		if ( $loose ) {
			$pack = self::pack_slug( sanitize_text_field( wp_unslash( $_POST['cd_pack'] ?? '' ) ) );
			$res  = self::add_icons( $pack ?: 'my-flaticons', $loose );
			$added   += $res['added'];
			$skipped += count( $res['skipped'] );
			$packs   += $res['added'] ? 1 : 0;
		}
		self::rebuild_index();
		wp_safe_redirect( add_query_arg( array( 'page' => CD_Map_Pins::MENU_SLUG, 'fi_added' => $added, 'fi_skipped' => $skipped, 'fi_packs' => $packs ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function handle_delete() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not authorized.', 'city-directory' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'cd_flaticon_delete' );
		$n = self::delete_pack( sanitize_text_field( wp_unslash( $_POST['cd_pack'] ?? '' ) ) );
		wp_safe_redirect( add_query_arg( array( 'page' => CD_Map_Pins::MENU_SLUG, 'fi_deleted' => $n ), admin_url( 'admin.php' ) ) );
		exit;
	}
}

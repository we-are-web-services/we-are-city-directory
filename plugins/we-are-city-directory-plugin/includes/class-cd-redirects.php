<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Redirects when a web address changes (Phase 51).
 *
 * - **A listing's own address** (its slug): WordPress already handles this for every post type.
 *   It remembers old slugs (`_wp_old_slug`) and wp_old_slug_redirect() sends a visitor on an old
 *   address to the new one, so nothing is added for it here.
 * - **A type's address** (the "slug" on Listings → Custom Post Types, e.g. /business/ becoming
 *   /businesses/): WordPress has no memory of this, so every listing, category and tag address of
 *   the type would break. The old slugs are kept in `cd_old_type_slugs` (old slug => post type)
 *   and a request that would 404 under an old slug is sent, with a permanent redirect, to the
 *   same path under the type's current slug. That also covers the type's category and tag pages
 *   ({slug}-category/…, {slug}-tag/…).
 * - **Addresses from before this plugin** (Phase 66), for a city that moved here from another
 *   directory: GeoDirectory's category and tag pages ({slug}/category/{term}/, {slug}/tags/{term}/)
 *   are translated automatically, and the owner can list any other old address and where it should
 *   go on Settings → Redirects. These only ever act on an address that would otherwise be a 404,
 *   so a working page is never taken over.
 */
class CD_Redirects {

	const OPTION        = 'cd_old_type_slugs';
	const CUSTOM_OPTION = 'cd_custom_redirects';

	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'maybe_redirect' ), 5 );
	}

	/** Called by CD_Directory_Types::handle_save() when a type's slug changes. */
	public static function remember_type_slug( $post_type, $old_slug, $new_slug ) {
		if ( '' === (string) $old_slug || $old_slug === $new_slug ) {
			return;
		}
		$map = self::map();
		unset( $map[ $new_slug ] ); // The slug is live again, so it's no longer an old address.
		$map[ $old_slug ] = $post_type;
		update_option( self::OPTION, $map, false );
	}

	/** @return array<string, string> old slug => post type */
	public static function map() {
		$map = get_option( self::OPTION, array() );
		return is_array( $map ) ? $map : array();
	}

	/**
	 * The address this request would have under the type's current slug, or '' when the path
	 * doesn't start with an old type slug.
	 */
	public static function target_for_path( $path ) {
		$path  = ltrim( (string) $path, '/' );
		$parts = explode( '/', $path, 2 );
		$first = $parts[0] ?? '';
		$rest  = $parts[1] ?? '';
		foreach ( self::map() as $old_slug => $post_type ) {
			$type = CD_Directory_Types::get( $post_type );
			if ( ! $type || $type['slug'] === $old_slug ) {
				continue;
			}
			foreach ( array( '' => '', '-category' => '-category', '-tag' => '-tag' ) as $suffix ) {
				if ( $first === $old_slug . $suffix ) {
					return home_url( user_trailingslashit( trim( $type['slug'] . $suffix . '/' . $rest, '/' ) ) );
				}
			}
		}
		return '';
	}

	public static function maybe_redirect() {
		$not_found = is_404();
		// WordPress sometimes answers a made-up deep address (a /page/2/ of a category that does
		// not exist, say) by quietly showing the blog home with a 200 instead of a 404. The
		// GeoDirectory pattern below is specific enough to act in that case too.
		if ( ( ! $not_found && ! is_home() ) || ! get_option( 'permalink_structure' ) ) {
			return;
		}
		$request = (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH );
		$home    = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		if ( '' !== $home && 0 === strpos( $request, $home ) ) {
			$request = substr( $request, strlen( $home ) );
		}
		$path   = rawurldecode( $request );
		$target = '';
		$custom = false;
		if ( $not_found ) {
			$target = self::target_for_path( $path );
			if ( ! $target ) {
				$target = self::custom_target( $path );
				$custom = (bool) $target;
			}
		}
		if ( ! $target ) {
			$target = self::geodirectory_target( $path );
		}
		if ( ! $target || self::path_key( (string) wp_parse_url( $target, PHP_URL_PATH ) ) === self::path_key( $path ) ) {
			return; // Nothing to do, or it would send the visitor to the address they are already on.
		}
		$query = (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_QUERY );
		$target .= '' !== $query ? '?' . $query : '';
		// A custom rule was typed by an administrator and may name another website on purpose; the
		// built-in rules only ever point inside this site.
		if ( $custom ) {
			wp_redirect( $target, 301 ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
		} else {
			wp_safe_redirect( $target, 301 );
		}
		exit;
	}

	/** An address reduced to what is compared: no slashes at the ends, lower case. */
	protected static function path_key( $path ) {
		$path = (string) wp_parse_url( (string) $path, PHP_URL_PATH );
		$home = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
		$key  = strtolower( trim( $path, '/' ) );
		if ( '' !== $home && 0 === strpos( $key, $home . '/' ) ) {
			$key = substr( $key, strlen( $home ) + 1 );
		}
		return $key;
	}

	/**
	 * Cleans the Redirects box: one rule per line, "old address => new address". The old address is
	 * a path on this site; the new one is a path on this site or a full web address. Lines that are
	 * not a usable pair are dropped. Saved back in the same readable form.
	 */
	public static function sanitize_custom( $value ) {
		$out = array();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $value ) as $line ) {
			$line = trim( $line );
			if ( '' === $line || '#' === $line[0] ) {
				continue;
			}
			$parts = preg_split( '/\s*=>\s*|\s+/', $line, 2 );
			if ( count( $parts ) < 2 ) {
				continue;
			}
			$old = '/' . ltrim( (string) wp_parse_url( trim( $parts[0] ), PHP_URL_PATH ), '/' );
			$new = trim( $parts[1] );
			$new = preg_match( '#^https?://#i', $new ) ? esc_url_raw( $new ) : '/' . ltrim( (string) wp_parse_url( $new, PHP_URL_PATH ), '/' );
			if ( '/' === $old || '' === $new ) {
				continue;
			}
			$out[] = $old . ' => ' . $new;
		}
		return implode( "\n", array_unique( $out ) );
	}

	/** @return array<string,string> old address (as path_key) => new address (a full web address) */
	public static function custom_rules() {
		$rules = array();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) get_option( self::CUSTOM_OPTION, '' ) ) as $line ) {
			$parts = array_map( 'trim', explode( '=>', $line, 2 ) );
			if ( 2 !== count( $parts ) || '' === $parts[0] || '' === $parts[1] ) {
				continue;
			}
			$key = self::path_key( $parts[0] );
			if ( '' === $key ) {
				continue;
			}
			$rules[ $key ] = preg_match( '#^https?://#i', $parts[1] ) ? $parts[1] : home_url( user_trailingslashit( ltrim( $parts[1], '/' ) ) );
		}
		return $rules;
	}

	public static function custom_target( $path ) {
		$rules = self::custom_rules();
		$key   = self::path_key( $path );
		return $rules[ $key ] ?? '';
	}

	/**
	 * GeoDirectory's own category and tag addresses, {type}/category/{term}/ and {type}/tags/{term}/,
	 * to this plugin's {type}-category/{term}/ and {type}-tag/{term}/ (anything after the term, such
	 * as /page/2/, is kept). Only for the first part of the address being one of this site's types.
	 */
	public static function geodirectory_target( $path ) {
		$parts = explode( '/', trim( (string) $path, '/' ) );
		if ( count( $parts ) < 3 ) {
			return '';
		}
		$kind = strtolower( $parts[1] );
		if ( ! in_array( $kind, array( 'category', 'tags', 'tag' ), true ) ) {
			return '';
		}
		foreach ( CD_Directory_Types::all() as $type ) {
			if ( strtolower( $parts[0] ) === strtolower( $type['slug'] ) ) {
				$base = $type['slug'] . ( 'category' === $kind ? '-category' : '-tag' );
				return home_url( user_trailingslashit( $base . '/' . strtolower( implode( '/', array_slice( $parts, 2 ) ) ) ) );
			}
		}
		return '';
	}
}

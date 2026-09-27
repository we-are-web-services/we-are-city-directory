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
 */
class CD_Redirects {

	const OPTION = 'cd_old_type_slugs';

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
		if ( ! is_404() || ! get_option( 'permalink_structure' ) || ! self::map() ) {
			return;
		}
		$request = (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH );
		$home    = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		if ( '' !== $home && 0 === strpos( $request, $home ) ) {
			$request = substr( $request, strlen( $home ) );
		}
		$target = self::target_for_path( rawurldecode( $request ) );
		if ( ! $target ) {
			return;
		}
		$query = (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_QUERY );
		wp_safe_redirect( $target . ( '' !== $query ? '?' . $query : '' ), 301 );
		exit;
	}
}

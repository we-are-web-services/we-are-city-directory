<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CD_Template_Loader {

	const OVERRIDE_DIR = 'city-directory';

	public static function init() {
		add_filter( 'template_include', array( __CLASS__, 'template_include' ) );
	}

	public static function template_include( $template ) {
		$post_types = wp_list_pluck( CD_Directory_Types::all( true ), 'post_type' );
		if ( ! $post_types ) {
			return $template;
		}

		if ( is_singular( $post_types ) ) {
			return self::locate( 'single-listing.php', $template );
		}

		if ( is_post_type_archive( $post_types ) ) {
			return self::locate( 'archive-listing.php', $template );
		}

		foreach ( $post_types as $post_type ) {
			if ( is_tax( CD_Directory_Types::category_tax( $post_type ) ) || is_tax( CD_Directory_Types::tag_tax( $post_type ) ) ) {
				return self::locate( 'archive-listing.php', $template );
			}
		}

		return $template;
	}

	/**
	 * Theme can override any plugin template by placing a same-named file at
	 * {theme}/city-directory/{name} — checked first, plugin's own copy is the fallback.
	 * Public so other plugin classes (e.g. CD_Reviews, for reviews.php) can reuse the
	 * same override convention instead of re-implementing it.
	 */
	public static function locate( $name, $fallback ) {
		$theme_override = locate_template( array( self::OVERRIDE_DIR . '/' . $name ) );
		if ( $theme_override ) {
			return $theme_override;
		}

		$plugin_template = CD_PLUGIN_DIR . 'templates/' . $name;
		if ( file_exists( $plugin_template ) ) {
			return $plugin_template;
		}

		return $fallback;
	}
}

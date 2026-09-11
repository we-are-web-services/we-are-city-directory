<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the native Gutenberg blocks compiled from src/blocks (see
 * plugins/we-are-city-directory-plugin/package.json — run `npm install && npm run build` there
 * to produce build/blocks). Each
 * block's own render.php calls the exact same PHP the equivalent shortcode already calls
 * (CD_Search::render_listings(), etc.), so the block and its shortcode can never drift apart
 * in behavior — the block is just a friendlier way to configure the same thing, with a real
 * settings sidebar and a live preview (via ServerSideRender, which itself calls render.php
 * through the standard block-renderer REST route).
 */
class CD_Blocks {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'enqueue_editor_data' ) );
	}

	/**
	 * A no-op, not a fatal error, when the blocks haven't been compiled yet — this plugin
	 * still fully works via its shortcodes either way; the blocks are additive.
	 */
	public static function register() {
		$build_dir = CD_PLUGIN_DIR . 'build/blocks';
		if ( ! is_dir( $build_dir ) ) {
			return;
		}
		foreach ( glob( $build_dir . '/*', GLOB_ONLYDIR ) as $dir ) {
			if ( file_exists( $dir . '/block.json' ) ) {
				register_block_type( $dir );
			}
		}
	}

	/**
	 * Attached to the wp-blocks handle (rather than any one block's own auto-generated script
	 * handle) so it's guaranteed to load before every block's index.js, regardless of exactly
	 * what wp-scripts named that block's compiled asset.
	 */
	public static function enqueue_editor_data() {
		wp_add_inline_script(
			'wp-blocks',
			'window.cdBlocksData = ' . wp_json_encode( array(
				'postTypes'      => CD_Directory_Types::select_options(),
				'fieldsByType'   => CD_Custom_Fields::fields_by_type(),
				'reviewsEnabled' => CD_Reviews::enabled(),
			) ) . ';',
			'before'
		);
	}
}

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
		add_action( 'enqueue_block_assets', array( __CLASS__, 'enqueue_editor_styles' ) );
	}

	/**
	 * The front-end stylesheet inside the editor too, so a block's live preview looks like the
	 * page will (enqueue_block_assets reaches the editor's iframe; the front end already loads
	 * the stylesheet through CD_Assets).
	 */
	public static function enqueue_editor_styles() {
		if ( is_admin() ) {
			wp_enqueue_style( 'cd-city-directory', CD_PLUGIN_URL . 'assets/css/city-directory.css', array(), CD_VERSION );
		}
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
			if ( ! file_exists( $dir . '/block.json' ) ) {
				continue;
			}
			$kind = array(
				'listings'           => 'listings',
				'featured-spotlight' => 'spotlight',
				'search-form'        => 'search',
				'map'                => 'map',
				'categories'         => 'categories',
				'tags'               => 'tags',
				'recently-viewed'    => 'recent',
				'favourites'         => 'favourites',
			)[ basename( $dir ) ] ?? null;
			if ( $kind ) {
				register_block_type( $dir, array( 'attributes' => self::display_attributes( $dir, $kind ) ) );
			} else {
				register_block_type( $dir );
			}
		}
	}

	/**
	 * The Listings and Featured Spotlight blocks take every CD_Listing_Display setting as an
	 * attribute (all strings, like the shortcode's), on top of whatever block.json declares — the
	 * Listings block keeps its pre-Phase-45 postType/category/orderby so older saved blocks still
	 * load and render the same.
	 */
	protected static function display_attributes( $dir, $kind ) {
		$metadata   = wp_json_file_decode( $dir . '/block.json', array( 'associative' => true ) );
		$attributes = isset( $metadata['attributes'] ) && is_array( $metadata['attributes'] ) ? $metadata['attributes'] : array();
		foreach ( CD_Listing_Display::schema( $kind ) as $key => $field ) {
			$attributes[ $key ] = array( 'type' => 'string', 'default' => (string) $field['default'] );
		}
		return $attributes;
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
				'listingDisplay' => array(
					'schema'      => array_map( static fn( $kind ) => array_values( CD_Listing_Display::schema( $kind ) ), array_combine( CD_Listing_Display::KINDS, CD_Listing_Display::KINDS ) ),
					'groups'      => array_map( array( 'CD_Listing_Display', 'groups' ), array_combine( CD_Listing_Display::KINDS, CD_Listing_Display::KINDS ) ),
					'styleGroups' => CD_Listing_Display::STYLE_GROUPS,
					'sources'     => CD_Listing_Display::sources(),
				),
			) ) . ';',
			'before'
		);
	}
}

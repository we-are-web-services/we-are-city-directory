<?php
/**
 * Front page sections as bands (theme 1.3.0).
 *
 * The front page content is a flat list of blocks: a heading, a listings block, some spacers, the next
 * heading... This wraps each heading and the blocks that follow it, up to the next heading, in a full-width
 * group, and gives every other group a tinted background, so the page reads as alternating light and
 * gray bands instead of one long white page. It happens when the page is shown; the page's saved
 * content is never changed, and a page that already has its own `cd-band` groups is left alone.
 *
 * Turn it off (a city that wants a plain page): add_filter( 'we_are_city_directory_theme_front_bands', '__return_false' );
 *
 * @package We_Are_City_Directory_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Wraps the front page's sections in band groups.
 *
 * @param string $content The page's raw (block markup) content; runs before the blocks are rendered.
 * @return string
 */
function we_are_city_directory_theme_band_front_page( $content ) {
	if ( ! is_front_page() || ! is_main_query() || ! in_the_loop() || ! function_exists( 'parse_blocks' ) ) {
		return $content;
	}
	if ( ! apply_filters( 'we_are_city_directory_theme_front_bands', true ) || false !== strpos( $content, 'cd-band' ) ) {
		return $content;
	}

	$blocks = parse_blocks( $content );
	$out    = array();
	$group  = null;
	$count  = 0;

	$close = static function () use ( &$out, &$group, &$count ) {
		if ( null === $group ) {
			return;
		}
		// A band that is only a map (its heading and the map block) becomes the map, edge to edge, with no heading
		// and no tint, and does not count for the light/gray alternation (theme 1.3.5).
		$content = array_values( array_filter( $group, static fn( $b ) => 'core/heading' !== $b['blockName'] ) );
		$is_map  = 1 === count( $content ) && 'city-directory/map' === $content[0]['blockName'] && apply_filters( 'we_are_city_directory_theme_front_map_band', true );
		if ( $is_map ) {
			$group   = $content;
			$classes = 'cd-band cd-band-map';
		} else {
			$classes = 'cd-band' . ( 0 === $count % 2 ? ' cd-band-tint' : '' );
		}
		$open    = '<div class="wp-block-group alignfull ' . $classes . '">';
		$inner   = array( $open );
		foreach ( $group as $i => $block ) {
			$inner[] = null;
			if ( $i < count( $group ) - 1 ) {
				$inner[] = "\n\n";
			}
		}
		$inner[] = '</div>';
		$out[]   = array(
			'blockName'    => 'core/group',
			'attrs'        => array( 'align' => 'full', 'className' => $classes ),
			'innerBlocks'  => $group,
			'innerHTML'    => $open . '</div>',
			'innerContent' => $inner,
		);
		if ( ! $is_map ) {
			++$count;
		}
		$group = null;
	};

	foreach ( $blocks as $block ) {
		$name = $block['blockName'];
		if ( null === $name && '' === trim( (string) $block['innerHTML'] ) ) {
			continue; // The blank lines between blocks.
		}
		if ( 'core/heading' === $name ) {
			$close();
			$group = array();
		}
		if ( 'core/spacer' === $name ) {
			continue; // The bands' own padding replaces every spacer, so the first band sits flush under the featured block.
		}
		if ( null === $group ) {
			$out[] = $block; // Before the first heading (the featured block): left as it is.
		} else {
			$group[] = $block;
		}
	}
	$close();

	return count( $out ) ? serialize_blocks( $out ) : $content;
}
add_filter( 'the_content', 'we_are_city_directory_theme_band_front_page', 8 );

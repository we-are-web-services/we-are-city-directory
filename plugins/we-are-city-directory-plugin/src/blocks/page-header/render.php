<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * The Page Header Image block: any image from the Media Library as a page header, with the page's title
 * (or a headline of its own), a line of text and a button over it. The markup and classes are the Featured
 * Listing block's, so the look, and the theme's spacing under the site header, are the same.
 *
 * @var array $attributes The block's attributes.
 */

$cd_image_id = (int) ( $attributes['imageId'] ?? 0 );
if ( $cd_image_id <= 0 || ! wp_attachment_is_image( $cd_image_id ) ) {
	return; // No image chosen yet: nothing shows on the page.
}

$cd_ratio = in_array( $attributes['imageRatio'] ?? '', array( '16-9', '21-9', '2-1', '3-2', '4-3' ), true ) ? $attributes['imageRatio'] : '21-9';
$cd_pos   = in_array( $attributes['textPosition'] ?? '', array( 'left', 'center', 'right' ), true ) ? $attributes['textPosition'] : 'center';

// A blank headline uses the title of the page the block is on.
$cd_headline = trim( (string) ( $attributes['headline'] ?? '' ) );
if ( '' === $cd_headline ) {
	$cd_headline = wp_strip_all_tags( get_the_title() );
}

$cd_image = wp_get_attachment_image(
	$cd_image_id,
	'full',
	false,
	array(
		'class'   => 'cd-featured-img',
		'sizes'   => '(max-width: 1200px) 100vw, 1200px',
		'loading' => 'eager',
	)
);

$cd_overlay = CD_Listing_Display::featured_overlay_html(
	array(
		'overlay_headline' => $cd_headline,
		'overlay_text'     => trim( (string) ( $attributes['text'] ?? '' ) ),
		'overlay_button'   => trim( (string) ( $attributes['buttonLabel'] ?? '' ) ),
		'overlay_url'      => trim( (string) ( $attributes['buttonUrl'] ?? '' ) ),
		'overlay_align'    => $cd_pos,
	)
);

$cd_html = '<div class="cd-featured-listing cd-page-header cd-featured-pos-over">'
	. '<div class="cd-featured-item"><div class="cd-featured-media">'
	. '<span class="cd-featured-image cd-ratio-' . esc_attr( $cd_ratio ) . '">' . $cd_image . '</span>'
	. $cd_overlay
	. '</div></div></div>';

// Wide and full width: WordPress puts the alignment class on a wrapper (the theme's header rules look for it).
if ( ! empty( $attributes['align'] ) ) {
	$cd_html = '<div ' . get_block_wrapper_attributes() . '>' . $cd_html . '</div>'; // phpcs:ignore -- already escaped above.
}

echo $cd_html; // phpcs:ignore -- already escaped above.

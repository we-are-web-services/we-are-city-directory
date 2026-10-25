<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var array $attributes Every CD_Listing_Display spotlight setting, plus the block's own align. */

$cd_html = CD_Search::render_featured_spotlight( $attributes );

// Wide and full width (for a header banner): WordPress puts the alignment class on a wrapper.
// Without an alignment nothing is wrapped, so existing blocks render exactly as before.
if ( '' !== $cd_html && ! empty( $attributes['align'] ) ) {
	$cd_html = '<div ' . get_block_wrapper_attributes() . '>' . $cd_html . '</div>'; // phpcs:ignore -- already escaped internally.
}

echo $cd_html; // phpcs:ignore -- already escaped internally.

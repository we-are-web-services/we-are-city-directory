<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var array $attributes */

echo CD_Search::render_listings( array(
	'post_type' => $attributes['postType'] ?? '',
	'category'  => $attributes['category'] ?? '',
	'orderby'   => $attributes['orderby'] ?? '',
) ); // phpcs:ignore -- already escaped internally, same as the [cd_listings] shortcode it wraps.

<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var array $attributes */

echo CD_Search::render_search_form( array(
	'post_type' => $attributes['postType'] ?? '',
) ); // phpcs:ignore -- already escaped internally, same as the [cd_search_form] shortcode it wraps.

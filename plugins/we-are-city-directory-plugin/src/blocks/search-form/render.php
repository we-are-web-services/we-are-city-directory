<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var array $attributes CD_Listing_Display::schema( 'search' ) settings, plus the older postType. */

echo CD_Search::render_search_form( $attributes ); // phpcs:ignore -- already escaped internally, same as the [cd_search_form] shortcode it wraps.

<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var array $attributes CD_Listing_Display::schema( 'map' ) settings. */

echo CD_Widgets::render_map( $attributes ); // phpcs:ignore -- escaped in its template.

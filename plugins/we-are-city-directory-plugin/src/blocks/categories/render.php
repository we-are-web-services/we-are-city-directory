<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var array $attributes CD_Listing_Display::schema( 'categories' ) settings. */

echo CD_Widgets::render_categories( $attributes ); // phpcs:ignore -- escaped in its template.

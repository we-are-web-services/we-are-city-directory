<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var array $attributes CD_Listing_Display::schema( 'tags' ) settings. */

echo CD_Widgets::render_tags( $attributes ); // phpcs:ignore -- escaped in its template.

<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var array $attributes CD_Listing_Display::schema( 'recent' ) settings. */

echo CD_Widgets::render_recent( $attributes ); // phpcs:ignore -- escaped in render_recent().

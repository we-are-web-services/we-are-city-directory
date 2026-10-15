<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var array $attributes CD_Listing_Display::schema( 'favourites' ) settings. */

echo CD_Favourites::render( $attributes ); // phpcs:ignore -- escaped in CD_Favourites::render().

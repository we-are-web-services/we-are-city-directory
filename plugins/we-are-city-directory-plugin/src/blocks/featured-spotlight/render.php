<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var array $attributes Every CD_Listing_Display spotlight setting. */

echo CD_Search::render_featured_spotlight( $attributes ); // phpcs:ignore -- already escaped internally.

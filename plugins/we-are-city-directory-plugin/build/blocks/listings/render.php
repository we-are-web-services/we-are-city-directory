<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var array $attributes Every CD_Listing_Display setting, plus the pre-Phase-45 postType/category/orderby. */

echo CD_Search::render_listings( $attributes ); // phpcs:ignore -- already escaped internally, same as the [cd_listings] shortcode it wraps.

<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

echo CD_Checkout::render_my_subscription( array() ); // phpcs:ignore -- already escaped internally, same as the [cd_my_subscription] shortcode it wraps.

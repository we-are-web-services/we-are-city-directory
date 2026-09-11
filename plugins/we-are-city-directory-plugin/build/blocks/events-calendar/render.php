<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var array $attributes */

echo CD_Events::render_calendar( array(
	'post_type' => $attributes['postType'] ?? '',
) ); // phpcs:ignore -- already escaped internally, same as the [cd_events_calendar] shortcode it wraps.

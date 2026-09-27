<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * @var array  $attributes
 * @var string $content The inner blocks, already rendered.
 */

$listing = CD_Dynamic_Tags::current_listing();
if ( $listing && CD_Listing_Page::condition_holds( $listing, $attributes['field'] ?? '', $attributes['rule'] ?? 'checked', $attributes['value'] ?? '' ) ) {
	echo $content; // phpcs:ignore -- inner blocks, rendered by WordPress.
}

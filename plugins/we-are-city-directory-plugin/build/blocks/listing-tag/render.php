<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var array $attributes */

$allowed_tags = array( 'title', 'content', 'image', 'address', 'map', 'categories', 'rating', 'reviews', 'field', 'fields', 'claim', 'contact', 'event_details', 'linked', 'badges', 'hours', 'directions', 'report', 'gallery', 'next_prev', 'features' );
$tag          = in_array( $attributes['tag'] ?? '', $allowed_tags, true ) ? $attributes['tag'] : 'title';

$shortcode_atts = '';
if ( 'image' === $tag && ! empty( $attributes['size'] ) ) {
	$shortcode_atts = ' size="' . esc_attr( $attributes['size'] ) . '"';
} elseif ( 'field' === $tag && ! empty( $attributes['fieldKey'] ) ) {
	$shortcode_atts = ' key="' . esc_attr( $attributes['fieldKey'] ) . '"';
} elseif ( 'fields' === $tag && ! empty( $attributes['exclude'] ) ) {
	$shortcode_atts = ' exclude="' . esc_attr( $attributes['exclude'] ) . '"';
} elseif ( 'linked' === $tag && ! empty( $attributes['linkedPostType'] ) ) {
	$shortcode_atts = ' post_type="' . esc_attr( $attributes['linkedPostType'] ) . '"';
} elseif ( 'next_prev' === $tag && ! empty( $attributes['sameCategory'] ) ) {
	$shortcode_atts = ' same_category="yes"';
} elseif ( 'features' === $tag ) {
	$shortcode_atts = ' source="' . esc_attr( $attributes['featuresSource'] ?? 'all' ) . '"' . ( ! empty( $attributes['featuresFields'] ) ? ' fields="' . esc_attr( $attributes['featuresFields'] ) . '"' : '' );
}

echo do_shortcode( '[cd_listing_' . $tag . $shortcode_atts . ']' ); // phpcs:ignore -- $tag is allow-listed above; the tag shortcodes themselves already escape their own output.

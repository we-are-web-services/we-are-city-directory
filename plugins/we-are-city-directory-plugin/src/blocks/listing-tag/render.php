<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var array $attributes */

echo CD_Dynamic_Tags::render_tag( // phpcs:ignore -- the tag shortcodes themselves already escape their own output.
	$attributes['tag'] ?? 'title',
	array(
		'size'          => $attributes['size'] ?? '',
		'key'           => $attributes['fieldKey'] ?? '',
		'exclude'       => $attributes['exclude'] ?? '',
		'post_type'     => $attributes['linkedPostType'] ?? '',
		'same_category' => ! empty( $attributes['sameCategory'] ),
		'source'        => $attributes['featuresSource'] ?? 'all',
		'fields'        => $attributes['featuresFields'] ?? '',
	)
);

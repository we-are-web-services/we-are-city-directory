<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var array $attributes */

echo CD_Submission_Form::render_form( array(
	'post_type' => $attributes['postType'] ?? '',
) ); // phpcs:ignore -- already escaped internally, same as the [cd_submit_listing] shortcode it wraps.

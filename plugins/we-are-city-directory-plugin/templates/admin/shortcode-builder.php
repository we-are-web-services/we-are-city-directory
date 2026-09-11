<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap">
	<h1><?php esc_html_e( 'Shortcode Builder', 'city-directory' ); ?></h1>
	<p class="description">
		<?php esc_html_e( 'Pick a shortcode, fill in its options, and copy the generated text into Divi, Elementor, or any other page/content field. Using the block editor? The same shortcodes are also available as real blocks — search for "City Directory" when adding a block.', 'city-directory' ); ?>
	</p>

	<div class="cd-sb-builder" data-mode="copy"></div>
</div>

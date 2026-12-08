<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap">
	<h1><?php esc_html_e( 'Shortcode Builder', 'city-directory' ); ?></h1>
	<p class="description">
		<?php esc_html_e( 'Pick a shortcode, fill in its options, and copy the generated text into any page or content field. You can also do this without leaving the editor: in the block editor, choose "We Are City Hub Shortcode" from the ⋮ menu at the top right; in a classic editor, use the "We Are City Hub Shortcode" button beside "Add Media". Most shortcodes are also blocks (search for "CD:" when adding a block) and Divi modules (search for "We Are City Hub").', 'city-directory' ); ?>
	</p>

	<div class="cd-sb-builder" data-mode="copy"></div>
</div>

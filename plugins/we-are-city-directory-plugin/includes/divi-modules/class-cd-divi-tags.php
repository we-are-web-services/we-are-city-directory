<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Divi module wrapping [cd_tags], with the same settings as its block and shortcode
 * (CD_Listing_Display::schema( 'tags' ), via CD_Divi::display_fields()). See CD_Divi's own
 * docblock for the shared conventions.
 */
class CD_Divi_Tags extends ET_Builder_Module {

	public $slug       = 'cd_divi_tags';
	public $vb_support = 'on';

	public function init() {
		$this->name = esc_html__( 'We Are City Hub: Tags', 'city-directory' );
	}

	public function get_fields() {
		return CD_Divi::display_fields( 'tags' );
	}

	public function get_settings_modal_toggles() {
		return CD_Divi::display_toggles( 'tags' );
	}

	public function render( $attrs, $content, $render_slug ) {
		return CD_Widgets::render_tags( CD_Divi::display_atts( 'tags', $this->props, (array) $attrs ) );
	}
}

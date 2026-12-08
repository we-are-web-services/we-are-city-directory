<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Divi module wrapping [cd_categories], with the same settings as its block and shortcode
 * (CD_Listing_Display::schema( 'categories' ), via CD_Divi::display_fields()). See CD_Divi's own
 * docblock for the shared conventions.
 */
class CD_Divi_Categories extends ET_Builder_Module {

	public $slug       = 'cd_divi_categories';
	public $vb_support = 'on';

	public function init() {
		$this->name = esc_html__( 'We Are City Hub: Categories', 'city-directory' );
	}

	public function get_fields() {
		return CD_Divi::display_fields( 'categories' );
	}

	public function get_settings_modal_toggles() {
		return CD_Divi::display_toggles( 'categories' );
	}

	public function render( $attrs, $content, $render_slug ) {
		return CD_Widgets::render_categories( CD_Divi::display_atts( 'categories', $this->props, (array) $attrs ) );
	}
}

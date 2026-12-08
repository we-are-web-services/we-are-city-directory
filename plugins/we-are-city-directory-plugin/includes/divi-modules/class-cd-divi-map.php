<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Divi module wrapping [cd_map], with the same settings as its block and shortcode
 * (CD_Listing_Display::schema( 'map' ), via CD_Divi::display_fields()). See CD_Divi's own
 * docblock for the shared conventions.
 */
class CD_Divi_Map extends ET_Builder_Module {

	public $slug       = 'cd_divi_map';
	public $vb_support = 'on';

	public function init() {
		$this->name = esc_html__( 'We Are City Hub: Map', 'city-directory' );
	}

	public function get_fields() {
		return CD_Divi::display_fields( 'map' );
	}

	public function get_settings_modal_toggles() {
		return CD_Divi::display_toggles( 'map' );
	}

	public function render( $attrs, $content, $render_slug ) {
		return CD_Widgets::render_map( CD_Divi::display_atts( 'map', $this->props, (array) $attrs ) );
	}
}

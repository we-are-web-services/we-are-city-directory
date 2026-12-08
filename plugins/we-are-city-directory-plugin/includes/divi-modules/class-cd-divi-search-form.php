<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Divi module wrapping [cd_search_form], with the same settings as its block and shortcode
 * (CD_Listing_Display::schema( 'search' ), via CD_Divi::display_fields()). See CD_Divi's own
 * docblock for the shared conventions.
 */
class CD_Divi_Search_Form extends ET_Builder_Module {

	public $slug       = 'cd_divi_search_form';
	public $vb_support = 'on';

	public function init() {
		$this->name = esc_html__( 'We Are City Hub: Search Form', 'city-directory' );
	}

	public function get_fields() {
		return CD_Divi::display_fields( 'search' );
	}

	public function get_settings_modal_toggles() {
		return CD_Divi::display_toggles( 'search' );
	}

	public function render( $attrs, $content, $render_slug ) {
		return CD_Search::render_search_form( CD_Divi::display_atts( 'search', $this->props, (array) $attrs ) );
	}
}

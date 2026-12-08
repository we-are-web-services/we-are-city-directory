<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Divi module wrapping [cd_favourites], with the same settings as its block and shortcode
 * (CD_Listing_Display::schema( 'favourites' )). See CD_Divi's own docblock for the shared conventions.
 */
class CD_Divi_Favourites extends ET_Builder_Module {

	public $slug       = 'cd_divi_favourites';
	public $vb_support = 'on';

	public function init() {
		$this->name = esc_html__( 'We Are City Hub: Favourites', 'city-directory' );
	}

	public function get_fields() {
		return CD_Divi::display_fields( 'favourites' );
	}

	public function get_settings_modal_toggles() {
		return CD_Divi::display_toggles( 'favourites' );
	}

	public function render( $attrs, $content, $render_slug ) {
		return CD_Favourites::render( CD_Divi::display_atts( 'favourites', $this->props, (array) $attrs ) );
	}
}

<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Divi module wrapping [cd_recently_viewed], with the same settings as its block and shortcode
 * (CD_Listing_Display::schema( 'recent' )). See CD_Divi's own docblock for the shared conventions.
 */
class CD_Divi_Recently_Viewed extends ET_Builder_Module {

	public $slug       = 'cd_divi_recently_viewed';
	public $vb_support = 'on';

	public function init() {
		$this->name = esc_html__( 'We Are City Hub: Recently Viewed', 'city-directory' );
	}

	public function get_fields() {
		return CD_Divi::display_fields( 'recent' );
	}

	public function get_settings_modal_toggles() {
		return CD_Divi::display_toggles( 'recent' );
	}

	public function render( $attrs, $content, $render_slug ) {
		return CD_Widgets::render_recent( CD_Divi::display_atts( 'recent', $this->props, (array) $attrs ) );
	}
}

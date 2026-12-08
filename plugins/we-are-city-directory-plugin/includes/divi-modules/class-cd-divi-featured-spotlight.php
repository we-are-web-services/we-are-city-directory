<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Divi module wrapping [cd_featured_listing] (the Featured Spotlight before Phase 56), with the
 * same settings as its block and
 * shortcode (CD_Listing_Display::schema( 'spotlight' )). See CD_Divi's own docblock for the
 * shared conventions.
 */
class CD_Divi_Featured_Spotlight extends ET_Builder_Module {

	public $slug       = 'cd_divi_featured_spotlight';
	public $vb_support = 'on';

	public function init() {
		$this->name = esc_html__( 'We Are City Hub: Featured Listing', 'city-directory' );
	}

	public function get_fields() {
		return CD_Divi::display_fields( 'spotlight' );
	}

	public function get_settings_modal_toggles() {
		return CD_Divi::display_toggles( 'spotlight' );
	}

	public function render( $attrs, $content, $render_slug ) {
		return CD_Search::render_featured_spotlight( CD_Divi::display_atts( 'spotlight', $this->props, (array) $attrs ) );
	}
}

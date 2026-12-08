<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Divi module wrapping [cd_listings] — listings as a grid, list or carousel, with an optional
 * map. Its fields are generated from CD_Listing_Display::schema() (CD_Divi::display_fields()),
 * so it has the same settings as the block and the shortcode; render() calls the same
 * CD_Search::render_listings(). See CD_Divi's own docblock for why.
 */
class CD_Divi_Listings extends ET_Builder_Module {

	public $slug       = 'cd_divi_listings';
	public $vb_support = 'on';

	public function init() {
		$this->name = esc_html__( 'We Are City Hub: Listings', 'city-directory' );
	}

	public function get_fields() {
		return CD_Divi::display_fields( 'listings' );
	}

	public function get_settings_modal_toggles() {
		return CD_Divi::display_toggles( 'listings' );
	}

	public function render( $attrs, $content, $render_slug ) {
		return CD_Search::render_listings( CD_Divi::display_atts( 'listings', $this->props, (array) $attrs ) );
	}
}

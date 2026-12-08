<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Divi module wrapping [cd_my_subscription]. See CD_Divi's own docblock for the shared
 * conventions. No settings fields — CD_Checkout::render_my_subscription() takes no meaningful
 * arguments, same as the shortcode itself.
 */
class CD_Divi_My_Subscription extends ET_Builder_Module {

	public $slug       = 'cd_divi_my_subscription';
	public $vb_support = 'on';

	public function init() {
		$this->name = esc_html__( 'We Are City Hub: My Subscription', 'city-directory' );
	}

	public function get_fields() {
		return array();
	}

	public function render( $attrs, $content, $render_slug ) {
		return CD_Checkout::render_my_subscription( array() );
	}
}

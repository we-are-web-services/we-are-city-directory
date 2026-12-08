<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Divi module wrapping [cd_login]. See CD_Divi's own docblock for the shared conventions. No
 * settings fields — CD_Login::render_form() takes no arguments, same as the shortcode itself.
 */
class CD_Divi_Login extends ET_Builder_Module {

	public $slug       = 'cd_divi_login';
	public $vb_support = 'on';

	public function init() {
		$this->name = esc_html__( 'We Are City Hub: Login Form', 'city-directory' );
	}

	public function get_fields() {
		return array();
	}

	public function render( $attrs, $content, $render_slug ) {
		return CD_Login::render_form();
	}
}

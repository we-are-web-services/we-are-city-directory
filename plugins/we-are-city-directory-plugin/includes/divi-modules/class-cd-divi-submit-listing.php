<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Divi module wrapping [cd_submit_listing]. See CD_Divi's own docblock for the shared
 * conventions. Also covers the "edit my listing" (?cd_edit=<id>) and account-registration-gate
 * states this shortcode already renders in place of the plain submission form — same as the
 * shortcode, no separate module needed for those.
 */
class CD_Divi_Submit_Listing extends ET_Builder_Module {

	public $slug       = 'cd_divi_submit_listing';
	public $vb_support = 'on';

	public function init() {
		$this->name = esc_html__( 'We Are City Hub: Submit Listing', 'city-directory' );
	}

	public function get_fields() {
		return array(
			'post_type' => array(
				'label'           => esc_html__( 'Custom Post Type', 'city-directory' ),
				'type'            => 'select',
				'option_category' => 'basic_option',
				'options'         => CD_Divi::post_type_field_options(),
				'default'         => '',
				'toggle_slug'     => 'main_content',
			),
		);
	}

	public function get_settings_modal_toggles() {
		return array(
			'general' => array(
				'toggles' => array(
					'main_content' => array(
						'title'    => esc_html__( 'Content', 'city-directory' ),
						'priority' => 1,
					),
				),
			),
		);
	}

	public function render( $attrs, $content, $render_slug ) {
		return CD_Submission_Form::render_form(
			array( 'post_type' => $this->props['post_type'] ?? '' )
		);
	}
}

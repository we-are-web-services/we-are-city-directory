<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Divi module wrapping [cd_events_calendar]. See CD_Divi's own docblock for the shared
 * conventions.
 */
class CD_Divi_Events_Calendar extends ET_Builder_Module {

	public $slug       = 'cd_divi_events_calendar';
	public $vb_support = 'on';

	public function init() {
		$this->name = esc_html__( 'We Are City Hub: Events Calendar', 'city-directory' );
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
		return CD_Events::render_calendar(
			array( 'post_type' => $this->props['post_type'] ?? '' )
		);
	}
}

<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Divi module wrapping [cd_featured_spotlight]. See CD_Divi's own docblock for the shared
 * conventions.
 */
class CD_Divi_Featured_Spotlight extends ET_Builder_Module {

	public $slug       = 'cd_divi_featured_spotlight';
	public $vb_support = 'on';

	public function init() {
		$this->name = esc_html__( 'City Directory: Featured Spotlight', 'city-directory' );
	}

	public function get_fields() {
		return array(
			'badge'     => array(
				'label'           => esc_html__( 'Badge Slug (optional)', 'city-directory' ),
				'type'            => 'text',
				'option_category' => 'basic_option',
				'default'         => '',
				'description'     => esc_html__( 'Restrict to one specific badge by its slug — leave blank to show every "boost to top" badge (Listings → Listing Badges).', 'city-directory' ),
				'toggle_slug'     => 'main_content',
			),
			'count'     => array(
				'label'           => esc_html__( 'Number of Listings', 'city-directory' ),
				'type'            => 'text',
				'option_category' => 'basic_option',
				'default'         => '6',
				'toggle_slug'     => 'main_content',
			),
			'post_type' => array(
				'label'           => esc_html__( 'Custom Post Type', 'city-directory' ),
				'type'            => 'select',
				'option_category' => 'basic_option',
				'options'         => CD_Divi::post_type_field_options(),
				'default'         => '',
				'description'     => esc_html__( 'Leave as Default to span every custom post type.', 'city-directory' ),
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
		return CD_Search::render_featured_spotlight(
			array(
				'badge'     => $this->props['badge'] ?? '',
				'count'     => $this->props['count'] ?? 6,
				'post_type' => $this->props['post_type'] ?? '',
			)
		);
	}
}

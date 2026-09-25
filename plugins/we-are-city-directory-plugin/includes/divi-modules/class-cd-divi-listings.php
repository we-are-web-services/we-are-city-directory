<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Divi module wrapping [cd_listings] — map + grid of listings. render() calls the exact same
 * CD_Search::render_listings() the shortcode itself calls; see CD_Divi's own docblock for why.
 */
class CD_Divi_Listings extends ET_Builder_Module {

	public $slug       = 'cd_divi_listings';
	public $vb_support = 'on';

	public function init() {
		$this->name = esc_html__( 'City Directory: Listings', 'city-directory' );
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
			'category'  => array(
				'label'           => esc_html__( 'Category Slug (optional)', 'city-directory' ),
				'type'            => 'text',
				'option_category' => 'basic_option',
				'default'         => '',
				'description'     => esc_html__( 'Restrict to one category by its slug — leave blank to show every category.', 'city-directory' ),
				'toggle_slug'     => 'main_content',
			),
			'orderby'   => array(
				'label'           => esc_html__( 'Default Sort Order', 'city-directory' ),
				'type'            => 'select',
				'option_category' => 'basic_option',
				'options'         => CD_Divi::orderby_field_options(),
				'default'         => '',
				'description'     => esc_html__( "A visitor's own choice from a paired Search Form always overrides this.", 'city-directory' ),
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
		return CD_Search::render_listings(
			array(
				'post_type' => $this->props['post_type'] ?? '',
				'category'  => $this->props['category'] ?? '',
				'orderby'   => $this->props['orderby'] ?? '',
			)
		);
	}
}

<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Divi module for one piece of the current listing's data — the Divi version of the Listing
 * Data block (Phase 57), for building a listing page in Divi's Theme Builder without pasting
 * [cd_listing_*] shortcodes into Text modules. Renders through CD_Dynamic_Tags::render_tag(),
 * the same code as the block. See CD_Divi's own docblock for the shared conventions.
 *
 * Divi can't change one select's options when another changes, so "One Custom Field" lists
 * every type's fields in one select; a field shared by several types appears once.
 */
class CD_Divi_Listing_Field extends ET_Builder_Module {

	public $slug       = 'cd_divi_listing_field';
	public $vb_support = 'on';

	public function init() {
		$this->name = esc_html__( 'We Are City Hub: Listing Field', 'city-directory' );
	}

	public function get_fields() {
		$show = static fn( $tag ) => array( 'tag' => $tag );

		$tags = array_map( 'esc_html', CD_Dynamic_Tags::tag_choices() );

		$post_types = array( '' => esc_html__( '— All types —', 'city-directory' ) );
		foreach ( CD_Directory_Types::select_options() as $option ) {
			$post_types[ $option['value'] ] = esc_html( $option['label'] );
		}

		return array(
			'tag'             => array(
				'label'           => esc_html__( 'Show', 'city-directory' ),
				'type'            => 'select',
				'option_category' => 'basic_option',
				'options'         => $tags,
				'default'         => 'title',
				'toggle_slug'     => 'main_content',
			),
			'size'            => array(
				'label'           => esc_html__( 'Image Size', 'city-directory' ),
				'type'            => 'select',
				'option_category' => 'basic_option',
				'options'         => array(
					'thumbnail' => esc_html__( 'Thumbnail', 'city-directory' ),
					'medium'    => esc_html__( 'Medium', 'city-directory' ),
					'large'     => esc_html__( 'Large', 'city-directory' ),
					'full'      => esc_html__( 'Full Size', 'city-directory' ),
				),
				'default'         => 'large',
				'show_if'         => $show( 'image' ),
				'toggle_slug'     => 'main_content',
			),
			'field_key'       => array(
				'label'           => esc_html__( 'Field', 'city-directory' ),
				'type'            => 'select',
				'option_category' => 'basic_option',
				'options'         => self::field_options(),
				'default'         => '',
				'show_if'         => $show( 'field' ),
				'toggle_slug'     => 'main_content',
			),
			'exclude'         => array(
				'label'           => esc_html__( 'Leave Out These Field Keys', 'city-directory' ),
				'type'            => 'text',
				'option_category' => 'basic_option',
				'description'     => esc_html__( 'Comma-separated, e.g. phone,website', 'city-directory' ),
				'default'         => '',
				'show_if'         => $show( 'fields' ),
				'toggle_slug'     => 'main_content',
			),
			'linked_type'     => array(
				'label'           => esc_html__( 'Only Show This Custom Post Type', 'city-directory' ),
				'type'            => 'select',
				'option_category' => 'basic_option',
				'options'         => $post_types,
				'default'         => '',
				'show_if'         => $show( 'linked' ),
				'toggle_slug'     => 'main_content',
			),
			'same_category'   => array(
				'label'           => esc_html__( 'Only Listings in the Same Category', 'city-directory' ),
				'type'            => 'yes_no_button',
				'option_category' => 'basic_option',
				'options'         => array(
					'on'  => esc_html__( 'Yes', 'city-directory' ),
					'off' => esc_html__( 'No', 'city-directory' ),
				),
				'default'         => 'off',
				'show_if'         => $show( 'next_prev' ),
				'toggle_slug'     => 'main_content',
			),
			'features_source' => array(
				'label'           => esc_html__( 'Features to Show', 'city-directory' ),
				'type'            => 'select',
				'option_category' => 'basic_option',
				'options'         => array(
					'all'    => esc_html__( 'Ticked checkbox fields and tags', 'city-directory' ),
					'fields' => esc_html__( 'Ticked checkbox fields only', 'city-directory' ),
					'tags'   => esc_html__( 'Tags only', 'city-directory' ),
				),
				'default'         => 'all',
				'show_if'         => $show( 'features' ),
				'toggle_slug'     => 'main_content',
			),
			'features_fields' => array(
				'label'           => esc_html__( 'Only These Checkbox Field Keys', 'city-directory' ),
				'type'            => 'text',
				'option_category' => 'basic_option',
				'description'     => esc_html__( 'Comma-separated. Leave blank for all of them.', 'city-directory' ),
				'default'         => '',
				'show_if'         => $show( 'features' ),
				'toggle_slug'     => 'main_content',
			),
		);
	}

	/**
	 * Every type's custom fields as key => "Label (Types)", for the one-field select.
	 *
	 * @return array<string, string>
	 */
	protected static function field_options() {
		$names = array();
		foreach ( CD_Directory_Types::select_options() as $option ) {
			$names[ $option['value'] ] = $option['label'];
		}

		$fields = array();
		foreach ( CD_Custom_Fields::fields_by_type() as $post_type => $type_fields ) {
			foreach ( $type_fields as $field ) {
				if ( ! isset( $fields[ $field['key'] ] ) ) {
					$fields[ $field['key'] ] = array( 'label' => $field['label'], 'types' => array() );
				}
				$fields[ $field['key'] ]['types'][] = $names[ $post_type ] ?? $post_type;
			}
		}

		$options = array( '' => esc_html__( '— Choose a field —', 'city-directory' ) );
		foreach ( $fields as $key => $field ) {
			$options[ $key ] = esc_html( sprintf( '%s (%s)', $field['label'], implode( ', ', $field['types'] ) ) );
		}
		return $options;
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
		$tag  = $this->props['tag'] ?? 'title';
		$html = CD_Dynamic_Tags::render_tag(
			$tag,
			array(
				'size'          => $this->props['size'] ?? '',
				'key'           => $this->props['field_key'] ?? '',
				'exclude'       => $this->props['exclude'] ?? '',
				'post_type'     => $this->props['linked_type'] ?? '',
				'same_category' => 'on' === ( $this->props['same_category'] ?? 'off' ),
				'source'        => $this->props['features_source'] ?? 'all',
				'fields'        => $this->props['features_fields'] ?? '',
			)
		);

		// A Theme Builder template isn't a listing, so the builder would otherwise show an empty box.
		if ( '' === trim( $html ) && CD_Divi::is_builder() ) {
			$choices = CD_Dynamic_Tags::tag_choices();
			$html    = sprintf(
				'<div class="cd-divi-listing-field-placeholder" style="padding:12px;border:1px dashed #b5bcc2;color:#646970;">%s</div>',
				esc_html(
					sprintf(
						/* translators: %s: the listing data picked, e.g. "Address". */
						__( 'Listing: %s — shows the listing\'s own data when viewing a real listing.', 'city-directory' ),
						$choices[ $tag ] ?? $choices['title']
					)
				)
			);
		}
		return $html;
	}
}

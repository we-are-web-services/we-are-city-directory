<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The add/edit listing form's shared layout, modelled on GeoDirectory's: one row per field, the
 * label on the left and the input on the right with its help text underneath (stacking on narrow
 * screens). The same rows and order are used by the front-end submission form, the front-end
 * "edit my listing" form, and the admin edit screen's "{Type} Information" box
 * (templates/listing-form-fields.php), so the three never drift apart:
 *
 * Package → Name → Description → Categories → the type's custom fields (in the Custom Fields
 * editor's order) → event details → Location (address search, address, "Set Address on Map",
 * latitude/longitude) → linked listings → Featured Image → Additional Images.
 *
 * On the admin screen the title and description are WordPress's own, and the two image boxes sit
 * in the sidebar instead (render_featured_image_box() / render_gallery_box()).
 *
 * Rows that only some packages include carry data-cd-packages; city-directory-listing-form.js
 * shows/hides them as the package changes, and the server ignores whatever a package leaves out.
 */
class CD_Listing_Form {

	/**
	 * @param array $args 'for' => the input's id (omit for a group of inputs), 'required' => show
	 *                    a *, 'packages' => package IDs the row is shown for (null = all),
	 *                    'class' => extra row class.
	 */
	public static function open_row( $label, array $args = array() ) {
		$packages = $args['packages'] ?? null;
		$condition = '';
		if ( ! empty( $args['condition'] ) ) {
			// Show-if (Phase 50): city-directory-listing-form.js shows the row only while the other
			// field meets the rule, and the server doesn't require it while hidden.
			$condition = sprintf(
				' data-cd-cond-field="%s" data-cd-cond-rule="%s" data-cd-cond-value="%s"',
				esc_attr( $args['condition']['field'] ),
				esc_attr( $args['condition']['rule'] ),
				esc_attr( $args['condition']['value'] )
			);
		}
		printf(
			'<div class="cd-form-row %1$s"%2$s%3$s><div class="cd-form-label">',
			esc_attr( $args['class'] ?? '' ),
			self::packages_attr( $packages ),
			$condition // phpcs:ignore -- escaped above.
		);
		if ( '' !== (string) $label ) {
			$required = ! empty( $args['required'] ) ? ' <span class="cd-required" aria-hidden="true">*</span>' : '';
			if ( ! empty( $args['for'] ) ) {
				printf( '<label for="%1$s">%2$s%3$s</label>', esc_attr( $args['for'] ), esc_html( $label ), $required ); // phpcs:ignore -- $required is static markup.
			} else {
				printf( '<span class="cd-form-label-text">%1$s%2$s</span>', esc_html( $label ), $required ); // phpcs:ignore -- $required is static markup.
			}
		}
		echo '</div><div class="cd-form-input">';
	}

	public static function close_row( $help = '' ) {
		if ( '' !== (string) $help ) {
			echo '<p class="description cd-field-help">' . esc_html( $help ) . '</p>';
		}
		echo '</div></div>';
	}

	public static function section_heading( $label, $help = '', $packages = null ) {
		printf( '<div class="cd-form-section"%s>', self::packages_attr( $packages ) ); // phpcs:ignore -- attribute escaped in packages_attr().
		echo '<h3 class="cd-form-section-heading">' . esc_html( $label ) . '</h3>';
		if ( '' !== (string) $help ) {
			echo '<p class="description cd-field-help">' . esc_html( $help ) . '</p>';
		}
		echo '</div>';
	}

	protected static function packages_attr( $packages ) {
		return is_array( $packages ) ? ' data-cd-packages="' . esc_attr( implode( ',', array_map( 'intval', $packages ) ) ) . '"' : '';
	}

	/**
	 * Every category as a checkbox, children indented under their parent. Categories aren't
	 * limited by package (Phase 39 removed that).
	 */
	public static function category_checklist( $post_type, array $selected_ids = array() ) {
		$terms = get_terms(
			array(
				'taxonomy'   => CD_Directory_Types::category_tax( $post_type ),
				'hide_empty' => false,
				'orderby'    => 'name',
			)
		);
		if ( is_wp_error( $terms ) || ! $terms ) {
			echo '<p class="description">' . esc_html__( 'No categories yet.', 'city-directory' ) . '</p>';
			return;
		}
		$children = array();
		foreach ( $terms as $term ) {
			$children[ (int) $term->parent ][] = $term;
		}
		echo '<input type="hidden" name="cd_category_present" value="1" />';
		echo '<div class="cd-category-checklist">';
		self::category_branch( $children, 0, array_map( 'intval', $selected_ids ), 0 );
		echo '</div>';
	}

	protected static function category_branch( array $children, $parent, array $selected, $depth ) {
		if ( empty( $children[ $parent ] ) || $depth > 5 ) {
			return;
		}
		echo '<ul' . ( $depth ? ' class="cd-category-children"' : '' ) . '>';
		foreach ( $children[ $parent ] as $term ) {
			printf(
				'<li><label class="cd-choice"><input type="checkbox" name="cd_category[]" value="%1$d" %2$s /> %3$s</label>',
				(int) $term->term_id,
				checked( in_array( (int) $term->term_id, $selected, true ), true, false ),
				esc_html( $term->name )
			);
			self::category_branch( $children, (int) $term->term_id, $selected, $depth + 1 );
			echo '</li>';
		}
		echo '</ul>';
	}

	/**
	 * Renders the shared rows (templates/listing-form-fields.php).
	 *
	 * @param string       $context    'submit', 'edit' or 'admin'.
	 * @param string       $post_type
	 * @param WP_Post|null $post       The listing being edited (null when submitting a new one).
	 * @param array        $extra      'packages' (submit: the type's packages).
	 */
	public static function render_fields( $context, $post_type, $post = null, array $extra = array() ) {
		$post_id       = $post ? (int) $post->ID : 0;
		$details       = $post ? (array) CD_DB::get_details( $post_id, $post_type ) : array();
		$package_id    = $post_id ? CD_Packages::current_id_for_listing( $post_id ) : 0;
		$packages      = $extra['packages'] ?? array();
		$settings      = CD_Directory_Types::form_settings( $post_type );
		// The edit form has no package choice (a package changes through the dashboard), so it
		// only ever prints the fields the listing's package includes; the other two print every
		// field and let the chosen package show/hide them.
		$custom_fields = 'edit' === $context ? CD_Custom_Fields::for_package( $post_type, $package_id ) : CD_Custom_Fields::for_type( $post_type );
		$selected_cats = $post_id ? wp_get_post_terms( $post_id, CD_Directory_Types::category_tax( $post_type ), array( 'fields' => 'ids' ) ) : array();
		include CD_PLUGIN_DIR . 'templates/listing-form-fields.php';
	}

	/** The Featured Image upload: current image (with Remove), file input and guidance. */
	public static function featured_image_input( $post = null ) {
		if ( $post && has_post_thumbnail( $post ) ) {
			echo '<div class="cd-upload-current cd-featured-current">' . get_the_post_thumbnail( $post, 'medium' );
			printf( '<label class="cd-choice"><input type="checkbox" name="cd_featured_image_remove" value="1" /> %s</label></div>', esc_html__( 'Remove', 'city-directory' ) );
		}
		echo '<input type="file" id="cd_featured_image" name="cd_featured_image" accept="image/jpeg,image/png,image/webp" data-cd-image-role="featured" />';
	}

	/**
	 * The Additional Images upload: current images (drag to reorder on the admin screen, each
	 * with Remove), a multi-file input limited to the type's Max photos, and how many are used.
	 */
	public static function gallery_input( $post_type, $post = null, $sortable = false ) {
		$ids   = $post ? CD_Gallery::get_ids( $post->ID ) : array();
		$limit = CD_Directory_Types::form_settings( $post_type )['gallery_max'];
		echo '<input type="hidden" name="cd_gallery_present" value="1" />';
		if ( $ids ) {
			echo '<ul class="cd-gallery-current' . ( $sortable ? ' cd-gallery-sortable' : '' ) . '">';
			foreach ( $ids as $attachment_id ) {
				printf(
					'<li class="cd-gallery-current-item">%1$s<input type="hidden" name="cd_gallery_order[]" value="%2$d" /><label class="cd-choice"><input type="checkbox" name="cd_gallery_remove[]" value="%2$d" /> %3$s</label></li>',
					wp_get_attachment_image( $attachment_id, array( 100, 100 ), true ),
					(int) $attachment_id,
					esc_html__( 'Remove', 'city-directory' )
				);
			}
			echo '</ul>';
		}
		printf(
			'<input type="file" id="cd_gallery_images" name="cd_gallery_images[]" accept="image/jpeg,image/png,image/webp" multiple data-cd-image-role="gallery" data-cd-max="%1$d" data-cd-existing="%2$d" />',
			(int) $limit,
			count( $ids )
		);
		printf(
			'<p class="description cd-field-help">%s</p>',
			esc_html(
				sprintf(
					/* translators: 1: images used, 2: maximum images, 3: file size, e.g. "2 MB" */
					__( '%1$d of %2$d used. Max %3$s each; large photos are resized automatically.', 'city-directory' ),
					count( $ids ),
					$limit,
					CD_Images::max_size_label()
				) . ( $sortable && count( $ids ) > 1 ? ' ' . __( 'Drag to change the order.', 'city-directory' ) : '' )
			)
		);
	}

	/**
	 * Saves the Featured Image and Additional Images from a submitted form (all three forms),
	 * after the listing's other details. Everything was already checked by
	 * CD_Images::validate_request() on the front end; on the admin screen a failure is reported
	 * above the box instead of stopping the save.
	 *
	 * @return string[] Error messages for images that weren't stored.
	 */
	public static function save_images( $post_id, $gallery_limit ) {
		$errors = array();

		if ( ! empty( $_POST['cd_featured_image_remove'] ) ) {
			delete_post_thumbnail( $post_id );
		}
		if ( ! empty( $_FILES['cd_featured_image']['name'] ) ) {
			$attachment_id = CD_Images::upload( 'cd_featured_image', $post_id, 'featured' );
			if ( is_wp_error( $attachment_id ) ) {
				$errors[] = $attachment_id->get_error_message();
			} else {
				set_post_thumbnail( $post_id, $attachment_id );
			}
		}

		if ( isset( $_POST['cd_gallery_order'] ) ) {
			CD_Gallery::reorder( $post_id, (array) $_POST['cd_gallery_order'] );
		}
		foreach ( (array) ( $_POST['cd_gallery_remove'] ?? array() ) as $attachment_id ) {
			CD_Gallery::remove_id( $post_id, (int) $attachment_id );
		}
		return array_merge( $errors, CD_Gallery::handle_upload( $post_id, 'cd_gallery_images', $gallery_limit ) );
	}

	/** Additional Images the listing keeps after this save's removals (for the count check). */
	public static function gallery_kept_count( $post_id ) {
		if ( ! $post_id ) {
			return 0;
		}
		$removed = array_map( 'intval', (array) ( $_POST['cd_gallery_remove'] ?? array() ) );
		return count( array_diff( CD_Gallery::get_ids( $post_id ), $removed ) );
	}

	/**
	 * Saves the ticked categories (all three forms). Only when the form had the checklist, so a
	 * save from somewhere else never clears them.
	 */
	public static function save_categories( $post_id, $post_type ) {
		if ( empty( $_POST['cd_category_present'] ) ) {
			return;
		}
		$ids = array_values( array_filter( array_map( 'absint', (array) ( $_POST['cd_category'] ?? array() ) ) ) );
		wp_set_object_terms( $post_id, $ids, CD_Directory_Types::category_tax( $post_type ) );
	}
}

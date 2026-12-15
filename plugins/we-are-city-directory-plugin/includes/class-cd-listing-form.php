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

	const ADD_CATEGORY_ACTION = 'cd_add_category';

	public static function init() {
		add_action( 'wp_ajax_' . self::ADD_CATEGORY_ACTION, array( __CLASS__, 'ajax_add_category' ) );
	}

	/**
	 * "+ Add a new category" on the listing form: creates a category in the type's own category
	 * taxonomy and returns it so the form can select it. Administrators only (manage_categories);
	 * an existing category with the same name under the same parent is returned instead of a
	 * duplicate.
	 */
	public static function ajax_add_category() {
		if ( ! check_ajax_referer( self::ADD_CATEGORY_ACTION, 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'This page has expired. Reload it and try again.', 'city-directory' ) ), 403 );
		}
		if ( ! current_user_can( 'manage_categories' ) ) {
			wp_send_json_error( array( 'message' => __( 'Only administrators can add categories.', 'city-directory' ) ), 403 );
		}
		$post_type = sanitize_key( wp_unslash( $_POST['post_type'] ?? '' ) );
		if ( ! CD_Directory_Types::is_registered( $post_type ) ) {
			wp_send_json_error( array( 'message' => __( 'Unknown type.', 'city-directory' ) ), 400 );
		}
		$taxonomy = CD_Directory_Types::category_tax( $post_type );
		$name     = trim( sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ) );
		$parent   = (int) ( $_POST['parent'] ?? 0 );
		if ( '' === $name ) {
			wp_send_json_error( array( 'message' => __( 'Type a name for the category first.', 'city-directory' ) ), 400 );
		}
		$parent_term = null;
		if ( $parent ) {
			$parent_term = get_term( $parent, $taxonomy );
			if ( ! $parent_term || is_wp_error( $parent_term ) ) {
				wp_send_json_error( array( 'message' => __( 'That parent category no longer exists.', 'city-directory' ) ), 400 );
			}
		}

		$existing = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'name'       => $name,
				'parent'     => $parent,
				'hide_empty' => false,
				'number'     => 1,
			)
		);
		$created = false;
		if ( ! is_wp_error( $existing ) && $existing ) {
			$term_id = (int) $existing[0]->term_id;
		} else {
			$result = wp_insert_term( $name, $taxonomy, array( 'parent' => $parent ) );
			if ( is_wp_error( $result ) ) {
				wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
			}
			$term_id = (int) $result['term_id'];
			$created = true;
		}

		wp_send_json_success(
			array(
				'id'      => $term_id,
				'label'   => $parent_term ? $parent_term->name . ' › ' . $name : $name,
				'created' => $created,
			)
		);
	}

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
	 * The "Uncategorized" term of a type's category list, created the first time it is needed
	 * (Phase 75). It is what the Main category starts on, so a listing is never left without one.
	 *
	 * @return int Term id, or 0 if it could not be made.
	 */
	public static function uncategorized_term_id( $post_type ) {
		$taxonomy = CD_Directory_Types::category_tax( $post_type );
		// An existing one counts however it was made: by this slug, or by name with a different slug
		// ("uncategorized-1", as GeoDirectory left on We Are Goliad TX).
		$existing = get_term_by( 'slug', 'uncategorized', $taxonomy );
		if ( ! $existing || is_wp_error( $existing ) ) {
			$named    = get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'name'       => __( 'Uncategorized', 'city-directory' ),
					'hide_empty' => false,
					'number'     => 1,
					'orderby'    => 'term_id',
				)
			);
			$existing = ( ! is_wp_error( $named ) && $named ) ? $named[0] : null;
		}
		if ( $existing ) {
			return (int) $existing->term_id;
		}
		$made = wp_insert_term( __( 'Uncategorized', 'city-directory' ), $taxonomy, array( 'slug' => 'uncategorized' ) );
		return is_wp_error( $made ) ? 0 : (int) $made['term_id'];
	}

	/** The listing's Main category: the saved one while it is still assigned, otherwise its first category. */
	public static function primary_category_id( $post_id, $post_type ) {
		$assigned = wp_get_post_terms( $post_id, CD_Directory_Types::category_tax( $post_type ), array( 'fields' => 'ids' ) );
		if ( is_wp_error( $assigned ) || ! $assigned ) {
			return 0;
		}
		$saved = (int) get_post_meta( $post_id, CD_Category_Meta::PRIMARY_META, true );
		return in_array( $saved, array_map( 'intval', $assigned ), true ) ? $saved : (int) $assigned[0];
	}

	/**
	 * The category fields (Phase 75): a Main category (one choice, starting on Uncategorized) and
	 * More categories (a searchable multi-select whose picks show as tags with an x to remove them).
	 * Both are real <select>s, so the form still works without JavaScript; city-directory-listing-form.js
	 * turns them into the searchable pickers.
	 */
	public static function category_picker( $post_type, array $selected_ids = array(), $primary_id = 0 ) {
		$terms = get_terms(
			array(
				'taxonomy'   => CD_Directory_Types::category_tax( $post_type ),
				'hide_empty' => false,
				'orderby'    => 'name',
			)
		);
		if ( is_wp_error( $terms ) ) {
			$terms = array();
		}
		$uncategorized = self::uncategorized_term_id( $post_type );
		if ( $uncategorized && ! wp_list_filter( $terms, array( 'term_id' => $uncategorized ) ) ) {
			$terms = array_merge( $terms, array( get_term( $uncategorized ) ) );
		}
		$selected_ids = array_map( 'intval', $selected_ids );
		$primary_id   = (int) $primary_id ? (int) $primary_id : $uncategorized;
		// Children sit under their parent and are named with it ("Food › Bakery"), so a tag still says
		// which group it belongs to.
		$children = array();
		foreach ( $terms as $term ) {
			$children[ (int) $term->parent ][] = $term;
		}
		$options = array();
		$walk    = function ( $parent, $depth, $path ) use ( &$walk, &$options, $children ) {
			if ( empty( $children[ $parent ] ) || $depth > 5 ) {
				return;
			}
			foreach ( $children[ $parent ] as $term ) {
				$label     = $path ? $path . ' › ' . $term->name : $term->name;
				$options[] = array( (int) $term->term_id, $label );
				$walk( (int) $term->term_id, $depth + 1, $label );
			}
		};
		$walk( 0, 0, '' );

		echo '<input type="hidden" name="cd_category_present" value="1" />';
		echo '<div class="cd-form-row cd-form-row-categories"><div class="cd-form-label"><label for="cd_category_primary">' . esc_html__( 'Main category', 'city-directory' ) . '</label></div><div class="cd-form-input">';
		echo '<select id="cd_category_primary" name="cd_category_primary" class="cd-category-primary" data-cd-search-placeholder="' . esc_attr__( 'Type to search', 'city-directory' ) . '">';
		foreach ( $options as $o ) {
			printf( '<option value="%1$d" %2$s>%3$s</option>', $o[0], selected( $o[0], $primary_id, false ), esc_html( $o[1] ) );
		}
		echo '</select><p class="cd-form-help">' . esc_html__( 'The category this listing is shown under first. It starts on Uncategorized; choose the one that fits best.', 'city-directory' ) . '</p></div></div>';

		// Administrators can add a category without leaving the form (Phase 138).
		if ( current_user_can( 'manage_categories' ) ) {
			echo '<div class="cd-form-row cd-form-row-categories cd-new-category-row"><div class="cd-form-label"></div><div class="cd-form-input">';
			printf(
				'<div class="cd-new-category" data-post-type="%1$s" data-nonce="%2$s" data-ajax-url="%3$s">',
				esc_attr( $post_type ),
				esc_attr( wp_create_nonce( self::ADD_CATEGORY_ACTION ) ),
				esc_url( admin_url( 'admin-ajax.php' ) )
			);
			echo '<button type="button" class="button-link cd-new-category-toggle" aria-expanded="false">' . esc_html__( '+ Add a new category', 'city-directory' ) . '</button>';
			echo '<span class="cd-new-category-fields" hidden>';
			echo '<input type="text" class="cd-new-category-name" maxlength="60" placeholder="' . esc_attr__( 'New category name', 'city-directory' ) . '" aria-label="' . esc_attr__( 'New category name', 'city-directory' ) . '" /> ';
			echo '<select class="cd-new-category-parent" aria-label="' . esc_attr__( 'Parent category', 'city-directory' ) . '"><option value="0">' . esc_html__( 'Top level (no parent)', 'city-directory' ) . '</option>';
			foreach ( $children[0] ?? array() as $top ) {
				if ( (int) $top->term_id === $uncategorized ) {
					continue;
				}
				printf( '<option value="%1$d">%2$s</option>', (int) $top->term_id, esc_html( $top->name ) );
			}
			echo '</select> ';
			echo '<button type="button" class="button cd-new-category-add">' . esc_html__( 'Add category', 'city-directory' ) . '</button>';
			echo '<span class="cd-new-category-message" role="status"></span>';
			echo '</span></div>';
			echo '<p class="cd-form-help">' . esc_html__( 'Adds it to this type\'s categories for everyone and chooses it as the Main category here.', 'city-directory' ) . '</p>';
			echo '</div></div>';
		}

		echo '<div class="cd-form-row cd-form-row-categories"><div class="cd-form-label"><label for="cd_category_more">' . esc_html__( 'More categories', 'city-directory' ) . '</label></div><div class="cd-form-input">';
		printf(
			'<select id="cd_category_more" name="cd_category[]" class="cd-category-more" multiple data-cd-placeholder="%1$s" data-cd-search-placeholder="%2$s">',
			esc_attr__( 'Search and add as many as fit', 'city-directory' ),
			esc_attr__( 'Type to search', 'city-directory' )
		);
		foreach ( $options as $o ) {
			if ( $o[0] === $uncategorized ) {
				continue;
			}
			printf( '<option value="%1$d" %2$s>%3$s</option>', $o[0], selected( in_array( $o[0], $selected_ids, true ) && $o[0] !== $primary_id, true, false ), esc_html( $o[1] ) );
		}
		echo '</select><p class="cd-form-help">' . esc_html__( 'Any other categories that fit. Each shows as a tag; click the x on a tag to remove it.', 'city-directory' ) . '</p></div></div>';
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
		$primary_cat   = $post_id ? self::primary_category_id( $post_id, $post_type ) : 0;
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
	public static function gallery_input( $post_type, $post = null, $sortable = false, $package_id = 0, $limits = null ) {
		$ids   = $post ? CD_Gallery::get_ids( $post->ID ) : array();
		$limit = CD_Directory_Types::gallery_limit( $post_type, (int) $package_id );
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
			'<input type="file" id="cd_gallery_images" name="cd_gallery_images[]" accept="image/jpeg,image/png,image/webp" multiple data-cd-image-role="gallery" data-cd-max="%1$d" data-cd-existing="%2$d"%3$s />',
			(int) $limit,
			count( $ids ),
			is_array( $limits ) ? ' data-cd-limits="' . esc_attr( wp_json_encode( $limits ) ) . '"' : ''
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
		$taxonomy = CD_Directory_Types::category_tax( $post_type );
		$valid    = function ( $id ) use ( $taxonomy ) {
			return $id && term_exists( $id, $taxonomy );
		};
		$primary = absint( $_POST['cd_category_primary'] ?? 0 );
		$more    = array_map( 'absint', (array) ( $_POST['cd_category'] ?? array() ) );
		$ids     = array();
		foreach ( array_merge( array( $primary ), $more ) as $id ) {
			if ( $id && ! in_array( $id, $ids, true ) && $valid( $id ) ) {
				$ids[] = $id;
			}
		}
		// Uncategorized is only a starting point: once a real category is chosen it is dropped, and the
		// first real one becomes the Main category. With nothing chosen the listing stays Uncategorized.
		$uncategorized = self::uncategorized_term_id( $post_type );
		if ( count( $ids ) > 1 ) {
			$ids = array_values( array_diff( $ids, array( $uncategorized ) ) );
		}
		if ( ! $ids && $uncategorized ) {
			$ids = array( $uncategorized );
		}
		if ( ! in_array( $primary, $ids, true ) ) {
			$primary = $ids ? $ids[0] : 0;
		}
		wp_set_object_terms( $post_id, $ids, $taxonomy );
		update_post_meta( $post_id, CD_Category_Meta::PRIMARY_META, $primary );
	}
}

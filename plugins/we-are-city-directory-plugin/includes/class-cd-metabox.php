<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The admin Add/Edit screen for every directory type, laid out like GeoDirectory's: the classic
 * editor (title and description on top), then one "{Type} Information" box holding the package
 * choice, categories, the type's fields, the address with its map pin, and the private-address and
 * claiming options (templates/listing-form-fields.php, shared with the front-end forms), plus
 * Featured Image and Additional Images boxes in the sidebar.
 */
class CD_Metabox {

	const NONCE_ACTION = 'cd_save_details';
	const NONCE_FIELD  = 'cd_details_nonce';

	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_metabox' ) );
		add_action( 'save_post', array( __CLASS__, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'post_edit_form_tag', array( __CLASS__, 'multipart_form_tag' ) );
		add_filter( 'use_block_editor_for_post_type', array( __CLASS__, 'use_classic_editor' ), 20, 2 );
	}

	/**
	 * Directory types edit in the classic editor, so the "{Type} Information" box sits right under
	 * the description rather than below a full-height block editor. Pages and posts are untouched.
	 */
	public static function use_classic_editor( $use_block_editor, $post_type ) {
		return CD_Directory_Types::is_registered( $post_type ) ? false : $use_block_editor;
	}

	/**
	 * The classic post-edit form isn't multipart by default, so the image boxes and File/Image
	 * fields wouldn't reach $_FILES without it.
	 */
	public static function multipart_form_tag( $post ) {
		if ( $post instanceof WP_Post && CD_Directory_Types::is_registered( $post->post_type ) ) {
			echo ' enctype="multipart/form-data"';
		}
	}

	public static function enqueue( $hook ) {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen || ! CD_Directory_Types::is_registered( $screen->post_type ) ) {
			return;
		}

		wp_enqueue_style( 'cd-admin', CD_PLUGIN_URL . 'assets/css/city-directory-admin.css', array(), CD_VERSION );
		CD_Assets::enqueue_listing_form_scripts( true );
		wp_enqueue_script( 'cd-listing-links', CD_PLUGIN_URL . 'assets/js/city-directory-listing-links.js', array( 'cd-map' ), CD_VERSION, true );
	}

	public static function add_metabox( $post_type ) {
		if ( ! CD_Directory_Types::is_registered( $post_type ) ) {
			return;
		}
		add_meta_box(
			'cd_listing_details',
			/* translators: %s: custom post type singular name, e.g. "Business" */
			sprintf( __( '%s Information', 'city-directory' ), CD_Directory_Types::singular_name( $post_type ) ),
			array( __CLASS__, 'render' ),
			$post_type,
			'normal',
			'high'
		);
		add_meta_box( 'cd_featured_image_box', CD_Directory_Types::core_label( $post_type, 'photo' ), array( __CLASS__, 'render_featured_image_box' ), $post_type, 'side', 'default' );
		add_meta_box( 'cd_additional_images_box', CD_Directory_Types::core_label( $post_type, 'gallery' ), array( __CLASS__, 'render_gallery_box' ), $post_type, 'side', 'default' );

		// Replaced by the boxes above: WordPress's own Featured image box, and the category box
		// (categories are a checklist inside the Information box, as on the front-end form).
		remove_meta_box( 'postimagediv', $post_type, 'side' );
		remove_meta_box( CD_Directory_Types::category_tax( $post_type ) . 'div', $post_type, 'side' );
	}

	public static function render( $post ) {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD );
		$details        = CD_DB::get_details( $post->ID, $post->post_type );
		$directory_type = CD_Directory_Types::get( $post->post_type );
		include CD_PLUGIN_DIR . 'templates/admin/metabox-details.php';
	}

	public static function render_featured_image_box( $post ) {
		echo '<div class="cd-listing-form-fields cd-image-box">';
		CD_Listing_Form::featured_image_input( $post );
		echo '<p class="description cd-field-help">' . esc_html( CD_Images::featured_help() ) . '</p></div>';
	}

	public static function render_gallery_box( $post ) {
		$offered  = CD_Packages::for_type( $post->post_type, false );
		$limits   = CD_Directory_Types::gallery_limits_for_packages( $offered );
		$with     = array_keys( array_filter( $limits ) );
		$packages = count( $with ) === count( $limits ) ? null : $with;
		printf(
			'<div class="cd-listing-form-fields cd-image-box"%s>',
			is_array( $packages ) ? ' data-cd-packages="' . esc_attr( implode( ',', $packages ) ) . '"' : ''
		);
		CD_Listing_Form::gallery_input( $post->post_type, $post, true, CD_Packages::current_id_for_listing( $post->ID ), $limits );
		echo '<p class="description cd-package-excluded-note">' . esc_html__( 'Not included with the package chosen for this listing.', 'city-directory' ) . '</p>';
		echo '</div>';
	}

	/**
	 * The package the admin screen is saving with: the one just chosen in the Package row (unless
	 * Stripe bills the listing, where it can't change here), otherwise the one on file.
	 */
	protected static function package_for_save( $post_id ) {
		if ( isset( $_POST['cd_listing_package_id'] ) && current_user_can( 'manage_options' ) && ! CD_Subscriptions::is_billed_by_stripe( CD_Subscriptions::get_by_listing( $post_id ) ) ) {
			return (int) $_POST['cd_listing_package_id'];
		}
		return CD_Packages::current_id_for_listing( $post_id );
	}

	public static function save( $post_id ) {
		if ( ! CD_Directory_Types::is_registered( get_post_type( $post_id ) ) ) {
			return;
		}
		if ( ! isset( $_POST[ self::NONCE_FIELD ] ) || ! wp_verify_nonce( $_POST[ self::NONCE_FIELD ], self::NONCE_ACTION ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// save_post fires again for anything this save itself triggers (e.g. media uploads
		// updating the parent), so guard against running twice.
		remove_action( 'save_post', array( __CLASS__, 'save' ) );

		$post_type  = get_post_type( $post_id );
		$package_id = self::package_for_save( $post_id );
		$fields     = self::collect_fields_from_request( $post_type, $package_id );
		$result     = CD_DB::save_details( $post_id, $post_type, $fields );
		$errors     = CD_Custom_Fields::handle_uploads( $post_id, $post_type, $package_id );
		CD_Listing_Form::save_categories( $post_id, $post_type );

		if ( is_wp_error( $result ) ) {
			set_transient( 'cd_geocode_error_' . $post_id, $result->get_error_message(), 45 );
		} else {
			delete_transient( 'cd_geocode_error_' . $post_id );
		}

		// Images are checked here too, but a bad one only skips that image (reported above the
		// box after the reload) rather than stopping the whole save, as the front end does.
		$limit  = CD_Directory_Types::gallery_limit( $post_type, $package_id );
		$new    = count( CD_Images::files_from_multi( 'cd_gallery_images' ) );
		$room   = max( 0, $limit - CD_Listing_Form::gallery_kept_count( $post_id ) );
		if ( $new > $room ) {
			/* translators: 1: images chosen, 2: images that fit */
			$errors[] = sprintf( __( '%1$d additional images were chosen but only %2$d fit within this listing\'s limit, so only the first %2$d were added.', 'city-directory' ), $new, $room );
		}
		$errors = array_merge( $errors, CD_Listing_Form::save_images( $post_id, $limit ) );
		if ( $errors ) {
			set_transient( 'cd_image_errors_' . $post_id, $errors, 60 );
		}

		add_action( 'save_post', array( __CLASS__, 'save' ) );
	}

	/**
	 * Base address fields (present on every directory type) plus whichever custom fields the
	 * package includes — shared by the admin screen's save and both front-end forms, so the three
	 * never sanitize the same POST data two different ways.
	 */
	public static function collect_fields_from_request( $post_type, $package_id = 0 ) {
		$fields = array(
			'address_line1'         => wp_unslash( $_POST['cd_address_line1'] ?? '' ),
			'address_line2'         => wp_unslash( $_POST['cd_address_line2'] ?? '' ),
			'city'                  => wp_unslash( $_POST['cd_city'] ?? '' ),
			'region'                => wp_unslash( $_POST['cd_region'] ?? '' ),
			'postal_code'           => wp_unslash( $_POST['cd_postal_code'] ?? '' ),
			'country'               => wp_unslash( $_POST['cd_country'] ?? '' ),
		);

		// The map pin / Latitude & Longitude boxes. CD_DB::save_details() only uses them when they
		// changed (a pin was placed or dragged, or they were typed in), otherwise it geocodes the
		// address as before.
		if ( isset( $_POST['cd_lat'], $_POST['cd_lng'] ) ) {
			$fields['lat'] = trim( (string) wp_unslash( $_POST['cd_lat'] ) );
			$fields['lng'] = trim( (string) wp_unslash( $_POST['cd_lng'] ) );
		}

		// Only the admin screen renders the Private Address checkbox (it's the site owner's call,
		// not the listing's own claimant) — cd_private_address_present is a hidden sentinel that
		// field carries alongside it, present only on that one form. Without this guard, a
		// front-end save (which never shows this checkbox) would silently reset an admin-set
		// private_address back to 0 every time, since an unchecked checkbox submits nothing.
		if ( isset( $_POST['cd_private_address_present'] ) ) {
			$fields['private_address'] = ! empty( $_POST['cd_private_address'] ) ? 1 : 0;
		}

		$fields = array_merge( $fields, CD_Custom_Fields::sanitize_submitted( $post_type, $package_id ) );

		if ( CD_Events::type_supports_events( $post_type ) ) {
			$fields = array_merge( $fields, CD_Events::sanitize_submitted() );
		}

		return $fields;
	}
}

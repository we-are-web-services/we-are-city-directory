<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CD_Metabox {

	const NONCE_ACTION = 'cd_save_details';
	const NONCE_FIELD  = 'cd_details_nonce';

	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_metabox' ) );
		add_action( 'save_post', array( __CLASS__, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'post_edit_form_tag', array( __CLASS__, 'multipart_form_tag' ) );
	}

	/**
	 * The classic post-edit form isn't multipart by default, so File/Image custom fields (and the
	 * gallery upload) in this box wouldn't reach $_FILES without it.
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
		$post_types = wp_list_pluck( CD_Directory_Types::all( true ), 'post_type' );
		$screen     = get_current_screen();
		if ( ! $screen || ! in_array( $screen->post_type, $post_types, true ) ) {
			return;
		}

		wp_enqueue_script( 'cd-listing-links', CD_PLUGIN_URL . 'assets/js/city-directory-listing-links.js', array(), CD_VERSION, true );
		wp_localize_script(
			'cd-listing-links',
			'cdSettings',
			array(
				'restBase'  => esc_url_raw( rest_url( 'city-directory/v1/' ) ),
				'restNonce' => wp_create_nonce( 'wp_rest' ),
			)
		);
	}

	public static function add_metabox() {
		$post_types = wp_list_pluck( CD_Directory_Types::all( true ), 'post_type' );
		if ( ! $post_types ) {
			return;
		}
		add_meta_box(
			'cd_listing_details',
			__( 'Listing Details', 'city-directory' ),
			array( __CLASS__, 'render' ),
			$post_types,
			'normal',
			'high'
		);
	}

	public static function render( $post ) {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD );
		$post_type     = $post->post_type;
		$details       = CD_DB::get_details( $post->ID, $post_type );
		$custom_fields = CD_Custom_Fields::for_type( $post_type );
		$event_details = $details;
		$directory_type = CD_Directory_Types::get( $post_type );
		include CD_PLUGIN_DIR . 'templates/admin/metabox-details.php';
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

		$post_type = get_post_type( $post_id );
		$fields    = self::collect_fields_from_request( $post_type );
		$result    = CD_DB::save_details( $post_id, $post_type, $fields );
		CD_Custom_Fields::handle_uploads( $post_id, $post_type );

		if ( is_wp_error( $result ) ) {
			set_transient( 'cd_geocode_error_' . $post_id, $result->get_error_message(), 45 );
		} else {
			delete_transient( 'cd_geocode_error_' . $post_id );
		}

		foreach ( (array) ( $_POST['cd_gallery_remove'] ?? array() ) as $attachment_id ) {
			CD_Gallery::remove_id( $post_id, (int) $attachment_id );
		}
		CD_Gallery::handle_upload( $post_id, 'cd_gallery_images', CD_Gallery::max_photos_for_listing( $post_id ) );
	}

	/**
	 * Base address fields (present on every directory type) plus whichever custom fields
	 * that type defines — shared by the admin metabox save handler and the front-end
	 * submission form, so the two never sanitize the same POST data two different ways.
	 */
	public static function collect_fields_from_request( $post_type ) {
		$fields = array(
			'address_line1'         => wp_unslash( $_POST['cd_address_line1'] ?? '' ),
			'address_line2'         => wp_unslash( $_POST['cd_address_line2'] ?? '' ),
			'city'                  => wp_unslash( $_POST['cd_city'] ?? '' ),
			'region'                => wp_unslash( $_POST['cd_region'] ?? '' ),
			'postal_code'           => wp_unslash( $_POST['cd_postal_code'] ?? '' ),
			'country'               => wp_unslash( $_POST['cd_country'] ?? '' ),
			'allow_external_links'  => ! empty( $_POST['cd_allow_external_links'] ) ? 1 : 0,
		);

		// Only the admin metabox renders the Private Address checkbox (it's the site owner's
		// call, not the listing's own claimant) — cd_private_address_present is a hidden
		// sentinel that field carries alongside it, present only on that one form. Without
		// this guard, a front-end submission or "edit my listing" save (neither of which ever
		// shows this checkbox) would silently reset an admin-set private_address back to 0
		// every time, since a plain unchecked checkbox submits nothing at all.
		if ( isset( $_POST['cd_private_address_present'] ) ) {
			$fields['private_address'] = ! empty( $_POST['cd_private_address'] ) ? 1 : 0;
		}

		$fields = array_merge( $fields, CD_Custom_Fields::sanitize_submitted( $post_type ) );

		if ( CD_Events::type_supports_events( $post_type ) ) {
			$fields = array_merge( $fields, CD_Events::sanitize_submitted() );
		}

		return $fields;
	}
}

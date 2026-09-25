<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Front-end "edit my listing" — the whole reason CD_Claims stopped promoting a claimant to
 * the Author role: with this in place, editing a listing never needs wp-admin at all, so
 * every front-end user (self-submitted or claimed) can stay at Subscriber permanently.
 * Piggybacks on the [cd_submit_listing] shortcode/page via ?cd_edit=<id>, the same way
 * CD_Checkout::maybe_render_checkout() already piggybacks via ?cd_checkout=<id> — checked
 * first in CD_Submission_Form::render_form() so the two never conflict.
 */
class CD_Listing_Editor {

	const NONCE_ACTION = 'cd_edit_listing';
	const NONCE_FIELD  = 'cd_edit_listing_nonce';

	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'handle_edit_submission' ) );
	}

	public static function is_authorized_editor( $post ) {
		if ( ! $post || ! is_user_logged_in() ) {
			return false;
		}
		return get_current_user_id() === (int) $post->post_author || current_user_can( 'manage_options' );
	}

	public static function maybe_render_edit() {
		if ( empty( $_GET['cd_edit'] ) ) {
			return null;
		}

		$post_id = (int) $_GET['cd_edit'];
		$post    = get_post( $post_id );

		if ( ! $post || ! CD_Directory_Types::is_registered( $post->post_type ) ) {
			return '<p>' . esc_html__( 'Listing not found.', 'city-directory' ) . '</p>';
		}
		if ( ! is_user_logged_in() ) {
			return '<p>' . esc_html__( 'Please log in to edit this listing.', 'city-directory' ) . '</p>';
		}
		if ( ! self::is_authorized_editor( $post ) ) {
			return '<p>' . esc_html__( 'You are not authorized to edit this listing.', 'city-directory' ) . '</p>';
		}

		$post_type             = $post->post_type;
		$type                  = CD_Directory_Types::get( $post_type );
		$details               = CD_DB::get_details( $post_id, $post_type );
		$custom_fields         = CD_Custom_Fields::for_type( $post_type );
		$categories            = get_terms( array( 'taxonomy' => CD_Directory_Types::category_tax( $post_type ), 'hide_empty' => false ) );
		$selected_category_ids = wp_get_post_terms( $post_id, CD_Directory_Types::category_tax( $post_type ), array( 'fields' => 'ids' ) );
		$message               = isset( $_GET['cd_updated'] ) ? __( 'Your listing has been updated.', 'city-directory' ) : null;

		ob_start();
		include CD_PLUGIN_DIR . 'templates/content-edit-listing-form.php';
		return ob_get_clean();
	}

	public static function handle_edit_submission() {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! isset( $_POST[ self::NONCE_FIELD ] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( $_POST[ self::NONCE_FIELD ], self::NONCE_ACTION ) ) {
			wp_die( esc_html__( 'Security check failed. Please go back and try again.', 'city-directory' ), '', array( 'response' => 400 ) );
		}

		$post_id = (int) ( $_POST['cd_listing_id'] ?? 0 );
		$post    = get_post( $post_id );

		if ( ! self::is_authorized_editor( $post ) ) {
			wp_die( esc_html__( 'You are not authorized to edit this listing.', 'city-directory' ), '', array( 'response' => 403, 'back_link' => true ) );
		}

		$post_type = $post->post_type;

		$title = sanitize_text_field( wp_unslash( $_POST['cd_title'] ?? '' ) );
		$body  = wp_kses_post( wp_unslash( $_POST['cd_description'] ?? '' ) );
		if ( '' === $title ) {
			wp_die( esc_html__( 'A listing name is required.', 'city-directory' ), '', array( 'response' => 400, 'back_link' => true ) );
		}

		$missing = CD_Custom_Fields::missing_required( $post_type, (array) CD_DB::get_details( $post_id, $post_type ) );
		if ( $missing ) {
			wp_die(
				/* translators: %s: comma-separated field labels */
				esc_html( sprintf( __( 'Please fill in the required fields: %s.', 'city-directory' ), implode( ', ', $missing ) ) ),
				'',
				array( 'response' => 400, 'back_link' => true )
			);
		}

		// Admins are trusted to override this — same bypass the admin metabox already gets.
		if ( ! current_user_can( 'manage_options' ) ) {
			$location = CD_Locations::submitted_city_state();
			if ( ! CD_Locations::is_allowed( $location['city'], $location['state'] ) ) {
				wp_die(
					esc_html( sprintf( __( 'That address isn\'t in a city this directory covers. Accepted: %s.', 'city-directory' ), CD_Locations::allowed_locations_label() ) ),
					'',
					array( 'response' => 400, 'back_link' => true )
				);
			}
		}

		wp_update_post( array( 'ID' => $post_id, 'post_title' => $title, 'post_content' => $body ) );

		if ( isset( $_POST['cd_category'] ) ) {
			$category_ids = array_map( 'absint', (array) $_POST['cd_category'] );

			$sub_row = CD_Subscriptions::get_by_listing( $post_id );
			$package = $sub_row ? CD_Packages::get( $sub_row['package_id'] ) : null;
			if ( $package && $package['max_categories'] > 0 ) {
				$category_ids = array_slice( $category_ids, 0, $package['max_categories'] );
			}
			wp_set_object_terms( $post_id, $category_ids, CD_Directory_Types::category_tax( $post_type ) );
		}

		$fields = CD_Metabox::collect_fields_from_request( $post_type );
		CD_DB::save_details( $post_id, $post_type, $fields );
		CD_Custom_Fields::handle_uploads( $post_id, $post_type );

		if ( ! empty( $_FILES['cd_featured_image']['name'] ) ) {
			CD_Submission_Form::handle_image_upload( $post_id );
		}

		foreach ( (array) ( $_POST['cd_gallery_remove'] ?? array() ) as $attachment_id ) {
			CD_Gallery::remove_id( $post_id, (int) $attachment_id );
		}
		CD_Gallery::handle_upload( $post_id, 'cd_gallery_images', CD_Gallery::max_photos_for_listing( $post_id ) );

		wp_safe_redirect( add_query_arg( 'cd_updated', '1', wp_get_referer() ) );
		exit;
	}
}

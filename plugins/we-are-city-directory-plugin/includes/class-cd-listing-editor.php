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

	const DELETE_NONCE_ACTION = 'cd_delete_listing_';
	const DELETE_NONCE_FIELD  = 'cd_delete_listing_nonce';

	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'handle_edit_submission' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_delete' ) );
	}

	/* ------------------------------------------------------------------ *
	 * Owner delete (Phase 51)
	 * ------------------------------------------------------------------ */

	/**
	 * Admins can always delete a listing; its owner only when Settings → Listing Owners → "Owners
	 * can delete their listings" is on.
	 */
	public static function can_delete( $post ) {
		if ( ! $post instanceof WP_Post || ! is_user_logged_in() || ! CD_Directory_Types::is_registered( $post->post_type ) || 'trash' === $post->post_status ) {
			return false;
		}
		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}
		return CD_Admin_Settings::get( 'cd_owner_delete' ) && get_current_user_id() === (int) $post->post_author;
	}

	/** The "Delete listing" button, which asks the owner to confirm first. */
	public static function delete_form_html( WP_Post $post ) {
		if ( ! self::can_delete( $post ) ) {
			return '';
		}
		$sub     = CD_Subscriptions::get_by_listing( $post->ID );
		$billed  = $sub && ! empty( $sub['stripe_subscription_id'] ) && 'canceled' !== $sub['status'];
		$confirm = $billed
			/* translators: %s: listing title */
			? sprintf( __( 'Delete "%s"? Its subscription will be canceled first, and the listing will be removed from the website.', 'city-directory' ), get_the_title( $post ) )
			/* translators: %s: listing title */
			: sprintf( __( 'Delete "%s"? It will be removed from the website.', 'city-directory' ), get_the_title( $post ) );
		ob_start();
		?>
		<form method="post" class="cd-listing-delete-form" onsubmit="return window.confirm(this.getAttribute('data-confirm'));" data-confirm="<?php echo esc_attr( html_entity_decode( $confirm, ENT_QUOTES, 'UTF-8' ) ); ?>">
			<?php wp_nonce_field( self::DELETE_NONCE_ACTION . $post->ID, self::DELETE_NONCE_FIELD ); ?>
			<input type="hidden" name="cd_delete_listing_id" value="<?php echo esc_attr( $post->ID ); ?>" />
			<button type="submit"><?php esc_html_e( 'Delete Listing', 'city-directory' ); ?></button>
		</form>
		<?php
		return ob_get_clean();
	}

	/**
	 * Cancels any live Stripe subscription first (so nobody keeps paying for a listing that's
	 * gone), then moves the listing to the trash, where an admin can still restore it, and emails
	 * the admin. If Stripe won't cancel, nothing is deleted and the owner is told why.
	 */
	public static function handle_delete() {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! isset( $_POST[ self::DELETE_NONCE_FIELD ] ) ) {
			return;
		}
		$post_id = (int) ( $_POST['cd_delete_listing_id'] ?? 0 );
		if ( ! wp_verify_nonce( sanitize_key( $_POST[ self::DELETE_NONCE_FIELD ] ), self::DELETE_NONCE_ACTION . $post_id ) ) {
			wp_die( esc_html__( 'Security check failed. Please go back and try again.', 'city-directory' ), '', array( 'response' => 400, 'back_link' => true ) );
		}
		$post = get_post( $post_id );
		if ( ! $post || ! CD_Directory_Types::is_registered( $post->post_type ) ) {
			wp_die( esc_html__( 'Listing not found.', 'city-directory' ), '', array( 'response' => 404, 'back_link' => true ) );
		}
		if ( ! self::can_delete( $post ) ) {
			wp_die( esc_html__( 'You are not allowed to delete this listing.', 'city-directory' ), '', array( 'response' => 403, 'back_link' => true ) );
		}

		$sub = CD_Subscriptions::get_by_listing( $post_id );
		if ( $sub && ! empty( $sub['stripe_subscription_id'] ) && 'canceled' !== $sub['status'] ) {
			$canceled = CD_Subscriptions::cancel_now( $post_id );
			if ( is_wp_error( $canceled ) ) {
				wp_die(
					/* translators: %s: error from Stripe */
					esc_html( sprintf( __( 'The subscription could not be canceled, so the listing was not deleted: %s', 'city-directory' ), $canceled->get_error_message() ) ),
					'',
					array( 'response' => 400, 'back_link' => true )
				);
			}
		}

		$user = wp_get_current_user();
		wp_trash_post( $post_id );
		if ( ! current_user_can( 'manage_options' ) ) {
			CD_Notifications::listing_deleted( get_post( $post_id ), $user );
		}

		// The raw referer: wp_get_referer() returns nothing when the form posts to its own page.
		$back = wp_validate_redirect( (string) wp_get_raw_referer(), '' );
		// Leaving the deleted listing's own edit form or page would only show "not found".
		if ( '' === $back || false !== strpos( $back, 'cd_edit=' ) || get_permalink( $post_id ) === $back ) {
			$back = CD_Submission_Form::find_my_listings_url() ?: home_url( '/' );
		}
		wp_safe_redirect( add_query_arg( 'cd_deleted', '1', remove_query_arg( array( 'cd_edit', 'cd_updated' ), $back ) ) );
		exit;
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

		$package_id = CD_Packages::current_id_for_listing( $post_id );
		$missing    = CD_Custom_Fields::missing_required( $post_type, (array) CD_DB::get_details( $post_id, $post_type ), $package_id );
		if ( $missing ) {
			wp_die(
				/* translators: %s: comma-separated field labels */
				esc_html( sprintf( __( 'Please fill in the required fields: %s.', 'city-directory' ), implode( ', ', $missing ) ) ),
				'',
				array( 'response' => 400, 'back_link' => true )
			);
		}

		$gallery_limit = CD_Directory_Types::gallery_limit( $post_type, $package_id );
		$images_ok     = CD_Images::validate_request( $post_type, $package_id, $gallery_limit, CD_Listing_Form::gallery_kept_count( $post_id ) );
		if ( is_wp_error( $images_ok ) ) {
			wp_die( esc_html( $images_ok->get_error_message() ), '', array( 'response' => 400, 'back_link' => true ) );
		}

		// Admins are trusted to override this — same bypass the admin metabox already gets.
		if ( ! current_user_can( 'manage_options' ) ) {
			$location = CD_Locations::submitted_city_state();
			if ( ! CD_Locations::is_allowed( $location['city'], $location['state'] ) ) {
				wp_die(
					esc_html( sprintf( __( 'That address isn\'t in a city this website covers. Accepted: %s.', 'city-directory' ), CD_Locations::allowed_locations_label() ) ),
					'',
					array( 'response' => 400, 'back_link' => true )
				);
			}
		}

		// Field rules (Phase 50: patterns, date limits) — checked before anything is saved.
		$fields  = CD_Metabox::collect_fields_from_request( $post_type, $package_id );
		$invalid = CD_Custom_Fields::invalid_values( $post_type, $fields, $package_id );
		if ( $invalid ) {
			wp_die( esc_html( implode( ' ', $invalid ) ), '', array( 'response' => 400, 'back_link' => true ) );
		}

		wp_update_post( array( 'ID' => $post_id, 'post_title' => $title, 'post_content' => $body ) );

		CD_Listing_Form::save_categories( $post_id, $post_type );

		CD_DB::save_details( $post_id, $post_type, $fields );
		CD_Facebook_Box::save_switch( $post_id );

		// An owner's edit to a live listing goes out without review, so the admin hears about it
		// (Phase 51), with what changed.
		if ( 'publish' === $post->post_status && ! current_user_can( 'manage_options' ) ) {
			$changed = CD_Field_History::last_changed_labels( $post_type );
			if ( $title !== $post->post_title ) {
				array_unshift( $changed, __( 'Name', 'city-directory' ) );
			}
			if ( trim( $body ) !== trim( $post->post_content ) ) {
				$changed[] = __( 'Description', 'city-directory' );
			}
			CD_Notifications::listing_edited( get_post( $post_id ), wp_get_current_user(), $changed );
		}
		CD_Custom_Fields::handle_uploads( $post_id, $post_type, $package_id );
		CD_Listing_Form::save_images( $post_id, $gallery_limit );

		wp_safe_redirect( add_query_arg( 'cd_updated', '1', wp_get_referer() ) );
		exit;
	}
}

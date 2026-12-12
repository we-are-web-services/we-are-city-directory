<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lets a listing with no real business owner be claimed by a real account: one with no owner at
 * all (post_author = 0), or one owned by an admin (anything an admin adds in wp-admin or imports
 * via CSV / Google Places) whose "This {type} can be claimed" box is checked. That box defaults to
 * checked, so admin-created and imported listings are claimable unless the admin unchecks it (e.g.
 * for their own business). See is_claimable().
 * A claim always
 * goes through email confirmation first (CD_Email_Verification — the same click also verifies
 * the account if it wasn't already), then either sits in the admin's review queue or
 * auto-approves immediately, depending on the "require admin review" setting.
 */
class CD_Claims {

	const PAGE_SLUG = 'city-directory-claims';

	/** Post meta: '0' when an admin has unchecked "This {type} can be claimed"; absent or '1' = claimable. */
	const CLAIMABLE_META = '_cd_claimable';

	public static function table_name() {
		global $wpdb;
		return $wpdb->prefix . 'cd_listing_claims';
	}

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_post_cd_approve_claim', array( __CLASS__, 'handle_approve' ) );
		add_action( 'admin_post_cd_reject_claim', array( __CLASS__, 'handle_reject' ) );
		add_action( 'admin_post_cd_claims_bulk_delete', array( __CLASS__, 'handle_bulk_delete' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_front_end_requests' ) );
		// The "can be claimed" checkbox is a row in the admin "{Type} Information" box
		// (templates/listing-form-fields.php calls render_claimable_metabox()); saved here.
		add_action( 'save_post', array( __CLASS__, 'save_claimable_metabox' ) );
		add_action( 'delete_user', array( __CLASS__, 'delete_claims_of_user' ) );
	}

	/** Deleting a user removes their claims too, so the Claims list never keeps rows for people who no longer exist (Phase 114). */
	public static function delete_claims_of_user( $user_id ) {
		global $wpdb;
		$wpdb->delete( self::table_name(), array( 'user_id' => (int) $user_id ) );
	}

	/**
	 * True when the listing has no real business owner yet: nobody owns it, or an admin does. In
	 * both cases the per-listing "can be claimed" box decides, and it defaults to on. A listing
	 * owned by anyone else (a business that submitted it, or whose claim was approved) is never
	 * claimable.
	 */
	public static function is_claimable( $post ) {
		if ( ! $post instanceof WP_Post || ! self::has_no_business_owner( $post ) ) {
			return false;
		}
		// Only types with the "Claim Listing" field on their form (Custom Fields editor) have claiming.
		if ( ! CD_Custom_Fields::type_allows_claims( $post->post_type ) ) {
			return false;
		}
		return '0' !== get_post_meta( $post->ID, self::CLAIMABLE_META, true );
	}

	/**
	 * No owner at all, or owned by an admin — the listings the "can be claimed" box applies to.
	 */
	public static function has_no_business_owner( WP_Post $post ) {
		$author_id = (int) $post->post_author;
		return 0 === $author_id || user_can( $author_id, 'manage_options' );
	}

	public static function render_claimable_metabox( $post ) {
		$singular = CD_Directory_Types::singular_name( $post );
		wp_nonce_field( 'cd_save_claimable', 'cd_claimable_nonce' );
		printf(
			'<label><input type="checkbox" name="cd_claimable" value="1" %1$s /> %2$s</label><p class="description">%3$s</p>',
			checked( '0' !== get_post_meta( $post->ID, self::CLAIMABLE_META, true ), true, false ),
			/* translators: %s: custom post type singular name, e.g. "Listing", "Event" */
			esc_html( sprintf( __( 'This %s can be claimed', 'city-directory' ), $singular ) ),
			esc_html( sprintf(
				/* translators: %s: custom post type singular name, lowercased */
				__( 'Shows a "Claim" button so the business can take over this %s. Uncheck it for one you own yourself.', 'city-directory' ),
				strtolower( $singular )
			) )
		);
	}

	public static function save_claimable_metabox( $post_id ) {
		if ( ! isset( $_POST['cd_claimable_nonce'] ) || ! wp_verify_nonce( $_POST['cd_claimable_nonce'], 'cd_save_claimable' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		update_post_meta( $post_id, self::CLAIMABLE_META, empty( $_POST['cd_claimable'] ) ? '0' : '1' );
	}

	public static function get( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table_name() . ' WHERE id = %d', $id ), ARRAY_A );
	}

	public static function get_by_listing_and_user( $listing_id, $user_id, ?array $statuses = null ) {
		global $wpdb;
		$sql  = 'SELECT * FROM ' . self::table_name() . ' WHERE listing_id = %d AND user_id = %d';
		$args = array( $listing_id, $user_id );
		if ( $statuses ) {
			$placeholders = implode( ',', array_fill( 0, count( $statuses ), '%s' ) );
			$sql         .= " AND status IN ({$placeholders})";
			$args         = array_merge( $args, $statuses );
		}
		$sql .= ' ORDER BY created_at DESC LIMIT 1';
		return $wpdb->get_row( $wpdb->prepare( $sql, $args ), ARRAY_A );
	}

	public static function all() {
		global $wpdb;
		return $wpdb->get_results(
			'SELECT * FROM ' . self::table_name() . ' ORDER BY FIELD(status, \'pending\',\'pending_confirmation\',\'approved\',\'rejected\'), created_at DESC',
			ARRAY_A
		);
	}

	/**
	 * Inserts the claim row and sends the confirmation email — the claim doesn't count as
	 * actually submitted (visible to an admin, or auto-approvable) until that link is
	 * clicked; see confirm_claim().
	 */
	public static function submit_claim( $listing_id, $user_id, array $fields ) {
		global $wpdb;
		$wpdb->insert(
			self::table_name(),
			array(
				'listing_id' => $listing_id,
				'user_id'    => $user_id,
				'name'       => $fields['name'],
				'email'      => $fields['email'],
				'phone'      => $fields['phone'],
				'note'       => $fields['note'],
				'status'     => 'pending_confirmation',
				'created_at' => current_time( 'mysql' ),
				'updated_at' => current_time( 'mysql' ),
			)
		);
		$claim_id = $wpdb->insert_id;
		CD_Email_Verification::send_claim_verification_email( $user_id, $claim_id );
		return $claim_id;
	}

	/**
	 * Called once the claimant clicks their confirmation email's link (CD_Email_Verification).
	 * If the listing got claimed by someone else in the meantime, this claim is rejected
	 * outright instead of left dangling — only one approved claim can ever exist per listing.
	 */
	public static function confirm_claim( $claim_id ) {
		global $wpdb;
		$claim = self::get( $claim_id );
		if ( ! $claim || 'pending_confirmation' !== $claim['status'] ) {
			return;
		}

		$post = get_post( $claim['listing_id'] );
		if ( ! self::is_claimable( $post ) ) {
			$wpdb->update(
				self::table_name(),
				array( 'status' => 'rejected', 'resolved_at' => current_time( 'mysql' ), 'updated_at' => current_time( 'mysql' ) ),
				array( 'id' => $claim_id )
			);
			CD_Notifications::claim_rejected( $claim, true );
			return;
		}

		$wpdb->update(
			self::table_name(),
			array( 'confirmed_at' => current_time( 'mysql' ), 'updated_at' => current_time( 'mysql' ) ),
			array( 'id' => $claim_id )
		);

		if ( get_option( 'cd_claims_require_admin_review', 1 ) ) {
			$wpdb->update( self::table_name(), array( 'status' => 'pending', 'updated_at' => current_time( 'mysql' ) ), array( 'id' => $claim_id ) );
			CD_Notifications::claim_awaiting_review( self::get( $claim_id ) );
		} else {
			self::approve( $claim_id, null, true );
		}
	}

	/**
	 * @param int|null $resolved_by A real admin user id, or null for an auto-approval.
	 * @param bool     $auto
	 * @return true|WP_Error
	 */
	public static function approve( $claim_id, $resolved_by, $auto = false ) {
		global $wpdb;
		$claim = self::get( $claim_id );
		if ( ! $claim ) {
			return new WP_Error( 'cd_claim_not_found', __( 'Claim not found.', 'city-directory' ) );
		}

		$post = get_post( $claim['listing_id'] );
		if ( ! self::is_claimable( $post ) ) {
			/* translators: %s: type name, lowercase, e.g. "event" */
			return new WP_Error( 'cd_listing_already_claimed', sprintf( __( 'This %s has already been claimed by someone else.', 'city-directory' ), CD_Directory_Types::singular_name( $post, true ) ) );
		}

		wp_update_post( array( 'ID' => $claim['listing_id'], 'post_author' => $claim['user_id'] ) );

		$wpdb->update(
			self::table_name(),
			array(
				'status'        => 'approved',
				'resolved_at'   => current_time( 'mysql' ),
				'resolved_by'   => $resolved_by,
				'auto_approved' => $auto ? 1 : 0,
				'updated_at'    => current_time( 'mysql' ),
			),
			array( 'id' => $claim_id )
		);

		// Any other still-open claim on the same listing is moot now — only one owner makes sense.
		// Only claimants who already confirmed ('pending') are told — a 'pending_confirmation'
		// claim was never really submitted, and its claimant may never have read that email.
		$moot_claims = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT * FROM ' . self::table_name() . " WHERE listing_id = %d AND id != %d AND status = 'pending'",
				$claim['listing_id'],
				$claim_id
			),
			ARRAY_A
		);
		$wpdb->query(
			$wpdb->prepare(
				'UPDATE ' . self::table_name() . " SET status = 'rejected', resolved_at = %s, updated_at = %s
				WHERE listing_id = %d AND id != %d AND status IN ('pending_confirmation', 'pending')",
				current_time( 'mysql' ),
				current_time( 'mysql' ),
				$claim['listing_id'],
				$claim_id
			)
		);

		// The Claimed badge (Phase 47) — only now, since the claim row is approved just above.
		CD_Badges::sync_listing( $claim['listing_id'] );

		CD_Notifications::claim_approved( $claim, $auto );
		foreach ( $moot_claims as $moot_claim ) {
			CD_Notifications::claim_rejected( $moot_claim, true );
		}

		return true;
	}

	public static function reject( $claim_id, $resolved_by ) {
		global $wpdb;
		$claim = self::get( $claim_id );
		$wpdb->update(
			self::table_name(),
			array( 'status' => 'rejected', 'resolved_at' => current_time( 'mysql' ), 'resolved_by' => $resolved_by, 'updated_at' => current_time( 'mysql' ) ),
			array( 'id' => $claim_id )
		);
		if ( $claim && 'rejected' !== $claim['status'] ) {
			CD_Notifications::claim_rejected( $claim );
		}
		return true;
	}

	/**
	 * Handles both real claim-form submissions and a logged-in claimant's own registration
	 * (when they had no account) in one POST — see the "no account yet" branch below.
	 */
	public static function handle_front_end_requests() {
		if ( isset( $_GET['cd_resend_claim_confirmation'] ) && is_user_logged_in() ) {
			$claim = self::get( (int) $_GET['cd_resend_claim_confirmation'] );
			if ( $claim && (int) $claim['user_id'] === get_current_user_id() && 'pending_confirmation' === $claim['status'] ) {
				CD_Email_Verification::send_claim_verification_email( $claim['user_id'], $claim['id'] );
				wp_safe_redirect( add_query_arg( 'cd_claim_confirmation_resent', '1', get_permalink( $claim['listing_id'] ) ) );
				exit;
			}
		}

		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! isset( $_POST['cd_claim_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( $_POST['cd_claim_nonce'], 'cd_submit_claim' ) ) {
			wp_die( esc_html__( 'Security check failed. Please go back and try again.', 'city-directory' ), '', array( 'response' => 400 ) );
		}

		$listing_id = (int) ( $_POST['cd_listing_id'] ?? 0 );
		$post       = get_post( $listing_id );
		if ( ! self::is_claimable( $post ) ) {
			/* translators: %s: type name, lowercase */
			wp_die( esc_html( sprintf( __( 'This %s is no longer available to claim.', 'city-directory' ), CD_Directory_Types::singular_name( $listing_id, true ) ) ), '', array( 'response' => 400, 'back_link' => true ) );
		}

		// Bot checks (Phase 113): the timing token, then reCAPTCHA when the site has keys, then a
		// per-visitor hourly limit.
		$guard = CD_Form_Guard::check();
		if ( is_wp_error( $guard ) ) {
			wp_die( esc_html( $guard->get_error_message() ), '', array( 'response' => 400, 'back_link' => true ) );
		}
		$recaptcha = CD_Recaptcha::verify_request( 'claim' );
		if ( is_wp_error( $recaptcha ) ) {
			wp_die( esc_html( $recaptcha->get_error_message() ), '', array( 'response' => 400, 'back_link' => true ) );
		}
		$turnstile = CD_Turnstile::verify_request( 'claim' );
		if ( is_wp_error( $turnstile ) ) {
			wp_die( esc_html( $turnstile->get_error_message() ), '', array( 'response' => 400, 'back_link' => true ) );
		}
		if ( CD_Form_Guard::over_limit() ) {
			wp_die( esc_html( CD_Form_Guard::limit_message() ), '', array( 'response' => 429, 'back_link' => true ) );
		}

		if ( ! is_user_logged_in() ) {
			$user_id = self::register_claimant_account();
			if ( is_wp_error( $user_id ) ) {
				wp_die( esc_html( $user_id->get_error_message() ), '', array( 'response' => 400, 'back_link' => true ) );
			}
			CD_Form_Guard::record();
			wp_set_current_user( $user_id );
			wp_set_auth_cookie( $user_id );
		}

		$user_id = get_current_user_id();

		$existing = self::get_by_listing_and_user( $listing_id, $user_id, array( 'pending_confirmation', 'pending' ) );
		if ( $existing ) {
			wp_safe_redirect( add_query_arg( 'cd_claim_exists', '1', get_permalink( $listing_id ) ) );
			exit;
		}

		$current_user = wp_get_current_user();
		self::submit_claim(
			$listing_id,
			$user_id,
			array(
				'name'  => sanitize_text_field( wp_unslash( $_POST['cd_claim_name'] ?? $current_user->display_name ) ),
				'email' => $current_user->user_email,
				'phone' => sanitize_text_field( wp_unslash( $_POST['cd_claim_phone'] ?? '' ) ),
				'note'  => sanitize_textarea_field( wp_unslash( $_POST['cd_claim_note'] ?? '' ) ),
			)
		);

		wp_safe_redirect( add_query_arg( 'cd_claim_submitted', '1', get_permalink( $listing_id ) ) );
		exit;
	}

	/**
	 * @return int|WP_Error
	 */
	protected static function register_claimant_account() {
		$email    = sanitize_email( wp_unslash( $_POST['cd_claim_email'] ?? '' ) );
		$password = (string) ( $_POST['cd_claim_password'] ?? '' );
		$name     = sanitize_text_field( wp_unslash( $_POST['cd_claim_name'] ?? '' ) );

		// The account-verification email is deliberately suppressed here — the claim
		// confirmation email sent right after this returns already verifies the account in
		// the same click, so a second, different email at the same moment would just confuse.
		CD_Email_Verification::suppress_next_registration_email();

		return CD_Email_Verification::register_account( $name, $email, $password );
	}

	public static function add_menu() {
		add_submenu_page(
			CD_Directory_Types::MENU_SLUG,
			__( 'Listing Claims', 'city-directory' ),
			__( 'Claims', 'city-directory' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	public static function render_page() {
		$claims = self::all();
		include CD_PLUGIN_DIR . 'templates/admin/claims-list.php';
	}

	public static function handle_approve() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not authorized.', 'city-directory' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'cd_approve_claim' );

		$result = self::approve( (int) ( $_POST['id'] ?? 0 ), get_current_user_id() );
		if ( is_wp_error( $result ) ) {
			wp_die( esc_html( $result->get_error_message() ), '', array( 'response' => 400, 'back_link' => true ) );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&approved=1' ) );
		exit;
	}

	/**
	 * Bulk delete from the Claims screen (0.75.1): the ticked claims, or every claim that was not
	 * approved ("Delete All Unapproved Claims": awaiting confirmation, awaiting review, rejected).
	 * Approved claims stay unless ticked by hand, so the record of who got a listing is not wiped
	 * by the one-click button. Deleting a claim record does not change who owns a listing.
	 */
	public static function handle_bulk_delete() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not authorized.', 'city-directory' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'cd_claims_bulk_delete' );
		global $wpdb;
		$table = self::table_name();

		if ( isset( $_POST['cd_delete_unapproved'] ) ) {
			$count = (int) $wpdb->query( "DELETE FROM {$table} WHERE status IN ('pending_confirmation','pending','rejected')" ); // phpcs:ignore -- table name is built from the prefix.
		} else {
			$ids = array_values( array_filter( array_map( 'absint', (array) ( $_POST['claim_ids'] ?? array() ) ) ) );
			if ( ! $ids ) {
				wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&cd_none=1' ) );
				exit;
			}
			$in    = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
			$count = (int) $wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE id IN ({$in})", $ids ) ); // phpcs:ignore -- placeholders built above.
		}

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&cd_bulk=' . $count ) );
		exit;
	}

	public static function handle_reject() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not authorized.', 'city-directory' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'cd_reject_claim' );

		self::reject( (int) ( $_POST['id'] ?? 0 ), get_current_user_id() );

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&rejected=1' ) );
		exit;
	}

	/**
	 * The whole front-end claim UI for one listing — nothing if it's not claimable, otherwise
	 * whichever of "claim form," "registration + claim form," "awaiting your confirmation,"
	 * or "awaiting admin review" applies. Shared by single-listing.php and the
	 * [cd_listing_claim] dynamic tag/block, so a custom detail page gets the exact same
	 * behavior as the built-in template.
	 *
	 * The just-confirmed case is checked before the claimable gate on purpose: an
	 * auto-approved claim reassigns post_author immediately, so by the time the confirmation
	 * redirect lands here the listing is already un-claimable — without this, the success
	 * message would never actually be seen, since the whole box would just vanish instead.
	 */
	public static function render_claim_box( $post ) {
		if ( isset( $_GET['cd_claim_confirmed'] ) && is_user_logged_in() && (int) $post->post_author === get_current_user_id() ) {
			return '<div class="cd-claim-box"><p class="cd-claim-message cd-claim-success">'
				/* translators: %s: type name, lowercase */
				. esc_html( sprintf( __( 'Your email is confirmed and your claim has been approved — this %s is now yours to manage.', 'city-directory' ), CD_Directory_Types::singular_name( $post, true ) ) )
				. '</p></div>';
		}

		if ( ! self::is_claimable( $post ) ) {
			return '';
		}

		$existing_claim = is_user_logged_in() ? self::get_by_listing_and_user( $post->ID, get_current_user_id() ) : null;

		ob_start();
		include CD_PLUGIN_DIR . 'templates/claim-box.php';
		return ob_get_clean();
	}
}

<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lets a listing with no real owner (post_author = 0 — an admin-created listing nobody's
 * claimed yet, or a guest's free submission) be claimed by a real account. A claim always
 * goes through email confirmation first (CD_Email_Verification — the same click also verifies
 * the account if it wasn't already), then either sits in the admin's review queue or
 * auto-approves immediately, depending on the "require admin review" setting.
 */
class CD_Claims {

	const PAGE_SLUG = 'city-directory-claims';

	public static function table_name() {
		global $wpdb;
		return $wpdb->prefix . 'cd_listing_claims';
	}

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_post_cd_approve_claim', array( __CLASS__, 'handle_approve' ) );
		add_action( 'admin_post_cd_reject_claim', array( __CLASS__, 'handle_reject' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_front_end_requests' ) );
	}

	public static function is_claimable( $post ) {
		return $post instanceof WP_Post && 0 === (int) $post->post_author;
	}

	public static function get( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table_name() . ' WHERE id = %d', $id ), ARRAY_A );
	}

	public static function get_by_listing_and_user( $listing_id, $user_id, array $statuses = null ) {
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
			return;
		}

		$wpdb->update(
			self::table_name(),
			array( 'confirmed_at' => current_time( 'mysql' ), 'updated_at' => current_time( 'mysql' ) ),
			array( 'id' => $claim_id )
		);

		if ( get_option( 'cd_claims_require_admin_review', 1 ) ) {
			$wpdb->update( self::table_name(), array( 'status' => 'pending', 'updated_at' => current_time( 'mysql' ) ), array( 'id' => $claim_id ) );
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
			return new WP_Error( 'cd_listing_already_claimed', __( 'This listing has already been claimed by someone else.', 'city-directory' ) );
		}

		wp_update_post( array( 'ID' => $claim['listing_id'], 'post_author' => $claim['user_id'] ) );
		self::maybe_promote_to_author( $claim['user_id'] );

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

		return true;
	}

	public static function reject( $claim_id, $resolved_by ) {
		global $wpdb;
		$wpdb->update(
			self::table_name(),
			array( 'status' => 'rejected', 'resolved_at' => current_time( 'mysql' ), 'resolved_by' => $resolved_by, 'updated_at' => current_time( 'mysql' ) ),
			array( 'id' => $claim_id )
		);
		return true;
	}

	/**
	 * There's no front-end "edit my listing" page yet — managing a claimed listing means
	 * using wp-admin's own metabox, which needs at least the Author role (edit/publish own
	 * posts; Subscriber, WordPress's default role for new accounts, has neither). Never
	 * downgrades someone who already has a role capable of this.
	 */
	protected static function maybe_promote_to_author( $user_id ) {
		$user = get_userdata( $user_id );
		if ( $user && ! $user->has_cap( 'edit_posts' ) ) {
			$user->set_role( 'author' );
		}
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
			wp_die( esc_html__( 'This listing is no longer available to claim.', 'city-directory' ), '', array( 'response' => 400, 'back_link' => true ) );
		}

		if ( ! is_user_logged_in() ) {
			$user_id = self::register_claimant_account();
			if ( is_wp_error( $user_id ) ) {
				wp_die( esc_html( $user_id->get_error_message() ), '', array( 'response' => 400, 'back_link' => true ) );
			}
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

		if ( ! is_email( $email ) ) {
			return new WP_Error( 'cd_invalid_email', __( 'Please enter a valid email address.', 'city-directory' ) );
		}
		if ( email_exists( $email ) ) {
			return new WP_Error(
				'cd_email_exists',
				sprintf(
					/* translators: %s: email address */
					__( 'An account already exists for %s — please log in first, then try claiming this listing again.', 'city-directory' ),
					$email
				)
			);
		}
		if ( strlen( $password ) < 8 ) {
			return new WP_Error( 'cd_weak_password', __( 'Please choose a password of at least 8 characters.', 'city-directory' ) );
		}

		// The account-verification email is deliberately suppressed here — the claim
		// confirmation email sent right after this returns already verifies the account in
		// the same click, so a second, different email at the same moment would just confuse.
		CD_Email_Verification::suppress_next_registration_email();

		$username = sanitize_user( current( explode( '@', $email ) ) . '-' . wp_generate_password( 4, false ), true );
		$user_id  = wp_insert_user(
			array(
				'user_login'   => $username,
				'user_email'   => $email,
				'user_pass'    => $password,
				'display_name' => $name ?: $email,
			)
		);

		return $user_id;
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
				. esc_html__( 'Your email is confirmed and your claim has been approved — this listing is now yours to manage.', 'city-directory' )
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

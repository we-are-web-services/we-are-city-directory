<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * "Report this listing" (Phase 49), modelled on GeoDirectory's report-post feature: a small form
 * on every listing page (wrong details, closed for good, duplicate, spam, offensive, other), a
 * Reports screen for the admin with resolve/dismiss/delete, and an email to the admin for each
 * new report. A cheap way to let visitors keep listings accurate.
 *
 * Same protections as the contact form (CD_Contact): nonce, reCAPTCHA when configured,
 * and a per-visitor hourly limit. One open report per reporter per listing.
 */
class CD_Reports {

	const NONCE_ACTION = 'cd_report_listing';
	const NONCE_FIELD  = 'cd_report_nonce';
	const HOURLY_LIMIT = 5;
	const MESSAGE_MAX  = 2000;
	const PAGE_SLUG    = 'cd-reports';

	public static function table_name() {
		global $wpdb;
		return $wpdb->prefix . 'cd_reports';
	}

	public static function reasons() {
		return array(
			'incorrect' => __( 'Wrong or out-of-date details', 'city-directory' ),
			'closed'    => __( 'Permanently closed', 'city-directory' ),
			'duplicate' => __( 'Duplicate listing', 'city-directory' ),
			'spam'      => __( 'Spam or a scam', 'city-directory' ),
			'offensive' => __( 'Offensive or inappropriate', 'city-directory' ),
			'other'     => __( 'Something else', 'city-directory' ),
		);
	}

	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'handle_submit' ) );
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ), 30 );
		add_action( 'admin_post_cd_report_action', array( __CLASS__, 'handle_admin_action' ) );
		add_action( 'admin_post_cd_report_bulk', array( __CLASS__, 'handle_bulk_action' ) );
		add_action( 'before_delete_post', array( __CLASS__, 'delete_for_listing' ) );
	}

	/** Settings → Listing Claims → "Report this listing" (on by default). */
	public static function enabled() {
		return (bool) CD_Admin_Settings::get( 'cd_reports_enabled' );
	}

	/* ------------------------------------------------------------------ *
	 * Front end
	 * ------------------------------------------------------------------ */

	public static function render_box( $post ) {
		if ( ! self::enabled() || ! $post instanceof WP_Post || 'publish' !== $post->post_status || ! CD_Directory_Types::is_registered( $post->post_type ) ) {
			return '';
		}
		// The listing's own owner has no need to report it.
		if ( is_user_logged_in() && get_current_user_id() === (int) $post->post_author && ! current_user_can( 'manage_options' ) ) {
			return '';
		}
		$current = wp_get_current_user();
		ob_start();
		include CD_PLUGIN_DIR . 'templates/report-box.php';
		return ob_get_clean();
	}

	public static function handle_submit() {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! isset( $_POST[ self::NONCE_FIELD ] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_key( $_POST[ self::NONCE_FIELD ] ), self::NONCE_ACTION ) ) {
			wp_die( esc_html__( 'Security check failed. Please go back and try again.', 'city-directory' ), '', array( 'response' => 400, 'back_link' => true ) );
		}
		$post = get_post( (int) ( $_POST['cd_listing_id'] ?? 0 ) );
		if ( ! self::enabled() || ! $post || 'publish' !== $post->post_status || ! CD_Directory_Types::is_registered( $post->post_type ) ) {
			wp_die( esc_html__( 'This listing can\'t be reported.', 'city-directory' ), '', array( 'response' => 404, 'back_link' => true ) );
		}
		$back = get_permalink( $post );

		$guard = CD_Form_Guard::check();
		if ( is_wp_error( $guard ) ) {
			wp_die( esc_html( $guard->get_error_message() ), '', array( 'response' => 400, 'back_link' => true ) );
		}

		$recaptcha = CD_Recaptcha::verify_request( 'report' );
		if ( is_wp_error( $recaptcha ) ) {
			wp_die( esc_html( $recaptcha->get_error_message() ), '', array( 'response' => 400, 'back_link' => true ) );
		}
		$turnstile = CD_Turnstile::verify_request( 'report' );
		if ( is_wp_error( $turnstile ) ) {
			wp_die( esc_html( $turnstile->get_error_message() ), '', array( 'response' => 400, 'back_link' => true ) );
		}

		$reason  = sanitize_key( $_POST['cd_report_reason'] ?? '' );
		$message = trim( sanitize_textarea_field( wp_unslash( $_POST['cd_report_message'] ?? '' ) ) );
		$user    = wp_get_current_user();
		$name    = $user->exists() ? $user->display_name : sanitize_text_field( wp_unslash( $_POST['cd_report_name'] ?? '' ) );
		$email   = $user->exists() ? $user->user_email : sanitize_email( wp_unslash( $_POST['cd_report_email'] ?? '' ) );

		if ( ! array_key_exists( $reason, self::reasons() ) ) {
			wp_die( esc_html__( 'Please choose what\'s wrong with this listing.', 'city-directory' ), '', array( 'response' => 400, 'back_link' => true ) );
		}
		if ( ! is_email( $email ) ) {
			wp_die( esc_html__( 'Please enter a valid email address, so we can follow up if needed.', 'city-directory' ), '', array( 'response' => 400, 'back_link' => true ) );
		}
		if ( 'other' === $reason && '' === $message ) {
			wp_die( esc_html__( 'Please tell us what\'s wrong.', 'city-directory' ), '', array( 'response' => 400, 'back_link' => true ) );
		}
		if ( mb_strlen( $message ) > self::MESSAGE_MAX ) {
			/* translators: %d: maximum number of characters */
			wp_die( esc_html( sprintf( __( 'Please keep your note under %d characters.', 'city-directory' ), self::MESSAGE_MAX ) ), '', array( 'response' => 400, 'back_link' => true ) );
		}

		$limit_key = 'cd_report_' . md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) );
		$sent      = (int) get_transient( $limit_key );
		if ( $sent >= self::HOURLY_LIMIT ) {
			wp_die( esc_html__( 'You\'ve sent several reports in a short time. Please try again in an hour.', 'city-directory' ), '', array( 'response' => 429, 'back_link' => true ) );
		}

		global $wpdb;
		$open = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT id FROM ' . self::table_name() . " WHERE listing_id = %d AND reporter_email = %s AND status = 'new' LIMIT 1",
				$post->ID,
				$email
			)
		);
		if ( $open ) {
			wp_die( esc_html__( 'You\'ve already reported this listing. We\'ll look into it.', 'city-directory' ), '', array( 'response' => 400, 'back_link' => true ) );
		}

		$wpdb->insert(
			self::table_name(),
			array(
				'listing_id'     => $post->ID,
				'reason'         => $reason,
				'message'        => $message,
				'reporter_name'  => $name,
				'reporter_email' => $email,
				'user_id'        => $user->exists() ? $user->ID : 0,
				'status'         => 'new',
				'created_at'     => current_time( 'mysql' ),
			)
		);
		set_transient( $limit_key, $sent + 1, HOUR_IN_SECONDS );
		CD_Notifications::listing_reported( $post, self::reasons()[ $reason ], $message, $name, $email );

		wp_safe_redirect( add_query_arg( 'cd_reported', '1', $back ) . '#cd-report' );
		exit;
	}

	/* ------------------------------------------------------------------ *
	 * Admin: Listings → Reports
	 * ------------------------------------------------------------------ */

	public static function new_count() {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . self::table_name() . " WHERE status = 'new'" );
	}

	public static function add_menu() {
		$count = self::new_count();
		add_submenu_page(
			CD_Directory_Types::MENU_SLUG,
			__( 'Reported Listings', 'city-directory' ),
			$count ? sprintf( '%s <span class="awaiting-mod">%d</span>', esc_html__( 'Reports', 'city-directory' ), $count ) : __( 'Reports', 'city-directory' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to see reports.', 'city-directory' ), '', array( 'response' => 403 ) );
		}
		global $wpdb;
		$status  = in_array( $_GET['status'] ?? 'new', array( 'new', 'resolved', 'dismissed', 'all' ), true ) ? sanitize_key( $_GET['status'] ?? 'new' ) : 'new';
		$where   = 'all' === $status ? '' : $wpdb->prepare( ' WHERE status = %s', $status );
		$reports = $wpdb->get_results( 'SELECT * FROM ' . self::table_name() . $where . ' ORDER BY created_at DESC LIMIT 200', ARRAY_A );
		include CD_PLUGIN_DIR . 'templates/admin/reports.php';
	}

	public static function handle_admin_action() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to change reports.', 'city-directory' ), '', array( 'response' => 403 ) );
		}
		$id = absint( $_GET['id'] ?? 0 );
		check_admin_referer( 'cd_report_action_' . $id );
		$do = sanitize_key( $_GET['do'] ?? '' );
		global $wpdb;
		if ( 'delete' === $do ) {
			$wpdb->delete( self::table_name(), array( 'id' => $id ) );
		} elseif ( in_array( $do, array( 'resolved', 'dismissed', 'new' ), true ) ) {
			$wpdb->update( self::table_name(), array( 'status' => $do, 'resolved_at' => 'new' === $do ? null : current_time( 'mysql' ) ), array( 'id' => $id ) );
		} else {
			wp_die( esc_html__( 'Unknown action.', 'city-directory' ), '', array( 'response' => 400 ) );
		}
		wp_safe_redirect( add_query_arg( array( 'page' => self::PAGE_SLUG, 'updated' => 1 ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Bulk actions from the Reports screen (0.75.1): the ticked reports, or every report in the
	 * tab being viewed (the "Delete All In This View" button, which also reaches past the 200
	 * rows the screen shows). Deleting all in the "All" tab empties the table.
	 */
	public static function handle_bulk_action() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to change reports.', 'city-directory' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'cd_report_bulk' );
		global $wpdb;
		$table  = self::table_name();
		$status = in_array( $_POST['status'] ?? '', array( 'new', 'resolved', 'dismissed', 'all' ), true ) ? sanitize_key( $_POST['status'] ) : 'new';
		$count  = 0;

		if ( isset( $_POST['cd_delete_view'] ) ) {
			$count = 'all' === $status
				? (int) $wpdb->query( "DELETE FROM {$table}" ) // phpcs:ignore -- table name is built from the prefix.
				: (int) $wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE status = %s", $status ) ); // phpcs:ignore -- same.
		} else {
			$do  = sanitize_key( $_POST['bulk_action'] ?? '' );
			$ids = array_values( array_filter( array_map( 'absint', (array) ( $_POST['report_ids'] ?? array() ) ) ) );
			if ( ! $ids ) {
				wp_safe_redirect( add_query_arg( array( 'page' => self::PAGE_SLUG, 'status' => $status, 'cd_none' => 1 ), admin_url( 'admin.php' ) ) );
				exit;
			}
			$in = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
			if ( 'delete' === $do ) {
				$count = (int) $wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE id IN ({$in})", $ids ) ); // phpcs:ignore -- placeholders built above.
			} elseif ( in_array( $do, array( 'resolved', 'dismissed', 'new' ), true ) ) {
				if ( 'new' === $do ) {
					$count = (int) $wpdb->query( $wpdb->prepare( "UPDATE {$table} SET status = 'new', resolved_at = NULL WHERE id IN ({$in})", $ids ) ); // phpcs:ignore -- placeholders built above.
				} else {
					$count = (int) $wpdb->query( $wpdb->prepare( "UPDATE {$table} SET status = %s, resolved_at = %s WHERE id IN ({$in})", array_merge( array( $do, current_time( 'mysql' ) ), $ids ) ) ); // phpcs:ignore -- placeholders built above.
				}
			} else {
				wp_die( esc_html__( 'Unknown action.', 'city-directory' ), '', array( 'response' => 400 ) );
			}
		}

		wp_safe_redirect( add_query_arg( array( 'page' => self::PAGE_SLUG, 'status' => $status, 'cd_bulk' => $count ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/** A listing deleted for good takes its reports with it. */
	public static function delete_for_listing( $listing_id ) {
		global $wpdb;
		$wpdb->delete( self::table_name(), array( 'listing_id' => (int) $listing_id ) );
	}
}

<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Personal data export and erasure (Phase 50), through WordPress's own Tools → Export Personal
 * Data and Erase Personal Data screens (GeoDirectory does the same for its data).
 *
 * - **Export:** the person's listings (with their details), their claims and their reports.
 *   Their reviews are ordinary comments, which WordPress exports by itself.
 * - **Erase:** their reports, their email-verification tokens and any claim still open are
 *   deleted; an approved claim keeps only the fact of the claim (so the listing stays Claimed),
 *   with its name, email, phone and note blanked.
 *   Listings are kept and reported as retained: a listing is a business's public record, not the
 *   owner's private data, and deleting it here would take a business off the directory without
 *   anyone deciding to. The message says so, so the admin can reassign or delete them by hand.
 *   Favourites don't exist, and Recently Viewed lives only in the visitor's own browser.
 */
class CD_Privacy {

	const PER_PAGE = 50;

	public static function init() {
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporters' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_erasers' ) );
		add_action( 'admin_init', array( __CLASS__, 'add_policy_text' ) );
	}

	public static function register_exporters( $exporters ) {
		$exporters['city-directory-listings'] = array(
			'exporter_friendly_name' => __( 'We Are City Hub listings', 'city-directory' ),
			'callback'               => array( __CLASS__, 'export_listings' ),
		);
		$exporters['city-directory-claims-reports'] = array(
			'exporter_friendly_name' => __( 'We Are City Hub claims and reports', 'city-directory' ),
			'callback'               => array( __CLASS__, 'export_claims_reports' ),
		);
		return $exporters;
	}

	public static function register_erasers( $erasers ) {
		$erasers['city-directory'] = array(
			'eraser_friendly_name' => __( 'We Are City Hub', 'city-directory' ),
			'callback'             => array( __CLASS__, 'erase' ),
		);
		return $erasers;
	}

	public static function export_listings( $email, $page = 1 ) {
		$user = get_user_by( 'email', $email );
		if ( ! $user ) {
			return array( 'data' => array(), 'done' => true );
		}
		$types = wp_list_pluck( CD_Directory_Types::all( false ), 'post_type' );
		$posts = $types ? get_posts(
			array(
				'post_type'      => $types,
				'post_status'    => 'any',
				'author'         => $user->ID,
				'posts_per_page' => self::PER_PAGE,
				'paged'          => (int) $page,
				'orderby'        => 'ID',
				'order'          => 'ASC',
			)
		) : array();

		$items = array();
		foreach ( $posts as $post ) {
			$details = CD_DB::get_details( $post->ID, $post->post_type );
			$data    = array(
				array( 'name' => __( 'Name', 'city-directory' ), 'value' => $post->post_title ),
				array( 'name' => __( 'Type', 'city-directory' ), 'value' => CD_Directory_Types::singular_name( $post ) ),
				array( 'name' => __( 'Status', 'city-directory' ), 'value' => $post->post_status ),
				array( 'name' => __( 'Address', 'city-directory' ), 'value' => trim( ( $details['address_line1'] ?? '' ) . ' ' . ( $details['city'] ?? '' ) . ' ' . ( $details['region'] ?? '' ) . ' ' . ( $details['postal_code'] ?? '' ) ) ),
				array( 'name' => __( 'Page', 'city-directory' ), 'value' => get_permalink( $post ) ),
			);
			foreach ( CD_Custom_Fields::for_type( $post->post_type ) as $field ) {
				if ( ! CD_Custom_Fields::has_value( $field['field_type'] ) ) {
					continue;
				}
				$value = $details[ $field['field_key'] ] ?? '';
				if ( '' !== (string) $value && null !== $value ) {
					$data[] = array( 'name' => $field['label'], 'value' => wp_strip_all_tags( CD_Custom_Fields::display_value( $field, $value ) ) ?: (string) $value );
				}
			}
			$items[] = array(
				'group_id'    => 'city-directory-listings',
				'group_label' => __( 'Listings', 'city-directory' ),
				'item_id'     => 'cd-listing-' . $post->ID,
				'data'        => $data,
			);
		}
		return array( 'data' => $items, 'done' => count( $posts ) < self::PER_PAGE );
	}

	public static function export_claims_reports( $email, $page = 1 ) {
		global $wpdb;
		$user  = get_user_by( 'email', $email );
		$items = array();

		$claims = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT * FROM ' . CD_Claims::table_name() . ' WHERE email = %s OR user_id = %d',
				$email,
				$user ? $user->ID : 0
			),
			ARRAY_A
		);
		foreach ( $claims as $claim ) {
			$items[] = array(
				'group_id'    => 'city-directory-claims',
				'group_label' => __( 'Claims', 'city-directory' ),
				'item_id'     => 'cd-claim-' . $claim['id'],
				'data'        => array(
					array( 'name' => __( 'Listing', 'city-directory' ), 'value' => get_the_title( (int) $claim['listing_id'] ) ),
					array( 'name' => __( 'Name', 'city-directory' ), 'value' => $claim['name'] ),
					array( 'name' => __( 'Email', 'city-directory' ), 'value' => $claim['email'] ),
					array( 'name' => __( 'Phone', 'city-directory' ), 'value' => $claim['phone'] ),
					array( 'name' => __( 'Note', 'city-directory' ), 'value' => (string) $claim['note'] ),
					array( 'name' => __( 'Status', 'city-directory' ), 'value' => $claim['status'] ),
					array( 'name' => __( 'Date', 'city-directory' ), 'value' => $claim['created_at'] ),
				),
			);
		}

		$reports = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . CD_Reports::table_name() . ' WHERE reporter_email = %s', $email ), ARRAY_A );
		$reasons = CD_Reports::reasons();
		foreach ( $reports as $report ) {
			$items[] = array(
				'group_id'    => 'city-directory-reports',
				'group_label' => __( 'Listing reports', 'city-directory' ),
				'item_id'     => 'cd-report-' . $report['id'],
				'data'        => array(
					array( 'name' => __( 'Listing', 'city-directory' ), 'value' => get_the_title( (int) $report['listing_id'] ) ),
					array( 'name' => __( 'Reason', 'city-directory' ), 'value' => $reasons[ $report['reason'] ] ?? $report['reason'] ),
					array( 'name' => __( 'Details', 'city-directory' ), 'value' => (string) $report['message'] ),
					array( 'name' => __( 'Name', 'city-directory' ), 'value' => $report['reporter_name'] ),
					array( 'name' => __( 'Date', 'city-directory' ), 'value' => $report['created_at'] ),
				),
			);
		}
		return array( 'data' => $items, 'done' => true );
	}

	public static function erase( $email, $page = 1 ) {
		global $wpdb;
		$user    = get_user_by( 'email', $email );
		$user_id = $user ? $user->ID : 0;
		$removed = 0;

		// An approved claim is what makes the owner's listing "Claimed" (CD_Badges::is_claimed()), so
		// it's anonymized rather than deleted: the contact details go, the fact of the claim stays.
		$removed += (int) $wpdb->query( $wpdb->prepare( 'UPDATE ' . CD_Claims::table_name() . " SET name = '', email = '', phone = '', note = NULL WHERE status = 'approved' AND ( email = %s OR user_id = %d )", $email, $user_id ) );
		$removed += (int) $wpdb->query( $wpdb->prepare( 'DELETE FROM ' . CD_Claims::table_name() . " WHERE status != 'approved' AND ( email = %s OR user_id = %d )", $email, $user_id ) );
		$removed += (int) $wpdb->query( $wpdb->prepare( 'DELETE FROM ' . CD_Reports::table_name() . ' WHERE reporter_email = %s OR ( user_id = %d AND user_id != 0 )', $email, $user_id ) );
		if ( $user_id ) {
			$removed += (int) $wpdb->query( $wpdb->prepare( 'DELETE FROM ' . CD_Email_Verification::table_name() . ' WHERE user_id = %d', $user_id ) );
		}

		$messages = array();
		$retained = false;
		if ( $user_id ) {
			$types = wp_list_pluck( CD_Directory_Types::all( false ), 'post_type' );
			$count = $types ? count( get_posts( array( 'post_type' => $types, 'post_status' => 'any', 'author' => $user_id, 'fields' => 'ids', 'posts_per_page' => -1 ) ) ) : 0;
			if ( $count ) {
				$retained   = true;
				/* translators: %d: number of listings */
				$messages[] = sprintf( _n( '%d listing belongs to this person and was kept: listings are public business records. Reassign or delete it by hand if needed.', '%d directory listings belong to this person and were kept: listings are public business records. Reassign or delete them by hand if needed.', $count, 'city-directory' ), $count );
			}
		}

		return array(
			'items_removed'  => $removed > 0,
			'items_retained' => $retained,
			'messages'       => $messages,
			'done'           => true,
		);
	}

	public static function add_policy_text() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		wp_add_privacy_policy_content(
			__( 'We Are City Hub', 'city-directory' ),
			wp_kses_post(
				'<p>' . __( 'When you add or claim a listing, we keep the details you enter (business name, address, phone, website and other listing fields) and show them publicly on the website, except an address marked private. Claims keep your name, email, phone and note so we can check you are the owner.', 'city-directory' ) . '</p>'
				. '<p>' . __( 'If you report a listing, we keep your report, name and email so we can follow up. Messages sent through a listing\'s contact form are emailed to its owner and not stored on this site.', 'city-directory' ) . '</p>'
				. '<p>' . __( 'Some Featured listings show a box with the business\'s Facebook Page. Nothing is loaded from Facebook until you click "Show Facebook posts". After you click, Facebook loads the box and may collect information about your visit under its own privacy policy.', 'city-directory' ) . '</p>'
				. '<p>' . __( 'The "Recently viewed" list is stored only in your own browser and never sent to us.', 'city-directory' ) . '</p>'
			)
		);
	}
}

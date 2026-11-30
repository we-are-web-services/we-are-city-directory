<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each deployment of this plugin is one city's directory (see the "Product scope" note in
 * README.md) — a primary City/State configured in Settings, plus optionally a handful of small
 * outlying towns that count as part of the same community (Goliad, TX might also want to accept
 * Berclair, TX, for instance). No neighborhoods, no broader region beyond a plain US state — a
 * submitted listing's address must match one of these exactly, or it's rejected. A site with
 * nothing configured yet accepts anything, so a fresh install's submission form isn't broken
 * before the owner has set this up.
 */
class CD_Locations {

	public static function primary_city() {
		return trim( (string) get_option( 'cd_primary_city', '' ) );
	}

	/**
	 * Where a map with no pins of its own starts (Phase 97): the middle of this site's listings, so an
	 * Events or Non-Profits page with nothing pinned opens on the town instead of the whole United
	 * States. The average position of every listing with a public pin, across all types; kept for six
	 * hours. Null when no listing has a pin yet.
	 *
	 * @return array{lat:float,lng:float}|null
	 */
	public static function map_center() {
		$cached = get_transient( 'cd_map_center' );
		if ( is_array( $cached ) ) {
			return $cached ? $cached : null;
		}
		global $wpdb;
		$sum_lat = 0.0;
		$sum_lng = 0.0;
		$count   = 0;
		foreach ( wp_list_pluck( CD_Directory_Types::all( true ), 'post_type' ) as $post_type ) {
			$table = CD_DB::table_name( $post_type );
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the table name comes from CD_DB.
			$row = $wpdb->get_row( "SELECT COUNT(*) AS n, SUM(lat) AS slat, SUM(lng) AS slng FROM {$table} WHERE lat IS NOT NULL AND lng IS NOT NULL AND private_address = 0", ARRAY_A );
			if ( $row && (int) $row['n'] > 0 ) {
				$count   += (int) $row['n'];
				$sum_lat += (float) $row['slat'];
				$sum_lng += (float) $row['slng'];
			}
		}
		$center = $count ? array( 'lat' => round( $sum_lat / $count, 5 ), 'lng' => round( $sum_lng / $count, 5 ) ) : array();
		set_transient( 'cd_map_center', $center, $center ? 6 * HOUR_IN_SECONDS : 10 * MINUTE_IN_SECONDS );
		return $center ? $center : null;
	}

	public static function primary_state() {
		return trim( (string) get_option( 'cd_primary_state', '' ) );
	}

	/**
	 * Parsed from a plain "City, ST" per-line setting — same lightweight convention Custom
	 * Fields already uses for a Dropdown field's options, rather than a dynamic JS-driven
	 * repeater UI for what's normally a short, rarely-changed list.
	 *
	 * @return array{city:string,state:string}[]
	 */
	public static function additional_cities() {
		$raw = (string) get_option( 'cd_additional_cities', '' );
		$out = array();
		foreach ( preg_split( '/\r\n|\r|\n/', $raw ) as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			$parts = array_map( 'trim', explode( ',', $line, 2 ) );
			if ( count( $parts ) < 2 || '' === $parts[0] || '' === $parts[1] ) {
				continue; // a malformed line (no comma, or a blank half) is silently skipped rather than erroring.
			}
			$out[] = array( 'city' => $parts[0], 'state' => strtoupper( $parts[1] ) );
		}
		return $out;
	}

	/**
	 * The primary city plus every additional one — the full set a submitted address is allowed
	 * to match. Each additional city carries its own state rather than inheriting the primary's,
	 * since an outlying town can sit just across a state line.
	 *
	 * @return array{city:string,state:string}[]
	 */
	public static function allowed_locations() {
		$locations = array();
		if ( '' !== self::primary_city() && '' !== self::primary_state() ) {
			$locations[] = array( 'city' => self::primary_city(), 'state' => self::primary_state() );
		}
		return array_merge( $locations, self::additional_cities() );
	}

	public static function is_configured() {
		return array() !== self::allowed_locations();
	}

	/**
	 * True if $city/$state (case-insensitive, trimmed) matches one of the allowed locations —
	 * also true when nothing has been configured yet, so an unconfigured site doesn't reject
	 * every submission before the owner has had a chance to set this up.
	 */
	public static function is_allowed( $city, $state ) {
		if ( ! self::is_configured() ) {
			return true;
		}
		$city  = strtolower( trim( (string) $city ) );
		$state = strtolower( trim( (string) $state ) );
		foreach ( self::allowed_locations() as $location ) {
			if ( strtolower( $location['city'] ) === $city && strtolower( $location['state'] ) === $state ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * "Goliad, TX; Berclair, TX" — shown in the location-mismatch error message and as a hint on
	 * the submission/edit forms.
	 */
	public static function allowed_locations_label() {
		return implode(
			'; ',
			array_map(
				static fn( $location ) => $location['city'] . ', ' . $location['state'],
				self::allowed_locations()
			)
		);
	}

	/**
	 * Reads the effective submitted city/state from the current request — used by both the
	 * pre-insert validation check (CD_Submission_Form/CD_Listing_Editor) and the shared field
	 * collection pipeline (CD_Metabox::collect_fields_from_request()) so there's exactly one
	 * place that knows how to pull this out of $_POST, whatever form it arrives in.
	 *
	 * @return array{city:string,state:string}
	 */
	public static function submitted_city_state() {
		return array(
			'city'  => sanitize_text_field( wp_unslash( $_POST['cd_city'] ?? '' ) ),
			'state' => sanitize_text_field( wp_unslash( $_POST['cd_region'] ?? '' ) ),
		);
	}

	/**
	 * @return array<string,string> USPS state code => full name, for the Settings dropdown.
	 */
	public static function us_states() {
		return array(
			'AL' => 'Alabama', 'AK' => 'Alaska', 'AZ' => 'Arizona', 'AR' => 'Arkansas',
			'CA' => 'California', 'CO' => 'Colorado', 'CT' => 'Connecticut', 'DE' => 'Delaware',
			'DC' => 'District of Columbia', 'FL' => 'Florida', 'GA' => 'Georgia', 'HI' => 'Hawaii',
			'ID' => 'Idaho', 'IL' => 'Illinois', 'IN' => 'Indiana', 'IA' => 'Iowa',
			'KS' => 'Kansas', 'KY' => 'Kentucky', 'LA' => 'Louisiana', 'ME' => 'Maine',
			'MD' => 'Maryland', 'MA' => 'Massachusetts', 'MI' => 'Michigan', 'MN' => 'Minnesota',
			'MS' => 'Mississippi', 'MO' => 'Missouri', 'MT' => 'Montana', 'NE' => 'Nebraska',
			'NV' => 'Nevada', 'NH' => 'New Hampshire', 'NJ' => 'New Jersey', 'NM' => 'New Mexico',
			'NY' => 'New York', 'NC' => 'North Carolina', 'ND' => 'North Dakota', 'OH' => 'Ohio',
			'OK' => 'Oklahoma', 'OR' => 'Oregon', 'PA' => 'Pennsylvania', 'RI' => 'Rhode Island',
			'SC' => 'South Carolina', 'SD' => 'South Dakota', 'TN' => 'Tennessee', 'TX' => 'Texas',
			'UT' => 'Utah', 'VT' => 'Vermont', 'VA' => 'Virginia', 'WA' => 'Washington',
			'WV' => 'West Virginia', 'WI' => 'Wisconsin', 'WY' => 'Wyoming',
		);
	}
}

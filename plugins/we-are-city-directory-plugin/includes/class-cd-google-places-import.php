<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Bulk-imports business listings from the Google Places API (New) into whichever directory type
 * the admin picks, with optional AI-written descriptions via Anthropic's Claude API. Ported from
 * this owner's standalone gd-google-places-importer plugin (built against GeoDirectory) onto this
 * plugin's own architecture rather than copied as-is: CD_DB::save_details() handles address +
 * auto-geocoding, CD_Custom_Fields supplies phone/website/hours only when the chosen directory
 * type actually has fields with those keys (nothing hardcoded the way GeoDirectory's fixed field
 * set was), and categories land in that type's own "{post_type}_category" taxonomy.
 *
 * Reuses cd_google_maps_api_key (Settings → City Directory) for both the Places and Geocoding
 * calls — no separate Google key. That key needs Places API (New) enabled alongside Geocoding/
 * Maps JavaScript, same as README's existing setup instructions already anticipate.
 */
class CD_Google_Places_Import {

	const PAGE_SLUG    = 'city-directory-places-import';
	const HISTORY_SLUG = 'city-directory-places-import-history';
	const REST_NS      = 'city-directory/v1';
	const PLACES_BASE  = 'https://places.googleapis.com/v1';

	public static function table_name() {
		global $wpdb;
		return $wpdb->prefix . 'cd_places_import_log';
	}

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
		add_action( 'admin_post_cd_places_import_clear_history', array( __CLASS__, 'handle_clear_history' ) );
		add_action( 'admin_post_cd_places_import_bulk_publish', array( __CLASS__, 'handle_bulk_publish' ) );
	}

	public static function add_menu() {
		add_submenu_page(
			CD_Directory_Types::MENU_SLUG,
			__( 'Import from Google Places', 'city-directory' ),
			__( 'Import from Google Places', 'city-directory' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);
		add_submenu_page(
			CD_Directory_Types::MENU_SLUG,
			__( 'Places Import History', 'city-directory' ),
			__( 'Places Import History', 'city-directory' ),
			'manage_options',
			self::HISTORY_SLUG,
			array( __CLASS__, 'render_history_page' )
		);
	}

	public static function enqueue( $hook ) {
		if ( ! isset( $_GET['page'] ) || self::PAGE_SLUG !== $_GET['page'] ) {
			return;
		}
		wp_enqueue_style( 'cd-admin', CD_PLUGIN_URL . 'assets/css/city-directory-admin.css', array(), CD_VERSION );
		wp_enqueue_script( 'cd-places-import', CD_PLUGIN_URL . 'assets/js/city-directory-places-import.js', array(), CD_VERSION, true );
		wp_localize_script(
			'cd-places-import',
			'cdPlacesImport',
			array(
				'restBase'  => esc_url_raw( rest_url( self::REST_NS . '/' ) ),
				'restNonce' => wp_create_nonce( 'wp_rest' ),
			)
		);
	}

	public static function render_page() {
		$types             = CD_Directory_Types::all( true );
		// ?cd_type=, not ?post_type=: since each directory type became its own top-level admin
		// menu (Phase 30), WordPress treats a post_type in an admin.php?page= URL as "this page
		// lives under that type's menu", can't find it there, and stops with "Cannot load …".
		$current_post_type = sanitize_key( $_GET['cd_type'] ?? '' );
		if ( '' === $current_post_type || ! CD_Directory_Types::get( $current_post_type ) ) {
			$current_post_type = $types ? $types[0]['post_type'] : '';
		}
		$default_region     = trim( CD_Locations::primary_city() . ( CD_Locations::primary_state() ? ', ' . CD_Locations::primary_state() : '' ) );
		$google_configured  = '' !== CD_Geocoding::api_key();
		$place_type_options = self::google_place_types();
		include CD_PLUGIN_DIR . 'templates/admin/places-import.php';
	}

	public static function render_history_page() {
		$history = self::get_history( 100 );
		$counts  = self::get_counts();
		include CD_PLUGIN_DIR . 'templates/admin/places-import-history.php';
	}

	public static function handle_clear_history() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not authorized.', 'city-directory' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'cd_places_import_clear_history' );

		global $wpdb;
		$wpdb->query( 'TRUNCATE TABLE ' . self::table_name() ); // phpcs:ignore -- table name is a fixed constant, not request input.

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::HISTORY_SLUG . '&cleared=1' ) );
		exit;
	}

	public static function handle_bulk_publish() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not authorized.', 'city-directory' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'cd_places_import_bulk_publish' );

		$post_type = sanitize_key( $_POST['post_type'] ?? '' );
		if ( ! CD_Directory_Types::get( $post_type ) ) {
			wp_die( esc_html__( 'Unknown custom post type.', 'city-directory' ), '', array( 'response' => 400 ) );
		}

		global $wpdb;
		$table    = self::table_name();
		$post_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT l.post_id FROM {$table} l
				INNER JOIN {$wpdb->posts} p ON p.ID = l.post_id
				WHERE l.status = 'imported' AND p.post_type = %s AND p.post_status = 'draft' AND l.post_id IS NOT NULL",
				$post_type
			)
		);

		$published = 0;
		foreach ( $post_ids as $post_id ) {
			$result = wp_update_post( array( 'ID' => (int) $post_id, 'post_status' => 'publish' ), true );
			if ( ! is_wp_error( $result ) ) {
				$published++;
			}
		}

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::HISTORY_SLUG . '&published=' . $published ) );
		exit;
	}

	// -----------------------------------------------------------------
	// REST routes
	// -----------------------------------------------------------------

	public static function register_routes() {
		$admin_only = function () {
			return current_user_can( 'manage_options' );
		};

		register_rest_route(
			self::REST_NS,
			'/places-import/preview',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'route_preview' ),
				'permission_callback' => $admin_only,
			)
		);
		register_rest_route(
			self::REST_NS,
			'/places-import/confirm',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'route_confirm' ),
				'permission_callback' => $admin_only,
			)
		);
	}

	public static function route_preview( WP_REST_Request $request ) {
		$post_type = sanitize_key( $request->get_param( 'post_type' ) );
		if ( ! CD_Directory_Types::get( $post_type ) ) {
			return new WP_Error( 'cd_invalid_type', __( 'Unknown custom post type.', 'city-directory' ), array( 'status' => 400 ) );
		}
		if ( '' === CD_Geocoding::api_key() ) {
			return new WP_Error( 'cd_no_api_key', __( 'Add a Google Maps API key in Settings → We Are City Hub first (needs Places API (New) enabled).', 'city-directory' ), array( 'status' => 400 ) );
		}

		@set_time_limit( 300 ); // phpcs:ignore -- long-running: several sequential Google API calls to build one preview batch.

		$region      = sanitize_text_field( (string) $request->get_param( 'region' ) );
		$search_mode = sanitize_key( (string) $request->get_param( 'search_mode' ) ?: 'category' );
		$place_name  = sanitize_text_field( (string) $request->get_param( 'place_name' ) );
		$categories  = array_map( 'sanitize_text_field', (array) ( $request->get_param( 'categories' ) ?: array() ) );
		$city_filter = (bool) $request->get_param( 'city_filter' );

		if ( '' === $region ) {
			return new WP_Error( 'cd_no_region', __( 'Enter a region to search.', 'city-directory' ), array( 'status' => 400 ) );
		}

		if ( 'name' === $search_mode && '' !== $place_name ) {
			$previews = self::preview_by_name( $place_name, $region, $post_type );
		} else {
			if ( ! $categories ) {
				return new WP_Error( 'cd_no_categories', __( 'Choose at least one category.', 'city-directory' ), array( 'status' => 400 ) );
			}
			$previews = self::preview_multi( $region, $categories, $city_filter, $post_type );
		}

		return new WP_REST_Response( array( 'previews' => $previews ), 200 );
	}

	public static function route_confirm( WP_REST_Request $request ) {
		$post_type = sanitize_key( $request->get_param( 'post_type' ) );
		if ( ! CD_Directory_Types::get( $post_type ) ) {
			return new WP_Error( 'cd_invalid_type', __( 'Unknown custom post type.', 'city-directory' ), array( 'status' => 400 ) );
		}

		@set_time_limit( 300 ); // phpcs:ignore -- long-running: a Google + optional Claude call, and a photo sideload, per selected listing.

		$status = sanitize_key( (string) $request->get_param( 'status' ) ?: 'draft' );
		if ( ! in_array( $status, array( 'draft', 'pending', 'publish' ), true ) ) {
			$status = 'draft';
		}

		// Only trust place_ids and any user-edited description text from the client — every other
		// field is re-fetched fresh from Google below, the same "don't trust stale client data for
		// the actual save" choice CD_Import_Export's CSV import doesn't need to make (it has no
		// external source to re-fetch from) but this importer does.
		$raw_selections = (array) ( $request->get_param( 'selections' ) ?: array() );
		$selections     = array();
		foreach ( $raw_selections as $sel ) {
			if ( empty( $sel['place_id'] ) ) {
				continue;
			}
			$selections[ sanitize_text_field( $sel['place_id'] ) ] = array(
				'description'        => wp_kses_post( $sel['description'] ?? '' ),
				'description_source' => sanitize_key( $sel['description_source'] ?? 'google' ),
			);
		}

		if ( ! $selections ) {
			return new WP_Error( 'cd_no_selection', __( 'No listings selected.', 'city-directory' ), array( 'status' => 400 ) );
		}

		$log = array();
		foreach ( $selections as $place_id => $override ) {
			$log[] = self::import_place( $place_id, $override, $post_type, $status );
		}

		return new WP_REST_Response( array( 'log' => $log ), 200 );
	}

	// -----------------------------------------------------------------
	// Preview
	// -----------------------------------------------------------------

	public static function preview_multi( $region, array $categories, $city_filter, $post_type ) {
		$city_name = '';
		if ( $city_filter ) {
			$parts     = explode( ',', $region );
			$city_name = trim( $parts[0] );
		}

		$seen     = array();
		$previews = array();

		foreach ( $categories as $category ) {
			$results = self::text_search( $region, $category );
			if ( is_wp_error( $results ) ) {
				continue;
			}

			foreach ( $results as $item ) {
				$place_id = $item['place_id'];
				if ( '' === $place_id || isset( $seen[ $place_id ] ) ) {
					continue;
				}
				$seen[ $place_id ] = true;

				if ( $city_name && ! self::address_matches_city( $item, $city_name ) ) {
					continue;
				}

				$preview = self::build_preview( $place_id, $post_type );
				if ( $preview ) {
					$previews[] = $preview;
				}
			}
		}

		return $previews;
	}

	public static function preview_by_name( $place_name, $region, $post_type ) {
		$results = self::text_search( $region, 'establishment', $place_name . ' ' . $region );
		if ( is_wp_error( $results ) ) {
			return array();
		}

		$seen     = array();
		$previews = array();
		foreach ( $results as $item ) {
			$place_id = $item['place_id'];
			if ( '' === $place_id || isset( $seen[ $place_id ] ) ) {
				continue;
			}
			$seen[ $place_id ] = true;
			$preview           = self::build_preview( $place_id, $post_type );
			if ( $preview ) {
				$previews[] = $preview;
			}
		}
		return $previews;
	}

	protected static function build_preview( $place_id, $post_type ) {
		$details = self::get_place_details( $place_id );
		if ( is_wp_error( $details ) ) {
			return null;
		}
		if ( in_array( $details['business_status'], array( 'CLOSED_PERMANENTLY', 'CLOSED_TEMPORARILY' ), true ) ) {
			return null;
		}

		$name         = $details['name'] ?: __( 'Unknown', 'city-directory' );
		$cat_taxonomy = CD_Directory_Types::category_tax( $post_type );
		$cat_id       = self::map_category_term_id( $details['types'], $cat_taxonomy );
		$cat_name     = '';
		if ( $cat_id ) {
			$term     = get_term( $cat_id, $cat_taxonomy );
			$cat_name = $term && ! is_wp_error( $term ) ? $term->name : '';
		}

		$duplicate_reason = self::already_imported( $place_id ) ? __( 'Already imported previously.', 'city-directory' ) : '';

		return array(
			'place_id'           => $place_id,
			'name'               => $name,
			'address'            => $details['formatted_address'],
			'phone'              => $details['phone'],
			'website'            => $details['website'],
			'rating'             => $details['rating'],
			'category'           => $cat_name,
			'description'        => $details['editorial_summary'],
			'description_source' => '' === $details['editorial_summary'] ? 'none' : 'google',
			'is_duplicate'       => '' !== $duplicate_reason,
			'duplicate_reason'   => $duplicate_reason,
		);
	}

	protected static function address_matches_city( array $normalized, $city_name ) {
		$city_lower = strtolower( trim( $city_name ) );

		if ( '' !== $normalized['address']['city'] ) {
			return strtolower( trim( $normalized['address']['city'] ) ) === $city_lower;
		}

		// Fallback for the rare result missing a structured locality component.
		$parts = explode( ',', $normalized['formatted_address'] );
		return isset( $parts[1] ) && strtolower( trim( $parts[1] ) ) === $city_lower;
	}

	// -----------------------------------------------------------------
	// Import
	// -----------------------------------------------------------------

	/**
	 * @return array{type:string,message:string} One log entry — never throws, so one bad
	 *         listing never aborts the rest of a confirmed batch.
	 */
	protected static function import_place( $place_id, array $override, $post_type, $status ) {
		if ( self::already_imported( $place_id ) ) {
			return array(
				'type'    => 'skip',
				'message' => __( 'Already imported previously — skipping.', 'city-directory' ),
			);
		}

		$details = self::get_place_details( $place_id );
		if ( is_wp_error( $details ) ) {
			self::db_log( $place_id, $place_id, null, $post_type, 'error', $details->get_error_message() );
			return array( 'type' => 'error', 'message' => $details->get_error_message() );
		}

		$name = $details['name'] ?: __( 'Unknown', 'city-directory' );

		if ( in_array( $details['business_status'], array( 'CLOSED_PERMANENTLY', 'CLOSED_TEMPORARILY' ), true ) ) {
			return array(
				/* translators: %s: business name */
				'type'    => 'skip',
				'message' => sprintf( __( '%s — permanently closed, skipping.', 'city-directory' ), $name ),
			);
		}

		$desc_source = $override['description_source'] ?? 'google';
		$user_desc   = $override['description'] ?? '';
		$use_ai      = (bool) get_option( 'cd_use_ai_descriptions', 0 ) && '' !== get_option( 'cd_anthropic_api_key', '' );

		if ( 'edited' === $desc_source && '' !== $user_desc ) {
			$description = $user_desc;
		} elseif ( $use_ai ) {
			$ai_desc     = self::generate_ai_description( $details );
			$description = is_wp_error( $ai_desc ) ? $details['editorial_summary'] : $ai_desc;
		} else {
			$description = $details['editorial_summary'];
		}

		$post_id = wp_insert_post(
			array(
				'post_type'    => $post_type,
				'post_title'   => sanitize_text_field( $name ),
				'post_content' => wp_kses_post( $description ),
				'post_status'  => $status,
				'post_author'  => get_current_user_id(),
				'meta_input'   => array( CD_Facebook::IMPORTED_META => 1 ),
			),
			true
		);

		if ( is_wp_error( $post_id ) ) {
			self::db_log( $place_id, $name, null, $post_type, 'error', $post_id->get_error_message() );
			/* translators: 1: business name, 2: error message */
			return array( 'type' => 'error', 'message' => sprintf( __( '%1$s — %2$s', 'city-directory' ), $name, $post_id->get_error_message() ) );
		}

		$cat_taxonomy = CD_Directory_Types::category_tax( $post_type );
		$cat_id       = self::map_category_term_id( $details['types'], $cat_taxonomy );
		if ( $cat_id ) {
			wp_set_object_terms( $post_id, array( $cat_id ), $cat_taxonomy );
		}

		$fields = array_merge( $details['address'], self::build_custom_fields( $post_type, $details ) );
		CD_DB::save_details( $post_id, $post_type, $fields );

		update_post_meta( $post_id, '_cd_google_place_id', $place_id );
		if ( '' !== $details['rating'] ) {
			update_post_meta( $post_id, '_cd_google_rating', sanitize_text_field( $details['rating'] ) );
		}

		if ( ! empty( $details['photos'] ) ) {
			$attachment_id = self::fetch_featured_image( $details['photos'], $post_id, $name );
			if ( ! is_wp_error( $attachment_id ) ) {
				set_post_thumbnail( $post_id, $attachment_id );
			}
		}

		self::db_log( $place_id, $name, $post_id, $post_type, 'imported', __( 'Imported successfully.', 'city-directory' ) );

		/* translators: 1: business name, 2: new post ID */
		return array( 'type' => 'success', 'message' => sprintf( __( '%1$s — saved (Post ID: %2$d)', 'city-directory' ), $name, $post_id ) );
	}

	/**
	 * Only phone/website/hours, and only when the chosen directory type actually has a custom
	 * field with that exact key — unlike GeoDirectory's fixed field set, a type here might not
	 * have one, in which case that piece of Google's data is simply not saved (matches this
	 * plugin's own "a field belongs to a type, nothing is hardcoded" philosophy elsewhere).
	 * Reuses CD_Custom_Fields::sanitize_value_from_csv() so a phone/url/hours value is sanitized
	 * exactly like every other external-data entry point (CSV import) already does.
	 */
	protected static function build_custom_fields( $post_type, array $details ) {
		$by_key = array();
		foreach ( CD_Custom_Fields::for_type( $post_type ) as $field ) {
			$by_key[ $field['field_key'] ] = $field;
		}

		$fields = array();

		if ( isset( $by_key['phone'] ) && '' !== $details['phone'] ) {
			$fields['phone'] = CD_Custom_Fields::sanitize_value_from_csv( $by_key['phone'], $details['phone'] );
		}
		if ( isset( $by_key['website'] ) && '' !== $details['website'] ) {
			$fields['website'] = CD_Custom_Fields::sanitize_value_from_csv( $by_key['website'], $details['website'] );
		}
		if ( isset( $by_key['hours'] ) && ! empty( $details['weekday_text'] ) ) {
			$fields['hours'] = CD_Custom_Fields::sanitize_value_from_csv( $by_key['hours'], self::hours_json_from_weekday_text( $details['weekday_text'] ) );
		}

		return $fields;
	}

	/**
	 * Google's regularOpeningHours.weekdayDescriptions is always Monday-first, one plain string
	 * per day ("Monday: 9:00 AM – 5:00 PM", or "Sunday: Closed") — reshaped here into the
	 * mon/tue/.../sun-keyed JSON CD_Custom_Fields' "hours" field type stores.
	 */
	protected static function hours_json_from_weekday_text( array $weekday_text ) {
		$days = array( 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun' );
		$out  = array();
		foreach ( $days as $i => $day ) {
			$line        = $weekday_text[ $i ] ?? '';
			$colon       = strpos( $line, ':' );
			$out[ $day ] = false !== $colon ? trim( substr( $line, $colon + 1 ) ) : '';
		}
		return wp_json_encode( $out );
	}

	protected static function map_category_term_id( array $types, $taxonomy ) {
		foreach ( $types as $type ) {
			if ( ! isset( self::CATEGORY_MAP[ $type ] ) ) {
				continue;
			}
			$name = self::CATEGORY_MAP[ $type ];
			$term = get_term_by( 'name', $name, $taxonomy );
			if ( $term ) {
				return $term->term_id;
			}
			$inserted = wp_insert_term( $name, $taxonomy );
			if ( ! is_wp_error( $inserted ) ) {
				return $inserted['term_id'];
			}
		}
		return null;
	}

	// -----------------------------------------------------------------
	// Google Places API (New) client
	// -----------------------------------------------------------------

	protected static function places_headers( $api_key, $field_mask ) {
		return array(
			'Content-Type'     => 'application/json',
			'X-Goog-Api-Key'   => $api_key,
			'X-Goog-FieldMask' => $field_mask,
		);
	}

	/**
	 * Field mask is deliberately light (just enough to de-dup and pre-filter by city) — the full
	 * record for anything that survives filtering is always fetched fresh via get_place_details()
	 * in build_preview(), so there's no reason to pay for a heavier text-search response here.
	 */
	public static function text_search( $region, $category_key = 'establishment', $custom_query = '' ) {
		$api_key = CD_Geocoding::api_key();
		if ( '' === $api_key ) {
			return new WP_Error( 'cd_no_api_key', __( 'Google Maps API key not set.', 'city-directory' ) );
		}

		if ( '' !== $custom_query ) {
			$query = $custom_query;
		} elseif ( $category_key && 'establishment' !== $category_key ) {
			$label = self::google_place_types()[ $category_key ] ?? $category_key;
			$query = $label . ' in ' . $region;
		} else {
			$query = 'businesses in ' . $region;
		}

		$field_mask = 'places.id,places.displayName,places.formattedAddress,places.addressComponents,places.businessStatus';

		$results    = array();
		$page_token = null;
		$pages      = 0;

		do {
			$body = array(
				'textQuery'      => $query,
				'maxResultCount' => 20,
			);
			if ( $page_token ) {
				$body['pageToken'] = $page_token;
			}

			$response = wp_remote_post(
				self::PLACES_BASE . '/places:searchText',
				array(
					'timeout' => 20,
					'headers' => self::places_headers( $api_key, $field_mask ),
					'body'    => wp_json_encode( $body ),
				)
			);

			if ( is_wp_error( $response ) ) {
				return $response;
			}

			$data = json_decode( wp_remote_retrieve_body( $response ), true );
			if ( isset( $data['error'] ) ) {
				return new WP_Error( 'cd_google_error', $data['error']['message'] ?? __( 'Unknown Google Places error.', 'city-directory' ) );
			}

			foreach ( (array) ( $data['places'] ?? array() ) as $place ) {
				$results[] = self::normalize( $place );
			}

			$page_token = $data['nextPageToken'] ?? null;
			$pages++;

			if ( $page_token ) {
				sleep( 2 ); // Google requires a short delay before a page token becomes valid.
			}
		} while ( $page_token && $pages < 3 );

		return $results;
	}

	public static function get_place_details( $place_id ) {
		$api_key = CD_Geocoding::api_key();
		if ( '' === $api_key ) {
			return new WP_Error( 'cd_no_api_key', __( 'Google Maps API key not set.', 'city-directory' ) );
		}

		$field_mask = 'id,displayName,formattedAddress,addressComponents,location,types,businessStatus,rating,userRatingCount,regularOpeningHours,nationalPhoneNumber,websiteUri,editorialSummary,photos';

		$response = wp_remote_get(
			self::PLACES_BASE . '/places/' . rawurlencode( $place_id ),
			array(
				'timeout' => 15,
				'headers' => self::places_headers( $api_key, $field_mask ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( isset( $data['error'] ) ) {
			return new WP_Error( 'cd_google_error', $data['error']['message'] ?? __( 'Unknown Google Places error.', 'city-directory' ) );
		}

		return self::normalize( $data );
	}

	protected static function normalize( array $place ) {
		return array(
			'place_id'           => $place['id'] ?? '',
			'name'               => $place['displayName']['text'] ?? '',
			'formatted_address'  => $place['formattedAddress'] ?? '',
			'address'            => self::parse_address_components( $place['addressComponents'] ?? array() ),
			'phone'              => $place['nationalPhoneNumber'] ?? '',
			'website'            => $place['websiteUri'] ?? '',
			'rating'             => isset( $place['rating'] ) ? (string) $place['rating'] : '',
			'user_ratings_total' => (int) ( $place['userRatingCount'] ?? 0 ),
			'types'              => $place['types'] ?? array(),
			'business_status'    => $place['businessStatus'] ?? 'OPERATIONAL',
			'weekday_text'       => $place['regularOpeningHours']['weekdayDescriptions'] ?? array(),
			'editorial_summary'  => $place['editorialSummary']['text'] ?? '',
			'photos'             => $place['photos'] ?? array(),
		);
	}

	/**
	 * Reads Google's structured addressComponents directly, rather than splitting the
	 * human-readable formattedAddress string on commas — more robust across the different
	 * address shapes Google returns worldwide.
	 */
	protected static function parse_address_components( array $components ) {
		$find = static function ( $wanted_type ) use ( $components ) {
			foreach ( $components as $component ) {
				if ( in_array( $wanted_type, $component['types'] ?? array(), true ) ) {
					return $component;
				}
			}
			return null;
		};

		$street_number = $find( 'street_number' );
		$route         = $find( 'route' );
		$subpremise    = $find( 'subpremise' );
		$locality      = $find( 'locality' ) ?: $find( 'postal_town' );
		$admin_area    = $find( 'administrative_area_level_1' );
		$postal_code   = $find( 'postal_code' );
		$country       = $find( 'country' );

		return array(
			'address_line1' => trim( trim( $street_number['longText'] ?? '' ) . ' ' . trim( $route['longText'] ?? '' ) ),
			'address_line2' => $subpremise['longText'] ?? '',
			'city'          => $locality['longText'] ?? '',
			'region'        => $admin_area['shortText'] ?? ( $admin_area['longText'] ?? '' ),
			'postal_code'   => $postal_code['longText'] ?? '',
			'country'       => $country['shortText'] ?? ( $country['longText'] ?? '' ),
		);
	}

	/**
	 * Fetches a photo's media URL from the New Places API and sideloads it into the media
	 * library — the URL is one-time-use and API-key-scoped, so it's re-derived here rather than
	 * cached anywhere.
	 *
	 * @return int|WP_Error Attachment ID, or an error (never fails the listing itself — the
	 *         caller treats a missing image as best-effort, same as CD_Import_Export's CSV image
	 *         columns).
	 */
	protected static function fetch_featured_image( array $photos, $post_id, $name ) {
		$photo_name = $photos[0]['name'] ?? '';
		if ( '' === $photo_name ) {
			return new WP_Error( 'cd_no_photo', __( 'No photo reference found.', 'city-directory' ) );
		}

		$photo_url = self::PLACES_BASE . '/' . $photo_name . '/media?' . http_build_query(
			array(
				'maxHeightPx'      => 800,
				'maxWidthPx'       => 1200,
				'key'              => CD_Geocoding::api_key(),
				'skipHttpRedirect' => 'true',
			)
		);

		$response = wp_remote_get( $photo_url, array( 'timeout' => 20 ) );
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$body      = json_decode( wp_remote_retrieve_body( $response ), true );
		$image_uri = $body['photoUri'] ?? '';
		if ( '' === $image_uri ) {
			return new WP_Error( 'cd_no_photo_uri', __( 'Could not get photo URL from Google.', 'city-directory' ) );
		}

		$attribution = __( 'Photo via Google Maps', 'city-directory' );
		if ( ! empty( $photos[0]['authorAttributions'][0]['displayName'] ) ) {
			$attribution .= ' / ' . $photos[0]['authorAttributions'][0]['displayName'];
		}

		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$attachment_id = media_sideload_image( $image_uri, $post_id, $attribution, 'id' );
		if ( is_wp_error( $attachment_id ) ) {
			return $attachment_id;
		}

		wp_update_post(
			array(
				'ID'           => $attachment_id,
				'post_excerpt' => $attribution,
				'post_title'   => sanitize_text_field( $name ),
			)
		);

		return $attachment_id;
	}

	// -----------------------------------------------------------------
	// Claude AI descriptions (optional)
	// -----------------------------------------------------------------

	protected static function generate_ai_description( array $details ) {
		$api_key = get_option( 'cd_anthropic_api_key', '' );
		if ( '' === $api_key ) {
			return new WP_Error( 'cd_no_anthropic_key', __( 'Anthropic API key not set.', 'city-directory' ) );
		}
		$model = get_option( 'cd_anthropic_model', 'claude-sonnet-5' );
		$model = $model ?: 'claude-sonnet-5';

		$community  = trim( CD_Locations::primary_city() . ( CD_Locations::primary_state() ? ', ' . CD_Locations::primary_state() : '' ) );
		$community  = $community ?: __( 'the local area', 'city-directory' );
		$hours_text = implode( '; ', $details['weekday_text'] );
		$types_text = implode( ', ', array_slice( $details['types'], 0, 5 ) );
		$rating_text = '' !== $details['rating']
			/* translators: 1: rating out of 5, 2: number of reviews */
			? sprintf( __( '%1$s/5 stars (%2$d reviews)', 'city-directory' ), $details['rating'], $details['user_ratings_total'] )
			: __( 'No rating data', 'city-directory' );

		$prompt = "You are writing a friendly, engaging business listing description for a local business directory serving {$community}.\n\n"
			. "Business details:\n"
			. "- Name: {$details['name']}\n"
			. "- Address: {$details['formatted_address']}\n"
			. "- Type: {$types_text}\n"
			. "- Rating: {$rating_text}\n"
			. "- Phone: {$details['phone']}\n"
			. "- Website: {$details['website']}\n"
			. "- Hours: {$hours_text}\n"
			. "- Google summary: {$details['editorial_summary']}\n\n"
			. "Write a 2-3 paragraph description (150-250 words) that:\n"
			. "1. Introduces the business warmly and what they offer\n"
			. "2. Highlights any notable features or what makes them worth visiting\n"
			. "3. Ends with a friendly call to action (visit, call, check their website)\n\n"
			. "Do NOT include the address, phone number, or website in the description text (those go in separate fields).\n"
			. "Do NOT use phrases like 'I' or 'we' — write in third person.\n"
			. "Do NOT make up specific details not supported by the data above.\n"
			. 'Keep the tone warm, local, and community-focused.';

		$response = wp_remote_post(
			'https://api.anthropic.com/v1/messages',
			array(
				'timeout' => 30,
				'headers' => array(
					'x-api-key'         => $api_key,
					'anthropic-version' => '2023-06-01',
					'content-type'      => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'model'      => $model,
						'max_tokens' => 500,
						'messages'   => array( array( 'role' => 'user', 'content' => $prompt ) ),
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( isset( $body['error'] ) ) {
			return new WP_Error( 'cd_claude_error', $body['error']['message'] ?? __( 'Unknown Claude API error.', 'city-directory' ) );
		}

		$text = '';
		foreach ( (array) ( $body['content'] ?? array() ) as $block ) {
			if ( 'text' === ( $block['type'] ?? '' ) ) {
				$text .= $block['text'];
			}
		}

		$text = trim( $text );
		return '' !== $text ? $text : new WP_Error( 'cd_claude_empty', __( 'Claude returned an empty description.', 'city-directory' ) );
	}

	// -----------------------------------------------------------------
	// Import log
	// -----------------------------------------------------------------

	protected static function already_imported( $place_id ) {
		global $wpdb;
		return (bool) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::table_name() . ' WHERE place_id = %s', $place_id ) );
	}

	protected static function db_log( $place_id, $name, $post_id, $post_type, $status, $message ) {
		global $wpdb;
		$wpdb->replace(
			self::table_name(),
			array(
				'place_id'      => $place_id,
				'business_name' => $name,
				'post_id'       => $post_id,
				'post_type'     => $post_type,
				'status'        => $status,
				'message'       => $message,
				'imported_at'   => current_time( 'mysql' ),
			)
		);
	}

	public static function get_history( $limit = 100 ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::table_name() . ' ORDER BY imported_at DESC LIMIT %d', $limit ) );
	}

	public static function get_counts() {
		global $wpdb;
		$table = self::table_name();
		return array(
			'total'    => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ),
			'imported' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE status = 'imported'" ),
			'errors'   => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE status = 'error'" ),
		);
	}

	// -----------------------------------------------------------------
	// Google place-type vocabulary
	// -----------------------------------------------------------------

	/**
	 * @return array<string,string> Google Places "type" value => human label, for the "browse by
	 *         category" checkbox grid (Import page) and the settings/search UI.
	 */
	public static function google_place_types() {
		return array(
			'restaurant'              => __( 'Restaurants', 'city-directory' ),
			'cafe'                    => __( 'Cafes / Coffee', 'city-directory' ),
			'bar'                     => __( 'Bars', 'city-directory' ),
			'bakery'                  => __( 'Bakeries', 'city-directory' ),
			'meal_takeaway'           => __( 'Takeaway / Fast Food', 'city-directory' ),
			'night_club'              => __( 'Night Clubs', 'city-directory' ),
			'liquor_store'            => __( 'Liquor Stores', 'city-directory' ),
			'grocery_or_supermarket'  => __( 'Grocery Stores', 'city-directory' ),
			'convenience_store'       => __( 'Convenience Stores', 'city-directory' ),
			'hardware_store'          => __( 'Hardware Stores', 'city-directory' ),
			'pharmacy'                => __( 'Pharmacies', 'city-directory' ),
			'florist'                 => __( 'Florists', 'city-directory' ),
			'pet_store'               => __( 'Pet Stores', 'city-directory' ),
			'store'                   => __( 'Retail / Stores (General)', 'city-directory' ),
			'hospital'                => __( 'Hospitals', 'city-directory' ),
			'doctor'                  => __( 'Doctors', 'city-directory' ),
			'dentist'                 => __( 'Dentists', 'city-directory' ),
			'veterinary_care'         => __( 'Veterinary / Animal Care', 'city-directory' ),
			'hair_care'               => __( 'Hair Salons / Barbers', 'city-directory' ),
			'beauty_salon'            => __( 'Beauty Salons', 'city-directory' ),
			'gym'                     => __( 'Gyms / Fitness', 'city-directory' ),
			'gas_station'             => __( 'Gas Stations', 'city-directory' ),
			'car_repair'              => __( 'Auto Repair', 'city-directory' ),
			'car_dealer'              => __( 'Car Dealers', 'city-directory' ),
			'electrician'             => __( 'Electricians', 'city-directory' ),
			'plumber'                 => __( 'Plumbers', 'city-directory' ),
			'general_contractor'      => __( 'Contractors', 'city-directory' ),
			'storage'                 => __( 'Storage Facilities', 'city-directory' ),
			'lawyer'                  => __( 'Lawyers', 'city-directory' ),
			'accounting'              => __( 'Accountants / CPA', 'city-directory' ),
			'insurance_agency'        => __( 'Insurance Agencies', 'city-directory' ),
			'real_estate_agency'      => __( 'Real Estate', 'city-directory' ),
			'bank'                    => __( 'Banks', 'city-directory' ),
			'school'                  => __( 'Schools', 'city-directory' ),
			'library'                 => __( 'Libraries', 'city-directory' ),
			'church'                  => __( 'Churches', 'city-directory' ),
			'community_center'        => __( 'Community Centers', 'city-directory' ),
			'cemetery'                => __( 'Cemeteries', 'city-directory' ),
			'local_government_office' => __( 'Government Offices', 'city-directory' ),
			'post_office'             => __( 'Post Offices', 'city-directory' ),
			'fire_station'            => __( 'Fire Stations', 'city-directory' ),
			'police'                  => __( 'Police Stations', 'city-directory' ),
			'lodging'                 => __( 'Hotels / Lodging', 'city-directory' ),
			'campground'              => __( 'Campgrounds / RV Parks', 'city-directory' ),
			'museum'                  => __( 'Museums', 'city-directory' ),
			'tourist_attraction'      => __( 'Tourist Attractions', 'city-directory' ),
			'historical_landmark'     => __( 'Historical Landmarks', 'city-directory' ),
			'park'                    => __( 'Parks', 'city-directory' ),
			'golf_course'             => __( 'Golf Courses', 'city-directory' ),
			'funeral_home'            => __( 'Funeral Homes', 'city-directory' ),
		);
	}

	/**
	 * Google place "type" => directory category name, used to auto-create/assign a term in
	 * whichever directory type's own category taxonomy the admin picked. Deliberately broader
	 * than google_place_types() above (that list is just the import page's checkbox grid) —
	 * many more Google types can appear in a result's `types[]` than a search was specifically
	 * run for, and this still gives most of them a sensible category.
	 */
	const CATEGORY_MAP = array(
		'restaurant'               => 'Restaurants',
		'cafe'                     => 'Cafes / Coffee',
		'bar'                      => 'Bars',
		'bakery'                   => 'Bakeries',
		'meal_takeaway'            => 'Takeaway / Fast Food',
		'meal_delivery'            => 'Food Delivery',
		'food'                     => 'Restaurants',
		'night_club'               => 'Night Clubs',
		'liquor_store'             => 'Liquor Stores',
		'store'                    => 'Shopping',
		'grocery_or_supermarket'   => 'Grocery',
		'convenience_store'        => 'Convenience Stores',
		'clothing_store'           => 'Clothing Stores',
		'shoe_store'               => 'Shoe Stores',
		'furniture_store'          => 'Furniture Stores',
		'home_goods_store'         => 'Home Goods',
		'hardware_store'           => 'Hardware Stores',
		'electronics_store'        => 'Electronics',
		'book_store'               => 'Book Stores',
		'florist'                  => 'Florists',
		'jewelry_store'            => 'Jewelry Stores',
		'pet_store'                => 'Pet Stores',
		'bicycle_store'            => 'Bicycle Shops',
		'department_store'         => 'Shopping',
		'shopping_mall'            => 'Shopping',
		'pharmacy'                 => 'Pharmacies',
		'drugstore'                => 'Pharmacies',
		'hospital'                 => 'Health & Medical',
		'doctor'                   => 'Health & Medical',
		'dentist'                  => 'Dentists',
		'health'                   => 'Health & Medical',
		'physiotherapist'          => 'Health & Medical',
		'veterinary_care'          => 'Veterinary',
		'gym'                      => 'Health & Fitness',
		'spa'                      => 'Beauty & Spas',
		'hair_care'                => 'Beauty & Spas',
		'beauty_salon'             => 'Beauty & Spas',
		'nail_salon'               => 'Beauty & Spas',
		'car_dealer'               => 'Auto Services',
		'car_repair'               => 'Auto Services',
		'car_wash'                 => 'Auto Services',
		'gas_station'              => 'Gas Stations',
		'parking'                  => 'Parking',
		'electrician'              => 'Home Services',
		'plumber'                  => 'Home Services',
		'painter'                  => 'Home Services',
		'general_contractor'       => 'Home Services',
		'roofing_contractor'       => 'Home Services',
		'moving_company'           => 'Home Services',
		'storage'                  => 'Storage',
		'locksmith'                => 'Home Services',
		'lawyer'                   => 'Legal Services',
		'accounting'               => 'Financial Services',
		'insurance_agency'         => 'Insurance',
		'real_estate_agency'       => 'Real Estate',
		'travel_agency'            => 'Travel',
		'employment_agency'        => 'Employment',
		'bank'                     => 'Financial Services',
		'atm'                      => 'Financial Services',
		'finance'                  => 'Financial Services',
		'school'                   => 'Education',
		'university'               => 'Education',
		'library'                  => 'Libraries',
		'primary_school'           => 'Education',
		'secondary_school'         => 'Education',
		'church'                   => 'Churches',
		'mosque'                   => 'Places of Worship',
		'synagogue'                => 'Places of Worship',
		'hindu_temple'             => 'Places of Worship',
		'cemetery'                 => 'Cemeteries',
		'community_center'         => 'Community Centers',
		'city_hall'                => 'Government',
		'local_government_office'  => 'Government',
		'courthouse'               => 'Government',
		'post_office'              => 'Government',
		'fire_station'             => 'Emergency Services',
		'police'                   => 'Emergency Services',
		'embassy'                  => 'Government',
		'lodging'                  => 'Hotels & Lodging',
		'campground'               => 'Campgrounds & RV Parks',
		'rv_park'                  => 'Campgrounds & RV Parks',
		'museum'                   => 'Museums',
		'art_gallery'              => 'Arts & Culture',
		'tourist_attraction'       => 'Tourist Attractions',
		'historical_landmark'      => 'Historical Landmarks',
		'movie_theater'            => 'Entertainment',
		'performing_arts_theater'  => 'Entertainment',
		'amusement_park'           => 'Entertainment',
		'bowling_alley'            => 'Entertainment',
		'casino'                   => 'Entertainment',
		'stadium'                  => 'Sports & Recreation',
		'zoo'                      => 'Tourist Attractions',
		'park'                     => 'Parks & Recreation',
		'natural_feature'          => 'Parks & Recreation',
		'golf_course'              => 'Sports & Recreation',
		'airport'                  => 'Transportation',
		'bus_station'              => 'Transportation',
		'train_station'            => 'Transportation',
		'transit_station'          => 'Transportation',
		'taxi_stand'               => 'Transportation',
		'funeral_home'             => 'Funeral Homes',
	);
}

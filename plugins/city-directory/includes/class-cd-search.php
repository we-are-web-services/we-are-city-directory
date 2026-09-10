<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CD_Search {

	const EARTH_RADIUS_KM = 6371;

	public static function init() {
		add_shortcode( 'cd_search_form', array( __CLASS__, 'render_search_form' ) );
		add_shortcode( 'cd_listings', array( __CLASS__, 'render_listings' ) );
	}

	/**
	 * @param array $args {
	 *   post_type, keyword, category (slug), lat, lng, radius_km, paged, per_page, orderby,
	 *   custom_fields (array<field_key, value> — only fields marked searchable for this
	 *   post_type are ever actually used; see the loop below)
	 * }
	 * @return array{items: array, total: int, has_location: bool}
	 */
	public static function query( array $args ) {
		global $wpdb;

		$defaults = array(
			'post_type' => CD_Directory_Types::default_post_type(),
			'keyword'   => '',
			'category'  => '',
			'lat'       => null,
			'lng'       => null,
			'radius_km' => (int) get_option( 'cd_default_search_radius_km', 25 ),
			'paged'     => 1,
			'per_page'  => (int) get_option( 'cd_results_per_page', 20 ),
			'orderby'   => 'date',
		);
		$args = wp_parse_args( $args, $defaults );

		if ( ! CD_Directory_Types::is_registered( $args['post_type'] ) ) {
			$args['post_type'] = CD_Directory_Types::default_post_type();
		}

		$posts_table   = $wpdb->posts;
		$details_table = CD_DB::table_name( $args['post_type'] );

		$select      = "SELECT p.ID, p.post_title, p.post_excerpt, d.*";
		$from        = " FROM {$posts_table} p INNER JOIN {$details_table} d ON d.listing_id = p.ID";
		$where       = array( "p.post_type = %s", "p.post_status = 'publish'" );
		$where_values = array( $args['post_type'] );
		$having      = array();

		$has_location = is_numeric( $args['lat'] ) && is_numeric( $args['lng'] );

		if ( $has_location ) {
			$lat       = (float) $args['lat'];
			$lng       = (float) $args['lng'];
			$radius_km = max( 1, (int) $args['radius_km'] );

			$lat_delta = $radius_km / 111.045;
			$lng_delta = $radius_km / ( 111.045 * max( 0.01, cos( deg2rad( $lat ) ) ) );

			$where[]        = 'd.lat IS NOT NULL AND d.lng IS NOT NULL';
			$where[]        = 'd.lat BETWEEN %f AND %f';
			$where_values[] = $lat - $lat_delta;
			$where_values[] = $lat + $lat_delta;
			$where[]        = 'd.lng BETWEEN %f AND %f';
			$where_values[] = $lng - $lng_delta;
			$where_values[] = $lng + $lng_delta;

			$select .= sprintf(
				', (%d * ACOS(LEAST(1, COS(RADIANS(%%f)) * COS(RADIANS(d.lat)) * COS(RADIANS(d.lng) - RADIANS(%%f)) + SIN(RADIANS(%%f)) * SIN(RADIANS(d.lat))))) AS distance_km',
				self::EARTH_RADIUS_KM
			);
			array_splice( $where_values, 0, 0, array( $lat, $lng, $lat ) );

			$having[] = 'distance_km <= %d';
		}

		if ( ! empty( $args['keyword'] ) ) {
			$like            = '%' . $wpdb->esc_like( $args['keyword'] ) . '%';
			$where[]         = '(p.post_title LIKE %s OR p.post_content LIKE %s OR d.city LIKE %s)';
			$where_values[]  = $like;
			$where_values[]  = $like;
			$where_values[]  = $like;
		}

		if ( ! empty( $args['category'] ) ) {
			$from   .= " INNER JOIN {$wpdb->term_relationships} tr ON tr.object_id = p.ID
				INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
				INNER JOIN {$wpdb->terms} t ON t.term_id = tt.term_id";
			$where[]        = "tt.taxonomy = %s AND t.slug = %s";
			$where_values[] = CD_Directory_Types::category_tax( $args['post_type'] );
			$where_values[] = $args['category'];
		}

		if ( ! empty( $args['custom_fields'] ) && is_array( $args['custom_fields'] ) ) {
			// Only fields this type actually defines, and only ones the admin marked
			// searchable — filters this request's [field_key => value] map down against that
			// list itself (never trusting the request to say what's filterable), so a crafted
			// cd_field_x GET param can't be used to query an arbitrary/non-searchable column.
			// $field_key always comes from our own DB row, never straight from the request, so
			// it's safe to use as a column identifier the way the ALTER TABLE calls already do.
			$exact_match_types = array( 'select', 'price_range' );
			foreach ( CD_Custom_Fields::for_type( $args['post_type'] ) as $field ) {
				$key = $field['field_key'];
				if ( empty( $field['is_searchable'] ) || 'checkbox' === $field['field_type'] || 'hours' === $field['field_type'] ) {
					continue;
				}
				if ( ! isset( $args['custom_fields'][ $key ] ) || '' === $args['custom_fields'][ $key ] ) {
					continue;
				}
				$value = $args['custom_fields'][ $key ];
				if ( in_array( $field['field_type'], $exact_match_types, true ) ) {
					$where[]        = "d.`{$key}` = %s";
					$where_values[] = $value;
				} else {
					$where[]        = "d.`{$key}` LIKE %s";
					$where_values[] = '%' . $wpdb->esc_like( $value ) . '%';
				}
			}
		}

		$sql = $select . $from . ' WHERE ' . implode( ' AND ', $where );

		// Featured listings always float to the top, regardless of sort mode — the chosen
		// sort (distance/rating/title/date) only breaks ties within the featured/non-featured
		// groups, same convention directory sites generally use for paid placement.
		$featured_first = 'd.featured DESC, ';

		if ( $has_location ) {
			// Distance always wins over rating/title within each featured group — there's
			// no "how far away" to sort by otherwise.
			$where_values[] = (int) $args['radius_km'];
			$sql           .= ' HAVING ' . implode( ' AND ', $having );
			$sql           .= ' ORDER BY ' . $featured_first . 'distance_km ASC';
		} elseif ( 'rating' === $args['orderby'] ) {
			$sql .= ' ORDER BY ' . $featured_first . 'd.rating_avg IS NULL, d.rating_avg DESC, d.rating_count DESC';
		} elseif ( 'title' === $args['orderby'] ) {
			$sql .= ' ORDER BY ' . $featured_first . 'p.post_title ASC';
		} else {
			$sql .= ' ORDER BY ' . $featured_first . 'p.post_date DESC';
		}

		$per_page = max( 1, (int) $args['per_page'] );
		$offset   = ( max( 1, (int) $args['paged'] ) - 1 ) * $per_page;

		$count_sql = "SELECT COUNT(*) FROM ( {$sql} ) AS counted";
		$total     = (int) $wpdb->get_var( $wpdb->prepare( $count_sql, $where_values ) );

		$sql            .= ' LIMIT %d OFFSET %d';
		$where_values[]  = $per_page;
		$where_values[]  = $offset;

		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $where_values ), ARRAY_A );

		return array(
			'items'        => array_map( array( __CLASS__, 'hydrate_row' ), $rows ?: array() ),
			'total'        => $total,
			'has_location' => $has_location,
		);
	}

	/**
	 * A private-address listing (CD_DB::is_private_address()) still matches/ranks by its real
	 * lat/lng server-side (the WHERE/HAVING clauses above already ran before this), but never
	 * hands the coordinates or exact address to the client — otherwise a visitor could read the
	 * exact position straight out of the page's own JSON even with no marker plotted, which
	 * would defeat the point of marking it private. distance_km is unaffected, since a rounded
	 * "how far away" figure doesn't reveal the address itself.
	 */
	protected static function hydrate_row( array $row ) {
		$private = CD_DB::is_private_address( $row );
		return array(
			'id'          => (int) $row['ID'],
			'title'       => $row['post_title'],
			'excerpt'     => $row['post_excerpt'],
			'permalink'   => get_permalink( $row['ID'] ),
			'thumbnail'   => get_the_post_thumbnail_url( $row['ID'], 'medium' ),
			'lat'         => ( ! $private && isset( $row['lat'] ) ) ? (float) $row['lat'] : null,
			'lng'         => ( ! $private && isset( $row['lng'] ) ) ? (float) $row['lng'] : null,
			'address'     => $private ? CD_DB::public_area_line( $row ) : trim( $row['address_line1'] . ', ' . $row['city'] ),
			'phone'       => $row['phone'] ?? '',
			'distance_km' => isset( $row['distance_km'] ) ? round( (float) $row['distance_km'], 1 ) : null,
			'rating_avg'  => isset( $row['rating_avg'] ) && null !== $row['rating_avg'] ? (float) $row['rating_avg'] : null,
			'rating_count' => (int) ( $row['rating_count'] ?? 0 ),
			'featured'    => ! empty( $row['featured'] ),
			'private_address' => $private,
		);
	}

	public static function render_search_form( $atts ) {
		$atts      = shortcode_atts( array( 'post_type' => '' ), (array) $atts );
		$post_type = $atts['post_type'] && CD_Directory_Types::get( $atts['post_type'] )
			? $atts['post_type']
			: CD_Directory_Types::default_post_type();

		ob_start();
		include CD_PLUGIN_DIR . 'templates/content-search-form.php';
		return ob_get_clean();
	}

	public static function render_listings( $atts ) {
		$atts      = shortcode_atts( array( 'category' => '', 'post_type' => '' ), (array) $atts );
		$post_type = $atts['post_type'] && CD_Directory_Types::get( $atts['post_type'] )
			? $atts['post_type']
			: CD_Directory_Types::default_post_type();

		$args = array(
			'post_type' => sanitize_key( $_GET['cd_post_type'] ?? $post_type ),
			'keyword'   => sanitize_text_field( $_GET['cd_keyword'] ?? '' ),
			// A taxonomy-archive's forced category ($atts) only applies when the
			// search form hasn't already picked a different one via $_GET.
			'category'  => sanitize_text_field( $_GET['cd_category'] ?? $atts['category'] ),
			'lat'       => isset( $_GET['cd_lat'] ) ? (float) $_GET['cd_lat'] : null,
			'lng'       => isset( $_GET['cd_lng'] ) ? (float) $_GET['cd_lng'] : null,
			'radius_km' => isset( $_GET['cd_radius'] ) ? (int) $_GET['cd_radius'] : null,
			'orderby'   => sanitize_text_field( $_GET['cd_orderby'] ?? '' ),
			'paged'     => max( 1, (int) get_query_var( 'paged', 1 ) ),
		);
		$args   = array_filter( $args, static fn( $v ) => null !== $v && '' !== $v );

		$custom_fields = array();
		foreach ( $_GET as $key => $value ) {
			if ( 0 === strpos( $key, 'cd_field_' ) ) {
				$custom_fields[ sanitize_key( substr( $key, strlen( 'cd_field_' ) ) ) ] = sanitize_text_field( wp_unslash( $value ) );
			}
		}
		if ( $custom_fields ) {
			$args['custom_fields'] = $custom_fields;
		}

		$result = self::query( $args );

		ob_start();
		include CD_PLUGIN_DIR . 'templates/content-listings.php';
		return ob_get_clean();
	}
}

<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CD_Search {

	const EARTH_RADIUS_KM = 6371;

	public static function init() {
		add_shortcode( 'cd_search_form', array( __CLASS__, 'render_search_form' ) );
		add_shortcode( 'cd_listings', array( __CLASS__, 'render_listings' ) );
		add_shortcode( 'cd_featured_spotlight', array( __CLASS__, 'render_featured_spotlight' ) );
	}

	/**
	 * @param array $args {
	 *   post_type, keyword, category (one slug, kept for older callers), categories (slugs),
	 *   tags (slugs), badge_ids (term IDs: listings with any of them), ids (post IDs),
	 *   with_photos (bool), min_rating (1-5, only while reviews are on), open_now (bool), lat, lng, radius_km,
	 *   paged, per_page, sort (a CD_Sorting option id; `orderby` is the older name for it),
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
			'radius_km' => CD_Units::to_km( CD_Units::default_radius() ),
			'paged'     => 1,
			'per_page'  => (int) get_option( 'cd_results_per_page', 20 ),
			'sort'      => '',
		);
		$args = wp_parse_args( $args, $defaults );
		if ( '' === (string) $args['sort'] && ! empty( $args['orderby'] ) ) {
			$args['sort'] = $args['orderby'];
		}

		if ( ! CD_Directory_Types::is_registered( $args['post_type'] ) ) {
			$args['post_type'] = CD_Directory_Types::default_post_type();
		}

		$posts_table   = $wpdb->posts;
		$details_table = CD_DB::table_name( $args['post_type'] );

		$select      = "SELECT p.ID, p.post_title, p.post_excerpt, p.post_type, d.*";
		$from        = " FROM {$posts_table} p INNER JOIN {$details_table} d ON d.listing_id = p.ID";
		$where       = array( "p.post_type = %s", "p.post_status = 'publish'" );
		$where_values = array( $args['post_type'] );
		$having      = array();

		$has_location = is_numeric( $args['lat'] ) && is_numeric( $args['lng'] );

		if ( $has_location ) {
			$lat       = (float) $args['lat'];
			$lng       = (float) $args['lng'];
			$radius_km = max( 1, (float) $args['radius_km'] );

			$lat_delta = $radius_km / 111.045;
			$lng_delta = $radius_km / ( 111.045 * max( 0.01, cos( deg2rad( $lat ) ) ) );

			$where[]        = 'd.lat IS NOT NULL AND d.lng IS NOT NULL';
			// A private-address listing is never part of a "near me" / radius search: its distance
			// (and even where it ranks) would give away roughly where it is. It still shows in
			// keyword, category and browse results, which don't use location.
			$where[]        = 'd.private_address = 0';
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

			$having[] = 'distance_km <= %f';
		}

		if ( ! empty( $args['keyword'] ) ) {
			$like            = '%' . $wpdb->esc_like( $args['keyword'] ) . '%';
			$where[]         = '(p.post_title LIKE %s OR p.post_content LIKE %s OR d.city LIKE %s)';
			$where_values[]  = $like;
			$where_values[]  = $like;
			$where_values[]  = $like;
		}

		$categories = array_filter( array_map( 'sanitize_title', (array) ( $args['categories'] ?? array() ) ) );
		if ( ! empty( $args['category'] ) ) {
			$categories[] = sanitize_title( $args['category'] );
		}
		$term_filters = array(
			CD_Directory_Types::category_tax( $args['post_type'] ) => array_unique( $categories ),
			CD_Directory_Types::tag_tax( $args['post_type'] )      => array_unique( array_filter( array_map( 'sanitize_title', (array) ( $args['tags'] ?? array() ) ) ) ),
		);
		// EXISTS rather than a JOIN, so a listing in two of the chosen categories still appears once.
		foreach ( $term_filters as $taxonomy => $slugs ) {
			if ( ! $slugs ) {
				continue;
			}
			$where[]        = "EXISTS (SELECT 1 FROM {$wpdb->term_relationships} tr
				INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
				INNER JOIN {$wpdb->terms} t ON t.term_id = tt.term_id
				WHERE tr.object_id = p.ID AND tt.taxonomy = %s AND t.slug IN (" . implode( ', ', array_fill( 0, count( $slugs ), '%s' ) ) . '))';
			$where_values[] = $taxonomy;
			$where_values   = array_merge( $where_values, array_values( $slugs ) );
		}

		$badge_ids = array_filter( array_map( 'absint', (array) ( $args['badge_ids'] ?? array() ) ) );
		if ( $badge_ids ) {
			$where[]        = "EXISTS (SELECT 1 FROM {$wpdb->term_relationships} btr
				INNER JOIN {$wpdb->term_taxonomy} btt ON btt.term_taxonomy_id = btr.term_taxonomy_id
				WHERE btr.object_id = p.ID AND btt.taxonomy = %s AND btt.term_id IN (" . implode( ', ', $badge_ids ) . '))';
			$where_values[] = CD_Badges::TAXONOMY;
		}

		$ids = array_filter( array_map( 'absint', (array) ( $args['ids'] ?? array() ) ) );
		if ( $ids ) {
			$where[] = 'p.ID IN (' . implode( ', ', $ids ) . ')';
		}

		if ( ! empty( $args['with_photos'] ) ) {
			$where[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm WHERE pm.post_id = p.ID AND pm.meta_key = '_thumbnail_id' AND pm.meta_value NOT IN ('', '0'))";
		}

		// Open now (Phase 47): hours are free text, so CD_Hours works out which listings are open
		// and the query is narrowed to those.
		if ( ! empty( $args['open_now'] ) ) {
			$candidates = $wpdb->get_col( "SELECT listing_id FROM {$details_table}" );
			$open       = CD_Hours::open_now_ids( $args['post_type'], array_map( 'intval', $candidates ) );
			$where[]    = 'p.ID IN (' . ( $open ? implode( ', ', $open ) : '0' ) . ')';
		}

		if ( ! empty( $args['min_rating'] ) && CD_Reviews::ratings_on( $args['post_type'] ) ) {
			$where[]        = 'd.rating_avg >= %f';
			$where_values[] = (float) $args['min_rating'];
		}

		if ( ! empty( $args['custom_fields'] ) && is_array( $args['custom_fields'] ) ) {
			// Only fields this type actually defines, and only ones the admin marked
			// searchable — filters this request's [field_key => value] map down against that
			// list itself (never trusting the request to say what's filterable), so a crafted
			// cd_field_x GET param can't be used to query an arbitrary/non-searchable column.
			// $field_key always comes from our own DB row, never straight from the request, so
			// it's safe to use as a column identifier the way the ALTER TABLE calls already do.
			$exact_match_types = array( 'select', 'radio', 'price_range' );
			foreach ( CD_Custom_Fields::for_type( $args['post_type'] ) as $field ) {
				$key = $field['field_key'];
				if ( empty( $field['is_searchable'] ) || ! in_array( $field['field_type'], CD_Custom_Fields::SEARCHABLE_TYPES, true ) ) {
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

		if ( $has_location ) {
			$where_values[] = max( 1, (float) $args['radius_km'] );
			$sql           .= ' HAVING ' . implode( ' AND ', $having );
		}

		// The type's own sort options (CD_Sorting) decide the order — including whether badge
		// holders come first, which used to be a fixed rule here.
		$keys = CD_Sorting::resolve_keys( $args['post_type'], (string) $args['sort'], $has_location );
		$sql .= ' ORDER BY ' . CD_Sorting::order_by_sql( $keys, $args['post_type'], $has_location );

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
	 * A private-address listing (CD_DB::is_private_address()) never hands its coordinates or
	 * exact address to the client — otherwise a visitor could read the exact position straight out
	 * of the page's own JSON even with no marker plotted. It also never has a distance: location
	 * searches leave it out entirely (see query()), so it only ever reaches here from searches
	 * without a location.
	 */
	protected static function hydrate_row( array $row ) {
		$private = CD_DB::is_private_address( $row );
		return array(
			'id'          => (int) $row['ID'],
			'title'       => $row['post_title'],
			'excerpt'     => $row['post_excerpt'],
			'permalink'   => get_permalink( $row['ID'] ),
			'thumbnail'   => CD_Listing_Page::thumbnail_url( (int) $row['ID'], $row['post_type'] ?? '' ),
			'lat'         => ( ! $private && isset( $row['lat'] ) ) ? (float) $row['lat'] : null,
			'lng'         => ( ! $private && isset( $row['lng'] ) ) ? (float) $row['lng'] : null,
			'address'     => $private ? CD_DB::public_area_line( $row ) : trim( $row['address_line1'] . ', ' . $row['city'] ),
			'phone'       => $row['phone'] ?? '',
			'distance_km' => ! $private && isset( $row['distance_km'] ) ? round( (float) $row['distance_km'], 1 ) : null,
			'rating_avg'  => isset( $row['rating_avg'] ) && null !== $row['rating_avg'] ? (float) $row['rating_avg'] : null,
			'rating_count' => (int) ( $row['rating_count'] ?? 0 ),
			'featured'    => ! empty( $row['featured'] ),
			'post_type'   => $row['post_type'] ?? '',
			'private_address' => $private,
			'hours_status' => CD_Hours::status( $row, $row['post_type'] ?? '' ),
		) + CD_Listing_Card::category_data( (int) $row['ID'], $row['post_type'] ?? '' ) + CD_Listing_Card::field_data( $row['post_type'] ?? '', $row );
	}

	/**
	 * [cd_search_form] — see CD_Listing_Display::schema( 'search' ) for its settings (which boxes
	 * show, placeholders, default radius, button text). With no settings it looks as before.
	 */
	public static function render_search_form( $atts ) {
		$s         = CD_Listing_Display::normalize( (array) $atts, 'search' );
		$post_type = $s['post_type'] && CD_Directory_Types::get( $s['post_type'] )
			? $s['post_type']
			: CD_Directory_Types::default_post_type();

		ob_start();
		include CD_PLUGIN_DIR . 'templates/content-search-form.php';
		return ob_get_clean();
	}

	/**
	 * [cd_listings] — see CD_Listing_Display::schema() for every attribute. Kept here as the
	 * public entry point the blocks, Divi module and archive template already call.
	 */
	public static function render_listings( $atts ) {
		return CD_Listing_Display::render_listings( (array) $atts );
	}

	/**
	 * The Spotlight's seed when a caller doesn't pass one: today's UTC date, so the order holds
	 * for a whole day (how it always worked before the reshuffle setting existed).
	 */
	public static function badge_rand_seed() {
		return (int) gmdate( 'Ymd' );
	}

	/**
	 * Post IDs currently carrying any of the given cd_listing_badge terms, across every
	 * directory type at once by default (badges, like packages, aren't scoped to one type — see
	 * CD_Badges::register_taxonomy()) or narrowed to one via $post_type. A raw query rather than
	 * WP_Query because WP_Query's 'orderby' => 'rand' has no way to pass a seed, and the seed is
	 * the point: RAND(seed) gives the same shuffle for the same seed, so every visitor sees the
	 * same order until the Spotlight's reshuffle time (CD_Listing_Display::reshuffle_seed()).
	 *
	 * @param int[] $badge_term_ids
	 * @param int   $seed Defaults to today's date, as before Phase 45.
	 * @return int[] Post IDs, in the period's stable random order.
	 */
	public static function featured_spotlight_ids( array $badge_term_ids, $count, $post_type = '', $seed = null ) {
		if ( ! $badge_term_ids ) {
			return array();
		}

		$post_types = $post_type && CD_Directory_Types::is_registered( $post_type )
			? array( $post_type )
			: wp_list_pluck( CD_Directory_Types::all( false ), 'post_type' );
		if ( ! $post_types ) {
			return array();
		}

		global $wpdb;
		$post_type_placeholders = implode( ', ', array_fill( 0, count( $post_types ), '%s' ) );
		$term_id_placeholders   = implode( ', ', array_fill( 0, count( $badge_term_ids ), '%d' ) );

		$sql = "SELECT DISTINCT p.ID FROM {$wpdb->posts} p
			INNER JOIN {$wpdb->term_relationships} tr ON tr.object_id = p.ID
			INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
			WHERE p.post_type IN ({$post_type_placeholders})
			AND p.post_status = 'publish'
			AND tt.taxonomy = %s
			AND tt.term_id IN ({$term_id_placeholders})
			ORDER BY RAND(%d)
			LIMIT %d";

		$values = array_merge(
			$post_types,
			array( CD_Badges::TAXONOMY ),
			array_map( 'absint', $badge_term_ids ),
			array( null === $seed ? self::badge_rand_seed() : (int) $seed, max( 1, (int) $count ) )
		);

		return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( $sql, $values ) ) );
	}

	/**
	 * [cd_featured_spotlight] — a showcase of listings holding the chosen badges (Featured when
	 * none are chosen), reshuffled on the schedule set on it. See CD_Listing_Display::schema().
	 * Renders nothing at all when nothing qualifies, rather than an empty wrapper.
	 */
	public static function render_featured_spotlight( $atts ) {
		return CD_Listing_Display::render_spotlight( (array) $atts );
	}
}

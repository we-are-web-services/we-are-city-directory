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
		} elseif ( 'random' === $args['orderby'] ) {
			// Plain RAND() — a fresh order on every call, including across pagination (a listing
			// can repeat or be skipped between pages at this data scale). Accepted, not worth
			// engineering around with a seeded/cached order the way the featured-spotlight block
			// deliberately does (see CD_Search::badge_rand_seed()) — that caching exists so a paid
			// placement stays visible for a real window, which doesn't apply to a visitor's own
			// one-off "surprise me" sort here.
			$sql .= ' ORDER BY ' . $featured_first . 'RAND()';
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
			'thumbnail'   => get_the_post_thumbnail_url( $row['ID'], 'medium' ),
			'lat'         => ( ! $private && isset( $row['lat'] ) ) ? (float) $row['lat'] : null,
			'lng'         => ( ! $private && isset( $row['lng'] ) ) ? (float) $row['lng'] : null,
			'address'     => $private ? CD_DB::public_area_line( $row ) : trim( $row['address_line1'] . ', ' . $row['city'] ),
			'phone'       => $row['phone'] ?? '',
			'distance_km' => ! $private && isset( $row['distance_km'] ) ? round( (float) $row['distance_km'], 1 ) : null,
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
		$atts      = shortcode_atts( array( 'category' => '', 'post_type' => '', 'orderby' => '' ), (array) $atts );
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
			// Same "$_GET wins if present, otherwise fall back to this display's own configured
			// value" precedence as category above — a paired [cd_search_form]'s Sort dropdown
			// (or a hand-typed ?cd_orderby=) still always overrides this shortcode/block/module's
			// own default, it just no longer has to be the *only* way to set one.
			'orderby'   => sanitize_text_field( $_GET['cd_orderby'] ?? $atts['orderby'] ),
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

	/**
	 * A stable-for-a-day random seed. MySQL's RAND(seed) reproduces the same shuffle order for
	 * the same seed, so a paid "boost" badge placement holds a consistent position across every
	 * page load for a full day (never reshuffling out from under a visitor mid-browse) while
	 * still rotating fairly among every boosted listing once the day changes — the real window
	 * the 'random' orderby branch above deliberately doesn't need, since that's a one-off visitor
	 * sort with nothing riding on it staying put.
	 */
	public static function badge_rand_seed() {
		return (int) gmdate( 'Ymd' );
	}

	/**
	 * Post IDs currently carrying any of the given cd_listing_badge terms, across every
	 * directory type at once by default (badges, like packages, aren't scoped to one type — see
	 * CD_Badges::register_taxonomy()) or narrowed to one via $post_type. A raw query rather than
	 * WP_Query, for the same reason query() above is raw SQL: WP_Query's 'orderby' => 'rand' has
	 * no way to pass a seed, and badge_rand_seed()'s whole point is a reproducible shuffle.
	 *
	 * @param int[] $badge_term_ids
	 * @return int[] Post IDs, in the day's stable random order.
	 */
	public static function featured_spotlight_ids( array $badge_term_ids, $count, $post_type = '' ) {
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
			array( self::badge_rand_seed(), max( 1, (int) $count ) )
		);

		return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( $sql, $values ) ) );
	}

	/**
	 * [cd_featured_spotlight badge="" count="6" post_type=""] — a rotating showcase of whichever
	 * listings currently hold a "boost to top" badge (CD_Badges), the same badges that already
	 * float a listing to the top of search results and mark it "Featured" on its card
	 * (CD_Listing_Card/listing-card.php already renders that badge purely off the item's cached
	 * `featured` column, so nothing extra is needed here for it to show). `badge` restricts this
	 * to one specific badge by slug instead of every boost-flagged one; `post_type` restricts to
	 * one directory type instead of spanning all of them. Renders nothing at all — matching this
	 * plugin's existing convention for an empty/misconfigured shortcode result (e.g.
	 * render_listings() with no registered post type) — rather than an empty wrapper div, if no
	 * badge resolves or nothing currently qualifies.
	 */
	public static function render_featured_spotlight( $atts ) {
		$atts = shortcode_atts(
			array(
				'badge'     => '',
				'count'     => 6,
				'post_type' => '',
			),
			(array) $atts,
			'cd_featured_spotlight'
		);

		if ( $atts['badge'] ) {
			$term           = get_term_by( 'slug', sanitize_title( $atts['badge'] ), CD_Badges::TAXONOMY );
			$badge_term_ids = $term ? array( (int) $term->term_id ) : array();
		} else {
			$badge_term_ids = CD_Badges::boost_term_ids();
		}
		if ( ! $badge_term_ids ) {
			return '';
		}

		$post_type = $atts['post_type'] && CD_Directory_Types::is_registered( $atts['post_type'] ) ? $atts['post_type'] : '';
		$post_ids  = self::featured_spotlight_ids( $badge_term_ids, (int) $atts['count'], $post_type );
		if ( ! $post_ids ) {
			return '';
		}

		ob_start();
		include CD_PLUGIN_DIR . 'templates/content-featured-spotlight.php';
		return ob_get_clean();
	}
}

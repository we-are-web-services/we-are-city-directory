<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Map, Categories and Tags displays (Phase 46): [cd_map], [cd_categories] and [cd_tags],
 * with their blocks and Divi modules. Their settings live in CD_Listing_Display::schema() like
 * every other display, so the editors treat them the same way.
 */
class CD_Widgets {

	public static function init() {
		add_shortcode( 'cd_map', array( __CLASS__, 'render_map' ) );
		add_shortcode( 'cd_categories', array( __CLASS__, 'render_categories' ) );
		add_shortcode( 'cd_tags', array( __CLASS__, 'render_tags' ) );
		add_shortcode( 'cd_recently_viewed', array( __CLASS__, 'render_recent' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
		add_action( 'wp_footer', array( __CLASS__, 'output_current_listing' ) );
	}

	/* ------------------------------------------------------------------ *
	 * [cd_recently_viewed]
	 * ------------------------------------------------------------------ */

	/**
	 * The listings this visitor looked at most recently (Phase 49). Which ones is kept only in the
	 * visitor's own browser (localStorage, written on each listing page by
	 * city-directory-listings.js) — nothing is stored on the server. The block prints an empty,
	 * hidden shell; the script asks the /recent route for those cards and shows the shell only
	 * when there's something to show.
	 */
	public static function render_recent( $atts ) {
		$s = CD_Listing_Display::normalize( (array) $atts, 'recent' );
		return sprintf(
			'<section class="cd-recently-viewed" data-cd-recent="%s" hidden>%s<div data-cd-recent-items></div></section>',
			esc_attr( wp_json_encode( $s ) ),
			'' !== $s['heading'] ? '<h2 class="cd-recently-viewed-heading">' . esc_html( $s['heading'] ) . '</h2>' : ''
		);
	}

	/** Tells the script which listing this page is, so it can be added to the visitor's history. */
	public static function output_current_listing() {
		$post = is_singular() ? CD_Dynamic_Tags::current_listing() : null;
		if ( ! $post || 'publish' !== $post->post_status ) {
			return;
		}
		printf( '<script>window.cdCurrentListing=%s;</script>' . "\n", wp_json_encode( array( 'id' => $post->ID, 'type' => $post->post_type ) ) );
	}

	public static function register_routes() {
		register_rest_route(
			'city-directory/v1',
			'/recent',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => array( __CLASS__, 'rest_recent' ),
				'args'                => array(
					'ids'  => array( 'type' => 'string', 'required' => true ),
					'atts' => array( 'type' => 'string' ),
				),
			)
		);
		register_rest_route(
			'city-directory/v1',
			'/featured',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => array( __CLASS__, 'rest_featured' ),
				'args'                => array(
					'atts' => array( 'type' => 'string' ),
					'slot' => array( 'type' => 'integer' ),
				),
			)
		);
	}

	/**
	 * The Featured Listing block's current listing (Phase 56), for a page that was served from a
	 * cache after its slot ended (js/city-directory-featured.js). The answer only changes from one
	 * slot to the next, and the script puts the slot in the address, so it may be cached until
	 * the slot ends: every visitor in the same slot gets the same, correct answer.
	 */
	public static function rest_featured( WP_REST_Request $request ) {
		$atts = json_decode( (string) $request->get_param( 'atts' ), true );
		$s    = CD_Listing_Display::normalize( is_array( $atts ) ? $atts : array(), 'spotlight' );
		$pick = CD_Listing_Display::featured_pick( $s );
		$t    = CD_Listing_Display::featured_timing( $s );
		$left = max( 1, $t['len'] - ( ( time() + $t['tz'] - $t['shift'] ) % $t['len'] ) );
		$response = rest_ensure_response(
			array(
				'slot' => $pick ? $pick['slot'] : CD_Listing_Display::featured_slot( $s ),
				'id'   => $pick ? $pick['id'] : 0,
				'html' => $pick ? CD_Listing_Display::featured_item_html( $pick['id'], $s ) : '',
			)
		);
		// Cacheable until the slot ends (at most 10 minutes, so a badge change shows up soon).
		$response->header( 'Cache-Control', 'public, max-age=' . min( $left, 600 ) );
		return $response;
	}

	/** Cards for the given listing IDs, in that order — published listings only. */
	public static function rest_recent( WP_REST_Request $request ) {
		$atts = json_decode( (string) $request->get_param( 'atts' ), true );
		$s    = CD_Listing_Display::normalize( is_array( $atts ) ? $atts : array(), 'recent' );
		$ids  = array_slice( array_unique( array_filter( array_map( 'absint', explode( ',', (string) $request->get_param( 'ids' ) ) ) ) ), 0, 30 );
		$count = max( 1, min( 20, (int) ( $s['count'] ?: 4 ) ) );
		$types = wp_list_pluck( CD_Directory_Types::all( true ), 'post_type' );
		$items = array();
		foreach ( $ids as $id ) {
			$post = get_post( $id );
			if ( ! $post || 'publish' !== $post->post_status || ! in_array( $post->post_type, $types, true ) || ( $s['post_type'] && $post->post_type !== $s['post_type'] ) ) {
				continue;
			}
			$item = CD_Listing_Card::item_from_post( $id );
			if ( $item ) {
				$items[] = $item;
			}
			if ( count( $items ) >= $count ) {
				break;
			}
		}
		if ( ! $items ) {
			return rest_ensure_response( array( 'html' => '' ) );
		}
		$display = CD_Listing_Display::display_vars( $s, 'recent' );
		ob_start();
		include CD_PLUGIN_DIR . 'templates/listing-items.php';
		return rest_ensure_response( array( 'html' => ob_get_clean() ) );
	}

	protected static function list_value( $value ) {
		return array_values( array_filter( explode( ',', (string) $value ) ) );
	}

	/* ------------------------------------------------------------------ *
	 * [cd_map]
	 * ------------------------------------------------------------------ */

	/**
	 * A map of one or more types' listings. Visitors can switch each type on and off, and filter
	 * by category, without reloading (city-directory-map.js hides and shows markers). Private-
	 * address listings never reach the map: CD_Search::hydrate_row() already strips their
	 * coordinates, and markers without coordinates are skipped.
	 */
	public static function render_map( $atts ) {
		$s     = CD_Listing_Display::normalize( (array) $atts, 'map' );
		$types = array_values( array_filter( self::list_value( $s['post_types'] ), array( 'CD_Directory_Types', 'is_registered' ) ) );
		if ( ! $types ) {
			$types = array( CD_Directory_Types::default_post_type() );
		}

		$search     = 'yes' === $s['follow_search'];
		$categories = self::list_value( $s['categories'] );
		if ( $search && ! empty( $_GET['cd_post_type'] ) && in_array( sanitize_key( $_GET['cd_post_type'] ), $types, true ) ) {
			$types = array( sanitize_key( $_GET['cd_post_type'] ) );
		}
		if ( $search && ! empty( $_GET['cd_category'] ) ) {
			$categories = array( sanitize_title( wp_unslash( $_GET['cd_category'] ) ) );
		}

		$limit = max( 1, (int) ( $s['limit'] ?: 500 ) );
		$items = array();
		$type_labels = array();
		foreach ( $types as $post_type ) {
			$type                      = CD_Directory_Types::get( $post_type );
			$type_labels[ $post_type ] = $type['name_plural'];

			$args = array(
				'post_type' => $post_type,
				'per_page'  => $limit,
				'paged'     => 1,
			);
			// A chosen category only narrows the types that have it; the others show in full.
			$own = self::type_category_slugs( $post_type, $categories );
			if ( $own ) {
				$args['categories'] = $own;
			}
			if ( $search ) {
				$args['keyword']  = sanitize_text_field( wp_unslash( $_GET['cd_keyword'] ?? '' ) );
				$args['open_now'] = ! empty( $_GET['cd_open_now'] );
				if ( isset( $_GET['cd_lat'], $_GET['cd_lng'] ) && '' !== $_GET['cd_lat'] && '' !== $_GET['cd_lng'] ) {
					$args['lat'] = (float) $_GET['cd_lat'];
					$args['lng'] = (float) $_GET['cd_lng'];
					if ( ! empty( $_GET['cd_radius'] ) ) {
						$args['radius_km'] = CD_Units::to_km( (float) $_GET['cd_radius'] );
					}
				}
			}
			$result = CD_Search::query( array_filter( $args, static fn( $v ) => '' !== $v ) );
			foreach ( $result['items'] as $item ) {
				if ( null === $item['lat'] ) {
					continue;
				}
				$items[] = self::marker_item( $item, $post_type );
			}
		}

		$category_choices = array();
		foreach ( $items as $item ) {
			foreach ( $item['cats'] as $slug => $name ) {
				$category_choices[ $slug ] = $name;
			}
		}
		asort( $category_choices );

		$options = array(
			'zoom'        => '' !== $s['zoom'] ? max( 1, min( 20, (int) $s['zoom'] ) ) : null,
			'scrollwheel' => 'yes' === $s['scrollwheel'],
			'cluster'     => 'yes' === $s['cluster'],
		);

		ob_start();
		include CD_PLUGIN_DIR . 'templates/content-map.php';
		return ob_get_clean();
	}

	/** Which of $slugs are categories of this type. */
	protected static function type_category_slugs( $post_type, array $slugs ) {
		if ( ! $slugs ) {
			return array();
		}
		$own = array();
		foreach ( $slugs as $slug ) {
			if ( term_exists( $slug, CD_Directory_Types::category_tax( $post_type ) ) ) {
				$own[] = $slug;
			}
		}
		return $own;
	}

	/** Only what a marker and its pop-up need. */
	protected static function marker_item( array $item, $post_type ) {
		$cats  = array();
		$terms = get_the_terms( $item['id'], CD_Directory_Types::category_tax( $post_type ) );
		if ( $terms && ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$cats[ $term->slug ] = $term->name;
			}
		}
		return array(
			'id'        => $item['id'],
			'title'     => $item['title'],
			'permalink' => $item['permalink'],
			'lat'       => $item['lat'],
			'lng'       => $item['lng'],
			'address'   => $item['address'],
			'thumbnail' => $item['thumbnail'],
			'post_type' => $post_type,
			'cats'      => $cats,
			'marker'    => self::marker_look( $item['category'] ?? null ),
			'popup_fields' => $item['popup_fields'] ?? array(),
		);
	}

	/** A marker's look from its first category: image, else a pin in the category's color. */
	public static function marker_look( $category ) {
		if ( ! $category ) {
			return null;
		}
		if ( $category['image'] ) {
			return array( 'image' => $category['image'] );
		}
		// The icon goes along too (Phase 110): with the icon pin style the pin is drawn from the type's color,
		// or this category's own color, and this icon.
		$look = array();
		if ( $category['color'] ) {
			$look['color'] = $category['color'];
		}
		if ( ! empty( $category['icon'] ) ) {
			$look['icon'] = $category['icon'];
		}
		return $look ? $look : null;
	}

	/* ------------------------------------------------------------------ *
	 * [cd_categories]
	 * ------------------------------------------------------------------ */

	public static function render_categories( $atts ) {
		$s         = CD_Listing_Display::normalize( (array) $atts, 'categories' );
		$post_type = $s['post_type'] && CD_Directory_Types::is_registered( $s['post_type'] ) ? $s['post_type'] : CD_Directory_Types::default_post_type();
		$args      = array(
			'taxonomy'   => CD_Directory_Types::category_tax( $post_type ),
			'hide_empty' => 'yes' === $s['hide_empty'],
			'orderby'    => 'count' === $s['orderby'] ? 'count' : 'name',
			'order'      => 'count' === $s['orderby'] ? 'DESC' : 'ASC',
		);
		if ( 'yes' === $s['top_level'] ) {
			$args['parent'] = 0;
		}
		if ( '' !== $s['limit'] ) {
			$args['number'] = max( 1, (int) $s['limit'] );
		}
		$terms = get_terms( $args );
		if ( is_wp_error( $terms ) || ! $terms ) {
			return '';
		}
		ob_start();
		include CD_PLUGIN_DIR . 'templates/content-categories.php';
		return ob_get_clean();
	}

	/* ------------------------------------------------------------------ *
	 * [cd_tags]
	 * ------------------------------------------------------------------ */

	public static function render_tags( $atts ) {
		$s         = CD_Listing_Display::normalize( (array) $atts, 'tags' );
		$post_type = $s['post_type'] && CD_Directory_Types::is_registered( $s['post_type'] ) ? $s['post_type'] : CD_Directory_Types::default_post_type();
		$terms     = get_terms(
			array(
				'taxonomy'   => CD_Directory_Types::tag_tax( $post_type ),
				'hide_empty' => 'yes' === $s['hide_empty'],
				'orderby'    => 'count' === $s['orderby'] ? 'count' : 'name',
				'order'      => 'count' === $s['orderby'] ? 'DESC' : 'ASC',
				'number'     => max( 1, (int) ( $s['limit'] ?: 30 ) ),
			)
		);
		if ( is_wp_error( $terms ) || ! $terms ) {
			return '';
		}
		if ( 'count' !== $s['orderby'] ) {
			usort( $terms, static fn( $a, $b ) => strcasecmp( $a->name, $b->name ) );
		}
		$counts = wp_list_pluck( $terms, 'count' );
		$min    = min( $counts );
		$max    = max( $counts );
		ob_start();
		include CD_PLUGIN_DIR . 'templates/content-tags.php';
		return ob_get_clean();
	}
}

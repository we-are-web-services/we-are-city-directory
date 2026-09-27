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
		if ( $category['color'] ) {
			return array( 'color' => $category['color'] );
		}
		return null;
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

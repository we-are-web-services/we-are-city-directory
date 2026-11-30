<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one place a listing's card markup is built — search results, the archive grid, and
 * Linked Listings all render through here so a design change only has to happen once.
 */
class CD_Listing_Card {

	/**
	 * Builds the same shaped array CD_Search::hydrate_row() produces, from just a post ID —
	 * used anywhere a listing needs a card rendered outside of a search result row (Linked
	 * Listings today).
	 */
	public static function item_from_post( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return null;
		}
		$details = CD_DB::get_details( $post_id, $post->post_type );
		$private = CD_DB::is_private_address( $details );
		return array(
			'id'           => $post->ID,
			'title'        => $post->post_title,
			'excerpt'      => $post->post_excerpt,
			'permalink'    => get_permalink( $post->ID ),
			'thumbnail'    => CD_Listing_Page::thumbnail_url( $post->ID, $post->post_type ),
			'lat'          => ( ! $private && isset( $details['lat'] ) ) ? (float) $details['lat'] : null,
			'lng'          => ( ! $private && isset( $details['lng'] ) ) ? (float) $details['lng'] : null,
			'address'      => $private ? CD_DB::public_area_line( $details ) : implode( ', ', array_filter( array( trim( (string) ( $details['address_line1'] ?? '' ) ), trim( (string) ( $details['city'] ?? '' ) ) ) ) ),
			'phone'        => $details['phone'] ?? '',
			'distance_km'  => null,
			'rating_avg'   => isset( $details['rating_avg'] ) && null !== $details['rating_avg'] ? (float) $details['rating_avg'] : null,
			'rating_count' => (int) ( $details['rating_count'] ?? 0 ),
			'featured'     => ! empty( $details['featured'] ),
			'post_type'    => $post->post_type,
			'private_address' => $private,
			'hours_status' => CD_Hours::status( $details, $post->post_type ),
			'event_when'   => isset( $details['event_start'] ) ? CD_Events::card_when( $details ) : '',
		) + self::field_data( $post->post_type, $details ) + self::category_data( $post->ID, $post->post_type );
	}

	/**
	 * Custom fields set to show on cards or in the map pop-up (Phase 50, each field's "More
	 * options"), with their values already formatted. Pop-up values are plain text, since they
	 * travel in the map's JSON.
	 *
	 * @return array{card_fields: array, popup_fields: string[]}
	 */
	public static function field_data( $post_type, array $details ) {
		static $by_type = array();
		if ( ! isset( $by_type[ $post_type ] ) ) {
			$by_type[ $post_type ] = array_values(
				array_filter(
					CD_Custom_Fields::for_type( $post_type ),
					static fn( $f ) => CD_Custom_Fields::setting( $f, 'show_card' ) || CD_Custom_Fields::setting( $f, 'show_map' )
				)
			);
		}
		$card  = array();
		$popup = array();
		foreach ( $by_type[ $post_type ] as $field ) {
			if ( 'fieldset' === $field['field_type'] || ! CD_Custom_Fields::condition_met( $field, $details ) ) {
				continue;
			}
			$display = CD_Custom_Fields::display_value( $field, $details[ $field['field_key'] ] ?? '' );
			if ( '' === $display ) {
				continue;
			}
			if ( CD_Custom_Fields::setting( $field, 'show_card' ) ) {
				$card[] = array(
					'key'   => $field['field_key'],
					'label' => $field['label'],
					'icon'  => CD_Custom_Fields::setting( $field, 'icon' ),
					'html'  => CD_Custom_Fields::kses_display( $display ),
				);
			}
			if ( CD_Custom_Fields::setting( $field, 'show_map' ) ) {
				$popup[] = $field['label'] . ': ' . trim( wp_strip_all_tags( $display ) );
			}
		}
		return array( 'card_fields' => $card, 'popup_fields' => $popup );
	}

	/**
	 * A listing's categories for its card and map marker: the first one with its icon, color and
	 * image (CD_Category_Meta), and every slug for the map's category filter.
	 */
	public static function category_data( $post_id, $post_type ) {
		$slugs = wp_get_post_terms( $post_id, CD_Directory_Types::category_tax( $post_type ), array( 'fields' => 'slugs' ) );
		return array(
			'category'       => CD_Category_Meta::primary_category( $post_id, $post_type ),
			'category_slugs' => is_wp_error( $slugs ) ? array() : $slugs,
		);
	}

	/**
	 * Google Maps directions to a listing (Phase 47), or '' for a private-address listing or one
	 * without coordinates — directions would give its location away.
	 */
	public static function directions_url( $lat, $lng ) {
		if ( null === $lat || null === $lng || '' === $lat || '' === $lng ) {
			return '';
		}
		return add_query_arg( array( 'api' => 1, 'destination' => (float) $lat . ',' . (float) $lng ), 'https://www.google.com/maps/dir/' );
	}

	public static function render( $post_id, array $card = array() ) {
		$item = self::item_from_post( $post_id );
		if ( ! $item ) {
			return '';
		}
		return self::render_item( $item, $card );
	}

	/**
	 * Which parts of the card show. The defaults are the card as it looked before Phase 45,
	 * which Linked Listings still uses; the listings display passes its own card settings.
	 */
	public static function card_defaults() {
		return array(
			'show_image'     => true,
			'show_badges'    => true,
			'show_rating'    => CD_Reviews::enabled(),
			'show_address'   => true,
			'show_distance'  => true,
			'show_excerpt'   => false,
			'excerpt_length' => 20,
			'read_more'      => '',
			'show_category'  => false,
			'show_hours'     => true,
			'show_favourite' => true,
			'show_directions' => false,
			'show_map_link'  => false,
		);
	}

	public static function render_item( array $item, array $card = array() ) {
		$card = array_merge( self::card_defaults(), $card );
		ob_start();
		include CD_PLUGIN_DIR . 'templates/listing-card.php';
		return ob_get_clean();
	}
}

<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shortcodes usable inside a custom detail page (see CD_Custom_Pages) — each one renders a
 * piece of "whichever listing is actually being viewed," a concept that doesn't exist for a
 * plain WordPress Page on its own. CD_Custom_Pages stashes the real listing here via
 * set_current_listing() before swapping the main query to render the chosen wrapper Page, so
 * these tags keep working even though the global $post/queried object now points at that Page,
 * not the listing.
 */
class CD_Dynamic_Tags {

	protected static $current_listing = null;

	public static function init() {
		add_shortcode( 'cd_listing_title', array( __CLASS__, 'tag_title' ) );
		add_shortcode( 'cd_archive_title', array( __CLASS__, 'tag_archive_title' ) );
		add_shortcode( 'cd_listing_content', array( __CLASS__, 'tag_content' ) );
		add_shortcode( 'cd_listing_image', array( __CLASS__, 'tag_image' ) );
		add_shortcode( 'cd_listing_address', array( __CLASS__, 'tag_address' ) );
		add_shortcode( 'cd_listing_map', array( __CLASS__, 'tag_map' ) );
		add_shortcode( 'cd_listing_categories', array( __CLASS__, 'tag_categories' ) );
		add_shortcode( 'cd_listing_rating', array( __CLASS__, 'tag_rating' ) );
		add_shortcode( 'cd_listing_reviews', array( __CLASS__, 'tag_reviews' ) );
		add_shortcode( 'cd_listing_field', array( __CLASS__, 'tag_field' ) );
		add_shortcode( 'cd_listing_fields', array( __CLASS__, 'tag_fields' ) );
		add_shortcode( 'cd_listing_claim', array( __CLASS__, 'tag_claim' ) );
		add_shortcode( 'cd_listing_contact', array( __CLASS__, 'tag_contact' ) );
		add_shortcode( 'cd_listing_event_details', array( __CLASS__, 'tag_event_details' ) );
		add_shortcode( 'cd_listing_linked', array( __CLASS__, 'tag_linked' ) );
		add_shortcode( 'cd_listing_badges', array( __CLASS__, 'tag_badges' ) );
		add_shortcode( 'cd_listing_hours', array( __CLASS__, 'tag_hours' ) );
		add_shortcode( 'cd_listing_directions', array( __CLASS__, 'tag_directions' ) );
		add_shortcode( 'cd_listing_report', array( __CLASS__, 'tag_report' ) );
		add_shortcode( 'cd_listing_favourite', array( __CLASS__, 'tag_favourite' ) );
	}

	/**
	 * Every piece of listing data the Listing Data block and the Divi Listing Field module can
	 * show, as [cd_listing_{tag}] tag => label. Gallery, Next / Previous and Features come from
	 * CD_Listing_Page; the rest are this class's own.
	 */
	public static function tag_choices() {
		return array(
			'title'         => __( 'Title', 'city-directory' ),
			'content'       => __( 'Description', 'city-directory' ),
			'image'         => __( 'Featured Image', 'city-directory' ),
			'address'       => __( 'Address', 'city-directory' ),
			'map'           => __( 'Map', 'city-directory' ),
			'categories'    => __( 'Categories', 'city-directory' ),
			'rating'        => __( 'Rating', 'city-directory' ),
			'reviews'       => __( 'Reviews', 'city-directory' ),
			'field'         => __( 'One Custom Field', 'city-directory' ),
			'fields'        => __( 'All Custom Fields', 'city-directory' ),
			'claim'         => __( 'Claim This Listing', 'city-directory' ),
			'contact'       => __( 'Contact Form', 'city-directory' ),
			'event_details' => __( 'Event Details', 'city-directory' ),
			'linked'        => __( 'Linked Listings', 'city-directory' ),
			'badges'        => __( 'Badges', 'city-directory' ),
			'hours'         => __( 'Hours (Open now)', 'city-directory' ),
			'directions'    => __( 'Get Directions', 'city-directory' ),
			'report'        => __( 'Report This Listing', 'city-directory' ),
			'favourite'     => __( 'Favourite (thumbs-up)', 'city-directory' ),
			'gallery'       => __( 'Photos (slider or grid)', 'city-directory' ),
			'next_prev'     => __( 'Next / Previous Listing', 'city-directory' ),
			'features'      => __( 'Features (ticked boxes and tags)', 'city-directory' ),
		);
	}

	/**
	 * One piece of the current listing's data, through its [cd_listing_{tag}] shortcode — shared
	 * by the Listing Data block and the Divi Listing Field module so they can't drift apart.
	 * Only the setting that belongs to the chosen tag is passed on.
	 *
	 * @param string $tag  A key of tag_choices(); anything else shows the title.
	 * @param array  $opts size, key, exclude, post_type, same_category (bool), source, fields.
	 */
	public static function render_tag( $tag, array $opts = array() ) {
		$tag  = array_key_exists( $tag, self::tag_choices() ) ? $tag : 'title';
		$atts = array();
		if ( 'image' === $tag && ! empty( $opts['size'] ) ) {
			$atts['size'] = $opts['size'];
		} elseif ( 'field' === $tag && ! empty( $opts['key'] ) ) {
			$atts['key'] = $opts['key'];
		} elseif ( 'fields' === $tag && ! empty( $opts['exclude'] ) ) {
			$atts['exclude'] = $opts['exclude'];
		} elseif ( 'linked' === $tag && ! empty( $opts['post_type'] ) ) {
			$atts['post_type'] = $opts['post_type'];
		} elseif ( 'next_prev' === $tag && ! empty( $opts['same_category'] ) ) {
			$atts['same_category'] = 'yes';
		} elseif ( 'features' === $tag ) {
			$atts['source'] = ! empty( $opts['source'] ) ? $opts['source'] : 'all';
			if ( ! empty( $opts['fields'] ) ) {
				$atts['fields'] = $opts['fields'];
			}
		}

		$shortcode = '[cd_listing_' . $tag;
		foreach ( $atts as $name => $value ) {
			$shortcode .= ' ' . $name . '="' . esc_attr( $value ) . '"';
		}
		return do_shortcode( $shortcode . ']' );
	}

	public static function set_current_listing( $post ) {
		self::$current_listing = $post;
	}

	/**
	 * Falls back to the real global $post only when it's genuinely one of our directory
	 * types — so a tag pasted onto some unrelated page renders blank instead of showing
	 * whatever post happens to be current.
	 */
	public static function current_listing() {
		if ( self::$current_listing ) {
			return self::$current_listing;
		}
		global $post;
		if ( $post instanceof WP_Post && CD_Directory_Types::is_registered( $post->post_type ) ) {
			return $post;
		}
		return null;
	}

	/** The listing's badges, as styled on each badge (Phase 47). */
	public static function tag_badges() {
		$listing = self::current_listing();
		if ( ! $listing ) {
			return '';
		}
		$html = '';
		foreach ( CD_Badges::for_listing( $listing->ID ) as $term ) {
			$html .= CD_Badge_Display::badge_html( $term, 'page' );
		}
		return $html ? '<div class="cd-listing-badges">' . $html . '</div>' : '';
	}

	/** "Open now / Closed now" plus the week's hours, or the Temporarily Closed notice (Phase 47). */
	public static function tag_hours() {
		$listing = self::current_listing();
		if ( ! $listing ) {
			return '';
		}
		$details = CD_DB::get_details( $listing->ID, $listing->post_type );
		$status  = CD_Hours::status( $details, $listing->post_type );
		$html    = $status ? '<p class="cd-hours-status cd-hours-' . esc_attr( str_replace( '_', '-', $status['state'] ) ) . '">' . esc_html( $status['label'] ) . '</p>' : '';
		$key     = CD_Hours::hours_field_key( $listing->post_type );
		if ( $key && ! CD_Hours::is_temporarily_closed( $details ) ) {
			foreach ( CD_Custom_Fields::for_type( $listing->post_type ) as $field ) {
				if ( $field['field_key'] === $key ) {
					$html .= CD_Custom_Fields::display_value( $field, $details[ $key ] ?? '' );
				}
			}
		}
		return $html;
	}

	/** A "Get Directions" link; nothing for a private address (Phase 47). */
	public static function tag_directions() {
		$listing = self::current_listing();
		if ( ! $listing ) {
			return '';
		}
		$details = CD_DB::get_details( $listing->ID, $listing->post_type );
		if ( CD_DB::is_private_address( $details ) ) {
			return '';
		}
		$url = CD_Listing_Card::directions_url( $details['lat'] ?? null, $details['lng'] ?? null );
		return $url ? '<p class="cd-get-directions"><a class="cd-button" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html__( 'Get Directions', 'city-directory' ) . '</a></p>' : '';
	}

	/** The thumbs-up button for the current listing (Phase 62); nothing when favourites are off. */
	public static function tag_favourite() {
		$listing = self::current_listing();
		return $listing ? CD_Favourites::button_html( $listing->ID, $listing->post_type, 'cd-favourite-single' ) : '';
	}

	/** "Report this listing" (Phase 49). */
	public static function tag_report() {
		$listing = self::current_listing();
		return $listing ? CD_Reports::render_box( $listing ) : '';
	}

	/**
	 * The name of the archive being viewed: the category or tag when on one, otherwise the type's
	 * plural name ("Places", "Stories"). Lets one shared archive Page title itself for every type.
	 */
	public static function tag_archive_title() {
		$context = CD_Listing_Display::page_context();
		if ( ! $context['post_type'] ) {
			return '';
		}
		$taxonomy = $context['category'] ? CD_Directory_Types::category_tax( $context['post_type'] ) : ( $context['tag'] ? CD_Directory_Types::tag_tax( $context['post_type'] ) : '' );
		$slug     = $context['category'] ?: $context['tag'];
		if ( $taxonomy && $slug ) {
			$term = get_term_by( 'slug', $slug, $taxonomy );
			if ( $term && ! is_wp_error( $term ) ) {
				return esc_html( $term->name );
			}
		}
		$type = CD_Directory_Types::get( $context['post_type'] );
		return $type ? esc_html( $type['name_plural'] ) : '';
	}

	public static function tag_title() {
		$listing = self::current_listing();
		return $listing ? esc_html( get_the_title( $listing ) ) : '';
	}

	public static function tag_content() {
		$listing = self::current_listing();
		return $listing ? apply_filters( 'the_content', $listing->post_content ) : '';
	}

	public static function tag_image( $atts ) {
		$listing = self::current_listing();
		if ( ! $listing ) {
			return '';
		}
		$atts = shortcode_atts( array( 'size' => 'large' ), (array) $atts );
		return CD_Listing_Page::main_image_html( $listing, $atts['size'] ); // Falls back to the type's default image (Phase 51).
	}

	public static function tag_address() {
		$listing = self::current_listing();
		if ( ! $listing ) {
			return '';
		}
		$details = CD_DB::get_details( $listing->ID, $listing->post_type );
		if ( CD_DB::is_private_address( $details ) ) {
			return esc_html( CD_DB::public_area_line( $details ) );
		}
		if ( ! $details['address_line1'] ) {
			return '';
		}
		return esc_html( trim( "{$details['address_line1']} {$details['address_line2']}, {$details['city']} {$details['region']} {$details['postal_code']}" ) );
	}

	public static function tag_map() {
		$listing = self::current_listing();
		if ( ! $listing ) {
			return '';
		}
		$details = CD_DB::get_details( $listing->ID, $listing->post_type );
		if ( ! $details['lat'] || ! $details['lng'] || CD_DB::is_private_address( $details ) ) {
			return '';
		}
		// Shares the one #cd-map id the existing map JS already assumes is unique per page
		// (single-listing.php's own map has the same limitation) — only one map-producing
		// tag/template piece should appear on any one page.
		return sprintf(
			'<div class="cd-map cd-single-map" id="cd-map" data-listings="%s"></div>',
			esc_attr(
				wp_json_encode(
					array(
						array(
							'id'        => $listing->ID,
							'title'     => get_the_title( $listing ),
							'lat'       => (float) $details['lat'],
							'lng'       => (float) $details['lng'],
							'permalink' => get_permalink( $listing ),
						),
					)
				)
			)
		);
	}

	public static function tag_categories() {
		$listing = self::current_listing();
		if ( ! $listing ) {
			return '';
		}
		return (string) get_the_term_list(
			$listing->ID,
			CD_Directory_Types::category_tax( $listing->post_type ),
			'<div class="cd-listing-categories">',
			', ',
			'</div>'
		);
	}

	public static function tag_rating() {
		$listing = self::current_listing();
		if ( ! $listing || ! CD_Reviews::ratings_on( $listing->post_type ) ) {
			return '';
		}
		$details = CD_DB::get_details( $listing->ID, $listing->post_type );
		return CD_Reviews::stars_html( $details['rating_avg'], $details['rating_count'] );
	}

	/**
	 * Renders the review list + submission form directly against the real listing's id,
	 * rather than via comments_template()/comment_form()'s usual reliance on the global
	 * $post — that global now points at the wrapper Page once CD_Custom_Pages has swapped
	 * the query, so the normal automatic comment-form injection can't be used here.
	 */
	public static function tag_reviews() {
		$listing = self::current_listing();
		if ( ! $listing || ! CD_Reviews::reviews_on( $listing->post_type ) ) {
			return '';
		}

		ob_start();
		$comments = get_comments( array( 'post_id' => $listing->ID, 'status' => 'approve', 'order' => 'ASC' ) );
		if ( $comments ) {
			echo '<ul class="cd-review-list">';
			wp_list_comments(
				array( 'callback' => array( 'CD_Reviews', 'render_comment' ), 'style' => 'ul' ),
				$comments
			);
			echo '</ul>';
		}
		if ( comments_open( $listing->ID ) ) {
			comment_form( array(), $listing->ID );
		}
		return ob_get_clean();
	}

	public static function tag_field( $atts ) {
		$listing = self::current_listing();
		$atts    = shortcode_atts( array( 'key' => '' ), (array) $atts );
		if ( ! $listing || '' === $atts['key'] ) {
			return '';
		}

		foreach ( CD_Custom_Fields::for_listing( $listing->ID ) as $field ) {
			if ( $field['field_key'] === $atts['key'] ) {
				$details = CD_DB::get_details( $listing->ID, $listing->post_type );
				return CD_Custom_Fields::kses_display( CD_Custom_Fields::display_value( $field, $details[ $field['field_key'] ] ?? '' ) );
			}
		}
		return '';
	}

	public static function tag_claim() {
		$listing = self::current_listing();
		return $listing ? CD_Claims::render_claim_box( $listing ) : '';
	}

	public static function tag_contact() {
		$listing = self::current_listing();
		return $listing ? CD_Contact::render_box( $listing ) : '';
	}

	public static function tag_event_details() {
		$listing = self::current_listing();
		if ( ! $listing || ! CD_Events::type_supports_events( $listing->post_type ) ) {
			return '';
		}
		$details = CD_DB::get_details( $listing->ID, $listing->post_type );
		return esc_html( CD_Events::format_event_details( $details ) );
	}

	public static function tag_fields( $atts ) {
		$listing = self::current_listing();
		if ( ! $listing ) {
			return '';
		}
		$atts    = shortcode_atts( array( 'exclude' => '' ), (array) $atts );
		$exclude = array_filter( array_map( 'trim', explode( ',', $atts['exclude'] ) ) );
		$details = CD_DB::get_details( $listing->ID, $listing->post_type );

		return CD_Custom_Fields::render_values( CD_Custom_Fields::for_listing( $listing->ID ), (array) $details, true, $exclude );
	}

	/**
	 * Renders the linked-listings section for whichever listing is current — optionally
	 * narrowed to one other directory type via the "post_type" attribute (the archive-template
	 * "choose which type to display" pattern already used by the search/listing blocks).
	 */
	public static function tag_linked( $atts ) {
		$listing = self::current_listing();
		if ( ! $listing ) {
			return '';
		}
		$atts = shortcode_atts( array( 'post_type' => '' ), (array) $atts );
		return CD_Listing_Links::render_linked_section( $listing->ID, $atts['post_type'] );
	}
}

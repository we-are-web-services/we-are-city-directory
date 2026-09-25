<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Links listings to each other — same type or different, no request queue. The rule: only
 * listings with the same owner can be linked (a business linking its own events, say), for
 * everyone, admins included (Phase 41.1). A user links from a listing they own; an admin can
 * manage links on anyone's listing, but still only between that owner's listings. Either side of
 * an existing link can remove it at any time, regardless of who created it.
 *
 * A link only shows while both listings still have the same owner (same_owner()), so a link made
 * earlier across owners — allowed until Phase 41 via the owner's "allow others to link to me"
 * opt-in (`allow_external_links`, still a column but no longer read or shown), or by an admin
 * until Phase 41.1 — or one left behind when a listing is claimed by a new owner, is hidden
 * rather than deleted.
 *
 * One row per link, not two — listing_id_a/b are always stored smaller-id-first (see link())
 * so the same pair can never be stored twice depending on which side initiated it, and a link
 * shows on *both* listings' pages by querying from either column.
 */
class CD_Listing_Links {

	public static function table_name() {
		global $wpdb;
		return $wpdb->prefix . 'cd_listing_links';
	}

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	public static function register_routes() {
		register_rest_route(
			'city-directory/v1',
			'/linkable-listings',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'route_search' ),
				'permission_callback' => 'is_user_logged_in',
				'args'                => array(
					'search'  => array( 'type' => 'string' ),
					'exclude' => array( 'type' => 'integer' ),
					'limit'   => array( 'type' => 'integer' ),
				),
			)
		);
		register_rest_route(
			'city-directory/v1',
			'/link-listing',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'route_link' ),
				'permission_callback' => 'is_user_logged_in',
			)
		);
		register_rest_route(
			'city-directory/v1',
			'/unlink-listing',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'route_unlink' ),
				'permission_callback' => 'is_user_logged_in',
			)
		);
	}

	protected static function is_owner( $listing_id, $user_id ) {
		$post = get_post( $listing_id );
		return $post && (int) $post->post_author === (int) $user_id;
	}

	/**
	 * Owns the listing, or can manage it anyway (a wp-admin user editing someone else's
	 * listing via the metabox) — the bar for "treat this side of a link as yours."
	 */
	protected static function can_manage( $listing_id, $user_id ) {
		return self::is_owner( $listing_id, $user_id ) || user_can( $user_id, 'manage_options' );
	}

	/** True when both listings exist and have the same owner (the only links allowed). */
	public static function same_owner( $listing_id, $target_id ) {
		$a = get_post( $listing_id );
		$b = get_post( $target_id );
		return $a && $b && (int) $a->post_author === (int) $b->post_author;
	}

	/**
	 * Can $user_id link $listing_id to $target_id? The target must be a directory listing with the
	 * same owner as $listing_id, and the user must own it or be an admin.
	 */
	public static function can_link_to( $target_id, $user_id, $listing_id ) {
		$post = get_post( $target_id );
		if ( ! $post || ! CD_Directory_Types::is_registered( $post->post_type ) ) {
			return false;
		}
		return self::same_owner( $listing_id, $target_id ) && self::can_manage( $target_id, $user_id );
	}

	protected static function normalize_pair( $a, $b ) {
		return $a < $b ? array( $a, $b ) : array( $b, $a );
	}

	/**
	 * @return true|WP_Error
	 */
	public static function link( $listing_id, $target_id, $user_id ) {
		if ( (int) $listing_id === (int) $target_id ) {
			return new WP_Error( 'cd_link_self', __( 'A listing can\'t be linked to itself.', 'city-directory' ) );
		}
		if ( ! self::can_manage( $listing_id, $user_id ) ) {
			return new WP_Error( 'cd_link_not_owner', __( 'You can only link listings you own.', 'city-directory' ), array( 'status' => 403 ) );
		}
		if ( ! self::can_link_to( $target_id, $user_id, $listing_id ) ) {
			return new WP_Error( 'cd_link_not_allowed', __( 'Only listings with the same owner can be linked.', 'city-directory' ), array( 'status' => 403 ) );
		}

		global $wpdb;
		list( $a, $b ) = self::normalize_pair( (int) $listing_id, (int) $target_id );
		$existing = $wpdb->get_var(
			$wpdb->prepare( 'SELECT id FROM ' . self::table_name() . ' WHERE listing_id_a = %d AND listing_id_b = %d', $a, $b )
		);
		if ( ! $existing ) {
			$wpdb->insert(
				self::table_name(),
				array(
					'listing_id_a' => $a,
					'listing_id_b' => $b,
					'created_by'   => $user_id,
					'created_at'   => current_time( 'mysql' ),
				)
			);
		}
		return true;
	}

	/**
	 * Either side of a link can remove it — deliberately not restricted to whoever created it,
	 * so a listing owner can always disassociate themselves from an unwanted link (including one
	 * made before Phase 41, when other users could link to listings that allowed it).
	 *
	 * @return true|WP_Error
	 */
	public static function unlink( $listing_id, $target_id, $user_id ) {
		if ( ! self::can_manage( $listing_id, $user_id ) && ! self::can_manage( $target_id, $user_id ) ) {
			return new WP_Error( 'cd_unlink_not_owner', __( 'You can only remove links involving a listing you own.', 'city-directory' ), array( 'status' => 403 ) );
		}

		global $wpdb;
		list( $a, $b ) = self::normalize_pair( (int) $listing_id, (int) $target_id );
		$wpdb->delete( self::table_name(), array( 'listing_id_a' => $a, 'listing_id_b' => $b ) );
		return true;
	}

	/**
	 * @return int[] Post IDs linked to this listing, either direction.
	 */
	public static function get_linked_ids( $listing_id, $same_owner_only = true ) {
		global $wpdb;
		$listing_id = (int) $listing_id;
		$rows       = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT listing_id_a, listing_id_b FROM ' . self::table_name() . ' WHERE listing_id_a = %d OR listing_id_b = %d',
				$listing_id,
				$listing_id
			),
			ARRAY_A
		);
		$ids = array();
		foreach ( $rows as $row ) {
			$other = (int) $row['listing_id_a'] === $listing_id ? (int) $row['listing_id_b'] : (int) $row['listing_id_a'];
			if ( ! $same_owner_only || self::same_owner( $listing_id, $other ) ) {
				$ids[] = $other;
			}
		}
		return $ids;
	}

	/**
	 * @return array<string, WP_Post[]> post_type => listings, only including published listings
	 *         of directory types that still exist and are still registered.
	 */
	public static function get_linked_by_type( $listing_id, $filter_post_type = '' ) {
		$grouped = array();
		foreach ( self::get_linked_ids( $listing_id ) as $id ) {
			$post = get_post( $id );
			if ( ! $post || 'publish' !== $post->post_status || ! CD_Directory_Types::is_registered( $post->post_type ) ) {
				continue;
			}
			if ( $filter_post_type && $post->post_type !== $filter_post_type ) {
				continue;
			}
			$grouped[ $post->post_type ][] = $post;
		}
		return $grouped;
	}

	/**
	 * Flat (not grouped) list of a listing's current links, for the edit-screen "manage links"
	 * UI — CD_Dynamic_Tags/render_linked_section groups by type for public display instead.
	 *
	 * @return array{id:int,title:string,type_label:string}[]
	 */
	public static function get_linked_list_for_display( $listing_id ) {
		$results = array();
		foreach ( self::get_linked_ids( $listing_id ) as $id ) {
			$post = get_post( $id );
			if ( ! $post ) {
				continue;
			}
			$type      = CD_Directory_Types::get( $post->post_type );
			$results[] = array(
				'id'         => $post->ID,
				'title'      => $post->post_title,
				'type_label' => $type ? $type['name_singular'] : $post->post_type,
			);
		}
		return $results;
	}

	const SEARCH_DEFAULT_LIMIT = 10;
	const SEARCH_MAX_LIMIT     = 50;

	/**
	 * Each directory type is queried (and capped) separately, since each has its own details
	 * table — $limit_per_type is that per-type cap, not a total across all types combined.
	 * $truncated (by reference) is set true if any type's results were cut off by the limit, so
	 * the caller knows there may be more to fetch with a higher limit.
	 *
	 * @return array{id:int,title:string,type_label:string}[]
	 */
	public static function search_linkable( $search, $exclude_id, $user_id, $limit_per_type = self::SEARCH_DEFAULT_LIMIT, &$truncated = null ) {
		global $wpdb;
		$search         = trim( (string) $search );
		$exclude_id     = (int) $exclude_id;
		$limit_per_type = min( self::SEARCH_MAX_LIMIT, max( 1, (int) $limit_per_type ) );
		$already        = self::get_linked_ids( $exclude_id, false );
		$already[]      = $exclude_id;
		$placeholders   = implode( ',', array_fill( 0, count( $already ), '%d' ) );

		// Only the owner of the listing being edited can be linked to: the user's own listings, or,
		// for an admin editing someone else's listing, that owner's listings.
		$owner     = (int) get_post_field( 'post_author', $exclude_id );
		$truncated = false;
		if ( ! $exclude_id || ! self::can_manage( $exclude_id, $user_id ) ) {
			return array();
		}

		$results = array();
		foreach ( CD_Directory_Types::all( true ) as $type ) {
			$table = CD_DB::table_name( $type['post_type'] );
			$sql   = "SELECT p.ID, p.post_title FROM {$wpdb->posts} p
				INNER JOIN {$table} d ON d.listing_id = p.ID
				WHERE p.post_type = %s AND p.post_status = 'publish'
				AND p.ID NOT IN ({$placeholders})";
			$args  = array_merge( array( $type['post_type'] ), $already );
			$sql   .= ' AND p.post_author = %d';
			$args[] = $owner;
			if ( '' !== $search ) {
				$sql   .= ' AND p.post_title LIKE %s';
				$args[] = '%' . $wpdb->esc_like( $search ) . '%';
			}
			$sql   .= ' ORDER BY p.post_title ASC LIMIT %d';
			$args[] = $limit_per_type;

			$rows = $wpdb->get_results( $wpdb->prepare( $sql, $args ), ARRAY_A );
			if ( count( $rows ) === $limit_per_type ) {
				$truncated = true;
			}
			foreach ( $rows as $row ) {
				$results[] = array(
					'id'         => (int) $row['ID'],
					'title'      => $row['post_title'],
					'type_label' => $type['name_singular'],
				);
			}
		}
		return $results;
	}

	public static function route_search( WP_REST_Request $request ) {
		$exclude = (int) $request->get_param( 'exclude' );
		if ( ! self::can_manage( $exclude, get_current_user_id() ) ) {
			return new WP_Error( 'cd_forbidden', __( 'Not authorized.', 'city-directory' ), array( 'status' => 403 ) );
		}
		$limit   = $request->get_param( 'limit' ) ? (int) $request->get_param( 'limit' ) : self::SEARCH_DEFAULT_LIMIT;
		$results = self::search_linkable( $request->get_param( 'search' ), $exclude, get_current_user_id(), $limit, $truncated );
		return new WP_REST_Response( array( 'results' => $results, 'truncated' => $truncated ), 200 );
	}

	public static function route_link( WP_REST_Request $request ) {
		$listing_id = (int) $request->get_param( 'listing_id' );
		$target_id  = (int) $request->get_param( 'target_id' );
		$result     = self::link( $listing_id, $target_id, get_current_user_id() );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return new WP_REST_Response( array( 'linked' => true ), 200 );
	}

	public static function route_unlink( WP_REST_Request $request ) {
		$listing_id = (int) $request->get_param( 'listing_id' );
		$target_id  = (int) $request->get_param( 'target_id' );
		$result     = self::unlink( $listing_id, $target_id, get_current_user_id() );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return new WP_REST_Response( array( 'unlinked' => true ), 200 );
	}

	/**
	 * Renders every linked listing (optionally narrowed to one post_type), grouped under a
	 * heading per type, using the same card component the search grid uses — the dynamic tag
	 * (CD_Dynamic_Tags::tag_linked), the [cd_listing_linked] shortcode, and the Gutenberg
	 * "Listing Data" block's Linked Listings option all render through this one method.
	 */
	public static function render_linked_section( $listing_id, $filter_post_type = '' ) {
		$grouped = self::get_linked_by_type( $listing_id, $filter_post_type );
		if ( ! $grouped ) {
			return '';
		}

		ob_start();
		echo '<div class="cd-linked-listings">';
		foreach ( $grouped as $post_type => $posts ) {
			$type = CD_Directory_Types::get( $post_type );
			printf( '<h3 class="cd-linked-listings-heading">%s</h3>', esc_html( $type ? $type['name_plural'] : $post_type ) );
			echo '<div class="cd-listing-grid cd-linked-listings-grid">';
			foreach ( $posts as $post ) {
				echo CD_Listing_Card::render( $post->ID );
			}
			echo '</div>';
		}
		echo '</div>';
		return ob_get_clean();
	}
}

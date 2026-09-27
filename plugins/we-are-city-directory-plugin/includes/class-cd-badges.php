<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An owner-definable "listing badge" taxonomy (Featured, Sponsored, New, Editor's Pick, ...) —
 * generalizes what used to be a single hardcoded "featured" boolean on packages (CD_Packages)
 * into an open-ended list the owner manages the same way categories/tags already work: no new
 * custom admin page, just WordPress's own native taxonomy-term screen.
 *
 * Phase 45 removed the per-badge "Boost to top" flag. Where badge holders appear in a list is now
 * a sort option on each type's Sorting & Layout screen (CD_Sorting), like any other sort. Every
 * site gets a built-in Featured badge (featured_badge_id()); the cached `featured` column on the
 * details tables now means "has the Featured badge", which is what the card's "Featured" label
 * and the Featured Spotlight's default read.
 */
class CD_Badges {

	const TAXONOMY = 'cd_listing_badge';

	/** The term meta the old "Boost to top" checkbox used (read once, by maybe_seed_and_migrate()). */
	const LEGACY_BOOST_META_KEY = 'cd_badge_boost_sort';

	const FEATURED_OPTION = 'cd_featured_badge_id';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_taxonomy' ) );
		add_action( 'init', array( __CLASS__, 'maybe_seed_and_migrate' ), 20 );
		add_action( self::TAXONOMY . '_pre_add_form', array( __CLASS__, 'render_screen_note' ) );
		add_action( 'set_object_terms', array( __CLASS__, 'maybe_sync_featured_column' ), 10, 4 );
	}

	/**
	 * Registered across every directory-type post type — badges aren't per-type categorization
	 * data the way categories/tags are; packages (which drive badge assignment) already work
	 * across every directory type, so the badges themselves need to too.
	 */
	public static function register_taxonomy() {
		$post_types = wp_list_pluck( CD_Directory_Types::all( false ), 'post_type' );
		if ( ! $post_types ) {
			return;
		}
		register_taxonomy(
			self::TAXONOMY,
			$post_types,
			array(
				'labels'            => array(
					'name'          => __( 'Listing Badges', 'city-directory' ),
					'singular_name' => __( 'Listing Badge', 'city-directory' ),
				),
				'public'            => true,
				'hierarchical'      => false,
				'show_admin_column' => true,
				'show_in_rest'      => true,
			)
		);
	}

	public static function render_screen_note() {
		echo '<p class="description">' . esc_html__( 'Featured is built in: packages can grant it, and the Featured Spotlight shows its holders. To list badge holders first, add the badge as a sort option on a type\'s Sorting & Layout screen.', 'city-directory' ) . '</p>';
	}

	/**
	 * The built-in Featured badge's term ID, creating it when missing. A site that already had a
	 * badge with the slug "featured" adopts that one. If the owner deletes it, the next call makes
	 * a fresh one: several things default to it (the Spotlight, the default sort).
	 */
	public static function featured_badge_id() {
		$id   = (int) get_option( self::FEATURED_OPTION, 0 );
		$term = $id ? get_term( $id, self::TAXONOMY ) : null;
		if ( $term && ! is_wp_error( $term ) ) {
			return $id;
		}
		if ( ! taxonomy_exists( self::TAXONOMY ) ) {
			return 0;
		}
		$existing = get_term_by( 'slug', 'featured', self::TAXONOMY );
		if ( $existing ) {
			$id = (int) $existing->term_id;
		} else {
			$inserted = wp_insert_term( __( 'Featured', 'city-directory' ), self::TAXONOMY, array( 'slug' => 'featured' ) );
			if ( is_wp_error( $inserted ) ) {
				return 0;
			}
			$id = (int) $inserted['term_id'];
		}
		update_option( self::FEATURED_OPTION, $id, false );
		return $id;
	}

	/**
	 * Once per site, after the taxonomy exists: create the Featured badge, and move the old
	 * "Boost to top" flags into the default sort (their badges are what the default Featured sort
	 * option puts first — CD_Sorting::default_config()). Then recompute every listing's cached
	 * `featured` column under its new meaning.
	 */
	public static function maybe_seed_and_migrate() {
		if ( get_option( 'cd_badges_phase45_done' ) || ! taxonomy_exists( self::TAXONOMY ) ) {
			return;
		}
		$featured = self::featured_badge_id();
		if ( ! $featured ) {
			return;
		}

		$boosted = array();
		$terms   = get_terms( array( 'taxonomy' => self::TAXONOMY, 'hide_empty' => false ) );
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				if ( get_term_meta( $term->term_id, self::LEGACY_BOOST_META_KEY, true ) ) {
					$boosted[] = (int) $term->term_id;
				}
				delete_term_meta( $term->term_id, self::LEGACY_BOOST_META_KEY );
			}
		}
		if ( $boosted ) {
			update_option( 'cd_legacy_boost_badge_ids', $boosted, false );
		}

		self::recompute_featured_columns();
		update_option( 'cd_badges_phase45_done', 1, false );
	}

	public static function recompute_featured_columns() {
		global $wpdb;
		$featured = (int) get_option( self::FEATURED_OPTION, 0 );
		foreach ( CD_Directory_Types::all( false ) as $type ) {
			$table = CD_DB::table_name( $type['post_type'] );
			$wpdb->query( "UPDATE {$table} SET featured = 0" );
			if ( $featured ) {
				$wpdb->query(
					$wpdb->prepare(
						"UPDATE {$table} SET featured = 1 WHERE listing_id IN (
							SELECT tr.object_id FROM {$wpdb->term_relationships} tr
							INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
							WHERE tt.taxonomy = %s AND tt.term_id = %d
						)",
						self::TAXONOMY,
						$featured
					)
				);
			}
		}
	}

	/**
	 * Keeps wp_cd_*_details.featured — the cached column the listing card's "Featured" label
	 * reads without touching live term data — in sync whenever a listing's cd_listing_badge
	 * terms change, by *any* path: CD_Subscriptions::sync_listing_columns()'s package-driven
	 * sync (which already recomputes this itself right after, so this runs there too but is
	 * harmless — same computation, just also correctly carrying package_id), or a listing badged
	 * directly through its own post-edit screen (this taxonomy is public/non-hierarchical, so
	 * WordPress gives it the standard tag-style metabox there) with no package involved at all.
	 * Without this, that second path would show up in [cd_featured_spotlight] (which reads live
	 * term data) without the card's "Featured" label: two sources of truth disagreeing. Hooks WordPress's own `set_object_terms` (fires after the
	 * new term relationships are already written, for both a full replace and an append) rather
	 * than a taxonomy-specific action, since that's the one action guaranteed to fire for every
	 * way a post's terms can be set — filtered to this taxonomy immediately below.
	 */
	public static function maybe_sync_featured_column( $object_id, $terms, $tt_ids, $taxonomy ) {
		if ( self::TAXONOMY !== $taxonomy ) {
			return;
		}
		$post_type = get_post_type( $object_id );
		if ( ! $post_type || ! CD_Directory_Types::is_registered( $post_type ) ) {
			return;
		}
		global $wpdb;
		$wpdb->update(
			CD_DB::table_name( $post_type ),
			array( 'featured' => self::listing_has_featured_badge( $object_id ) ? 1 : 0 ),
			array( 'listing_id' => $object_id )
		);
	}

	/**
	 * True if the listing holds the built-in Featured badge — what CD_Subscriptions and
	 * maybe_sync_featured_column() store in the cached `featured` column.
	 */
	public static function listing_has_featured_badge( $listing_id ) {
		$featured = (int) get_option( self::FEATURED_OPTION, 0 );
		if ( ! $featured ) {
			return false;
		}
		$term_ids = wp_get_object_terms( $listing_id, self::TAXONOMY, array( 'fields' => 'ids' ) );
		return ! is_wp_error( $term_ids ) && in_array( $featured, array_map( 'intval', $term_ids ), true );
	}
}

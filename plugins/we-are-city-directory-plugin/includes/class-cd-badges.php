<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An owner-definable "listing badge" taxonomy (Featured, Sponsored, New, Editor's Pick, ...) —
 * generalizes what used to be a single hardcoded "featured" boolean on packages (CD_Packages)
 * into an open-ended list the owner manages the same way categories/tags already work: no new
 * custom admin page, just WordPress's own native taxonomy-term screen. A badge can be marked to
 * "boost" a listing to the top of search results — real WordPress term-meta, editable right on
 * the badge's own term screen — so which badge(s) count as featured-for-sorting is itself
 * owner-configurable, not tied to one hardcoded badge name.
 */
class CD_Badges {

	const TAXONOMY       = 'cd_listing_badge';
	const BOOST_META_KEY = 'cd_badge_boost_sort';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_taxonomy' ) );
		add_action( self::TAXONOMY . '_add_form_fields', array( __CLASS__, 'render_add_form_field' ) );
		add_action( self::TAXONOMY . '_edit_form_fields', array( __CLASS__, 'render_edit_form_field' ) );
		add_action( 'created_' . self::TAXONOMY, array( __CLASS__, 'save_boost_meta' ) );
		add_action( 'edited_' . self::TAXONOMY, array( __CLASS__, 'save_boost_meta' ) );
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

	public static function render_add_form_field() {
		?>
		<div class="form-field">
			<label for="cd_badge_boost_sort">
				<input type="checkbox" name="cd_badge_boost_sort" id="cd_badge_boost_sort" value="1" />
				<?php esc_html_e( 'Boost listings with this badge to the top of search results', 'city-directory' ); ?>
			</label>
		</div>
		<?php
	}

	public static function render_edit_form_field( $term ) {
		$checked = get_term_meta( $term->term_id, self::BOOST_META_KEY, true );
		?>
		<tr class="form-field">
			<th scope="row"><label for="cd_badge_boost_sort"><?php esc_html_e( 'Boost to Top', 'city-directory' ); ?></label></th>
			<td>
				<label>
					<input type="checkbox" name="cd_badge_boost_sort" id="cd_badge_boost_sort" value="1" <?php checked( $checked, '1' ); ?> />
					<?php esc_html_e( 'Boost listings with this badge to the top of search results', 'city-directory' ); ?>
				</label>
			</td>
		</tr>
		<?php
	}

	public static function save_boost_meta( $term_id ) {
		if ( ! current_user_can( 'manage_categories' ) ) {
			return;
		}
		update_term_meta( $term_id, self::BOOST_META_KEY, ! empty( $_POST['cd_badge_boost_sort'] ) ? '1' : '' );
	}

	/**
	 * Keeps wp_cd_*_details.featured — the cached column CD_Search's "float featured listings
	 * to the top" ordering and the listing card's own "Featured" badge both actually read,
	 * neither of which touches live term data — in sync whenever a listing's cd_listing_badge
	 * terms change, by *any* path: CD_Subscriptions::sync_listing_columns()'s package-driven
	 * sync (which already recomputes this itself right after, so this runs there too but is
	 * harmless — same computation, just also correctly carrying package_id), or a listing badged
	 * directly through its own post-edit screen (this taxonomy is public/non-hierarchical, so
	 * WordPress gives it the standard tag-style metabox there) with no package involved at all.
	 * Without this, that second path would correctly show up in [cd_featured_spotlight] — which
	 * reads live term data via listing_has_boost_badge() — while never floating to the top of
	 * search results or showing the card's "Featured" badge, two sources of truth for the same
	 * question silently disagreeing. Hooks WordPress's own `set_object_terms` (fires after the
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
			array( 'featured' => self::listing_has_boost_badge( $object_id ) ? 1 : 0 ),
			array( 'listing_id' => $object_id )
		);
	}

	/**
	 * True if any of this listing's current badge terms has the "boost to top" flag set — what
	 * CD_Subscriptions::sync_listing_columns() uses to recompute the cached `featured` column on
	 * wp_cd_*_details (same denormalized-cache pattern already used for rating_avg/rating_count).
	 */
	public static function listing_has_boost_badge( $listing_id ) {
		$term_ids = wp_get_object_terms( $listing_id, self::TAXONOMY, array( 'fields' => 'ids' ) );
		if ( is_wp_error( $term_ids ) || ! $term_ids ) {
			return false;
		}
		foreach ( $term_ids as $term_id ) {
			if ( get_term_meta( $term_id, self::BOOST_META_KEY, true ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Every badge term currently marked "boost to top" — the default badge filter for
	 * [cd_featured_spotlight] when no explicit badge attribute is given.
	 *
	 * @return int[]
	 */
	public static function boost_term_ids() {
		$terms = get_terms( array( 'taxonomy' => self::TAXONOMY, 'hide_empty' => false ) );
		if ( is_wp_error( $terms ) ) {
			return array();
		}
		$boosted = array();
		foreach ( $terms as $term ) {
			if ( get_term_meta( $term->term_id, self::BOOST_META_KEY, true ) ) {
				$boosted[] = (int) $term->term_id;
			}
		}
		return $boosted;
	}
}

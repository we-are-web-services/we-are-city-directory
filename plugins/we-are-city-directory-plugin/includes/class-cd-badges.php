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

	/** Term meta: which ways the badge can reach a listing (Phase 47). */
	const SOURCES_META = 'cd_badge_sources';
	/** Term meta: the field condition, [ field, rule, value ]. */
	const RULE_META = 'cd_badge_rule';
	/** Post meta: badges an admin ticked on the listing itself. */
	const ADMIN_META = '_cd_admin_badges';

	const NEW_OPTION     = 'cd_new_badge_id';
	const CLAIMED_OPTION = 'cd_claimed_badge_id';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_taxonomy' ) );
		add_action( 'init', array( __CLASS__, 'maybe_seed_and_migrate' ), 20 );
		add_action( 'init', array( __CLASS__, 'maybe_migrate_phase47' ), 21 );
		add_action( self::TAXONOMY . '_pre_add_form', array( __CLASS__, 'render_screen_note' ) );
		add_action( self::TAXONOMY . '_add_form_fields', array( __CLASS__, 'render_add_fields' ) );
		add_action( self::TAXONOMY . '_edit_form_fields', array( __CLASS__, 'render_edit_fields' ) );
		add_action( 'created_' . self::TAXONOMY, array( __CLASS__, 'save_term' ) );
		add_action( 'edited_' . self::TAXONOMY, array( __CLASS__, 'save_term' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin' ) );
		add_action( 'set_object_terms', array( __CLASS__, 'maybe_sync_featured_column' ), 10, 4 );
		add_action( 'cd_details_saved', array( __CLASS__, 'sync_listing' ) );
		add_action( 'save_post', array( __CLASS__, 'save_listing_metabox' ), 30, 2 );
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
				// Badges reach a listing through sync_listing(), not by editing the terms
				// directly: the block editor's own tag panel is off, and the classic box is
				// replaced by render_listing_metabox() (admin-assigned badges only).
				'show_in_rest'      => false,
				'meta_box_cb'       => array( __CLASS__, 'render_listing_metabox' ),
			)
		);
	}

	public static function render_screen_note() {
		echo '<p class="description">' . esc_html__( 'Featured, New and Claimed are built in. Claimed is added by itself to every listing that has been claimed and is still managed by that owner. Each badge can come from a package, be ticked by an admin on a listing, or follow a field (for example a "Veteran Owned" checkbox). To list badge holders first, add the badge as a sort option on a type\'s Sorting & Layout screen.', 'city-directory' ) . '</p>';
	}

	/* ------------------------------------------------------------------ *
	 * Built-in badges
	 * ------------------------------------------------------------------ */

	/** The built-in New badge (Phase 47), assigned by hand or by package like any other. */
	public static function new_badge_id() {
		return self::builtin_id( self::NEW_OPTION, 'new', __( 'New', 'city-directory' ) );
	}

	/** The built-in Claimed badge (Phase 47): added to claimed, owner-managed listings only. */
	public static function claimed_badge_id() {
		return self::builtin_id( self::CLAIMED_OPTION, 'claimed', __( 'Claimed', 'city-directory' ) );
	}

	protected static function builtin_id( $option, $slug, $name ) {
		$id   = (int) get_option( $option, 0 );
		$term = $id ? get_term( $id, self::TAXONOMY ) : null;
		if ( $term && ! is_wp_error( $term ) ) {
			return $id;
		}
		if ( ! taxonomy_exists( self::TAXONOMY ) ) {
			return 0;
		}
		$existing = get_term_by( 'slug', $slug, self::TAXONOMY );
		if ( $existing ) {
			$id = (int) $existing->term_id;
		} else {
			$inserted = wp_insert_term( $name, self::TAXONOMY, array( 'slug' => $slug ) );
			if ( is_wp_error( $inserted ) ) {
				return 0;
			}
			$id = (int) $inserted['term_id'];
			update_term_meta( $id, CD_Badge_Display::META, CD_Badge_Display::sanitize( CD_Badge_Display::builtin_defaults( $slug ) ) );
		}
		update_option( $option, $id, false );
		return $id;
	}

	/* ------------------------------------------------------------------ *
	 * Sources: package, admin, field (and claim, for Claimed only)
	 * ------------------------------------------------------------------ */

	/** @return string[] Which of package/admin/field this badge accepts. */
	public static function sources( $term_id ) {
		if ( (int) $term_id === (int) get_option( self::CLAIMED_OPTION, 0 ) ) {
			return array( 'claim' );
		}
		$saved = get_term_meta( $term_id, self::SOURCES_META, true );
		return is_array( $saved ) ? array_values( array_intersect( $saved, array( 'package', 'admin', 'field' ) ) ) : array( 'package', 'admin' );
	}

	/** @return array{field:string, rule:string, value:string} */
	public static function rule( $term_id ) {
		$saved = get_term_meta( $term_id, self::RULE_META, true );
		$saved = is_array( $saved ) ? $saved : array();
		return array(
			'field' => (string) ( $saved['field'] ?? '' ),
			'rule'  => (string) ( $saved['rule'] ?? 'checked' ),
			'value' => (string) ( $saved['value'] ?? '' ),
		);
	}

	/** @return WP_Term[] Every badge that accepts the given source. */
	public static function badges_with_source( $source ) {
		$terms = get_terms( array( 'taxonomy' => self::TAXONOMY, 'hide_empty' => false ) );
		if ( is_wp_error( $terms ) ) {
			return array();
		}
		return array_values( array_filter( $terms, static fn( $t ) => in_array( $source, self::sources( $t->term_id ), true ) ) );
	}

	/** Whether a listing's field value meets a badge's rule. */
	public static function rule_matches( array $rule, $value ) {
		$value = is_array( $value ) ? implode( ',', $value ) : trim( (string) $value );
		switch ( $rule['rule'] ) {
			case 'checked':
				return '' !== $value && '0' !== $value && 'no' !== strtolower( $value );
			case 'not_empty':
				return '' !== $value && '[]' !== $value && '{}' !== $value;
			case 'equals':
				return '' !== $rule['value'] && 0 === strcasecmp( $value, $rule['value'] );
			case 'contains':
				return '' !== $rule['value'] && false !== stripos( $value, $rule['value'] );
		}
		return false;
	}

	/** True when the listing has an approved claim and that claimant still owns it. */
	public static function is_claimed( $listing_id ) {
		$post = get_post( $listing_id );
		if ( ! $post || ! $post->post_author ) {
			return false;
		}
		global $wpdb;
		return (bool) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT id FROM ' . CD_Claims::table_name() . " WHERE listing_id = %d AND user_id = %d AND status = 'approved' LIMIT 1",
				$listing_id,
				$post->post_author
			)
		);
	}

	/**
	 * Recomputes a listing's badges from every source and writes them as its terms (which is what
	 * search filters, the sort options and the Spotlight read):
	 * - its package's badges, while the package is active, for badges that accept "package"
	 * - badges an admin ticked on the listing, for badges that accept "admin"
	 * - badges whose field rule the listing meets, for badges that accept "field"
	 * - Claimed, when it's claimed and still managed by that owner
	 * Before Phase 47 a package sync replaced the terms outright, wiping any badge added by hand.
	 */
	public static function sync_listing( $listing_id ) {
		$listing_id = (int) $listing_id;
		$post       = get_post( $listing_id );
		if ( ! $post || ! CD_Directory_Types::is_registered( $post->post_type ) || ! taxonomy_exists( self::TAXONOMY ) ) {
			return;
		}
		$ids = array();

		foreach ( CD_Subscriptions::package_badge_ids( $listing_id ) as $id ) {
			if ( in_array( 'package', self::sources( $id ), true ) ) {
				$ids[] = $id;
			}
		}
		foreach ( self::admin_badge_ids( $listing_id ) as $id ) {
			if ( in_array( 'admin', self::sources( $id ), true ) ) {
				$ids[] = $id;
			}
		}
		$field_badges = self::badges_with_source( 'field' );
		if ( $field_badges ) {
			$details = CD_DB::get_details( $listing_id, $post->post_type );
			foreach ( $field_badges as $term ) {
				$rule = self::rule( $term->term_id );
				if ( '' !== $rule['field'] && array_key_exists( $rule['field'], $details ) && self::rule_matches( $rule, $details[ $rule['field'] ] ) ) {
					$ids[] = (int) $term->term_id;
				}
			}
		}
		$claimed = self::claimed_badge_id();
		if ( $claimed && self::is_claimed( $listing_id ) ) {
			$ids[] = $claimed;
		}

		$ids     = array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );
		$current = wp_get_object_terms( $listing_id, self::TAXONOMY, array( 'fields' => 'ids' ) );
		$current = is_wp_error( $current ) ? array() : array_map( 'intval', $current );
		sort( $ids );
		sort( $current );
		if ( $ids !== $current ) {
			wp_set_object_terms( $listing_id, $ids, self::TAXONOMY );
		}
	}

	/** Every listing of every type, re-synced — after a badge's sources or rule change. */
	public static function sync_all_listings() {
		global $wpdb;
		$types = wp_list_pluck( CD_Directory_Types::all( false ), 'post_type' );
		if ( ! $types ) {
			return;
		}
		$ids = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type IN ('" . implode( "','", array_map( 'esc_sql', $types ) ) . "') AND post_status NOT IN ('auto-draft', 'trash')" );
		foreach ( $ids as $id ) {
			self::sync_listing( (int) $id );
		}
	}

	/** @return int[] */
	public static function admin_badge_ids( $listing_id ) {
		$ids = get_post_meta( $listing_id, self::ADMIN_META, true );
		return is_array( $ids ) ? array_map( 'intval', $ids ) : array();
	}

	/* ------------------------------------------------------------------ *
	 * The listing edit screen's Badges box
	 * ------------------------------------------------------------------ */

	public static function render_listing_metabox( $post ) {
		$admin_ids = self::admin_badge_ids( $post->ID );
		$current   = wp_get_object_terms( $post->ID, self::TAXONOMY, array( 'fields' => 'ids' ) );
		$current   = is_wp_error( $current ) ? array() : array_map( 'intval', $current );
		$tickable  = self::badges_with_source( 'admin' );
		wp_nonce_field( 'cd_listing_badges', 'cd_listing_badges_nonce' );
		echo '<input type="hidden" name="cd_admin_badges_present" value="1" />';
		if ( $tickable ) {
			echo '<p class="description">' . esc_html__( 'Badges you give this listing yourself:', 'city-directory' ) . '</p>';
			foreach ( $tickable as $term ) {
				printf(
					'<label style="display:block"><input type="checkbox" name="cd_admin_badges[]" value="%d" %s /> %s</label>',
					(int) $term->term_id,
					checked( in_array( (int) $term->term_id, $admin_ids, true ), true, false ),
					esc_html( $term->name )
				);
			}
		}
		$other = array_diff( $current, array_intersect( $admin_ids, wp_list_pluck( $tickable, 'term_id' ) ) );
		if ( $other ) {
			$names = array();
			foreach ( $other as $id ) {
				$term = get_term( $id, self::TAXONOMY );
				if ( $term && ! is_wp_error( $term ) ) {
					$names[] = $term->name;
				}
			}
			/* translators: %s: comma-separated badge names */
			echo '<p class="description">' . esc_html( sprintf( __( 'Also has, from its package, a field or a claim: %s', 'city-directory' ), implode( ', ', $names ) ) ) . '</p>';
		}
	}

	public static function save_listing_metabox( $post_id, $post ) {
		if ( ! $post || ! CD_Directory_Types::is_registered( $post->post_type ) || wp_is_post_revision( $post_id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
			return;
		}
		if ( isset( $_POST['cd_admin_badges_present'], $_POST['cd_listing_badges_nonce'] )
			&& wp_verify_nonce( sanitize_key( $_POST['cd_listing_badges_nonce'] ), 'cd_listing_badges' )
			&& current_user_can( 'edit_post', $post_id ) ) {
			$ids = array_map( 'absint', (array) ( $_POST['cd_admin_badges'] ?? array() ) );
			update_post_meta( $post_id, self::ADMIN_META, array_values( array_filter( $ids ) ) );
		}
		// Also catches an owner change made on this screen (which can add or remove Claimed).
		self::sync_listing( $post_id );
	}

	/* ------------------------------------------------------------------ *
	 * The badge's own edit screen
	 * ------------------------------------------------------------------ */

	protected static function is_badge_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && self::TAXONOMY === $screen->taxonomy;
	}

	public static function enqueue_admin() {
		if ( ! self::is_badge_screen() ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'cd-city-directory', CD_PLUGIN_URL . 'assets/css/city-directory.css', array( 'dashicons' ), CD_VERSION );
		wp_enqueue_style( 'cd-admin', CD_PLUGIN_URL . 'assets/css/city-directory-admin.css', array( 'dashicons' ), CD_VERSION );
		wp_enqueue_script( 'cd-icon-picker', CD_PLUGIN_URL . 'assets/js/city-directory-icon-picker.js', array(), CD_VERSION, true );
		wp_enqueue_script( 'cd-badge-admin', CD_PLUGIN_URL . 'assets/js/city-directory-badge-admin.js', array( 'jquery', 'wp-color-picker' ), CD_VERSION, true );
	}

	/** Every field key on any type, for the field-condition dropdown. */
	protected static function field_choices() {
		$choices = array();
		foreach ( CD_Directory_Types::all( true ) as $type ) {
			foreach ( CD_Custom_Fields::for_type( $type['post_type'] ) as $field ) {
				if ( in_array( $field['field_type'], array( 'fieldset', 'hours', 'image', 'file', 'video', 'claimable' ), true ) ) {
					continue;
				}
				$choices[ $field['field_key'] ][] = $field['label'] . ' (' . $type['name_plural'] . ')';
			}
		}
		return array_map( static fn( $labels ) => implode( ', ', array_unique( $labels ) ), $choices );
	}

	protected static function render_source_fields( $term_id ) {
		$is_claimed = $term_id && (int) $term_id === (int) get_option( self::CLAIMED_OPTION, 0 );
		if ( $is_claimed ) {
			echo '<p class="description">' . esc_html__( 'Added by itself to every listing that has been claimed and is still managed by that owner, and removed if the owner changes.', 'city-directory' ) . '</p>';
			return;
		}
		$sources = $term_id ? self::sources( $term_id ) : array( 'package', 'admin' );
		$rule    = $term_id ? self::rule( $term_id ) : array( 'field' => '', 'rule' => 'checked', 'value' => '' );
		$labels  = array(
			'package' => __( 'Packages can grant it', 'city-directory' ),
			'admin'   => __( 'Admins can tick it on a listing', 'city-directory' ),
			'field'   => __( 'A field decides it (below)', 'city-directory' ),
		);
		foreach ( $labels as $source => $label ) {
			printf(
				'<label style="display:block"><input type="checkbox" name="cd_badge_sources[]" value="%s" %s /> %s</label>',
				esc_attr( $source ),
				checked( in_array( $source, $sources, true ), true, false ),
				esc_html( $label )
			);
		}
		?>
		<p class="cd-badge-rule">
			<label><?php esc_html_e( 'Field', 'city-directory' ); ?>
				<select name="cd_badge_rule[field]">
					<option value=""><?php esc_html_e( '— Choose a field —', 'city-directory' ); ?></option>
					<?php foreach ( self::field_choices() as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $rule['field'], $key ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label><?php esc_html_e( 'Rule', 'city-directory' ); ?>
				<select name="cd_badge_rule[rule]">
					<?php
					$rules = array(
						'checked'   => __( 'is checked', 'city-directory' ),
						'not_empty' => __( 'is not empty', 'city-directory' ),
						'equals'    => __( 'equals', 'city-directory' ),
						'contains'  => __( 'contains', 'city-directory' ),
					);
					foreach ( $rules as $value => $label ) :
						?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $rule['rule'], $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label><?php esc_html_e( 'Value', 'city-directory' ); ?>
				<input type="text" name="cd_badge_rule[value]" value="<?php echo esc_attr( $rule['value'] ); ?>" placeholder="<?php esc_attr_e( 'for "equals" and "contains"', 'city-directory' ); ?>" />
			</label>
		</p>
		<p class="description"><?php esc_html_e( 'E.g. a "Veteran Owned" checkbox field + "is checked". The badge shows as soon as an owner ticks the box, and goes away if they untick it.', 'city-directory' ); ?></p>
		<?php
	}

	public static function render_add_fields() {
		wp_nonce_field( 'cd_badge_term', 'cd_badge_term_nonce' );
		echo '<div class="form-field"><label>' . esc_html__( 'How listings get this badge', 'city-directory' ) . '</label>';
		self::render_source_fields( 0 );
		echo '</div><div class="form-field">';
		CD_Badge_Display::render_fields();
		echo '</div>';
	}

	public static function render_edit_fields( $term ) {
		wp_nonce_field( 'cd_badge_term', 'cd_badge_term_nonce' );
		echo '<tr class="form-field"><th scope="row">' . esc_html__( 'How listings get this badge', 'city-directory' ) . '</th><td>';
		self::render_source_fields( $term->term_id );
		echo '</td></tr><tr class="form-field"><th scope="row">' . esc_html__( 'Look', 'city-directory' ) . '</th><td>';
		CD_Badge_Display::render_fields( $term );
		echo '</td></tr>';
	}

	public static function save_term( $term_id ) {
		if ( ! isset( $_POST['cd_badge_term_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['cd_badge_term_nonce'] ), 'cd_badge_term' ) || ! current_user_can( 'manage_categories' ) ) {
			return;
		}
		update_term_meta( $term_id, CD_Badge_Display::META, CD_Badge_Display::sanitize( (array) ( $_POST['cd_badge_style'] ?? array() ) ) );

		$before_sources = get_term_meta( $term_id, self::SOURCES_META, true );
		$before_rule    = get_term_meta( $term_id, self::RULE_META, true );
		if ( (int) $term_id !== (int) get_option( self::CLAIMED_OPTION, 0 ) ) {
			$sources = array_values( array_intersect( array_map( 'sanitize_key', (array) wp_unslash( $_POST['cd_badge_sources'] ?? array() ) ), array( 'package', 'admin', 'field' ) ) );
			$raw     = (array) wp_unslash( $_POST['cd_badge_rule'] ?? array() );
			$rule    = array(
				'field' => sanitize_key( $raw['field'] ?? '' ),
				'rule'  => in_array( $raw['rule'] ?? '', array( 'checked', 'not_empty', 'equals', 'contains' ), true ) ? $raw['rule'] : 'checked',
				'value' => sanitize_text_field( $raw['value'] ?? '' ),
			);
			update_term_meta( $term_id, self::SOURCES_META, $sources );
			update_term_meta( $term_id, self::RULE_META, $rule );
			if ( $before_sources !== $sources || $before_rule !== $rule ) {
				self::sync_all_listings();
			}
		}
	}

	/**
	 * Once per site: create New and Claimed, and keep every badge a listing already has. Badges on
	 * a listing that didn't come from its package were added by hand, so they become admin badges
	 * (otherwise the first sync would drop them). Then every listing is synced, which also adds
	 * Claimed where it belongs.
	 */
	public static function maybe_migrate_phase47() {
		if ( get_option( 'cd_badges_phase47_done' ) || ! taxonomy_exists( self::TAXONOMY ) || ! class_exists( 'CD_Subscriptions' ) ) {
			return;
		}
		self::new_badge_id();
		self::claimed_badge_id();
		$featured = self::featured_badge_id();
		if ( $featured && ! get_term_meta( $featured, CD_Badge_Display::META, true ) ) {
			update_term_meta( $featured, CD_Badge_Display::META, CD_Badge_Display::sanitize( CD_Badge_Display::builtin_defaults( 'featured' ) ) );
		}
		global $wpdb;
		$types = wp_list_pluck( CD_Directory_Types::all( false ), 'post_type' );
		if ( $types ) {
			$ids = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type IN ('" . implode( "','", array_map( 'esc_sql', $types ) ) . "')" );
			foreach ( $ids as $id ) {
				$current = wp_get_object_terms( (int) $id, self::TAXONOMY, array( 'fields' => 'ids' ) );
				if ( is_wp_error( $current ) || ! $current ) {
					continue;
				}
				$manual = array_diff( array_map( 'intval', $current ), CD_Subscriptions::package_badge_ids( (int) $id ) );
				if ( $manual ) {
					update_post_meta( (int) $id, self::ADMIN_META, array_values( $manual ) );
				}
			}
		}
		self::sync_all_listings();
		update_option( 'cd_badges_phase47_done', 1, false );
	}

	/**
	 * A listing's badges as terms, for drawing (cached per request by WordPress's term cache).
	 *
	 * @return WP_Term[]
	 */
	public static function for_listing( $listing_id ) {
		$terms = get_the_terms( $listing_id, self::TAXONOMY );
		return $terms && ! is_wp_error( $terms ) ? array_values( $terms ) : array();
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

<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers every directory type (post type) the admin has configured — one row per type in
 * wp_cd_directory_types, each with its own real WordPress CPT + a "{post_type}_category" /
 * "{post_type}_tag" taxonomy pair, mirroring GeoDirectory's Places/Events/Jobs model. This
 * replaces the old CD_CPT, which only ever registered the single hardcoded cd_listing type —
 * cd_listing is now just the first seeded row here (CD_DB::maybe_upgrade), with the exact
 * same post_type key/taxonomies/table it always had, so nothing about it changes on upgrade.
 */
class CD_Directory_Types {

	const MENU_SLUG = 'cd-directory';

	public static function table_name() {
		global $wpdb;
		return $wpdb->prefix . 'cd_directory_types';
	}

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_all' ) );
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ), 5 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin' ) );
		add_action( 'admin_post_cd_save_directory_type', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_post_cd_delete_directory_type', array( __CLASS__, 'handle_delete' ) );
		add_action( 'admin_post_cd_set_default_directory_type', array( __CLASS__, 'handle_set_default' ) );
		add_action( 'before_delete_post', array( __CLASS__, 'on_delete_post' ) );
	}

	public static function all( $active_only = true ) {
		global $wpdb;
		$sql = 'SELECT * FROM ' . self::table_name();
		if ( $active_only ) {
			$sql .= ' WHERE active = 1';
		}
		$sql .= ' ORDER BY sort_order ASC, id ASC';
		return $wpdb->get_results( $sql, ARRAY_A ) ?: array();
	}

	public static function get( $post_type ) {
		global $wpdb;
		return $wpdb->get_row(
			$wpdb->prepare( 'SELECT * FROM ' . self::table_name() . ' WHERE post_type = %s', $post_type ),
			ARRAY_A
		);
	}

	public static function get_by_id( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table_name() . ' WHERE id = %d', $id ), ARRAY_A );
	}

	/**
	 * The built-in parts of the add/edit listing forms whose front-facing label can be renamed
	 * per type in the Custom Fields editor (they stay in their fixed places on the form).
	 *
	 * @return array<string, array{default:string, label:string}> key => default and current label.
	 */
	public static function core_field_labels( $post_type ) {
		$type     = self::get( $post_type );
		$singular = $type ? $type['name_singular'] : __( 'Listing', 'city-directory' );
		$defaults = array(
			'package'     => __( 'Choose a Package', 'city-directory' ),
			/* translators: %s: type singular name, e.g. "Business" */
			'title'       => sprintf( __( '%s Name', 'city-directory' ), $singular ),
			'description' => __( 'Description', 'city-directory' ),
			'categories'  => __( 'Category', 'city-directory' ),
			'location'    => __( 'Location', 'city-directory' ),
			'photo'       => __( 'Featured Image', 'city-directory' ),
			'gallery'     => __( 'Additional Images', 'city-directory' ),
		);
		$saved = $type && ! empty( $type['field_labels'] ) ? (array) json_decode( $type['field_labels'], true ) : array();
		$out   = array();
		foreach ( $defaults as $key => $default ) {
			$custom      = isset( $saved[ $key ] ) ? trim( (string) $saved[ $key ] ) : '';
			$out[ $key ] = array( 'default' => $default, 'label' => '' !== $custom ? $custom : $default, 'custom' => $custom );
		}
		return $out;
	}

	/** The current front-facing label for one core form field. */
	public static function core_label( $post_type, $key ) {
		$labels = self::core_field_labels( $post_type );
		return $labels[ $key ]['label'] ?? '';
	}

	/** Blank = back to the default label. */
	public static function save_core_field_labels( $post_type, array $posted ) {
		global $wpdb;
		$clean = array();
		foreach ( array_keys( self::core_field_labels( $post_type ) ) as $key ) {
			$value = trim( sanitize_text_field( (string) ( $posted[ $key ] ?? '' ) ) );
			if ( '' !== $value ) {
				$clean[ $key ] = $value;
			}
		}
		$wpdb->update( self::table_name(), array( 'field_labels' => $clean ? wp_json_encode( $clean ) : null ), array( 'post_type' => $post_type ) );
	}

	/**
	 * Per-type add-listing form settings that aren't labels — currently the Additional Images
	 * field's Max photos and which packages it shows for (null = every package). Set in the
	 * type's Custom Fields editor.
	 *
	 * @return array{gallery_max:int, gallery_packages:int[]|null}
	 */
	public static function form_settings( $post_type ) {
		$type  = self::get( $post_type );
		$saved = $type && ! empty( $type['form_settings'] ) ? (array) json_decode( $type['form_settings'], true ) : array();
		return array(
			'gallery_max'      => isset( $saved['gallery_max'] ) ? max( 1, (int) $saved['gallery_max'] ) : 10,
			'gallery_packages' => isset( $saved['gallery_packages'] ) && is_array( $saved['gallery_packages'] ) ? array_map( 'intval', $saved['gallery_packages'] ) : null,
		);
	}

	public static function save_form_settings( $post_type, array $settings ) {
		global $wpdb;
		$merged = array_merge( self::form_settings( $post_type ), $settings );
		$clean  = array(
			'gallery_max'      => max( 1, min( 100, (int) $merged['gallery_max'] ) ),
			'gallery_packages' => is_array( $merged['gallery_packages'] ) ? array_values( array_unique( array_map( 'intval', $merged['gallery_packages'] ) ) ) : null,
		);
		$wpdb->update( self::table_name(), array( 'form_settings' => wp_json_encode( $clean ) ), array( 'post_type' => $post_type ) );
	}

	/**
	 * How many Additional Images a listing may have with a given package: the package's own
	 * "Additional photos" number (0 = none, so the field isn't shown). Set on each package since
	 * Phase 132. No package (0) means "not restricted by a package" (an admin-made listing, an
	 * import), so the type's old Max photos value (10 unless it was changed) applies.
	 */
	public static function gallery_limit( $post_type, $package_id = 0 ) {
		if ( $package_id ) {
			$package = CD_Packages::get( (int) $package_id );
			if ( $package ) {
				return max( 0, min( 100, (int) ( $package['max_photos'] ?? 0 ) ) );
			}
		}
		return self::form_settings( $post_type )['gallery_max'];
	}

	/**
	 * Whether the current user may add a new listing of this type from the front end. Every
	 * type starts open to any signed-in, verified user; one marked "Only administrators can add"
	 * (the type's edit screen, Phase 133) is closed to everyone but administrators. Owners can
	 * still edit a listing of that type they already own, and administrators add them in wp-admin.
	 */
	public static function can_add( $post_type ) {
		$type = self::get( $post_type );
		if ( ! $type ) {
			return false;
		}
		return empty( $type['admin_only_submit'] ) || current_user_can( 'manage_options' );
	}

	/**
	 * Offers one package to a type, or stops offering it, without disturbing the rest of that
	 * type's Packages checklist. "Every package" is stored as NULL (so a package created later
	 * shows up by itself), so a type that offers them all stays NULL when this package is ticked
	 * for it, and gets the exact list when it isn't. The package editor's "Offered for these
	 * types" boxes use this (Phase 132).
	 */
	public static function set_package_offered( $post_type, $package_id, $offered ) {
		global $wpdb;
		$all = array_map( 'intval', wp_list_pluck( CD_Packages::all(), 'id' ) );
		$ids = CD_Packages::ids_for_type( $post_type );
		$ids = null === $ids ? $all : array_values( array_intersect( $ids, $all ) );
		$id  = (int) $package_id;
		if ( $offered && ! in_array( $id, $ids, true ) ) {
			$ids[] = $id;
		} elseif ( ! $offered ) {
			$ids = array_values( array_diff( $ids, array( $id ) ) );
		}
		$ids = array_values( array_unique( $ids ) );
		sort( $ids );
		sort( $all );
		$value = ( $ids === $all ) ? null : wp_json_encode( $ids );
		$wpdb->update( self::table_name(), array( 'package_ids' => $value ), array( 'post_type' => $post_type ) );
	}

	/**
	 * Package ID => Additional Images limit for each of the given packages, for the add-listing
	 * form and the admin screen to switch the upload box when the package choice changes.
	 *
	 * @param array[] $packages Package rows.
	 * @return array<int,int>
	 */
	public static function gallery_limits_for_packages( array $packages ) {
		$limits = array();
		foreach ( $packages as $package ) {
			$limits[ (int) $package['id'] ] = max( 0, min( 100, (int) ( $package['max_photos'] ?? 0 ) ) );
		}
		return $limits;
	}

	/**
	 * The directory type's own singular name ("Listing", "Event", "Business"…) for a post, a post
	 * ID or a post type key — so user-facing text says "Claim This Event" rather than a generic
	 * "listing". Falls back to "Listing" for anything that isn't a directory type.
	 *
	 * @param WP_Post|int|string $post_or_type
	 * @param bool               $lowercase For mid-sentence use ("this event").
	 */
	public static function singular_name( $post_or_type, $lowercase = false ) {
		if ( $post_or_type instanceof WP_Post ) {
			$post_type = $post_or_type->post_type;
		} elseif ( is_numeric( $post_or_type ) ) {
			$post_type = get_post_type( (int) $post_or_type );
		} else {
			$post_type = (string) $post_or_type;
		}
		$type = $post_type ? self::get( $post_type ) : null;
		$name = $type && '' !== $type['name_singular'] ? $type['name_singular'] : __( 'Listing', 'city-directory' );
		return $lowercase ? strtolower( $name ) : $name;
	}

	public static function is_registered( $post_type ) {
		return (bool) self::get( $post_type );
	}

	public static function default_post_type() {
		global $wpdb;
		$post_type = $wpdb->get_var( 'SELECT post_type FROM ' . self::table_name() . ' WHERE is_default = 1 AND active = 1 LIMIT 1' );
		if ( $post_type ) {
			return $post_type;
		}
		$first = self::all( true );
		return $first ? $first[0]['post_type'] : CD_DB::DEFAULT_POST_TYPE;
	}

	/**
	 * @return array{value:string,label:string}[] Every active type as a plain option list —
	 *         shared by CD_Shortcode_Builder and CD_Blocks so both offer identical choices.
	 */
	public static function select_options() {
		return array_map(
			static fn( $type ) => array( 'value' => $type['post_type'], 'label' => $type['name_plural'] ),
			self::all( true )
		);
	}

	public static function category_tax( $post_type ) {
		return $post_type . '_category';
	}

	public static function tag_tax( $post_type ) {
		return $post_type . '_tag';
	}

	public static function register_all() {
		foreach ( self::all( true ) as $type ) {
			self::register_post_type_for( $type );
			self::register_taxonomies_for( $type );
		}

		// Set by CD_DB when it creates a type outside a request that already flushes (the seeded
		// Events type, on an upgrade) — flushed here, right after every type is registered, so
		// that type's archive URL works immediately instead of 404ing until the next flush.
		if ( get_option( 'cd_flush_rewrite_rules' ) ) {
			delete_option( 'cd_flush_rewrite_rules' );
			flush_rewrite_rules();
		}
	}

	protected static function register_post_type_for( array $type ) {
		register_post_type(
			$type['post_type'],
			array(
				'labels'       => array(
					'name'          => $type['name_plural'],
					'singular_name' => $type['name_singular'],
					/* translators: %s: singular type name, e.g. "Business" */
					'add_new_item'  => sprintf( __( 'Add New %s', 'city-directory' ), $type['name_singular'] ),
					/* translators: %s: singular type name, e.g. "Business" */
					'edit_item'     => sprintf( __( 'Edit %s', 'city-directory' ), $type['name_singular'] ),
					/* translators: %s: plural type name, e.g. "Businesses" */
					'search_items'  => sprintf( __( 'Search %s', 'city-directory' ), $type['name_plural'] ),
				),
				'public'       => true,
				'has_archive'  => $type['slug'],
				'show_in_rest' => true,
				'menu_icon'    => self::valid_icon( $type['icon'] ),
				// Each type is its own top-level admin menu (with its own icon, and its Categories/
				// Tags underneath) rather than a sub-item of "City Directory", where WordPress never
				// draws icons. 26 = just after City Directory's own 25; WordPress bumps each later
				// type to the next free slot, so they appear in the types' own sort order.
				'show_in_menu'  => true,
				'menu_position' => 26,
				'rewrite'      => array( 'slug' => $type['slug'], 'with_front' => false ),
				'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt', 'comments', 'author' ),
			)
		);
	}

	protected static function register_taxonomies_for( array $type ) {
		register_taxonomy(
			self::category_tax( $type['post_type'] ),
			$type['post_type'],
			array(
				'labels'       => array(
					/* translators: %s: plural type name, e.g. "Businesses" */
					'name'          => sprintf( __( '%s Categories', 'city-directory' ), $type['name_plural'] ),
					/* translators: %s: singular type name, e.g. "Business" */
					'singular_name' => sprintf( __( '%s Category', 'city-directory' ), $type['name_singular'] ),
				),
				'hierarchical' => true,
				'show_in_rest' => true,
				// with_front false, like the type's own address: on a site whose permalinks start with a fixed word
				// (e.g. /blog/%postname%/) the category pages would otherwise live under /blog/.
				'rewrite'      => array( 'slug' => $type['slug'] . '-category', 'with_front' => false ),
			)
		);

		register_taxonomy(
			self::tag_tax( $type['post_type'] ),
			$type['post_type'],
			array(
				'labels'       => array(
					/* translators: %s: plural type name, e.g. "Businesses" */
					'name'          => sprintf( __( '%s Tags', 'city-directory' ), $type['name_plural'] ),
					/* translators: %s: singular type name, e.g. "Business" */
					'singular_name' => sprintf( __( '%s Tag', 'city-directory' ), $type['name_singular'] ),
				),
				'hierarchical' => false,
				'show_in_rest' => true,
				'rewrite'      => array( 'slug' => $type['slug'] . '-tag', 'with_front' => false ),
			)
		);
	}

	public static function on_delete_post( $post_id ) {
		if ( self::is_registered( get_post_type( $post_id ) ) ) {
			CD_DB::delete_details( $post_id );
		}
	}

	public static function deactivate() {
		flush_rewrite_rules();
	}

	protected static function unique_post_type_slug( $base ) {
		global $wpdb;
		$base = 'cd_' . substr( $base, 0, 17 );
		$slug = $base;
		$i    = 2;
		while ( $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::table_name() . ' WHERE post_type = %s', $slug ) ) ) {
			$suffix = (string) $i;
			$slug   = substr( $base, 0, 20 - strlen( $suffix ) ) . $suffix;
			$i++;
		}
		return $slug;
	}

	/**
	 * The Menu Icon picker (templates/admin/directory-types-list.php) — only on the Directory
	 * Types page itself.
	 */
	public static function enqueue_admin() {
		if ( ! isset( $_GET['page'] ) || self::MENU_SLUG !== $_GET['page'] ) {
			return;
		}
		wp_enqueue_style( 'cd-admin', CD_PLUGIN_URL . 'assets/css/city-directory-admin.css', array( 'dashicons' ), CD_VERSION );
		CD_Icons::enqueue_picker();
	}

	/**
	 * The icon picker (city-directory-icon-picker.js, Phase 55) for any form field: category,
	 * badge and custom field icons, and a type's menu icon. The text field is the submitted value;
	 * the picker only fills it in, from a searchable grid of Dashicons and Font Awesome that the
	 * script builds when it's first opened (CD_Icons::enqueue_picker() supplies the lists).
	 *
	 * @param bool   $allow_none Blank is allowed (no icon).
	 * @param string $sets       'all', or 'dashicons' where only WordPress's own icons work (a
	 *                           type's admin menu icon).
	 */
	public static function render_icon_picker( $name, $id, $current, $allow_none = true, $sets = 'all' ) {
		$current = (string) $current;
		?>
		<div class="cd-icon-picker" data-cd-icon-picker data-cd-icon-sets="<?php echo esc_attr( 'dashicons' === $sets ? 'dashicons' : 'all' ); ?>"<?php echo $allow_none ? ' data-cd-icon-default=""' : ''; ?>>
			<span class="cd-icon-preview" aria-hidden="true"><?php echo CD_Icons::html( $current ); // phpcs:ignore -- escaped in CD_Icons. ?></span>
			<input type="text" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" data-cd-icon-input class="regular-text" placeholder="<?php echo esc_attr( 'dashicons' === $sets ? 'dashicons-store' : 'fa-solid fa-store' ); ?>" value="<?php echo esc_attr( $current ); ?>" />
			<button type="button" class="button cd-icon-toggle" aria-expanded="false" aria-controls="<?php echo esc_attr( $id ); ?>-panel"><?php esc_html_e( 'Choose Icon', 'city-directory' ); ?></button>
			<div class="cd-icon-panel" id="<?php echo esc_attr( $id ); ?>-panel" hidden>
				<input type="search" class="cd-icon-search" placeholder="<?php esc_attr_e( 'Search icons (e.g. store, coffee, calendar)…', 'city-directory' ); ?>" aria-label="<?php esc_attr_e( 'Search icons', 'city-directory' ); ?>" />
				<div class="cd-icon-sets" role="group" aria-label="<?php esc_attr_e( 'Icon set', 'city-directory' ); ?>"></div>
				<div class="cd-icon-grid" role="listbox" aria-label="<?php esc_attr_e( 'Icons', 'city-directory' ); ?>"></div>
				<p class="cd-icon-empty" hidden></p>
			</div>
		</div>
		<?php
	}

	/**
	 * A Dashicons class name, or the default location pin. WordPress treats any menu_icon that
	 * isn't "dashicons-…", "none" or a data URI as an image URL, so a typo in the Menu Icon field
	 * would otherwise show a broken image in the admin sidebar.
	 */
	public static function valid_icon( $icon ) {
		$icon = trim( (string) $icon );
		return preg_match( '/^dashicons-[a-z0-9-]+$/', $icon ) ? $icon : 'dashicons-location-alt';
	}

	/**
	 * Every Dashicon this WordPress install actually ships, read from core's own dashicons.css
	 * (each icon is one `.dashicons-{name}:before` rule) rather than a hardcoded list that would
	 * drift as WordPress adds icons. Cached per request.
	 *
	 * @return string[] Full class names, e.g. "dashicons-store", sorted.
	 */
	public static function dashicon_names() {
		static $names = null;
		if ( null !== $names ) {
			return $names;
		}
		$names = array();
		$css   = ABSPATH . WPINC . '/css/dashicons.css';
		if ( is_readable( $css ) && preg_match_all( '/\.(dashicons-[a-z0-9-]+):before/', (string) file_get_contents( $css ), $matches ) ) {
			// dashicons-before is the helper class for icon-before-text markup, not an icon.
			$names = array_values( array_diff( array_unique( $matches[1] ), array( 'dashicons-before' ) ) );
			sort( $names );
		}
		return $names;
	}

	public static function add_menu() {
		add_menu_page(
			__( 'We Are City Hub', 'city-directory' ),
			__( 'We Are City Hub', 'city-directory' ),
			'manage_options',
			self::MENU_SLUG,
			array( __CLASS__, 'render_list_page' ),
			'dashicons-location-alt',
			25
		);
		add_submenu_page(
			self::MENU_SLUG,
			__( 'Custom Post Types', 'city-directory' ),
			__( 'Custom Post Types', 'city-directory' ),
			'manage_options',
			self::MENU_SLUG,
			array( __CLASS__, 'render_list_page' )
		);
	}

	public static function render_list_page() {
		$editing = isset( $_GET['edit'] ) ? self::get_by_id( (int) $_GET['edit'] ) : null;
		$types   = self::all( false );
		include CD_PLUGIN_DIR . 'templates/admin/directory-types-list.php';
	}

	public static function handle_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not authorized.', 'city-directory' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'cd_save_directory_type' );

		$id             = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		$name_singular  = sanitize_text_field( wp_unslash( $_POST['name_singular'] ?? '' ) );
		$name_plural    = sanitize_text_field( wp_unslash( $_POST['name_plural'] ?? '' ) );
		$slug           = sanitize_title( wp_unslash( $_POST['slug'] ?? '' ) ) ?: sanitize_title( $name_plural );
		$icon           = self::valid_icon( sanitize_text_field( wp_unslash( $_POST['icon'] ?? '' ) ) );
		$active         = ! empty( $_POST['active'] ) ? 1 : 0;
		$archive_page_id = (int) ( $_POST['archive_page_id'] ?? 0 ) ?: null;
		$single_page_id  = (int) ( $_POST['single_page_id'] ?? 0 ) ?: null;
		$facebook_autopost = ! empty( $_POST['facebook_autopost'] ) ? 1 : 0;
		$admin_only_submit = ! empty( $_POST['admin_only_submit'] ) ? 1 : 0;

		// Packages checklist: every box ticked (or no packages exist yet) saves NULL = "all
		// packages, including ones created later"; anything narrower saves the exact list.
		$package_ids = null;
		if ( ! empty( $_POST['cd_packages_submitted'] ) ) {
			$all_ids = array_map( 'intval', wp_list_pluck( CD_Packages::all(), 'id' ) );
			$picked  = array_values( array_intersect( $all_ids, array_map( 'intval', (array) ( $_POST['package_ids'] ?? array() ) ) ) );
			if ( count( $picked ) !== count( $all_ids ) ) {
				$package_ids = wp_json_encode( $picked );
			}
		}

		if ( '' === $name_singular || '' === $name_plural || '' === $slug ) {
			wp_die( esc_html__( 'Singular name, plural name, and slug are all required.', 'city-directory' ), '', array( 'response' => 400 ) );
		}

		global $wpdb;

		if ( $id ) {
			// Old addresses keep working after a slug change (Phase 51, CD_Redirects).
			$before = self::get_by_id( $id );
			if ( $before ) {
				CD_Redirects::remember_type_slug( $before['post_type'], $before['slug'], $slug );
				if ( $before['slug'] !== $slug ) {
					// This request registered the old slug's archive rules before the change; flush
					// again on the next request, with only the new slug registered, so the old
					// archive address stops serving and redirects instead.
					update_option( 'cd_flush_rewrite_rules', 1 );
				}
			}

			// post_type itself is immutable once created — only display/rewrite details change.
			// supports_events is deliberately never written here: there's no form control for
			// it anymore (the checkbox was removed so no type other than the seeded Events one
			// can ever get this capability), so leaving it out of this array leaves whatever
			// value is already in the database untouched, rather than silently resetting it.
			$wpdb->update(
				self::table_name(),
				array(
					'name_singular'   => $name_singular,
					'name_plural'     => $name_plural,
					'slug'            => $slug,
					'icon'            => $icon,
					'active'          => $active,
					'archive_page_id' => $archive_page_id,
					'single_page_id'  => $single_page_id,
					'facebook_autopost' => $facebook_autopost,
					'admin_only_submit' => $admin_only_submit,
					'package_ids'       => $package_ids,
					'updated_at'      => current_time( 'mysql' ),
				),
				array( 'id' => $id )
			);
		} else {
			$post_type   = self::unique_post_type_slug( sanitize_key( $name_singular ) );
			$is_first    = 0 === (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . self::table_name() );
			$sort_order  = (int) $wpdb->get_var( 'SELECT COALESCE(MAX(sort_order), 0) FROM ' . self::table_name() ) + 1;

			$wpdb->insert(
				self::table_name(),
				array(
					'post_type'       => $post_type,
					'name_singular'   => $name_singular,
					'name_plural'     => $name_plural,
					'slug'            => $slug,
					'icon'            => $icon,
					'is_default'      => $is_first ? 1 : 0,
					'active'          => $active,
					'sort_order'      => $sort_order,
					'archive_page_id' => $archive_page_id,
					'single_page_id'  => $single_page_id,
					'supports_events' => 0, // no form control for this anymore — only the seeded Events type has it.
					'facebook_autopost' => $facebook_autopost,
					'admin_only_submit' => $admin_only_submit,
					'package_ids'       => $package_ids,
					'created_at'      => current_time( 'mysql' ),
					'updated_at'      => current_time( 'mysql' ),
				)
			);

			CD_DB::create_details_table( $post_type );

			$clone_from = sanitize_key( $_POST['clone_from'] ?? '' );
			if ( $clone_from && self::get( $clone_from ) ) {
				CD_Custom_Fields::clone_fields( $clone_from, $post_type );
			}
		}

		// register_all() already ran on this request's own init hook, before this row
		// existed (or before its slug/labels changed) — flush_rewrite_rules() only bakes in
		// whatever's registered *right now* in this same request, so without re-registering
		// this exact type first, the flush would cache rewrite rules that are missing (or
		// stale for) the type just saved, and its archive URL would 404 until some later,
		// unrelated request happened to trigger another flush.
		$type = self::get_by_id( $id ) ?: self::get( $post_type );
		self::register_post_type_for( $type );
		self::register_taxonomies_for( $type );
		flush_rewrite_rules();

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::MENU_SLUG . '&saved=1' ) );
		exit;
	}

	public static function handle_delete() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not authorized.', 'city-directory' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'cd_delete_directory_type' );

		$id   = (int) ( $_POST['id'] ?? 0 );
		$type = self::get_by_id( $id );
		if ( ! $type ) {
			wp_die( esc_html__( 'Custom post type not found.', 'city-directory' ), '', array( 'response' => 404 ) );
		}

		if ( count( self::all( true ) ) <= 1 ) {
			wp_die( esc_html__( 'You can\'t delete the only remaining custom post type.', 'city-directory' ), '', array( 'response' => 400, 'back_link' => true ) );
		}

		$counts     = (array) wp_count_posts( $type['post_type'] );
		$post_count = array_sum( $counts );
		if ( $post_count > 0 ) {
			wp_die(
				esc_html__( 'This custom post type still has listings assigned to it and cannot be deleted. Deactivate it instead, or move/delete its listings first.', 'city-directory' ),
				'',
				array( 'response' => 400, 'back_link' => true )
			);
		}

		global $wpdb;
		$table = CD_DB::table_name( $type['post_type'] );
		$wpdb->query( "DROP TABLE IF EXISTS {$table}" );
		$wpdb->delete( CD_Custom_Fields::table_name(), array( 'post_type' => $type['post_type'] ) );
		$wpdb->delete( self::table_name(), array( 'id' => $id ) );

		if ( $type['is_default'] ) {
			$remaining = self::all( true );
			if ( $remaining ) {
				$wpdb->update( self::table_name(), array( 'is_default' => 1 ), array( 'id' => $remaining[0]['id'] ) );
			}
		}

		flush_rewrite_rules();

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::MENU_SLUG . '&deleted=1' ) );
		exit;
	}

	public static function handle_set_default() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not authorized.', 'city-directory' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'cd_set_default_directory_type' );

		global $wpdb;
		$id = (int) ( $_POST['id'] ?? 0 );
		$wpdb->query( 'UPDATE ' . self::table_name() . ' SET is_default = 0' );
		$wpdb->update( self::table_name(), array( 'is_default' => 1 ), array( 'id' => $id ) );

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::MENU_SLUG . '&default_set=1' ) );
		exit;
	}
}

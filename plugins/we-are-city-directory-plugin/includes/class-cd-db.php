<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Structured, searchable listing fields (address, lat/lng, phone, hours...) live in their
 * own table rather than postmeta — postmeta can't be indexed for the range/radius queries
 * search relies on, and a single joined table keeps that query to one pass over one index.
 */
class CD_DB {

	/**
	 * Every directory type's details table is named from its post_type key, stripping a
	 * leading "cd_" so it isn't doubled (cd_listing -> wp_cd_listing_details, exactly the
	 * table this plugin has always used; cd_business -> wp_cd_business_details, etc.).
	 */
	public static function table_name( $post_type ) {
		global $wpdb;
		$slug = ( 0 === strpos( $post_type, 'cd_' ) ) ? substr( $post_type, 3 ) : $post_type;
		// A hyphen is legal in a type's key but not in an unquoted table name, so the table for
		// cd_non-profit never got created and adding it a custom field failed (Phase 131).
		$slug = str_replace( '-', '_', $slug );
		return $wpdb->prefix . 'cd_' . $slug . '_details';
	}

	/**
	 * Makes sure every directory type has its details table. A type whose key holds a hyphen
	 * (Non-Profits) used to be named with it, which SQL rejects unquoted, so its table was never
	 * created. Now named with an underscore; this creates whatever is missing, and moves an old
	 * hyphen-named table across if one ever did exist. Safe to call repeatedly.
	 */
	public static function ensure_details_tables() {
		global $wpdb;
		foreach ( CD_Directory_Types::all( false ) as $type ) {
			$post_type = $type['post_type'];
			$table     = self::table_name( $post_type );
			if ( $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) ) {
				continue;
			}
			$old = $wpdb->prefix . 'cd_' . ( ( 0 === strpos( $post_type, 'cd_' ) ) ? substr( $post_type, 3 ) : $post_type ) . '_details';
			if ( $old !== $table && $old === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', str_replace( '_', '\\_', $old ) ) ) ) {
				$wpdb->query( "RENAME TABLE `{$old}` TO `{$table}`" ); // phpcs:ignore -- names built from the prefix and the type key.
				continue;
			}
			self::create_details_table( $post_type );
		}
	}

	/**
	 * The columns every directory type gets unconditionally, regardless of its own custom
	 * fields — geolocation, ratings, and paid-package state all apply the same way across
	 * every type, so these are never exposed as removable custom fields.
	 */
	public static function base_columns_sql() {
		return "listing_id BIGINT UNSIGNED NOT NULL,
			address_line1 VARCHAR(255) NOT NULL DEFAULT '',
			address_line2 VARCHAR(255) NOT NULL DEFAULT '',
			city VARCHAR(100) NOT NULL DEFAULT '',
			region VARCHAR(100) NOT NULL DEFAULT '',
			postal_code VARCHAR(20) NOT NULL DEFAULT '',
			country VARCHAR(100) NOT NULL DEFAULT '',
			lat DECIMAL(10,7) DEFAULT NULL,
			lng DECIMAL(10,7) DEFAULT NULL,
			geocode_status VARCHAR(20) NOT NULL DEFAULT 'pending',
			rating_avg DECIMAL(3,2) DEFAULT NULL,
			rating_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
			package_id BIGINT UNSIGNED DEFAULT NULL,
			featured TINYINT(1) NOT NULL DEFAULT 0,
			allow_external_links TINYINT(1) NOT NULL DEFAULT 0,
			private_address TINYINT(1) NOT NULL DEFAULT 0,
			facebook_post_id VARCHAR(64) DEFAULT NULL,
			facebook_posted_at DATETIME DEFAULT NULL,
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (listing_id),
			KEY lat_lng (lat, lng),
			KEY city (city),
			KEY rating_avg (rating_avg),
			KEY featured (featured)";
	}

	/**
	 * Adds allow_external_links to every already-existing type's table — needed because this
	 * column was added to base_columns_sql() after cd_business/cd_event's tables already
	 * existed (dbDelta's own diffing only re-processes cd_listing's table, the one still built
	 * from the big multi-table $sql string in maybe_upgrade() below). Safe to call repeatedly.
	 */
	public static function ensure_linking_column() {
		global $wpdb;
		foreach ( CD_Directory_Types::all( false ) as $type ) {
			$table            = self::table_name( $type['post_type'] );
			$existing_columns = $wpdb->get_col( "SHOW COLUMNS FROM {$table}", 0 );
			if ( ! in_array( 'allow_external_links', $existing_columns, true ) ) {
				$wpdb->query( "ALTER TABLE {$table} ADD COLUMN `allow_external_links` TINYINT(1) NOT NULL DEFAULT 0" );
			}
		}
	}

	/**
	 * Same reasoning and same pattern as ensure_linking_column() above, for the two columns
	 * CD_Facebook needs (facebook_post_id/facebook_posted_at) — added to base_columns_sql()
	 * after every existing type's table was already created. Safe to call repeatedly.
	 */
	public static function ensure_facebook_columns() {
		global $wpdb;
		foreach ( CD_Directory_Types::all( false ) as $type ) {
			$table            = self::table_name( $type['post_type'] );
			$existing_columns = $wpdb->get_col( "SHOW COLUMNS FROM {$table}", 0 );
			if ( ! in_array( 'facebook_post_id', $existing_columns, true ) ) {
				$wpdb->query( "ALTER TABLE {$table} ADD COLUMN `facebook_post_id` VARCHAR(64) DEFAULT NULL" );
			}
			if ( ! in_array( 'facebook_posted_at', $existing_columns, true ) ) {
				$wpdb->query( "ALTER TABLE {$table} ADD COLUMN `facebook_posted_at` DATETIME DEFAULT NULL" );
			}
		}
	}

	/**
	 * Same reasoning and same pattern as ensure_linking_column()/ensure_facebook_columns()
	 * above, for the private_address column a listing's owner (the site owner, not the
	 * listing's claimant) can use to keep an address off every public map while the listing
	 * itself keeps showing normally. Safe to call repeatedly.
	 */
	public static function ensure_private_address_column() {
		global $wpdb;
		foreach ( CD_Directory_Types::all( false ) as $type ) {
			$table            = self::table_name( $type['post_type'] );
			$existing_columns = $wpdb->get_col( "SHOW COLUMNS FROM {$table}", 0 );
			if ( ! in_array( 'private_address', $existing_columns, true ) ) {
				$wpdb->query( "ALTER TABLE {$table} ADD COLUMN `private_address` TINYINT(1) NOT NULL DEFAULT 0" );
			}
		}
	}

	/**
	 * Phase 50: one JSON `settings` column on the custom fields table for every per-field option
	 * added from then on (display places, placeholder, default, admin-only, icon, validation,
	 * condition — see CD_Custom_Fields::setting_defaults()). Safe to call repeatedly.
	 */
	public static function ensure_field_settings_column() {
		global $wpdb;
		$table   = CD_Custom_Fields::table_name();
		$columns = $wpdb->get_col( "SHOW COLUMNS FROM {$table}", 0 );
		if ( $columns && ! in_array( 'settings', $columns, true ) ) {
			$wpdb->query( "ALTER TABLE {$table} ADD COLUMN `settings` LONGTEXT DEFAULT NULL" );
		}
	}

	/**
	 * Same reasoning and same pattern as the ensure_*_column() methods above, for the two new
	 * columns on wp_cd_packages (max_photos, badge_term_ids) added after that table already
	 * existed. Packages is a single shared table (not one per directory type), so this only
	 * needs to check it once, not loop every directory type. Safe to call repeatedly.
	 *
	 * Also drops the old is_featured column here — the badge system (CD_Badges) fully replaces
	 * what it did (a package's badge_term_ids now drives which badge(s), if any, a listing gets,
	 * and any badge can be marked "boost to top" rather than that being hardcoded to one flag).
	 * Confirmed zero real rows used it before dropping — no data to migrate.
	 */
	/**
	 * Columns added to wp_cd_subscriptions after it already existed on live sites, added the
	 * same way as the ones above:
	 * - cancel_at (Phase 52): when a paid plan the owner switched to free ends.
	 * - scheduled_package_id, stripe_schedule_id (Phase 53): a move to a cheaper package waiting
	 *   for the end of the paid period, and the Stripe subscription schedule that will make it.
	 */
	public static function ensure_subscription_columns() {
		global $wpdb;
		$table   = CD_Subscriptions::table_name();
		$columns = $wpdb->get_col( "SHOW COLUMNS FROM {$table}", 0 );
		if ( ! $columns ) {
			return;
		}
		$wanted = array(
			'cancel_at'            => 'DATETIME DEFAULT NULL',
			'scheduled_package_id' => 'BIGINT UNSIGNED DEFAULT NULL',
			'stripe_schedule_id'   => 'VARCHAR(191) DEFAULT NULL',
		);
		foreach ( $wanted as $column => $definition ) {
			if ( ! in_array( $column, $columns, true ) ) {
				$wpdb->query( "ALTER TABLE {$table} ADD COLUMN `{$column}` {$definition}" );
			}
		}
	}

	public static function ensure_package_columns() {
		global $wpdb;
		$table            = CD_Packages::table_name();
		$existing_columns = $wpdb->get_col( "SHOW COLUMNS FROM {$table}", 0 );
		if ( ! in_array( 'max_photos', $existing_columns, true ) ) {
			$wpdb->query( "ALTER TABLE {$table} ADD COLUMN `max_photos` SMALLINT UNSIGNED NOT NULL DEFAULT 0" );
		}
		if ( in_array( 'is_featured', $existing_columns, true ) ) {
			$wpdb->query( "ALTER TABLE {$table} DROP COLUMN `is_featured`" );
		}
		if ( ! in_array( 'badge_term_ids', $existing_columns, true ) ) {
			$wpdb->query( "ALTER TABLE {$table} ADD COLUMN `badge_term_ids` LONGTEXT DEFAULT NULL" );
		}
		// Phase 71: posts per week for each package (0 = unlimited, so nothing changes until set).
		// The Phase 70 columns listing_limit and limit_period stay in the table but are no longer used.
		if ( ! in_array( 'post_limit', $existing_columns, true ) ) {
			$wpdb->query( "ALTER TABLE {$table} ADD COLUMN `post_limit` SMALLINT UNSIGNED NOT NULL DEFAULT 0" );
		}
	}

	/**
	 * Creates a brand-new directory type's details table with just the base columns above —
	 * called by CD_Directory_Types::handle_save() when a new type is added. Any cloned custom
	 * fields are added as real columns separately, by CD_Custom_Fields::clone_fields().
	 */
	public static function create_details_table( $post_type ) {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table_name      = self::table_name( $post_type );
		$charset_collate = $wpdb->get_charset_collate();
		dbDelta( "CREATE TABLE {$table_name} (" . self::base_columns_sql() . ") {$charset_collate};" );
	}

	public static function activate() {
		self::maybe_upgrade();
		CD_Directory_Types::register_all();
		flush_rewrite_rules();
	}

	/**
	 * The built-in default type's key. It was `cd_listing` ("Listing") until Phase 44, when it
	 * became `cd_business` ("Business"): businesses and events are what a city directory is
	 * mostly about. maybe_rename_listing_type() moves an older site over.
	 */
	const DEFAULT_POST_TYPE = 'cd_business';

	public static function maybe_upgrade() {
		if ( get_option( 'cd_db_version' ) === CD_DB_VERSION ) {
			return;
		}

		global $wpdb;
		// Before dbDelta() below, which would otherwise create an empty cd_business table first.
		self::maybe_rename_listing_type();

		$table_name      = self::table_name( self::DEFAULT_POST_TYPE );
		$charset_collate = $wpdb->get_charset_collate();

		// The default type's table keeps its original, non-generic column list (phone/website/
		// email/price_range/hours baked in directly) rather than only the generic base columns —
		// this table already exists in production shape and dbDelta() only ever adds columns,
		// never drops them, so nothing here can lose data. Those five columns are then seeded
		// as ordinary wp_cd_custom_fields rows below, which is what makes them editable/
		// removable/clonable through the new admin UI instead of being permanently hardcoded.
		$sql = "CREATE TABLE {$table_name} (
			" . self::base_columns_sql() . ",
			phone VARCHAR(50) NOT NULL DEFAULT '',
			website VARCHAR(255) NOT NULL DEFAULT '',
			email VARCHAR(255) NOT NULL DEFAULT '',
			price_range TINYINT DEFAULT NULL,
			hours LONGTEXT DEFAULT NULL
		) {$charset_collate};";

		$packages_table = CD_Packages::table_name();
		$sql           .= "CREATE TABLE {$packages_table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			name VARCHAR(191) NOT NULL,
			description TEXT DEFAULT NULL,
			price_cents INT UNSIGNED NOT NULL DEFAULT 0,
			billing_interval VARCHAR(10) NOT NULL DEFAULT '',
			max_categories SMALLINT UNSIGNED NOT NULL DEFAULT 0,
			max_photos SMALLINT UNSIGNED NOT NULL DEFAULT 0,
			badge_term_ids LONGTEXT DEFAULT NULL,
			listing_limit SMALLINT UNSIGNED NOT NULL DEFAULT 0,
			limit_period VARCHAR(10) NOT NULL DEFAULT '',
			post_limit SMALLINT UNSIGNED NOT NULL DEFAULT 0,
			stripe_product_id VARCHAR(191) DEFAULT NULL,
			stripe_price_id VARCHAR(191) DEFAULT NULL,
			active TINYINT(1) NOT NULL DEFAULT 1,
			sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id)
		) {$charset_collate};";

		// fallback_package_id: set only while a free listing is mid-upgrade to a paid package —
		// holds the free package to revert to if the upgrade is abandoned/fails outright, so a
		// listing that already worked fine on the free tier never gets disrupted by a failed
		// upgrade attempt. See CD_Subscriptions::update_from_stripe_subscription().
		$subscriptions_table = CD_Subscriptions::table_name();
		$sql                 .= "CREATE TABLE {$subscriptions_table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			listing_id BIGINT UNSIGNED NOT NULL,
			user_id BIGINT UNSIGNED NOT NULL,
			package_id BIGINT UNSIGNED NOT NULL,
			fallback_package_id BIGINT UNSIGNED DEFAULT NULL,
			stripe_customer_id VARCHAR(191) DEFAULT NULL,
			stripe_subscription_id VARCHAR(191) DEFAULT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'incomplete',
			current_period_end DATETIME DEFAULT NULL,
			cancel_at DATETIME DEFAULT NULL,
			scheduled_package_id BIGINT UNSIGNED DEFAULT NULL,
			stripe_schedule_id VARCHAR(191) DEFAULT NULL,
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY listing_id (listing_id),
			KEY stripe_subscription_id (stripe_subscription_id),
			KEY user_id (user_id)
		) {$charset_collate};";

		$directory_types_table = CD_Directory_Types::table_name();
		$sql                  .= "CREATE TABLE {$directory_types_table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			post_type VARCHAR(20) NOT NULL,
			name_singular VARCHAR(100) NOT NULL,
			name_plural VARCHAR(100) NOT NULL,
			slug VARCHAR(100) NOT NULL,
			icon VARCHAR(50) NOT NULL DEFAULT 'dashicons-location-alt',
			is_default TINYINT(1) NOT NULL DEFAULT 0,
			active TINYINT(1) NOT NULL DEFAULT 1,
			sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
			archive_page_id BIGINT UNSIGNED DEFAULT NULL,
			single_page_id BIGINT UNSIGNED DEFAULT NULL,
			supports_events TINYINT(1) NOT NULL DEFAULT 0,
			facebook_autopost TINYINT(1) NOT NULL DEFAULT 0,
			admin_only_submit TINYINT(1) NOT NULL DEFAULT 0,
			package_ids LONGTEXT DEFAULT NULL,
			field_labels LONGTEXT DEFAULT NULL,
			form_settings LONGTEXT DEFAULT NULL,
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY post_type (post_type)
		) {$charset_collate};";

		$custom_fields_table = CD_Custom_Fields::table_name();
		$sql                .= "CREATE TABLE {$custom_fields_table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			post_type VARCHAR(20) NOT NULL,
			field_key VARCHAR(64) NOT NULL,
			label VARCHAR(150) NOT NULL,
			field_type VARCHAR(20) NOT NULL,
			options LONGTEXT DEFAULT NULL,
			is_required TINYINT(1) NOT NULL DEFAULT 0,
			is_searchable TINYINT(1) NOT NULL DEFAULT 0,
			help_text TEXT DEFAULT NULL,
			package_ids LONGTEXT DEFAULT NULL,
			sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY post_type_field_key (post_type, field_key)
		) {$charset_collate};";

		// The Field Master List (CD_Field_Library): reusable field definitions that get *copied*
		// onto a directory type's form. Not tied to any details table — no columns of its own.
		$field_library_table = CD_Field_Library::table_name();
		$sql                .= "CREATE TABLE {$field_library_table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			section VARCHAR(20) NOT NULL DEFAULT 'custom',
			field_key VARCHAR(64) NOT NULL,
			label VARCHAR(150) NOT NULL,
			field_type VARCHAR(20) NOT NULL,
			options LONGTEXT DEFAULT NULL,
			help_text TEXT DEFAULT NULL,
			icon VARCHAR(50) NOT NULL DEFAULT '',
			sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY field_key (field_key)
		) {$charset_collate};";

		$claims_table = CD_Claims::table_name();
		$sql         .= "CREATE TABLE {$claims_table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			listing_id BIGINT UNSIGNED NOT NULL,
			user_id BIGINT UNSIGNED NOT NULL,
			name VARCHAR(150) NOT NULL DEFAULT '',
			email VARCHAR(255) NOT NULL DEFAULT '',
			phone VARCHAR(50) NOT NULL DEFAULT '',
			note TEXT DEFAULT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'pending_confirmation',
			confirmed_at DATETIME DEFAULT NULL,
			resolved_at DATETIME DEFAULT NULL,
			resolved_by BIGINT UNSIGNED DEFAULT NULL,
			auto_approved TINYINT(1) NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY listing_id (listing_id),
			KEY user_id (user_id),
			KEY status (status)
		) {$charset_collate};";

		// purpose: 'account' (new-user email verification) or 'claim' (confirms a specific
		// claims row — see CD_Claims::confirm_claim()). One shared token mechanism for both,
		// since they're the same "prove you control this email" primitive either way.
		$tokens_table = CD_Email_Verification::table_name();
		$sql         .= "CREATE TABLE {$tokens_table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			user_id BIGINT UNSIGNED NOT NULL,
			token VARCHAR(64) NOT NULL,
			purpose VARCHAR(20) NOT NULL,
			claim_id BIGINT UNSIGNED DEFAULT NULL,
			expires_at DATETIME NOT NULL,
			used_at DATETIME DEFAULT NULL,
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY token (token),
			KEY user_id (user_id)
		) {$charset_collate};";

		// listing_id_a/b are always stored with the smaller post ID first (normalized in
		// CD_Listing_Links::link()) so a link between A and B can never be stored twice as two
		// separate rows depending on which side initiated it — the UNIQUE key relies on that.
		$links_table = CD_Listing_Links::table_name();
		$sql        .= "CREATE TABLE {$links_table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			listing_id_a BIGINT UNSIGNED NOT NULL,
			listing_id_b BIGINT UNSIGNED NOT NULL,
			created_by BIGINT UNSIGNED NOT NULL,
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY link_pair (listing_id_a, listing_id_b),
			KEY listing_id_a (listing_id_a),
			KEY listing_id_b (listing_id_b)
		) {$charset_collate};";

		// One shared log across every directory type (not per-type like the details tables) —
		// a Google Place ID is globally unique regardless of which type it was imported into, so
		// one UNIQUE key here is enough to prevent re-importing the same business twice even if a
		// second import run targets a different directory type. See CD_Google_Places_Import.
		$places_import_log_table = CD_Google_Places_Import::table_name();
		$sql                    .= "CREATE TABLE {$places_import_log_table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			place_id VARCHAR(255) NOT NULL,
			business_name VARCHAR(255) NOT NULL DEFAULT '',
			post_id BIGINT UNSIGNED DEFAULT NULL,
			post_type VARCHAR(20) NOT NULL DEFAULT '',
			status VARCHAR(20) NOT NULL DEFAULT 'pending',
			message TEXT DEFAULT NULL,
			imported_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY place_id (place_id)
		) {$charset_collate};";

		// "Report this listing" (Phase 49, CD_Reports).
		$reports_table = CD_Reports::table_name();
		$sql          .= "CREATE TABLE {$reports_table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			listing_id BIGINT UNSIGNED NOT NULL,
			reason VARCHAR(20) NOT NULL,
			message TEXT DEFAULT NULL,
			reporter_name VARCHAR(150) NOT NULL DEFAULT '',
			reporter_email VARCHAR(190) NOT NULL DEFAULT '',
			user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			status VARCHAR(20) NOT NULL DEFAULT 'new',
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			resolved_at DATETIME DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY listing_id (listing_id),
			KEY status (status)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );

		if ( get_option( 'cd_listing_table_copy_pending' ) ) {
			self::copy_details_table( self::table_name( 'cd_listing' ), self::table_name( self::DEFAULT_POST_TYPE ) );
		}

		self::maybe_seed_default_directory_type();
		self::maybe_seed_events_type();
		self::maybe_default_facebook_autopost_on();
		CD_Field_Library::maybe_seed();
		self::maybe_grandfather_existing_users_as_verified();
		self::ensure_details_tables();
		self::ensure_linking_column();
		self::ensure_facebook_columns();
		self::ensure_private_address_column();
		self::ensure_field_settings_column();
		self::ensure_package_columns();
		self::ensure_subscription_columns();
		self::maybe_move_photo_limits_to_gallery_field();
		self::maybe_move_photo_limits_back_to_packages();
		CD_Packages::maybe_seed_default();
		CD_Field_Library::maybe_add_claim_field();
		CD_Field_Library::maybe_add_facebook_posts_entry();

		update_option( 'cd_db_version', CD_DB_VERSION );
	}

	/**
	 * Phase 39 moved the photo limit off packages (their max_photos column is no longer used)
	 * onto each type's Additional Images field (CD_Directory_Types::form_settings()), and made
	 * that field one that can be shown for some packages only. Once per site: a type whose
	 * packages had limits gets the largest one as its Max photos, and when some of those packages
	 * allowed no gallery at all, Additional Images is shown only for the ones that did. Types
	 * without any limits on file keep the defaults (10 photos, every package).
	 */
	protected static function maybe_move_photo_limits_to_gallery_field() {
		if ( get_option( 'cd_gallery_limits_moved' ) ) {
			return;
		}
		foreach ( CD_Directory_Types::all() as $type ) {
			$packages = CD_Packages::for_type( $type['post_type'], false );
			$limits   = array_map( static fn( $p ) => (int) ( $p['max_photos'] ?? 0 ), $packages );
			if ( ! $limits || ! max( $limits ) ) {
				continue;
			}
			$with_gallery = array_values( array_map( static fn( $p ) => (int) $p['id'], array_filter( $packages, static fn( $p ) => (int) ( $p['max_photos'] ?? 0 ) > 0 ) ) );
			CD_Directory_Types::save_form_settings(
				$type['post_type'],
				array(
					'gallery_max'      => max( $limits ),
					'gallery_packages' => count( $with_gallery ) === count( $packages ) ? null : $with_gallery,
				)
			);
		}
		update_option( 'cd_gallery_limits_moved', 1 );
	}

	/**
	 * Phase 132, once per site: the Additional Images limit is set on each package again (the
	 * "Additional photos" box in the package editor). Each package starts with what it already
	 * allows today: for every type that offers it, the type's Max photos when the package was
	 * included in the type's Additional Images row, or 0 when it wasn't; the largest of those
	 * across types. A package no type offers keeps the default of 10. Nothing changes for anyone
	 * until an administrator edits a package.
	 */
	protected static function maybe_move_photo_limits_back_to_packages() {
		if ( get_option( 'cd_photo_limits_on_packages' ) ) {
			return;
		}
		global $wpdb;
		$table = CD_Packages::table_name();
		foreach ( CD_Packages::all( false ) as $package ) {
			$best = null;
			foreach ( CD_Directory_Types::all( false ) as $type ) {
				if ( ! CD_Packages::is_offered_for_type( (int) $package['id'], $type['post_type'] ) ) {
					continue;
				}
				$settings = CD_Directory_Types::form_settings( $type['post_type'] );
				$limit    = ( null === $settings['gallery_packages'] || in_array( (int) $package['id'], $settings['gallery_packages'], true ) ) ? (int) $settings['gallery_max'] : 0;
				$best     = null === $best ? $limit : max( $best, $limit );
			}
			$wpdb->update( $table, array( 'max_photos' => null === $best ? 10 : min( 100, $best ) ), array( 'id' => (int) $package['id'] ) );
		}
		update_option( 'cd_photo_limits_on_packages', 1 );
	}

	/**
	 * Phase 44, once per site: moves the old default type `cd_listing` to `cd_business`, before
	 * anything else in the upgrade runs. Everything keyed by the type key moves with it — the
	 * type's row (its default names Listing/Listings/listings become Business/Businesses/
	 * businesses; names the owner changed are kept), its fields, its details table, its posts,
	 * its category and tag taxonomies, Google Places import history, nav-menu items pointing at its
	 * archive or categories, and the key where a page picked it in a shortcode, block or Divi
	 * module (`post_type="cd_listing"` and the like — the exact quoted key only). A site that
	 * never had cd_listing, or already has a cd_business type, is left alone.
	 */
	protected static function maybe_rename_listing_type() {
		if ( get_option( 'cd_listing_renamed_to_business' ) ) {
			return;
		}
		global $wpdb;
		$types_table = CD_Directory_Types::table_name();
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $types_table ) ) !== $types_table ) {
			update_option( 'cd_listing_renamed_to_business', 1 ); // Fresh install: nothing to move.
			return;
		}
		$old = 'cd_listing';
		$new = self::DEFAULT_POST_TYPE;
		if ( ! CD_Directory_Types::get( $old ) || CD_Directory_Types::get( $new ) ) {
			update_option( 'cd_listing_renamed_to_business', 1 );
			return;
		}

		$old_table = self::table_name( $old );
		$new_table = self::table_name( $new );
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $old_table ) ) === $old_table
			&& $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $new_table ) ) !== $new_table ) {
			$wpdb->query( "ALTER TABLE {$old_table} RENAME TO {$new_table}" ); // phpcs:ignore -- table names built from fixed keys.
			// Some database layers (WordPress's SQLite integration) accept the statement without
			// renaming. Then the rows are copied instead, once dbDelta() has created the new table
			// (copy_details_table(), called from maybe_upgrade()).
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $new_table ) ) !== $new_table ) {
				update_option( 'cd_listing_table_copy_pending', 1 );
			}
		}

		$type = CD_Directory_Types::get( $old );
		$wpdb->update(
			$types_table,
			array(
				'post_type'     => $new,
				'name_singular' => 'Listing' === $type['name_singular'] ? __( 'Business', 'city-directory' ) : $type['name_singular'],
				'name_plural'   => 'Listings' === $type['name_plural'] ? __( 'Businesses', 'city-directory' ) : $type['name_plural'],
				'slug'          => 'listings' === $type['slug'] ? 'businesses' : $type['slug'],
				'icon'          => 'dashicons-location-alt' === $type['icon'] ? 'dashicons-store' : $type['icon'],
				'updated_at'    => current_time( 'mysql' ),
			),
			array( 'post_type' => $old )
		);
		$wpdb->update( CD_Custom_Fields::table_name(), array( 'post_type' => $new ), array( 'post_type' => $old ) );
		$history = CD_Google_Places_Import::table_name();
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $history ) ) === $history ) {
			$wpdb->update( $history, array( 'post_type' => $new ), array( 'post_type' => $old ) );
		}

		$wpdb->update( $wpdb->posts, array( 'post_type' => $new ), array( 'post_type' => $old ) );
		foreach ( array( '_category', '_tag' ) as $suffix ) {
			$wpdb->update( $wpdb->term_taxonomy, array( 'taxonomy' => $new . $suffix ), array( 'taxonomy' => $old . $suffix ) );
			delete_option( $old . $suffix . '_children' );
			$wpdb->update( $wpdb->postmeta, array( 'meta_value' => $new . $suffix ), array( 'meta_key' => '_menu_item_object', 'meta_value' => $old . $suffix ) );
		}
		$wpdb->update( $wpdb->postmeta, array( 'meta_value' => $new ), array( 'meta_key' => '_menu_item_object', 'meta_value' => $old ) );

		// Pages, posts, reusable blocks, templates and Divi layouts that picked the type by key.
		$content_ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type NOT IN (%s) AND post_content LIKE %s", $new, '%' . $wpdb->esc_like( $old ) . '%' ) );
		foreach ( $content_ids as $content_id ) {
			$content = (string) get_post_field( 'post_content', $content_id, 'raw' );
			$updated = preg_replace( '/(["\'])' . $old . '\1/', '${1}' . $new . '${1}', $content );
			$updated = str_replace( '\u0022' . $old . '\u0022', '\u0022' . $new . '\u0022', $updated );
			if ( $updated !== $content ) {
				$wpdb->update( $wpdb->posts, array( 'post_content' => $updated ), array( 'ID' => (int) $content_id ) );
				clean_post_cache( (int) $content_id );
			}
		}

		wp_cache_flush();
		update_option( 'cd_flush_rewrite_rules', 1 );
		update_option( 'cd_listing_renamed_to_business', 1 );
	}

	/**
	 * The fallback for maybe_rename_listing_type() when the database couldn't rename the details
	 * table: adds any column the old table has and the new one lacks (the type's own custom
	 * fields), copies every row across, and drops the old table once the counts match.
	 */
	protected static function copy_details_table( $old_table, $new_table ) {
		global $wpdb;
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $old_table ) ) !== $old_table ) {
			delete_option( 'cd_listing_table_copy_pending' );
			return;
		}
		$old_cols = $wpdb->get_results( "DESCRIBE {$old_table}", ARRAY_A ); // phpcs:ignore -- fixed table names.
		$new_cols = array_map( 'strtolower', (array) $wpdb->get_col( "DESCRIBE {$new_table}" ) ); // phpcs:ignore
		$copy     = array();
		foreach ( $old_cols as $col ) {
			$name = $col['Field'];
			if ( ! in_array( strtolower( $name ), $new_cols, true ) ) {
				$wpdb->query( "ALTER TABLE {$new_table} ADD COLUMN `{$name}` {$col['Type']} NULL" ); // phpcs:ignore -- names/types read from the table itself.
			}
			$copy[] = '`' . $name . '`';
		}
		$list = implode( ', ', $copy );
		$wpdb->query( "DELETE FROM {$new_table}" ); // phpcs:ignore -- new table is empty or a partial earlier copy.
		$wpdb->query( "INSERT INTO {$new_table} ({$list}) SELECT {$list} FROM {$old_table}" ); // phpcs:ignore
		if ( (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$new_table}" ) === (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$old_table}" ) ) { // phpcs:ignore
			$wpdb->query( "DROP TABLE {$old_table}" ); // phpcs:ignore
			delete_option( 'cd_listing_table_copy_pending' );
		}
	}

	/**
	 * Seeds the default Business type (`cd_business`) as the first directory-type row (and its
	 * five pre-existing columns as ordinary custom-field rows) — on a fresh install it seeds
	 * immediately so the directory works with no manual setup step, and on every later upgrade
	 * it's a no-op. Before Phase 44 this was "Listing" (`cd_listing`); an older site's type is
	 * renamed by maybe_rename_listing_type() instead.
	 */
	protected static function maybe_seed_default_directory_type() {
		if ( CD_Directory_Types::get( self::DEFAULT_POST_TYPE ) || CD_Directory_Types::get( 'cd_listing' ) ) {
			return;
		}

		global $wpdb;
		$wpdb->insert(
			CD_Directory_Types::table_name(),
			array(
				'post_type'     => self::DEFAULT_POST_TYPE,
				'name_singular' => __( 'Business', 'city-directory' ),
				'name_plural'   => __( 'Businesses', 'city-directory' ),
				'slug'          => 'businesses',
				'icon'          => 'dashicons-store',
				'is_default'    => 1,
				'facebook_autopost' => 1,
				'active'        => 1,
				'sort_order'    => 1,
				'created_at'    => current_time( 'mysql' ),
				'updated_at'    => current_time( 'mysql' ),
			)
		);

		$legacy_fields = array(
			array( 'field_key' => 'phone', 'label' => __( 'Phone', 'city-directory' ), 'field_type' => 'phone', 'sort_order' => 1 ),
			array( 'field_key' => 'website', 'label' => __( 'Website', 'city-directory' ), 'field_type' => 'url', 'sort_order' => 2 ),
			array( 'field_key' => 'email', 'label' => __( 'Email', 'city-directory' ), 'field_type' => 'email', 'sort_order' => 3 ),
			array( 'field_key' => 'price_range', 'label' => __( 'Price Range', 'city-directory' ), 'field_type' => 'price_range', 'sort_order' => 4 ),
			array( 'field_key' => 'hours', 'label' => __( 'Business Hours', 'city-directory' ), 'field_type' => 'hours', 'sort_order' => 5 ),
		);
		foreach ( $legacy_fields as $field ) {
			$wpdb->insert(
				CD_Custom_Fields::table_name(),
				array(
					'post_type'  => self::DEFAULT_POST_TYPE,
					'field_key'  => $field['field_key'],
					'label'      => $field['label'],
					'field_type' => $field['field_type'],
					'sort_order' => $field['sort_order'],
					'created_at' => current_time( 'mysql' ),
					'updated_at' => current_time( 'mysql' ),
				)
			);
		}
	}

	/**
	 * Creates the built-in Events type (`cd_event`) with its event date columns. Events has been
	 * a fixed type of its own since Phase 11, with no admin control to turn event support on for
	 * any other type — but nothing ever created it on a new site (the original was made by hand in
	 * the dev database), so a fresh install had no way to get Events at all. Runs once, ever, gated
	 * on its own option flag rather than CD_DB_VERSION, so an owner who deletes the Events type on
	 * purpose doesn't get it back on the next schema bump. An existing type that already supports
	 * events (e.g. that hand-made cd_event) is kept as-is and just gets its columns checked.
	 */
	protected static function maybe_seed_events_type() {
		if ( get_option( 'cd_events_type_seeded' ) ) {
			return;
		}

		global $wpdb;
		$types_table = CD_Directory_Types::table_name();
		$post_type   = $wpdb->get_var( "SELECT post_type FROM {$types_table} WHERE supports_events = 1 ORDER BY id ASC LIMIT 1" );

		if ( ! $post_type ) {
			$post_type = 'cd_event';
			if ( CD_Directory_Types::get( $post_type ) ) {
				$wpdb->update( $types_table, array( 'supports_events' => 1, 'updated_at' => current_time( 'mysql' ) ), array( 'post_type' => $post_type ) );
			} else {
				$wpdb->insert(
					$types_table,
					array(
						'post_type'       => $post_type,
						'name_singular'   => __( 'Event', 'city-directory' ),
						'name_plural'     => __( 'Events', 'city-directory' ),
						'slug'            => 'events',
						'icon'            => 'dashicons-calendar-alt',
						'is_default'      => 0,
						'active'          => 1,
						'sort_order'      => (int) $wpdb->get_var( "SELECT COALESCE(MAX(sort_order), 0) FROM {$types_table}" ) + 1,
						'supports_events' => 1,
						'facebook_autopost' => 1,
						'created_at'      => current_time( 'mysql' ),
						'updated_at'      => current_time( 'mysql' ),
					)
				);
			}
		}

		self::create_details_table( $post_type );
		CD_Events::ensure_event_columns( $post_type );

		update_option( 'cd_events_type_seeded', 1 );
		update_option( 'cd_flush_rewrite_rules', 1 );
	}

	/**
	 * Facebook auto-post became on-by-default (owner decision, 2026-09-25): turns it on once for
	 * every directory type that already exists, since they were all created while it defaulted
	 * off. Flag-gated like the other one-time seeds, so a type the owner later turns it off for
	 * stays off. Still does nothing until a Page ID and token are saved in Settings.
	 */
	protected static function maybe_default_facebook_autopost_on() {
		if ( get_option( 'cd_facebook_autopost_default_on' ) ) {
			return;
		}
		global $wpdb;
		$wpdb->query( 'UPDATE ' . CD_Directory_Types::table_name() . ' SET facebook_autopost = 1' ); // phpcs:ignore -- no input.
		update_option( 'cd_facebook_autopost_default_on', 1 );
	}

	/**
	 * Runs exactly once, ever (gated on its own option flag rather than CD_DB_VERSION, so it
	 * doesn't re-scan every user on every future schema bump) — marks every account that
	 * existed before email verification did as already verified, so nobody already using the
	 * site gets retroactively locked out of submitting/claiming once this feature ships.
	 */
	protected static function maybe_grandfather_existing_users_as_verified() {
		if ( get_option( 'cd_verification_grandfather_done' ) ) {
			return;
		}

		$users = get_users( array( 'fields' => 'ID' ) );
		foreach ( $users as $user_id ) {
			if ( '' === get_user_meta( $user_id, CD_Email_Verification::META_KEY, true ) ) {
				update_user_meta( $user_id, CD_Email_Verification::META_KEY, 1 );
			}
		}

		update_option( 'cd_verification_grandfather_done', 1 );
	}

	public static function get_details( $listing_id, $post_type = null ) {
		global $wpdb;
		$post_type = $post_type ?: get_post_type( $listing_id );
		$row       = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM " . self::table_name( $post_type ) . " WHERE listing_id = %d", $listing_id ),
			ARRAY_A
		);
		return $row ? $row : self::empty_details();
	}

	/**
	 * Base-only shape — a directory type's own custom field values aren't included here
	 * since there's no one fixed set of them any more. Callers that need a field's value
	 * (templates, the metabox) read it directly off the row CD_Custom_Fields::for_type()
	 * describes, not off a hardcoded key in this array.
	 */
	public static function empty_details() {
		return array(
			'listing_id'     => 0,
			'address_line1'  => '',
			'address_line2'  => '',
			'city'           => '',
			'region'         => '',
			'postal_code'    => '',
			'country'        => '',
			'lat'            => null,
			'lng'            => null,
			'geocode_status' => 'pending',
			'rating_avg'     => null,
			'rating_count'   => 0,
			'package_id'     => null,
			'featured'       => 0,
			'allow_external_links' => 0,
			'private_address' => 0,
		);
	}

	/**
	 * True when this listing's exact address/coordinates should never be shown or plotted
	 * publicly — the site owner's own privacy call (a home-based business, a shelter, a
	 * service-area business with no public storefront), independent of whether the address
	 * itself is otherwise complete. Distance/radius search still uses the real lat/lng
	 * server-side regardless; this only governs what a visitor is ever shown.
	 */
	public static function is_private_address( array $details ) {
		return ! empty( $details['private_address'] );
	}

	/**
	 * The one thing a private-address listing still shows in place of its real street
	 * address — city/region only, never the exact address or coordinates. Every public
	 * rendering surface (search results, the archive grid, the single-listing page, the
	 * cd_listing_address dynamic tag) falls back to this instead of its own normal address
	 * formatting whenever is_private_address() is true.
	 */
	public static function public_area_line( array $details ) {
		return trim( ( $details['city'] ?? '' ) . ' ' . ( $details['region'] ?? '' ) );
	}

	public static function set_featured_package( $listing_id, $package_id, $featured, $post_type = null ) {
		global $wpdb;
		$post_type = $post_type ?: get_post_type( $listing_id );
		$wpdb->update(
			self::table_name( $post_type ),
			array( 'package_id' => $package_id, 'featured' => $featured ? 1 : 0 ),
			array( 'listing_id' => $listing_id )
		);
	}

	/**
	 * Upserts the details row and re-geocodes only when the address text actually
	 * changed — avoids burning a geocoding API call on every unrelated post save.
	 *
	 * $fields carries the base address keys directly, plus one entry per the type's own
	 * custom fields (already sanitized by CD_Custom_Fields::sanitize_submitted() — this
	 * method doesn't re-sanitize them, just writes whichever of the type's real columns
	 * are present in the array).
	 */
	public static function save_details( $listing_id, $post_type, array $fields ) {
		global $wpdb;

		$existing        = self::get_details( $listing_id, $post_type );
		$address_changed = self::address_string( $existing ) !== self::address_string( $fields );

		$data = array(
			'address_line1' => sanitize_text_field( $fields['address_line1'] ?? '' ),
			'address_line2' => sanitize_text_field( $fields['address_line2'] ?? '' ),
			'city'          => sanitize_text_field( $fields['city'] ?? '' ),
			'region'        => sanitize_text_field( $fields['region'] ?? '' ),
			'postal_code'   => sanitize_text_field( $fields['postal_code'] ?? '' ),
			'country'       => sanitize_text_field( $fields['country'] ?? '' ),
			'updated_at'    => current_time( 'mysql' ),
		);

		foreach ( CD_Custom_Fields::for_type( $post_type ) as $custom_field ) {
			$key = $custom_field['field_key'];
			if ( array_key_exists( $key, $fields ) ) {
				$data[ $key ] = $fields[ $key ];
			}
		}

		if ( CD_Events::type_supports_events( $post_type ) ) {
			foreach ( array( 'event_start', 'event_end', 'event_recurrence', 'event_recurrence_until' ) as $key ) {
				if ( array_key_exists( $key, $fields ) ) {
					$data[ $key ] = $fields[ $key ];
				}
			}
		}

		if ( array_key_exists( 'allow_external_links', $fields ) ) {
			$data['allow_external_links'] = ! empty( $fields['allow_external_links'] ) ? 1 : 0;
		}

		if ( array_key_exists( 'private_address', $fields ) ) {
			$data['private_address'] = ! empty( $fields['private_address'] ) ? 1 : 0;
		}

		// Coordinates from the form's map pin / Latitude & Longitude boxes win when they differ from
		// what's stored (the pin was placed or dragged, an address suggestion was picked, or they
		// were typed in): saved as 'manual', with no geocoding call. Emptying both boxes on an
		// unchanged address re-geocodes it.
		$manual = self::submitted_coordinates( $fields );
		if ( $manual && ( abs( $manual['lat'] - (float) $existing['lat'] ) > 0.0000001 || abs( $manual['lng'] - (float) $existing['lng'] ) > 0.0000001 || null === $existing['lat'] ) ) {
			$data['geocode_status'] = 'manual';
			$data['lat']            = $manual['lat'];
			$data['lng']            = $manual['lng'];
			$address_changed        = false;
		} elseif ( array_key_exists( 'lat', $fields ) && '' === $fields['lat'] && '' === ( $fields['lng'] ?? '' ) && null !== $existing['lat'] ) {
			$address_changed = true;
		}

		if ( $address_changed ) {
			$geocoded = CD_Geocoding::geocode( self::address_string( $fields ) );
			if ( is_wp_error( $geocoded ) ) {
				$data['geocode_status'] = 'failed';
				$data['lat']            = null;
				$data['lng']            = null;
			} else {
				$data['geocode_status'] = 'success';
				$data['lat']            = $geocoded['lat'];
				$data['lng']            = $geocoded['lng'];
			}
		}

		$table = self::table_name( $post_type );
		if ( $existing['listing_id'] ) {
			$wpdb->update( $table, $data, array( 'listing_id' => $listing_id ) );
		} else {
			$data['listing_id'] = $listing_id;
			$data['created_at'] = current_time( 'mysql' );
			$wpdb->insert( $table, $data );
		}

		/**
		 * Fires after a listing's details row is written, from any form or import. CD_Badges
		 * recomputes field-condition badges here (Phase 47), and CD_Field_History records what
		 * changed, from the row as it was before ($existing, Phase 51).
		 */
		do_action( 'cd_details_saved', $listing_id, $post_type, $existing );

		return is_wp_error( $geocoded ?? null ) ? $geocoded : true;
	}

	/**
	 * Valid latitude/longitude from the submitted fields, or null (missing, blank or out of range).
	 *
	 * @return array{lat:float,lng:float}|null
	 */
	protected static function submitted_coordinates( array $fields ) {
		$lat = $fields['lat'] ?? '';
		$lng = $fields['lng'] ?? '';
		if ( ! is_numeric( $lat ) || ! is_numeric( $lng ) ) {
			return null;
		}
		$lat = round( (float) $lat, 7 );
		$lng = round( (float) $lng, 7 );
		if ( $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 ) {
			return null;
		}
		return array( 'lat' => $lat, 'lng' => $lng );
	}

	public static function address_string( array $fields ) {
		return trim(
			implode(
				', ',
				array_filter(
					array(
						$fields['address_line1'] ?? '',
						$fields['city'] ?? '',
						$fields['region'] ?? '',
						$fields['postal_code'] ?? '',
						$fields['country'] ?? '',
					)
				)
			)
		);
	}

	public static function delete_details( $listing_id, $post_type = null ) {
		global $wpdb;
		$post_type = $post_type ?: get_post_type( $listing_id );
		$wpdb->delete( self::table_name( $post_type ), array( 'listing_id' => $listing_id ) );
	}

	public static function update_rating( $listing_id, $avg, $count, $post_type = null ) {
		global $wpdb;
		$post_type = $post_type ?: get_post_type( $listing_id );
		$wpdb->update(
			self::table_name( $post_type ),
			array(
				'rating_avg'   => $count > 0 ? round( (float) $avg, 2 ) : null,
				'rating_count' => (int) $count,
			),
			array( 'listing_id' => $listing_id )
		);
	}
}

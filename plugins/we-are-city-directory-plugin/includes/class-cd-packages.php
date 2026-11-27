<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CD_Packages {

	const PAGE_SLUG = 'city-directory-packages';

	public static function table_name() {
		global $wpdb;
		return $wpdb->prefix . 'cd_packages';
	}

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_post_cd_save_package', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_post_cd_delete_package', array( __CLASS__, 'handle_delete' ) );
		// The admin Package choice is part of the combined "{Type} Information" box
		// (CD_Metabox), rendered by render_admin_package_choices(). Saved after CD_Metabox::save()
		// (priority 10), which creates the listing's details row the featured flag is written to.
		add_action( 'save_post', array( __CLASS__, 'save_listing_package_metabox' ), 20 );
	}

	/**
	 * The default package: a free "Standard" package created once per site. Every new custom
	 * post type starts out offering it (and only it), and new listings start on it. It can be
	 * renamed or described differently, but not deleted, and it always stays free.
	 */
	const DEFAULT_OPTION = 'cd_default_package_id';

	/** The default package's ID, or 0 if it's missing. */
	public static function default_id() {
		$id = (int) get_option( self::DEFAULT_OPTION, 0 );
		return $id && self::get( $id ) ? $id : 0;
	}

	public static function is_default( $package_id ) {
		return $package_id && (int) $package_id === self::default_id();
	}

	/**
	 * Once per site: adopts an existing free package named "Standard" as the default, or creates
	 * one ($0.00, active, first in the list).
	 */
	public static function maybe_seed_default() {
		if ( get_option( 'cd_default_package_seeded' ) ) {
			return;
		}
		global $wpdb;
		$id = (int) $wpdb->get_var( 'SELECT id FROM ' . self::table_name() . " WHERE LOWER(name) = 'standard' AND price_cents = 0 ORDER BY id ASC LIMIT 1" );
		if ( ! $id ) {
			$wpdb->insert(
				self::table_name(),
				array(
					'name'             => __( 'Standard', 'city-directory' ),
					'description'      => '',
					'price_cents'      => 0,
					'billing_interval' => '',
					'badge_term_ids'   => wp_json_encode( array() ),
					'active'           => 1,
					'sort_order'       => 0,
					'created_at'       => current_time( 'mysql' ),
					'updated_at'       => current_time( 'mysql' ),
				)
			);
			$id = (int) $wpdb->insert_id;
		}
		if ( $id ) {
			update_option( self::DEFAULT_OPTION, $id );
			update_option( 'cd_default_package_seeded', 1 );
		}
	}

	/**
	 * The package a brand-new listing of this type starts on: the default package when the type
	 * offers it and it's active, otherwise the type's first active package (0 if none).
	 */
	public static function initial_id_for_type( $post_type ) {
		$offered = self::for_type( $post_type );
		$ids     = array_map( 'intval', wp_list_pluck( $offered, 'id' ) );
		$default = self::default_id();
		if ( $default && in_array( $default, $ids, true ) ) {
			return $default;
		}
		return $ids ? $ids[0] : 0;
	}

	/** The listing's package ID on file (its subscription row), or 0 for none. */
	public static function current_id_for_listing( $listing_id ) {
		$row = CD_Subscriptions::get_by_listing( $listing_id );
		return $row ? (int) $row['package_id'] : 0;
	}

	/**
	 * A package's price over a year, in cents, so a monthly and a yearly package can be compared:
	 * a switch to a higher one is an upgrade (right away), to a lower one a downgrade (at the end
	 * of the paid period). Phase 53.
	 */
	public static function yearly_cents( array $package ) {
		return 'year' === $package['billing_interval'] ? (int) $package['price_cents'] : (int) $package['price_cents'] * 12;
	}

	/** The package billed with this Stripe price, if any. */
	public static function get_by_price_id( $price_id ) {
		global $wpdb;
		return $price_id ? $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table_name() . ' WHERE stripe_price_id = %s LIMIT 1', $price_id ), ARRAY_A ) : null;
	}

	/** "Free", or e.g. "$25.00 / month". */
	public static function price_label( array $package ) {
		if ( self::is_free( $package ) ) {
			return __( 'Free', 'city-directory' );
		}
		return '$' . number_format_i18n( $package['price_cents'] / 100, 2 ) . ' / ' . ( 'year' === $package['billing_interval'] ? __( 'year', 'city-directory' ) : __( 'month', 'city-directory' ) );
	}

	/**
	 * The admin edit screen's package choice: one radio per package the type offers (each with
	 * its price and description); there's no "No package" option. Read-only while Stripe bills
	 * the listing.
	 * Choosing one shows or hides the fields that package includes, like the front-end form.
	 */
	public static function render_admin_package_choices( $post ) {
		$row     = CD_Subscriptions::get_by_listing( $post->ID );
		$current = $row ? self::get( $row['package_id'] ) : null;

		if ( CD_Subscriptions::is_billed_by_stripe( $row ) ) {
			printf(
				'<input type="hidden" data-cd-package-input value="%4$d" /><p><strong>%1$s</strong> — %2$s</p><p class="description">%3$s</p>',
				esc_html( $current ? $current['name'] : __( '(deleted package)', 'city-directory' ) ),
				esc_html( CD_Subscriptions::status_label( $row['status'] ) ),
				esc_html__( 'Billed through Stripe, so it can only change through Stripe: the owner\'s Change Plan or Cancel in their My Listings dashboard.', 'city-directory' ),
				$current ? (int) $current['id'] : 0
			);
			return;
		}

		$options = self::for_type( $post->post_type, false );
		if ( $current && ! in_array( (int) $current['id'], array_map( 'intval', wp_list_pluck( $options, 'id' ) ), true ) ) {
			$options[] = $current; // Keep showing a package this type no longer offers, so saving doesn't silently drop it.
		}
		$current_id = $current ? (int) $current['id'] : 0;
		// Every listing has a package: one without any yet (a new one, or an older one added or
		// imported before it had one) shows the default package selected, like the front-end form,
		// and saving puts it on that package.
		if ( ! $current_id ) {
			$current_id = self::initial_id_for_type( $post->post_type );
		}

		wp_nonce_field( 'cd_save_listing_package', 'cd_listing_package_nonce' );
		echo '<div class="cd-package-choices">';
		foreach ( $options as $option ) {
			printf(
				'<label class="cd-package-choice"><input type="radio" name="cd_listing_package_id" value="%1$d" data-cd-package-input %2$s /> <strong>%3$s</strong> <span class="cd-package-price">(%4$s)</span>%5$s%6$s</label>',
				(int) $option['id'],
				checked( $current_id, (int) $option['id'], false ),
				esc_html( $option['name'] ),
				esc_html( self::price_label( $option ) ),
				$option['active'] ? '' : ' <em>' . esc_html__( 'inactive', 'city-directory' ) . '</em>',
				$option['description'] ? '<span class="cd-package-description">' . esc_html( $option['description'] ) . '</span>' : ''
			);
		}
		echo '</div>';
		$status = $row ? ' ' . sprintf( /* translators: %s: status label, e.g. "Set by admin" */ __( 'Status: %s.', 'city-directory' ), CD_Subscriptions::status_label( $row['status'] ) ) : '';
		echo '<p class="description">' . esc_html( __( 'Gives this listing that package\'s fields, badges and featured placement. Choosing a paid package here charges no one; it\'s for comping a business or setting up listings you add or import.', 'city-directory' ) . $status ) . '</p>';
	}

	public static function save_listing_package_metabox( $post_id ) {
		if ( ! isset( $_POST['cd_listing_package_nonce'] ) || ! wp_verify_nonce( $_POST['cd_listing_package_nonce'], 'cd_save_listing_package' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$row = CD_Subscriptions::get_by_listing( $post_id );
		if ( CD_Subscriptions::is_billed_by_stripe( $row ) ) {
			return;
		}
		$new_id     = (int) ( $_POST['cd_listing_package_id'] ?? 0 );
		$current_id = $row ? (int) $row['package_id'] : 0;
		// No "No package" choice any more: a missing or 0 value never removes a listing's package.
		if ( ! $new_id || $new_id === $current_id ) {
			return;
		}
		if ( $new_id && ( ! self::get( $new_id ) || ! self::is_offered_for_type( $new_id, get_post_type( $post_id ) ) ) ) {
			return;
		}
		CD_Subscriptions::assign_by_admin( $post_id, $new_id );
	}

	public static function add_menu() {
		add_submenu_page(
			CD_Directory_Types::MENU_SLUG,
			__( 'Listing Packages', 'city-directory' ),
			__( 'Packages', 'city-directory' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	public static function all( $active_only = false ) {
		global $wpdb;
		$sql = 'SELECT * FROM ' . self::table_name();
		if ( $active_only ) {
			$sql .= ' WHERE active = 1';
		}
		$sql .= ' ORDER BY sort_order ASC, price_cents ASC';
		return $wpdb->get_results( $sql, ARRAY_A );
	}

	public static function get( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table_name() . ' WHERE id = %d', $id ), ARRAY_A );
	}

	/**
	 * The package IDs a directory type offers, or null for "every package" — the default for a
	 * type that has never had its Packages checklist narrowed (and what a type saves when every
	 * box is ticked), so a package created later shows up on it automatically.
	 *
	 * @return int[]|null
	 */
	public static function ids_for_type( $post_type ) {
		$type = CD_Directory_Types::get( $post_type );
		if ( ! $type || null === $type['package_ids'] || '' === $type['package_ids'] ) {
			return null;
		}
		return array_map( 'intval', (array) json_decode( $type['package_ids'], true ) );
	}

	/**
	 * The packages a directory type offers, in the usual order.
	 */
	public static function for_type( $post_type, $active_only = true ) {
		$ids = self::ids_for_type( $post_type );
		$all = self::all( $active_only );
		if ( null === $ids ) {
			return $all;
		}
		return array_values( array_filter( $all, static fn( $p ) => in_array( (int) $p['id'], $ids, true ) ) );
	}

	public static function is_offered_for_type( $package_id, $post_type ) {
		$ids = self::ids_for_type( $post_type );
		return null === $ids || in_array( (int) $package_id, $ids, true );
	}

	/** Allowed values for a package's listing-limit period ('' = in total, no time window). */
	public static function limit_periods() {
		return array(
			''      => __( 'in total', 'city-directory' ),
			'day'   => __( 'per day', 'city-directory' ),
			'week'  => __( 'per week', 'city-directory' ),
			'month' => __( 'per month', 'city-directory' ),
			'year'  => __( 'per year', 'city-directory' ),
		);
	}

	/** "3 per week", "1 in total", or '' when the package has no limit. */
	public static function limit_label( array $package ) {
		$limit = (int) ( $package['listing_limit'] ?? 0 );
		if ( $limit < 1 ) {
			return '';
		}
		$periods = self::limit_periods();
		$period  = $periods[ $package['limit_period'] ?? '' ] ?? $periods[''];
		return $limit . ' ' . $period;
	}

	/**
	 * How many listings $user_id has put on this package inside its limit window (a rolling day,
	 * week, month or year, or all time). Trashed listings do not count.
	 */
	public static function listing_count_for_user( $user_id, array $package ) {
		global $wpdb;
		$sql  = 'SELECT COUNT(*) FROM ' . CD_Subscriptions::table_name() . " s INNER JOIN {$wpdb->posts} p ON p.ID = s.listing_id"
			. " WHERE s.user_id = %d AND s.package_id = %d AND p.post_status NOT IN ('trash', 'auto-draft')";
		$args = array( (int) $user_id, (int) $package['id'] );
		$windows = array( 'day' => '-1 day', 'week' => '-1 week', 'month' => '-1 month', 'year' => '-1 year' );
		$period  = $package['limit_period'] ?? '';
		if ( isset( $windows[ $period ] ) ) {
			$sql   .= ' AND p.post_date_gmt >= %s';
			$args[] = gmdate( 'Y-m-d H:i:s', strtotime( $windows[ $period ] ) );
		}
		return (int) $wpdb->get_var( $wpdb->prepare( $sql, $args ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- table names are fixed, values are prepared.
	}

	/** True when $user_id may not add another listing on this package. Administrators are never limited. */
	public static function limit_reached( $user_id, array $package ) {
		$limit = (int) ( $package['listing_limit'] ?? 0 );
		if ( $limit < 1 || user_can( $user_id, 'manage_options' ) ) {
			return false;
		}
		return self::listing_count_for_user( $user_id, $package ) >= $limit;
	}

	public static function is_free( array $package ) {
		return (int) $package['price_cents'] === 0;
	}

	public static function render_page() {
		$editing = isset( $_GET['edit'] ) ? self::get( (int) $_GET['edit'] ) : null;
		$packages = self::all();
		include CD_PLUGIN_DIR . 'templates/admin/packages-list.php';
		include CD_PLUGIN_DIR . 'templates/admin/packages-form.php';
	}

	public static function handle_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not authorized.', 'city-directory' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'cd_save_package' );

		$id               = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		$name             = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
		$description      = sanitize_textarea_field( wp_unslash( $_POST['description'] ?? '' ) );
		$price_cents      = max( 0, (int) round( (float) ( $_POST['price'] ?? 0 ) * 100 ) );
		$billing_interval = in_array( $_POST['billing_interval'] ?? '', array( 'month', 'year' ), true ) ? $_POST['billing_interval'] : '';
		$badge_term_ids   = wp_json_encode( array_map( 'absint', (array) ( $_POST['badges'] ?? array() ) ) );
		$active           = ! empty( $_POST['active'] ) ? 1 : 0;
		$sort_order       = max( 0, (int) ( $_POST['sort_order'] ?? 0 ) );
		$listing_limit    = min( 65535, max( 0, (int) ( $_POST['listing_limit'] ?? 0 ) ) );
		$limit_period     = sanitize_key( wp_unslash( $_POST['limit_period'] ?? '' ) );
		$limit_period     = array_key_exists( $limit_period, self::limit_periods() ) ? $limit_period : '';
		if ( 0 === $listing_limit ) {
			$limit_period = '';
		}

		if ( '' === $name ) {
			wp_die( esc_html__( 'A package name is required.', 'city-directory' ), '', array( 'response' => 400 ) );
		}

		// The default package always stays free (new types and listings start on it).
		if ( self::is_default( $id ) ) {
			$price_cents = 0;
		}

		// Free packages never touch Stripe at all — there's nothing to charge.
		if ( 0 === $price_cents ) {
			$billing_interval = '';
		} elseif ( '' === $billing_interval ) {
			wp_die( esc_html__( 'A paid package needs a billing interval (monthly or yearly).', 'city-directory' ), '', array( 'response' => 400 ) );
		}

		global $wpdb;
		$existing = $id ? self::get( $id ) : null;

		// max_categories/max_photos stay in the table but are no longer used (Phase 39): categories
		// are unlimited, and the photo limit is set on each type's Additional Images field.
		$data = compact( 'name', 'description', 'price_cents', 'billing_interval', 'badge_term_ids', 'active', 'sort_order', 'listing_limit', 'limit_period' );
		$data['updated_at'] = current_time( 'mysql' );

		$stripe_result = self::sync_to_stripe( $existing, $data );
		if ( is_wp_error( $stripe_result ) ) {
			wp_die( esc_html( sprintf( __( 'Stripe sync failed: %s', 'city-directory' ), $stripe_result->get_error_message() ) ), '', array( 'response' => 400, 'back_link' => true ) );
		}
		$data = array_merge( $data, $stripe_result );

		if ( $existing ) {
			$wpdb->update( self::table_name(), $data, array( 'id' => $id ) );
			// Re-sync every listing already on this package — its badge grant (and therefore
			// which listings show as "featured") may have just changed, and a listing already
			// subscribed shouldn't have to wait for its own subscription to independently change
			// before that takes effect.
			CD_Subscriptions::resync_listings_for_package( $id );
		} else {
			$data['created_at'] = current_time( 'mysql' );
			$wpdb->insert( self::table_name(), $data );
			$id = $wpdb->insert_id;
		}

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&saved=1' ) );
		exit;
	}

	/**
	 * Creates/updates the Stripe Product + Price for a paid package. Prices are immutable in
	 * Stripe, so any amount/interval change means creating a fresh Price and archiving the old
	 * one rather than editing it — callers merge the returned ids into the row being saved.
	 *
	 * @return array|WP_Error {stripe_product_id, stripe_price_id} on success.
	 */
	protected static function sync_to_stripe( $existing, array $data ) {
		if ( 0 === (int) $data['price_cents'] ) {
			return array( 'stripe_product_id' => null, 'stripe_price_id' => null );
		}

		if ( ! CD_Stripe::is_configured() ) {
			return new WP_Error( 'cd_stripe_not_configured', __( 'Add your Stripe secret key in Settings before creating a paid package.', 'city-directory' ) );
		}

		$product_id = $existing['stripe_product_id'] ?? null;

		if ( $product_id ) {
			$product = CD_Stripe::update_product( $product_id, $data['name'], $data['description'] );
		} else {
			$product = CD_Stripe::create_product( $data['name'], $data['description'] );
		}
		if ( is_wp_error( $product ) ) {
			return $product;
		}
		$product_id = $product['id'];

		$price_unchanged = $existing
			&& (int) $existing['price_cents'] === (int) $data['price_cents']
			&& $existing['billing_interval'] === $data['billing_interval']
			&& ! empty( $existing['stripe_price_id'] );

		if ( $price_unchanged ) {
			return array( 'stripe_product_id' => $product_id, 'stripe_price_id' => $existing['stripe_price_id'] );
		}

		$price = CD_Stripe::create_price( $product_id, $data['price_cents'], $data['billing_interval'] );
		if ( is_wp_error( $price ) ) {
			return $price;
		}

		if ( ! empty( $existing['stripe_price_id'] ) ) {
			CD_Stripe::archive_price( $existing['stripe_price_id'] );
		}

		return array( 'stripe_product_id' => $product_id, 'stripe_price_id' => $price['id'] );
	}

	public static function handle_delete() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not authorized.', 'city-directory' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'cd_delete_package' );

		global $wpdb;
		$id = (int) ( $_POST['id'] ?? 0 );

		if ( self::is_default( $id ) ) {
			wp_die(
				esc_html__( 'This is the default package that new custom post types and listings start on, so it can\'t be deleted. You can rename it or change its description instead.', 'city-directory' ),
				'',
				array( 'response' => 400, 'back_link' => true )
			);
		}

		$in_use = $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . CD_Subscriptions::table_name() . ' WHERE package_id = %d', $id ) );
		if ( $in_use > 0 ) {
			wp_die(
				esc_html__( 'This package has active listings assigned to it and cannot be deleted. Deactivate it instead.', 'city-directory' ),
				'',
				array( 'response' => 400, 'back_link' => true )
			);
		}

		$package = self::get( $id );
		if ( $package && ! empty( $package['stripe_price_id'] ) ) {
			CD_Stripe::archive_price( $package['stripe_price_id'] );
		}

		$wpdb->delete( self::table_name(), array( 'id' => $id ) );

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&deleted=1' ) );
		exit;
	}
}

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
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_listing_package_metabox' ) );
		// After CD_Metabox::save() (priority 10), which creates the listing's details row that
		// the package's featured flag is written to.
		add_action( 'save_post', array( __CLASS__, 'save_listing_package_metabox' ), 20 );
	}

	public static function add_listing_package_metabox( $post_type ) {
		if ( ! CD_Directory_Types::is_registered( $post_type ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		add_meta_box( 'cd_listing_package', __( 'Package', 'city-directory' ), array( __CLASS__, 'render_listing_package_metabox' ), $post_type, 'side', 'default' );
	}

	public static function render_listing_package_metabox( $post ) {
		$row     = CD_Subscriptions::get_by_listing( $post->ID );
		$current = $row ? self::get( $row['package_id'] ) : null;

		if ( CD_Subscriptions::is_billed_by_stripe( $row ) ) {
			printf(
				'<p><strong>%1$s</strong><br />%2$s</p><p class="description">%3$s</p>',
				esc_html( $current ? $current['name'] : __( '(deleted package)', 'city-directory' ) ),
				esc_html( CD_Subscriptions::status_label( $row['status'] ) ),
				esc_html__( 'Billed through Stripe, so it can only change through Stripe: the owner\'s Change Plan or Cancel in their My Listings dashboard.', 'city-directory' )
			);
			return;
		}

		$options = self::for_type( $post->post_type, false );
		if ( $current && ! in_array( (int) $current['id'], array_map( 'intval', wp_list_pluck( $options, 'id' ) ), true ) ) {
			$options[] = $current; // Keep showing a package this type no longer offers, so saving doesn't silently drop it.
		}

		wp_nonce_field( 'cd_save_listing_package', 'cd_listing_package_nonce' );
		echo '<select name="cd_listing_package_id" style="width:100%"><option value="0">' . esc_html__( '— No package —', 'city-directory' ) . '</option>';
		foreach ( $options as $option ) {
			$price = self::is_free( $option )
				? __( 'Free', 'city-directory' )
				: '$' . number_format_i18n( $option['price_cents'] / 100, 2 ) . '/' . ( 'year' === $option['billing_interval'] ? __( 'yr', 'city-directory' ) : __( 'mo', 'city-directory' ) );
			printf(
				'<option value="%1$d" %2$s>%3$s (%4$s)%5$s</option>',
				(int) $option['id'],
				selected( $current && (int) $current['id'] === (int) $option['id'], true, false ),
				esc_html( $option['name'] ),
				esc_html( $price ),
				$option['active'] ? '' : esc_html__( ' — inactive', 'city-directory' )
			);
		}
		echo '</select>';
		if ( $row ) {
			/* translators: %s: status label, e.g. "Set by admin" */
			echo '<p class="description">' . esc_html( sprintf( __( 'Status: %s', 'city-directory' ), CD_Subscriptions::status_label( $row['status'] ) ) ) . '</p>';
		}
		echo '<p class="description">' . esc_html__( 'Gives this listing that package\'s photo limit, badges and featured placement. Choosing a paid package here charges no one; it\'s for comping a business or setting up listings you add or import.', 'city-directory' ) . '</p>';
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
		if ( $new_id === $current_id ) {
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
		$max_categories   = max( 0, (int) ( $_POST['max_categories'] ?? 0 ) );
		$max_photos       = max( 0, (int) ( $_POST['max_photos'] ?? 0 ) );
		$badge_term_ids   = wp_json_encode( array_map( 'absint', (array) ( $_POST['badges'] ?? array() ) ) );
		$active           = ! empty( $_POST['active'] ) ? 1 : 0;
		$sort_order       = max( 0, (int) ( $_POST['sort_order'] ?? 0 ) );

		if ( '' === $name ) {
			wp_die( esc_html__( 'A package name is required.', 'city-directory' ), '', array( 'response' => 400 ) );
		}

		// Free packages never touch Stripe at all — there's nothing to charge.
		if ( 0 === $price_cents ) {
			$billing_interval = '';
		} elseif ( '' === $billing_interval ) {
			wp_die( esc_html__( 'A paid package needs a billing interval (monthly or yearly).', 'city-directory' ), '', array( 'response' => 400 ) );
		}

		global $wpdb;
		$existing = $id ? self::get( $id ) : null;

		$data = compact( 'name', 'description', 'price_cents', 'billing_interval', 'max_categories', 'max_photos', 'badge_term_ids', 'active', 'sort_order' );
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

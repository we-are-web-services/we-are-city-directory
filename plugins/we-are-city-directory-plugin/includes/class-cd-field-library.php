<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Field Master List: reusable custom-field definitions that each directory type's Custom
 * Fields editor offers in its left-hand panel (GeoDirectory's "Fields" / "Predefined Fields").
 * Clicking one *copies* it onto that type (owner decision): the type gets its own independent
 * field — its own label, options, help text and details-table column — so editing or deleting a
 * master entry later never changes a type that already added it.
 *
 * Three sections: "field types" (one generic starter per field type, e.g. Text, Radio, Image
 * Upload — meant to be renamed on the type, and addable more than once), "predefined" (ready-made
 * fields like Business Hours or Facebook, added at most once per type) and "custom" (entries the
 * site owner adds here themselves).
 */
class CD_Field_Library {

	const PAGE_SLUG = 'city-directory-field-library';

	const SECTIONS = array( 'basic', 'predefined', 'custom' );

	public static function table_name() {
		global $wpdb;
		return $wpdb->prefix . 'cd_field_library';
	}

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ), 20 );
		add_action( 'admin_post_cd_save_library_field', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_post_cd_delete_library_field', array( __CLASS__, 'handle_delete' ) );
		add_action( 'admin_post_cd_add_library_field_to_type', array( __CLASS__, 'handle_add_to_type' ) );
	}

	public static function section_labels() {
		return array(
			'basic'      => __( 'Field Types', 'city-directory' ),
			'predefined' => __( 'Predefined Fields', 'city-directory' ),
			'custom'     => __( 'Your Fields', 'city-directory' ),
		);
	}

	public static function all() {
		global $wpdb;
		$rows = $wpdb->get_results(
			'SELECT * FROM ' . self::table_name() . " ORDER BY FIELD(section, 'basic', 'predefined', 'custom'), sort_order ASC, id ASC",
			ARRAY_A
		) ?: array();
		foreach ( $rows as &$row ) {
			$row['options'] = $row['options'] ? (array) json_decode( $row['options'], true ) : array();
		}
		return $rows;
	}

	/**
	 * @return array<string, array[]> Section key => entries, in display order.
	 */
	public static function by_section() {
		$out = array_fill_keys( self::SECTIONS, array() );
		foreach ( self::all() as $row ) {
			$out[ in_array( $row['section'], self::SECTIONS, true ) ? $row['section'] : 'custom' ][] = $row;
		}
		return $out;
	}

	public static function get( $id ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table_name() . ' WHERE id = %d', $id ), ARRAY_A );
		if ( $row ) {
			$row['options'] = $row['options'] ? (array) json_decode( $row['options'], true ) : array();
		}
		return $row;
	}

	/**
	 * Predefined entries add at most once per type (their key is the field's identity — e.g. the
	 * "Website" entry's key matches the Listing type's original website field); generic field
	 * types and the owner's own entries can be added repeatedly (text, text_2, …).
	 */
	public static function is_on_type( array $entry, $post_type ) {
		if ( 'predefined' !== $entry['section'] ) {
			return false;
		}
		foreach ( CD_Custom_Fields::for_type( $post_type ) as $field ) {
			if ( $field['field_key'] === $entry['field_key'] ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * The starter Master List, created once (flag-gated like the plugin's other one-time seeds, so
	 * entries the owner deletes stay deleted). "Field types" has one generic entry per type; the
	 * predefined set is GeoDirectory's, trimmed to what fits a local business/event directory (no
	 * real-estate/jobs fields). Predefined keys that match the Listing type's original fields
	 * (hours, email, website, price_range; phone is a generic type here) are reused on purpose, so
	 * the editor recognises those as already added there.
	 */
	/** The predefined "Claim Listing" entry (see CD_Custom_Fields::PREDEFINED_ONLY_TYPES). */
	protected static function claim_entry() {
		return array( 'claimable', __( 'Claim Listing', 'city-directory' ), 'claimable', array(), __( 'Lets a business claim a listing nobody owns yet (one you added or imported). Leave it off a type whose listings are only ever yours.', 'city-directory' ) );
	}

	/** The predefined "Facebook Posts" entry: a Yes/No field, added to a type in the Custom Fields editor. */
	protected static function facebook_posts_entry() {
		return array( 'facebook_posts', __( 'Facebook Posts', 'city-directory' ), 'checkbox', array(), __( 'Show my Facebook Page\'s recent posts on my listing page. Uses the Facebook link above, which must be your Page\'s own address (for example facebook.com/YourPageName), not a Share link, a personal profile or a group.', 'city-directory' ) );
	}

	/**
	 * Phase 129, once per site: adds the "Facebook Posts" entry to the Master List so it can be
	 * added to a type. It is NOT added to any type here: a type gets the box only when its fields
	 * include it, and a package gets it only when the field is ticked for that package.
	 */
	public static function maybe_add_facebook_posts_entry() {
		if ( get_option( 'cd_facebook_posts_entry_added' ) ) {
			return;
		}
		global $wpdb;
		$e = self::facebook_posts_entry();
		if ( ! $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::table_name() . ' WHERE field_key = %s', $e[0] ) ) ) {
			$wpdb->insert(
				self::table_name(),
				array(
					'section'    => 'predefined',
					'field_key'  => $e[0],
					'label'      => $e[1],
					'field_type' => $e[2],
					'help_text'  => $e[4],
					'sort_order' => 101,
					'created_at' => current_time( 'mysql' ),
					'updated_at' => current_time( 'mysql' ),
				)
			);
		}
		update_option( 'cd_facebook_posts_entry_added', 1 );
	}

	/**
	 * Phase 42, once per site: adds the "Claim Listing" entry to a Master List seeded before it
	 * existed, and the field itself to every type that already exists, since until now every type
	 * had claiming. Types created from here on start without it.
	 */
	public static function maybe_add_claim_field() {
		if ( get_option( 'cd_claim_field_added' ) ) {
			return;
		}
		global $wpdb;
		$e = self::claim_entry();
		if ( ! $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::table_name() . ' WHERE field_key = %s', $e[0] ) ) ) {
			$wpdb->insert(
				self::table_name(),
				array(
					'section'    => 'predefined',
					'field_key'  => $e[0],
					'label'      => $e[1],
					'field_type' => $e[2],
					'help_text'  => $e[4],
					'sort_order' => 100,
					'created_at' => current_time( 'mysql' ),
					'updated_at' => current_time( 'mysql' ),
				)
			);
		}
		foreach ( CD_Directory_Types::all( false ) as $type ) {
			if ( ! CD_Custom_Fields::type_allows_claims( $type['post_type'] ) ) {
				CD_Custom_Fields::create_field(
					$type['post_type'],
					array(
						'label'      => $e[1],
						'field_type' => $e[2],
						'field_key'  => CD_Custom_Fields::unique_key_for_type( $type['post_type'], $e[0] ),
						'help_text'  => $e[4],
						'sort_order' => 999,
					)
				);
			}
		}
		update_option( 'cd_claim_field_added', 1 );
	}

	public static function maybe_seed() {
		if ( get_option( 'cd_field_library_seeded' ) ) {
			return;
		}
		$options = array( __( 'Option 1', 'city-directory' ), __( 'Option 2', 'city-directory' ), __( 'Option 3', 'city-directory' ) );
		$basic   = array(
			array( 'text', __( 'Text', 'city-directory' ), 'text' ),
			array( 'textarea', __( 'Textarea', 'city-directory' ), 'textarea' ),
			array( 'number', __( 'Number', 'city-directory' ), 'number' ),
			array( 'checkbox', __( 'Checkbox', 'city-directory' ), 'checkbox' ),
			array( 'radio', __( 'Radio', 'city-directory' ), 'radio', $options ),
			array( 'select', __( 'Select', 'city-directory' ), 'select', $options ),
			array( 'multiselect', __( 'Multi Select', 'city-directory' ), 'multiselect', $options ),
			array( 'date', __( 'Date', 'city-directory' ), 'date' ),
			array( 'time', __( 'Time', 'city-directory' ), 'time' ),
			array( 'phone', __( 'Phone', 'city-directory' ), 'phone' ),
			array( 'email_address', __( 'Email', 'city-directory' ), 'email' ),
			array( 'url', __( 'URL', 'city-directory' ), 'url' ),
			array( 'html', __( 'HTML', 'city-directory' ), 'html' ),
			array( 'file', __( 'File Upload', 'city-directory' ), 'file' ),
			array( 'image', __( 'Image Upload', 'city-directory' ), 'image' ),
			array( 'embedded_video', __( 'Embedded Video', 'city-directory' ), 'video' ),
			array( 'section', __( 'Section Heading', 'city-directory' ), 'fieldset' ),
		);
		$predefined = array(
			array( 'hours', __( 'Business Hours', 'city-directory' ), 'hours' ),
			array( 'email', __( 'Contact Email', 'city-directory' ), 'email' ),
			array( 'website', __( 'Website', 'city-directory' ), 'url' ),
			array( 'company_logo', __( 'Company Logo', 'city-directory' ), 'image' ),
			array( 'facebook', __( 'Facebook', 'city-directory' ), 'url', array(), __( 'Link to your Facebook page', 'city-directory' ) ),
			self::facebook_posts_entry(),
			array( 'x', __( 'X', 'city-directory' ), 'url', array(), __( 'Link to your X (Twitter) profile', 'city-directory' ) ),
			array( 'instagram', __( 'Instagram', 'city-directory' ), 'url', array(), __( 'Link to your Instagram profile', 'city-directory' ) ),
			array( 'tiktok', __( 'TikTok', 'city-directory' ), 'url', array(), __( 'Link to your TikTok profile', 'city-directory' ) ),
			array( 'video', __( 'Video', 'city-directory' ), 'video', array(), __( 'A YouTube or Vimeo link', 'city-directory' ) ),
			array( 'price', __( 'Price', 'city-directory' ), 'number' ),
			array( 'price_range', __( 'Price Range', 'city-directory' ), 'price_range' ),
			array( 'special_offers', __( 'Special Offers', 'city-directory' ), 'textarea' ),
			array( 'temporarily_closed', __( 'Temporarily Closed', 'city-directory' ), 'checkbox' ),
			array( 'terms_conditions', __( 'Terms & Conditions', 'city-directory' ), 'checkbox', array(), __( 'I agree to the Terms & Conditions', 'city-directory' ) ),
			self::claim_entry(),
		);
		global $wpdb;
		foreach ( array( 'basic' => $basic, 'predefined' => $predefined ) as $section => $entries ) {
			foreach ( $entries as $i => $e ) {
				$wpdb->insert(
					self::table_name(),
					array(
						'section'    => $section,
						'field_key'  => $e[0],
						'label'      => $e[1],
						'field_type' => $e[2],
						'options'    => ! empty( $e[3] ) ? wp_json_encode( $e[3] ) : null,
						'help_text'  => $e[4] ?? null,
						'sort_order' => $i,
						'created_at' => current_time( 'mysql' ),
						'updated_at' => current_time( 'mysql' ),
					)
				);
			}
		}
		update_option( 'cd_field_library_seeded', 1 );
	}

	public static function add_menu() {
		add_submenu_page(
			CD_Directory_Types::MENU_SLUG,
			__( 'Field Master List', 'city-directory' ),
			__( 'Field Master List', 'city-directory' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	public static function render_page() {
		$sections = self::by_section();
		$editing  = isset( $_GET['edit'] ) ? self::get( (int) $_GET['edit'] ) : null;
		include CD_PLUGIN_DIR . 'templates/admin/field-library.php';
	}

	protected static function redirect( array $args ) {
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php?page=' . self::PAGE_SLUG ) ) );
		exit;
	}

	public static function handle_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not authorized.', 'city-directory' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'cd_save_library_field' );
		global $wpdb;

		$id         = (int) ( $_POST['id'] ?? 0 );
		$existing   = $id ? self::get( $id ) : null;
		$label      = trim( sanitize_text_field( wp_unslash( $_POST['label'] ?? '' ) ) );
		$field_type = sanitize_key( $_POST['field_type'] ?? '' );
		if ( '' === $label ) {
			wp_die( esc_html__( 'A label is required.', 'city-directory' ), '', array( 'response' => 400, 'back_link' => true ) );
		}
		$keeps_own_type = $existing && $existing['field_type'] === $field_type;
		if ( ! array_key_exists( $field_type, CD_Custom_Fields::field_types() ) || ( in_array( $field_type, CD_Custom_Fields::PREDEFINED_ONLY_TYPES, true ) && ! $keeps_own_type ) ) {
			wp_die( esc_html__( 'Choose a valid field type.', 'city-directory' ), '', array( 'response' => 400, 'back_link' => true ) );
		}
		// A predefined-only entry keeps its type.
		if ( $existing && in_array( $existing['field_type'], CD_Custom_Fields::PREDEFINED_ONLY_TYPES, true ) ) {
			$field_type = $existing['field_type'];
		}
		$options_raw = (string) wp_unslash( $_POST['options'] ?? '' );
		$options     = in_array( $field_type, CD_Custom_Fields::OPTION_TYPES, true )
			? array_values( array_filter( array_map( 'trim', array_map( 'sanitize_text_field', preg_split( '/\r\n|\r|\n/', $options_raw ) ) ) ) )
			: array();
		$help = trim( sanitize_text_field( wp_unslash( $_POST['help_text'] ?? '' ) ) );

		$data = array(
			'label'      => $label,
			'field_type' => $field_type,
			'options'    => $options ? wp_json_encode( $options ) : null,
			'help_text'  => '' !== $help ? $help : null,
			'updated_at' => current_time( 'mysql' ),
		);

		if ( $existing ) {
			$wpdb->update( self::table_name(), $data, array( 'id' => $id ) );
		} else {
			// A key unique within the Master List, from the label (used as the base field key when
			// the entry is added to a type).
			$base = substr( str_replace( '-', '_', sanitize_key( $label ) ), 0, 56 ) ?: 'field';
			$key  = $base;
			$n    = 2;
			while ( $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::table_name() . ' WHERE field_key = %s', $key ) ) ) {
				$key = $base . '_' . $n++;
			}
			$data += array(
				'section'    => 'custom',
				'field_key'  => $key,
				'sort_order' => (int) $wpdb->get_var( 'SELECT COALESCE(MAX(sort_order), 0) + 1 FROM ' . self::table_name() . " WHERE section = 'custom'" ),
				'created_at' => current_time( 'mysql' ),
			);
			$wpdb->insert( self::table_name(), $data );
		}
		self::redirect( array( 'saved' => 1 ) );
	}

	public static function handle_delete() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not authorized.', 'city-directory' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'cd_delete_library_field' );
		global $wpdb;
		$entry = self::get( (int) ( $_POST['id'] ?? 0 ) );
		if ( $entry && in_array( $entry['field_type'], CD_Custom_Fields::PREDEFINED_ONLY_TYPES, true ) ) {
			wp_die( esc_html__( 'This entry can\'t be removed from the Master List — it couldn\'t be recreated. Remove it from a type\'s form instead.', 'city-directory' ), '', array( 'response' => 400, 'back_link' => true ) );
		}
		$wpdb->delete( self::table_name(), array( 'id' => (int) ( $_POST['id'] ?? 0 ) ) );
		self::redirect( array( 'deleted' => 1 ) );
	}

	/**
	 * Copies one Master List entry onto a directory type's form (the "click to add" in the left
	 * panel of that type's Custom Fields editor), at the end of the form.
	 */
	public static function handle_add_to_type() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not authorized.', 'city-directory' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'cd_add_library_field_to_type' );

		$post_type = sanitize_key( $_POST['post_type'] ?? '' );
		$entry     = self::get( (int) ( $_POST['library_id'] ?? 0 ) );
		if ( ! CD_Directory_Types::get( $post_type ) || ! $entry ) {
			wp_die( esc_html__( 'Unknown custom post type or field.', 'city-directory' ), '', array( 'response' => 400, 'back_link' => true ) );
		}
		if ( self::is_on_type( $entry, $post_type ) ) {
			wp_safe_redirect( CD_Custom_Fields::editor_url( $post_type, array( 'exists' => 1 ) ) );
			exit;
		}

		global $wpdb;
		$next_order = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COALESCE(MAX(sort_order), 0) + 1 FROM ' . CD_Custom_Fields::table_name() . ' WHERE post_type = %s', $post_type ) );
		$result     = CD_Custom_Fields::create_field(
			$post_type,
			array(
				'label'      => $entry['label'],
				'field_type' => $entry['field_type'],
				'field_key'  => CD_Custom_Fields::unique_key_for_type( $post_type, $entry['field_key'] ),
				'options'    => $entry['options'],
				'help_text'  => $entry['help_text'] ?? '',
				'sort_order' => $next_order,
			)
		);
		if ( is_wp_error( $result ) ) {
			wp_die( esc_html( $result->get_error_message() ), '', array( 'response' => 400, 'back_link' => true ) );
		}
		wp_safe_redirect( CD_Custom_Fields::editor_url( $post_type, array( 'added' => (int) $result ) ) . '#cd-field-' . (int) $result );
		exit;
	}
}

<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One row per custom field, scoped to a directory type (post_type). Each field is also a
 * real column on that type's own details table (CD_DB::table_name($post_type)) — added via
 * ALTER TABLE when the field is created, dropped the same way when it's deleted. This is
 * the same "real indexed columns, not postmeta/EAV" choice CD_DB already made for the base
 * fields, kept consistent here so a custom field is just as fast to search/sort/filter on.
 */
class CD_Custom_Fields {

	const PAGE_SLUG = 'city-directory-fields';

	// Column names already used by every details table's base schema (CD_DB::maybe_upgrade) —
	// a custom field can never take one of these keys, since it would collide with a real
	// column that every type already has for reasons unrelated to this field system.
	const RESERVED_KEYS = array(
		'listing_id', 'address_line1', 'address_line2', 'city', 'region', 'postal_code',
		'country', 'lat', 'lng', 'geocode_status', 'rating_avg', 'rating_count',
		'package_id', 'featured', 'created_at', 'updated_at',
	);

	public static function table_name() {
		global $wpdb;
		return $wpdb->prefix . 'cd_custom_fields';
	}

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_post_cd_save_type_form', array( __CLASS__, 'handle_save_type_form' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	/**
	 * Slug of the "Custom Fields" page under one directory type's own sidebar menu.
	 */
	public static function type_page_slug( $post_type ) {
		return 'cd-fields-' . $post_type;
	}

	/**
	 * Where a directory type's Custom Fields editor lives: under that type's own sidebar menu
	 * (Listings → Custom Fields) when the type is active and so has one, otherwise the shared
	 * City Directory → Custom Fields page.
	 */
	public static function editor_url( $post_type, array $args = array() ) {
		$type = CD_Directory_Types::get( $post_type );
		$url  = $type && $type['active']
			? admin_url( 'edit.php?post_type=' . $post_type . '&page=' . self::type_page_slug( $post_type ) )
			: admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&cd_type=' . $post_type );
		return $args ? add_query_arg( $args, $url ) : $url;
	}

	public static function is_editor_screen() {
		$page = sanitize_key( $_GET['page'] ?? '' );
		return self::PAGE_SLUG === $page || 0 === strpos( $page, 'cd-fields-' );
	}

	public static function enqueue() {
		if ( CD_Field_Library::PAGE_SLUG === sanitize_key( $_GET['page'] ?? '' ) ) {
			wp_enqueue_style( 'cd-admin', CD_PLUGIN_URL . 'assets/css/city-directory-admin.css', array( 'dashicons' ), CD_VERSION );
			return;
		}
		if ( ! self::is_editor_screen() ) {
			return;
		}
		wp_enqueue_style( 'cd-admin', CD_PLUGIN_URL . 'assets/css/city-directory-admin.css', array( 'dashicons' ), CD_VERSION );
		wp_enqueue_script( 'cd-fields-editor', CD_PLUGIN_URL . 'assets/js/city-directory-fields-editor.js', array( 'jquery', 'jquery-ui-sortable' ), CD_VERSION, true );
		CD_Icons::enqueue_picker();
	}

	public static function add_menu() {
		add_submenu_page(
			CD_Directory_Types::MENU_SLUG,
			__( 'Custom Fields', 'city-directory' ),
			__( 'Custom Fields', 'city-directory' ),
			'manage_options',
			self::PAGE_SLUG,
			static function () {
				self::render_page();
			}
		);
		// Listings → Custom Fields, Events → Custom Fields, … under each type's own menu.
		foreach ( CD_Directory_Types::all( true ) as $type ) {
			$post_type = $type['post_type'];
			add_submenu_page(
				'edit.php?post_type=' . $post_type,
				/* translators: %s: custom post type plural name */
				sprintf( __( '%s Custom Fields', 'city-directory' ), $type['name_plural'] ),
				__( 'Custom Fields', 'city-directory' ),
				'manage_options',
				self::type_page_slug( $post_type ),
				static function () use ( $post_type ) {
					self::render_page( $post_type );
				}
			);
		}
	}

	/**
	 * @return array{value: string, label: string}[] Field type => label, in the order shown
	 *         in the admin "Add Field" dropdown.
	 */
	public static function field_types() {
		return array(
			'text'        => __( 'Text', 'city-directory' ),
			'textarea'    => __( 'Text Area', 'city-directory' ),
			'number'      => __( 'Number', 'city-directory' ),
			'checkbox'    => __( 'Checkbox (Yes/No)', 'city-directory' ),
			'radio'       => __( 'Radio Buttons', 'city-directory' ),
			'select'      => __( 'Dropdown (Select)', 'city-directory' ),
			'multiselect' => __( 'Multi Select (Checkboxes)', 'city-directory' ),
			'date'        => __( 'Date', 'city-directory' ),
			'time'        => __( 'Time', 'city-directory' ),
			'phone'       => __( 'Phone', 'city-directory' ),
			'email'       => __( 'Email', 'city-directory' ),
			'url'         => __( 'URL (Link)', 'city-directory' ),
			'html'        => __( 'HTML', 'city-directory' ),
			'file'        => __( 'File Upload', 'city-directory' ),
			'image'       => __( 'Image Upload', 'city-directory' ),
			'video'       => __( 'Embedded Video', 'city-directory' ),
			'fieldset'    => __( 'Section Heading (Fieldset)', 'city-directory' ),
			// Only as the predefined "Claim Listing" field (not offered as a type for new entries).
			'claimable'   => __( 'Claim Listing', 'city-directory' ),
			'hours'       => __( 'Weekly Hours', 'city-directory' ),
			'price_range' => __( 'Price Range ($ - $$$$)', 'city-directory' ),
		);
	}

	/** Types that choose from the field's own "options" list. */
	const OPTION_TYPES = array( 'select', 'radio', 'multiselect' );

	/** Types whose value is an uploaded attachment (its ID is stored). */
	const UPLOAD_TYPES = array( 'file', 'image' );

	/**
	 * Types that hold no value at all — a Section Heading just groups the fields after it on
	 * the form and the listing page, so it has no details-table column.
	 */
	const NO_VALUE_TYPES = array( 'fieldset', 'claimable' );

	/**
	 * Types that only exist as one predefined Master List entry, never offered in the Master
	 * List's own "Field Type" choice. "Claim Listing" turns claiming on for a type: with it on the
	 * type's form, the admin screen shows "This {type} can be claimed" and unowned listings show a
	 * Claim button (CD_Claims::is_claimable()); without it, the type never has either.
	 */
	const PREDEFINED_ONLY_TYPES = array( 'claimable' );

	/** Types that make sense as a search-form filter (Searchable). */
	const SEARCHABLE_TYPES = array( 'text', 'textarea', 'number', 'radio', 'select', 'url', 'email', 'phone', 'date', 'time', 'price_range' );

	/** Types given a column on the wp-admin listings table (CD_Admin_List_Columns). */
	const ADMIN_COLUMN_TYPES = array( 'text', 'textarea', 'number', 'checkbox', 'radio', 'select', 'multiselect', 'url', 'email', 'phone', 'date', 'time', 'price_range' );

	/** Dashicon per field type, for the Custom Fields editor and Field Master List. */
	public static function type_icon( $field_type ) {
		$icons = array(
			'text'        => 'dashicons-editor-textcolor',
			'textarea'    => 'dashicons-editor-paragraph',
			'number'      => 'dashicons-editor-ol',
			'checkbox'    => 'dashicons-yes-alt',
			'radio'       => 'dashicons-marker',
			'select'      => 'dashicons-arrow-down-alt2',
			'multiselect' => 'dashicons-list-view',
			'date'        => 'dashicons-calendar-alt',
			'time'        => 'dashicons-clock',
			'phone'       => 'dashicons-phone',
			'email'       => 'dashicons-email',
			'url'         => 'dashicons-admin-links',
			'html'        => 'dashicons-editor-code',
			'file'        => 'dashicons-media-default',
			'image'       => 'dashicons-format-image',
			'video'       => 'dashicons-video-alt3',
			'fieldset'    => 'dashicons-minus',
			'claimable'   => 'dashicons-flag',
			'hours'       => 'dashicons-clock',
			'price_range' => 'dashicons-money-alt',
		);
		return $icons[ $field_type ] ?? 'dashicons-admin-generic';
	}

	public static function has_value( $field_type ) {
		return ! in_array( $field_type, self::NO_VALUE_TYPES, true );
	}

	/**
	 * Listing-page HTML for a field's value, filtered to post-safe HTML plus the video embed
	 * tags an Embedded Video field produces (wp_kses_post() alone strips iframes).
	 */
	public static function kses_display( $html ) {
		$allowed           = wp_kses_allowed_html( 'post' );
		$allowed['iframe'] = array( 'src' => true, 'width' => true, 'height' => true, 'frameborder' => true, 'allow' => true, 'allowfullscreen' => true, 'title' => true, 'loading' => true, 'referrerpolicy' => true, 'style' => true );
		$allowed['video']  = array( 'src' => true, 'controls' => true, 'width' => true, 'height' => true, 'preload' => true, 'poster' => true, 'class' => true, 'style' => true );
		$allowed['source'] = array( 'src' => true, 'type' => true );
		return wp_kses( (string) $html, $allowed );
	}

	/**
	 * Maps a field type to the real SQL column type used when adding it to a details table.
	 * Kept deliberately narrow (no VARCHAR length tuning per field) — matches this plugin's
	 * existing base-column choices for the same field shapes (phone/website/email/hours).
	 */
	protected static function column_type_for( $field_type ) {
		switch ( $field_type ) {
			case 'textarea':
			case 'hours':
			case 'html':
			case 'multiselect':
				return 'LONGTEXT DEFAULT NULL';
			case 'file':
			case 'image':
				return 'BIGINT UNSIGNED DEFAULT NULL';
			case 'number':
				return 'DECIMAL(12,2) DEFAULT NULL';
			case 'checkbox':
				return 'TINYINT(1) NOT NULL DEFAULT 0';
			case 'date':
				return 'DATE DEFAULT NULL';
			case 'time':
				return 'VARCHAR(20) NOT NULL DEFAULT \'\'';
			case 'price_range':
				return 'TINYINT DEFAULT NULL';
			case 'phone':
				return 'VARCHAR(50) NOT NULL DEFAULT \'\'';
			case 'select':
			case 'radio':
			case 'video':
			case 'url':
			case 'email':
			case 'text':
			default:
				return 'VARCHAR(255) NOT NULL DEFAULT \'\'';
		}
	}

	/**
	 * $active_only has no effect today — there's no "active" flag on fields (unlike
	 * directory types/packages), a field either exists or has been deleted outright. Kept
	 * for call-site symmetry with CD_Directory_Types::all() in case a deactivate-without-
	 * drop option is added later.
	 */
	public static function for_type( $post_type, $active_only = true ) {
		global $wpdb;
		$sql   = $wpdb->prepare( 'SELECT * FROM ' . self::table_name() . ' WHERE post_type = %s', $post_type );
		$sql  .= ' ORDER BY sort_order ASC, id ASC';
		$rows  = $wpdb->get_results( $sql, ARRAY_A );
		foreach ( $rows as &$row ) {
			$row['options']     = $row['options'] ? json_decode( $row['options'], true ) : array();
			$row['package_ids'] = self::decode_package_ids( $row['package_ids'] ?? null );
			$row['settings']    = self::decode_settings( $row['settings'] ?? null );
		}
		return $rows ?: array();
	}

	/** null = shown for every package; otherwise the package IDs it's shown for. */
	protected static function decode_package_ids( $raw ) {
		if ( null === $raw || '' === $raw ) {
			return null;
		}
		$ids = json_decode( (string) $raw, true );
		return is_array( $ids ) ? array_map( 'intval', $ids ) : null;
	}

	/**
	 * Whether a field is on the form for a package. No package (0) means "not restricted by a
	 * package" (an admin-added listing, or one that never had one), so every field applies.
	 */
	public static function in_package( array $field, $package_id ) {
		if ( ! $package_id || ! isset( $field['package_ids'] ) || null === $field['package_ids'] ) {
			return true;
		}
		return in_array( (int) $package_id, $field['package_ids'], true );
	}

	/** Whether a type has the "Claim Listing" field, i.e. its unowned listings can be claimed. */
	public static function type_allows_claims( $post_type ) {
		foreach ( self::for_type( $post_type ) as $field ) {
			if ( 'claimable' === $field['field_type'] ) {
				return true;
			}
		}
		return false;
	}

	/** A type's fields that are on the form for a package (see in_package()). */
	public static function for_package( $post_type, $package_id ) {
		return array_values( array_filter( self::for_type( $post_type ), static fn( $f ) => self::in_package( $f, $package_id ) ) );
	}

	/**
	 * The fields a listing shows right now: those its current package includes. A listing that
	 * moves to a package without a field keeps the value stored, just not shown, so moving back
	 * brings it back.
	 */
	public static function for_listing( $listing_id ) {
		return self::for_package( get_post_type( $listing_id ), CD_Packages::current_id_for_listing( $listing_id ) );
	}

	/**
	 * Every active directory type's fields, keyed by post_type — shared by CD_Shortcode_Builder
	 * and CD_Blocks, both of which need the same "pick a type, then pick one of its fields"
	 * dependent-dropdown data for the [cd_listing_field]/Listing Data equivalents.
	 *
	 * @return array<string, array{key:string,label:string}[]>
	 */
	public static function fields_by_type() {
		$out = array();
		foreach ( CD_Directory_Types::all( true ) as $type ) {
			$out[ $type['post_type'] ] = array_values(
				array_map(
					static fn( $f ) => array( 'key' => $f['field_key'], 'label' => $f['label'] ),
					array_filter( self::for_type( $type['post_type'] ), static fn( $f ) => 'claimable' !== $f['field_type'] )
				)
			);
		}
		return $out;
	}

	public static function get( $id ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table_name() . ' WHERE id = %d', $id ), ARRAY_A );
		if ( $row ) {
			$row['options']  = $row['options'] ? json_decode( $row['options'], true ) : array();
			$row['settings'] = self::decode_settings( $row['settings'] ?? null );
		}
		return $row;
	}

	/**
	 * Per-field options added in Phase 50, stored as JSON in the `settings` column:
	 * - show_page / show_card / show_map: where the value shows (listing page, cards, map pop-up)
	 * - placeholder, default (pre-filled on a new listing), required_message
	 * - admin_only: only admins see and edit it; the front-end forms never show or change it
	 * - icon: a Dashicon shown with the value
	 * - pattern / pattern_message: a regular expression the value must match (text, phone, url, email)
	 * - date_min / date_max: limits for a date field
	 * - cond_field / cond_rule / cond_value: show the field only when another field meets a rule
	 */
	public static function setting_defaults() {
		return array(
			'show_page'        => 1,
			'show_card'        => 0,
			'show_map'         => 0,
			'placeholder'      => '',
			'default'          => '',
			'required_message' => '',
			'admin_only'       => 0,
			'icon'             => '',
			'pattern'          => '',
			'pattern_message'  => '',
			'date_min'         => '',
			'date_max'         => '',
			'cond_field'       => '',
			'cond_rule'        => 'checked',
			'cond_value'       => '',
		);
	}

	protected static function decode_settings( $json ) {
		$saved = $json ? json_decode( (string) $json, true ) : array();
		return array_merge( self::setting_defaults(), is_array( $saved ) ? $saved : array() );
	}

	/** One of a field's Phase 50 settings, with its default. */
	public static function setting( array $field, $key ) {
		$settings = isset( $field['settings'] ) && is_array( $field['settings'] ) ? $field['settings'] : self::setting_defaults();
		return $settings[ $key ] ?? ( self::setting_defaults()[ $key ] ?? '' );
	}

	public static function sanitize_settings( array $raw, array $field ) {
		$out = self::setting_defaults();
		foreach ( array( 'show_page', 'show_card', 'show_map', 'admin_only' ) as $key ) {
			$out[ $key ] = empty( $raw[ $key ] ) ? 0 : 1;
		}
		foreach ( array( 'placeholder', 'default', 'required_message', 'pattern_message', 'cond_value' ) as $key ) {
			$out[ $key ] = sanitize_text_field( (string) ( $raw[ $key ] ?? '' ) );
		}
		$icon        = (string) ( $raw['icon'] ?? '' );
		$out['icon'] = CD_Icons::sanitize( $icon );
		// A pattern is only kept when it's a valid regular expression.
		$pattern        = trim( (string) ( $raw['pattern'] ?? '' ) );
		$out['pattern'] = '' !== $pattern && false !== @preg_match( '/^(?:' . str_replace( '/', '\/', $pattern ) . ')$/u', '' ) ? $pattern : '';
		foreach ( array( 'date_min', 'date_max' ) as $key ) {
			$value       = (string) ( $raw[ $key ] ?? '' );
			$out[ $key ] = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ? $value : '';
		}
		$out['cond_field'] = sanitize_key( (string) ( $raw['cond_field'] ?? '' ) );
		if ( $out['cond_field'] === $field['field_key'] ) {
			$out['cond_field'] = ''; // A field can't depend on itself.
		}
		$out['cond_rule'] = in_array( $raw['cond_rule'] ?? '', array( 'checked', 'not_checked', 'equals', 'not_empty' ), true ) ? $raw['cond_rule'] : 'checked';
		return $out;
	}

	/**
	 * Whether a field's show-if condition holds for these values (field key => value). A field
	 * with no condition, or whose condition names a field the type doesn't have, always shows.
	 */
	public static function condition_met( array $field, array $values ) {
		$other = (string) self::setting( $field, 'cond_field' );
		if ( '' === $other || ! array_key_exists( $other, $values ) ) {
			return true;
		}
		$value = $values[ $other ];
		$value = is_array( $value ) ? implode( ',', $value ) : trim( (string) $value );
		$on    = '' !== $value && '0' !== $value;
		switch ( self::setting( $field, 'cond_rule' ) ) {
			case 'not_checked':
				return ! $on;
			case 'equals':
				return 0 === strcasecmp( $value, (string) self::setting( $field, 'cond_value' ) ) || in_array( (string) self::setting( $field, 'cond_value' ), (array) json_decode( $value, true ), true );
			case 'not_empty':
				return '' !== $value && '[]' !== $value;
			case 'checked':
			default:
				return $on;
		}
	}

	/**
	 * Messages for submitted values that break a field's rules (pattern, date limits) — the
	 * submission and edit forms show these like missing required fields.
	 *
	 * @param array $values field key => sanitized value, as from sanitize_submitted().
	 * @return string[]
	 */
	public static function invalid_values( $post_type, array $values, $package_id = 0 ) {
		$errors = array();
		foreach ( self::for_package( $post_type, $package_id ) as $field ) {
			$key = $field['field_key'];
			if ( ! array_key_exists( $key, $values ) || '' === (string) $values[ $key ] || null === $values[ $key ] || ! self::condition_met( $field, $values ) ) {
				continue;
			}
			$value   = (string) $values[ $key ];
			$pattern = (string) self::setting( $field, 'pattern' );
			if ( '' !== $pattern && in_array( $field['field_type'], array( 'text', 'phone', 'url', 'email' ), true ) && ! preg_match( '/^(?:' . str_replace( '/', '\/', $pattern ) . ')$/u', $value ) ) {
				/* translators: %s: field label */
				$errors[] = self::setting( $field, 'pattern_message' ) ?: sprintf( __( '%s isn\'t in the expected format.', 'city-directory' ), $field['label'] );
			}
			if ( 'date' === $field['field_type'] ) {
				$min = (string) self::setting( $field, 'date_min' );
				$max = (string) self::setting( $field, 'date_max' );
				if ( ( $min && $value < $min ) || ( $max && $value > $max ) ) {
					/* translators: %s: field label */
					$errors[] = sprintf( __( '%s is outside the allowed dates.', 'city-directory' ), $field['label'] );
				}
			}
		}
		return $errors;
	}

	/**
	 * Copies every field definition (and its real column) from one type's details table to
	 * another's — this is what "clone Places' field set onto Business" actually does when a
	 * new directory type is created from an existing one.
	 */
	public static function clone_fields( $from_post_type, $to_post_type ) {
		foreach ( self::for_type( $from_post_type ) as $field ) {
			self::create_field(
				$to_post_type,
				array(
					'label'         => $field['label'],
					'field_type'    => $field['field_type'],
					'field_key'     => $field['field_key'],
					'options'       => $field['options'],
					'is_required'   => $field['is_required'],
					'is_searchable' => $field['is_searchable'],
					'help_text'     => $field['help_text'] ?? '',
					'sort_order'    => $field['sort_order'],
				)
			);
		}
	}

	/**
	 * Shared by handle_save() (new fields from the admin form) and clone_fields() (copying an
	 * existing field's exact key, rather than re-deriving one from its label) — inserts the
	 * field row and adds the matching column to that type's details table.
	 *
	 * @return true|WP_Error
	 */
	public static function create_field( $post_type, array $field ) {
		global $wpdb;

		$label      = trim( wp_strip_all_tags( $field['label'] ?? '' ) );
		$field_type = $field['field_type'] ?? '';
		if ( '' === $label ) {
			return new WP_Error( 'cd_field_label_required', __( 'A field label is required.', 'city-directory' ) );
		}
		if ( ! array_key_exists( $field_type, self::field_types() ) ) {
			return new WP_Error( 'cd_field_type_invalid', __( 'Choose a valid field type.', 'city-directory' ) );
		}

		$field_key = isset( $field['field_key'] ) ? $field['field_key'] : self::key_from_label( $label );
		if ( '' === $field_key || in_array( $field_key, self::RESERVED_KEYS, true ) ) {
			return new WP_Error( 'cd_field_key_invalid', __( 'That field name can\'t be used — please choose a different label.', 'city-directory' ) );
		}

		$exists = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT id FROM ' . self::table_name() . ' WHERE post_type = %s AND field_key = %s',
				$post_type,
				$field_key
			)
		);
		if ( $exists ) {
			return new WP_Error( 'cd_field_key_taken', __( 'A field with that name already exists on this custom post type.', 'city-directory' ) );
		}

		if ( self::has_value( $field_type ) ) {
			$table       = CD_DB::table_name( $post_type );
			$column_type = self::column_type_for( $field_type );
			// The "Facebook Posts" box starts ticked: with DEFAULT 1 every listing that exists when
			// the field is added counts as ticked too, and a new one starts ticked (Phase 129).
			if ( 'facebook_posts' === $field_key && 'checkbox' === $field_type ) {
				$column_type = 'TINYINT(1) NOT NULL DEFAULT 1';
			}
			$wpdb->query( "ALTER TABLE {$table} ADD COLUMN `{$field_key}` {$column_type}" );
			if ( ! empty( $wpdb->last_error ) ) {
				return new WP_Error( 'cd_field_column_failed', sprintf( __( 'Could not add the underlying database column: %s', 'city-directory' ), $wpdb->last_error ) );
			}
		}

		$options = ! empty( $field['options'] ) ? array_values( array_filter( array_map( 'trim', (array) $field['options'] ) ) ) : array();

		$wpdb->insert(
			self::table_name(),
			array(
				'post_type'     => $post_type,
				'field_key'     => $field_key,
				'label'         => $label,
				'field_type'    => $field_type,
				'options'       => $options ? wp_json_encode( $options ) : null,
				'is_required'   => ! empty( $field['is_required'] ) ? 1 : 0,
				'is_searchable' => ! empty( $field['is_searchable'] ) && in_array( $field_type, self::SEARCHABLE_TYPES, true ) ? 1 : 0,
				'help_text'     => isset( $field['help_text'] ) && '' !== trim( (string) $field['help_text'] ) ? sanitize_text_field( $field['help_text'] ) : null,
				'sort_order'    => (int) ( $field['sort_order'] ?? 0 ),
				'created_at'    => current_time( 'mysql' ),
				'updated_at'    => current_time( 'mysql' ),
			)
		);

		return (int) $wpdb->insert_id;
	}

	/**
	 * A field key not yet used on this type, based on $base — so the same master-list entry
	 * (e.g. the generic "Text" field) can be added to one type more than once: text, text_2, …
	 */
	public static function unique_key_for_type( $post_type, $base ) {
		global $wpdb;
		$base = substr( str_replace( '-', '_', sanitize_key( $base ) ), 0, 56 ) ?: 'field';
		if ( in_array( $base, self::RESERVED_KEYS, true ) ) {
			$base .= '_field';
		}
		$key = $base;
		$n   = 2;
		while ( $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::table_name() . ' WHERE post_type = %s AND field_key = %s', $post_type, $key ) ) ) {
			$key = $base . '_' . $n++;
		}
		return $key;
	}

	/**
	 * Saves the editable parts of one of a type's fields from the Custom Fields editor: its
	 * front-facing label, help text, required/searchable, options and position. The key and
	 * type can't change once added, since the stored data lives in a column shaped for them.
	 */
	public static function update_field( $id, array $changes ) {
		global $wpdb;
		$field = self::get( $id );
		if ( ! $field ) {
			return false;
		}
		$data = array( 'updated_at' => current_time( 'mysql' ) );
		if ( isset( $changes['label'] ) && '' !== trim( wp_strip_all_tags( $changes['label'] ) ) ) {
			$data['label'] = trim( wp_strip_all_tags( $changes['label'] ) );
		}
		if ( array_key_exists( 'help_text', $changes ) ) {
			$data['help_text'] = '' !== trim( (string) $changes['help_text'] ) ? sanitize_text_field( $changes['help_text'] ) : null;
		}
		if ( array_key_exists( 'is_required', $changes ) ) {
			$data['is_required'] = ! empty( $changes['is_required'] ) && self::has_value( $field['field_type'] ) ? 1 : 0;
		}
		if ( array_key_exists( 'is_searchable', $changes ) ) {
			$data['is_searchable'] = ! empty( $changes['is_searchable'] ) && in_array( $field['field_type'], self::SEARCHABLE_TYPES, true ) ? 1 : 0;
		}
		if ( array_key_exists( 'options', $changes ) && in_array( $field['field_type'], self::OPTION_TYPES, true ) ) {
			$options         = array_values( array_filter( array_map( 'trim', array_map( 'sanitize_text_field', (array) $changes['options'] ) ) ) );
			$data['options'] = $options ? wp_json_encode( $options ) : null;
		}
		if ( array_key_exists( 'sort_order', $changes ) ) {
			$data['sort_order'] = max( 0, (int) $changes['sort_order'] );
		}
		if ( array_key_exists( 'package_ids', $changes ) ) {
			$data['package_ids'] = is_array( $changes['package_ids'] ) ? wp_json_encode( array_values( array_unique( array_map( 'intval', $changes['package_ids'] ) ) ) ) : null;
		}
		if ( array_key_exists( 'settings', $changes ) && is_array( $changes['settings'] ) ) {
			$data['settings'] = wp_json_encode( self::sanitize_settings( $changes['settings'], $field ) );
			do_action( 'cd_custom_fields_changed' ); // The field's icon may have changed (CD_Icons).
		}
		return false !== $wpdb->update( self::table_name(), $data, array( 'id' => (int) $id ) );
	}

	/**
	 * Removes a field from its type: drops its column (and all data stored in it) and its row.
	 */
	public static function delete_field( $id ) {
		global $wpdb;
		$field = self::get( $id );
		if ( ! $field ) {
			return false;
		}
		if ( self::has_value( $field['field_type'] ) ) {
			$table = CD_DB::table_name( $field['post_type'] );
			$wpdb->query( "ALTER TABLE {$table} DROP COLUMN `{$field['field_key']}`" );
		}
		$wpdb->delete( self::table_name(), array( 'id' => (int) $id ) );
		return $field;
	}

	protected static function key_from_label( $label ) {
		$key = str_replace( '-', '_', sanitize_key( $label ) );
		return substr( $key, 0, 60 );
	}

	public static function render_page( $forced_post_type = '' ) {
		$types = CD_Directory_Types::all( false );
		// ?cd_type=, not ?post_type=: since each directory type became its own top-level admin
		// menu (Phase 30), WordPress treats a post_type in an admin.php?page= URL as "this page
		// lives under that type's menu", can't find it there, and stops with "Cannot load …".
		$current_post_type = $forced_post_type ? $forced_post_type : sanitize_key( $_GET['cd_type'] ?? '' );
		if ( '' === $current_post_type || ! CD_Directory_Types::get( $current_post_type ) ) {
			$current_post_type = $types ? $types[0]['post_type'] : '';
		}
		$fields      = $current_post_type ? self::for_type( $current_post_type, false ) : array();
		$library     = CD_Field_Library::by_section();
		$core_fields = $current_post_type ? CD_Directory_Types::core_field_labels( $current_post_type ) : array();
		include CD_PLUGIN_DIR . 'templates/admin/fields-list.php';
	}

	/**
	 * Saves the right-hand "form" panel of a type's Custom Fields editor in one go: the core
	 * fields' front-facing labels, and each custom field's label, help text, required/searchable,
	 * options and position (the order the rows were posted in, which the drag-and-drop panel
	 * keeps in step with what's on screen). A "Remove" button in the same form deletes one field
	 * instead of saving.
	 */
	public static function handle_save_type_form() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not authorized.', 'city-directory' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'cd_save_type_form' );

		$post_type = sanitize_key( $_POST['post_type'] ?? '' );
		if ( ! CD_Directory_Types::get( $post_type ) ) {
			wp_die( esc_html__( 'Unknown custom post type.', 'city-directory' ), '', array( 'response' => 400 ) );
		}

		$delete_id = (int) ( $_POST['delete_field'] ?? 0 );
		if ( $delete_id ) {
			$field = self::get( $delete_id );
			if ( ! $field || $field['post_type'] !== $post_type ) {
				wp_die( esc_html__( 'Field not found.', 'city-directory' ), '', array( 'response' => 404 ) );
			}
			self::delete_field( $delete_id );
			wp_safe_redirect( self::editor_url( $post_type, array( 'deleted' => 1 ) ) );
			exit;
		}

		CD_Directory_Types::save_core_field_labels( $post_type, (array) wp_unslash( $_POST['core_labels'] ?? array() ) );

		$offered = array_map( 'intval', wp_list_pluck( CD_Packages::for_type( $post_type, false ), 'id' ) );
		CD_Directory_Types::save_form_settings(
			$post_type,
			array(
				'gallery_max'      => (int) ( $_POST['gallery_max'] ?? 10 ),
				'gallery_packages' => self::posted_package_ids( $_POST['gallery_packages'] ?? null, $offered ),
			)
		);

		$position = 0;
		foreach ( (array) wp_unslash( $_POST['fields'] ?? array() ) as $id => $posted ) {
			$field = self::get( (int) $id );
			if ( ! $field || $field['post_type'] !== $post_type ) {
				continue;
			}
			$options_raw = (string) ( $posted['options'] ?? '' );
			self::update_field(
				(int) $id,
				array(
					'label'         => (string) ( $posted['label'] ?? '' ),
					'help_text'     => (string) ( $posted['help_text'] ?? '' ),
					'is_required'   => ! empty( $posted['is_required'] ),
					'is_searchable' => ! empty( $posted['is_searchable'] ),
					'options'       => '' !== trim( $options_raw ) ? preg_split( '/\r\n|\r|\n/', $options_raw ) : array(),
					'sort_order'    => $position++,
					'package_ids'   => self::posted_package_ids( $posted['packages'] ?? null, $offered ),
				) + ( isset( $posted['settings'] ) ? array( 'settings' => (array) $posted['settings'] ) : array() )
			);
		}

		wp_safe_redirect( self::editor_url( $post_type, array( 'saved' => 1 ) ) );
		exit;
	}

	/**
	 * A field's ticked "Show for packages" boxes as stored: null when every package the type
	 * offers is ticked (so packages added later include it too), otherwise the ticked IDs. The
	 * editor always posts the list (a hidden 0 keeps it present when nothing is ticked); with no
	 * packages at all nothing is posted and the field stays on every package.
	 */
	protected static function posted_package_ids( $posted, array $offered ) {
		if ( null === $posted || ! $offered ) {
			return null;
		}
		$ticked = array_values( array_intersect( $offered, array_map( 'intval', (array) $posted ) ) );
		return array_diff( $offered, $ticked ) ? $ticked : null;
	}


	/**
	 * Renders the actual <input>/<select>/etc. for one field's value — shared by the admin
	 * metabox, the front-end submission/edit forms and the search form, so they never drift
	 * apart on markup. Field name is always cd_field_{field_key}, read back by
	 * sanitize_submitted() (and handle_uploads() for File/Image fields).
	 *
	 * @param array $args 'required' => add the HTML required attribute (front-end forms only —
	 *                    never the search form); 'help' => print the field's help text below it.
	 */
	public static function render_field_input( array $field, $value, array $args = array() ) {
		$name     = 'cd_field_' . $field['field_key'];
		$id       = 'cd_field_' . $field['field_key'];
		$required = ! empty( $args['required'] ) && ! empty( $field['is_required'] ) ? ' required' : '';
		// Phase 50 field settings that are plain input attributes. $required is already appended
		// to each input's attributes below, so these ride along with it.
		$type = $field['field_type'];
		if ( '' !== (string) self::setting( $field, 'placeholder' ) && in_array( $type, array( 'text', 'textarea', 'number', 'url', 'email', 'phone', 'video', 'html' ), true ) ) {
			$required .= ' placeholder="' . esc_attr( self::setting( $field, 'placeholder' ) ) . '"';
		}
		if ( '' !== (string) self::setting( $field, 'pattern' ) && in_array( $type, array( 'text', 'phone', 'url', 'email' ), true ) ) {
			$required .= ' pattern="' . esc_attr( self::setting( $field, 'pattern' ) ) . '"';
			if ( '' !== (string) self::setting( $field, 'pattern_message' ) ) {
				$required .= ' title="' . esc_attr( self::setting( $field, 'pattern_message' ) ) . '"';
			}
		}
		if ( 'date' === $type ) {
			foreach ( array( 'date_min' => 'min', 'date_max' => 'max' ) as $key => $attr ) {
				if ( '' !== (string) self::setting( $field, $key ) ) {
					$required .= ' ' . $attr . '="' . esc_attr( self::setting( $field, $key ) ) . '"';
				}
			}
		}
		if ( ! empty( $args['required'] ) && ! empty( $field['is_required'] ) && '' !== (string) self::setting( $field, 'required_message' ) ) {
			$required .= ' data-cd-required-message="' . esc_attr( self::setting( $field, 'required_message' ) ) . '"';
		}

		switch ( $field['field_type'] ) {
			case 'fieldset':
				break; // A Section Heading has no input; callers print its label as a heading.

			case 'textarea':
				printf( '<textarea id="%1$s" name="%2$s" rows="4"%4$s>%3$s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_textarea( $value ), $required );
				break;

			case 'html':
				printf( '<textarea id="%1$s" name="%2$s" rows="6" class="cd-html-field"%4$s>%3$s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_textarea( $value ), $required );
				break;

			case 'number':
				printf( '<input type="number" step="any" id="%1$s" name="%2$s" value="%3$s"%4$s />', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ), $required );
				break;

			case 'checkbox':
				printf(
					'<label><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s%5$s /> %4$s</label>',
					esc_attr( $id ),
					esc_attr( $name ),
					checked( 1, (int) $value, false ),
					esc_html__( 'Yes', 'city-directory' ),
					$required
				);
				break;

			case 'radio':
				echo '<span class="cd-choice-group" id="' . esc_attr( $id ) . '">';
				foreach ( (array) $field['options'] as $i => $option ) {
					printf(
						'<label class="cd-choice"><input type="radio" name="%1$s" value="%2$s" %3$s%4$s /> %2$s</label>',
						esc_attr( $name ),
						esc_attr( $option ),
						checked( (string) $value, (string) $option, false ),
						0 === $i ? $required : ''
					);
				}
				echo '</span>';
				break;

			case 'multiselect':
				$chosen = is_array( $value ) ? $value : ( $value ? (array) json_decode( (string) $value, true ) : array() );
				echo '<span class="cd-choice-group" id="' . esc_attr( $id ) . '">';
				foreach ( (array) $field['options'] as $option ) {
					printf(
						'<label class="cd-choice"><input type="checkbox" name="%1$s[]" value="%2$s" %3$s /> %2$s</label>',
						esc_attr( $name ),
						esc_attr( $option ),
						checked( in_array( (string) $option, array_map( 'strval', (array) $chosen ), true ), true, false )
					);
				}
				echo '</span>';
				break;

			case 'file':
			case 'image':
				$attachment_id = (int) $value;
				if ( $attachment_id && get_post( $attachment_id ) ) {
					echo '<span class="cd-upload-current">';
					if ( 'image' === $field['field_type'] ) {
						echo wp_get_attachment_image( $attachment_id, array( 100, 100 ), false );
					} else {
						printf( '<a href="%1$s" target="_blank" rel="noopener">%2$s</a>', esc_url( wp_get_attachment_url( $attachment_id ) ), esc_html( basename( (string) get_attached_file( $attachment_id ) ) ) );
					}
					printf( ' <label><input type="checkbox" name="%1$s_remove" value="1" /> %2$s</label></span><br />', esc_attr( $name ), esc_html__( 'Remove', 'city-directory' ) );
				}
				printf(
					'<input type="file" id="%1$s" name="%2$s"%3$s%4$s />',
					esc_attr( $id ),
					esc_attr( $name ),
					'image' === $field['field_type'] ? ' accept="image/jpeg,image/png,image/webp" data-cd-image-role="image"' : '',
					$attachment_id ? '' : $required
				);
				break;

			case 'video':
				printf( '<input type="url" id="%1$s" name="%2$s" value="%3$s" placeholder="%4$s"%5$s />', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ), esc_attr__( 'YouTube or Vimeo link', 'city-directory' ), $required );
				break;

			case 'select':
				printf( '<select id="%1$s" name="%2$s"%4$s><option value="">%3$s</option>', esc_attr( $id ), esc_attr( $name ), esc_html__( '— None —', 'city-directory' ), $required );
				foreach ( (array) $field['options'] as $option ) {
					printf( '<option value="%1$s" %2$s>%1$s</option>', esc_attr( $option ), selected( $value, $option, false ) );
				}
				echo '</select>';
				break;

			case 'price_range':
				printf( '<select id="%1$s" name="%2$s"><option value="">%3$s</option>', esc_attr( $id ), esc_attr( $name ), esc_html__( '— None —', 'city-directory' ) );
				foreach ( array( 1 => '$', 2 => '$$', 3 => '$$$', 4 => '$$$$' ) as $val => $label ) {
					printf( '<option value="%1$d" %2$s>%3$s</option>', $val, selected( (int) $value, $val, false ), esc_html( $label ) );
				}
				echo '</select>';
				break;

			case 'date':
				printf( '<input type="date" id="%1$s" name="%2$s" value="%3$s"%4$s />', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ), $required );
				break;

			case 'time':
				printf( '<input type="time" id="%1$s" name="%2$s" value="%3$s"%4$s />', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ), $required );
				break;

			case 'hours':
				self::render_hours_input( $name, $value );
				break;

			case 'url':
				printf( '<input type="url" id="%1$s" name="%2$s" value="%3$s"%4$s />', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ), $required );
				break;

			case 'email':
				printf( '<input type="email" id="%1$s" name="%2$s" value="%3$s"%4$s />', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ), $required );
				break;

			case 'phone':
				printf( '<input type="tel" id="%1$s" name="%2$s" value="%3$s"%4$s />', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ), $required );
				break;

			case 'text':
			default:
				printf( '<input type="text" id="%1$s" name="%2$s" value="%3$s"%4$s />', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ), $required );
				break;
		}

		if ( ! empty( $args['help'] ) && ! empty( $field['help_text'] ) ) {
			echo '<p class="description cd-field-help">' . esc_html( $field['help_text'] ) . '</p>';
		}
	}

	/**
	 * The one shared way a form prints a custom field: a label-left / input-right row (see
	 * CD_Listing_Form::open_row()) with the help text under the input, or, for a Section Heading,
	 * a full-width heading. Used by the submission form, the front-end edit form and the admin
	 * edit screen. Each row carries the packages it's shown for, so choosing a package shows or
	 * hides it (city-directory-listing-form.js).
	 *
	 * @param bool $front_end Required attributes are only added on the front end (an admin can
	 *                        save an unfinished listing).
	 */
	public static function render_form_row( array $field, $value, $front_end = true, $is_new = false ) {
		// Admin-only fields (Phase 50) never appear on the front-end forms.
		if ( $front_end && self::setting( $field, 'admin_only' ) ) {
			return;
		}
		$packages = $field['package_ids'] ?? null;
		if ( 'fieldset' === $field['field_type'] ) {
			CD_Listing_Form::section_heading( $field['label'], $field['help_text'] ?? '', $packages );
			return;
		}
		// The "Facebook Posts" checkbox starts ticked on a brand-new listing (Phase 129).
		if ( $is_new && 'facebook_posts' === $field['field_key'] && 'checkbox' === $field['field_type'] && ( '' === $value || null === $value ) ) {
			$value = 1;
		}
		// A default only pre-fills a brand-new listing, never an existing one left blank.
		if ( $is_new && ( '' === $value || null === $value ) && '' !== (string) self::setting( $field, 'default' ) ) {
			$value = 'checkbox' === $field['field_type'] ? (int) in_array( strtolower( (string) self::setting( $field, 'default' ) ), array( '1', 'yes', 'true', 'on' ), true ) : self::setting( $field, 'default' );
		}
		$is_group = in_array( $field['field_type'], array( 'radio', 'multiselect', 'hours', 'checkbox' ), true );
		CD_Listing_Form::open_row(
			$field['label'],
			array(
				'for'       => $is_group ? '' : 'cd_field_' . $field['field_key'],
				'required'  => ! empty( $field['is_required'] ),
				'packages'  => $packages,
				'class'     => 'cd-form-row-' . $field['field_type'],
				'condition' => '' !== (string) self::setting( $field, 'cond_field' ) ? array(
					'field' => self::setting( $field, 'cond_field' ),
					'rule'  => self::setting( $field, 'cond_rule' ),
					'value' => self::setting( $field, 'cond_value' ),
				) : null,
			)
		);
		self::render_field_input( $field, $value, array( 'required' => $front_end, 'help' => false, 'role' => 'image' ) );
		CD_Listing_Form::close_row( $field['help_text'] ?? '' );
	}

	protected static function render_hours_input( $name, $value ) {
		$hours = $value ? json_decode( $value, true ) : array();
		$days  = array(
			'mon' => __( 'Monday', 'city-directory' ),
			'tue' => __( 'Tuesday', 'city-directory' ),
			'wed' => __( 'Wednesday', 'city-directory' ),
			'thu' => __( 'Thursday', 'city-directory' ),
			'fri' => __( 'Friday', 'city-directory' ),
			'sat' => __( 'Saturday', 'city-directory' ),
			'sun' => __( 'Sunday', 'city-directory' ),
		);
		echo '<div class="cd-hours-field">';
		foreach ( $days as $key => $label ) {
			printf(
				'<div class="cd-hours-row"><label>%1$s</label><input type="text" name="%2$s[%3$s]" value="%4$s" placeholder="%5$s" /></div>',
				esc_html( $label ),
				esc_attr( $name ),
				esc_attr( $key ),
				esc_attr( $hours[ $key ] ?? '' ),
				esc_attr__( '9:00 AM - 5:00 PM, or Closed', 'city-directory' )
			);
		}
		echo '</div>';
	}

	/**
	 * Reads cd_field_{key} back out of $_POST for every field defined on a type, sanitized
	 * per field type via sanitize_value() below — the counterpart to render_field_input() above.
	 *
	 * @return array{field_key: mixed}
	 */
	public static function sanitize_submitted( $post_type, $package_id = 0 ) {
		$values = array();
		// Only the fields the chosen package includes: a field the package leaves out isn't on the
		// form, so it's neither read (a hand-built POST can't fill it) nor blanked (its stored value
		// stays, in case the listing moves back to a package that has it).
		// Only the admin form sends this marker. Without it (a front-end save), admin-only fields
		// are left alone — like the Phase 17 Private Address checkbox, an unticked checkbox sends
		// nothing, so reading one here would wipe an admin's value.
		$admin_form = isset( $_POST['cd_admin_fields_present'] );
		foreach ( self::for_package( $post_type, $package_id ) as $field ) {
			$key  = $field['field_key'];
			$name = 'cd_field_' . $key;

			if ( ! $admin_form && self::setting( $field, 'admin_only' ) ) {
				continue;
			}

			if ( 'hours' === $field['field_type'] ) {
				$raw = array();
				foreach ( array( 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun' ) as $day ) {
					$raw[ $day ] = sanitize_text_field( wp_unslash( $_POST[ $name ][ $day ] ?? '' ) );
				}
				$values[ $key ] = wp_json_encode( $raw );
				continue;
			}

			if ( 'checkbox' === $field['field_type'] ) {
				$values[ $key ] = ! empty( $_POST[ $name ] ) ? 1 : 0;
				continue;
			}

			// No value to save (Section Heading), or saved separately by handle_uploads() once the
			// listing exists — leaving the key out keeps save_details() from blanking it.
			if ( ! self::has_value( $field['field_type'] ) || in_array( $field['field_type'], self::UPLOAD_TYPES, true ) ) {
				continue;
			}

			if ( 'multiselect' === $field['field_type'] ) {
				$values[ $key ] = self::sanitize_value( $field, array_map( 'sanitize_text_field', (array) wp_unslash( $_POST[ $name ] ?? array() ) ) );
				continue;
			}

			$values[ $key ] = self::sanitize_value( $field, wp_unslash( $_POST[ $name ] ?? '' ) );
		}
		return $values;
	}

	/**
	 * Saves File/Image fields for a listing that now exists: a new upload replaces the stored
	 * attachment, a ticked "Remove" clears it. Called right after CD_DB::save_details() by the
	 * submission form, the front-end edit form and the admin edit screen. Image fields go through
	 * CD_Images (size cap, scaled to 1920px); File fields through media_handle_upload(), so the
	 * site's allowed file types and upload limit apply.
	 *
	 * @return string[] Error messages for uploads that weren't stored.
	 */
	public static function handle_uploads( $post_id, $post_type, $package_id = 0 ) {
		global $wpdb;
		$fields = array_filter( self::for_package( $post_type, $package_id ), static fn( $f ) => in_array( $f['field_type'], self::UPLOAD_TYPES, true ) );
		if ( ! $fields ) {
			return array();
		}
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';

		$table  = CD_DB::table_name( $post_type );
		$errors = array();
		foreach ( $fields as $field ) {
			$name = 'cd_field_' . $field['field_key'];
			$set  = null;
			if ( ! empty( $_POST[ $name . '_remove' ] ) ) {
				$set = array( 'value' => null );
			}
			if ( ! empty( $_FILES[ $name ]['name'] ) ) {
				$attachment_id = 'image' === $field['field_type']
					? CD_Images::upload( $name, $post_id, 'image' )
					: media_handle_upload( $name, $post_id );
				if ( is_wp_error( $attachment_id ) ) {
					/* translators: 1: field label, 2: error message */
					$errors[] = sprintf( __( '%1$s: %2$s', 'city-directory' ), $field['label'], $attachment_id->get_error_message() );
				} else {
					$set = array( 'value' => (int) $attachment_id );
				}
			}
			if ( null !== $set ) {
				$wpdb->update( $table, array( $field['field_key'] => $set['value'] ), array( 'listing_id' => (int) $post_id ) );
			}
		}
		return $errors;
	}

	/**
	 * Labels of required fields left empty in the current front-end submission ($_POST/$_FILES).
	 * For File/Image fields, an attachment already stored on the listing ($details) counts.
	 *
	 * @return string[]
	 */
	public static function missing_required( $post_type, array $details = array(), $package_id = 0 ) {
		$missing    = array();
		$admin_form = isset( $_POST['cd_admin_fields_present'] );
		$fields     = self::for_package( $post_type, $package_id );
		// Values as submitted, for show-if conditions: a hidden field isn't required.
		$posted = array();
		foreach ( $fields as $field ) {
			$posted[ $field['field_key'] ] = 'checkbox' === $field['field_type'] ? ( empty( $_POST[ 'cd_field_' . $field['field_key'] ] ) ? 0 : 1 ) : wp_unslash( $_POST[ 'cd_field_' . $field['field_key'] ] ?? '' );
		}
		foreach ( $fields as $field ) {
			if ( empty( $field['is_required'] ) || ! self::has_value( $field['field_type'] ) ) {
				continue;
			}
			if ( ( ! $admin_form && self::setting( $field, 'admin_only' ) ) || ! self::condition_met( $field, $posted ) ) {
				continue;
			}
			$name = 'cd_field_' . $field['field_key'];
			if ( in_array( $field['field_type'], self::UPLOAD_TYPES, true ) ) {
				$has_new  = ! empty( $_FILES[ $name ]['name'] );
				$has_kept = ! empty( $details[ $field['field_key'] ] ) && empty( $_POST[ $name . '_remove' ] );
				$filled   = $has_new || $has_kept;
			} elseif ( 'hours' === $field['field_type'] ) {
				$filled = '' !== implode( '', array_map( 'trim', (array) wp_unslash( $_POST[ $name ] ?? array() ) ) );
			} elseif ( 'multiselect' === $field['field_type'] ) {
				$filled = ! empty( $_POST[ $name ] );
			} else {
				$filled = '' !== trim( (string) wp_unslash( $_POST[ $name ] ?? '' ) );
			}
			if ( ! $filled ) {
				// A custom message is used in place of the label (its closing period dropped, since
				// the caller's sentence adds one).
				$missing[] = '' !== (string) self::setting( $field, 'required_message' ) ? rtrim( self::setting( $field, 'required_message' ), '. ' ) : $field['label'];
			}
		}
		return $missing;
	}

	/**
	 * The actual per-field-type sanitization rule, independent of $_POST — factored out of
	 * sanitize_submitted() so CSV import (which has no $_POST to read from, just a raw cell
	 * value per row) can apply the exact same rules rather than a second, driftable copy.
	 * Only handles the single-scalar-value field types; 'hours'/'checkbox' are handled by their
	 * own callers directly since their raw shape isn't a plain string either way ($_POST's is a
	 * day-keyed array, a CSV cell's is a JSON string — see sanitize_value_from_csv() instead).
	 */
	public static function sanitize_value( array $field, $raw ) {
		switch ( $field['field_type'] ) {
			case 'textarea':
				return sanitize_textarea_field( (string) $raw );
			case 'html':
				return wp_kses_post( (string) $raw );
			case 'multiselect':
				$picked = array_values( array_intersect( array_map( 'strval', (array) $field['options'] ), array_map( 'strval', (array) $raw ) ) );
				return $picked ? wp_json_encode( $picked ) : null;
			case 'video':
				return esc_url_raw( (string) $raw );
			case 'radio':
				return in_array( (string) $raw, array_map( 'strval', (array) $field['options'] ), true ) ? (string) $raw : '';
			case 'number':
				return ( '' === $raw || null === $raw ) ? null : (float) $raw;
			case 'price_range':
				return ( '' === $raw || null === $raw ) ? null : (int) $raw;
			case 'url':
				return esc_url_raw( (string) $raw );
			case 'email':
				return sanitize_email( (string) $raw );
			case 'date':
				return preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $raw ) ? $raw : null;
			case 'select':
				return in_array( (string) $raw, (array) $field['options'], true ) ? $raw : '';
			case 'time':
			case 'phone':
			case 'text':
			default:
				return sanitize_text_field( (string) $raw );
		}
	}

	/**
	 * The CSV-import counterpart to the $_POST-shaped branches sanitize_submitted() handles
	 * inline (checkbox/hours) — a CSV cell is always one plain string, so "checked" is spelled
	 * as one of a few common truthy words instead of the field simply being present in $_POST,
	 * and a week's hours arrive pre-JSON-encoded in one cell (matching what export produces)
	 * rather than as seven separate day inputs.
	 */
	public static function sanitize_value_from_csv( array $field, $raw ) {
		if ( 'checkbox' === $field['field_type'] ) {
			$normalized = strtolower( trim( (string) $raw ) );
			return in_array( $normalized, array( '1', 'yes', 'true', 'y' ), true ) ? 1 : 0;
		}
		if ( 'hours' === $field['field_type'] ) {
			$decoded = json_decode( (string) $raw, true );
			$decoded = is_array( $decoded ) ? $decoded : array();
			$clean   = array();
			foreach ( array( 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun' ) as $day ) {
				$clean[ $day ] = sanitize_text_field( (string) ( $decoded[ $day ] ?? '' ) );
			}
			return wp_json_encode( $clean );
		}
		if ( 'multiselect' === $field['field_type'] ) {
			// Exported as "a|b"; a JSON array or a comma-separated cell is accepted too.
			$decoded = json_decode( (string) $raw, true );
			$parts   = is_array( $decoded ) ? $decoded : preg_split( '/\s*[|,]\s*/', trim( (string) $raw ) );
			return self::sanitize_value( $field, array_filter( (array) $parts, 'strlen' ) );
		}
		if ( in_array( $field['field_type'], self::UPLOAD_TYPES, true ) || ! self::has_value( $field['field_type'] ) ) {
			return null; // Uploads come in as a URL and are sideloaded after the row exists (CD_Import_Export).
		}
		return self::sanitize_value( $field, $raw );
	}

	/**
	 * Human-readable display for one field's stored value — used by single-listing.php and
	 * the metabox summary. Returns '' for an empty value so callers can skip rendering it.
	 */
	public static function display_value( array $field, $value ) {
		if ( null === $value || '' === $value ) {
			return '';
		}

		switch ( $field['field_type'] ) {
			case 'fieldset':
			case 'claimable':
				return '';
			case 'checkbox':
				return $value ? __( 'Yes', 'city-directory' ) : '';
			case 'textarea':
				return nl2br( esc_html( $value ) );
			case 'html':
				return wp_kses_post( $value );
			case 'multiselect':
				$picked = (array) json_decode( (string) $value, true );
				return $picked ? esc_html( implode( ', ', $picked ) ) : '';
			case 'image':
				return (int) $value ? (string) wp_get_attachment_image( (int) $value, 'medium', false, array( 'class' => 'cd-field-image' ) ) : '';
			case 'file':
				$url = (int) $value ? wp_get_attachment_url( (int) $value ) : '';
				return $url ? sprintf( '<a href="%1$s" target="_blank" rel="noopener">%2$s</a>', esc_url( $url ), esc_html( basename( (string) get_attached_file( (int) $value ) ) ) ) : '';
			case 'video':
				$embed = wp_oembed_get( $value );
				return $embed ? '<div class="cd-field-video">' . $embed . '</div>' : sprintf( '<a href="%1$s" target="_blank" rel="noopener">%1$s</a>', esc_url( $value ) );
			case 'url':
				return sprintf( '<a href="%1$s" target="_blank" rel="noopener">%1$s</a>', esc_url( $value ) );
			case 'email':
				return sprintf( '<a href="mailto:%1$s">%1$s</a>', esc_attr( $value ) );
			case 'phone':
				return sprintf( '<a href="tel:%1$s">%2$s</a>', esc_attr( $value ), esc_html( $value ) );
			case 'price_range':
				return esc_html( str_repeat( '$', max( 1, min( 4, (int) $value ) ) ) );
			case 'date':
				return esc_html( mysql2date( get_option( 'date_format' ), $value ) );
			case 'number':
				return esc_html( number_format_i18n( (float) $value ) );
			case 'hours':
				return self::hours_table_html( $value );
			default:
				return esc_html( $value );
		}
	}

	/** Field types that need a whole block of their own rather than a one-line value. */
	const BLOCK_TYPES = array( 'hours', 'html', 'image', 'video', 'textarea' );

	/**
	 * The one-line fields of a listing, ready to draw as tiles (Phase 82): icon, label and value HTML.
	 * The same rules as render_values() decide what shows (show on page, show-if, empty values).
	 *
	 * @return array<int,array{key:string,type:string,icon:string,label:string,value:string,link:bool,name_only:bool,copy:string}>
	 */
	public static function info_items( array $fields, array $details ) {
		$by_key = array( 'facebook' => 'fa-brands fa-facebook', 'x' => 'fa-brands fa-x-twitter', 'instagram' => 'fa-brands fa-instagram', 'tiktok' => 'fa-brands fa-tiktok' );
		$by_type = array( 'phone' => 'fa-solid fa-phone', 'email' => 'fa-solid fa-envelope', 'url' => 'fa-solid fa-globe', 'price_range' => 'fa-solid fa-tag', 'date' => 'fa-regular fa-calendar', 'checkbox' => 'fa-solid fa-check' );
		$items  = array();
		foreach ( $fields as $field ) {
			if ( in_array( $field['field_type'], array_merge( self::BLOCK_TYPES, array( 'claimable', 'fieldset' ) ), true ) ) {
				continue;
			}
			if ( 'facebook_posts' === $field['field_key'] || ! self::setting( $field, 'show_page' ) || ! self::condition_met( $field, $details ) ) { // The Facebook Posts box draws itself (Phase 129).
				continue;
			}
			$raw     = $details[ $field['field_key'] ] ?? '';
			$display = self::display_value( $field, $raw );
			if ( '' === $display ) {
				continue;
			}
			// A link, a phone number and an email show just the field's name ("Facebook", "Phone", "Email"), not
			// the value (David, 2026-11-29): a tap opens the page, the dialer or the mail app. The phone and
			// email tiles also get a copy button, so the value can be read and copied (Phase 87).
			$name_only = in_array( $field['field_type'], array( 'url', 'phone', 'email' ), true );
			$copy      = '';
			if ( 'url' === $field['field_type'] ) {
				$display = sprintf( '<a href="%1$s" target="_blank" rel="noopener">%2$s</a>', esc_url( $raw ), esc_html( $field['label'] ) );
			} elseif ( 'phone' === $field['field_type'] ) {
				$display = sprintf( '<a href="tel:%1$s">%2$s</a>', esc_attr( $raw ), esc_html( $field['label'] ) );
				$copy    = (string) $raw;
			} elseif ( 'email' === $field['field_type'] ) {
				$display = sprintf( '<a href="mailto:%1$s">%2$s</a>', esc_attr( $raw ), esc_html( $field['label'] ) );
				$copy    = (string) $raw;
			}
			$icon = (string) self::setting( $field, 'icon' );
			if ( '' === $icon ) {
				$icon = $by_key[ $field['field_key'] ] ?? ( $by_type[ $field['field_type'] ] ?? 'fa-solid fa-circle-info' );
			}
			$items[] = array(
				'key'   => $field['field_key'],
				'type'  => $field['field_type'],
				'icon'  => $icon,
				'label' => $field['label'],
				'value' => self::kses_display( $display ),
				'link'  => false !== strpos( $display, '<a ' ),
				'name_only' => $name_only,
				'copy'  => $copy,
			);
		}
		return $items;
	}

	/**
	 * A listing's field values as HTML, in form order — shared by single-listing.php and the
	 * [cd_listing_fields] tag. A Section Heading prints only if a field after it (before the next
	 * heading) actually has a value, so an empty section never leaves a stray heading. Weekly
	 * Hours are skipped here when $skip_hours (single-listing.php shows them separately).
	 *
	 * @param bool $with_labels "Label: value" lines (the tag) vs. bare values (listing sidebar).
	 */
	public static function render_values( array $fields, array $details, $with_labels, array $exclude = array(), $skip_hours = false, $kinds = 'all' ) {
		$html    = '';
		$pending = '';
		foreach ( $fields as $field ) {
			if ( in_array( $field['field_key'], $exclude, true ) || ( $skip_hours && 'hours' === $field['field_type'] ) ) {
				continue;
			}
			// Phase 82: the listing page shows the short fields (phone, email, website...) as tiles under the
			// photo and keeps the long ones (text areas, video, images) in the sidebar.
			if ( 'all' !== $kinds && ( 'block' === $kinds ) !== in_array( $field['field_type'], self::BLOCK_TYPES, true ) ) {
				continue;
			}
			if ( 'claimable' === $field['field_type'] ) {
				continue;
			}
			if ( 'fieldset' === $field['field_type'] ) {
				$pending = '<h4 class="cd-meta-section">' . esc_html( $field['label'] ) . '</h4>';
				continue;
			}
			// Phase 50: fields set not to show on the listing page, or whose show-if condition
			// doesn't hold for this listing.
			if ( 'facebook_posts' === $field['field_key'] || ! self::setting( $field, 'show_page' ) || ! self::condition_met( $field, $details ) ) { // The Facebook Posts box draws itself (Phase 129).
				continue;
			}
			$display = self::display_value( $field, $details[ $field['field_key'] ] ?? '' );
			if ( '' === $display ) {
				continue;
			}
			$html   .= $pending;
			$pending = '';
			$block   = in_array( $field['field_type'], self::BLOCK_TYPES, true );
			$icon    = self::setting( $field, 'icon' ) ? CD_Icons::html( self::setting( $field, 'icon' ), 'cd-field-icon' ) . ' ' : '';
			$label   = $icon . ( $with_labels ? '<strong>' . esc_html( $field['label'] ) . ':</strong> ' : '' );
			if ( 'hours' === $field['field_type'] ) {
				$html .= ( $with_labels ? '<p class="cd-meta-field-label"><strong>' . esc_html( $field['label'] ) . '</strong></p>' : '' ) . $display;
				continue;
			}
			$html .= sprintf(
				'<%1$s class="cd-meta-field cd-meta-field-%2$s cd-meta-type-%3$s">%4$s%5$s</%1$s>',
				$block ? 'div' : 'p',
				esc_attr( $field['field_key'] ),
				esc_attr( $field['field_type'] ),
				$block && $with_labels ? $icon . '<strong>' . esc_html( $field['label'] ) . '</strong><br />' : $label,
				self::kses_display( $display )
			);
		}
		return $html;
	}

	protected static function hours_table_html( $json ) {
		$hours = $json ? json_decode( $json, true ) : array();
		$hours = array_filter( (array) $hours );
		if ( ! $hours ) {
			return '';
		}
		$html = '<table class="cd-hours-table">';
		foreach ( $hours as $day => $range ) {
			$html .= sprintf( '<tr><th>%s</th><td>%s</td></tr>', esc_html( ucfirst( $day ) ), esc_html( $range ?: '—' ) );
		}
		$html .= '</table>';
		return $html;
	}
}

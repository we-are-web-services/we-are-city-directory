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
		add_action( 'admin_post_cd_save_field', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_post_cd_delete_field', array( __CLASS__, 'handle_delete' ) );
	}

	public static function add_menu() {
		add_submenu_page(
			CD_Directory_Types::MENU_SLUG,
			__( 'Custom Fields', 'city-directory' ),
			__( 'Custom Fields', 'city-directory' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);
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
			'select'      => __( 'Dropdown (Select)', 'city-directory' ),
			'checkbox'    => __( 'Checkbox (Yes/No)', 'city-directory' ),
			'url'         => __( 'URL', 'city-directory' ),
			'email'       => __( 'Email', 'city-directory' ),
			'phone'       => __( 'Phone', 'city-directory' ),
			'date'        => __( 'Date', 'city-directory' ),
			'time'        => __( 'Time', 'city-directory' ),
			'hours'       => __( 'Weekly Hours', 'city-directory' ),
			'price_range' => __( 'Price Range ($ - $$$$)', 'city-directory' ),
		);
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
				return 'LONGTEXT DEFAULT NULL';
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
			$row['options'] = $row['options'] ? json_decode( $row['options'], true ) : array();
		}
		return $rows ?: array();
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
			$out[ $type['post_type'] ] = array_map(
				static fn( $f ) => array( 'key' => $f['field_key'], 'label' => $f['label'] ),
				self::for_type( $type['post_type'] )
			);
		}
		return $out;
	}

	public static function get( $id ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table_name() . ' WHERE id = %d', $id ), ARRAY_A );
		if ( $row ) {
			$row['options'] = $row['options'] ? json_decode( $row['options'], true ) : array();
		}
		return $row;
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
			return new WP_Error( 'cd_field_key_taken', __( 'A field with that name already exists on this directory type.', 'city-directory' ) );
		}

		$table       = CD_DB::table_name( $post_type );
		$column_type = self::column_type_for( $field_type );
		$wpdb->query( "ALTER TABLE {$table} ADD COLUMN `{$field_key}` {$column_type}" );
		if ( ! empty( $wpdb->last_error ) ) {
			return new WP_Error( 'cd_field_column_failed', sprintf( __( 'Could not add the underlying database column: %s', 'city-directory' ), $wpdb->last_error ) );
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
				'is_searchable' => ! empty( $field['is_searchable'] ) ? 1 : 0,
				'sort_order'    => (int) ( $field['sort_order'] ?? 0 ),
				'created_at'    => current_time( 'mysql' ),
				'updated_at'    => current_time( 'mysql' ),
			)
		);

		return true;
	}

	protected static function key_from_label( $label ) {
		$key = str_replace( '-', '_', sanitize_key( $label ) );
		return substr( $key, 0, 60 );
	}

	public static function render_page() {
		$types = CD_Directory_Types::all( false );
		// ?cd_type=, not ?post_type=: since each directory type became its own top-level admin
		// menu (Phase 30), WordPress treats a post_type in an admin.php?page= URL as "this page
		// lives under that type's menu", can't find it there, and stops with "Cannot load …".
		$current_post_type = sanitize_key( $_GET['cd_type'] ?? '' );
		if ( '' === $current_post_type || ! CD_Directory_Types::get( $current_post_type ) ) {
			$current_post_type = $types ? $types[0]['post_type'] : '';
		}
		$fields = $current_post_type ? self::for_type( $current_post_type, false ) : array();
		include CD_PLUGIN_DIR . 'templates/admin/fields-list.php';
	}

	public static function handle_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not authorized.', 'city-directory' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'cd_save_field' );

		$post_type = sanitize_key( $_POST['post_type'] ?? '' );
		if ( ! CD_Directory_Types::get( $post_type ) ) {
			wp_die( esc_html__( 'Unknown directory type.', 'city-directory' ), '', array( 'response' => 400 ) );
		}

		$options_raw = wp_unslash( $_POST['options'] ?? '' );
		$options     = '' !== trim( $options_raw ) ? preg_split( '/\r\n|\r|\n/', $options_raw ) : array();

		$result = self::create_field(
			$post_type,
			array(
				'label'         => wp_unslash( $_POST['label'] ?? '' ),
				'field_type'    => sanitize_key( $_POST['field_type'] ?? '' ),
				'options'       => $options,
				'is_required'   => ! empty( $_POST['is_required'] ),
				'is_searchable' => ! empty( $_POST['is_searchable'] ),
				'sort_order'    => (int) ( $_POST['sort_order'] ?? 0 ),
			)
		);

		if ( is_wp_error( $result ) ) {
			wp_die( esc_html( $result->get_error_message() ), '', array( 'response' => 400, 'back_link' => true ) );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&cd_type=' . $post_type . '&saved=1' ) );
		exit;
	}

	public static function handle_delete() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not authorized.', 'city-directory' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'cd_delete_field' );

		global $wpdb;
		$id    = (int) ( $_POST['id'] ?? 0 );
		$field = self::get( $id );
		if ( ! $field ) {
			wp_die( esc_html__( 'Field not found.', 'city-directory' ), '', array( 'response' => 404 ) );
		}

		$table = CD_DB::table_name( $field['post_type'] );
		$wpdb->query( "ALTER TABLE {$table} DROP COLUMN `{$field['field_key']}`" );
		$wpdb->delete( self::table_name(), array( 'id' => $id ) );

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&cd_type=' . $field['post_type'] . '&deleted=1' ) );
		exit;
	}

	/**
	 * Renders the actual <input>/<select>/etc. for one field's value — shared by the admin
	 * metabox and the front-end submission form so the two never drift apart on markup.
	 * Field name is always cd_field_{field_key}, read back by sanitize_submitted() below.
	 */
	public static function render_field_input( array $field, $value ) {
		$name = 'cd_field_' . $field['field_key'];
		$id   = 'cd_field_' . $field['field_key'];

		switch ( $field['field_type'] ) {
			case 'textarea':
				printf( '<textarea id="%1$s" name="%2$s" rows="4">%3$s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_textarea( $value ) );
				break;

			case 'number':
				printf( '<input type="number" step="any" id="%1$s" name="%2$s" value="%3$s" />', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ) );
				break;

			case 'checkbox':
				printf(
					'<label><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s /> %4$s</label>',
					esc_attr( $id ),
					esc_attr( $name ),
					checked( 1, (int) $value, false ),
					esc_html__( 'Yes', 'city-directory' )
				);
				break;

			case 'select':
				printf( '<select id="%1$s" name="%2$s"><option value="">%3$s</option>', esc_attr( $id ), esc_attr( $name ), esc_html__( '— None —', 'city-directory' ) );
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
				printf( '<input type="date" id="%1$s" name="%2$s" value="%3$s" />', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ) );
				break;

			case 'time':
				printf( '<input type="time" id="%1$s" name="%2$s" value="%3$s" />', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ) );
				break;

			case 'hours':
				self::render_hours_input( $name, $value );
				break;

			case 'url':
				printf( '<input type="url" id="%1$s" name="%2$s" value="%3$s" />', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ) );
				break;

			case 'email':
				printf( '<input type="email" id="%1$s" name="%2$s" value="%3$s" />', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ) );
				break;

			case 'phone':
			case 'text':
			default:
				printf( '<input type="text" id="%1$s" name="%2$s" value="%3$s" />', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ) );
				break;
		}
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
	public static function sanitize_submitted( $post_type ) {
		$values = array();
		foreach ( self::for_type( $post_type ) as $field ) {
			$key  = $field['field_key'];
			$name = 'cd_field_' . $key;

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

			$values[ $key ] = self::sanitize_value( $field, wp_unslash( $_POST[ $name ] ?? '' ) );
		}
		return $values;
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
			case 'checkbox':
				return $value ? __( 'Yes', 'city-directory' ) : '';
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

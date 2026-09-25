<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Closes a real, named gap: the metabox was the only admin surface that actually knew about a
 * directory type's own custom fields — the plain wp-admin list table (edit.php?post_type=X) was
 * the same generic Title/Author/Date table every WordPress CPT gets, with no way to see (let
 * alone sort by) a Business's phone number or any other custom field without opening each
 * listing individually. Adds one real, sortable list-table column per custom field the type
 * defines (excluding Weekly Hours, which has no sensible single-column display or sort order).
 */
class CD_Admin_List_Columns {

	const SORT_PREFIX = 'cd_field_';

	public static function init() {
		foreach ( CD_Directory_Types::all( true ) as $type ) {
			$post_type = $type['post_type'];
			add_filter( "manage_{$post_type}_posts_columns", array( __CLASS__, 'add_columns' ) );
			add_filter( "manage_edit-{$post_type}_sortable_columns", array( __CLASS__, 'sortable_columns' ) );
		}
		add_action( 'manage_posts_custom_column', array( __CLASS__, 'render_column' ), 10, 2 );
		add_filter( 'posts_clauses', array( __CLASS__, 'apply_custom_sort' ), 10, 2 );
	}

	protected static function fields_for_current_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! CD_Directory_Types::is_registered( $screen->post_type ) ) {
			return array();
		}
		return array_values(
			array_filter(
				CD_Custom_Fields::for_type( $screen->post_type ),
				static fn( $f ) => in_array( $f['field_type'], CD_Custom_Fields::ADMIN_COLUMN_TYPES, true )
			)
		);
	}

	public static function add_columns( $columns ) {
		$fields = self::fields_for_current_screen();
		if ( ! $fields ) {
			return $columns;
		}

		$new_columns = array();
		foreach ( $columns as $key => $label ) {
			$new_columns[ $key ] = $label;
			if ( 'title' === $key ) {
				foreach ( $fields as $field ) {
					$new_columns[ self::SORT_PREFIX . $field['field_key'] ] = $field['label'];
				}
			}
		}
		return $new_columns;
	}

	public static function sortable_columns( $columns ) {
		foreach ( self::fields_for_current_screen() as $field ) {
			$columns[ self::SORT_PREFIX . $field['field_key'] ] = self::SORT_PREFIX . $field['field_key'];
		}
		return $columns;
	}

	public static function render_column( $column, $post_id ) {
		if ( 0 !== strpos( $column, self::SORT_PREFIX ) ) {
			return;
		}
		$post_type = get_post_type( $post_id );
		if ( ! CD_Directory_Types::is_registered( $post_type ) ) {
			return;
		}

		$field_key = substr( $column, strlen( self::SORT_PREFIX ) );
		foreach ( CD_Custom_Fields::for_type( $post_type ) as $field ) {
			if ( $field['field_key'] !== $field_key ) {
				continue;
			}
			$details = CD_DB::get_details( $post_id, $post_type );
			$display = CD_Custom_Fields::display_value( $field, $details[ $field_key ] ?? '' );
			echo '' !== $display ? wp_kses_post( $display ) : '—';
			return;
		}
	}

	/**
	 * A custom field's values live in the type's own details table, not postmeta, so
	 * WordPress's built-in orderby=meta_value sorting can't reach them — this joins that table
	 * directly and orders by the requested column instead, only when the query is genuinely
	 * asking to sort by one of ours. $field_key is always checked against that type's real,
	 * already-defined fields before ever reaching SQL, the same safe-column-interpolation
	 * pattern already used for ALTER TABLE elsewhere in this plugin.
	 */
	public static function apply_custom_sort( $clauses, $query ) {
		if ( ! is_admin() || ! $query->is_main_query() ) {
			return $clauses;
		}

		$post_type = $query->get( 'post_type' );
		$orderby   = $query->get( 'orderby' );
		if ( ! is_string( $post_type ) || ! is_string( $orderby ) || 0 !== strpos( $orderby, self::SORT_PREFIX ) ) {
			return $clauses;
		}
		if ( ! CD_Directory_Types::is_registered( $post_type ) ) {
			return $clauses;
		}

		$field_key   = substr( $orderby, strlen( self::SORT_PREFIX ) );
		$valid_keys  = wp_list_pluck( CD_Custom_Fields::for_type( $post_type ), 'field_key' );
		if ( ! in_array( $field_key, $valid_keys, true ) ) {
			return $clauses;
		}

		global $wpdb;
		$table      = CD_DB::table_name( $post_type );
		$direction  = 'DESC' === strtoupper( (string) $query->get( 'order' ) ) ? 'DESC' : 'ASC';

		$clauses['join']   .= " LEFT JOIN {$table} cd_admin_sort ON cd_admin_sort.listing_id = {$wpdb->posts}.ID";
		$clauses['orderby'] = "cd_admin_sort.`{$field_key}` {$direction}";

		return $clauses;
	}
}

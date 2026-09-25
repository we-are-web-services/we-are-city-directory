<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Bulk CSV export/import, one directory type at a time — matches this plugin's per-type-table
 * architecture (there's no single "all listings" table to dump/load generically). Export is a
 * straight download; import is a real wizard (upload → preview detected columns → map each to a
 * target field → run) rather than a strict "your headers must already match" file, since a
 * real-world CSV rarely already uses this plugin's internal column names.
 *
 * Import is deliberately create-only — every row always becomes a brand-new listing, never
 * updates an existing one. Safer default: an import can never silently overwrite real data,
 * at the cost of not being usable as a bulk-edit mechanism.
 */
class CD_Import_Export {

	const PAGE_SLUG      = 'city-directory-import-export';
	const UPLOAD_SUBDIR  = 'cd-imports';
	const TRANSIENT_PREFIX = 'cd_import_';
	const TRANSIENT_TTL  = HOUR_IN_SECONDS;
	const STALE_FILE_AGE = 2 * HOUR_IN_SECONDS;
	const BATCH_SIZE     = 25;
	const MAX_UPLOAD_BYTES = 10485760; // 10MB — generous for a plain-text CSV, matches this plugin's other conservative upload limits.
	const PREVIEW_ROWS   = 3;

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'admin_post_cd_export_csv', array( __CLASS__, 'handle_export' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	public static function add_menu() {
		add_submenu_page(
			CD_Directory_Types::MENU_SLUG,
			__( 'Import / Export', 'city-directory' ),
			__( 'Import / Export', 'city-directory' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	public static function enqueue( $hook ) {
		if ( ! isset( $_GET['page'] ) || self::PAGE_SLUG !== $_GET['page'] ) {
			return;
		}
		wp_enqueue_style( 'cd-admin', CD_PLUGIN_URL . 'assets/css/city-directory-admin.css', array(), CD_VERSION );
		wp_enqueue_script( 'cd-import-export', CD_PLUGIN_URL . 'assets/js/city-directory-import.js', array(), CD_VERSION, true );
		wp_localize_script(
			'cd-import-export',
			'cdImportExport',
			array(
				'restBase'  => esc_url_raw( rest_url( 'city-directory/v1/' ) ),
				'restNonce' => wp_create_nonce( 'wp_rest' ),
			)
		);
	}

	public static function render_page() {
		self::cleanup_stale_uploads();
		$types              = CD_Directory_Types::all( false );
		// ?cd_type=, not ?post_type=: since each directory type became its own top-level admin
		// menu (Phase 30), WordPress treats a post_type in an admin.php?page= URL as "this page
		// lives under that type's menu", can't find it there, and stops with "Cannot load …".
		$current_post_type  = sanitize_key( $_GET['cd_type'] ?? '' );
		if ( '' === $current_post_type || ! CD_Directory_Types::get( $current_post_type ) ) {
			$current_post_type = $types ? $types[0]['post_type'] : '';
		}
		include CD_PLUGIN_DIR . 'templates/admin/import-export.php';
	}

	// -----------------------------------------------------------------
	// Shared column/field-target definitions
	// -----------------------------------------------------------------

	/**
	 * One entry per exportable column, in export column order. Also doubles as the import
	 * mapping target list (minus 'id', which only makes sense as an export-time reference —
	 * import is create-only, so there's nothing to match an existing row's ID against).
	 *
	 * @return array{key:string,label:string,field?:array}[]
	 */
	protected static function column_definitions( $post_type ) {
		$columns = array(
			array( 'key' => 'id', 'label' => __( 'Listing ID', 'city-directory' ) ),
			array( 'key' => 'title', 'label' => __( 'Title', 'city-directory' ) ),
			array( 'key' => 'description', 'label' => __( 'Description', 'city-directory' ) ),
			array( 'key' => 'featured_image_url', 'label' => __( 'Featured Image URL', 'city-directory' ) ),
			array( 'key' => 'gallery_image_urls', 'label' => __( 'Gallery Image URLs (comma-separated)', 'city-directory' ) ),
			array( 'key' => 'status', 'label' => __( 'Status (publish/pending/draft)', 'city-directory' ) ),
			array( 'key' => 'owner', 'label' => __( 'Owner Email or Username', 'city-directory' ) ),
			array( 'key' => 'address_line1', 'label' => __( 'Address Line 1', 'city-directory' ) ),
			array( 'key' => 'address_line2', 'label' => __( 'Address Line 2', 'city-directory' ) ),
			array( 'key' => 'city', 'label' => __( 'City', 'city-directory' ) ),
			array( 'key' => 'region', 'label' => __( 'Region / State', 'city-directory' ) ),
			array( 'key' => 'postal_code', 'label' => __( 'Postal Code', 'city-directory' ) ),
			array( 'key' => 'country', 'label' => __( 'Country', 'city-directory' ) ),
			array( 'key' => 'category', 'label' => __( 'Categories (comma-separated)', 'city-directory' ) ),
			array( 'key' => 'tags', 'label' => __( 'Tags (comma-separated)', 'city-directory' ) ),
			array( 'key' => 'allow_external_links', 'label' => __( 'Allow Others to Link to This Listing', 'city-directory' ) ),
			array( 'key' => 'private_address', 'label' => __( 'Private Address (hide from map/public address)', 'city-directory' ) ),
		);

		foreach ( CD_Custom_Fields::for_type( $post_type ) as $field ) {
			if ( ! CD_Custom_Fields::has_value( $field['field_type'] ) ) {
				continue; // A Section Heading holds no data.
			}
			$columns[] = array( 'key' => $field['field_key'], 'label' => $field['label'], 'field' => $field );
		}

		if ( CD_Events::type_supports_events( $post_type ) ) {
			$columns[] = array( 'key' => 'event_start_date', 'label' => __( 'Event Start Date', 'city-directory' ) );
			$columns[] = array( 'key' => 'event_start_time', 'label' => __( 'Event Start Time', 'city-directory' ) );
			$columns[] = array( 'key' => 'event_end_date', 'label' => __( 'Event End Date', 'city-directory' ) );
			$columns[] = array( 'key' => 'event_end_time', 'label' => __( 'Event End Time', 'city-directory' ) );
			$columns[] = array( 'key' => 'event_recurrence', 'label' => __( 'Event Recurrence (none/daily/weekly/monthly)', 'city-directory' ) );
			$columns[] = array( 'key' => 'event_recurrence_until', 'label' => __( 'Event Recurrence Until', 'city-directory' ) );
		}

		return $columns;
	}

	protected static function import_field_targets( $post_type ) {
		$targets = array();
		foreach ( self::column_definitions( $post_type ) as $column ) {
			if ( 'id' === $column['key'] ) {
				continue;
			}
			$targets[] = array( 'key' => $column['key'], 'label' => $column['label'] );
		}
		return $targets;
	}

	// -----------------------------------------------------------------
	// Export
	// -----------------------------------------------------------------

	public static function handle_export() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not authorized.', 'city-directory' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'cd_export_csv' );

		$post_type = sanitize_key( $_POST['post_type'] ?? '' );
		$type      = CD_Directory_Types::get( $post_type );
		if ( ! $type ) {
			wp_die( esc_html__( 'Unknown custom post type.', 'city-directory' ), '', array( 'response' => 400 ) );
		}

		global $wpdb;
		$table = CD_DB::table_name( $post_type );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} ORDER BY listing_id ASC" ), ARRAY_A ); // phpcs:ignore -- $table is derived from a registered post_type, not request input.

		$columns = self::column_definitions( $post_type );

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $post_type . '-export-' . gmdate( 'Y-m-d' ) . '.csv' ) . '"' );

		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, wp_list_pluck( $columns, 'label' ) );
		foreach ( $rows as $row ) {
			fputcsv( $out, self::export_row_values( $columns, $row, $post_type ) );
		}
		fclose( $out );
		exit;
	}

	protected static function export_row_values( array $columns, array $row, $post_type ) {
		$post   = get_post( $row['listing_id'] );
		$values = array();

		foreach ( $columns as $column ) {
			switch ( $column['key'] ) {
				case 'id':
					$values[] = $row['listing_id'];
					break;
				case 'title':
					$values[] = $post ? $post->post_title : '';
					break;
				case 'description':
					$values[] = $post ? $post->post_content : '';
					break;
				case 'featured_image_url':
					$values[] = $post && has_post_thumbnail( $post ) ? get_the_post_thumbnail_url( $post, 'full' ) : '';
					break;
				case 'gallery_image_urls':
					$urls = array_map(
						static function ( $attachment_id ) {
							return wp_get_attachment_image_url( $attachment_id, 'full' );
						},
						CD_Gallery::get_ids( $row['listing_id'] )
					);
					$values[] = implode( ', ', array_filter( $urls ) );
					break;
				case 'status':
					$values[] = $post ? $post->post_status : '';
					break;
				case 'owner':
					$author   = $post ? get_userdata( $post->post_author ) : false;
					$values[] = $author ? $author->user_email : '';
					break;
				case 'category':
					$values[] = self::term_names_csv( $row['listing_id'], CD_Directory_Types::category_tax( $post_type ) );
					break;
				case 'tags':
					$values[] = self::term_names_csv( $row['listing_id'], CD_Directory_Types::tag_tax( $post_type ) );
					break;
				case 'event_start_date':
					$values[] = CD_Events::split_date( $row['event_start'] ?? '' );
					break;
				case 'event_start_time':
					$values[] = CD_Events::split_time( $row['event_start'] ?? '' );
					break;
				case 'event_end_date':
					$values[] = CD_Events::split_date( $row['event_end'] ?? '' );
					break;
				case 'event_end_time':
					$values[] = CD_Events::split_time( $row['event_end'] ?? '' );
					break;
				default:
					// Base address columns and most custom fields store their export-ready value
					// as-is in the details row (checkbox 0/1, hours already JSON, etc.). Multi
					// Select exports as "a|b", and File/Image as the file's URL, so either can be
					// re-imported.
					$raw   = $row[ $column['key'] ] ?? '';
					$ftype = $column['field']['field_type'] ?? '';
					if ( 'multiselect' === $ftype ) {
						$raw = implode( '|', (array) json_decode( (string) $raw, true ) );
					} elseif ( in_array( $ftype, CD_Custom_Fields::UPLOAD_TYPES, true ) ) {
						$raw = (int) $raw ? (string) wp_get_attachment_url( (int) $raw ) : '';
					}
					$values[] = $raw;
					break;
			}
		}
		return $values;
	}

	protected static function term_names_csv( $listing_id, $taxonomy ) {
		$terms = get_the_terms( $listing_id, $taxonomy );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return '';
		}
		return implode( ', ', wp_list_pluck( $terms, 'name' ) );
	}

	// -----------------------------------------------------------------
	// Import
	// -----------------------------------------------------------------

	public static function register_routes() {
		$admin_only = function () {
			return current_user_can( 'manage_options' );
		};

		register_rest_route(
			'city-directory/v1',
			'/import/preview',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'route_preview' ),
				'permission_callback' => $admin_only,
			)
		);
		register_rest_route(
			'city-directory/v1',
			'/import/batch',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'route_batch' ),
				'permission_callback' => $admin_only,
			)
		);
	}

	protected static function upload_dir_path() {
		$upload = wp_upload_dir();
		$dir    = trailingslashit( $upload['basedir'] ) . self::UPLOAD_SUBDIR;
		if ( ! file_exists( $dir ) ) {
			wp_mkdir_p( $dir );
			file_put_contents( trailingslashit( $dir ) . 'index.php', "<?php\n// Silence is golden.\n" );
			file_put_contents( trailingslashit( $dir ) . '.htaccess', "Require all denied\nDeny from all\n" );
		}
		return $dir;
	}

	protected static function cleanup_stale_uploads() {
		$dir = self::upload_dir_path();
		foreach ( glob( trailingslashit( $dir ) . '*.csv' ) ?: array() as $file ) {
			if ( filemtime( $file ) < time() - self::STALE_FILE_AGE ) {
				@unlink( $file ); // phpcs:ignore -- best-effort cleanup of an abandoned import's temp file.
			}
		}
	}

	public static function route_preview( WP_REST_Request $request ) {
		$post_type = sanitize_key( $request->get_param( 'post_type' ) );
		if ( ! CD_Directory_Types::get( $post_type ) ) {
			return new WP_Error( 'cd_invalid_type', __( 'Unknown custom post type.', 'city-directory' ), array( 'status' => 400 ) );
		}

		$files = $request->get_file_params();
		if ( empty( $files['csv_file']['tmp_name'] ) || UPLOAD_ERR_OK !== $files['csv_file']['error'] ) {
			return new WP_Error( 'cd_upload_failed', __( 'No file was uploaded, or the upload failed.', 'city-directory' ), array( 'status' => 400 ) );
		}
		if ( $files['csv_file']['size'] > self::MAX_UPLOAD_BYTES ) {
			return new WP_Error( 'cd_upload_too_large', __( 'That file is too large (10MB max).', 'city-directory' ), array( 'status' => 400 ) );
		}
		$ext = strtolower( pathinfo( $files['csv_file']['name'], PATHINFO_EXTENSION ) );
		if ( 'csv' !== $ext ) {
			return new WP_Error( 'cd_invalid_file', __( 'Please upload a .csv file.', 'city-directory' ), array( 'status' => 400 ) );
		}

		$dir   = self::upload_dir_path();
		$token = wp_generate_password( 32, false, false );
		$dest  = trailingslashit( $dir ) . $token . '.csv';
		if ( ! move_uploaded_file( $files['csv_file']['tmp_name'], $dest ) ) {
			return new WP_Error( 'cd_upload_move_failed', __( 'Could not store the uploaded file.', 'city-directory' ), array( 'status' => 500 ) );
		}

		$handle = fopen( $dest, 'r' );
		$headers = $handle ? fgetcsv( $handle ) : false;
		if ( ! $headers ) {
			if ( $handle ) {
				fclose( $handle );
			}
			@unlink( $dest ); // phpcs:ignore -- cleaning up a file that turned out to be unusable.
			return new WP_Error( 'cd_empty_csv', __( 'That CSV file appears to be empty.', 'city-directory' ), array( 'status' => 400 ) );
		}

		$preview_rows = array();
		$total_rows   = 0;
		while ( ( $row = fgetcsv( $handle ) ) !== false ) {
			if ( 1 === count( $row ) && null === $row[0] ) {
				continue; // a genuinely blank line — fgetcsv still returns a one-element array for it.
			}
			$total_rows++;
			if ( count( $preview_rows ) < self::PREVIEW_ROWS ) {
				$preview_rows[] = $row;
			}
		}
		fclose( $handle );

		set_transient(
			self::TRANSIENT_PREFIX . $token,
			array(
				'user_id'    => get_current_user_id(),
				'post_type'  => $post_type,
				'file'       => $dest,
				'total_rows' => $total_rows,
			),
			self::TRANSIENT_TTL
		);

		return new WP_REST_Response(
			array(
				'import_token'  => $token,
				'headers'       => $headers,
				'preview_rows'  => $preview_rows,
				'total_rows'    => $total_rows,
				'field_targets' => self::import_field_targets( $post_type ),
			),
			200
		);
	}

	public static function route_batch( WP_REST_Request $request ) {
		$token = sanitize_text_field( $request->get_param( 'import_token' ) );
		$info  = get_transient( self::TRANSIENT_PREFIX . $token );
		if ( ! $info || (int) $info['user_id'] !== get_current_user_id() ) {
			return new WP_Error( 'cd_invalid_token', __( 'This import session has expired or is invalid. Please upload the file again.', 'city-directory' ), array( 'status' => 400 ) );
		}

		$mapping = (array) $request->get_param( 'mapping' );
		$offset  = max( 0, (int) $request->get_param( 'offset' ) );

		$handle = fopen( $info['file'], 'r' );
		if ( ! $handle ) {
			return new WP_Error( 'cd_file_missing', __( 'The uploaded file could not be found. Please upload it again.', 'city-directory' ), array( 'status' => 400 ) );
		}
		fgetcsv( $handle ); // skip the header row.
		for ( $i = 0; $i < $offset && false !== fgetcsv( $handle ); $i++ ) {
			// skip rows already processed by an earlier batch.
		}

		$created   = 0;
		$errors    = array();
		$processed = 0;
		while ( $processed < self::BATCH_SIZE && ( $row = fgetcsv( $handle ) ) !== false ) {
			$processed++;
			$result = self::import_row( $info['post_type'], $mapping, $row );
			if ( is_wp_error( $result ) ) {
				$errors[] = array( 'row' => $offset + $processed, 'message' => $result->get_error_message() );
			} else {
				$created++;
			}
		}
		fclose( $handle );

		$new_offset = $offset + $processed;
		$done       = $new_offset >= $info['total_rows'];
		if ( $done ) {
			@unlink( $info['file'] ); // phpcs:ignore -- the import is finished, this file has served its purpose.
			delete_transient( self::TRANSIENT_PREFIX . $token );
		}

		return new WP_REST_Response(
			array(
				'processed'  => $processed,
				'created'    => $created,
				'errors'     => $errors,
				'offset'     => $new_offset,
				'total_rows' => $info['total_rows'],
				'done'       => $done,
			),
			200
		);
	}

	/**
	 * @return int|WP_Error The new post ID, or an error explaining why this one row was skipped
	 *         (a bad row never aborts the rest of the import — see route_batch()'s loop).
	 */
	protected static function import_row( $post_type, array $mapping, array $row ) {
		$values = array();
		foreach ( $mapping as $column_index => $target_key ) {
			if ( '' === $target_key || '_ignore' === $target_key ) {
				continue;
			}
			$values[ $target_key ] = $row[ (int) $column_index ] ?? '';
		}

		$title = trim( sanitize_text_field( $values['title'] ?? '' ) );
		if ( '' === $title ) {
			return new WP_Error( 'cd_row_missing_title', __( 'Missing a title.', 'city-directory' ) );
		}

		$status = sanitize_key( $values['status'] ?? 'publish' );
		if ( ! in_array( $status, array( 'publish', 'pending', 'draft' ), true ) ) {
			$status = 'publish';
		}

		$author_id = get_current_user_id();
		if ( ! empty( $values['owner'] ) ) {
			$owner_raw = sanitize_text_field( $values['owner'] );
			$user      = is_email( $owner_raw ) ? get_user_by( 'email', $owner_raw ) : get_user_by( 'login', $owner_raw );
			if ( $user ) {
				$author_id = $user->ID;
			}
		}

		$post_id = wp_insert_post(
			array(
				'post_type'    => $post_type,
				'post_title'   => $title,
				'post_content' => wp_kses_post( $values['description'] ?? '' ),
				'post_status'  => $status,
				'post_author'  => $author_id,
				'meta_input'   => array( CD_Facebook::IMPORTED_META => 1 ),
			),
			true
		);
		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		$fields = array(
			'address_line1' => sanitize_text_field( $values['address_line1'] ?? '' ),
			'address_line2' => sanitize_text_field( $values['address_line2'] ?? '' ),
			'city'          => sanitize_text_field( $values['city'] ?? '' ),
			'region'        => sanitize_text_field( $values['region'] ?? '' ),
			'postal_code'   => sanitize_text_field( $values['postal_code'] ?? '' ),
			'country'       => sanitize_text_field( $values['country'] ?? '' ),
		);

		if ( array_key_exists( 'allow_external_links', $values ) ) {
			$normalized = strtolower( trim( (string) $values['allow_external_links'] ) );
			$fields['allow_external_links'] = in_array( $normalized, array( '1', 'yes', 'true', 'y' ), true ) ? 1 : 0;
		}

		if ( array_key_exists( 'private_address', $values ) ) {
			$normalized = strtolower( trim( (string) $values['private_address'] ) );
			$fields['private_address'] = in_array( $normalized, array( '1', 'yes', 'true', 'y' ), true ) ? 1 : 0;
		}

		foreach ( CD_Custom_Fields::for_type( $post_type ) as $field ) {
			$key = $field['field_key'];
			if ( array_key_exists( $key, $values ) ) {
				$fields[ $key ] = CD_Custom_Fields::sanitize_value_from_csv( $field, $values[ $key ] );
			}
		}

		if ( CD_Events::type_supports_events( $post_type ) && (
			array_key_exists( 'event_start_date', $values )
			|| array_key_exists( 'event_end_date', $values )
			|| array_key_exists( 'event_recurrence', $values )
		) ) {
			$fields = array_merge(
				$fields,
				CD_Events::build_event_fields(
					$values['event_start_date'] ?? '',
					$values['event_start_time'] ?? '',
					$values['event_end_date'] ?? '',
					$values['event_end_time'] ?? '',
					$values['event_recurrence'] ?? 'none',
					$values['event_recurrence_until'] ?? ''
				)
			);
		}

		CD_DB::save_details( $post_id, $post_type, $fields );

		if ( ! empty( $values['featured_image_url'] ) ) {
			self::attach_featured_image_from_url( $post_id, $values['featured_image_url'] );
		}

		// File/Image custom fields: the cell is a URL, downloaded into the Media Library now that
		// the listing exists. Best-effort, like the featured image — a bad URL never fails the row.
		foreach ( CD_Custom_Fields::for_type( $post_type ) as $field ) {
			if ( in_array( $field['field_type'], CD_Custom_Fields::UPLOAD_TYPES, true ) && ! empty( $values[ $field['field_key'] ] ) ) {
				$attachment_id = self::sideload_file_from_url( $post_id, $values[ $field['field_key'] ], 'image' === $field['field_type'] );
				if ( $attachment_id ) {
					global $wpdb;
					$wpdb->update( CD_DB::table_name( $post_type ), array( $field['field_key'] => $attachment_id ), array( 'listing_id' => $post_id ) );
				}
			}
		}

		if ( ! empty( $values['gallery_image_urls'] ) ) {
			self::attach_gallery_images_from_urls( $post_id, $values['gallery_image_urls'] );
		}

		if ( ! empty( $values['category'] ) ) {
			self::set_terms_from_csv( $post_id, CD_Directory_Types::category_tax( $post_type ), $values['category'] );
		}
		if ( ! empty( $values['tags'] ) ) {
			self::set_terms_from_csv( $post_id, CD_Directory_Types::tag_tax( $post_type ), $values['tags'] );
		}

		return $post_id;
	}

	/**
	 * Best-effort: downloads and attaches a featured image from a CSV-supplied URL. A bad or
	 * unreachable URL never fails the row — the listing itself already exists by this point, and
	 * a missing image is something the owner can add by hand afterward, same as before this
	 * column existed (see the "CSV import doesn't handle a listing's featured image" gap in
	 * README.md).
	 */
	/**
	 * Downloads a URL into the Media Library, attached to $post_id. Images go through
	 * media_sideload_image() (same as the featured image column); other files through
	 * download_url() + media_handle_sideload(), which applies the site's allowed file types.
	 *
	 * @return int Attachment ID, or 0 on any failure.
	 */
	protected static function sideload_file_from_url( $post_id, $url, $image_only ) {
		$url = esc_url_raw( trim( (string) $url ) );
		if ( '' === $url || ! wp_http_validate_url( $url ) ) {
			return 0;
		}
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		if ( $image_only ) {
			$id = media_sideload_image( $url, $post_id, null, 'id' );
			return is_wp_error( $id ) ? 0 : (int) $id;
		}
		$tmp = download_url( $url );
		if ( is_wp_error( $tmp ) ) {
			return 0;
		}
		$id = media_handle_sideload( array( 'name' => basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ), 'tmp_name' => $tmp ), $post_id );
		if ( is_wp_error( $id ) ) {
			@unlink( $tmp ); // phpcs:ignore -- temp file cleanup.
			return 0;
		}
		return (int) $id;
	}

	protected static function attach_featured_image_from_url( $post_id, $url ) {
		$url = esc_url_raw( trim( $url ) );
		if ( '' === $url || ! wp_http_validate_url( $url ) ) {
			return;
		}

		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';

		$attachment_id = media_sideload_image( $url, $post_id, null, 'id' );
		if ( ! is_wp_error( $attachment_id ) ) {
			set_post_thumbnail( $post_id, $attachment_id );
		}
	}

	/**
	 * Same best-effort reasoning as attach_featured_image_from_url() above, for every gallery
	 * photo URL in the column — a bad URL among several is skipped, not a whole-row failure. No
	 * max_photos cap applied here: CSV import is create-only and never assigns a package to the
	 * new listing at all (packages are a front-end/admin-only concept, not a CSV column), so
	 * there's no real limit to enforce yet at this point in the row's life.
	 */
	protected static function attach_gallery_images_from_urls( $post_id, $csv_value ) {
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';

		$gallery_ids = CD_Gallery::get_ids( $post_id );
		foreach ( array_filter( array_map( 'trim', explode( ',', $csv_value ) ) ) as $url ) {
			$url = esc_url_raw( $url );
			if ( '' === $url || ! wp_http_validate_url( $url ) ) {
				continue;
			}
			$attachment_id = media_sideload_image( $url, $post_id, null, 'id' );
			if ( ! is_wp_error( $attachment_id ) ) {
				$gallery_ids[] = $attachment_id;
			}
		}
		update_post_meta( $post_id, CD_Gallery::META_KEY, $gallery_ids );
	}

	protected static function set_terms_from_csv( $post_id, $taxonomy, $csv_value ) {
		$names = array_filter( array_map( 'trim', explode( ',', $csv_value ) ) );
		if ( ! $names ) {
			return;
		}
		$term_ids = array();
		foreach ( $names as $name ) {
			$name = sanitize_text_field( $name );
			$term = get_term_by( 'name', $name, $taxonomy );
			if ( ! $term ) {
				$inserted = wp_insert_term( $name, $taxonomy );
				if ( is_wp_error( $inserted ) ) {
					continue;
				}
				$term_ids[] = $inserted['term_id'];
			} else {
				$term_ids[] = $term->term_id;
			}
		}
		if ( $term_ids ) {
			wp_set_object_terms( $post_id, $term_ids, $taxonomy );
		}
	}
}

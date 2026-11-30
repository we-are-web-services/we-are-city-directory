<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each type's own list of sort options (Phase 45), modelled on GeoDirectory's per-CPT Sorting
 * screen: the owner builds the list, drags it into order, renames entries, turns them on or off,
 * and marks one as the default. Each option is up to three sort keys ("Featured first → then
 * Newest"), so tie-breakers need no separate concept.
 *
 * Everything that sorts listings reads from here: the visitor Sort dropdown in the search form
 * and the results bar, archive and category pages (the default), Listings blocks, Divi modules
 * and the Shortcode Builder. It replaces both the four hard-coded sorts and the hidden
 * "boost-badge listings always first" rule that used to be baked into CD_Search::query().
 *
 * Stored in one option, `cd_sorting`, keyed by post type:
 *   [ post_type => [ 'default' => option id, 'options' => [ [ id, label, active, keys[] ], … ] ] ]
 * where each key is [ 'source' => …, 'dir' => 'asc'|'desc' ]. A type with nothing saved uses
 * default_config(), so a new site or a new type needs no seeding.
 *
 * Sources: date, modified, title, rating, reviews, random, distance, event_date, badge:{term_id},
 * field:{field_key}. Every source turns into SQL here from a fixed list or from our own stored
 * field/badge records, never from request text, so nothing a visitor sends reaches the ORDER BY.
 */
class CD_Sorting {

	const OPTION     = 'cd_sorting';
	const PAGE_SLUG  = 'cd-sorting';
	const MAX_KEYS   = 3;

	/** Custom field types that make sense to sort by (they're real columns on the details table). */
	const SORTABLE_FIELD_TYPES = array( 'text', 'number', 'date', 'time', 'price_range', 'select', 'radio', 'checkbox' );

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ), 20 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'admin_post_cd_save_sorting', array( __CLASS__, 'handle_save' ) );
	}

	/* ------------------------------------------------------------------ *
	 * Configuration
	 * ------------------------------------------------------------------ */

	/**
	 * The starting list for a type: Featured first → Newest as the default (how every site
	 * behaved before Phase 45), plus the plain choices visitors had before. Events default to
	 * upcoming events first, which is what a visitor expects from an events list.
	 */
	public static function default_config( $post_type ) {
		$featured_keys = array();
		foreach ( self::legacy_featured_badge_ids() as $badge_id ) {
			$featured_keys[] = array( 'source' => 'badge:' . $badge_id, 'dir' => 'desc' );
		}
		$featured_keys = array_slice( $featured_keys, 0, self::MAX_KEYS - 1 );

		$options   = array();
		$options[] = array(
			'id'     => 'featured',
			'label'  => __( 'Featured', 'city-directory' ),
			'active' => 1,
			'keys'   => array_merge( $featured_keys, array( array( 'source' => 'date', 'dir' => 'desc' ) ) ),
		);
		$is_events = class_exists( 'CD_Events' ) && CD_Events::type_supports_events( $post_type );
		if ( $is_events ) {
			array_unshift(
				$options,
				array(
					'id'     => 'event_date',
					'label'  => __( 'Upcoming', 'city-directory' ),
					'active' => 1,
					'keys'   => array( array( 'source' => 'event_date', 'dir' => 'asc' ) ),
				)
			);
		}
		$options[] = array( 'id' => 'newest', 'label' => __( 'Newest', 'city-directory' ), 'active' => 1, 'keys' => array( array( 'source' => 'date', 'dir' => 'desc' ) ) );
		$options[] = array( 'id' => 'title', 'label' => __( 'Name (A-Z)', 'city-directory' ), 'active' => 1, 'keys' => array( array( 'source' => 'title', 'dir' => 'asc' ) ) );
		$options[] = array( 'id' => 'rating', 'label' => __( 'Highest Rated', 'city-directory' ), 'active' => 1, 'keys' => array( array( 'source' => 'rating', 'dir' => 'desc' ) ) );
		$options[] = array( 'id' => 'nearest', 'label' => __( 'Nearest', 'city-directory' ), 'active' => 1, 'keys' => array( array( 'source' => 'distance', 'dir' => 'asc' ) ) );
		$options[] = array( 'id' => 'random', 'label' => __( 'Random', 'city-directory' ), 'active' => 1, 'keys' => array( array( 'source' => 'random', 'dir' => 'asc' ) ) );

		return array(
			'default' => $is_events ? 'event_date' : 'featured',
			'options' => $options,
		);
	}

	/**
	 * Which badges the default "Featured" option puts first: the badges a site had marked
	 * "Boost to Top" before Phase 45 (recorded once by CD_Badges' migration), else the built-in
	 * Featured badge.
	 *
	 * @return int[]
	 */
	protected static function legacy_featured_badge_ids() {
		$ids = array_filter( array_map( 'absint', (array) get_option( 'cd_legacy_boost_badge_ids', array() ) ) );
		if ( ! $ids && class_exists( 'CD_Badges' ) ) {
			$featured = CD_Badges::featured_badge_id();
			$ids      = $featured ? array( $featured ) : array();
		}
		return array_values( $ids );
	}

	public static function config( $post_type ) {
		$all = get_option( self::OPTION, array() );
		if ( is_array( $all ) && ! empty( $all[ $post_type ]['options'] ) ) {
			$config = $all[ $post_type ];
			if ( empty( $config['default'] ) || ! self::find( $config['options'], $config['default'] ) ) {
				$config['default'] = $config['options'][0]['id'];
			}
			return $config;
		}
		return self::default_config( $post_type );
	}

	/**
	 * The options a visitor or a block can actually pick for this type: active ones whose keys
	 * still make sense (a Highest Rated option is dropped while reviews are off, for example).
	 *
	 * @return array[] Each [ id, label, keys ].
	 */
	public static function usable_options( $post_type ) {
		$config = self::config( $post_type );
		$usable = array();
		foreach ( $config['options'] as $option ) {
			if ( empty( $option['active'] ) ) {
				continue;
			}
			$keys = array_values( array_filter( $option['keys'], static fn( $key ) => self::source_available( $key['source'], $post_type ) ) );
			if ( ! $keys ) {
				continue;
			}
			$option['keys'] = $keys;
			$usable[]       = $option;
		}
		return $usable;
	}

	/** @return array{value:string,label:string}[] For block/Divi/builder "Sort" controls. */
	public static function select_options( $post_type ) {
		return array_map(
			static fn( $option ) => array( 'value' => $option['id'], 'label' => $option['label'] ),
			self::usable_options( $post_type )
		);
	}

	/** @return array<string, array{value:string,label:string}[]> Every active type's options. */
	public static function select_options_by_type() {
		$out = array();
		foreach ( CD_Directory_Types::all( true ) as $type ) {
			$out[ $type['post_type'] ] = self::select_options( $type['post_type'] );
		}
		return $out;
	}

	protected static function find( array $options, $id ) {
		foreach ( $options as $option ) {
			if ( $option['id'] === $id ) {
				return $option;
			}
		}
		return null;
	}

	/**
	 * Values saved before Phase 45 ('' Newest, 'title', 'random', 'rating', and 'date' from
	 * CD_Search's own default) still resolve: 'title'/'random'/'rating' are the seeded option ids,
	 * and 'date' maps to Newest.
	 */
	protected static function normalize_requested_id( $id ) {
		$id = sanitize_key( (string) $id );
		return 'date' === $id ? 'newest' : $id;
	}

	/**
	 * The sort keys to use for one query.
	 *
	 * A requested option (the visitor's pick, or a block's setting) wins when it's usable for
	 * this type. Otherwise the type's default applies — and when the search has a location but
	 * no explicit pick, a nearest-first key goes in right after the default's badge keys, so a
	 * "near me" search still lists the closest first, with featured listings still on top. That
	 * matches how a location search behaved before Phase 45.
	 *
	 * @return array[] Keys, each [ source, dir ].
	 */
	public static function resolve_keys( $post_type, $requested_id, $has_location ) {
		$usable       = self::usable_options( $post_type );
		$requested_id = self::normalize_requested_id( $requested_id );

		if ( '' !== $requested_id ) {
			$picked = self::find( $usable, $requested_id );
			if ( $picked ) {
				return $picked['keys'];
			}
		}

		$config  = self::config( $post_type );
		$default = self::find( $usable, $config['default'] ) ?: ( $usable[0] ?? null );
		$keys    = $default ? $default['keys'] : array( array( 'source' => 'date', 'dir' => 'desc' ) );

		if ( $has_location && '' === $requested_id ) {
			$has_distance = false;
			foreach ( $keys as $key ) {
				$has_distance = $has_distance || 'distance' === $key['source'];
			}
			if ( ! $has_distance ) {
				$badge_keys = array();
				foreach ( $keys as $key ) {
					if ( 0 !== strpos( $key['source'], 'badge:' ) ) {
						break;
					}
					$badge_keys[] = $key;
				}
				$keys = array_merge( $badge_keys, array( array( 'source' => 'distance', 'dir' => 'asc' ) ) );
			}
		}
		return $keys;
	}

	/* ------------------------------------------------------------------ *
	 * Sources
	 * ------------------------------------------------------------------ */

	/**
	 * Every source the Sorting screen offers for a type, grouped for the dropdown.
	 *
	 * @return array<string, array<string, string>> group label => [ source => label ].
	 */
	public static function sources( $post_type ) {
		$general = array(
			'date'     => __( 'Date added', 'city-directory' ),
			'modified' => __( 'Date updated', 'city-directory' ),
			'title'    => __( 'Name', 'city-directory' ),
			'random'   => __( 'Random', 'city-directory' ),
			'distance' => __( 'Distance (after a location search)', 'city-directory' ),
		);
		if ( CD_Reviews::ratings_on( $post_type ) ) {
			$general['rating']  = __( 'Rating', 'city-directory' );
			$general['reviews'] = __( 'Number of reviews', 'city-directory' );
		}
		if ( CD_Events::type_supports_events( $post_type ) ) {
			$general['event_date'] = __( 'Event date (upcoming first)', 'city-directory' );
		}

		$badges = array();
		$terms  = get_terms( array( 'taxonomy' => CD_Badges::TAXONOMY, 'hide_empty' => false ) );
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				/* translators: %s: badge name */
				$badges[ 'badge:' . $term->term_id ] = sprintf( __( 'Has the "%s" badge', 'city-directory' ), $term->name );
			}
		}

		$fields = array();
		foreach ( self::sortable_fields( $post_type ) as $field ) {
			$fields[ 'field:' . $field['field_key'] ] = $field['label'];
		}

		return array_filter(
			array(
				__( 'General', 'city-directory' ) => $general,
				__( 'Badges', 'city-directory' )  => $badges,
				__( 'Custom fields', 'city-directory' ) => $fields,
			)
		);
	}

	protected static function sortable_fields( $post_type ) {
		return array_values(
			array_filter(
				CD_Custom_Fields::for_type( $post_type ),
				static fn( $field ) => in_array( $field['field_type'], self::SORTABLE_FIELD_TYPES, true )
			)
		);
	}

	/**
	 * Whether a stored key can still be used: its badge or field may have been deleted since, or
	 * reviews switched off. Unusable keys are skipped rather than erroring.
	 */
	public static function source_available( $source, $post_type ) {
		if ( in_array( $source, array( 'date', 'modified', 'title', 'random', 'distance' ), true ) ) {
			return true;
		}
		if ( in_array( $source, array( 'rating', 'reviews' ), true ) ) {
			return CD_Reviews::ratings_on( $post_type );
		}
		if ( 'event_date' === $source ) {
			return CD_Events::type_supports_events( $post_type );
		}
		if ( 0 === strpos( $source, 'badge:' ) ) {
			$term = get_term( (int) substr( $source, 6 ), CD_Badges::TAXONOMY );
			return $term && ! is_wp_error( $term );
		}
		if ( 0 === strpos( $source, 'field:' ) ) {
			return (bool) self::field_column( $post_type, substr( $source, 6 ) );
		}
		return false;
	}

	/** The details-table column for a sortable field, or '' when it isn't one. */
	protected static function field_column( $post_type, $field_key ) {
		foreach ( self::sortable_fields( $post_type ) as $field ) {
			if ( $field['field_key'] === $field_key && preg_match( '/^[a-z0-9_-]+$/', $field_key ) ) {
				return $field_key;
			}
		}
		return '';
	}

	/**
	 * ORDER BY clauses for the given keys, for a query aliasing the posts table as `p` and the
	 * details table as `d` (CD_Search::query()). Distance keys are skipped when the query has no
	 * location. Random stops the list, since nothing after it could ever apply. Always ends with
	 * p.ID so the order is stable across pages.
	 */
	public static function order_by_sql( array $keys, $post_type, $has_location ) {
		global $wpdb;
		$parts = array();
		foreach ( $keys as $key ) {
			$dir    = 'asc' === ( $key['dir'] ?? 'desc' ) ? 'ASC' : 'DESC';
			$source = (string) ( $key['source'] ?? '' );
			if ( ! self::source_available( $source, $post_type ) ) {
				continue;
			}
			switch ( true ) {
				case 'date' === $source:
					$parts[] = "p.post_date {$dir}";
					break;
				case 'modified' === $source:
					$parts[] = "p.post_modified {$dir}";
					break;
				case 'title' === $source:
					$parts[] = "p.post_title {$dir}";
					break;
				case 'rating' === $source:
					$parts[] = "d.rating_avg IS NULL, d.rating_avg {$dir}, d.rating_count {$dir}";
					break;
				case 'reviews' === $source:
					$parts[] = "d.rating_count {$dir}";
					break;
				case 'distance' === $source:
					if ( $has_location ) {
						$parts[] = "distance_km {$dir}";
					}
					break;
				case 'random' === $source:
					$parts[] = 'RAND()';
					break 2;
				case 'event_date' === $source:
					// Finished events last, then by start date. A recurring event sorts by its
					// first date, not its next one (working out the next occurrence would need
					// date arithmetic the SQLite layer can't do reliably).
					// By day, not by the minute (Phase 95): an event is not finished until its last day is over,
					// so an all-day event today still sorts with the upcoming ones.
					$now     = esc_sql( current_time( 'Y-m-d' ) );
					$parts[] = "CASE WHEN d.event_start IS NULL THEN 2
						WHEN d.event_recurrence = 'none' AND DATE(COALESCE(d.event_end, d.event_start)) < '{$now}' THEN 1
						WHEN d.event_recurrence != 'none' AND d.event_recurrence_until IS NOT NULL AND d.event_recurrence_until < '" . esc_sql( current_time( 'Y-m-d' ) ) . "' THEN 1
						ELSE 0 END ASC, d.event_start {$dir}";
					break;
				case 0 === strpos( $source, 'badge:' ):
					$term_id = (int) substr( $source, 6 );
					$parts[] = "CASE WHEN EXISTS (SELECT 1 FROM {$wpdb->term_relationships} btr
						INNER JOIN {$wpdb->term_taxonomy} btt ON btt.term_taxonomy_id = btr.term_taxonomy_id
						WHERE btr.object_id = p.ID AND btt.taxonomy = '" . esc_sql( CD_Badges::TAXONOMY ) . "' AND btt.term_id = {$term_id}) THEN 1 ELSE 0 END {$dir}";
					break;
				case 0 === strpos( $source, 'field:' ):
					$column  = self::field_column( $post_type, substr( $source, 6 ) );
					$parts[] = "(d.`{$column}` IS NULL OR d.`{$column}` = '') ASC, d.`{$column}` {$dir}";
					break;
			}
		}
		if ( ! $parts || 'RAND()' !== end( $parts ) ) {
			$parts[] = 'p.ID DESC';
		}
		return implode( ', ', $parts );
	}

	/* ------------------------------------------------------------------ *
	 * Admin screen: <Type> → Sorting
	 * ------------------------------------------------------------------ */

	public static function type_page_slug( $post_type ) {
		return self::PAGE_SLUG . '-' . $post_type;
	}

	public static function add_menu() {
		foreach ( CD_Directory_Types::all( true ) as $type ) {
			$post_type = $type['post_type'];
			add_submenu_page(
				'edit.php?post_type=' . $post_type,
				/* translators: %s: custom post type plural name */
				sprintf( __( '%s Sorting & Layout', 'city-directory' ), $type['name_plural'] ),
				__( 'Sorting & Layout', 'city-directory' ),
				'manage_options',
				self::type_page_slug( $post_type ),
				static function () use ( $post_type ) {
					self::render_page( $post_type );
				}
			);
		}
	}

	protected static function current_page_post_type() {
		$page = sanitize_key( $_GET['page'] ?? '' );
		if ( 0 !== strpos( $page, self::PAGE_SLUG . '-' ) ) {
			return '';
		}
		$post_type = substr( $page, strlen( self::PAGE_SLUG ) + 1 );
		return CD_Directory_Types::is_registered( $post_type ) ? $post_type : '';
	}

	public static function enqueue() {
		if ( ! self::current_page_post_type() ) {
			return;
		}
		wp_enqueue_style( 'cd-admin', CD_PLUGIN_URL . 'assets/css/city-directory-admin.css', array( 'dashicons' ), CD_VERSION );
		wp_enqueue_script( 'cd-sorting-admin', CD_PLUGIN_URL . 'assets/js/city-directory-sorting-admin.js', array( 'jquery', 'jquery-ui-sortable' ), CD_VERSION, true );
	}

	public static function render_page( $post_type ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to change sorting.', 'city-directory' ), '', array( 'response' => 403 ) );
		}
		$type    = CD_Directory_Types::get( $post_type );
		$config  = self::config( $post_type );
		$sources = self::sources( $post_type );
		$archive = CD_Listing_Display::archive_settings( $post_type );
		include CD_PLUGIN_DIR . 'templates/admin/sorting.php';
	}

	public static function handle_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to change sorting.', 'city-directory' ), '', array( 'response' => 403 ) );
		}
		$post_type = sanitize_key( $_POST['post_type'] ?? '' );
		if ( ! CD_Directory_Types::is_registered( $post_type ) ) {
			wp_die( esc_html__( 'Unknown custom post type.', 'city-directory' ), '', array( 'response' => 404 ) );
		}
		check_admin_referer( 'cd_save_sorting_' . $post_type );

		$all = get_option( self::OPTION, array() );
		$all = is_array( $all ) ? $all : array();

		if ( ! empty( $_POST['cd_reset'] ) ) {
			unset( $all[ $post_type ] );
		} else {
			$all[ $post_type ] = self::sanitize_config( $post_type, wp_unslash( $_POST['cd_sort'] ?? array() ), (string) wp_unslash( $_POST['cd_sort_default'] ?? '' ) );
		}
		update_option( self::OPTION, $all, false );

		CD_Listing_Display::save_archive_settings( $post_type, wp_unslash( $_POST['cd_archive'] ?? array() ) );
		CD_Listing_Page::save_settings( $post_type, wp_unslash( $_POST['cd_page'] ?? array() ) );

		wp_safe_redirect( add_query_arg( array( 'post_type' => $post_type, 'page' => self::type_page_slug( $post_type ), 'saved' => 1 ), admin_url( 'edit.php' ) ) );
		exit;
	}

	/**
	 * Rows arrive in their dragged order. Each keeps its id (new rows get one from their label);
	 * a key is kept only when its source is one this type actually offers. $default_row is the
	 * form index of the row whose Default radio was picked (new rows have no id yet).
	 */
	protected static function sanitize_config( $post_type, $rows, $default_row ) {
		$default_id = '';
		$allowed = array();
		foreach ( self::sources( $post_type ) as $group ) {
			$allowed = array_merge( $allowed, array_keys( $group ) );
		}
		// A key saved earlier for a source that's hidden right now (e.g. Rating while reviews are
		// off) is kept, so turning reviews back on brings the option back as it was.
		foreach ( self::config( $post_type )['options'] as $option ) {
			foreach ( $option['keys'] as $key ) {
				$allowed[] = $key['source'];
			}
		}

		$options = array();
		$used    = array();
		foreach ( (array) $rows as $index => $row ) {
			if ( ! is_array( $row ) || ! empty( $row['remove'] ) ) {
				continue;
			}
			$label = sanitize_text_field( $row['label'] ?? '' );
			$keys  = array();
			foreach ( array_slice( (array) ( $row['keys'] ?? array() ), 0, self::MAX_KEYS ) as $key ) {
				$source = sanitize_text_field( $key['source'] ?? '' );
				if ( '' === $source || ! in_array( $source, $allowed, true ) ) {
					continue;
				}
				$keys[] = array( 'source' => $source, 'dir' => 'asc' === ( $key['dir'] ?? '' ) ? 'asc' : 'desc' );
			}
			if ( '' === $label || ! $keys ) {
				continue;
			}
			$id = sanitize_key( $row['id'] ?? '' );
			if ( '' === $id ) {
				$id = sanitize_key( sanitize_title( $label ) ) ?: 'sort';
			}
			$base = $id;
			$n    = 2;
			while ( isset( $used[ $id ] ) ) {
				$id = $base . '-' . $n++;
			}
			$used[ $id ] = true;
			if ( (string) $index === $default_row ) {
				$default_id = $id;
			}
			$options[]   = array(
				'id'     => $id,
				'label'  => $label,
				'active' => empty( $row['active'] ) ? 0 : 1,
				'keys'   => $keys,
			);
		}

		if ( ! $options ) {
			return self::default_config( $post_type );
		}
		if ( ! isset( $used[ $default_id ] ) ) {
			$default_id = $options[0]['id'];
		}
		// The default is always usable, even if its row was switched off.
		foreach ( $options as &$option ) {
			if ( $option['id'] === $default_id ) {
				$option['active'] = 1;
			}
		}
		unset( $option );

		return array( 'default' => $default_id, 'options' => $options );
	}
}

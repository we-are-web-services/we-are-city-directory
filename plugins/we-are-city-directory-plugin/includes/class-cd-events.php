<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `supports_events` is a per-directory-type flag (originally exposed as a "Supports Events"
 * checkbox any type could turn on) that adds four real columns to that type's own details table
 * (event_start/event_end/event_recurrence/event_recurrence_until) via the same ALTER TABLE
 * mechanism CD_Custom_Fields already uses for per-field columns — these aren't custom fields
 * themselves (no row in wp_cd_custom_fields), since recurrence math needs real, reliably-typed
 * columns rather than the generic field system's loosely-typed ones. As of Phase 11 the checkbox
 * itself was removed from the Directory Type admin form (Events is meant to be its own fixed
 * type, not a capability any other type can opt into) — only the real seeded `cd_event` type has
 * this flag now, but the underlying column/save-pipeline mechanism described here is unchanged.
 *
 * Deliberately built to match what GeoDirectory's own Events add-on actually does — one-time
 * or recurring events with a real month-view calendar — and deliberately not: no RSVP, no
 * ICS/calendar export, no dedicated "all day" toggle (an event with no time set displays as
 * all-day automatically).
 */
class CD_Events {

	const RECURRENCE_OPTIONS = array( 'none', 'daily', 'weekly', 'monthly' );

	public static function init() {
		add_shortcode( 'cd_events_calendar', array( __CLASS__, 'render_calendar' ) );
	}

	public static function type_supports_events( $post_type ) {
		$type = CD_Directory_Types::get( $post_type );
		return $type && ! empty( $type['supports_events'] );
	}

	/**
	 * Adds the four event columns to a type's details table if they aren't already there —
	 * safe to call repeatedly (toggling the setting off and back on, resaving the form, etc.).
	 */
	public static function ensure_event_columns( $post_type ) {
		global $wpdb;
		$table             = CD_DB::table_name( $post_type );
		$existing_columns  = $wpdb->get_col( "SHOW COLUMNS FROM {$table}", 0 );
		$columns_to_add    = array(
			'event_start'            => 'DATETIME DEFAULT NULL',
			'event_end'              => 'DATETIME DEFAULT NULL',
			'event_recurrence'       => "VARCHAR(20) NOT NULL DEFAULT 'none'",
			'event_recurrence_until' => 'DATE DEFAULT NULL',
		);
		foreach ( $columns_to_add as $column => $definition ) {
			if ( ! in_array( $column, $existing_columns, true ) ) {
				$wpdb->query( "ALTER TABLE {$table} ADD COLUMN `{$column}` {$definition}" );
			}
		}
	}

	/**
	 * Reads the cd_event_* fields back out of $_POST — called from
	 * CD_Metabox::collect_fields_from_request() only when the type supports events, and merged
	 * into the same $fields array custom fields already flow through, so CD_DB::save_details()
	 * is the one place that ends up writing both.
	 */
	public static function sanitize_submitted() {
		return self::build_event_fields(
			sanitize_text_field( wp_unslash( $_POST['cd_event_start_date'] ?? '' ) ),
			sanitize_text_field( wp_unslash( $_POST['cd_event_start_time'] ?? '' ) ),
			sanitize_text_field( wp_unslash( $_POST['cd_event_end_date'] ?? '' ) ),
			sanitize_text_field( wp_unslash( $_POST['cd_event_end_time'] ?? '' ) ),
			wp_unslash( $_POST['cd_event_recurrence'] ?? 'none' ),
			sanitize_text_field( wp_unslash( $_POST['cd_event_recurrence_until'] ?? '' ) )
		);
	}

	/**
	 * The actual validation/combination rule, independent of $_POST — factored out so CSV
	 * import (raw CSV cell strings, not a form submission) can build the exact same
	 * event_start/event_end/event_recurrence/event_recurrence_until shape sanitize_submitted()
	 * does above, rather than a second, driftable copy of this logic.
	 */
	public static function build_event_fields( $start_date, $start_time, $end_date, $end_time, $recurrence, $recurrence_until ) {
		$recurrence = sanitize_key( $recurrence );
		if ( ! in_array( $recurrence, self::RECURRENCE_OPTIONS, true ) ) {
			$recurrence = 'none';
		}

		return array(
			'event_start'            => self::combine_date_time( $start_date, $start_time ),
			'event_end'              => self::combine_date_time( $end_date, $end_time ),
			'event_recurrence'       => $recurrence,
			'event_recurrence_until' => ( 'none' !== $recurrence && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $recurrence_until ) ) ? $recurrence_until : null,
		);
	}

	protected static function combine_date_time( $date, $time ) {
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
			return null;
		}
		$time = preg_match( '/^\d{2}:\d{2}$/', $time ) ? $time . ':00' : '00:00:00';
		return "{$date} {$time}";
	}

	public static function split_date( $datetime ) {
		return $datetime ? substr( $datetime, 0, 10 ) : '';
	}

	public static function split_time( $datetime ) {
		if ( ! $datetime ) {
			return '';
		}
		$time = substr( $datetime, 11, 5 );
		return '00:00' === $time ? '' : $time;
	}

	/**
	 * Human-readable summary shown on the single-listing page/dynamic tag — e.g.
	 * "September 15, 2026, 6:00 PM – 9:00 PM" or "Every week until December 1, 2026".
	 */
	public static function format_event_details( array $details ) {
		if ( empty( $details['event_start'] ) ) {
			return '';
		}

		$date_format = get_option( 'date_format' );
		$time_format = get_option( 'time_format' );

		$start_ts   = strtotime( $details['event_start'] );
		$has_time   = '00:00' !== gmdate( 'H:i', $start_ts );
		$when       = $has_time
			? sprintf( '%s, %s', date_i18n( $date_format, $start_ts ), date_i18n( $time_format, $start_ts ) )
			: date_i18n( $date_format, $start_ts );

		if ( ! empty( $details['event_end'] ) ) {
			$end_ts = strtotime( $details['event_end'] );
			if ( gmdate( 'Y-m-d', $end_ts ) === gmdate( 'Y-m-d', $start_ts ) && $has_time && '00:00' !== gmdate( 'H:i', $end_ts ) ) {
				$when .= ' – ' . date_i18n( $time_format, $end_ts );
			} elseif ( gmdate( 'Y-m-d', $end_ts ) !== gmdate( 'Y-m-d', $start_ts ) ) {
				$when .= ' – ' . date_i18n( $date_format, $end_ts );
			}
		}

		$recurrence = $details['event_recurrence'] ?? 'none';
		if ( 'none' !== $recurrence ) {
			$labels = array(
				'daily'   => __( 'Repeats daily', 'city-directory' ),
				'weekly'  => __( 'Repeats weekly', 'city-directory' ),
				'monthly' => __( 'Repeats monthly', 'city-directory' ),
			);
			$when .= ' — ' . ( $labels[ $recurrence ] ?? '' );
			if ( ! empty( $details['event_recurrence_until'] ) ) {
				$when .= ' ' . sprintf(
					/* translators: %s: end date */
					__( 'until %s', 'city-directory' ),
					date_i18n( $date_format, strtotime( $details['event_recurrence_until'] ) )
				);
			}
		}

		return $when;
	}

	/**
	 * A short "when" line for an event card (Phase 95): "Sat, Dec 5 · 5:00 pm", "Dec 5 – Dec 7", or for a
	 * recurring event its next date with "· Repeats weekly". Empty for a listing with no event date.
	 *
	 * @param array $details A details row (needs event_start; event_end, event_recurrence and
	 *                       event_recurrence_until are used when present).
	 */
	public static function card_when( array $details ) {
		if ( empty( $details['event_start'] ) ) {
			return '';
		}
		$start_ts   = strtotime( $details['event_start'] );
		$recurrence = $details['event_recurrence'] ?? 'none';
		$shown_ts   = $start_ts;

		if ( 'none' !== $recurrence ) {
			// The next date from today on (the first date, if it hasn't happened yet or none is left).
			$today = current_time( 'Y-m-d' );
			$next  = self::occurrences_in_range( $details, $today, gmdate( 'Y-m-d', strtotime( '+14 months', strtotime( $today ) ) ) );
			if ( $next ) {
				$shown_ts = strtotime( $next[0] . ' ' . gmdate( 'H:i:s', $start_ts ) );
			}
		}

		$has_time = '00:00' !== gmdate( 'H:i', $start_ts );
		$when     = date_i18n( 'D, M j', $shown_ts );
		if ( $has_time ) {
			$when .= ' · ' . date_i18n( get_option( 'time_format' ), $shown_ts );
		}

		if ( 'none' === $recurrence && ! empty( $details['event_end'] ) ) {
			$end_ts = strtotime( $details['event_end'] );
			if ( gmdate( 'Y-m-d', $end_ts ) !== gmdate( 'Y-m-d', $start_ts ) ) {
				$when = date_i18n( 'M j', $start_ts ) . ' – ' . date_i18n( 'M j', $end_ts );
			}
		}

		$labels = array(
			'daily'   => __( 'Repeats daily', 'city-directory' ),
			'weekly'  => __( 'Repeats weekly', 'city-directory' ),
			'monthly' => __( 'Repeats monthly', 'city-directory' ),
		);
		if ( 'none' !== $recurrence && ! empty( $labels[ $recurrence ] ) ) {
			$when .= ' · ' . $labels[ $recurrence ];
		}
		return $when;
	}

	/**
	 * Expands one event row's occurrences that fall within [$range_start, $range_end]
	 * (both 'Y-m-d' strings) — used by the calendar to know which day cells to plot an event
	 * on. A non-recurring multi-day event occupies every day it spans; a recurring event is
	 * treated as a single-day marker on each occurrence's start date (a recurring *and*
	 * multi-day event is a rare enough combination that only its start day is plotted).
	 *
	 * @return string[] 'Y-m-d' dates.
	 */
	public static function occurrences_in_range( array $event, $range_start, $range_end ) {
		if ( empty( $event['event_start'] ) ) {
			return array();
		}

		$start_date = self::split_date( $event['event_start'] );
		$recurrence = $event['event_recurrence'] ?? 'none';
		$dates      = array();

		if ( 'none' === $recurrence ) {
			$end_date = ! empty( $event['event_end'] ) ? self::split_date( $event['event_end'] ) : $start_date;
			$cursor   = max( strtotime( $start_date ), strtotime( $range_start ) );
			$limit    = min( strtotime( $end_date ), strtotime( $range_end ) );
			while ( $cursor <= $limit ) {
				$dates[] = gmdate( 'Y-m-d', $cursor );
				$cursor  = strtotime( '+1 day', $cursor );
			}
			return $dates;
		}

		$interval = array( 'daily' => '+1 day', 'weekly' => '+1 week', 'monthly' => '+1 month' )[ $recurrence ] ?? null;
		if ( ! $interval ) {
			return array();
		}

		$until_ts = ! empty( $event['event_recurrence_until'] ) ? strtotime( $event['event_recurrence_until'] ) : PHP_INT_MAX;
		$range_end_ts = strtotime( $range_end );
		$cursor   = strtotime( $start_date );

		while ( $cursor <= $range_end_ts && $cursor <= $until_ts ) {
			if ( $cursor >= strtotime( $range_start ) ) {
				$dates[] = gmdate( 'Y-m-d', $cursor );
			}
			$cursor = strtotime( $interval, $cursor );
		}

		return $dates;
	}

	/**
	 * @return array<string, array> 'Y-m-d' => list of {id, title, permalink} occurring that day.
	 */
	public static function get_calendar_events( $post_type, $year, $month ) {
		global $wpdb;
		$table       = CD_DB::table_name( $post_type );
		$month_start = sprintf( '%04d-%02d-01', $year, $month );
		$month_end   = gmdate( 'Y-m-t', strtotime( $month_start ) );

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT p.ID, p.post_title, d.event_start, d.event_end, d.event_recurrence, d.event_recurrence_until
				FROM {$wpdb->posts} p
				INNER JOIN {$table} d ON d.listing_id = p.ID
				WHERE p.post_type = %s AND p.post_status = 'publish' AND d.event_start IS NOT NULL
				AND (
					( d.event_recurrence = 'none' AND DATE(d.event_start) <= %s AND ( d.event_end IS NULL OR DATE(d.event_end) >= %s ) )
					OR ( d.event_recurrence != 'none' AND DATE(d.event_start) <= %s AND ( d.event_recurrence_until IS NULL OR d.event_recurrence_until >= %s ) )
				)",
				$post_type,
				$month_end,
				$month_start,
				$month_end,
				$month_start
			),
			ARRAY_A
		);

		$by_day = array();
		foreach ( $rows as $row ) {
			foreach ( self::occurrences_in_range( $row, $month_start, $month_end ) as $date ) {
				$by_day[ $date ][] = array(
					'id'        => (int) $row['ID'],
					'title'     => $row['post_title'],
					'permalink' => get_permalink( $row['ID'] ),
				);
			}
		}
		return $by_day;
	}

	public static function render_calendar( $atts ) {
		$atts      = shortcode_atts( array( 'post_type' => '' ), (array) $atts );
		$post_type = $atts['post_type'] && self::type_supports_events( $atts['post_type'] )
			? $atts['post_type']
			: self::first_events_post_type();

		if ( ! $post_type ) {
			return '<p>' . esc_html__( 'No custom post type is currently configured to support events.', 'city-directory' ) . '</p>';
		}

		$month_param = sanitize_text_field( $_GET['cd_month'] ?? '' );
		if ( preg_match( '/^(\d{4})-(\d{2})$/', $month_param, $m ) ) {
			$year  = (int) $m[1];
			$month = (int) $m[2];
		} else {
			$year  = (int) gmdate( 'Y' );
			$month = (int) gmdate( 'n' );
		}

		$timestamp   = mktime( 0, 0, 0, $month, 1, $year );
		$prev        = gmdate( 'Y-m', strtotime( '-1 month', $timestamp ) );
		$next        = gmdate( 'Y-m', strtotime( '+1 month', $timestamp ) );
		$month_label = date_i18n( 'F Y', $timestamp );
		$events      = self::get_calendar_events( $post_type, $year, $month );

		$first_weekday  = (int) gmdate( 'w', $timestamp );
		$days_in_month  = (int) gmdate( 't', $timestamp );
		$today          = gmdate( 'Y-m-d' );

		ob_start();
		include CD_PLUGIN_DIR . 'templates/content-events-calendar.php';
		return ob_get_clean();
	}

	protected static function first_events_post_type() {
		foreach ( CD_Directory_Types::all( true ) as $type ) {
			if ( ! empty( $type['supports_events'] ) ) {
				return $type['post_type'];
			}
		}
		return null;
	}
}

<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * "Open now / Closed now" and today's hours (Phase 47), worked out from a listing's Weekly Hours
 * field in the site's timezone.
 *
 * Hours are free text per day (what owners type, or Google's own wording from a Places import):
 * "9:00 AM - 5:00 PM", "9am-5pm", "11:00 AM – 2:00 PM, 5:00 – 9:00 PM", "17:00-23:30", "Closed",
 * "Open 24 hours". parse_day() reads all of these; text it can't read is shown as typed and
 * simply gets no Open/Closed status. A range ending after midnight ("6 PM - 2 AM") counts
 * toward the next morning too.
 *
 * A Temporarily Closed checkbox (the field-library field `temporarily_closed`, Phase 38) shows
 * "Temporarily closed" instead and hides the hours.
 */
class CD_Hours {

	const DAYS = array( 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun' );

	/**
	 * @return array|string|null A list of [start, end] minutes since midnight (end may pass 1440
	 *         for overnight ranges), 'closed', or null when the text can't be read.
	 */
	public static function parse_day( $text ) {
		$text = strtolower( trim( (string) $text ) );
		$text = str_replace( array( "\u{202F}", "\u{2009}", "\u{00A0}" ), ' ', $text );
		$text = str_replace( array( '–', '—', ' to ' ), '-', $text );
		$text = str_replace( array( 'a.m.', 'p.m.' ), array( 'am', 'pm' ), $text );
		if ( '' === $text ) {
			return null;
		}
		if ( false !== strpos( $text, 'closed' ) ) {
			return 'closed';
		}
		if ( false !== strpos( $text, '24 hours' ) || false !== strpos( $text, '24 hrs' ) || false !== strpos( $text, '24/7' ) ) {
			return array( array( 0, 1440 ) );
		}

		$ranges = array();
		foreach ( preg_split( '/[,;&]|\band\b/', $text ) as $part ) {
			if ( ! preg_match( '/^\s*(\d{1,2})(?::(\d{2}))?\s*(am|pm)?\s*-\s*(\d{1,2})(?::(\d{2}))?\s*(am|pm)?\s*$/', $part, $m ) ) {
				if ( '' === trim( $part ) ) {
					continue;
				}
				return null;
			}
			$end   = self::minutes( (int) $m[4], (int) ( $m[5] ?? 0 ), $m[6] ?? '' );
			$start_meridiem = $m[3] ?? '';
			if ( '' === $start_meridiem && ! empty( $m[6] ) ) {
				// "5:00 - 9:00 PM": the start shares the end's am/pm unless that would put it after the end.
				$start = self::minutes( (int) $m[1], (int) ( $m[2] ?? 0 ), $m[6] );
				if ( $start >= $end && 0 !== $end ) {
					$start = self::minutes( (int) $m[1], (int) ( $m[2] ?? 0 ), 'am' );
				}
			} else {
				$start = self::minutes( (int) $m[1], (int) ( $m[2] ?? 0 ), $start_meridiem );
			}
			if ( null === $start || null === $end ) {
				return null;
			}
			if ( $end <= $start ) {
				$end += 1440; // Past midnight.
			}
			$ranges[] = array( $start, $end );
		}
		return $ranges ?: null;
	}

	protected static function minutes( $hour, $minute, $meridiem ) {
		if ( $minute > 59 ) {
			return null;
		}
		if ( 'am' === $meridiem || 'pm' === $meridiem ) {
			if ( $hour < 1 || $hour > 12 ) {
				return null;
			}
			$hour = $hour % 12 + ( 'pm' === $meridiem ? 12 : 0 );
		} elseif ( $hour > 24 ) {
			return null;
		}
		return $hour * 60 + $minute;
	}

	/** The type's first Weekly Hours field. */
	public static function hours_field_key( $post_type ) {
		static $keys = array(); // Asked once per card, so remembered for the request.
		if ( ! isset( $keys[ $post_type ] ) ) {
			$keys[ $post_type ] = '';
			foreach ( CD_Custom_Fields::for_type( $post_type ) as $field ) {
				if ( 'hours' === $field['field_type'] ) {
					$keys[ $post_type ] = $field['field_key'];
					break;
				}
			}
		}
		return $keys[ $post_type ];
	}

	/** True when the listing's Temporarily Closed box is ticked (if its type has that field). */
	public static function is_temporarily_closed( array $details ) {
		$value = $details['temporarily_closed'] ?? '';
		return '' !== (string) $value && '0' !== (string) $value && 'no' !== strtolower( (string) $value );
	}

	/**
	 * @param array $details The listing's details row.
	 * @return array{state:string, label:string, today:string}|null state is open, closed or
	 *         temporarily_closed; null when there are no readable hours.
	 */
	public static function status( array $details, $post_type, $now = null ) {
		if ( self::is_temporarily_closed( $details ) ) {
			return array( 'state' => 'temporarily_closed', 'label' => __( 'Temporarily closed', 'city-directory' ), 'today' => '' );
		}
		$key = self::hours_field_key( $post_type );
		if ( ! $key || empty( $details[ $key ] ) ) {
			return null;
		}
		$week = json_decode( (string) $details[ $key ], true );
		if ( ! is_array( $week ) ) {
			return null;
		}
		return self::status_for_week( $week, $now );
	}

	/** @param array $week mon…sun => text. */
	public static function status_for_week( array $week, $now = null ) {
		$now     = $now instanceof DateTimeImmutable ? $now->setTimezone( wp_timezone() ) : new DateTimeImmutable( 'now', wp_timezone() );
		$index   = (int) $now->format( 'N' ) - 1;
		$minute  = (int) $now->format( 'G' ) * 60 + (int) $now->format( 'i' );
		$today   = self::DAYS[ $index ];
		$parsed  = array();
		$any     = false;
		foreach ( self::DAYS as $day ) {
			$parsed[ $day ] = self::parse_day( $week[ $day ] ?? '' );
			$any            = $any || null !== $parsed[ $day ];
		}
		if ( ! $any ) {
			return null;
		}

		$open_until = null;
		if ( is_array( $parsed[ $today ] ) ) {
			foreach ( $parsed[ $today ] as $range ) {
				if ( $minute >= $range[0] && $minute < $range[1] ) {
					$open_until = $range[1];
				}
			}
		}
		$yesterday = self::DAYS[ ( $index + 6 ) % 7 ];
		if ( null === $open_until && is_array( $parsed[ $yesterday ] ) ) {
			foreach ( $parsed[ $yesterday ] as $range ) {
				if ( $range[1] > 1440 && $minute + 1440 < $range[1] ) {
					$open_until = $range[1] - 1440;
				}
			}
		}

		$today_text = trim( (string) ( $week[ $today ] ?? '' ) );
		if ( null !== $open_until ) {
			$label = $open_until >= 1440 && 1440 === $open_until && 0 === $parsed[ $today ][0][0]
				? __( 'Open 24 hours', 'city-directory' )
				/* translators: %s: closing time, e.g. 5:00 PM */
				: sprintf( __( 'Open now · until %s', 'city-directory' ), self::format_minutes( $open_until ) );
			return array( 'state' => 'open', 'label' => $label, 'today' => $today_text );
		}

		// Closed: when does it next open, today or on a following day?
		$label = __( 'Closed now', 'city-directory' );
		for ( $offset = 0; $offset < 7; $offset++ ) {
			$day    = self::DAYS[ ( $index + $offset ) % 7 ];
			$ranges = is_array( $parsed[ $day ] ) ? $parsed[ $day ] : array();
			$next   = null;
			foreach ( $ranges as $range ) {
				if ( ( 0 === $offset && $range[0] > $minute ) || $offset > 0 ) {
					$next = null === $next ? $range[0] : min( $next, $range[0] );
				}
			}
			if ( null !== $next ) {
				$label = 0 === $offset
					/* translators: %s: opening time, e.g. 9:00 AM */
					? sprintf( __( 'Closed now · opens at %s', 'city-directory' ), self::format_minutes( $next ) )
					: ( 1 === $offset
						/* translators: %s: opening time, e.g. 9:00 AM */
						? sprintf( __( 'Closed now · opens tomorrow at %s', 'city-directory' ), self::format_minutes( $next ) )
						/* translators: 1: weekday, 2: opening time */
						: sprintf( __( 'Closed now · opens %1$s at %2$s', 'city-directory' ), self::day_name( $day ), self::format_minutes( $next ) ) );
				break;
			}
		}
		return array( 'state' => 'closed', 'label' => $label, 'today' => $today_text );
	}

	public static function format_minutes( $minutes ) {
		$minutes = ( (int) $minutes ) % 1440;
		return date_i18n( get_option( 'time_format', 'g:i a' ), mktime( intdiv( $minutes, 60 ), $minutes % 60, 0, 1, 1, 2000 ) );
	}

	protected static function day_name( $day ) {
		$names = array(
			'mon' => __( 'Monday', 'city-directory' ),
			'tue' => __( 'Tuesday', 'city-directory' ),
			'wed' => __( 'Wednesday', 'city-directory' ),
			'thu' => __( 'Thursday', 'city-directory' ),
			'fri' => __( 'Friday', 'city-directory' ),
			'sat' => __( 'Saturday', 'city-directory' ),
			'sun' => __( 'Sunday', 'city-directory' ),
		);
		return $names[ $day ];
	}

	/**
	 * Which of these listings are open right now — for the "Open now" search filter. Hours can't
	 * be read in SQL (they're free text), so CD_Search::query() asks here with the candidate IDs
	 * and narrows its query to the answer.
	 *
	 * @param int[] $ids
	 * @return int[]
	 */
	public static function open_now_ids( $post_type, array $ids ) {
		if ( ! $ids ) {
			return array();
		}
		global $wpdb;
		$key = self::hours_field_key( $post_type );
		if ( ! $key ) {
			return array();
		}
		$table   = CD_DB::table_name( $post_type );
		$columns = "listing_id, `{$key}`";
		if ( in_array( 'temporarily_closed', wp_list_pluck( CD_Custom_Fields::for_type( $post_type ), 'field_key' ), true ) ) {
			$columns .= ', temporarily_closed';
		}
		$rows = $wpdb->get_results( "SELECT {$columns} FROM {$table} WHERE listing_id IN (" . implode( ',', array_map( 'absint', $ids ) ) . ')', ARRAY_A );
		$open = array();
		foreach ( $rows as $row ) {
			$status = self::status( $row, $post_type );
			if ( $status && 'open' === $status['state'] ) {
				$open[] = (int) $row['listing_id'];
			}
		}
		return $open;
	}
}

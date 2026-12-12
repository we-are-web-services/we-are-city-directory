<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Listing Stats (Phase 125): page-visit numbers for one listing, read from Google Analytics 4
 * through the Google Analytics Data API, shown in a "Listing Stats" box on the listing page to
 * the listing's owner when the listing is Featured, and to administrators on any listing.
 *
 * How it works
 *  - A read-only Google service account (Viewer on the city's GA4 property) signs a short-lived
 *    token (RS256 JWT, no Google library needed). The key is saved in Listings > Settings by the
 *    site owner and is write-only there: it is never printed back.
 *  - One batchRunReports call per listing asks for that listing's page path only: page views and
 *    visitors for the last 7, 30 and 90 days, views by channel for 30 days, and 30 daily counts.
 *  - The answer is cached (CACHE_HOURS) so a page view never waits on Google. When the cache is
 *    empty the box loads through admin-ajax after the page has rendered.
 *  - With no property ID and key saved, nothing is shown and nothing is called.
 *
 * Owners see counts only, never visitor details.
 */
class CD_Listing_Stats {

	const OPTION_PROPERTY = 'cd_ga_property_id';
	const OPTION_KEY      = 'cd_ga_service_account';
	const ACTION          = 'cd_listing_stats';
	const CACHE_HOURS     = 6;
	const TOKEN_URL       = 'https://oauth2.googleapis.com/token';
	const SCOPE           = 'https://www.googleapis.com/auth/analytics.readonly';
	const API_BASE        = 'https://analyticsdata.googleapis.com/v1beta/properties/';

	public static function init() {
		add_action( 'wp_ajax_' . self::ACTION, array( __CLASS__, 'ajax' ) );
	}

	/* ------------------------------------------------------------------ settings */

	/** GA4 property ID as digits only (accepts "properties/123456789" too). */
	public static function property_id() {
		return preg_replace( '/\D+/', '', (string) get_option( self::OPTION_PROPERTY, '' ) );
	}

	/** Saved service account as array( client_email, private_key ), or null. */
	public static function credentials() {
		$raw = json_decode( (string) get_option( self::OPTION_KEY, '' ), true );
		if ( ! is_array( $raw ) || empty( $raw['client_email'] ) || empty( $raw['private_key'] ) ) {
			return null;
		}
		return array(
			'client_email' => (string) $raw['client_email'],
			'private_key'  => (string) $raw['private_key'],
		);
	}

	public static function is_configured() {
		return '' !== self::property_id() && null !== self::credentials();
	}

	/** The service account's email (not secret): shown on the Settings page so it can be added as Viewer. */
	public static function service_account_email() {
		$c = self::credentials();
		return $c ? $c['client_email'] : '';
	}

	/**
	 * Sanitize callback for the key field. Write-only: an empty submission keeps what is saved.
	 * Accepts the JSON file Google gives out, keeps only client_email and private_key.
	 */
	public static function sanitize_key( $value ) {
		$existing = (string) get_option( self::OPTION_KEY, '' );
		$value    = trim( (string) $value );
		if ( '' === $value ) {
			return $existing;
		}
		$json = json_decode( $value, true );
		if (
			! is_array( $json )
			|| empty( $json['client_email'] )
			|| empty( $json['private_key'] )
			|| ! is_email( $json['client_email'] )
			|| false === strpos( (string) $json['private_key'], 'BEGIN PRIVATE KEY' )
		) {
			add_settings_error(
				'cd_settings',
				self::OPTION_KEY,
				__( 'The Google Analytics key was not saved: it must be the whole JSON key file for a service account (it contains "client_email" and "private_key").', 'city-directory' )
			);
			return $existing;
		}
		delete_transient( 'cd_ga_token' );
		return wp_json_encode(
			array(
				'client_email' => sanitize_email( $json['client_email'] ),
				'private_key'  => (string) $json['private_key'],
			)
		);
	}

	/* ------------------------------------------------------------------ Google calls */

	protected static function base64url( $data ) {
		return rtrim( strtr( base64_encode( $data ), '+/', '-_' ), '=' );
	}

	/** Signed JWT assertion for the token endpoint, or WP_Error. */
	public static function build_assertion( array $creds, $now = null ) {
		$now    = $now ? (int) $now : time();
		$header = self::base64url( wp_json_encode( array( 'alg' => 'RS256', 'typ' => 'JWT' ) ) );
		$claims = self::base64url(
			wp_json_encode(
				array(
					'iss'   => $creds['client_email'],
					'scope' => self::SCOPE,
					'aud'   => self::TOKEN_URL,
					'iat'   => $now,
					'exp'   => $now + 3600,
				)
			)
		);
		$data = $header . '.' . $claims;
		$sig  = '';
		if ( ! function_exists( 'openssl_sign' ) || ! openssl_sign( $data, $sig, $creds['private_key'], OPENSSL_ALGO_SHA256 ) ) {
			return new WP_Error( 'cd_ga_sign', __( 'Could not sign the Google request. The saved key may be damaged.', 'city-directory' ) );
		}
		return $data . '.' . self::base64url( $sig );
	}

	/** Access token (cached about 55 minutes), or WP_Error. */
	protected static function access_token() {
		$cached = get_transient( 'cd_ga_token' );
		if ( $cached ) {
			return $cached;
		}
		$creds = self::credentials();
		if ( ! $creds ) {
			return new WP_Error( 'cd_ga_nokey', __( 'No Google Analytics key is saved.', 'city-directory' ) );
		}
		$assertion = self::build_assertion( $creds );
		if ( is_wp_error( $assertion ) ) {
			return $assertion;
		}
		$res = wp_remote_post(
			self::TOKEN_URL,
			array(
				'timeout' => 15,
				'body'    => array(
					'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
					'assertion'  => $assertion,
				),
			)
		);
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$body = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( 200 !== (int) wp_remote_retrieve_response_code( $res ) || empty( $body['access_token'] ) ) {
			return new WP_Error( 'cd_ga_token', self::api_error( $body, __( 'Google did not accept the key.', 'city-directory' ) ) );
		}
		set_transient( 'cd_ga_token', $body['access_token'], max( 60, (int) ( $body['expires_in'] ?? 3600 ) - 300 ) );
		return $body['access_token'];
	}

	protected static function api_error( $body, $fallback ) {
		if ( is_array( $body ) ) {
			if ( ! empty( $body['error']['message'] ) ) {
				return (string) $body['error']['message'];
			}
			if ( ! empty( $body['error_description'] ) ) {
				return (string) $body['error_description'];
			}
		}
		return $fallback;
	}

	/** The five report requests for one page path, as batchRunReports takes them. */
	public static function build_requests( $path ) {
		$filter = array(
			'filter' => array(
				'fieldName'    => 'pagePath',
				'stringFilter' => array( 'matchType' => 'EXACT', 'value' => $path ),
			),
		);
		return array(
			'requests' => array(
				array(
					'dateRanges'      => array(
						array( 'startDate' => '6daysAgo', 'endDate' => 'today' ),
						array( 'startDate' => '29daysAgo', 'endDate' => 'today' ),
						array( 'startDate' => '89daysAgo', 'endDate' => 'today' ),
					),
					'dimensions'      => array( array( 'name' => 'pagePath' ) ),
					'metrics'         => array( array( 'name' => 'screenPageViews' ), array( 'name' => 'totalUsers' ) ),
					'dimensionFilter' => $filter,
				),
				array(
					'dateRanges'      => array( array( 'startDate' => '29daysAgo', 'endDate' => 'today' ) ),
					'dimensions'      => array( array( 'name' => 'sessionDefaultChannelGroup' ) ),
					'metrics'         => array( array( 'name' => 'screenPageViews' ) ),
					'dimensionFilter' => $filter,
					'orderBys'        => array( array( 'metric' => array( 'metricName' => 'screenPageViews' ), 'desc' => true ) ),
					'limit'           => 6,
				),
				array(
					'dateRanges'      => array( array( 'startDate' => '29daysAgo', 'endDate' => 'today' ) ),
					'dimensions'      => array( array( 'name' => 'date' ) ),
					'metrics'         => array( array( 'name' => 'screenPageViews' ) ),
					'dimensionFilter' => $filter,
					'orderBys'        => array( array( 'dimension' => array( 'dimensionName' => 'date' ) ) ),
					'limit'           => 31,
				),
			),
		);
	}

	/** Turns the batchRunReports answer into the array the box shows. Pure; no WordPress calls. */
	public static function parse_reports( array $reports, $today = null ) {
		$out = array(
			'ranges'  => array( 7 => array( 'views' => 0, 'users' => 0 ), 30 => array( 'views' => 0, 'users' => 0 ), 90 => array( 'views' => 0, 'users' => 0 ) ),
			'sources' => array(),
			'daily'   => array_fill( 0, 30, 0 ),
		);
		$days = array( 0 => 7, 1 => 30, 2 => 90 );
		foreach ( (array) ( $reports[0]['rows'] ?? array() ) as $row ) {
			$idx = null;
			foreach ( (array) ( $row['dimensionValues'] ?? array() ) as $dv ) {
				if ( preg_match( '/^date_range_(\d)$/', (string) ( $dv['value'] ?? '' ), $m ) ) {
					$idx = (int) $m[1];
				}
			}
			if ( null === $idx && 1 === count( (array) $reports[0]['rows'] ) ) {
				$idx = 0;
			}
			if ( null !== $idx && isset( $days[ $idx ] ) ) {
				$out['ranges'][ $days[ $idx ] ] = array(
					'views' => (int) ( $row['metricValues'][0]['value'] ?? 0 ),
					'users' => (int) ( $row['metricValues'][1]['value'] ?? 0 ),
				);
			}
		}
		foreach ( (array) ( $reports[1]['rows'] ?? array() ) as $row ) {
			$label = (string) ( $row['dimensionValues'][0]['value'] ?? '' );
			$views = (int) ( $row['metricValues'][0]['value'] ?? 0 );
			if ( '' !== $label && $views > 0 ) {
				$out['sources'][] = array( 'label' => $label, 'views' => $views );
			}
		}
		$today = $today ? (int) $today : time();
		foreach ( (array) ( $reports[2]['rows'] ?? array() ) as $row ) {
			$date = (string) ( $row['dimensionValues'][0]['value'] ?? '' );
			if ( ! preg_match( '/^(\d{4})(\d{2})(\d{2})$/', $date, $m ) ) {
				continue;
			}
			$ago = (int) round( ( strtotime( gmdate( 'Y-m-d', $today ) ) - strtotime( "{$m[1]}-{$m[2]}-{$m[3]}" ) ) / DAY_IN_SECONDS );
			if ( $ago >= 0 && $ago < 30 ) {
				$out['daily'][ 29 - $ago ] = (int) ( $row['metricValues'][0]['value'] ?? 0 );
			}
		}
		return $out;
	}

	/** Fresh numbers for one listing from Google, or WP_Error. */
	public static function fetch( $listing_id ) {
		$path = (string) wp_parse_url( get_permalink( $listing_id ), PHP_URL_PATH );
		if ( '' === $path ) {
			return new WP_Error( 'cd_ga_path', __( 'This listing has no page address yet.', 'city-directory' ) );
		}
		$token = self::access_token();
		if ( is_wp_error( $token ) ) {
			return $token;
		}
		$res = wp_remote_post(
			self::API_BASE . self::property_id() . ':batchRunReports',
			array(
				'timeout' => 20,
				'headers' => array( 'Authorization' => 'Bearer ' . $token, 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode( self::build_requests( $path ) ),
			)
		);
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$body = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( 200 !== (int) wp_remote_retrieve_response_code( $res ) || ! isset( $body['reports'] ) ) {
			if ( 401 === (int) wp_remote_retrieve_response_code( $res ) ) {
				delete_transient( 'cd_ga_token' );
			}
			return new WP_Error( 'cd_ga_report', self::api_error( $body, __( 'Google Analytics did not return numbers.', 'city-directory' ) ) );
		}
		$stats            = self::parse_reports( $body['reports'] );
		$stats['fetched'] = time();
		return $stats;
	}

	/** Cached numbers, fetching when stale. After a failure, waits 10 minutes before asking Google again. */
	public static function stats_for( $listing_id ) {
		$key    = 'cd_ls_' . (int) $listing_id;
		$cached = get_transient( $key );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		$fail = get_transient( 'cd_ls_fail' );
		if ( $fail ) {
			return new WP_Error( 'cd_ga_wait', (string) $fail );
		}
		$stats = self::fetch( $listing_id );
		if ( is_wp_error( $stats ) ) {
			set_transient( 'cd_ls_fail', $stats->get_error_message(), 10 * MINUTE_IN_SECONDS );
			return $stats;
		}
		set_transient( $key, $stats, self::CACHE_HOURS * HOUR_IN_SECONDS );
		return $stats;
	}

	/* ------------------------------------------------------------------ who sees it */

	/**
	 * Administrators: any published listing. Owners: their own published listing, when it has the
	 * Featured badge. The filter lets a site widen or narrow that without a code change.
	 */
	public static function can_view( $user_id, $listing ) {
		if ( ! $user_id || ! $listing instanceof WP_Post || 'publish' !== $listing->post_status ) {
			return false;
		}
		if ( ! in_array( $listing->post_type, CD_Listing_Updates::parent_post_types(), true ) ) {
			return false;
		}
		if ( user_can( $user_id, 'manage_options' ) ) {
			return true;
		}
		$allowed = (int) $listing->post_author === (int) $user_id && CD_Badges::listing_has_featured_badge( $listing->ID );
		return (bool) apply_filters( 'cd_listing_stats_can_view', $allowed, $listing, $user_id );
	}

	/* ------------------------------------------------------------------ the box */

	/** The box for the listing page. Returns '' when not configured or the viewer may not see it. */
	public static function render_box( $listing ) {
		if ( ! is_user_logged_in() || ! self::is_configured() || ! self::can_view( get_current_user_id(), $listing ) ) {
			return '';
		}
		$cached = get_transient( 'cd_ls_' . (int) $listing->ID );
		$inner  = is_array( $cached ) ? self::render_inner( $cached ) : '<p class="cd-listing-stats__loading">' . esc_html__( 'Loading your stats…', 'city-directory' ) . '</p>';
		if ( ! is_array( $cached ) ) {
			wp_enqueue_script( 'cd-listing-stats', CD_PLUGIN_URL . 'assets/js/city-directory-listing-stats.js', array(), CD_VERSION, true );
			wp_localize_script(
				'cd-listing-stats',
				'cdListingStats',
				array(
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'action'  => self::ACTION,
					'nonce'   => wp_create_nonce( self::ACTION . '_' . $listing->ID ),
					'error'   => __( 'Stats are not available right now. Please try again later.', 'city-directory' ),
				)
			);
		}
		return sprintf(
			'<section class="cd-listing-stats" id="cd-listing-stats" data-listing="%d"><h2>%s</h2><p class="cd-listing-stats__intro">%s</p><div class="cd-listing-stats__body">%s</div></section>',
			(int) $listing->ID,
			esc_html__( 'Listing Stats', 'city-directory' ),
			esc_html__( 'How many people have viewed this listing page. Only you and the site team can see this.', 'city-directory' ),
			$inner // already escaped in render_inner().
		);
	}

	/** Inner HTML: the three ranges, a 30-day trend line and where visits came from. */
	public static function render_inner( array $stats ) {
		$rows = '';
		foreach ( array( 7 => __( 'Last 7 days', 'city-directory' ), 30 => __( 'Last 30 days', 'city-directory' ), 90 => __( 'Last 90 days', 'city-directory' ) ) as $days => $label ) {
			$rows .= sprintf(
				'<tr><th scope="row">%s</th><td>%s</td><td>%s</td></tr>',
				esc_html( $label ),
				esc_html( number_format_i18n( (int) ( $stats['ranges'][ $days ]['views'] ?? 0 ) ) ),
				esc_html( number_format_i18n( (int) ( $stats['ranges'][ $days ]['users'] ?? 0 ) ) )
			);
		}
		$html = '<table class="cd-listing-stats__table"><thead><tr><th></th><th scope="col">' . esc_html__( 'Page Views', 'city-directory' ) . '</th><th scope="col">' . esc_html__( 'Visitors', 'city-directory' ) . '</th></tr></thead><tbody>' . $rows . '</tbody></table>';
		$html .= self::sparkline( (array) ( $stats['daily'] ?? array() ) );
		if ( ! empty( $stats['sources'] ) ) {
			$html .= '<h3>' . esc_html__( 'Where Visits Came From (Last 30 Days)', 'city-directory' ) . '</h3><ul class="cd-listing-stats__sources">';
			foreach ( $stats['sources'] as $s ) {
				$html .= sprintf( '<li><span>%s</span> <strong>%s</strong></li>', esc_html( $s['label'] ), esc_html( number_format_i18n( (int) $s['views'] ) ) );
			}
			$html .= '</ul>';
		}
		$html .= '<p class="cd-listing-stats__note">' . esc_html(
			sprintf(
				/* translators: %s: date and time the numbers were fetched */
				__( 'From Google Analytics, updated %s. Numbers can be up to a day behind and do not include visitors who block tracking, so treat them as a minimum.', 'city-directory' ),
				wp_date( 'M j, g:i a', (int) ( $stats['fetched'] ?? time() ) )
			)
		) . '</p>';
		return $html;
	}

	/** Small inline SVG trend line of daily page views. */
	public static function sparkline( array $daily ) {
		$n = count( $daily );
		if ( $n < 2 || array_sum( $daily ) <= 0 ) {
			return '';
		}
		$max = max( $daily );
		$w   = 300;
		$h   = 48;
		$pts = array();
		foreach ( array_values( $daily ) as $i => $v ) {
			$pts[] = round( $i * ( $w / ( $n - 1 ) ), 1 ) . ',' . round( $h - 4 - ( $v / $max ) * ( $h - 8 ), 1 );
		}
		return sprintf(
			'<svg class="cd-listing-stats__trend" viewBox="0 0 %1$d %2$d" role="img" aria-label="%3$s" preserveAspectRatio="none"><polyline fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" points="%4$s"/></svg>',
			$w,
			$h,
			esc_attr__( 'Page views per day over the last 30 days', 'city-directory' ),
			esc_attr( implode( ' ', $pts ) )
		);
	}

	/* ------------------------------------------------------------------ ajax */

	public static function ajax() {
		$listing_id = isset( $_POST['listing'] ) ? absint( $_POST['listing'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification -- checked on the next line.
		if ( ! $listing_id || ! check_ajax_referer( self::ACTION . '_' . $listing_id, 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'This page has expired. Please reload it.', 'city-directory' ) ), 403 );
		}
		$listing = get_post( $listing_id );
		if ( ! self::is_configured() || ! self::can_view( get_current_user_id(), $listing ) ) {
			wp_send_json_error( array( 'message' => __( 'Stats are not available for this listing.', 'city-directory' ) ), 403 );
		}
		$stats = self::stats_for( $listing_id );
		if ( is_wp_error( $stats ) ) {
			// Administrators get Google's own reason; owners get a plain message.
			$msg = current_user_can( 'manage_options' ) ? $stats->get_error_message() : __( 'Stats are not available right now. Please try again later.', 'city-directory' );
			wp_send_json_error( array( 'message' => $msg ), 502 );
		}
		wp_send_json_success( array( 'html' => self::render_inner( $stats ) ) );
	}
}

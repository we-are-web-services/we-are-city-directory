<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CD_Geocoding {

	public static function api_key() {
		return get_option( 'cd_google_maps_api_key', '' );
	}

	/**
	 * @param string $address
	 * @return array{lat: float, lng: float}|WP_Error
	 */
	public static function geocode( $address ) {
		$address = trim( $address );
		if ( '' === $address ) {
			return new WP_Error( 'cd_geocode_empty', __( 'No address to geocode.', 'city-directory' ) );
		}

		$api_key = self::api_key();
		if ( '' === $api_key ) {
			return new WP_Error( 'cd_geocode_no_key', __( 'Google Maps API key is not configured (Settings → We Are City Hub).', 'city-directory' ) );
		}

		$url = add_query_arg(
			array(
				'address' => rawurlencode( $address ),
				'key'     => $api_key,
			),
			'https://maps.googleapis.com/maps/api/geocode/json'
		);

		$response = wp_remote_get( $url, array( 'timeout' => 10 ) );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( empty( $body['results'][0]['geometry']['location'] ) ) {
			$status = $body['status'] ?? 'UNKNOWN';
			return new WP_Error( 'cd_geocode_failed', sprintf( __( 'Geocoding failed for "%1$s" (%2$s).', 'city-directory' ), $address, $status ) );
		}

		$location = $body['results'][0]['geometry']['location'];

		return array(
			'lat' => (float) $location['lat'],
			'lng' => (float) $location['lng'],
		);
	}
}

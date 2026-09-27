<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CD_REST {

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	public static function register_routes() {
		register_rest_route(
			'city-directory/v1',
			'/listings',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_listings' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'post_type' => array( 'type' => 'string' ),
					'keyword'  => array( 'type' => 'string' ),
					'category' => array( 'type' => 'string' ),
					'lat'      => array( 'type' => 'number' ),
					'lng'      => array( 'type' => 'number' ),
					'radius'   => array( 'type' => 'integer' ),
					'orderby'  => array( 'type' => 'string' ),
					'page'     => array( 'type' => 'integer', 'default' => 1 ),
				),
			)
		);
	}

	public static function get_listings( WP_REST_Request $request ) {
		$args = array(
			'post_type' => $request->get_param( 'post_type' ),
			'keyword'   => $request->get_param( 'keyword' ),
			'category'  => $request->get_param( 'category' ),
			'lat'       => $request->get_param( 'lat' ),
			'lng'       => $request->get_param( 'lng' ),
			'radius_km' => null !== $request->get_param( 'radius' ) ? CD_Units::to_km( (float) $request->get_param( 'radius' ) ) : null,
			'orderby'   => $request->get_param( 'orderby' ),
			'paged'     => $request->get_param( 'page' ) ?: 1,
		);
		$args = array_filter( $args, static fn( $v ) => null !== $v && '' !== $v );

		$custom_fields = array();
		foreach ( $request->get_params() as $key => $value ) {
			if ( 0 === strpos( $key, 'cd_field_' ) && is_scalar( $value ) ) {
				$custom_fields[ sanitize_key( substr( $key, strlen( 'cd_field_' ) ) ) ] = sanitize_text_field( $value );
			}
		}
		if ( $custom_fields ) {
			$args['custom_fields'] = $custom_fields;
		}

		$result = CD_Search::query( $args );

		return new WP_REST_Response( $result, 200 );
	}
}

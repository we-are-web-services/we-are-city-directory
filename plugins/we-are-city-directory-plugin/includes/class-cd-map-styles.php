<?php
/**
 * Map looks (Phase 108): Google's JSON map styles, chosen under Listings > Settings > "Map Look". The maps use classic pins and no Map ID, so the standard "styles" option applies. Every
 * preset hides Google's own business icons so the directory's pins stand out; "default" leaves
 * Google's map exactly as it was.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CD_Map_Styles {

	/** Choices for the setting: key => label. */
	public static function choices() {
		return array(
			'default'  => __( "Google's default", 'city-directory' ),
			'light'    => __( 'Light and Quiet', 'city-directory' ),
			'navy'     => __( 'Navy (the site\'s colors)', 'city-directory' ),
			'midnight' => __( 'Midnight (dark)', 'city-directory' ),
			'heritage' => __( 'Heritage Paper (warm)', 'city-directory' ),
			'custom'   => __( 'Custom (paste a style below)', 'city-directory' ),
		);
	}

	/** The preset styles, in Google's JSON style format. */
	protected static function presets() {
		return array(
			'light'    => array(
				array( 'elementType' => 'geometry', 'stylers' => array( array( 'color' => '#f5f5f5' ) ) ),
				array( 'elementType' => 'labels.icon', 'stylers' => array( array( 'visibility' => 'off' ) ) ),
				array( 'elementType' => 'labels.text.fill', 'stylers' => array( array( 'color' => '#616161' ) ) ),
				array( 'elementType' => 'labels.text.stroke', 'stylers' => array( array( 'color' => '#f5f5f5' ) ) ),
				array( 'featureType' => 'administrative.land_parcel', 'stylers' => array( array( 'visibility' => 'off' ) ) ),
				array( 'featureType' => 'poi.business', 'stylers' => array( array( 'visibility' => 'off' ) ) ),
				array( 'featureType' => 'poi.park', 'elementType' => 'geometry', 'stylers' => array( array( 'color' => '#e3eadf' ) ) ),
				array( 'featureType' => 'road', 'elementType' => 'geometry', 'stylers' => array( array( 'color' => '#ffffff' ) ) ),
				array( 'featureType' => 'road.arterial', 'elementType' => 'labels.text.fill', 'stylers' => array( array( 'color' => '#757575' ) ) ),
				array( 'featureType' => 'road.highway', 'elementType' => 'geometry', 'stylers' => array( array( 'color' => '#dadada' ) ) ),
				array( 'featureType' => 'transit', 'stylers' => array( array( 'visibility' => 'off' ) ) ),
				array( 'featureType' => 'water', 'elementType' => 'geometry', 'stylers' => array( array( 'color' => '#c9d6e2' ) ) ),
			),
			'navy'     => array(
				array( 'elementType' => 'geometry', 'stylers' => array( array( 'color' => '#eef1f6' ) ) ),
				array( 'elementType' => 'labels.icon', 'stylers' => array( array( 'visibility' => 'off' ) ) ),
				array( 'elementType' => 'labels.text.fill', 'stylers' => array( array( 'color' => '#1b2a47' ) ) ),
				array( 'elementType' => 'labels.text.stroke', 'stylers' => array( array( 'color' => '#eef1f6' ) ) ),
				array( 'featureType' => 'administrative.land_parcel', 'stylers' => array( array( 'visibility' => 'off' ) ) ),
				array( 'featureType' => 'poi.business', 'stylers' => array( array( 'visibility' => 'off' ) ) ),
				array( 'featureType' => 'poi.park', 'elementType' => 'geometry', 'stylers' => array( array( 'color' => '#d9e4d3' ) ) ),
				array( 'featureType' => 'road', 'elementType' => 'geometry', 'stylers' => array( array( 'color' => '#ffffff' ) ) ),
				array( 'featureType' => 'road.highway', 'elementType' => 'geometry.fill', 'stylers' => array( array( 'color' => '#c5cfe3' ) ) ),
				array( 'featureType' => 'road.highway', 'elementType' => 'geometry.stroke', 'stylers' => array( array( 'color' => '#9fb0d0' ) ) ),
				array( 'featureType' => 'transit', 'stylers' => array( array( 'visibility' => 'off' ) ) ),
				array( 'featureType' => 'water', 'elementType' => 'geometry', 'stylers' => array( array( 'color' => '#7f9ac0' ) ) ),
				array( 'featureType' => 'water', 'elementType' => 'labels.text.fill', 'stylers' => array( array( 'color' => '#ffffff' ) ) ),
			),
			'midnight' => array(
				array( 'elementType' => 'geometry', 'stylers' => array( array( 'color' => '#1d2433' ) ) ),
				array( 'elementType' => 'labels.icon', 'stylers' => array( array( 'visibility' => 'off' ) ) ),
				array( 'elementType' => 'labels.text.fill', 'stylers' => array( array( 'color' => '#9aa7c0' ) ) ),
				array( 'elementType' => 'labels.text.stroke', 'stylers' => array( array( 'color' => '#1d2433' ) ) ),
				array( 'featureType' => 'administrative.land_parcel', 'stylers' => array( array( 'visibility' => 'off' ) ) ),
				array( 'featureType' => 'poi.business', 'stylers' => array( array( 'visibility' => 'off' ) ) ),
				array( 'featureType' => 'poi.park', 'elementType' => 'geometry', 'stylers' => array( array( 'color' => '#1f3030' ) ) ),
				array( 'featureType' => 'road', 'elementType' => 'geometry', 'stylers' => array( array( 'color' => '#2d3750' ) ) ),
				array( 'featureType' => 'road.highway', 'elementType' => 'geometry', 'stylers' => array( array( 'color' => '#3d4a6b' ) ) ),
				array( 'featureType' => 'transit', 'stylers' => array( array( 'visibility' => 'off' ) ) ),
				array( 'featureType' => 'water', 'elementType' => 'geometry', 'stylers' => array( array( 'color' => '#0f1624' ) ) ),
			),
			'heritage' => array(
				array( 'elementType' => 'geometry', 'stylers' => array( array( 'color' => '#f1e9d6' ) ) ),
				array( 'elementType' => 'labels.icon', 'stylers' => array( array( 'visibility' => 'off' ) ) ),
				array( 'elementType' => 'labels.text.fill', 'stylers' => array( array( 'color' => '#6b5a3a' ) ) ),
				array( 'elementType' => 'labels.text.stroke', 'stylers' => array( array( 'color' => '#f1e9d6' ) ) ),
				array( 'featureType' => 'administrative.land_parcel', 'stylers' => array( array( 'visibility' => 'off' ) ) ),
				array( 'featureType' => 'poi.business', 'stylers' => array( array( 'visibility' => 'off' ) ) ),
				array( 'featureType' => 'poi.park', 'elementType' => 'geometry', 'stylers' => array( array( 'color' => '#d3dbb7' ) ) ),
				array( 'featureType' => 'road', 'elementType' => 'geometry.fill', 'stylers' => array( array( 'color' => '#fff8e6' ) ) ),
				array( 'featureType' => 'road', 'elementType' => 'geometry.stroke', 'stylers' => array( array( 'color' => '#dccfae' ) ) ),
				array( 'featureType' => 'road.highway', 'elementType' => 'geometry.fill', 'stylers' => array( array( 'color' => '#ebd093' ) ) ),
				array( 'featureType' => 'transit', 'stylers' => array( array( 'visibility' => 'off' ) ) ),
				array( 'featureType' => 'water', 'elementType' => 'geometry', 'stylers' => array( array( 'color' => '#a9c4c9' ) ) ),
			),
		);
	}

	/**
	 * The style list the map should use, or an empty array for Google's default. A Custom style that
	 * is not valid JSON (an array of style rules) falls back to Google's default instead of breaking the map.
	 *
	 * @return array[]
	 */
	public static function current() {
		$choice = (string) get_option( 'cd_map_style', 'default' );
		if ( 'custom' === $choice ) {
			$decoded = json_decode( (string) get_option( 'cd_map_style_custom', '' ), true );
			if ( is_array( $decoded ) && ! empty( $decoded ) && array_keys( $decoded ) === range( 0, count( $decoded ) - 1 ) ) {
				return array_values( array_filter( $decoded, 'is_array' ) );
			}
			return array();
		}
		$presets = self::presets();
		return $presets[ $choice ] ?? array();
	}
}

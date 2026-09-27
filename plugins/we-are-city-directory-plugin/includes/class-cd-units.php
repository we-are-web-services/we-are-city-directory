<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Kilometres or miles (Settings → Map & Search → Distance Unit, Phase 46). Distances are always
 * stored and queried in kilometres (CD_Search's distance_km); only what visitors see and pick is
 * in the chosen unit: the radius choices, the default radius setting, and "X away" on cards. The
 * `cd_radius` query parameter and the `cd_default_search_radius_km` option (name kept from
 * before this setting existed) are both in the chosen unit.
 */
class CD_Units {

	const KM_PER_MILE = 1.609344;

	public static function unit() {
		return 'mi' === get_option( 'cd_distance_unit', 'km' ) ? 'mi' : 'km';
	}

	/** A radius or distance in the chosen unit, converted to kilometres. */
	public static function to_km( $value ) {
		return 'mi' === self::unit() ? (float) $value * self::KM_PER_MILE : (float) $value;
	}

	/** Kilometres converted to the chosen unit. */
	public static function from_km( $km ) {
		return 'mi' === self::unit() ? (float) $km / self::KM_PER_MILE : (float) $km;
	}

	/** The default search radius, in the chosen unit. */
	public static function default_radius() {
		return max( 1, (int) get_option( 'cd_default_search_radius_km', 25 ) );
	}

	/** @return int[] The radius choices in the search form, in the chosen unit. */
	public static function radius_choices() {
		$choices   = array( 5, 10, 25, 50, 100 );
		$choices[] = self::default_radius();
		$choices   = array_unique( $choices );
		sort( $choices );
		return $choices;
	}

	public static function radius_label( $value ) {
		/* translators: %d: search radius in miles */
		return 'mi' === self::unit() ? sprintf( __( 'Within %d mi', 'city-directory' ), $value )
			/* translators: %d: search radius in kilometres */
			: sprintf( __( 'Within %d km', 'city-directory' ), $value );
	}

	/** "3.2 km away" / "2 mi away", from kilometres. */
	public static function away_label( $km ) {
		$value = round( self::from_km( $km ), 1 );
		/* translators: %s: distance in miles */
		return 'mi' === self::unit() ? sprintf( __( '%s mi away', 'city-directory' ), number_format_i18n( $value, 1 ) )
			/* translators: %s: distance in kilometres */
			: sprintf( __( '%s km away', 'city-directory' ), number_format_i18n( $value, 1 ) );
	}
}

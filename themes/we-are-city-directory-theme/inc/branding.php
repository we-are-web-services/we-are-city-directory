<?php
/**
 * We Are City Hub Branding — a Customizer > "We Are City Hub Branding" section with one setting,
 * a Primary/Brand Color, output as the CSS custom property --cd-primary-color that this theme's
 * own style.css (link color) and the companion City Directory plugin's city-directory.css
 * (buttons, active states, borders) both read via var(--cd-primary-color, <their own historical
 * default>). One color, set once, moves both together — no theme/plugin code edit needed per
 * city, matching this repo's "everything that should differ per city lives only in that site's
 * own database" multi-city model (see README).
 *
 * Since plugin 0.23.0 / theme 1.0.3 the color is stored as the plain `cd_primary_color` option
 * the plugin owns (its Settings → Branding field), not as a theme_mod, so the plugin can be
 * branded under any theme. This Customizer control edits that same option ('type' => 'option'),
 * so there's only ever one color no matter which screen it was set from. The plugin prints the
 * CSS variable itself when it's active; this theme only prints it when the plugin isn't.
 *
 * The other half of "branding" — a per-city logo — needs no custom work here at all: _s already
 * ships add_theme_support('custom-logo') (functions.php) and header.php already calls
 * the_custom_logo(), so WordPress's own native Customizer > Site Identity > Logo already covers
 * it completely.
 *
 * @package We_Are_City_Directory_Theme
 */

/**
 * @param WP_Customize_Manager $wp_customize Theme Customizer object.
 */
function we_are_city_directory_theme_branding_customize_register( $wp_customize ) {
	$wp_customize->add_section(
		'we_are_city_directory_theme_branding',
		array(
			'title'    => __( 'We Are City Hub Branding', 'we-are-city-directory-theme' ),
			'priority' => 30,
		)
	);

	$wp_customize->add_setting(
		'cd_primary_color',
		array(
			'type'              => 'option',
			// Deliberately no default hex here — an unset/blank setting means
			// we_are_city_directory_theme_output_branding_css() below outputs nothing at all, so
			// every existing install keeps its exact current colors (this theme's stock
			// Underscores blue, the plugin's own #185fa5) until a city explicitly picks one.
			'default'           => '',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'cd_primary_color',
			array(
				'label'       => __( 'Primary / Brand Color', 'we-are-city-directory-theme' ),
				'description' => __( "Recolors this site's links plus the We Are City Hub plugin's buttons and highlights together. Leave unset to keep the current default colors.", 'we-are-city-directory-theme' ),
				'section'     => 'we_are_city_directory_theme_branding',
			)
		)
	);
}
add_action( 'customize_register', 'we_are_city_directory_theme_branding_customize_register' );

/**
 * A "Header" choice in the same section: the plain white header, or the header on a band of the
 * Primary / Brand Color with the logo centered and white text (the look GeoDirectory-era city
 * sites had: a navy band with a white logo). Off by default, so every existing site keeps its
 * header exactly as it is.
 *
 * @param WP_Customize_Manager $wp_customize Theme Customizer object.
 */
function we_are_city_directory_theme_header_band_customize_register( $wp_customize ) {
	$wp_customize->add_setting(
		'cd_header_band',
		array(
			'default'           => 'no',
			'sanitize_callback' => function ( $value ) {
				return 'yes' === $value ? 'yes' : 'no';
			},
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'cd_header_band',
		array(
			'label'       => __( 'Header on a color band', 'we-are-city-directory-theme' ),
			'description' => __( 'Puts the header on a band of the Primary / Brand Color above, with the logo centered and white text. Use a logo that is white or light.', 'we-are-city-directory-theme' ),
			'section'     => 'we_are_city_directory_theme_branding',
			'type'        => 'radio',
			'choices'     => array(
				'no'  => __( 'Plain header', 'we-are-city-directory-theme' ),
				'yes' => __( 'Header on the brand color', 'we-are-city-directory-theme' ),
			),
		)
	);
}
add_action( 'customize_register', 'we_are_city_directory_theme_header_band_customize_register', 20 );

/** Body class the CSS keys off: cd-header-band. */
function we_are_city_directory_theme_header_band_body_class( $classes ) {
	if ( 'yes' === get_theme_mod( 'cd_header_band', 'no' ) ) {
		$classes[] = 'cd-header-band';
	}
	return $classes;
}
add_filter( 'body_class', 'we_are_city_directory_theme_header_band_body_class' );

/**
 * A "Front page" choice in the same section: whether the front page shows the theme's search strip
 * (the City Directory search form under the header). On by default, so existing sites keep it.
 *
 * @param WP_Customize_Manager $wp_customize Theme Customizer object.
 */
function we_are_city_directory_theme_front_search_customize_register( $wp_customize ) {
	$wp_customize->add_setting(
		'cd_front_search',
		array(
			'default'           => 'yes',
			'sanitize_callback' => function ( $value ) {
				return 'no' === $value ? 'no' : 'yes';
			},
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'cd_front_search',
		array(
			'label'       => __( 'Search strip on the front page', 'we-are-city-directory-theme' ),
			'description' => __( 'The search form the front page shows under the header, above the page content.', 'we-are-city-directory-theme' ),
			'section'     => 'we_are_city_directory_theme_branding',
			'type'        => 'radio',
			'choices'     => array(
				'yes' => __( 'Show it', 'we-are-city-directory-theme' ),
				'no'  => __( 'Hide it', 'we-are-city-directory-theme' ),
			),
		)
	);
}
add_action( 'customize_register', 'we_are_city_directory_theme_front_search_customize_register', 20 );

/**
 * Re-validated at output time (not just trusting sanitize_hex_color() at save time) — same
 * defense-in-depth this project's other owner-configurable values already get (e.g. the
 * reCAPTCHA threshold's own clamping filter).
 */
function we_are_city_directory_theme_output_branding_css() {
	if ( class_exists( 'CD_Assets' ) ) {
		return; // The plugin prints the same variable from the same option — see CD_Assets::output_branding_css().
	}
	// Option first; the theme_mod is where this color lived before theme 1.0.3.
	$color = get_option( 'cd_primary_color', '' ) ?: get_theme_mod( 'cd_primary_color', '' );
	if ( ! $color || ! preg_match( '/^#[0-9a-fA-F]{6}$/', $color ) ) {
		return;
	}
	printf( '<style id="cd-branding-vars">:root{--cd-primary-color:%s;}</style>' . "\n", esc_html( $color ) );
}
add_action( 'wp_head', 'we_are_city_directory_theme_output_branding_css' );

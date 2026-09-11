<?php
/**
 * City Directory Branding — a Customizer > "City Directory Branding" section with one setting,
 * a Primary/Brand Color, output as the CSS custom property --cd-primary-color that this theme's
 * own style.css (link color) and the companion City Directory plugin's city-directory.css
 * (buttons, active states, borders) both read via var(--cd-primary-color, <their own historical
 * default>). One color, set once, moves both together — no theme/plugin code edit needed per
 * city, matching this repo's "everything that should differ per city lives only in that site's
 * own database" multi-city model (see README).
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
			'title'    => __( 'City Directory Branding', 'we-are-city-directory-theme' ),
			'priority' => 30,
		)
	);

	$wp_customize->add_setting(
		'cd_primary_color',
		array(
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
				'description' => __( "Recolors this site's links plus the City Directory plugin's buttons and highlights together. Leave unset to keep the current default colors.", 'we-are-city-directory-theme' ),
				'section'     => 'we_are_city_directory_theme_branding',
			)
		)
	);
}
add_action( 'customize_register', 'we_are_city_directory_theme_branding_customize_register' );

/**
 * Re-validated at output time (not just trusting sanitize_hex_color() at save time) — same
 * defense-in-depth this project's other owner-configurable values already get (e.g. the
 * reCAPTCHA threshold's own clamping filter).
 */
function we_are_city_directory_theme_output_branding_css() {
	$color = get_theme_mod( 'cd_primary_color', '' );
	if ( ! $color || ! preg_match( '/^#[0-9a-fA-F]{6}$/', $color ) ) {
		return;
	}
	printf( '<style id="cd-branding-vars">:root{--cd-primary-color:%s;}</style>' . "\n", esc_html( $color ) );
}
add_action( 'wp_head', 'we_are_city_directory_theme_output_branding_css' );

<?php
/**
 * The bottom, app-style menu (theme 1.1.0).
 *
 * The primary menu becomes a tab bar fixed to the bottom of the screen: on every screen size (the
 * default, matching the owner's existing GeoDirectory sites), on phones only (how 1.0.x behaved),
 * or not at all (the normal top menu). Customizer → City Directory Branding → Bottom Menu.
 *
 * Nothing on the page may end up hidden behind the bar. js/bottom-nav.js measures the bar's real
 * height (labels can wrap, icons add height, iPhones add their home-bar area) into the CSS
 * variable --cd-bottom-nav-height, and style.css reserves exactly that much space at the bottom
 * of the page (and for anchor jumps and keyboard focus). Before the script runs, a 64px guess
 * plus the home-bar area is used.
 *
 * Icons: give a menu item a Dashicons class in Appearance → Menus → CSS Classes (e.g.
 * "dashicons-list-view"; turn "CSS Classes" on under Screen Options) and it shows that icon above
 * its label.
 *
 * @package We_Are_City_Directory_Theme
 */

/** 'all', 'phones' or 'off'. */
function we_are_city_directory_theme_bottom_nav_mode() {
	$mode = get_theme_mod( 'cd_bottom_nav', 'all' );
	return in_array( $mode, array( 'all', 'phones', 'off' ), true ) ? $mode : 'all';
}

/**
 * @param WP_Customize_Manager $wp_customize Theme Customizer object.
 */
function we_are_city_directory_theme_bottom_nav_customize_register( $wp_customize ) {
	$wp_customize->add_setting(
		'cd_bottom_nav',
		array(
			'default'           => 'all',
			'sanitize_callback' => function ( $value ) {
				return in_array( $value, array( 'all', 'phones', 'off' ), true ) ? $value : 'all';
			},
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'cd_bottom_nav',
		array(
			'label'       => __( 'Bottom Menu', 'we-are-city-directory-theme' ),
			'description' => __( 'Shows the Primary menu as a bar fixed to the bottom of the screen. The page always keeps enough space at the bottom so nothing is hidden behind it. Add an icon to a menu item with a Dashicons class (e.g. dashicons-list-view) in its CSS Classes box.', 'we-are-city-directory-theme' ),
			'section'     => 'we_are_city_directory_theme_branding',
			'type'        => 'radio',
			'choices'     => array(
				'all'    => __( 'On every screen size', 'we-are-city-directory-theme' ),
				'phones' => __( 'On phones only', 'we-are-city-directory-theme' ),
				'off'    => __( 'Off (normal menu at the top)', 'we-are-city-directory-theme' ),
			),
		)
	);
}
add_action( 'customize_register', 'we_are_city_directory_theme_bottom_nav_customize_register', 20 );

/** Body classes the CSS keys off: cd-bottom-nav-all or cd-bottom-nav-phones. */
function we_are_city_directory_theme_bottom_nav_body_class( $classes ) {
	$mode = we_are_city_directory_theme_bottom_nav_mode();
	if ( 'off' !== $mode && has_nav_menu( 'menu-1' ) ) {
		$classes[] = 'cd-bottom-nav-' . $mode;
	}
	return $classes;
}
add_filter( 'body_class', 'we_are_city_directory_theme_bottom_nav_body_class' );

function we_are_city_directory_theme_bottom_nav_scripts() {
	if ( 'off' === we_are_city_directory_theme_bottom_nav_mode() || ! has_nav_menu( 'menu-1' ) ) {
		return;
	}
	wp_enqueue_style( 'dashicons' ); // For menu item icons; WordPress only loads it for logged-in users otherwise.
	wp_enqueue_script( 'we-are-city-directory-theme-bottom-nav', get_template_directory_uri() . '/js/bottom-nav.js', array(), WE_ARE_CITY_DIRECTORY_THEME_VERSION, true );
}
add_action( 'wp_enqueue_scripts', 'we_are_city_directory_theme_bottom_nav_scripts' );

/**
 * A menu item whose CSS classes include a Dashicons class gets that icon, marked up inside its
 * link (the class itself stays on the <li>, where the icon font would otherwise restyle the
 * whole item).
 */
function we_are_city_directory_theme_bottom_nav_icons( $title, $item, $args ) {
	if ( ! isset( $args->theme_location ) || 'menu-1' !== $args->theme_location ) {
		return $title;
	}
	foreach ( (array) $item->classes as $class ) {
		if ( preg_match( '/^dashicons-[a-z0-9-]+$/', (string) $class ) ) {
			return '<span class="cd-nav-icon dashicons ' . esc_attr( $class ) . '" aria-hidden="true"></span><span class="cd-nav-label">' . $title . '</span>';
		}
	}
	return '<span class="cd-nav-label">' . $title . '</span>'; // Same markup without an icon, so every item lines up.
}
add_filter( 'nav_menu_item_title', 'we_are_city_directory_theme_bottom_nav_icons', 10, 3 );

/** Keeps the Dashicons class off the <li> itself (it's rendered inside the link instead). */
function we_are_city_directory_theme_bottom_nav_item_classes( $classes, $item, $args ) {
	if ( isset( $args->theme_location ) && 'menu-1' === $args->theme_location ) {
		$classes = array_values(
			array_filter(
				(array) $classes,
				function ( $c ) {
					return ! preg_match( '/^dashicons-/', (string) $c );
				}
			)
		);
		foreach ( (array) $item->classes as $class ) {
			if ( preg_match( '/^dashicons-[a-z0-9-]+$/', (string) $class ) ) {
				$classes[] = 'cd-has-icon';
				break;
			}
		}
	}
	return $classes;
}
add_filter( 'nav_menu_css_class', 'we_are_city_directory_theme_bottom_nav_item_classes', 10, 3 );

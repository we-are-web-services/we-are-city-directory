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
 * Icons: each menu item's "Choose icon" (inc/menu-icon-picker.php) puts an icon's classes in its
 * CSS Classes box: a Dashicon ("dashicons-list-view") or a Font Awesome icon ("fa-solid
 * fa-mug-hot"); this file shows that icon above the label.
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
			'description' => __( 'Shows the Primary menu as a bar fixed to the bottom of the screen. The page always keeps enough space at the bottom so nothing is hidden behind it. Give menu items icons with "Choose icon" on each item (Menus).', 'we-are-city-directory-theme' ),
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

/**
 * The icon a menu item's CSS classes name, as a class string: a Dashicon ("dashicons-list-view")
 * or a Font Awesome icon ("fa-solid fa-mug-hot", also fa-regular / fa-brands), else ''.
 */
function we_are_city_directory_theme_menu_item_icon( $classes ) {
	$classes = array_map( 'strval', (array) $classes );
	foreach ( $classes as $class ) {
		if ( preg_match( '/^dashicons-[a-z0-9-]+$/', $class ) ) {
			return $class;
		}
	}
	$style = array_values( array_intersect( array( 'fa-solid', 'fa-regular', 'fa-brands' ), $classes ) );
	if ( $style ) {
		foreach ( $classes as $class ) {
			if ( preg_match( '/^fa-[a-z0-9-]+$/', $class ) && ! in_array( $class, array( 'fa-solid', 'fa-regular', 'fa-brands' ), true ) ) {
				return $style[0] . ' ' . $class;
			}
		}
	}
	return '';
}

/** A class that's part of a menu icon (kept off the <li>, drawn inside the link instead). */
function we_are_city_directory_theme_is_icon_class( $class ) {
	return (bool) preg_match( '/^(dashicons-[a-z0-9-]+|fa-[a-z0-9-]+)$/', (string) $class );
}

/**
 * Font Awesome, under the handle the City Directory plugin also uses ("cd-font-awesome"). The
 * plugin registers its own copy first when it's active, and WordPress keeps the first
 * registration, so a page never loads two copies.
 */
function we_are_city_directory_theme_register_font_awesome() {
	wp_register_style( 'cd-font-awesome', get_template_directory_uri() . '/fonts/font-awesome/css/all.min.css', array(), '7.3.1' );
}
add_action( 'wp_enqueue_scripts', 'we_are_city_directory_theme_register_font_awesome' );
add_action( 'admin_enqueue_scripts', 'we_are_city_directory_theme_register_font_awesome' );
add_action( 'customize_controls_enqueue_scripts', 'we_are_city_directory_theme_register_font_awesome', 1 );

function we_are_city_directory_theme_bottom_nav_scripts() {
	if ( 'off' === we_are_city_directory_theme_bottom_nav_mode() || ! has_nav_menu( 'menu-1' ) ) {
		return;
	}
	wp_enqueue_style( 'dashicons' ); // For menu item icons; WordPress only loads it for logged-in users otherwise.
	// Font Awesome only when the menu actually uses one of its icons.
	$locations = get_nav_menu_locations();
	$items     = ! empty( $locations['menu-1'] ) ? wp_get_nav_menu_items( $locations['menu-1'] ) : array();
	foreach ( (array) $items as $item ) {
		if ( 0 === strpos( we_are_city_directory_theme_menu_item_icon( $item->classes ), 'fa-' ) ) {
			we_are_city_directory_theme_register_font_awesome();
			wp_enqueue_style( 'cd-font-awesome' );
			break;
		}
	}
	wp_enqueue_script( 'we-are-city-directory-theme-bottom-nav', get_template_directory_uri() . '/js/bottom-nav.js', array(), WE_ARE_CITY_DIRECTORY_THEME_VERSION, true );
}
add_action( 'wp_enqueue_scripts', 'we_are_city_directory_theme_bottom_nav_scripts' );

/**
 * A menu item whose CSS classes name an icon (Dashicons or Font Awesome) gets that icon, marked
 * up inside its link, above the label.
 */
function we_are_city_directory_theme_bottom_nav_icons( $title, $item, $args ) {
	if ( ! isset( $args->theme_location ) || 'menu-1' !== $args->theme_location ) {
		return $title;
	}
	$icon = we_are_city_directory_theme_menu_item_icon( $item->classes );
	if ( 0 === strpos( $icon, 'dashicons-' ) ) {
		return '<span class="cd-nav-icon dashicons ' . esc_attr( $icon ) . '" aria-hidden="true"></span><span class="cd-nav-label">' . $title . '</span>';
	}
	if ( $icon ) {
		return '<i class="cd-nav-icon cd-fa ' . esc_attr( $icon ) . '" aria-hidden="true"></i><span class="cd-nav-label">' . $title . '</span>';
	}
	return '<span class="cd-nav-label">' . $title . '</span>'; // Same markup without an icon, so every item lines up.
}
add_filter( 'nav_menu_item_title', 'we_are_city_directory_theme_bottom_nav_icons', 10, 3 );

/** Keeps icon classes off the <li> itself (the icon is drawn inside the link instead). */
function we_are_city_directory_theme_bottom_nav_item_classes( $classes, $item, $args ) {
	if ( isset( $args->theme_location ) && 'menu-1' === $args->theme_location ) {
		$classes = array_values(
			array_filter(
				(array) $classes,
				function ( $c ) {
					return ! we_are_city_directory_theme_is_icon_class( $c );
				}
			)
		);
		if ( we_are_city_directory_theme_menu_item_icon( $item->classes ) ) {
			$classes[] = 'cd-has-icon';
		}
	}
	return $classes;
}
add_filter( 'nav_menu_css_class', 'we_are_city_directory_theme_bottom_nav_item_classes', 10, 3 );

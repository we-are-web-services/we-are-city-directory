<?php
/**
 * We_Are_City_Directory_Theme functions and definitions
 *
 * @link https://developer.wordpress.org/themes/basics/theme-functions/
 *
 * @package We_Are_City_Directory_Theme
 */

if ( ! defined( 'WE_ARE_CITY_DIRECTORY_THEME_VERSION' ) ) {
	// Read from style.css's Version header, so the number that cache-busts the stylesheet and scripts
	// follows each release by itself (it was a hard-coded '1.1.0' through theme 1.2.3, so browsers
	// kept an old stylesheet after an update).
	$cd_theme_data = wp_get_theme( get_template() );
	define( 'WE_ARE_CITY_DIRECTORY_THEME_VERSION', $cd_theme_data->exists() ? (string) $cd_theme_data->get( 'Version' ) : '1.2.10' );
	unset( $cd_theme_data );
}

/**
 * Native "Update Available" notices + one-click updates straight from GitHub, sourced from this
 * theme's own style.css Version header on the main branch — same mechanism, same reasoning, and
 * the same we-are-city-directory-plugin/we-are-city-directory split as the companion plugin's own
 * copy of this (see city-directory.php's matching comment for the full "why a separate mirror
 * repo, not the monorepo" explanation). Points at we-are-city-directory-theme, a lean root-level
 * mirror of just this theme. The GitHub access token (Settings → City Directory → Automatic
 * Updates, a plugin-owned option) is shared with the plugin's own update checker rather than
 * duplicating that field here — this repo is private either way, so the theme's own check is a
 * silent no-op whenever the plugin isn't active/configured to provide one.
 */
require_once get_template_directory() . '/vendor/plugin-update-checker/load-v5p7.php';
$cd_theme_update_checker = YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
	'https://github.com/we-are-web-services/we-are-city-directory-theme/',
	__FILE__,
	'we-are-city-directory-theme'
);
$cd_theme_update_checker->setBranch( 'main' );
$cd_theme_github_token = get_option( 'cd_github_access_token' );
if ( $cd_theme_github_token ) {
	$cd_theme_update_checker->setAuthentication( $cd_theme_github_token );
}
unset( $cd_theme_update_checker, $cd_theme_github_token );

/**
 * Sets up theme defaults and registers support for various WordPress features.
 *
 * Note that this function is hooked into the after_setup_theme hook, which
 * runs before the init hook. The init hook is too late for some features, such
 * as indicating support for post thumbnails.
 */
function we_are_city_directory_theme_setup() {
	/*
		* Make theme available for translation.
		* Translations can be filed in the /languages/ directory.
		*/
	load_theme_textdomain( 'we-are-city-directory-theme', get_template_directory() . '/languages' );

	// Add default posts and comments RSS feed links to head.
	add_theme_support( 'automatic-feed-links' );

	/*
		* Let WordPress manage the document title.
		* By adding theme support, we declare that this theme does not use a
		* hard-coded <title> tag in the document head, and expect WordPress to
		* provide it for us.
		*/
	add_theme_support( 'title-tag' );

	/*
		* Enable support for Post Thumbnails on posts and pages.
		*
		* @link https://developer.wordpress.org/themes/functionality/featured-images-post-thumbnails/
		*/
	add_theme_support( 'post-thumbnails' );

	// Primary doubles as the bottom app-style mobile nav (CSS-repositioned, same menu — see
	// style.css) — no second "mobile menu" location needed. Footer is a plain secondary-links row.
	register_nav_menus(
		array(
			'menu-1' => esc_html__( 'Primary', 'we-are-city-directory-theme' ),
			'menu-2' => esc_html__( 'Footer', 'we-are-city-directory-theme' ),
		)
	);

	/*
		* Switch default core markup for search form, comment form, and comments
		* to output valid HTML5.
		*/
	add_theme_support(
		'html5',
		array(
			'search-form',
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
			'style',
			'script',
		)
	);

	// Set up the WordPress core custom background feature.
	add_theme_support(
		'custom-background',
		apply_filters(
			'we_are_city_directory_theme_custom_background_args',
			array(
				'default-color' => 'ffffff',
				'default-image' => '',
			)
		)
	);

	// Add theme support for selective refresh for widgets.
	add_theme_support( 'customize-selective-refresh-widgets' );

	/**
	 * Add support for core custom logo.
	 *
	 * @link https://codex.wordpress.org/Theme_Logo
	 */
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 250,
			'width'       => 250,
			'flex-width'  => true,
			'flex-height' => true,
		)
	);
}
add_action( 'after_setup_theme', 'we_are_city_directory_theme_setup' );

/**
 * Set the content width in pixels, based on the theme's design and stylesheet.
 *
 * Priority 0 to make it available to lower priority callbacks.
 *
 * @global int $content_width
 */
function we_are_city_directory_theme_content_width() {
	$GLOBALS['content_width'] = apply_filters( 'we_are_city_directory_theme_content_width', 640 );
}
add_action( 'after_setup_theme', 'we_are_city_directory_theme_content_width', 0 );

/**
 * Register widget area.
 *
 * @link https://developer.wordpress.org/themes/functionality/sidebars/#registering-a-sidebar
 */
function we_are_city_directory_theme_widgets_init() {
	register_sidebar(
		array(
			'name'          => esc_html__( 'Sidebar', 'we-are-city-directory-theme' ),
			'id'            => 'sidebar-1',
			'description'   => esc_html__( 'Add widgets here.', 'we-are-city-directory-theme' ),
			'before_widget' => '<section id="%1$s" class="widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2 class="widget-title">',
			'after_title'   => '</h2>',
		)
	);
}
add_action( 'widgets_init', 'we_are_city_directory_theme_widgets_init' );

/**
 * Enqueue scripts and styles.
 */
function we_are_city_directory_theme_scripts() {
	wp_enqueue_style( 'we-are-city-directory-theme-style', get_stylesheet_uri(), array(), WE_ARE_CITY_DIRECTORY_THEME_VERSION );
	wp_style_add_data( 'we-are-city-directory-theme-style', 'rtl', 'replace' );

	wp_enqueue_script( 'we-are-city-directory-theme-navigation', get_template_directory_uri() . '/js/navigation.js', array(), WE_ARE_CITY_DIRECTORY_THEME_VERSION, true );

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'we_are_city_directory_theme_scripts' );

/**
 * Implement the Custom Header feature.
 */
require get_template_directory() . '/inc/custom-header.php';

/**
 * Custom template tags for this theme.
 */
require get_template_directory() . '/inc/template-tags.php';

/**
 * Functions which enhance the theme by hooking into WordPress.
 */
require get_template_directory() . '/inc/template-functions.php';

/**
 * Customizer additions.
 */
require get_template_directory() . '/inc/customizer.php';

/**
 * Per-city branding: one Customizer color that recolors this theme's links and the City
 * Directory plugin's own buttons/highlights together — see README's "Multi-city deployment
 * model" for why this exists.
 */
require get_template_directory() . '/inc/branding.php';

/**
 * The bottom, app-style menu and its spacer (theme 1.1.0).
 */
require get_template_directory() . '/inc/bottom-nav.php';

/**
 * Choosing menu item icons from a grid (theme 1.1.0).
 */
require get_template_directory() . '/inc/menu-icon-picker.php';

/**
 * Front page sections as alternating bands (theme 1.3.0).
 */
require get_template_directory() . '/inc/home-bands.php';

/**
 * Load Jetpack compatibility file.
 */
if ( defined( 'JETPACK__VERSION' ) ) {
	require get_template_directory() . '/inc/jetpack.php';
}

/**
 * Load WooCommerce compatibility file.
 */
if ( class_exists( 'WooCommerce' ) ) {
	require get_template_directory() . '/inc/woocommerce.php';
}

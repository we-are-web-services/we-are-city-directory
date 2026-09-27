<?php
/**
 * Menu icon picker (theme 1.1.0): choose a menu item's icon from a searchable grid instead of
 * typing a Dashicons class name.
 *
 * Each menu item gets an "Icon" row (a preview, "Choose icon", "Remove icon") in both places menus
 * are edited: Appearance → Menus and Customizer → Menus. "Choose icon" opens one shared grid of
 * every Dashicon this WordPress ships (read from core's dashicons.css, so new icons appear by
 * themselves). Picking one writes it into the item's own CSS Classes box, which is what
 * inc/bottom-nav.php already turns into the icon, and which both editors save natively. That box
 * can stay hidden under Screen Options; typing a class by hand there still works too.
 *
 * Deliberately the theme's own copy of the idea behind the City Directory plugin's icon picker:
 * the theme must work without the plugin.
 *
 * @package We_Are_City_Directory_Theme
 */

/** Every Dashicon class name this install ships, e.g. "dashicons-store", sorted. */
function we_are_city_directory_theme_dashicon_names() {
	static $names = null;
	if ( null !== $names ) {
		return $names;
	}
	$names = array();
	$css   = ABSPATH . WPINC . '/css/dashicons.css';
	if ( is_readable( $css ) && preg_match_all( '/\.(dashicons-[a-z0-9-]+):before/', (string) file_get_contents( $css ), $matches ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
		// dashicons-before is a helper class, not an icon.
		$names = array_values( array_diff( array_unique( $matches[1] ), array( 'dashicons-before' ) ) );
		sort( $names );
	}
	return $names;
}

/** The Icon row, in Appearance → Menus (one per item, filled in by the script). */
function we_are_city_directory_theme_menu_icon_field( $item_id ) {
	?>
	<div class="cd-menu-icon-field description description-wide" data-cd-menu-icon data-item-id="<?php echo esc_attr( $item_id ); ?>">
		<span class="cd-menu-icon-label"><?php esc_html_e( 'Icon', 'we-are-city-directory-theme' ); ?></span>
		<span class="cd-menu-icon-preview dashicons" aria-hidden="true"></span>
		<span class="cd-menu-icon-name"></span>
		<button type="button" class="button button-small cd-menu-icon-choose"><?php esc_html_e( 'Choose icon', 'we-are-city-directory-theme' ); ?></button>
		<button type="button" class="button-link cd-menu-icon-remove"><?php esc_html_e( 'Remove icon', 'we-are-city-directory-theme' ); ?></button>
	</div>
	<?php
}
add_action( 'wp_nav_menu_item_custom_fields', 'we_are_city_directory_theme_menu_icon_field' );

/** The same row inside Customizer → Menus (an Underscore template, so no item ID here). */
function we_are_city_directory_theme_menu_icon_field_customizer() {
	?>
	<div class="cd-menu-icon-field" data-cd-menu-icon>
		<span class="cd-menu-icon-label"><?php esc_html_e( 'Icon', 'we-are-city-directory-theme' ); ?></span>
		<span class="cd-menu-icon-preview dashicons" aria-hidden="true"></span>
		<span class="cd-menu-icon-name"></span>
		<button type="button" class="button button-small cd-menu-icon-choose"><?php esc_html_e( 'Choose icon', 'we-are-city-directory-theme' ); ?></button>
		<button type="button" class="button-link cd-menu-icon-remove"><?php esc_html_e( 'Remove icon', 'we-are-city-directory-theme' ); ?></button>
	</div>
	<?php
}
add_action( 'wp_nav_menu_item_custom_fields_customize_template', 'we_are_city_directory_theme_menu_icon_field_customizer' );

/** The one shared icon grid, printed once per screen. */
function we_are_city_directory_theme_menu_icon_dialog() {
	?>
	<div class="cd-menu-icon-dialog" data-cd-menu-icon-dialog hidden role="dialog" aria-modal="true" aria-labelledby="cd-menu-icon-dialog-title">
		<div class="cd-menu-icon-dialog-box">
			<div class="cd-menu-icon-dialog-head">
				<h2 id="cd-menu-icon-dialog-title"><?php esc_html_e( 'Choose an icon', 'we-are-city-directory-theme' ); ?></h2>
				<button type="button" class="button-link cd-menu-icon-close" aria-label="<?php esc_attr_e( 'Close', 'we-are-city-directory-theme' ); ?>"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>
			</div>
			<input type="search" class="cd-menu-icon-search" placeholder="<?php esc_attr_e( 'Search icons (e.g. home, list, plus, calendar)…', 'we-are-city-directory-theme' ); ?>" aria-label="<?php esc_attr_e( 'Search icons', 'we-are-city-directory-theme' ); ?>" />
			<div class="cd-menu-icon-grid" role="listbox" aria-label="<?php esc_attr_e( 'Icons', 'we-are-city-directory-theme' ); ?>">
				<?php foreach ( we_are_city_directory_theme_dashicon_names() as $icon ) : ?>
					<button type="button" class="cd-menu-icon-option" role="option" aria-selected="false" data-icon="<?php echo esc_attr( $icon ); ?>" title="<?php echo esc_attr( str_replace( '-', ' ', substr( $icon, 10 ) ) ); ?>">
						<span class="dashicons <?php echo esc_attr( $icon ); ?>" aria-hidden="true"></span>
					</button>
				<?php endforeach; ?>
			</div>
			<p class="cd-menu-icon-empty" hidden><?php esc_html_e( 'No icons match that search.', 'we-are-city-directory-theme' ); ?></p>
		</div>
	</div>
	<?php
}

function we_are_city_directory_theme_menu_icon_assets() {
	wp_enqueue_style( 'dashicons' );
	wp_enqueue_style( 'we-are-city-directory-theme-menu-icons', get_template_directory_uri() . '/css/menu-icon-picker.css', array( 'dashicons' ), WE_ARE_CITY_DIRECTORY_THEME_VERSION );
	wp_enqueue_script( 'we-are-city-directory-theme-menu-icons', get_template_directory_uri() . '/js/menu-icon-picker.js', array(), WE_ARE_CITY_DIRECTORY_THEME_VERSION, true );
	wp_localize_script(
		'we-are-city-directory-theme-menu-icons',
		'cdMenuIcons',
		array(
			'none' => __( 'No icon', 'we-are-city-directory-theme' ),
		)
	);
}

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( 'nav-menus.php' === $hook ) {
			we_are_city_directory_theme_menu_icon_assets();
			add_action( 'admin_footer', 'we_are_city_directory_theme_menu_icon_dialog' );
		}
	}
);
add_action( 'customize_controls_enqueue_scripts', 'we_are_city_directory_theme_menu_icon_assets' );
add_action( 'customize_controls_print_footer_scripts', 'we_are_city_directory_theme_menu_icon_dialog' );

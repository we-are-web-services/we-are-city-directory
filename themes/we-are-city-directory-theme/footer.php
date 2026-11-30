<?php
/**
 * The template for displaying the footer
 *
 * Contains the closing of the #content div and all content after.
 *
 * @link https://developer.wordpress.org/themes/basics/template-files/#template-partials
 *
 * @package We_Are_City_Directory_Theme
 */

?>

	<?php // The "Proudly powered by WordPress | Theme: ..." credit line is gone (David, 2026-11-29); with no footer menu either, the footer is not drawn at all. ?>
	<?php if ( has_nav_menu( 'menu-2' ) ) : ?>
	<footer id="colophon" class="site-footer">
			<nav class="footer-navigation" aria-label="<?php esc_attr_e( 'Footer', 'we-are-city-directory-theme' ); ?>">
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'menu-2',
						'menu_id'        => 'footer-menu',
						'depth'          => 1,
					)
				);
				?>
			</nav><!-- .footer-navigation -->
	</footer><!-- #colophon -->
	<?php endif; ?>
</div><!-- #page -->

<?php wp_footer(); ?>

</body>
</html>

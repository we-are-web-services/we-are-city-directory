<?php
/**
 * The homepage template — a hero/search area on top of the normal page content loop, so
 * whatever's set as "Front page" in Settings → Reading still displays normally underneath.
 *
 * Uses do_shortcode() rather than calling into the plugin's own classes directly, on purpose —
 * shortcodes are the plugin's stable, documented public interface for a theme to embed its
 * content, matching this project's own "works with any theme" architecture (CLAUDE.md).
 *
 * @package We_Are_City_Directory_Theme
 */

get_header();
?>

	<?php // The search strip can be turned off in the Customizer (City Directory Branding > Search strip). ?>
	<?php if ( 'no' !== get_theme_mod( 'cd_front_search', 'yes' ) ) : ?>
		<section class="cd-hero">
			<div class="cd-hero-inner">
				<?php if ( shortcode_exists( 'cd_search_form' ) ) : ?>
					<?php echo do_shortcode( '[cd_search_form]' ); ?>
				<?php endif; ?>
			</div>
		</section><!-- .cd-hero -->
	<?php endif; ?>

	<main id="primary" class="site-main">
		<?php
		while ( have_posts() ) :
			the_post();
			get_template_part( 'template-parts/content', 'page' );
		endwhile;
		?>
	</main><!-- #main -->

<?php
get_footer();

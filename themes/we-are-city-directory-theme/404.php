<?php
/**
 * The template for displaying 404 pages (not found)
 *
 * @link https://codex.wordpress.org/Creating_an_Error_404_Page
 *
 * @package We_Are_City_Directory_Theme
 */

get_header();
?>

	<main id="primary" class="site-main">

		<section class="error-404 not-found">
			<header class="page-header">
				<h1 class="page-title"><?php esc_html_e( 'Oops! That page can&rsquo;t be found.', 'we-are-city-directory-theme' ); ?></h1>
			</header><!-- .page-header -->

			<div class="page-content">
				<p><?php esc_html_e( 'It looks like nothing was found at this location. Try a search, or go to one of the pages below.', 'we-are-city-directory-theme' ); ?></p>

				<?php get_search_form(); ?>

				<?php
				// Where to go next: the home page and every directory type that has its own listing page.
				$we_are_city_directory_theme_links = array( home_url( '/' ) => __( 'Home', 'we-are-city-directory-theme' ) );
				foreach ( get_post_types( array( 'public' => true, '_builtin' => false ), 'objects' ) as $we_are_city_directory_theme_type ) {
					$we_are_city_directory_theme_url = $we_are_city_directory_theme_type->has_archive ? get_post_type_archive_link( $we_are_city_directory_theme_type->name ) : '';
					if ( $we_are_city_directory_theme_url ) {
						$we_are_city_directory_theme_links[ $we_are_city_directory_theme_url ] = $we_are_city_directory_theme_type->labels->name;
					}
				}
				?>
				<ul class="cd-404-links">
					<?php foreach ( $we_are_city_directory_theme_links as $we_are_city_directory_theme_url => $we_are_city_directory_theme_label ) : ?>
						<li><a href="<?php echo esc_url( $we_are_city_directory_theme_url ); ?>"><?php echo esc_html( $we_are_city_directory_theme_label ); ?></a></li>
					<?php endforeach; ?>
				</ul>

			</div><!-- .page-content -->
		</section><!-- .error-404 -->

	</main><!-- #main -->

<?php
get_footer();

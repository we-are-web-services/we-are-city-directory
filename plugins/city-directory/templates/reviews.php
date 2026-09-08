<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( post_password_required() ) {
	return;
}

?>
<div id="comments" class="cd-reviews">

	<h2 class="cd-reviews-heading"><?php esc_html_e( 'Reviews', 'city-directory' ); ?></h2>

	<?php if ( have_comments() ) : ?>
		<ol class="cd-review-list">
			<?php
			wp_list_comments(
				array(
					'style'       => 'ol',
					'short_ping'  => true,
					'max_depth'   => 1,
					'callback'    => array( 'CD_Reviews', 'render_comment' ),
				)
			);
			?>
		</ol>

		<?php if ( get_comment_pages_count() > 1 && get_option( 'page_comments' ) ) : ?>
			<nav class="cd-review-pagination">
				<?php paginate_comments_links(); ?>
			</nav>
		<?php endif; ?>
	<?php endif; ?>

	<?php if ( comments_open() ) : ?>
		<?php comment_form(); ?>
	<?php else : ?>
		<p class="cd-reviews-closed"><?php esc_html_e( 'Reviews are closed for this listing.', 'city-directory' ); ?></p>
	<?php endif; ?>

</div>

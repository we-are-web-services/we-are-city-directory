<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var array $result */
$reviews_enabled = CD_Reviews::enabled();
?>
<div class="cd-listings-wrap" data-cd-listings>
	<div class="cd-map" id="cd-map" data-listings="<?php echo esc_attr( wp_json_encode( $result['items'] ) ); ?>"></div>

	<?php if ( ! empty( $result['items'] ) ) : ?>
		<div class="cd-view-toggle" role="group" aria-label="<?php esc_attr_e( 'Switch between grid and list view', 'city-directory' ); ?>">
			<button type="button" class="cd-view-toggle-btn" data-cd-view="grid"><?php esc_html_e( 'Grid', 'city-directory' ); ?></button>
			<button type="button" class="cd-view-toggle-btn" data-cd-view="list"><?php esc_html_e( 'List', 'city-directory' ); ?></button>
		</div>
	<?php endif; ?>

	<div class="cd-listing-grid" data-cd-view-target>
		<?php if ( empty( $result['items'] ) ) : ?>
			<p class="cd-no-results"><?php esc_html_e( 'No listings found. Try widening your search radius.', 'city-directory' ); ?></p>
		<?php endif; ?>

		<?php foreach ( $result['items'] as $item ) : ?>
			<?php echo CD_Listing_Card::render_item( $item ); ?>
		<?php endforeach; ?>
	</div>
</div>

<?php if ( $result['total'] > count( $result['items'] ) ) : ?>
	<nav class="cd-pagination">
		<?php
		echo paginate_links(
			array(
				'total'   => (int) ceil( $result['total'] / (int) get_option( 'cd_results_per_page', 20 ) ),
				'current' => max( 1, (int) get_query_var( 'paged', 1 ) ),
			)
		);
		?>
	</nav>
<?php endif; ?>

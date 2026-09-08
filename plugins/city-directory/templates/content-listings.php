<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var array $result */
$reviews_enabled = CD_Reviews::enabled();
?>
<div class="cd-listings-wrap" data-cd-listings>
	<div class="cd-map" id="cd-map" data-listings="<?php echo esc_attr( wp_json_encode( $result['items'] ) ); ?>"></div>

	<div class="cd-listing-grid">
		<?php if ( empty( $result['items'] ) ) : ?>
			<p class="cd-no-results"><?php esc_html_e( 'No listings found. Try widening your search radius.', 'city-directory' ); ?></p>
		<?php endif; ?>

		<?php foreach ( $result['items'] as $item ) : ?>
			<a class="cd-listing-card<?php echo $item['featured'] ? ' cd-listing-featured' : ''; ?>" href="<?php echo esc_url( $item['permalink'] ); ?>" data-cd-listing-id="<?php echo esc_attr( $item['id'] ); ?>">
				<?php if ( $item['thumbnail'] ) : ?>
					<img src="<?php echo esc_url( $item['thumbnail'] ); ?>" alt="" loading="lazy" />
				<?php endif; ?>
				<div class="cd-listing-card-body">
					<?php if ( $item['featured'] ) : ?>
						<span class="cd-featured-badge"><?php esc_html_e( 'Featured', 'city-directory' ); ?></span>
					<?php endif; ?>
					<h3><?php echo esc_html( $item['title'] ); ?></h3>
					<?php if ( $reviews_enabled ) : ?>
						<?php echo CD_Reviews::stars_html( $item['rating_avg'], $item['rating_count'] ); ?>
					<?php endif; ?>
					<p class="cd-listing-address"><?php echo esc_html( $item['address'] ); ?></p>
					<?php if ( null !== $item['distance_km'] ) : ?>
						<p class="cd-listing-distance"><?php printf( esc_html__( '%s km away', 'city-directory' ), esc_html( $item['distance_km'] ) ); ?></p>
					<?php endif; ?>
				</div>
			</a>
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

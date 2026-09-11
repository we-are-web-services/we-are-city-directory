<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var array $item */
/** @var bool $reviews_enabled */
?>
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

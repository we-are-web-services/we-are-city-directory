<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var array $item */
/** @var array $card Which parts to show (CD_Listing_Card::card_defaults()). */
$excerpt = '';
if ( $card['show_excerpt'] ) {
	$excerpt = $item['excerpt'] ?: get_post_field( 'post_content', $item['id'] );
	$excerpt = wp_trim_words( wp_strip_all_tags( strip_shortcodes( (string) $excerpt ) ), $card['excerpt_length'] );
}
?>
<a class="cd-listing-card<?php echo $item['featured'] ? ' cd-listing-featured' : ''; ?>" href="<?php echo esc_url( $item['permalink'] ); ?>" data-cd-listing-id="<?php echo esc_attr( $item['id'] ); ?>">
	<?php if ( $card['show_image'] && $item['thumbnail'] ) : ?>
		<img src="<?php echo esc_url( $item['thumbnail'] ); ?>" alt="" loading="lazy" />
	<?php endif; ?>
	<div class="cd-listing-card-body">
		<?php if ( $card['show_badges'] && $item['featured'] ) : ?>
			<span class="cd-featured-badge"><?php esc_html_e( 'Featured', 'city-directory' ); ?></span>
		<?php endif; ?>
		<h3><?php echo esc_html( $item['title'] ); ?></h3>
		<?php if ( $card['show_rating'] ) : ?>
			<?php echo CD_Reviews::stars_html( $item['rating_avg'], $item['rating_count'] ); ?>
		<?php endif; ?>
		<?php if ( $card['show_address'] && $item['address'] ) : ?>
			<p class="cd-listing-address"><?php echo esc_html( $item['address'] ); ?></p>
		<?php endif; ?>
		<?php if ( $card['show_distance'] && null !== $item['distance_km'] ) : ?>
			<p class="cd-listing-distance"><?php printf( esc_html__( '%s km away', 'city-directory' ), esc_html( $item['distance_km'] ) ); ?></p>
		<?php endif; ?>
		<?php if ( '' !== $excerpt ) : ?>
			<p class="cd-listing-excerpt"><?php echo esc_html( $excerpt ); ?></p>
		<?php endif; ?>
		<?php if ( '' !== $card['read_more'] ) : ?>
			<span class="cd-listing-read-more"><?php echo esc_html( $card['read_more'] ); ?></span>
		<?php endif; ?>
	</div>
</a>

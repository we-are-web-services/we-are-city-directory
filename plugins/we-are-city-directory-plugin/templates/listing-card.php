<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * One listing card. The title link is stretched over the whole card (its ::after covers it), so
 * the card is still one big link while buttons such as "Show on map" can sit on top of it — a
 * link can't contain another link or a button.
 *
 * @var array $item
 * @var array $card Which parts to show (CD_Listing_Card::card_defaults()).
 */
$excerpt = '';
if ( $card['show_excerpt'] ) {
	$excerpt = $item['excerpt'] ?: get_post_field( 'post_content', $item['id'] );
	$excerpt = wp_trim_words( wp_strip_all_tags( strip_shortcodes( (string) $excerpt ) ), $card['excerpt_length'] );
}
$category = $card['show_category'] ? ( $item['category'] ?? null ) : null;
$classes  = 'cd-listing-card' . ( $item['featured'] ? ' cd-listing-featured' : '' );
?>
<article class="<?php echo esc_attr( $classes ); ?>" data-cd-listing-id="<?php echo esc_attr( $item['id'] ); ?>">
	<?php if ( $card['show_image'] && $item['thumbnail'] ) : ?>
		<img src="<?php echo esc_url( $item['thumbnail'] ); ?>" alt="" loading="lazy" />
	<?php endif; ?>
	<div class="cd-listing-card-body">
		<?php if ( $card['show_badges'] && $item['featured'] ) : ?>
			<span class="cd-featured-badge"><?php esc_html_e( 'Featured', 'city-directory' ); ?></span>
		<?php endif; ?>
		<?php if ( $category ) : ?>
			<span class="cd-card-category"<?php echo $category['color'] ? ' style="--cd-category-color:' . esc_attr( $category['color'] ) . '"' : ''; ?>>
				<?php if ( $category['icon'] ) : ?>
					<span class="dashicons <?php echo esc_attr( $category['icon'] ); ?>" aria-hidden="true"></span>
				<?php endif; ?>
				<?php echo esc_html( $category['name'] ); ?>
			</span>
		<?php endif; ?>
		<h3><a class="cd-listing-card-link" href="<?php echo esc_url( $item['permalink'] ); ?>"><?php echo esc_html( $item['title'] ); ?></a></h3>
		<?php if ( $card['show_rating'] ) : ?>
			<?php echo CD_Reviews::stars_html( $item['rating_avg'], $item['rating_count'] ); ?>
		<?php endif; ?>
		<?php if ( $card['show_address'] && $item['address'] ) : ?>
			<p class="cd-listing-address"><?php echo esc_html( $item['address'] ); ?></p>
		<?php endif; ?>
		<?php if ( $card['show_distance'] && null !== $item['distance_km'] ) : ?>
			<p class="cd-listing-distance"><?php echo esc_html( CD_Units::away_label( $item['distance_km'] ) ); ?></p>
		<?php endif; ?>
		<?php if ( '' !== $excerpt ) : ?>
			<p class="cd-listing-excerpt"><?php echo esc_html( $excerpt ); ?></p>
		<?php endif; ?>
		<?php if ( '' !== $card['read_more'] ) : ?>
			<span class="cd-listing-read-more"><?php echo esc_html( $card['read_more'] ); ?></span>
		<?php endif; ?>
		<?php if ( $card['show_map_link'] && null !== $item['lat'] ) : ?>
			<button type="button" class="cd-card-action cd-show-on-map" data-cd-show-on-map="<?php echo esc_attr( $item['id'] ); ?>"><?php esc_html_e( 'Show on map', 'city-directory' ); ?></button>
		<?php endif; ?>
	</div>
</article>

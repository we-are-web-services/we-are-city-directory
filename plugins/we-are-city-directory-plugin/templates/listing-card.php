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
$badges   = $card['show_badges'] ? CD_Badge_Display::card_html( CD_Badges::for_listing( $item['id'] ) ) : array( 'inline' => '', 'overlay' => '' );
$favourite = ! empty( $card['show_favourite'] ) ? CD_Favourites::button_html( $item['id'], $item['post_type'] ?? '', 'cd-favourite-card' ) : '';
$classes  = 'cd-listing-card' . ( $item['featured'] ? ' cd-listing-featured' : '' );
?>
<article class="<?php echo esc_attr( $classes ); ?>" data-cd-listing-id="<?php echo esc_attr( $item['id'] ); ?>">
	<?php if ( $card['show_image'] && $item['thumbnail'] ) : ?>
		<div class="cd-card-media">
			<img src="<?php echo esc_url( $item['thumbnail'] ); ?>" alt="" loading="lazy" />
			<?php echo $badges['overlay']; // phpcs:ignore -- escaped in CD_Badge_Display. ?>
			<?php echo $favourite; // phpcs:ignore -- escaped in CD_Favourites. ?>
		</div>
	<?php else : ?>
		<?php echo $badges['overlay']; // phpcs:ignore -- escaped in CD_Badge_Display. ?>
		<?php echo $favourite; // phpcs:ignore -- escaped in CD_Favourites. ?>
	<?php endif; ?>
	<div class="cd-listing-card-body">
		<?php echo $badges['inline']; // phpcs:ignore -- escaped in CD_Badge_Display. ?>
		<?php if ( $category ) : ?>
			<span class="cd-card-category"<?php echo $category['color'] ? ' style="--cd-category-color:' . esc_attr( $category['color'] ) . '"' : ''; ?>>
				<?php if ( $category['icon'] ) : ?>
					<?php echo CD_Icons::html( $category['icon'] ); // phpcs:ignore -- escaped in CD_Icons. ?>
				<?php endif; ?>
				<?php echo esc_html( $category['name'] ); ?>
			</span>
		<?php endif; ?>
		<h3><a class="cd-listing-card-link" href="<?php echo esc_url( $item['permalink'] ); ?>"><?php echo esc_html( $item['title'] ); ?></a></h3>
		<?php if ( $card['show_rating'] && CD_Reviews::ratings_on( $item['post_type'] ?? '' ) ) : ?>
			<?php echo CD_Reviews::stars_html( $item['rating_avg'], $item['rating_count'] ); ?>
		<?php endif; ?>
		<?php if ( ! empty( $item['event_when'] ) ) : ?>
			<p class="cd-card-event-when"><?php echo CD_Icons::html( 'fa-regular fa-calendar', 'cd-card-event-icon' ); // phpcs:ignore -- escaped in CD_Icons. ?><span><?php echo esc_html( $item['event_when'] ); ?></span></p>
		<?php endif; ?>
		<?php if ( $card['show_hours'] && ! empty( $item['hours_status'] ) ) : ?>
			<p class="cd-hours-status cd-hours-<?php echo esc_attr( str_replace( '_', '-', $item['hours_status']['state'] ) ); ?>"><?php echo esc_html( $item['hours_status']['label'] ); ?></p>
		<?php endif; ?>
		<?php if ( $card['show_address'] && $item['address'] ) : ?>
			<p class="cd-listing-address"><?php echo esc_html( $item['address'] ); ?></p>
		<?php endif; ?>
		<?php if ( $card['show_distance'] && null !== $item['distance_km'] ) : ?>
			<p class="cd-listing-distance"><?php echo esc_html( CD_Units::away_label( $item['distance_km'] ) ); ?></p>
		<?php endif; ?>
		<?php if ( ! empty( $item['card_fields'] ) ) : ?>
			<ul class="cd-card-fields">
				<?php foreach ( $item['card_fields'] as $cd_field ) : ?>
					<li class="cd-card-field cd-card-field-<?php echo esc_attr( $cd_field['key'] ); ?>">
						<?php if ( $cd_field['icon'] ) : ?>
							<?php echo CD_Icons::html( $cd_field['icon'] ); // phpcs:ignore -- escaped in CD_Icons. ?>
							<span class="screen-reader-text"><?php echo esc_html( $cd_field['label'] ); ?>:</span>
						<?php else : ?>
							<span class="cd-card-field-label"><?php echo esc_html( $cd_field['label'] ); ?>:</span>
						<?php endif; ?>
						<?php echo $cd_field['html']; // phpcs:ignore -- run through CD_Custom_Fields::kses_display(). ?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
		<?php if ( '' !== $excerpt ) : ?>
			<p class="cd-listing-excerpt"><?php echo esc_html( $excerpt ); ?></p>
		<?php endif; ?>
		<?php if ( '' !== $card['read_more'] ) : ?>
			<span class="cd-listing-read-more"><?php echo esc_html( $card['read_more'] ); ?></span>
		<?php endif; ?>
		<?php $directions = $card['show_directions'] ? CD_Listing_Card::directions_url( $item['lat'], $item['lng'] ) : ''; ?>
		<?php if ( $directions ) : ?>
			<a class="cd-card-action cd-directions-link" href="<?php echo esc_url( $directions ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Directions', 'city-directory' ); ?></a>
		<?php endif; ?>
		<?php if ( $card['show_map_link'] && null !== $item['lat'] ) : ?>
			<button type="button" class="cd-card-action cd-show-on-map" data-cd-show-on-map="<?php echo esc_attr( $item['id'] ); ?>"><?php esc_html_e( 'Show on map', 'city-directory' ); ?></button>
		<?php endif; ?>
	</div>
</article>

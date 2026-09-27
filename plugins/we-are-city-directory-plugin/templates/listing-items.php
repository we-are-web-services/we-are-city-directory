<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * The cards themselves, laid out as a grid, a list or a carousel. Shared by the listings display
 * and the Featured Spotlight.
 *
 * @var array $items   Card items (CD_Search::hydrate_row() / CD_Listing_Card::item_from_post()).
 * @var array $display CD_Listing_Display::display_vars().
 */
$carousel = $display['carousel'];
$data     = array(
	'data-cd-view-target'  => '',
	'data-cd-initial-view' => $display['initial_view'],
	'data-cd-view-choices' => implode( ',', array_keys( $display['buttons'] ) ),
);
if ( $carousel ) {
	$data = array(
		'data-cd-carousel' => '',
		'data-cd-autoplay' => (string) $carousel['autoplay'],
	);
}
?>
<?php if ( $carousel ) : ?>
<div class="cd-carousel<?php echo $carousel['arrows'] ? ' cd-carousel-has-arrows' : ''; ?>">
<?php endif; ?>
	<div class="<?php echo esc_attr( $display['classes'] ); ?>"<?php echo $display['style'] ? ' style="' . esc_attr( $display['style'] ) . '"' : ''; ?><?php foreach ( $data as $attr => $value ) { printf( ' %s="%s"', esc_attr( $attr ), esc_attr( $value ) ); } ?><?php echo $carousel ? ' tabindex="0" role="region" aria-roledescription="carousel" aria-label="' . esc_attr__( 'Listings', 'city-directory' ) . '"' : ''; ?>>
		<?php foreach ( $items as $item ) : ?>
			<?php echo CD_Listing_Card::render_item( $item, $display['card'] ); // phpcs:ignore -- escaped in the card template. ?>
		<?php endforeach; ?>
	</div>
<?php if ( $carousel ) : ?>
	<?php if ( $carousel['arrows'] ) : ?>
		<button type="button" class="cd-carousel-arrow cd-carousel-prev" data-cd-carousel-prev aria-label="<?php esc_attr_e( 'Previous', 'city-directory' ); ?>">&#8249;</button>
		<button type="button" class="cd-carousel-arrow cd-carousel-next" data-cd-carousel-next aria-label="<?php esc_attr_e( 'Next', 'city-directory' ); ?>">&#8250;</button>
	<?php endif; ?>
	<?php if ( $carousel['dots'] ) : ?>
		<div class="cd-carousel-dots" data-cd-carousel-dots></div>
	<?php endif; ?>
</div>
<?php endif; ?>

<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * [cd_listings], the Listings block/Divi module, and archive pages (CD_Listing_Display).
 *
 * @var array  $result       CD_Search::query() result.
 * @var array  $display      CD_Listing_Display::display_vars().
 * @var array  $paging       current, per_page, total, pages.
 * @var string $post_type
 * @var string $view_all_url
 * @var array  $sort_options CD_Sorting::usable_options() for $post_type.
 * @var string $current_sort
 */
$s          = $display['settings'];
$items      = $result['items'];
$show_bar   = 'yes' === $s['results_bar'];
$page_links = '';
if ( $paging['pages'] > 1 ) {
	$page_links = paginate_links(
		array(
			'total'   => $paging['pages'],
			'current' => $paging['current'],
		)
	);
}
$position = $s['pagination_position'];
?>
<div class="cd-listings-wrap<?php echo 'yes' === $s['show_map'] ? '' : ' cd-listings-no-map'; ?>" data-cd-listings>
	<?php if ( '' !== trim( (string) $s['heading'] ) ) : ?>
		<h2 class="wp-block-heading has-text-align-center cd-listings-heading"><?php echo esc_html( $s['heading'] ); ?></h2>
	<?php endif; ?>
	<?php if ( 'yes' === $s['show_map'] ) : ?>
		<div class="cd-map" id="cd-map" data-listings="<?php echo esc_attr( wp_json_encode( $items ) ); ?>"<?php echo '' !== $s['map_height'] ? ' style="height:' . (int) $s['map_height'] . 'px"' : ''; ?>></div>
	<?php endif; ?>

	<div class="cd-listings-main">

	<?php if ( $items && ( $show_bar || $display['buttons'] ) ) : ?>
		<div class="cd-results-bar">
			<?php if ( $show_bar && 'yes' === $s['results_count'] ) : ?>
				<p class="cd-results-count">
					<?php
					$first = ( $paging['current'] - 1 ) * $paging['per_page'] + 1;
					$last  = $first + count( $items ) - 1;
					/* translators: 1: first result number, 2: last result number, 3: total results */
					printf( esc_html__( 'Showing %1$s–%2$s of %3$s', 'city-directory' ), esc_html( number_format_i18n( $first ) ), esc_html( number_format_i18n( $last ) ), esc_html( number_format_i18n( $paging['total'] ) ) );
					?>
				</p>
			<?php endif; ?>

			<?php if ( $show_bar && 'yes' === $s['results_sort'] && count( $sort_options ) > 1 ) : ?>
				<form class="cd-results-sort" method="get">
					<?php
					// Keep the rest of the current search (keyword, location, filters) when re-sorting.
					foreach ( $_GET as $key => $value ) {
						// A new sort starts again from page 1.
						if ( in_array( $key, array( 'cd_orderby', 'paged' ), true ) || is_array( $value ) ) {
							continue;
						}
						printf( '<input type="hidden" name="%s" value="%s" />', esc_attr( sanitize_key( $key ) ), esc_attr( wp_unslash( $value ) ) );
					}
					?>
					<label>
						<span><?php esc_html_e( 'Sort by', 'city-directory' ); ?></span>
						<select name="cd_orderby" onchange="this.form.submit()">
							<?php CD_Listing_Display::sort_option_tags( $post_type, $current_sort, ! empty( $result['has_location'] ) ); ?>
						</select>
					</label>
					<noscript><button type="submit"><?php esc_html_e( 'Sort', 'city-directory' ); ?></button></noscript>
				</form>
			<?php endif; ?>

			<?php if ( $display['buttons'] ) : ?>
				<div class="cd-view-toggle" role="group" aria-label="<?php esc_attr_e( 'Choose a layout', 'city-directory' ); ?>">
					<?php foreach ( $display['buttons'] as $view => $label ) : ?>
						<button type="button" class="cd-view-toggle-btn" data-cd-view="<?php echo esc_attr( $view ); ?>"><?php echo esc_html( $label ); ?></button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<?php if ( $page_links && in_array( $position, array( 'top', 'both' ), true ) ) : ?>
		<nav class="cd-pagination cd-pagination-top"><?php echo $page_links; // phpcs:ignore -- paginate_links() output. ?></nav>
	<?php endif; ?>

	<?php if ( ! $items ) : ?>
		<p class="cd-no-results"><?php esc_html_e( 'No listings found. Try widening your search radius.', 'city-directory' ); ?></p>
	<?php else : ?>
		<?php include CD_PLUGIN_DIR . 'templates/listing-items.php'; ?>
	<?php endif; ?>

	<?php if ( $page_links && in_array( $position, array( 'bottom', 'both' ), true ) ) : ?>
		<nav class="cd-pagination"><?php echo $page_links; // phpcs:ignore -- paginate_links() output. ?></nav>
	<?php endif; ?>

	<?php if ( $view_all_url ) : ?>
		<p class="cd-view-all"><a href="<?php echo esc_url( $view_all_url ); ?>"><?php echo esc_html( $s['view_all_text'] ); ?></a></p>
	<?php endif; ?>
	</div>
</div>

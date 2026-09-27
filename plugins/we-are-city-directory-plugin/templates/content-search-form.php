<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @var string $post_type
 * @var array  $s CD_Listing_Display::normalize( …, 'search' ).
 */
$categories        = 'yes' === $s['show_category'] ? get_terms( array( 'taxonomy' => CD_Directory_Types::category_tax( $post_type ), 'hide_empty' => false ) ) : array();
$searchable_fields = 'yes' === $s['show_fields'] ? array_filter(
	CD_Custom_Fields::for_type( $post_type ),
	static fn( $f ) => ! empty( $f['is_searchable'] ) && in_array( $f['field_type'], CD_Custom_Fields::SEARCHABLE_TYPES, true )
) : array();
$radius = isset( $_GET['cd_radius'] ) ? (int) $_GET['cd_radius'] : ( '' !== $s['radius'] ? max( 1, (int) $s['radius'] ) : CD_Units::default_radius() );
$radius_choices = CD_Units::radius_choices();
if ( ! in_array( $radius, $radius_choices, true ) ) {
	$radius_choices[] = $radius;
	sort( $radius_choices );
}
?>
<form class="cd-search-form" method="get">
	<input type="hidden" name="cd_post_type" value="<?php echo esc_attr( $post_type ); ?>" />
	<?php if ( 'yes' === $s['show_keyword'] ) : ?>
		<input type="text" name="cd_keyword" placeholder="<?php echo esc_attr( $s['keyword_placeholder'] ); ?>" aria-label="<?php echo esc_attr( $s['keyword_placeholder'] ?: __( 'Keyword', 'city-directory' ) ); ?>"
			value="<?php echo esc_attr( wp_unslash( $_GET['cd_keyword'] ?? '' ) ); ?>" />
	<?php endif; ?>

	<?php if ( 'yes' === $s['show_category'] && ! is_wp_error( $categories ) ) : ?>
		<select name="cd_category" aria-label="<?php esc_attr_e( 'Category', 'city-directory' ); ?>">
			<option value=""><?php esc_html_e( 'All Categories', 'city-directory' ); ?></option>
			<?php foreach ( $categories as $term ) : ?>
				<option value="<?php echo esc_attr( $term->slug ); ?>" <?php selected( $_GET['cd_category'] ?? '', $term->slug ); ?>>
					<?php echo esc_html( $term->name ); ?>
				</option>
			<?php endforeach; ?>
		</select>
	<?php endif; ?>

	<?php foreach ( $searchable_fields as $field ) : ?>
		<span class="cd-search-field">
			<label for="cd_field_<?php echo esc_attr( $field['field_key'] ); ?>"><?php echo esc_html( $field['label'] ); ?></label>
			<?php CD_Custom_Fields::render_field_input( $field, wp_unslash( $_GET[ 'cd_field_' . $field['field_key'] ] ?? '' ) ); ?>
		</span>
	<?php endforeach; ?>

	<?php if ( 'yes' === $s['show_near'] ) : ?>
		<input type="text" class="cd-location-input" placeholder="<?php echo esc_attr( $s['near_placeholder'] ); ?>" aria-label="<?php echo esc_attr( $s['near_placeholder'] ?: __( 'Location', 'city-directory' ) ); ?>" />
		<input type="hidden" name="cd_lat" class="cd-lat-input" value="<?php echo esc_attr( $_GET['cd_lat'] ?? '' ); ?>" />
		<input type="hidden" name="cd_lng" class="cd-lng-input" value="<?php echo esc_attr( $_GET['cd_lng'] ?? '' ); ?>" />

		<?php if ( 'yes' === $s['show_radius'] ) : ?>
			<select name="cd_radius" aria-label="<?php esc_attr_e( 'Search radius', 'city-directory' ); ?>">
				<?php foreach ( $radius_choices as $choice ) : ?>
					<option value="<?php echo esc_attr( $choice ); ?>" <?php selected( $radius, $choice ); ?>>
						<?php echo esc_html( CD_Units::radius_label( $choice ) ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		<?php else : ?>
			<input type="hidden" name="cd_radius" value="<?php echo esc_attr( $radius ); ?>" />
		<?php endif; ?>
	<?php endif; ?>

	<?php if ( 'yes' === $s['show_open_now'] ) : ?>
		<label class="cd-open-now-filter"><input type="checkbox" name="cd_open_now" value="1" <?php checked( ! empty( $_GET['cd_open_now'] ) ); ?> /> <?php esc_html_e( 'Open now', 'city-directory' ); ?></label>
	<?php endif; ?>

	<?php if ( 'yes' === $s['show_sort'] ) : ?>
		<select name="cd_orderby" aria-label="<?php esc_attr_e( 'Sort by', 'city-directory' ); ?>">
			<?php CD_Listing_Display::sort_option_tags( $post_type, sanitize_key( wp_unslash( $_GET['cd_orderby'] ?? '' ) ) ); ?>
		</select>
	<?php endif; ?>

	<?php if ( 'yes' === $s['show_near'] && 'yes' === $s['show_my_location'] ) : ?>
		<button type="button" class="cd-use-location"><?php esc_html_e( 'Use My Location', 'city-directory' ); ?></button>
	<?php endif; ?>
	<button type="submit"><?php echo esc_html( $s['button_text'] ?: __( 'Search', 'city-directory' ) ); ?></button>
</form>

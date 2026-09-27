<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * [cd_map] (CD_Widgets::render_map()).
 *
 * @var array $s                Settings.
 * @var array $items            Marker items.
 * @var array $types            Post types on this map.
 * @var array $type_labels      post_type => plural name.
 * @var array $category_choices slug => name, for the category filter.
 * @var array $options          zoom, scrollwheel, cluster.
 */
$counts = array_count_values( wp_list_pluck( $items, 'post_type' ) );
?>
<div class="cd-map-block<?php echo 'yes' === $s['sticky'] ? ' cd-map-sticky' : ''; ?>" data-cd-map-block>
	<?php if ( ( 'yes' === $s['type_toggles'] && count( $types ) > 1 ) || ( 'yes' === $s['category_filter'] && $category_choices ) ) : ?>
		<div class="cd-map-filters">
			<?php if ( 'yes' === $s['type_toggles'] && count( $types ) > 1 ) : ?>
				<fieldset class="cd-map-type-toggles">
					<legend class="screen-reader-text"><?php esc_html_e( 'Show on the map', 'city-directory' ); ?></legend>
					<?php foreach ( $types as $post_type ) : ?>
						<label class="cd-map-type-toggle">
							<input type="checkbox" value="<?php echo esc_attr( $post_type ); ?>" data-cd-map-type checked />
							<?php echo esc_html( $type_labels[ $post_type ] ); ?>
							<span class="cd-map-type-count">(<?php echo esc_html( number_format_i18n( $counts[ $post_type ] ?? 0 ) ); ?>)</span>
						</label>
					<?php endforeach; ?>
				</fieldset>
			<?php endif; ?>
			<?php if ( 'yes' === $s['category_filter'] && $category_choices ) : ?>
				<label class="cd-map-category-filter">
					<span class="screen-reader-text"><?php esc_html_e( 'Category', 'city-directory' ); ?></span>
					<select data-cd-map-category>
						<option value=""><?php esc_html_e( 'All categories', 'city-directory' ); ?></option>
						<?php foreach ( $category_choices as $slug => $name ) : ?>
							<option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $name ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			<?php endif; ?>
		</div>
	<?php endif; ?>
	<div class="cd-map cd-map-standalone" data-listings="<?php echo esc_attr( wp_json_encode( $items ) ); ?>" data-cd-map-options="<?php echo esc_attr( wp_json_encode( $options ) ); ?>" style="height:<?php echo (int) ( $s['height'] ?: 450 ); ?>px"></div>
</div>

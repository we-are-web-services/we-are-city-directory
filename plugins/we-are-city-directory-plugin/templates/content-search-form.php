<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** @var string $post_type */
$categories        = get_terms( array( 'taxonomy' => CD_Directory_Types::category_tax( $post_type ), 'hide_empty' => false ) );
$searchable_fields = array_filter(
	CD_Custom_Fields::for_type( $post_type ),
	static fn( $f ) => ! empty( $f['is_searchable'] ) && in_array( $f['field_type'], CD_Custom_Fields::SEARCHABLE_TYPES, true )
);
?>
<form class="cd-search-form" method="get">
	<input type="hidden" name="cd_post_type" value="<?php echo esc_attr( $post_type ); ?>" />
	<input type="text" name="cd_keyword" placeholder="<?php esc_attr_e( 'Search listings…', 'city-directory' ); ?>"
		value="<?php echo esc_attr( $_GET['cd_keyword'] ?? '' ); ?>" />

	<select name="cd_category">
		<option value=""><?php esc_html_e( 'All Categories', 'city-directory' ); ?></option>
		<?php foreach ( $categories as $term ) : ?>
			<option value="<?php echo esc_attr( $term->slug ); ?>" <?php selected( $_GET['cd_category'] ?? '', $term->slug ); ?>>
				<?php echo esc_html( $term->name ); ?>
			</option>
		<?php endforeach; ?>
	</select>

	<?php foreach ( $searchable_fields as $field ) : ?>
		<span class="cd-search-field">
			<label for="cd_field_<?php echo esc_attr( $field['field_key'] ); ?>"><?php echo esc_html( $field['label'] ); ?></label>
			<?php CD_Custom_Fields::render_field_input( $field, wp_unslash( $_GET[ 'cd_field_' . $field['field_key'] ] ?? '' ) ); ?>
		</span>
	<?php endforeach; ?>

	<input type="text" class="cd-location-input" placeholder="<?php esc_attr_e( 'City, address, or ZIP', 'city-directory' ); ?>" />
	<input type="hidden" name="cd_lat" class="cd-lat-input" value="<?php echo esc_attr( $_GET['cd_lat'] ?? '' ); ?>" />
	<input type="hidden" name="cd_lng" class="cd-lng-input" value="<?php echo esc_attr( $_GET['cd_lng'] ?? '' ); ?>" />

	<select name="cd_radius">
		<?php foreach ( array( 5, 10, 25, 50, 100 ) as $km ) : ?>
			<option value="<?php echo esc_attr( $km ); ?>" <?php selected( (int) ( $_GET['cd_radius'] ?? get_option( 'cd_default_search_radius_km', 25 ) ), $km ); ?>>
				<?php printf( esc_html__( 'Within %d km', 'city-directory' ), $km ); ?>
			</option>
		<?php endforeach; ?>
	</select>

	<select name="cd_orderby">
		<?php
		$sort_options = array(
			''       => __( 'Newest', 'city-directory' ),
			'title'  => __( 'Name (A-Z)', 'city-directory' ),
			'random' => __( 'Random', 'city-directory' ),
		);
		if ( CD_Reviews::enabled() ) {
			$sort_options['rating'] = __( 'Highest Rated', 'city-directory' );
		}
		foreach ( $sort_options as $value => $label ) :
			?>
			<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $_GET['cd_orderby'] ?? '', $value ); ?>>
				<?php echo esc_html( $label ); ?>
			</option>
		<?php endforeach; ?>
	</select>

	<button type="button" class="cd-use-location"><?php esc_html_e( 'Use My Location', 'city-directory' ); ?></button>
	<button type="submit"><?php esc_html_e( 'Search', 'city-directory' ); ?></button>
</form>

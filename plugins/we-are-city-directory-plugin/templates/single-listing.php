<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();
	$post_type     = get_post_type();
	$details       = CD_DB::get_details( get_the_ID(), $post_type );
	$custom_fields = CD_Custom_Fields::for_listing( get_the_ID() );
	?>
	<article <?php post_class( 'cd-single-listing' ); ?>>
		<header class="cd-listing-header">
			<?php $cd_badges = CD_Badges::for_listing( get_the_ID() ); ?>
			<?php echo CD_Badge_Display::page_html( $cd_badges, 'above_title' ); // phpcs:ignore -- escaped in CD_Badge_Display. ?>
			<h1><?php the_title(); ?></h1>
			<?php echo CD_Favourites::button_html( get_the_ID(), get_post_type(), 'cd-favourite-single' ); // phpcs:ignore -- escaped in CD_Favourites. ?>
			<?php echo CD_Badge_Display::page_html( $cd_badges, 'below_title' ); // phpcs:ignore -- escaped in CD_Badge_Display. ?>
			<?php if ( CD_Reviews::ratings_on( $post_type ) ) : ?>
				<?php echo CD_Reviews::stars_html( $details['rating_avg'], $details['rating_count'] ); ?>
			<?php endif; ?>
			<?php echo get_the_term_list( get_the_ID(), CD_Directory_Types::category_tax( $post_type ), '<div class="cd-listing-categories">', ', ', '</div>' ); ?>
		</header>

		<?php if ( CD_Hours::is_temporarily_closed( $details ) ) : ?>
			<p class="cd-notice cd-temporarily-closed-notice" role="status"><?php esc_html_e( 'This listing is temporarily closed.', 'city-directory' ); ?></p>
		<?php endif; ?>

		<?php
		// Photos in the type's chosen style (Phase 51): the slider includes the main photo; the
		// grid keeps the main photo on its own above the thumbnails. A listing without a main
		// photo shows its type's default image.
		$cd_page_settings = CD_Listing_Page::settings( $post_type );
		$cd_gallery_html  = CD_Listing_Page::gallery_html( get_post() );
		?>
		<?php if ( 'slider' === $cd_page_settings['gallery_style'] && $cd_gallery_html ) : ?>
			<?php echo $cd_gallery_html; // phpcs:ignore -- escaped in CD_Listing_Page. ?>
		<?php else : ?>
			<?php $cd_main_image = CD_Listing_Page::main_image_html( get_post(), 'large' ); ?>
			<?php if ( $cd_main_image ) : ?>
				<div class="cd-listing-thumbnail"><?php echo $cd_main_image; // phpcs:ignore -- WordPress image markup. ?></div>
			<?php endif; ?>
			<?php echo $cd_gallery_html; // phpcs:ignore -- escaped in CD_Listing_Page. ?>
		<?php endif; ?>

		<div class="cd-listing-layout">
			<div class="cd-listing-content">
				<?php the_content(); ?>
			</div>

			<aside class="cd-listing-sidebar">
				<?php if ( CD_Events::type_supports_events( $post_type ) && CD_Events::format_event_details( $details ) ) : ?>
					<p class="cd-event-details"><?php echo esc_html( CD_Events::format_event_details( $details ) ); ?></p>
				<?php endif; ?>

				<?php if ( $details['lat'] && $details['lng'] && ! CD_DB::is_private_address( $details ) ) : ?>
					<p class="cd-get-directions"><a class="cd-button" href="<?php echo esc_url( CD_Listing_Card::directions_url( $details['lat'], $details['lng'] ) ); ?>" target="_blank" rel="noopener"><span class="dashicons dashicons-location" aria-hidden="true"></span> <?php esc_html_e( 'Get Directions', 'city-directory' ); ?></a></p>
					<div class="cd-map cd-single-map" id="cd-map"
						data-listings="<?php echo esc_attr( wp_json_encode( array( array( 'id' => get_the_ID(), 'title' => get_the_title(), 'lat' => (float) $details['lat'], 'lng' => (float) $details['lng'], 'permalink' => get_permalink() ) ) ) ); ?>"></div>
				<?php endif; ?>

				<div class="cd-listing-meta">
					<?php if ( CD_DB::is_private_address( $details ) ) : ?>
						<?php if ( CD_DB::public_area_line( $details ) ) : ?>
							<p class="cd-meta-address cd-meta-address-private"><?php echo esc_html( CD_DB::public_area_line( $details ) ); ?></p>
						<?php endif; ?>
					<?php elseif ( $details['address_line1'] ) : ?>
						<p class="cd-meta-address"><?php echo esc_html( trim( "{$details['address_line1']} {$details['address_line2']}, {$details['city']} {$details['region']} {$details['postal_code']}" ) ); ?></p>
					<?php endif; ?>
					<?php // Weekly Hours are rendered separately below, as a table. ?>
					<?php echo CD_Custom_Fields::render_values( $custom_fields, $details, false, array(), true ); // phpcs:ignore -- escaped inside render_values(). ?>
				</div>

				<?php $cd_hours_status = CD_Hours::status( $details, $post_type ); ?>
				<?php if ( $cd_hours_status ) : ?>
					<p class="cd-hours-status cd-hours-<?php echo esc_attr( str_replace( '_', '-', $cd_hours_status['state'] ) ); ?>"><?php echo esc_html( $cd_hours_status['label'] ); ?></p>
				<?php endif; ?>
				<?php
				// A temporarily closed listing hides its regular hours (Phase 47).
				if ( ! CD_Hours::is_temporarily_closed( $details ) ) {
					foreach ( $custom_fields as $field ) {
						if ( 'hours' === $field['field_type'] ) {
							echo CD_Custom_Fields::display_value( $field, $details[ $field['field_key'] ] ?? '' ); // phpcs:ignore -- already escaped inside display_value().
						}
					}
				}
				?>

				<?php echo CD_Claims::render_claim_box( get_post() ); // phpcs:ignore -- already escaped internally. ?>
				<?php echo CD_Contact::render_box( get_post() ); // phpcs:ignore -- already escaped internally. ?>
				<?php echo CD_Reports::render_box( get_post() ); // phpcs:ignore -- already escaped internally. ?>
			</aside>
		</div>

		<?php echo CD_Listing_Links::render_linked_section( get_the_ID() ); // phpcs:ignore -- already escaped internally. ?>

		<?php echo CD_Listing_Updates::render_section( get_the_ID() ); // phpcs:ignore -- already escaped internally. ?>

		<?php if ( CD_Reviews::reviews_on( $post_type ) && ( comments_open() || get_comments_number() ) ) : ?>
			<?php comments_template(); ?>
		<?php endif; ?>

		<?php if ( 'yes' === $cd_page_settings['next_prev'] ) : ?>
			<?php echo CD_Listing_Page::next_prev_html( get_post() ); // phpcs:ignore -- escaped in CD_Listing_Page. ?>
		<?php endif; ?>
	</article>
	<?php
endwhile;

get_footer();

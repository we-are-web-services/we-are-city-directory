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
			<?php echo CD_Badge_Display::page_html( $cd_badges, 'below_title' ); // phpcs:ignore -- escaped in CD_Badge_Display. ?>
			<?php if ( CD_Reviews::ratings_on( $post_type ) ) : ?>
				<?php echo CD_Reviews::stars_html( $details['rating_avg'], $details['rating_count'] ); ?>
			<?php endif; ?>
			<?php echo get_the_term_list( get_the_ID(), CD_Directory_Types::category_tax( $post_type ), '<div class="cd-listing-categories">', ', ', '</div>' ); ?>
		</header>

		<?php if ( CD_Hours::is_temporarily_closed( $details ) ) : ?>
			<p class="cd-notice cd-temporarily-closed-notice" role="status"><?php esc_html_e( 'This listing is temporarily closed.', 'city-directory' ); ?></p>
		<?php endif; ?>

		<?php if ( has_post_thumbnail() ) : ?>
			<div class="cd-listing-thumbnail"><?php the_post_thumbnail( 'large' ); ?></div>
		<?php endif; ?>

		<?php $cd_gallery_ids = CD_Gallery::display_ids( get_the_ID() ); ?>
		<?php if ( $cd_gallery_ids ) : ?>
			<div class="cd-listing-gallery" data-cd-gallery>
				<?php foreach ( $cd_gallery_ids as $cd_gallery_attachment_id ) : ?>
					<a href="<?php echo esc_url( wp_get_attachment_image_url( $cd_gallery_attachment_id, 'large' ) ); ?>" class="cd-gallery-item" data-cd-gallery-link>
						<?php echo wp_get_attachment_image( $cd_gallery_attachment_id, 'thumbnail' ); ?>
					</a>
				<?php endforeach; ?>
			</div>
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

		<?php if ( CD_Reviews::reviews_on( $post_type ) && ( comments_open() || get_comments_number() ) ) : ?>
			<?php comments_template(); ?>
		<?php endif; ?>
	</article>
	<?php
endwhile;

get_footer();

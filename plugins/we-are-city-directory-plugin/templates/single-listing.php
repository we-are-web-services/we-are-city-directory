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
	<?php
	// Phase 82: the listing's photo runs the full width of the page with the favourite button in its
	// bottom-right corner and (Phase 86) the title over it; then one row of badges and category pills, and the contact details as tiles. A listing
	// with no photo at all keeps the favourite button beside its title.
	$cd_hero = CD_Listing_Page::hero_html( get_post() );
	?>
	<article <?php post_class( 'cd-single-listing' . ( $cd_hero ? ' cd-has-hero' : '' ) ); ?>>
		<?php echo $cd_hero; // phpcs:ignore -- escaped in CD_Listing_Page. ?>
		<div class="cd-listing-body">
		<header class="cd-listing-header">
			<?php $cd_badges = CD_Badges::for_listing( get_the_ID() ); ?>
			<?php echo CD_Badge_Display::page_html( $cd_badges, 'above_title' ); // phpcs:ignore -- escaped in CD_Badge_Display. ?>
			<?php if ( ! $cd_hero ) : ?>
				<h1><?php the_title(); ?></h1>
			<?php endif; ?>
			<?php if ( ! $cd_hero ) : ?>
				<?php echo CD_Favourites::button_html( get_the_ID(), get_post_type(), 'cd-favourite-single' ); // phpcs:ignore -- escaped in CD_Favourites. ?>
			<?php endif; ?>
			<?php echo CD_Badge_Display::page_html( $cd_badges, 'below_title' ); // phpcs:ignore -- escaped in CD_Badge_Display. ?>
			<?php if ( CD_Reviews::ratings_on( $post_type ) ) : ?>
				<?php echo CD_Reviews::stars_html( $details['rating_avg'], $details['rating_count'] ); ?>
			<?php endif; ?>
			<?php echo CD_Listing_Page::category_pills_html( get_post() ); // phpcs:ignore -- escaped in CD_Listing_Page. ?>
		</header>

		<?php echo CD_Listing_Page::info_tiles_html( get_post(), $details, $custom_fields ); // phpcs:ignore -- escaped in CD_Listing_Page. ?>

		<?php if ( CD_Hours::is_temporarily_closed( $details ) ) : ?>
			<p class="cd-notice cd-temporarily-closed-notice" role="status"><?php esc_html_e( 'This listing is temporarily closed.', 'city-directory' ); ?></p>
		<?php endif; ?>

		<?php
		// Photos in the type's chosen style (Phase 51): the slider includes the main photo; the
		// grid keeps the main photo on its own above the thumbnails. With the full-width header
		// photo (Phase 82) the main photo is already shown, so only the other photos follow.
		$cd_page_settings = CD_Listing_Page::settings( $post_type );
		$cd_gallery_html  = CD_Listing_Page::gallery_html( get_post(), false, (bool) $cd_hero );
		?>
		<?php if ( ! $cd_hero && 'slider' !== $cd_page_settings['gallery_style'] ) : ?>
			<?php $cd_main_image = CD_Listing_Page::main_image_html( get_post(), 'large' ); ?>
			<?php if ( $cd_main_image ) : ?>
				<div class="cd-listing-thumbnail"><?php echo $cd_main_image; // phpcs:ignore -- WordPress image markup. ?></div>
			<?php endif; ?>
		<?php endif; ?>
		<div class="cd-listing-layout">
			<div class="cd-listing-content">
				<?php the_content(); ?>
				<?php // The description comes first, then the photos (David, 2026-11-29). ?>
				<?php echo $cd_gallery_html; // phpcs:ignore -- escaped in CD_Listing_Page. ?>
			</div>

			<aside class="cd-listing-sidebar">
				<?php // An event's date and time are the first info tile under the photo (Phase 95). ?>

				<?php if ( $details['lat'] && $details['lng'] && ! CD_DB::is_private_address( $details ) ) : ?>
					<p class="cd-get-directions"><a class="cd-button" href="<?php echo esc_url( CD_Listing_Card::directions_url( $details['lat'], $details['lng'] ) ); ?>" target="_blank" rel="noopener"><span class="dashicons dashicons-location" aria-hidden="true"></span> <?php esc_html_e( 'Get Directions', 'city-directory' ); ?></a></p>
					<div class="cd-map cd-single-map" id="cd-map"
						data-listings="<?php echo esc_attr( wp_json_encode( array( array( 'id' => get_the_ID(), 'title' => get_the_title(), 'lat' => (float) $details['lat'], 'lng' => (float) $details['lng'], 'permalink' => get_permalink() ) ) ) ); ?>"></div>
				<?php endif; ?>

				<?php echo CD_Listing_Page::address_html( $details ); // phpcs:ignore -- escaped in CD_Listing_Page. ?>

				<div class="cd-listing-meta">
					<?php // The short fields (phone, email, website...) are the tiles under the photo and the address is under the map; text areas, video and images stay here. Weekly Hours are rendered separately below, as a table. ?>
					<?php echo CD_Custom_Fields::render_values( $custom_fields, $details, false, array(), true, 'block' ); // phpcs:ignore -- escaped inside render_values(). ?>
				</div>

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

		<?php echo CD_Listing_Stats::render_box( get_post() ); // phpcs:ignore -- already escaped internally. ?>

		<?php echo CD_Facebook_Box::render_box( get_post() ); // phpcs:ignore -- already escaped internally. ?>

		<?php echo CD_Listing_Updates::render_section( get_the_ID() ); // phpcs:ignore -- already escaped internally. ?>

		<?php if ( CD_Reviews::reviews_on( $post_type ) && ( comments_open() || get_comments_number() ) ) : ?>
			<?php comments_template(); ?>
		<?php endif; ?>

		<?php if ( 'yes' === $cd_page_settings['next_prev'] ) : ?>
			<?php echo CD_Listing_Page::next_prev_html( get_post() ); // phpcs:ignore -- escaped in CD_Listing_Page. ?>
		<?php endif; ?>
		</div>
	</article>
	<?php
endwhile;

get_footer();

<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * The add/edit listing form's rows, shared by the front-end submission form ('submit'), the
 * front-end edit form ('edit') and the admin edit screen's "{Type} Information" box ('admin').
 * Rendered by CD_Listing_Form::render_fields(), which sets every variable below.
 *
 * @var string       $context
 * @var string       $post_type
 * @var WP_Post|null $post
 * @var int          $post_id
 * @var array        $details
 * @var int          $package_id    The listing's current package (0 = none / new listing).
 * @var array        $packages      'submit' only: the packages this type offers.
 * @var array        $settings      CD_Directory_Types::form_settings().
 * @var array        $custom_fields
 * @var int[]        $selected_cats
 * @var int          $primary_cat
 */

$cd_is_admin  = 'admin' === $context;
$cd_has_map   = (bool) CD_Geocoding::api_key();
$cd_lat_value = isset( $details['lat'] ) && '' !== (string) $details['lat'] ? (string) $details['lat'] : '';
$cd_lng_value = isset( $details['lng'] ) && '' !== (string) $details['lng'] ? (string) $details['lng'] : '';
?>
<div class="cd-listing-form-fields cd-listing-form-<?php echo esc_attr( $context ); ?>">
	<?php if ( $cd_is_admin ) : ?>
		<input type="hidden" name="cd_admin_fields_present" value="1" />
	<?php endif; ?>

	<?php // ── Package ───────────────────────────────────────────────────────────── ?>
	<?php if ( 'submit' === $context ) : ?>
		<?php CD_Listing_Form::open_row( CD_Directory_Types::core_label( $post_type, 'package' ), array( 'required' => true, 'class' => 'cd-form-row-package' ) ); ?>
			<div class="cd-package-choices">
				<?php $cd_initial_package = CD_Packages::initial_id_for_type( $post_type ); ?>
				<?php foreach ( array_values( $packages ) as $cd_i => $package ) : ?>
					<label class="cd-package-choice">
						<input type="radio" name="cd_package" value="<?php echo esc_attr( $package['id'] ); ?>" data-cd-package-input required <?php checked( $cd_initial_package ? (int) $package['id'] === $cd_initial_package : 0 === $cd_i ); ?> />
						<strong><?php echo esc_html( $package['name'] ); ?></strong>
						<span class="cd-package-price">(<?php echo esc_html( CD_Packages::price_label( $package ) ); ?>)</span>
						<?php if ( $package['description'] ) : ?>
							<span class="cd-package-description"><?php echo esc_html( $package['description'] ); ?></span>
						<?php endif; ?>
					</label>
				<?php endforeach; ?>
			</div>
		<?php CD_Listing_Form::close_row( __( 'Paid packages renew automatically until cancelled or changed. The fields below change to match the package you pick.', 'city-directory' ) ); ?>
	<?php elseif ( $cd_is_admin && current_user_can( 'manage_options' ) ) : ?>
		<?php CD_Listing_Form::open_row( __( 'Package', 'city-directory' ), array( 'class' => 'cd-form-row-package' ) ); ?>
			<?php CD_Packages::render_admin_package_choices( $post ); ?>
		<?php CD_Listing_Form::close_row(); ?>
	<?php endif; ?>

	<?php // ── Name and description (the admin screen uses WordPress's own) ───────── ?>
	<?php if ( ! $cd_is_admin ) : ?>
		<?php CD_Listing_Form::open_row( CD_Directory_Types::core_label( $post_type, 'title' ), array( 'for' => 'cd_title', 'required' => true ) ); ?>
			<input type="text" id="cd_title" name="cd_title" value="<?php echo esc_attr( $post ? $post->post_title : '' ); ?>" required />
		<?php CD_Listing_Form::close_row(); ?>

		<?php CD_Listing_Form::open_row( CD_Directory_Types::core_label( $post_type, 'description' ), array( 'for' => 'cd_description' ) ); ?>
			<textarea id="cd_description" name="cd_description" rows="8"><?php echo esc_textarea( $post ? $post->post_content : '' ); ?></textarea>
		<?php CD_Listing_Form::close_row(); ?>
	<?php endif; ?>

	<?php // ── Categories: a Main category and More categories (Phase 75) ───────── ?>
	<?php CD_Listing_Form::category_picker( $post_type, (array) $selected_cats, (int) ( $primary_cat ?? 0 ) ); ?>

	<?php // ── The type's own fields, in the Custom Fields editor's order ───────── ?>
	<?php foreach ( $custom_fields as $field ) : ?>
		<?php if ( 'claimable' === $field['field_type'] ) : ?>
			<?php // "Claim Listing": the admin's "can be claimed" checkbox, only while nobody owns the listing. Never on the front end. ?>
			<?php if ( $cd_is_admin && current_user_can( 'manage_options' ) && CD_Claims::has_no_business_owner( $post ) ) : ?>
				<?php CD_Listing_Form::open_row( '', array( 'class' => 'cd-form-row-checkbox cd-form-row-claimable' ) ); ?>
					<?php CD_Claims::render_claimable_metabox( $post ); ?>
				<?php CD_Listing_Form::close_row(); ?>
			<?php endif; ?>
			<?php continue; ?>
		<?php endif; ?>
		<?php CD_Custom_Fields::render_form_row( $field, $details[ $field['field_key'] ] ?? '', ! $cd_is_admin, ! $post || 'auto-draft' === $post->post_status ); ?>
	<?php endforeach; ?>

	<?php if ( CD_Events::type_supports_events( $post_type ) ) : ?>
		<?php $event_details = $details; include CD_PLUGIN_DIR . 'templates/event-fields.php'; ?>
	<?php endif; ?>

	<?php // ── Location ────────────────────────────────────────────────────────── ?>
	<?php
	CD_Listing_Form::section_heading(
		CD_Directory_Types::core_label( $post_type, 'location' ),
		CD_Locations::is_configured()
			/* translators: %s: semicolon-separated list of accepted cities, e.g. "Goliad, TX; Berclair, TX" */
			? sprintf( __( 'This website only accepts listings in: %s.', 'city-directory' ), CD_Locations::allowed_locations_label() )
			: ''
	);
	?>
	<?php if ( $cd_has_map ) : ?>
		<?php CD_Listing_Form::open_row( __( 'Search for the address', 'city-directory' ), array( 'for' => 'cd_address_search' ) ); ?>
			<input type="text" id="cd_address_search" class="cd-address-autocomplete-input" placeholder="<?php esc_attr_e( 'Start typing an address…', 'city-directory' ); ?>" autocomplete="off" />
		<?php CD_Listing_Form::close_row( __( 'Pick a suggestion to fill in the address below and place the map pin.', 'city-directory' ) ); ?>
	<?php endif; ?>

	<?php CD_Listing_Form::open_row( __( 'Address', 'city-directory' ), array( 'for' => 'cd_address_line1', 'required' => ! $cd_is_admin ) ); ?>
		<input type="text" id="cd_address_line1" name="cd_address_line1" class="cd-address-line1-input" value="<?php echo esc_attr( $details['address_line1'] ?? '' ); ?>" <?php echo $cd_is_admin ? '' : 'required'; ?> />
	<?php CD_Listing_Form::close_row( __( 'Street address, e.g. 230 Vine Street.', 'city-directory' ) ); ?>

	<?php CD_Listing_Form::open_row( __( 'Address Line 2', 'city-directory' ), array( 'for' => 'cd_address_line2' ) ); ?>
		<input type="text" id="cd_address_line2" name="cd_address_line2" value="<?php echo esc_attr( $details['address_line2'] ?? '' ); ?>" />
	<?php CD_Listing_Form::close_row( __( 'Suite, unit or floor (optional).', 'city-directory' ) ); ?>

	<?php CD_Listing_Form::open_row( __( 'City', 'city-directory' ), array( 'for' => 'cd_city', 'required' => ! $cd_is_admin ) ); ?>
		<input type="text" id="cd_city" name="cd_city" class="cd-city-input" value="<?php echo esc_attr( $details['city'] ?? '' ); ?>" <?php echo $cd_is_admin ? '' : 'required'; ?> />
	<?php CD_Listing_Form::close_row(); ?>

	<?php CD_Listing_Form::open_row( __( 'Region / State', 'city-directory' ), array( 'for' => 'cd_region', 'required' => ! $cd_is_admin && CD_Locations::is_configured() ) ); ?>
		<input type="text" id="cd_region" name="cd_region" class="cd-region-input" value="<?php echo esc_attr( $details['region'] ?? '' ); ?>" <?php echo ! $cd_is_admin && CD_Locations::is_configured() ? 'required' : ''; ?> />
	<?php CD_Listing_Form::close_row(); ?>

	<?php CD_Listing_Form::open_row( __( 'Zip / Postal Code', 'city-directory' ), array( 'for' => 'cd_postal_code' ) ); ?>
		<input type="text" id="cd_postal_code" name="cd_postal_code" class="cd-postal-input" value="<?php echo esc_attr( $details['postal_code'] ?? '' ); ?>" />
	<?php CD_Listing_Form::close_row(); ?>

	<?php CD_Listing_Form::open_row( __( 'Country', 'city-directory' ), array( 'for' => 'cd_country' ) ); ?>
		<input type="text" id="cd_country" name="cd_country" class="cd-country-input" value="<?php echo esc_attr( $details['country'] ?? '' ); ?>" />
	<?php CD_Listing_Form::close_row(); ?>

	<?php if ( $cd_has_map ) : ?>
		<?php CD_Listing_Form::open_row( '', array( 'class' => 'cd-form-row-map' ) ); ?>
			<button type="button" class="button cd-set-on-map"><?php esc_html_e( 'Set Address on Map', 'city-directory' ); ?></button>
			<p class="description cd-field-help"><?php esc_html_e( 'Click "Set Address on Map", then drag the pin to the exact spot if it needs adjusting.', 'city-directory' ); ?></p>
			<p class="cd-pin-map-message" role="status" hidden></p>
		<?php CD_Listing_Form::close_row(); ?>
		<div class="cd-pin-map" data-lat="<?php echo esc_attr( $cd_lat_value ); ?>" data-lng="<?php echo esc_attr( $cd_lng_value ); ?>" data-center-address="<?php echo esc_attr( trim( CD_Locations::primary_city() . ', ' . CD_Locations::primary_state(), ', ' ) ); ?>"></div>
	<?php endif; ?>

	<?php CD_Listing_Form::open_row( __( 'Latitude', 'city-directory' ), array( 'for' => 'cd_lat' ) ); ?>
		<input type="text" id="cd_lat" name="cd_lat" class="cd-lat-input" inputmode="decimal" value="<?php echo esc_attr( $cd_lat_value ); ?>" />
	<?php CD_Listing_Form::close_row( __( 'Filled in from the address or the map pin, e.g. 28.66805. Only change it to fine-tune the pin.', 'city-directory' ) ); ?>

	<?php CD_Listing_Form::open_row( __( 'Longitude', 'city-directory' ), array( 'for' => 'cd_lng' ) ); ?>
		<input type="text" id="cd_lng" name="cd_lng" class="cd-lng-input" inputmode="decimal" value="<?php echo esc_attr( $cd_lng_value ); ?>" />
	<?php CD_Listing_Form::close_row( __( 'e.g. -97.38833.', 'city-directory' ) ); ?>

	<?php if ( $cd_is_admin ) : ?>
		<?php CD_Listing_Form::open_row( '', array( 'class' => 'cd-form-row-checkbox' ) ); ?>
			<input type="hidden" name="cd_private_address_present" value="1" />
			<label class="cd-choice"><input type="checkbox" name="cd_private_address" value="1" <?php checked( ! empty( $details['private_address'] ) ); ?> /> <strong><?php esc_html_e( 'Private Address', 'city-directory' ); ?></strong></label>
		<?php CD_Listing_Form::close_row( __( 'Hides the street address (only the city and state show) and the map pin everywhere, and leaves the listing out of "near me" / distance searches so its location can\'t be worked out. It still shows in keyword and category searches, category pages and its own page. Good for home-based or online-only businesses.', 'city-directory' ) ); ?>

	<?php endif; ?>

	<?php // ── Linked listings (only once the listing exists) ───────────────────── ?>
	<?php if ( $post_id ) : ?>
		<?php include CD_PLUGIN_DIR . 'templates/listing-links-fields.php'; ?>
	<?php endif; ?>

	<?php // ── Images (the admin screen has them in the sidebar) ────────────────── ?>
	<?php if ( ! $cd_is_admin ) : ?>
		<?php CD_Listing_Form::section_heading( __( 'Images', 'city-directory' ) ); ?>
		<?php CD_Listing_Form::open_row( CD_Directory_Types::core_label( $post_type, 'photo' ), array( 'for' => 'cd_featured_image', 'class' => 'cd-form-row-featured-image' ) ); ?>
			<?php CD_Listing_Form::featured_image_input( $post ); ?>
		<?php CD_Listing_Form::close_row( CD_Images::featured_help() ); ?>

		<?php
		// Additional Images: each package says how many (0 = none). On the add form the row is
		// shown for the packages with some and the upload box's limit follows the chosen package.
		$cd_gallery_limits   = 'submit' === $context ? CD_Directory_Types::gallery_limits_for_packages( array_values( $packages ) ) : null;
		$cd_gallery_packages = null;
		if ( is_array( $cd_gallery_limits ) ) {
			$cd_with_photos      = array_keys( array_filter( $cd_gallery_limits ) );
			$cd_gallery_packages = count( $cd_with_photos ) === count( $cd_gallery_limits ) ? null : $cd_with_photos;
		}
		?>
		<?php if ( ( 'submit' === $context && ( null === $cd_gallery_packages || $cd_gallery_packages ) ) || ( 'submit' !== $context && CD_Directory_Types::gallery_limit( $post_type, $package_id ) > 0 ) ) : ?>
			<?php CD_Listing_Form::open_row( CD_Directory_Types::core_label( $post_type, 'gallery' ), array( 'for' => 'cd_gallery_images', 'packages' => $cd_gallery_packages, 'class' => 'cd-form-row-gallery' ) ); ?>
				<?php CD_Listing_Form::gallery_input( $post_type, $post, false, 'submit' === $context ? CD_Packages::initial_id_for_type( $post_type ) : (int) $package_id, $cd_gallery_limits ); ?>
			<?php CD_Listing_Form::close_row(); ?>
		<?php endif; ?>
	<?php endif; ?>
</div>

<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var array $categories */
/** @var array $packages */
/** @var array $custom_fields */
/** @var array $type */
/** @var string $post_type */
/** @var string|null $message */
?>
<?php if ( $message ) : ?>
	<div class="cd-form-message"><?php echo esc_html( $message ); ?></div>
<?php endif; ?>

<?php if ( empty( $packages ) ) : ?>
	<p><?php esc_html_e( 'Listing submissions are temporarily unavailable — no packages have been configured yet.', 'city-directory' ); ?></p>
<?php else : ?>
<form class="cd-submission-form" method="post" enctype="multipart/form-data">
	<?php wp_nonce_field( CD_Submission_Form::NONCE_ACTION, CD_Submission_Form::NONCE_FIELD ); ?>
	<?php echo CD_Recaptcha::form_markup( 'submit_listing' ); // phpcs:ignore -- already escaped internally. ?>
	<input type="hidden" name="cd_post_type" value="<?php echo esc_attr( $post_type ); ?>" />

	<fieldset class="cd-package-picker">
		<legend><?php esc_html_e( 'Choose a Package', 'city-directory' ); ?></legend>
		<?php foreach ( $packages as $package ) : ?>
			<label class="cd-package-option">
				<input type="radio" name="cd_package" value="<?php echo esc_attr( $package['id'] ); ?>" required />
				<strong><?php echo esc_html( $package['name'] ); ?></strong>
				—
				<?php if ( CD_Packages::is_free( $package ) ) : ?>
					<?php esc_html_e( 'Free', 'city-directory' ); ?>
				<?php else : ?>
					$<?php echo esc_html( number_format_i18n( $package['price_cents'] / 100, 2 ) ); ?> / <?php echo esc_html( 'year' === $package['billing_interval'] ? __( 'year', 'city-directory' ) : __( 'month', 'city-directory' ) ); ?>
				<?php endif; ?>
				<?php if ( $package['description'] ) : ?>
					<p class="description"><?php echo esc_html( $package['description'] ); ?></p>
				<?php endif; ?>
			</label>
		<?php endforeach; ?>
	</fieldset>

	<?php /* translators: %s: directory type singular name, e.g. "Business" */ ?>
	<label for="cd_title"><?php echo esc_html( sprintf( __( '%s Name', 'city-directory' ), $type['name_singular'] ) ); ?></label>
	<input type="text" id="cd_title" name="cd_title" required />

	<label for="cd_description"><?php esc_html_e( 'Description', 'city-directory' ); ?></label>
	<textarea id="cd_description" name="cd_description" rows="5"></textarea>

	<label for="cd_category"><?php esc_html_e( 'Category', 'city-directory' ); ?></label>
	<select id="cd_category" name="cd_category[]" multiple>
		<?php foreach ( $categories as $term ) : ?>
			<option value="<?php echo esc_attr( $term->term_id ); ?>"><?php echo esc_html( $term->name ); ?></option>
		<?php endforeach; ?>
	</select>

	<fieldset>
		<legend><?php esc_html_e( 'Location', 'city-directory' ); ?></legend>
		<?php if ( CD_Locations::is_configured() ) : ?>
			<p class="description">
				<?php
				printf(
					/* translators: %s: semicolon-separated list of accepted cities, e.g. "Goliad, TX; Berclair, TX" */
					esc_html__( 'This directory only accepts listings in: %s.', 'city-directory' ),
					esc_html( CD_Locations::allowed_locations_label() )
				);
				?>
			</p>
		<?php endif; ?>
		<label for="cd_address_search"><?php esc_html_e( 'Search for your address', 'city-directory' ); ?></label>
		<input type="text" id="cd_address_search" class="cd-address-autocomplete-input" placeholder="<?php esc_attr_e( 'Start typing an address…', 'city-directory' ); ?>" autocomplete="off" />

		<label for="cd_address_line1"><?php esc_html_e( 'Address', 'city-directory' ); ?></label>
		<input type="text" id="cd_address_line1" name="cd_address_line1" class="cd-address-line1-input" required />

		<label for="cd_address_line2"><?php esc_html_e( 'Address Line 2', 'city-directory' ); ?></label>
		<input type="text" id="cd_address_line2" name="cd_address_line2" />

		<label for="cd_city"><?php esc_html_e( 'City', 'city-directory' ); ?></label>
		<input type="text" id="cd_city" name="cd_city" class="cd-city-input" required />

		<label for="cd_region"><?php esc_html_e( 'Region / State', 'city-directory' ); ?></label>
		<input type="text" id="cd_region" name="cd_region" class="cd-region-input" <?php echo CD_Locations::is_configured() ? 'required' : ''; ?> />

		<label for="cd_postal_code"><?php esc_html_e( 'Postal Code', 'city-directory' ); ?></label>
		<input type="text" id="cd_postal_code" name="cd_postal_code" class="cd-postal-input" />

		<label for="cd_country"><?php esc_html_e( 'Country', 'city-directory' ); ?></label>
		<input type="text" id="cd_country" name="cd_country" class="cd-country-input" />
	</fieldset>

	<?php if ( $custom_fields ) : ?>
		<fieldset>
			<legend><?php esc_html_e( 'Additional Details', 'city-directory' ); ?></legend>
			<?php foreach ( $custom_fields as $field ) : ?>
				<label for="cd_field_<?php echo esc_attr( $field['field_key'] ); ?>">
					<?php echo esc_html( $field['label'] ); ?><?php echo $field['is_required'] ? ' *' : ''; ?>
				</label>
				<?php CD_Custom_Fields::render_field_input( $field, '' ); ?>
			<?php endforeach; ?>
		</fieldset>
	<?php endif; ?>

	<?php if ( CD_Events::type_supports_events( $post_type ) ) : ?>
		<?php $event_details = array(); include CD_PLUGIN_DIR . 'templates/event-fields.php'; ?>
	<?php endif; ?>

	<label for="cd_featured_image"><?php esc_html_e( 'Photo', 'city-directory' ); ?></label>
	<input type="file" id="cd_featured_image" name="cd_featured_image" accept="image/*" />

	<label for="cd_gallery_images"><?php esc_html_e( 'Gallery Photos (optional)', 'city-directory' ); ?></label>
	<input type="file" id="cd_gallery_images" name="cd_gallery_images[]" accept="image/*" multiple />
	<p class="description"><?php esc_html_e( 'Additional photos shown on your listing page, beyond the one above. How many you can add depends on your chosen package.', 'city-directory' ); ?></p>

	<button type="submit"><?php esc_html_e( 'Submit Listing', 'city-directory' ); ?></button>
</form>
<?php endif; ?>

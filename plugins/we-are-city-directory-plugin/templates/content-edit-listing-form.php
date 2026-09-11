<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var WP_Post $post */
/** @var array $details */
/** @var array $custom_fields */
/** @var array $categories */
/** @var array $selected_category_ids */
/** @var array $type */
/** @var string|null $message */
?>
<?php if ( $message ) : ?>
	<div class="cd-form-message"><?php echo esc_html( $message ); ?></div>
<?php endif; ?>

<form class="cd-submission-form" method="post" enctype="multipart/form-data">
	<?php wp_nonce_field( CD_Listing_Editor::NONCE_ACTION, CD_Listing_Editor::NONCE_FIELD ); ?>
	<input type="hidden" name="cd_listing_id" value="<?php echo esc_attr( $post->ID ); ?>" />

	<?php /* translators: %s: directory type singular name, e.g. "Business" */ ?>
	<label for="cd_title"><?php echo esc_html( sprintf( __( '%s Name', 'city-directory' ), $type['name_singular'] ) ); ?></label>
	<input type="text" id="cd_title" name="cd_title" value="<?php echo esc_attr( $post->post_title ); ?>" required />

	<label for="cd_description"><?php esc_html_e( 'Description', 'city-directory' ); ?></label>
	<textarea id="cd_description" name="cd_description" rows="5"><?php echo esc_textarea( $post->post_content ); ?></textarea>

	<label for="cd_category"><?php esc_html_e( 'Category', 'city-directory' ); ?></label>
	<select id="cd_category" name="cd_category[]" multiple>
		<?php foreach ( $categories as $term ) : ?>
			<option value="<?php echo esc_attr( $term->term_id ); ?>" <?php selected( in_array( $term->term_id, $selected_category_ids, true ) ); ?>><?php echo esc_html( $term->name ); ?></option>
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
		<input type="text" id="cd_address_line1" name="cd_address_line1" class="cd-address-line1-input" value="<?php echo esc_attr( $details['address_line1'] ); ?>" required />

		<label for="cd_address_line2"><?php esc_html_e( 'Address Line 2', 'city-directory' ); ?></label>
		<input type="text" id="cd_address_line2" name="cd_address_line2" value="<?php echo esc_attr( $details['address_line2'] ); ?>" />

		<label for="cd_city"><?php esc_html_e( 'City', 'city-directory' ); ?></label>
		<input type="text" id="cd_city" name="cd_city" class="cd-city-input" value="<?php echo esc_attr( $details['city'] ); ?>" required />

		<label for="cd_region"><?php esc_html_e( 'Region / State', 'city-directory' ); ?></label>
		<input type="text" id="cd_region" name="cd_region" class="cd-region-input" value="<?php echo esc_attr( $details['region'] ); ?>" <?php echo CD_Locations::is_configured() ? 'required' : ''; ?> />

		<label for="cd_postal_code"><?php esc_html_e( 'Postal Code', 'city-directory' ); ?></label>
		<input type="text" id="cd_postal_code" name="cd_postal_code" class="cd-postal-input" value="<?php echo esc_attr( $details['postal_code'] ); ?>" />

		<label for="cd_country"><?php esc_html_e( 'Country', 'city-directory' ); ?></label>
		<input type="text" id="cd_country" name="cd_country" class="cd-country-input" value="<?php echo esc_attr( $details['country'] ); ?>" />
	</fieldset>

	<?php if ( $custom_fields ) : ?>
		<fieldset>
			<legend><?php esc_html_e( 'Additional Details', 'city-directory' ); ?></legend>
			<?php foreach ( $custom_fields as $field ) : ?>
				<label for="cd_field_<?php echo esc_attr( $field['field_key'] ); ?>">
					<?php echo esc_html( $field['label'] ); ?><?php echo $field['is_required'] ? ' *' : ''; ?>
				</label>
				<?php CD_Custom_Fields::render_field_input( $field, $details[ $field['field_key'] ] ?? '' ); ?>
			<?php endforeach; ?>
		</fieldset>
	<?php endif; ?>

	<?php if ( CD_Events::type_supports_events( $post_type ) ) : ?>
		<?php $event_details = $details; include CD_PLUGIN_DIR . 'templates/event-fields.php'; ?>
	<?php endif; ?>

	<?php $post_id = $post->ID; ?>
	<?php include CD_PLUGIN_DIR . 'templates/listing-links-fields.php'; ?>

	<?php if ( has_post_thumbnail( $post ) ) : ?>
		<p class="cd-current-photo"><?php echo get_the_post_thumbnail( $post, 'thumbnail' ); ?></p>
	<?php endif; ?>
	<label for="cd_featured_image"><?php esc_html_e( 'Replace Photo', 'city-directory' ); ?></label>
	<input type="file" id="cd_featured_image" name="cd_featured_image" accept="image/*" />

	<?php
	$cd_gallery_ids   = CD_Gallery::get_ids( $post->ID );
	$cd_gallery_limit = CD_Gallery::max_photos_for_listing( $post->ID );
	?>
	<label><?php esc_html_e( 'Gallery Photos', 'city-directory' ); ?></label>
	<?php if ( $cd_gallery_ids ) : ?>
		<div class="cd-gallery-current">
			<?php foreach ( $cd_gallery_ids as $cd_gallery_attachment_id ) : ?>
				<label class="cd-gallery-current-item">
					<?php echo wp_get_attachment_image( $cd_gallery_attachment_id, array( 100, 100 ), true ); ?><br />
					<input type="checkbox" name="cd_gallery_remove[]" value="<?php echo esc_attr( $cd_gallery_attachment_id ); ?>" />
					<?php esc_html_e( 'Remove', 'city-directory' ); ?>
				</label>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<?php if ( $cd_gallery_limit > 0 ) : ?>
		<input type="file" name="cd_gallery_images[]" accept="image/*" multiple />
	<?php else : ?>
		<p class="description"><?php esc_html_e( "Your current package doesn't include gallery photos beyond the one above.", 'city-directory' ); ?></p>
	<?php endif; ?>

	<button type="submit"><?php esc_html_e( 'Save Changes', 'city-directory' ); ?></button>
</form>

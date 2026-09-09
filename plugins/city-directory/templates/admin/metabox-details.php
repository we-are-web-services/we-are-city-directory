<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var array $details */
/** @var array $custom_fields */

$geocode_error = get_transient( 'cd_geocode_error_' . $post->ID );
?>
<style>
	.cd-field-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px; }
	.cd-field-grid label { display: block; font-weight: 600; margin-bottom: 4px; }
	.cd-field-grid input, .cd-field-grid select, .cd-field-grid textarea { width: 100%; }
	.cd-hours-row { display: grid; grid-template-columns: 120px 1fr; align-items: center; gap: 8px; margin-bottom: 6px; }
	.cd-geocode-status { padding: 8px 12px; border-radius: 4px; margin-bottom: 12px; }
	.cd-geocode-status.success { background: #edfaef; color: #1a7f37; }
	.cd-geocode-status.failed { background: #fdeded; color: #b32d2e; }
	.cd-geocode-status.pending { background: #f0f0f1; color: #50575e; }
</style>

<?php if ( $geocode_error ) : ?>
	<div class="cd-geocode-status failed"><?php echo esc_html( $geocode_error ); ?></div>
<?php elseif ( 'success' === $details['geocode_status'] && $details['lat'] ) : ?>
	<div class="cd-geocode-status success">
		<?php printf( esc_html__( 'Geocoded: %1$s, %2$s', 'city-directory' ), esc_html( $details['lat'] ), esc_html( $details['lng'] ) ); ?>
	</div>
<?php endif; ?>

<div class="cd-field-grid">
	<div>
		<label for="cd_address_line1"><?php esc_html_e( 'Address Line 1', 'city-directory' ); ?></label>
		<input type="text" id="cd_address_line1" name="cd_address_line1" value="<?php echo esc_attr( $details['address_line1'] ); ?>" />
	</div>
	<div>
		<label for="cd_address_line2"><?php esc_html_e( 'Address Line 2', 'city-directory' ); ?></label>
		<input type="text" id="cd_address_line2" name="cd_address_line2" value="<?php echo esc_attr( $details['address_line2'] ); ?>" />
	</div>
	<div>
		<label for="cd_city"><?php esc_html_e( 'City', 'city-directory' ); ?></label>
		<input type="text" id="cd_city" name="cd_city" value="<?php echo esc_attr( $details['city'] ); ?>" />
	</div>
	<div>
		<label for="cd_region"><?php esc_html_e( 'Region / State', 'city-directory' ); ?></label>
		<input type="text" id="cd_region" name="cd_region" value="<?php echo esc_attr( $details['region'] ); ?>" />
	</div>
	<div>
		<label for="cd_postal_code"><?php esc_html_e( 'Postal Code', 'city-directory' ); ?></label>
		<input type="text" id="cd_postal_code" name="cd_postal_code" value="<?php echo esc_attr( $details['postal_code'] ); ?>" />
	</div>
	<div>
		<label for="cd_country"><?php esc_html_e( 'Country', 'city-directory' ); ?></label>
		<input type="text" id="cd_country" name="cd_country" value="<?php echo esc_attr( $details['country'] ); ?>" />
	</div>
</div>

<?php if ( $custom_fields ) : ?>
	<h4><?php esc_html_e( 'Additional Fields', 'city-directory' ); ?></h4>
	<div class="cd-field-grid">
		<?php foreach ( $custom_fields as $field ) : ?>
			<div>
				<label for="cd_field_<?php echo esc_attr( $field['field_key'] ); ?>"><?php echo esc_html( $field['label'] ); ?></label>
				<?php CD_Custom_Fields::render_field_input( $field, $details[ $field['field_key'] ] ?? '' ); ?>
			</div>
		<?php endforeach; ?>
	</div>
<?php endif; ?>

<?php if ( CD_Events::type_supports_events( $post->post_type ) ) : ?>
	<?php include CD_PLUGIN_DIR . 'templates/event-fields.php'; ?>
<?php endif; ?>

<?php $post_id = $post->ID; ?>
<?php include CD_PLUGIN_DIR . 'templates/listing-links-fields.php'; ?>

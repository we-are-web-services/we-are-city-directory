<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var array $details */
/** @var array|null $directory_type */

$geocode_error = get_transient( 'cd_geocode_error_' . $post->ID );
?>
<style>
	.cd-geocode-status { padding: 8px 12px; border-radius: 4px; margin-bottom: 12px; }
	.cd-geocode-status.success { background: #edfaef; color: #1a7f37; }
	.cd-geocode-status.failed { background: #fdeded; color: #b32d2e; }
	.cd-geocode-status.pending { background: #f0f0f1; color: #50575e; }
	.cd-facebook-status { padding: 8px 12px; border-radius: 4px; margin-bottom: 12px; background: #f0f0f1; color: #50575e; }
	.cd-facebook-status.posted { background: #edfaef; color: #1a7f37; }
</style>

<?php if ( $geocode_error ) : ?>
	<div class="cd-geocode-status failed"><?php echo esc_html( $geocode_error ); ?></div>
<?php elseif ( in_array( $details['geocode_status'], array( 'success', 'manual' ), true ) && $details['lat'] ) : ?>
	<div class="cd-geocode-status success">
		<?php
		echo esc_html(
			sprintf(
				/* translators: 1: latitude, 2: longitude */
				'manual' === $details['geocode_status'] ? __( 'Map pin: %1$s, %2$s (placed on the map or typed in)', 'city-directory' ) : __( 'Geocoded: %1$s, %2$s', 'city-directory' ),
				$details['lat'],
				$details['lng']
			)
		);
		?>
	</div>
<?php endif; ?>

<?php if ( $directory_type && ! empty( $directory_type['facebook_autopost'] ) ) : ?>
	<?php if ( ! empty( $details['facebook_post_id'] ) ) : ?>
		<div class="cd-facebook-status posted">
			<?php
			printf(
				/* translators: %s: a date, e.g. "March 4, 2026" */
				esc_html__( 'Posted to Facebook on %s', 'city-directory' ),
				esc_html( mysql2date( get_option( 'date_format' ), $details['facebook_posted_at'] ) )
			);
			?>
			— <a href="<?php echo esc_url( 'https://www.facebook.com/' . rawurlencode( $details['facebook_post_id'] ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View post', 'city-directory' ); ?> →</a>
		</div>
	<?php elseif ( get_post_meta( $post->ID, CD_Facebook::IMPORTED_META, true ) ) : ?>
		<div class="cd-facebook-status"><?php esc_html_e( 'Imported — not auto-posted to Facebook (imports never are, so a bulk import can\'t flood the Page).', 'city-directory' ); ?></div>
	<?php else : ?>
		<div class="cd-facebook-status"><?php esc_html_e( 'Not yet posted to Facebook.', 'city-directory' ); ?></div>
	<?php endif; ?>
<?php endif; ?>

<?php $cd_image_errors = get_transient( 'cd_image_errors_' . $post->ID ); ?>
<?php if ( $cd_image_errors ) : ?>
	<div class="cd-geocode-status failed"><?php echo esc_html( implode( ' ', (array) $cd_image_errors ) ); ?></div>
	<?php delete_transient( 'cd_image_errors_' . $post->ID ); ?>
<?php endif; ?>

<?php CD_Listing_Form::render_fields( 'admin', $post->post_type, $post ); ?>

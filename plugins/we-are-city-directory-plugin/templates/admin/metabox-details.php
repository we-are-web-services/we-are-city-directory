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
		<?php $cd_fb_error = get_post_meta( $post->ID, CD_Facebook::ERROR_META, true ); ?>
		<?php if ( is_array( $cd_fb_error ) && ! empty( $cd_fb_error['message'] ) ) : ?>
			<div class="cd-facebook-status failed">
				<?php
				printf(
					/* translators: 1: a date and time; 2: Facebook's own error message */
					esc_html__( 'Not posted to Facebook. Facebook refused the post on %1$s: %2$s. Fix this in Settings, then use the button below to try again.', 'city-directory' ),
					esc_html( mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $cd_fb_error['time'] ) ),
					esc_html( $cd_fb_error['message'] )
				);
				?>
			</div>
		<?php else : ?>
			<div class="cd-facebook-status"><?php esc_html_e( 'Not yet posted to Facebook.', 'city-directory' ); ?></div>
		<?php endif; ?>
	<?php endif; ?>
	<?php if ( current_user_can( 'manage_options' ) ) : ?>
		<?php if ( 'publish' === $post->post_status ) : ?>
			<p class="cd-facebook-repost">
				<button type="button" class="button cd-facebook-repost-button" data-post="<?php echo esc_attr( $post->ID ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( CD_Facebook::REPOST_ACTION ) ); ?>" data-posted="<?php echo ! empty( $details['facebook_post_id'] ) ? '1' : '0'; ?>">
					<?php echo ! empty( $details['facebook_post_id'] ) ? esc_html__( 'Post to Facebook again', 'city-directory' ) : esc_html__( 'Post to Facebook now', 'city-directory' ); ?>
				</button>
				<span class="cd-facebook-repost-message" role="status"></span>
			</p>
		<?php else : ?>
			<p class="description"><?php esc_html_e( 'Publish the listing to post it to Facebook.', 'city-directory' ); ?></p>
		<?php endif; ?>
	<?php endif; ?>
<?php endif; ?>

<?php $cd_image_errors = get_transient( 'cd_image_errors_' . $post->ID ); ?>
<?php if ( $cd_image_errors ) : ?>
	<div class="cd-geocode-status failed"><?php echo esc_html( implode( ' ', (array) $cd_image_errors ) ); ?></div>
	<?php delete_transient( 'cd_image_errors_' . $post->ID ); ?>
<?php endif; ?>

<?php CD_Listing_Form::render_fields( 'admin', $post->post_type, $post ); ?>

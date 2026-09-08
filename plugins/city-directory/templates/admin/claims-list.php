<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var array $claims */

$status_labels = array(
	'pending_confirmation' => __( 'Awaiting claimant confirmation', 'city-directory' ),
	'pending'              => __( 'Awaiting admin review', 'city-directory' ),
	'approved'             => __( 'Approved', 'city-directory' ),
	'rejected'             => __( 'Rejected', 'city-directory' ),
);
?>
<div class="wrap">
	<h1><?php esc_html_e( 'Listing Claims', 'city-directory' ); ?></h1>

	<?php if ( isset( $_GET['approved'] ) ) : ?>
		<div class="notice notice-success"><p><?php esc_html_e( 'Claim approved — the listing has been reassigned.', 'city-directory' ); ?></p></div>
	<?php elseif ( isset( $_GET['rejected'] ) ) : ?>
		<div class="notice notice-success"><p><?php esc_html_e( 'Claim rejected.', 'city-directory' ); ?></p></div>
	<?php endif; ?>

	<table class="widefat striped">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Listing', 'city-directory' ); ?></th>
				<th><?php esc_html_e( 'Claimant', 'city-directory' ); ?></th>
				<th><?php esc_html_e( 'Note', 'city-directory' ); ?></th>
				<th><?php esc_html_e( 'Status', 'city-directory' ); ?></th>
				<th><?php esc_html_e( 'Submitted', 'city-directory' ); ?></th>
				<th><?php esc_html_e( 'Actions', 'city-directory' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php if ( empty( $claims ) ) : ?>
				<tr><td colspan="6"><?php esc_html_e( 'No claims yet.', 'city-directory' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $claims as $claim ) :
				$listing = get_post( $claim['listing_id'] );
				?>
				<tr>
					<td>
						<?php if ( $listing ) : ?>
							<a href="<?php echo esc_url( get_edit_post_link( $listing ) ); ?>"><?php echo esc_html( get_the_title( $listing ) ); ?></a>
						<?php else : ?>
							<em><?php esc_html_e( '(listing deleted)', 'city-directory' ); ?></em>
						<?php endif; ?>
					</td>
					<td>
						<?php echo esc_html( $claim['name'] ); ?><br />
						<a href="mailto:<?php echo esc_attr( $claim['email'] ); ?>"><?php echo esc_html( $claim['email'] ); ?></a>
						<?php if ( $claim['phone'] ) : ?><br /><?php echo esc_html( $claim['phone'] ); ?><?php endif; ?>
					</td>
					<td><?php echo esc_html( $claim['note'] ); ?></td>
					<td>
						<?php echo esc_html( $status_labels[ $claim['status'] ] ?? $claim['status'] ); ?>
						<?php if ( $claim['auto_approved'] ) : ?><br /><em><?php esc_html_e( '(auto-approved)', 'city-directory' ); ?></em><?php endif; ?>
					</td>
					<td><?php echo esc_html( mysql2date( get_option( 'date_format' ), $claim['created_at'] ) ); ?></td>
					<td>
						<?php if ( 'pending' === $claim['status'] ) : ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;">
								<?php wp_nonce_field( 'cd_approve_claim' ); ?>
								<input type="hidden" name="action" value="cd_approve_claim" />
								<input type="hidden" name="id" value="<?php echo esc_attr( $claim['id'] ); ?>" />
								<button type="submit" class="button button-primary"><?php esc_html_e( 'Approve', 'city-directory' ); ?></button>
							</form>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;">
								<?php wp_nonce_field( 'cd_reject_claim' ); ?>
								<input type="hidden" name="action" value="cd_reject_claim" />
								<input type="hidden" name="id" value="<?php echo esc_attr( $claim['id'] ); ?>" />
								<button type="submit" class="button"><?php esc_html_e( 'Reject', 'city-directory' ); ?></button>
							</form>
						<?php else : ?>
							—
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
</div>

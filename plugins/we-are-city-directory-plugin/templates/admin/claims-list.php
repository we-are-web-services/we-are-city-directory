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

	<?php if ( isset( $_GET['cd_bulk'] ) ) : ?>
		<?php /* translators: %d: number of claims deleted */ ?>
		<div class="notice notice-success is-dismissible"><p><?php echo esc_html( sprintf( _n( '%d claim deleted.', '%d claims deleted.', (int) $_GET['cd_bulk'], 'city-directory' ), (int) $_GET['cd_bulk'] ) ); ?></p></div>
	<?php elseif ( isset( $_GET['cd_none'] ) ) : ?>
		<div class="notice notice-warning is-dismissible"><p><?php esc_html_e( 'Tick at least one claim first.', 'city-directory' ); ?></p></div>
	<?php endif; ?>

	<?php /* This form sits outside the table because each row already has its own Approve and Reject forms, and forms cannot be nested; the row tick boxes join it with the form attribute. */ ?>
	<form id="cd-claims-bulk" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="cd_claims_bulk_delete" />
		<?php wp_nonce_field( 'cd_claims_bulk_delete' ); ?>
		<p>
			<button type="submit" class="button" onclick="return confirm('<?php echo esc_js( __( 'Delete the ticked claims? Deleting a claim does not change who owns a listing.', 'city-directory' ) ); ?>');"><?php esc_html_e( 'Delete Ticked', 'city-directory' ); ?></button>
			<button type="submit" name="cd_delete_unapproved" value="1" class="button button-link-delete" onclick="return confirm('<?php echo esc_js( __( 'Delete EVERY claim that is not approved (awaiting confirmation, awaiting review and rejected)? Approved claims are kept. This cannot be undone.', 'city-directory' ) ); ?>');"><?php esc_html_e( 'Delete All Unapproved Claims', 'city-directory' ); ?></button>
		</p>
	</form>

	<table class="widefat striped">
		<thead>
			<tr>
				<td class="manage-column column-cb check-column"><input type="checkbox" onclick="document.querySelectorAll('.cd-claim-cb').forEach(function(c){c.checked=this.checked;}.bind(this));" aria-label="<?php esc_attr_e( 'Select all claims', 'city-directory' ); ?>" /></td>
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
				<tr><td colspan="7"><?php esc_html_e( 'No claims yet.', 'city-directory' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $claims as $claim ) :
				$listing = get_post( $claim['listing_id'] );
				?>
				<tr>
					<th scope="row" class="check-column"><input type="checkbox" class="cd-claim-cb" form="cd-claims-bulk" name="claim_ids[]" value="<?php echo esc_attr( $claim['id'] ); ?>" /></th>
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

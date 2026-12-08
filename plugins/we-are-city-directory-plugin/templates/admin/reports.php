<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Listings → Reports (CD_Reports::render_page()).
 *
 * @var array  $reports
 * @var string $status
 */
$reasons = CD_Reports::reasons();
$tabs    = array(
	'new'       => __( 'New', 'city-directory' ),
	'resolved'  => __( 'Resolved', 'city-directory' ),
	'dismissed' => __( 'Dismissed', 'city-directory' ),
	'all'       => __( 'All', 'city-directory' ),
);
$action_url = static function ( $id, $do ) {
	return wp_nonce_url( admin_url( 'admin-post.php?action=cd_report_action&id=' . (int) $id . '&do=' . $do ), 'cd_report_action_' . (int) $id );
};
?>
<div class="wrap">
	<h1><?php esc_html_e( 'Reported Listings', 'city-directory' ); ?></h1>
	<?php if ( ! empty( $_GET['updated'] ) ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Report updated.', 'city-directory' ); ?></p></div>
	<?php endif; ?>
	<ul class="subsubsub">
		<?php
		$links = array();
		foreach ( $tabs as $key => $label ) {
			$links[] = sprintf( '<li><a href="%s"%s>%s</a></li>', esc_url( add_query_arg( array( 'page' => CD_Reports::PAGE_SLUG, 'status' => $key ), admin_url( 'admin.php' ) ) ), $status === $key ? ' class="current"' : '', esc_html( $label ) );
		}
		echo implode( ' | ', $links ); // phpcs:ignore -- escaped above.
		?>
	</ul>
	<?php if ( isset( $_GET['cd_bulk'] ) ) : ?>
		<?php /* translators: %d: number of reports changed or deleted */ ?>
		<div class="notice notice-success is-dismissible"><p><?php echo esc_html( sprintf( _n( '%d report changed.', '%d reports changed.', (int) $_GET['cd_bulk'], 'city-directory' ), (int) $_GET['cd_bulk'] ) ); ?></p></div>
	<?php elseif ( isset( $_GET['cd_none'] ) ) : ?>
		<div class="notice notice-warning is-dismissible"><p><?php esc_html_e( 'Tick at least one report first.', 'city-directory' ); ?></p></div>
	<?php endif; ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="cd_report_bulk" />
		<input type="hidden" name="status" value="<?php echo esc_attr( $status ); ?>" />
		<?php wp_nonce_field( 'cd_report_bulk' ); ?>
		<p>
			<select name="bulk_action">
				<option value=""><?php esc_html_e( 'Bulk Actions', 'city-directory' ); ?></option>
				<option value="resolved"><?php esc_html_e( 'Mark Resolved', 'city-directory' ); ?></option>
				<option value="dismissed"><?php esc_html_e( 'Dismiss', 'city-directory' ); ?></option>
				<option value="new"><?php esc_html_e( 'Reopen', 'city-directory' ); ?></option>
				<option value="delete"><?php esc_html_e( 'Delete', 'city-directory' ); ?></option>
			</select>
			<button type="submit" class="button" onclick="var f=this.form; if(!f.bulk_action.value){alert('<?php echo esc_js( __( 'Choose a bulk action first.', 'city-directory' ) ); ?>');return false;} if(f.bulk_action.value==='delete'){return confirm('<?php echo esc_js( __( 'Delete the ticked reports?', 'city-directory' ) ); ?>');}"><?php esc_html_e( 'Apply to Ticked', 'city-directory' ); ?></button>
			<button type="submit" name="cd_delete_view" value="1" class="button button-link-delete" onclick="return confirm('<?php echo esc_js( 'all' === $status ? __( 'Delete EVERY report, in every tab? This cannot be undone.', 'city-directory' ) : sprintf( /* translators: %s: tab name */ __( 'Delete EVERY report in the "%s" tab, including any not shown on this screen? This cannot be undone.', 'city-directory' ), $tabs[ $status ] ) ); ?>');"><?php echo esc_html( 'all' === $status ? __( 'Delete All Reports', 'city-directory' ) : __( 'Delete All In This Tab', 'city-directory' ) ); ?></button>
		</p>
	<table class="widefat striped">
		<thead>
			<tr>
				<td class="manage-column column-cb check-column"><input type="checkbox" onclick="document.querySelectorAll('.cd-report-cb').forEach(function(c){c.checked=this.checked;}.bind(this));" aria-label="<?php esc_attr_e( 'Select all reports', 'city-directory' ); ?>" /></td>
				<th><?php esc_html_e( 'Listing', 'city-directory' ); ?></th>
				<th><?php esc_html_e( 'Reason', 'city-directory' ); ?></th>
				<th><?php esc_html_e( 'Details', 'city-directory' ); ?></th>
				<th><?php esc_html_e( 'Reported by', 'city-directory' ); ?></th>
				<th><?php esc_html_e( 'Date', 'city-directory' ); ?></th>
				<th><?php esc_html_e( 'Status', 'city-directory' ); ?></th>
				<th></th>
			</tr>
		</thead>
		<tbody>
			<?php if ( ! $reports ) : ?>
				<tr><td colspan="8"><?php esc_html_e( 'No reports here.', 'city-directory' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $reports as $report ) : ?>
				<?php $listing = get_post( $report['listing_id'] ); ?>
				<tr>
					<th scope="row" class="check-column"><input type="checkbox" class="cd-report-cb" name="report_ids[]" value="<?php echo esc_attr( $report['id'] ); ?>" /></th>
					<td>
						<?php if ( $listing ) : ?>
							<strong><a href="<?php echo esc_url( get_edit_post_link( $listing ) ); ?>"><?php echo esc_html( $listing->post_title ); ?></a></strong>
							<br /><a href="<?php echo esc_url( get_permalink( $listing ) ); ?>"><?php esc_html_e( 'View', 'city-directory' ); ?></a>
						<?php else : ?>
							<?php esc_html_e( '(deleted)', 'city-directory' ); ?>
						<?php endif; ?>
					</td>
					<td><?php echo esc_html( $reasons[ $report['reason'] ] ?? $report['reason'] ); ?></td>
					<td><?php echo esc_html( $report['message'] ); ?></td>
					<td><?php echo esc_html( $report['reporter_name'] ); ?><br /><a href="mailto:<?php echo esc_attr( $report['reporter_email'] ); ?>"><?php echo esc_html( $report['reporter_email'] ); ?></a></td>
					<td><?php echo esc_html( mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $report['created_at'] ) ); ?></td>
					<td><?php echo esc_html( $tabs[ $report['status'] ] ?? $report['status'] ); ?></td>
					<td>
						<?php if ( 'new' === $report['status'] ) : ?>
							<a class="button button-small" href="<?php echo esc_url( $action_url( $report['id'], 'resolved' ) ); ?>"><?php esc_html_e( 'Resolved', 'city-directory' ); ?></a>
							<a class="button button-small" href="<?php echo esc_url( $action_url( $report['id'], 'dismissed' ) ); ?>"><?php esc_html_e( 'Dismiss', 'city-directory' ); ?></a>
						<?php else : ?>
							<a class="button button-small" href="<?php echo esc_url( $action_url( $report['id'], 'new' ) ); ?>"><?php esc_html_e( 'Reopen', 'city-directory' ); ?></a>
						<?php endif; ?>
						<a class="button-link-delete" href="<?php echo esc_url( $action_url( $report['id'], 'delete' ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Delete this report?', 'city-directory' ) ); ?>');"><?php esc_html_e( 'Delete', 'city-directory' ); ?></a>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	</form>
</div>

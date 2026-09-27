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
	<table class="widefat striped">
		<thead>
			<tr>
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
				<tr><td colspan="7"><?php esc_html_e( 'No reports here.', 'city-directory' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $reports as $report ) : ?>
				<?php $listing = get_post( $report['listing_id'] ); ?>
				<tr>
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
</div>

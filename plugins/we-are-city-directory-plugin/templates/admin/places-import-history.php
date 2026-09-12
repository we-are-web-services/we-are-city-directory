<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var array $history */
/** @var array $counts */
?>
<div class="wrap">
	<h1><?php esc_html_e( 'Places Import History', 'city-directory' ); ?></h1>

	<?php if ( isset( $_GET['published'] ) ) : ?>
		<div class="notice notice-success is-dismissible">
			<p>
				<?php
				printf(
					/* translators: %d: number of listings published */
					esc_html__( '%d listing(s) published.', 'city-directory' ),
					(int) $_GET['published']
				);
				?>
			</p>
		</div>
	<?php elseif ( isset( $_GET['cleared'] ) ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Import history cleared.', 'city-directory' ); ?></p></div>
	<?php endif; ?>

	<p class="description">
		<?php
		printf(
			/* translators: 1: total imports, 2: successful imports, 3: errors */
			esc_html__( '%1$d total record(s) — %2$d imported, %3$d errors.', 'city-directory' ),
			(int) $counts['total'],
			(int) $counts['imported'],
			(int) $counts['errors']
		);
		?>
	</p>

	<?php if ( ! empty( $history ) ) : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin-right:8px;">
			<?php wp_nonce_field( 'cd_places_import_bulk_publish' ); ?>
			<input type="hidden" name="action" value="cd_places_import_bulk_publish" />
			<select name="post_type">
				<?php foreach ( CD_Directory_Types::all( false ) as $type ) : ?>
					<option value="<?php echo esc_attr( $type['post_type'] ); ?>"><?php echo esc_html( $type['name_plural'] ); ?></option>
				<?php endforeach; ?>
			</select>
			<?php submit_button( __( 'Publish All Drafts of This Type', 'city-directory' ), 'secondary', 'submit', false ); ?>
		</form>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;" onsubmit="return confirm('<?php echo esc_js( __( 'Clear all import history? Existing listings are not deleted, but re-running an import could create duplicates.', 'city-directory' ) ); ?>');">
			<?php wp_nonce_field( 'cd_places_import_clear_history' ); ?>
			<input type="hidden" name="action" value="cd_places_import_clear_history" />
			<button type="submit" class="button-link" style="color:#b32d2e;"><?php esc_html_e( 'Clear All History', 'city-directory' ); ?></button>
		</form>
	<?php endif; ?>

	<table class="widefat striped" style="margin-top:16px;">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Business', 'city-directory' ); ?></th>
				<th><?php esc_html_e( 'Status', 'city-directory' ); ?></th>
				<th><?php esc_html_e( 'Post', 'city-directory' ); ?></th>
				<th><?php esc_html_e( 'Message', 'city-directory' ); ?></th>
				<th><?php esc_html_e( 'Date', 'city-directory' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php if ( empty( $history ) ) : ?>
				<tr><td colspan="5"><?php esc_html_e( 'No imports yet.', 'city-directory' ); ?></td></tr>
			<?php else : ?>
				<?php foreach ( $history as $row ) : ?>
					<tr>
						<td><strong><?php echo esc_html( $row->business_name ); ?></strong></td>
						<td><?php echo esc_html( $row->status ); ?></td>
						<td><?php echo $row->post_id ? '<a href="' . esc_url( get_edit_post_link( $row->post_id ) ) . '">#' . (int) $row->post_id . '</a>' : '—'; ?></td>
						<td><?php echo esc_html( $row->message ); ?></td>
						<td><?php echo esc_html( $row->imported_at ); ?></td>
					</tr>
				<?php endforeach; ?>
			<?php endif; ?>
		</tbody>
	</table>
</div>

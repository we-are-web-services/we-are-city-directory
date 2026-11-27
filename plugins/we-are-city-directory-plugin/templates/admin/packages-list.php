<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var array $packages */
?>
<div class="wrap">
	<h1><?php esc_html_e( 'Listing Packages', 'city-directory' ); ?></h1>

	<?php if ( isset( $_GET['saved'] ) ) : ?>
		<div class="notice notice-success"><p><?php esc_html_e( 'Package saved.', 'city-directory' ); ?></p></div>
	<?php endif; ?>
	<?php if ( isset( $_GET['deleted'] ) ) : ?>
		<div class="notice notice-success"><p><?php esc_html_e( 'Package deleted.', 'city-directory' ); ?></p></div>
	<?php endif; ?>

	<?php if ( ! CD_Stripe::is_configured() ) : ?>
		<div class="notice notice-warning">
			<p><?php esc_html_e( 'No Stripe secret key configured yet — you can still create the free package, but paid packages need a Stripe key first (Settings → City Directory).', 'city-directory' ); ?></p>
		</div>
	<?php endif; ?>

	<table class="wp-list-table widefat fixed striped">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Name', 'city-directory' ); ?></th>
				<th><?php esc_html_e( 'Price', 'city-directory' ); ?></th>
				<th><?php esc_html_e( 'Features', 'city-directory' ); ?></th>
				<th><?php esc_html_e( 'Active', 'city-directory' ); ?></th>
				<th></th>
			</tr>
		</thead>
		<tbody>
			<?php if ( empty( $packages ) ) : ?>
				<tr><td colspan="5"><?php esc_html_e( 'No packages yet — add one below.', 'city-directory' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $packages as $package ) : ?>
				<tr>
					<td><strong><?php echo esc_html( $package['name'] ); ?></strong><?php echo CD_Packages::is_default( $package['id'] ) ? ' <span class="cd-default-badge" style="margin-left:6px;padding:1px 8px;border-radius:10px;background:#f0f6fc;color:#135e96;font-size:12px;font-weight:normal;">' . esc_html__( 'Default', 'city-directory' ) . '</span>' : ''; ?></td>
					<td>
						<?php if ( CD_Packages::is_free( $package ) ) : ?>
							<?php esc_html_e( 'Free', 'city-directory' ); ?>
						<?php else : ?>
							<?php
							printf(
								'$%s / %s',
								esc_html( number_format_i18n( $package['price_cents'] / 100, 2 ) ),
								esc_html( 'year' === $package['billing_interval'] ? __( 'year', 'city-directory' ) : __( 'month', 'city-directory' ) )
							);
							?>
						<?php endif; ?>
					</td>
					<td>
						<?php
						$features    = array();
						$badge_ids   = $package['badge_term_ids'] ? array_map( 'absint', (array) json_decode( $package['badge_term_ids'], true ) ) : array();
						$badge_names = array();
						foreach ( $badge_ids as $badge_id ) {
							$badge_term = get_term( $badge_id, CD_Badges::TAXONOMY );
							if ( $badge_term && ! is_wp_error( $badge_term ) ) {
								$badge_names[] = $badge_term->name;
							}
						}
						if ( $badge_names ) {
							$features[] = implode( '/', $badge_names ) . ' ' . __( 'badge', 'city-directory' );
						}
						$limit_label = CD_Packages::limit_label( $package );
						if ( '' !== $limit_label ) {
							/* translators: %s: e.g. "3 per week" */
							$features[] = sprintf( __( 'limit %s per user', 'city-directory' ), $limit_label );
						}
						echo esc_html( $features ? implode( ', ', $features ) : '—' );
						?>
					</td>
					<td><?php echo $package['active'] ? esc_html__( 'Yes', 'city-directory' ) : esc_html__( 'No', 'city-directory' ); ?></td>
					<td>
						<a href="<?php echo esc_url( add_query_arg( 'edit', $package['id'] ) ); ?>"><?php esc_html_e( 'Edit', 'city-directory' ); ?></a>
						<?php if ( ! CD_Packages::is_default( $package['id'] ) ) : ?>
						&nbsp;|&nbsp;
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline"
							onsubmit="return confirm('<?php echo esc_js( __( 'Delete this package? This cannot be undone.', 'city-directory' ) ); ?>');">
							<?php wp_nonce_field( 'cd_delete_package' ); ?>
							<input type="hidden" name="action" value="cd_delete_package" />
							<input type="hidden" name="id" value="<?php echo esc_attr( $package['id'] ); ?>" />
							<button type="submit" class="button-link" style="color:#b32d2e;"><?php esc_html_e( 'Delete', 'city-directory' ); ?></button>
						</form>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
</div>

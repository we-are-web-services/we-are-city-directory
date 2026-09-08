<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var array|null $editing */
$p = $editing ?: array(
	'id'               => 0,
	'name'             => '',
	'description'      => '',
	'price_cents'      => 0,
	'billing_interval' => 'month',
	'is_featured'      => 0,
	'max_categories'   => 0,
	'active'           => 1,
	'sort_order'       => 0,
);
?>
<div class="wrap">
	<h2><?php echo $editing ? esc_html__( 'Edit Package', 'city-directory' ) : esc_html__( 'Add Package', 'city-directory' ); ?></h2>

	<?php if ( $editing && ! CD_Packages::is_free( $editing ) ) : ?>
		<p class="description"><?php esc_html_e( 'Changing the price or billing interval on a paid package creates a new Stripe Price automatically — existing subscribers keep their current price until they renew or change plans.', 'city-directory' ); ?></p>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'cd_save_package' ); ?>
		<input type="hidden" name="action" value="cd_save_package" />
		<input type="hidden" name="id" value="<?php echo esc_attr( $p['id'] ); ?>" />

		<table class="form-table">
			<tr>
				<th><label for="cd_pkg_name"><?php esc_html_e( 'Name', 'city-directory' ); ?></label></th>
				<td><input type="text" id="cd_pkg_name" name="name" class="regular-text" required value="<?php echo esc_attr( $p['name'] ); ?>" /></td>
			</tr>
			<tr>
				<th><label for="cd_pkg_description"><?php esc_html_e( 'Description', 'city-directory' ); ?></label></th>
				<td><textarea id="cd_pkg_description" name="description" rows="3" class="large-text"><?php echo esc_textarea( $p['description'] ); ?></textarea></td>
			</tr>
			<tr>
				<th><label for="cd_pkg_price"><?php esc_html_e( 'Price (USD)', 'city-directory' ); ?></label></th>
				<td>
					<input type="number" id="cd_pkg_price" name="price" min="0" step="0.01" value="<?php echo esc_attr( number_format( $p['price_cents'] / 100, 2, '.', '' ) ); ?>" />
					<p class="description"><?php esc_html_e( 'Set to 0 for a free package (no Stripe involved at all).', 'city-directory' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label for="cd_pkg_interval"><?php esc_html_e( 'Billing Interval', 'city-directory' ); ?></label></th>
				<td>
					<select id="cd_pkg_interval" name="billing_interval">
						<option value="month" <?php selected( $p['billing_interval'], 'month' ); ?>><?php esc_html_e( 'Monthly', 'city-directory' ); ?></option>
						<option value="year" <?php selected( $p['billing_interval'], 'year' ); ?>><?php esc_html_e( 'Yearly', 'city-directory' ); ?></option>
					</select>
					<p class="description"><?php esc_html_e( 'Ignored for a free (0.00) package.', 'city-directory' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Features', 'city-directory' ); ?></th>
				<td>
					<label><input type="checkbox" name="is_featured" value="1" <?php checked( 1, (int) $p['is_featured'] ); ?> /> <?php esc_html_e( 'Featured placement (boosted search ranking + badge)', 'city-directory' ); ?></label>
					<br /><br />
					<label for="cd_pkg_max_categories"><?php esc_html_e( 'Max categories per listing (0 = unlimited)', 'city-directory' ); ?></label><br />
					<input type="number" id="cd_pkg_max_categories" name="max_categories" min="0" value="<?php echo esc_attr( $p['max_categories'] ); ?>" style="width:80px" />
				</td>
			</tr>
			<tr>
				<th><label for="cd_pkg_sort_order"><?php esc_html_e( 'Sort Order', 'city-directory' ); ?></label></th>
				<td><input type="number" id="cd_pkg_sort_order" name="sort_order" min="0" value="<?php echo esc_attr( $p['sort_order'] ); ?>" style="width:80px" /></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Active', 'city-directory' ); ?></th>
				<td><label><input type="checkbox" name="active" value="1" <?php checked( 1, (int) $p['active'] ); ?> /> <?php esc_html_e( 'Available for new submissions', 'city-directory' ); ?></label></td>
			</tr>
		</table>

		<?php submit_button( $editing ? __( 'Update Package', 'city-directory' ) : __( 'Add Package', 'city-directory' ) ); ?>
	</form>
</div>

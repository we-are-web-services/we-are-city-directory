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
	'badge_term_ids'   => null,
	'active'           => 1,
	'sort_order'       => 0,
	'post_limit'       => 0,
	'max_photos'       => 10,
);
$selected_badge_ids = $p['badge_term_ids'] ? array_map( 'absint', (array) json_decode( $p['badge_term_ids'], true ) ) : array();
$all_badges         = CD_Badges::badges_with_source( 'package' ); // Only badges set to accept packages (Phase 47).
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
					<?php if ( CD_Packages::is_default( $p['id'] ) ) : ?>
						<input type="number" id="cd_pkg_price" name="price" min="0" step="0.01" value="0.00" readonly />
						<p class="description"><?php esc_html_e( 'This is the default package that new custom post types and listings start on, so it always stays free.', 'city-directory' ); ?></p>
					<?php else : ?>
						<input type="number" id="cd_pkg_price" name="price" min="0" step="0.01" value="<?php echo esc_attr( number_format( $p['price_cents'] / 100, 2, '.', '' ) ); ?>" />
						<p class="description"><?php esc_html_e( 'Set to 0 for a free package (no Stripe involved at all).', 'city-directory' ); ?></p>
					<?php endif; ?>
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
				<th><?php esc_html_e( 'Badges Granted', 'city-directory' ); ?></th>
				<td>
					<?php if ( empty( $all_badges ) || is_wp_error( $all_badges ) ) : ?>
						<p class="description">
							<?php
							printf(
								/* translators: %s: URL to the Listing Badges term-management screen */
								wp_kses(
									__( 'No badges have been created yet. <a href="%s">Add one</a> (e.g. "Featured", "Sponsored") to be able to grant it here.', 'city-directory' ),
									array( 'a' => array( 'href' => array() ) )
								),
								esc_url( admin_url( 'edit-tags.php?taxonomy=' . CD_Badges::TAXONOMY . '&post_type=' . CD_Directory_Types::default_post_type() ) )
							);
							?>
						</p>
					<?php else : ?>
						<?php foreach ( $all_badges as $badge ) : ?>
							<label>
								<input type="checkbox" name="badges[]" value="<?php echo esc_attr( $badge->term_id ); ?>" <?php checked( in_array( (int) $badge->term_id, $selected_badge_ids, true ) ); ?> />
								<?php echo esc_html( $badge->name ); ?>
							</label><br />
						<?php endforeach; ?>
						<p class="description"><?php esc_html_e( 'A listing on this package gets exactly these badges (replacing whatever it had before). Manage the badges under Listing Badges. To list badge holders first, add the badge as a sort option on a type\'s Sorting & Layout screen.', 'city-directory' ); ?></p>
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<th><label for="cd_pkg_sort_order"><?php esc_html_e( 'Sort Order', 'city-directory' ); ?></label></th>
				<td><input type="number" id="cd_pkg_sort_order" name="sort_order" min="0" value="<?php echo esc_attr( $p['sort_order'] ); ?>" style="width:80px" /></td>
			</tr>
			<tr>
				<th><label for="cd_pkg_post_limit"><?php esc_html_e( 'Posts per week', 'city-directory' ); ?></label></th>
				<td>
					<input type="number" id="cd_pkg_post_limit" name="post_limit" min="0" max="65535" value="<?php echo esc_attr( (int) ( $p['post_limit'] ?? 0 ) ); ?>" style="width:80px" />
					<p class="description"><?php esc_html_e( 'How many updates (Posts) a user can publish per week from listings on this package. 0 means unlimited. The week is a rolling 7 days. Administrators are never limited.', 'city-directory' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Offered for these types', 'city-directory' ); ?></th>
				<td>
					<input type="hidden" name="cd_types_submitted" value="1" />
					<?php $cd_is_default_pkg = (bool) CD_Packages::is_default( $p['id'] ); ?>
					<?php foreach ( CD_Directory_Types::all( false ) as $cd_type_row ) : ?>
						<?php $cd_offered = $editing && CD_Packages::is_offered_for_type( (int) $p['id'], $cd_type_row['post_type'] ); // A new package starts offered nowhere. ?>
						<label style="display:inline-block;margin:0 16px 4px 0">
							<input type="checkbox" name="offered_types[]" value="<?php echo esc_attr( $cd_type_row['post_type'] ); ?>" <?php checked( $cd_offered || $cd_is_default_pkg ); ?> <?php disabled( $cd_is_default_pkg ); ?> />
							<?php echo esc_html( $cd_type_row['name_plural'] ); ?>
						</label>
					<?php endforeach; ?>
					<p class="description"><?php esc_html_e( 'Which custom post types can choose this package. A new package starts with every box unticked, so it shows nowhere until you tick a type. To give one type its own tier (its own price, badges, posts and photos), create a package for it and tick only that type here. Each type\'s edit screen shows the same ticks. The default package is always offered everywhere.', 'city-directory' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label for="cd_pkg_max_photos"><?php esc_html_e( 'Additional photos', 'city-directory' ); ?></label></th>
				<td>
					<input type="number" id="cd_pkg_max_photos" name="max_photos" min="0" max="100" value="<?php echo esc_attr( (int) ( $p['max_photos'] ?? 0 ) ); ?>" style="width:80px" />
					<p class="description"><?php esc_html_e( 'How many Additional Images a listing on this package can have, on top of its Featured Image. 0 means none: the Additional Images row is hidden for this package. The row itself is still named and placed in each type\'s Custom Fields.', 'city-directory' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Active', 'city-directory' ); ?></th>
				<td><label><input type="checkbox" name="active" value="1" <?php checked( 1, (int) $p['active'] ); ?> /> <?php esc_html_e( 'Available for new submissions', 'city-directory' ); ?></label></td>
			</tr>
		</table>

		<?php submit_button( $editing ? __( 'Update Package', 'city-directory' ) : __( 'Add Package', 'city-directory' ) ); ?>
	</form>
</div>

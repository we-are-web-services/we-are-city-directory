<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var array $types */
/** @var string $current_post_type */
/** @var array $fields */
?>
<div class="wrap">
	<h1><?php esc_html_e( 'Custom Fields', 'city-directory' ); ?></h1>

	<?php if ( isset( $_GET['saved'] ) ) : ?>
		<div class="notice notice-success"><p><?php esc_html_e( 'Field added.', 'city-directory' ); ?></p></div>
	<?php elseif ( isset( $_GET['deleted'] ) ) : ?>
		<div class="notice notice-success"><p><?php esc_html_e( 'Field deleted.', 'city-directory' ); ?></p></div>
	<?php endif; ?>

	<form method="get">
		<input type="hidden" name="page" value="<?php echo esc_attr( CD_Custom_Fields::PAGE_SLUG ); ?>" />
		<label for="cd_type"><?php esc_html_e( 'Directory Type:', 'city-directory' ); ?></label>
		<select id="cd_type" name="cd_type" onchange="this.form.submit()">
			<?php foreach ( $types as $type ) : ?>
				<option value="<?php echo esc_attr( $type['post_type'] ); ?>" <?php selected( $current_post_type, $type['post_type'] ); ?>><?php echo esc_html( $type['name_plural'] ); ?></option>
			<?php endforeach; ?>
		</select>
	</form>

	<?php if ( ! $current_post_type ) : ?>
		<p><?php esc_html_e( 'Add a directory type first.', 'city-directory' ); ?></p>
	<?php else : ?>

	<table class="widefat striped" style="margin-top:16px;">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Label', 'city-directory' ); ?></th>
				<th><?php esc_html_e( 'Field Key', 'city-directory' ); ?></th>
				<th><?php esc_html_e( 'Type', 'city-directory' ); ?></th>
				<th><?php esc_html_e( 'Required', 'city-directory' ); ?></th>
				<th><?php esc_html_e( 'Searchable', 'city-directory' ); ?></th>
				<th><?php esc_html_e( 'Actions', 'city-directory' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php if ( empty( $fields ) ) : ?>
				<tr><td colspan="6"><?php esc_html_e( 'No custom fields yet for this type.', 'city-directory' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $fields as $field ) : ?>
				<tr>
					<td><?php echo esc_html( $field['label'] ); ?></td>
					<td><code><?php echo esc_html( $field['field_key'] ); ?></code></td>
					<td><?php echo esc_html( CD_Custom_Fields::field_types()[ $field['field_type'] ] ?? $field['field_type'] ); ?></td>
					<td><?php echo $field['is_required'] ? esc_html__( 'Yes', 'city-directory' ) : '—'; ?></td>
					<td><?php echo $field['is_searchable'] ? esc_html__( 'Yes', 'city-directory' ) : '—'; ?></td>
					<td>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Delete this field? Its stored data is dropped along with it and cannot be recovered.', 'city-directory' ) ); ?>');">
							<?php wp_nonce_field( 'cd_delete_field' ); ?>
							<input type="hidden" name="action" value="cd_delete_field" />
							<input type="hidden" name="id" value="<?php echo esc_attr( $field['id'] ); ?>" />
							<button type="submit" class="button-link" style="color:#b32d2e;"><?php esc_html_e( 'Delete', 'city-directory' ); ?></button>
						</form>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<h2><?php esc_html_e( 'Add Field', 'city-directory' ); ?></h2>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'cd_save_field' ); ?>
		<input type="hidden" name="action" value="cd_save_field" />
		<input type="hidden" name="post_type" value="<?php echo esc_attr( $current_post_type ); ?>" />

		<table class="form-table">
			<tr>
				<th><label for="label"><?php esc_html_e( 'Label', 'city-directory' ); ?></label></th>
				<td><input type="text" id="label" name="label" class="regular-text" placeholder="<?php esc_attr_e( 'e.g. Parking Details', 'city-directory' ); ?>" required /></td>
			</tr>
			<tr>
				<th><label for="field_type"><?php esc_html_e( 'Field Type', 'city-directory' ); ?></label></th>
				<td>
					<select id="field_type" name="field_type" required>
						<?php foreach ( CD_Custom_Fields::field_types() as $value => $label ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>"><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th><label for="options"><?php esc_html_e( 'Dropdown Options', 'city-directory' ); ?></label></th>
				<td>
					<textarea id="options" name="options" rows="4" class="regular-text" placeholder="<?php esc_attr_e( "One option per line — only used for Dropdown fields", 'city-directory' ); ?>"></textarea>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Required', 'city-directory' ); ?></th>
				<td><label><input type="checkbox" name="is_required" value="1" /> <?php esc_html_e( 'Must be filled in on submission', 'city-directory' ); ?></label></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Searchable', 'city-directory' ); ?></th>
				<td><label><input type="checkbox" name="is_searchable" value="1" /> <?php esc_html_e( 'Show as a filter on the search form', 'city-directory' ); ?></label>
					<p class="description"><?php esc_html_e( 'Not available for Checkbox or Weekly Hours fields — there\'s no sensible way to filter by either.', 'city-directory' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label for="sort_order"><?php esc_html_e( 'Sort Order', 'city-directory' ); ?></label></th>
				<td><input type="number" id="sort_order" name="sort_order" value="<?php echo esc_attr( count( $fields ) ); ?>" /></td>
			</tr>
		</table>
		<?php submit_button( __( 'Add Field', 'city-directory' ) ); ?>
		<p class="description"><?php esc_html_e( 'The field type and internal key can\'t be changed once added — delete and re-add the field instead.', 'city-directory' ); ?></p>
	</form>

	<?php endif; ?>
</div>

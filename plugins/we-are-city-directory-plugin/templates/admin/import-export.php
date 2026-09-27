<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var array $types */
/** @var string $current_post_type */
?>
<div class="wrap">
	<h1><?php esc_html_e( 'Import / Export', 'city-directory' ); ?></h1>

	<?php if ( empty( $types ) ) : ?>
		<p><?php esc_html_e( 'No custom post types exist yet.', 'city-directory' ); ?></p>
	<?php else : ?>
		<h2><?php esc_html_e( 'Export', 'city-directory' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Downloads every listing of the chosen custom post type as a CSV file.', 'city-directory' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'cd_export_csv' ); ?>
			<input type="hidden" name="action" value="cd_export_csv" />
			<select name="post_type">
				<?php foreach ( $types as $type ) : ?>
					<option value="<?php echo esc_attr( $type['post_type'] ); ?>"><?php echo esc_html( $type['name_plural'] ); ?></option>
				<?php endforeach; ?>
			</select>
			<?php submit_button( __( 'Download CSV', 'city-directory' ), 'secondary', 'submit', false ); ?>
		</form>

		<hr />

		<h2><?php esc_html_e( 'Import', 'city-directory' ); ?></h2>
		<p class="description">
			<?php esc_html_e( 'Every imported row always creates a brand-new listing — importing never edits or overwrites an existing one.', 'city-directory' ); ?>
		</p>
		<form id="cd-import-upload-form">
			<table class="form-table">
				<tr>
					<th><label for="cd_import_post_type"><?php esc_html_e( 'Custom Post Type', 'city-directory' ); ?></label></th>
					<td>
						<select id="cd_import_post_type" name="post_type">
							<?php foreach ( $types as $type ) : ?>
								<option value="<?php echo esc_attr( $type['post_type'] ); ?>" <?php selected( $current_post_type, $type['post_type'] ); ?>><?php echo esc_html( $type['name_plural'] ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th><label for="cd_import_file"><?php esc_html_e( 'CSV File', 'city-directory' ); ?></label></th>
					<td><input type="file" id="cd_import_file" accept=".csv" required /></td>
				</tr>
			</table>
			<?php submit_button( __( 'Upload & Preview', 'city-directory' ), 'secondary', 'submit', false ); ?>
		</form>

		<div id="cd-import-mapping" class="cd-import-mapping" hidden></div>
	<?php endif; ?>
	<?php CD_Site_Setup::render_section(); ?>
</div>

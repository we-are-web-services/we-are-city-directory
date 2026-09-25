<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var array      $sections Section => entries (CD_Field_Library::by_section()). */
/** @var array|null $editing  The entry being edited, if any. */

$cd_field_types = CD_Custom_Fields::field_types();
?>
<div class="wrap cd-field-library-wrap">
	<h1><?php esc_html_e( 'Field Master List', 'city-directory' ); ?></h1>
	<p class="description" style="max-width:760px">
		<?php esc_html_e( 'The fields every custom post type can pick from. Open a type\'s Custom Fields (in its own sidebar menu, e.g. Listings → Custom Fields) and click one of these to add it to that type\'s form, where you can rename it. Adding copies the field, so changes here don\'t affect types that already added it.', 'city-directory' ); ?>
	</p>

	<?php if ( isset( $_GET['saved'] ) ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Saved.', 'city-directory' ); ?></p></div>
	<?php elseif ( isset( $_GET['deleted'] ) ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Removed from the Master List.', 'city-directory' ); ?></p></div>
	<?php endif; ?>

	<div class="cd-field-library-layout">
		<div>
			<?php foreach ( CD_Field_Library::section_labels() as $section_key => $section_label ) : ?>
				<h2><?php echo esc_html( $section_label ); ?></h2>
				<?php if ( empty( $sections[ $section_key ] ) ) : ?>
					<p class="description">
						<?php 'custom' === $section_key ? esc_html_e( 'None yet — add your own with the form.', 'city-directory' ) : esc_html_e( 'None.', 'city-directory' ); ?>
					</p>
					<?php continue; ?>
				<?php endif; ?>
				<table class="widefat striped cd-library-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Field', 'city-directory' ); ?></th>
							<th><?php esc_html_e( 'Type', 'city-directory' ); ?></th>
							<th><?php esc_html_e( 'Options / Help', 'city-directory' ); ?></th>
							<th><?php esc_html_e( 'Actions', 'city-directory' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $sections[ $section_key ] as $entry ) : ?>
							<tr>
								<td><span class="dashicons <?php echo esc_attr( CD_Custom_Fields::type_icon( $entry['field_type'] ) ); ?>" aria-hidden="true"></span> <strong><?php echo esc_html( $entry['label'] ); ?></strong></td>
								<td><?php echo esc_html( $cd_field_types[ $entry['field_type'] ] ?? $entry['field_type'] ); ?></td>
								<td>
									<?php if ( $entry['options'] ) : ?><?php echo esc_html( implode( ', ', $entry['options'] ) ); ?><br /><?php endif; ?>
									<?php if ( $entry['help_text'] ) : ?><span class="description"><?php echo esc_html( $entry['help_text'] ); ?></span><?php endif; ?>
								</td>
								<td>
									<a href="<?php echo esc_url( add_query_arg( array( 'page' => CD_Field_Library::PAGE_SLUG, 'edit' => $entry['id'] ), admin_url( 'admin.php' ) ) ); ?>"><?php esc_html_e( 'Edit', 'city-directory' ); ?></a>
									<?php if ( ! in_array( $entry['field_type'], CD_Custom_Fields::PREDEFINED_ONLY_TYPES, true ) ) : ?>
									|
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline" onsubmit="return confirm('<?php echo esc_js( __( 'Remove this field from the Master List? Types that already added it keep their copy.', 'city-directory' ) ); ?>');">
										<?php wp_nonce_field( 'cd_delete_library_field' ); ?>
										<input type="hidden" name="action" value="cd_delete_library_field" />
										<input type="hidden" name="id" value="<?php echo esc_attr( $entry['id'] ); ?>" />
										<button type="submit" class="button-link" style="color:#b32d2e"><?php esc_html_e( 'Remove', 'city-directory' ); ?></button>
									</form>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endforeach; ?>
		</div>

		<div class="cd-fields-panel">
			<h2><?php echo $editing ? esc_html__( 'Edit Field', 'city-directory' ) : esc_html__( 'Add a Field to the Master List', 'city-directory' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'cd_save_library_field' ); ?>
				<input type="hidden" name="action" value="cd_save_library_field" />
				<?php if ( $editing ) : ?><input type="hidden" name="id" value="<?php echo esc_attr( $editing['id'] ); ?>" /><?php endif; ?>
				<p>
					<label for="cd-lib-label"><strong><?php esc_html_e( 'Label', 'city-directory' ); ?></strong></label><br />
					<input type="text" id="cd-lib-label" name="label" class="regular-text" required placeholder="<?php esc_attr_e( 'Field Label', 'city-directory' ); ?>" value="<?php echo esc_attr( $editing['label'] ?? '' ); ?>" />
				</p>
				<p>
					<label for="cd-lib-type"><strong><?php esc_html_e( 'Field Type', 'city-directory' ); ?></strong></label><br />
					<select id="cd-lib-type" name="field_type" required>
						<?php foreach ( $cd_field_types as $value => $label ) : ?>
							<?php if ( in_array( $value, CD_Custom_Fields::PREDEFINED_ONLY_TYPES, true ) && ( $editing['field_type'] ?? '' ) !== $value ) { continue; } ?>
							<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $editing['field_type'] ?? 'text', $value ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
				<p>
					<label for="cd-lib-options"><strong><?php esc_html_e( 'Options', 'city-directory' ); ?></strong></label><br />
					<textarea id="cd-lib-options" name="options" rows="4" class="regular-text" placeholder="<?php esc_attr_e( 'One per line — for Radio, Dropdown and Multi Select fields', 'city-directory' ); ?>"><?php echo esc_textarea( implode( "\n", (array) ( $editing['options'] ?? array() ) ) ); ?></textarea>
				</p>
				<p>
					<label for="cd-lib-help"><strong><?php esc_html_e( 'Help Text', 'city-directory' ); ?></strong></label><br />
					<input type="text" id="cd-lib-help" name="help_text" class="regular-text" placeholder="<?php esc_attr_e( 'Optional hint shown under the field', 'city-directory' ); ?>" value="<?php echo esc_attr( $editing['help_text'] ?? '' ); ?>" />
				</p>
				<?php submit_button( $editing ? __( 'Save Changes', 'city-directory' ) : __( 'Add to Master List', 'city-directory' ) ); ?>
				<?php if ( $editing ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . CD_Field_Library::PAGE_SLUG ) ); ?>"><?php esc_html_e( 'Cancel', 'city-directory' ); ?></a>
				<?php endif; ?>
			</form>
		</div>
	</div>
</div>

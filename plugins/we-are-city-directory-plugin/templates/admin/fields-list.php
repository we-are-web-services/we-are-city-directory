<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var array  $types */
/** @var string $current_post_type */
/** @var array  $fields */
/** @var array  $library      Section => Master List entries (CD_Field_Library::by_section()). */
/** @var array  $core_fields  Core form field key => labels (CD_Directory_Types::core_field_labels()). */

$cd_type_row    = $current_post_type ? CD_Directory_Types::get( $current_post_type ) : null;
$cd_field_types = CD_Custom_Fields::field_types();
$cd_packages    = $current_post_type ? CD_Packages::for_type( $current_post_type, false ) : array();
$cd_settings    = $current_post_type ? CD_Directory_Types::form_settings( $current_post_type ) : array();

/**
 * "Show for packages" checkboxes: all ticked when the field is on every package (null). The hidden
 * 0 keeps the list in the POST even with every box unticked.
 */
$cd_package_boxes = static function ( $name, $selected ) use ( $cd_packages ) {
	if ( ! $cd_packages ) {
		return;
	}
	echo '<span class="cd-package-boxes"><span class="cd-package-boxes-label">' . esc_html__( 'Show for packages:', 'city-directory' ) . '</span> ';
	printf( '<input type="hidden" name="%s[]" value="0" />', esc_attr( $name ) );
	foreach ( $cd_packages as $package ) {
		printf(
			'<label><input type="checkbox" name="%1$s[]" value="%2$d" %3$s /> %4$s</label> ',
			esc_attr( $name ),
			(int) $package['id'],
			checked( null === $selected || in_array( (int) $package['id'], (array) $selected, true ), true, false ),
			esc_html( $package['name'] )
		);
	}
	echo '</span>';
};
$cd_core_icons  = array(
	'package'     => 'dashicons-money-alt',
	'title'       => 'dashicons-editor-textcolor',
	'description' => 'dashicons-editor-paragraph',
	'categories'  => 'dashicons-category',
	'location'    => 'dashicons-location',
	'photo'       => 'dashicons-format-image',
	'gallery'     => 'dashicons-format-gallery',
);
?>
<div class="wrap cd-fields-editor-wrap">
	<h1>
		<?php
		echo esc_html(
			$cd_type_row
				/* translators: %s: custom post type plural name */
				? sprintf( __( '%s — Custom Fields', 'city-directory' ), $cd_type_row['name_plural'] )
				: __( 'Custom Fields', 'city-directory' )
		);
		?>
	</h1>

	<?php if ( isset( $_GET['saved'] ) ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Form saved.', 'city-directory' ); ?></p></div>
	<?php elseif ( isset( $_GET['added'] ) ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Field added to the form. Rename it and set its options below, then Save Form.', 'city-directory' ); ?></p></div>
	<?php elseif ( isset( $_GET['deleted'] ) ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Field removed from the form.', 'city-directory' ); ?></p></div>
	<?php elseif ( isset( $_GET['exists'] ) ) : ?>
		<div class="notice notice-warning is-dismissible"><p><?php esc_html_e( 'That predefined field is already on this form.', 'city-directory' ); ?></p></div>
	<?php endif; ?>

	<?php if ( count( $types ) > 1 ) : ?>
		<p class="cd-fields-type-switch">
			<label for="cd-fields-type-select"><?php esc_html_e( 'Custom Post Type:', 'city-directory' ); ?></label>
			<select id="cd-fields-type-select" data-cd-navigate>
				<?php foreach ( $types as $type ) : ?>
					<option value="<?php echo esc_url( CD_Custom_Fields::editor_url( $type['post_type'] ) ); ?>" <?php selected( $current_post_type, $type['post_type'] ); ?>><?php echo esc_html( $type['name_plural'] ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
	<?php endif; ?>

	<?php if ( ! $current_post_type ) : ?>
		<p><?php esc_html_e( 'Add a custom post type first.', 'city-directory' ); ?></p>
	<?php else : ?>

	<div class="cd-fields-editor">

		<?php // Left: the Field Master List — click an entry to copy it onto this type's form. ?>
		<div class="cd-fields-panel cd-fields-library">
			<h2><?php esc_html_e( 'Fields', 'city-directory' ); ?></h2>
			<p class="description">
				<?php
				printf(
					/* translators: %s: link to the Field Master List */
					wp_kses( __( 'Click a field to add it to this form. Manage this list in the <a href="%s">Field Master List</a>.', 'city-directory' ), array( 'a' => array( 'href' => array() ) ) ),
					esc_url( admin_url( 'admin.php?page=' . CD_Field_Library::PAGE_SLUG ) )
				);
				?>
			</p>
			<?php foreach ( CD_Field_Library::section_labels() as $section_key => $section_label ) : ?>
				<?php if ( empty( $library[ $section_key ] ) ) { continue; } ?>
				<h3><?php echo esc_html( $section_label ); ?></h3>
				<div class="cd-library-grid">
					<?php foreach ( $library[ $section_key ] as $entry ) : ?>
						<?php $cd_on_form = CD_Field_Library::is_on_type( $entry, $current_post_type ); ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<?php wp_nonce_field( 'cd_add_library_field_to_type' ); ?>
							<input type="hidden" name="action" value="cd_add_library_field_to_type" />
							<input type="hidden" name="post_type" value="<?php echo esc_attr( $current_post_type ); ?>" />
							<input type="hidden" name="library_id" value="<?php echo esc_attr( $entry['id'] ); ?>" />
							<button type="submit" class="cd-library-item" <?php disabled( $cd_on_form ); ?> title="<?php echo esc_attr( $cd_on_form ? __( 'Already on this form', 'city-directory' ) : ( $cd_field_types[ $entry['field_type'] ] ?? $entry['field_type'] ) . ( $entry['help_text'] ? ' — ' . $entry['help_text'] : '' ) ); ?>">
								<span class="dashicons <?php echo esc_attr( CD_Custom_Fields::type_icon( $entry['field_type'] ) ); ?>" aria-hidden="true"></span>
								<span class="cd-library-item-label"><?php echo esc_html( $entry['label'] ); ?></span>
								<span class="cd-library-item-add" aria-hidden="true"><?php echo $cd_on_form ? '✓' : '+'; ?></span>
							</button>
						</form>
					<?php endforeach; ?>
				</div>
			<?php endforeach; ?>
		</div>

		<?php // Right: this type's add-listing form. ?>
		<div class="cd-fields-panel cd-fields-form">
			<h2>
				<?php
				/* translators: %s: custom post type singular name */
				echo esc_html( sprintf( __( 'Add %s Form', 'city-directory' ), $cd_type_row['name_singular'] ) );
				?>
			</h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="cd-type-form">
				<?php wp_nonce_field( 'cd_save_type_form' ); ?>
				<input type="hidden" name="action" value="cd_save_type_form" />
				<input type="hidden" name="post_type" value="<?php echo esc_attr( $current_post_type ); ?>" />

				<h3><?php esc_html_e( 'Built-in fields', 'city-directory' ); ?></h3>
				<p class="description"><?php esc_html_e( 'Always on the form, in a fixed place. Rename how each one reads to visitors, or leave it blank for the default.', 'city-directory' ); ?></p>
				<ul class="cd-form-rows cd-core-rows">
					<?php foreach ( $core_fields as $core_key => $core ) : ?>
						<li class="cd-form-row cd-core-row">
							<span class="dashicons <?php echo esc_attr( $cd_core_icons[ $core_key ] ?? 'dashicons-admin-generic' ); ?>" aria-hidden="true"></span>
							<label class="screen-reader-text" for="cd-core-<?php echo esc_attr( $core_key ); ?>"><?php echo esc_html( $core['default'] ); ?></label>
							<input type="text" id="cd-core-<?php echo esc_attr( $core_key ); ?>" name="core_labels[<?php echo esc_attr( $core_key ); ?>]" value="<?php echo esc_attr( $core['custom'] ); ?>" placeholder="<?php echo esc_attr( $core['default'] ); ?>" class="regular-text" />
							<span class="cd-row-type"><?php esc_html_e( 'built-in', 'city-directory' ); ?></span>
							<?php if ( 'gallery' === $core_key ) : ?>
								<div class="cd-core-row-settings">
									<label><?php esc_html_e( 'Max photos', 'city-directory' ); ?>
										<input type="number" name="gallery_max" min="1" max="100" value="<?php echo esc_attr( $cd_settings['gallery_max'] ); ?>" class="small-text" /></label>
									<?php $cd_package_boxes( 'gallery_packages', $cd_settings['gallery_packages'] ); ?>
								</div>
							<?php elseif ( 'photo' === $core_key ) : ?>
								<div class="cd-core-row-settings description"><?php echo esc_html( CD_Images::featured_help() ); ?></div>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>

				<h3><?php esc_html_e( 'Custom fields', 'city-directory' ); ?></h3>
				<p class="description"><?php esc_html_e( 'Drag to reorder. Click a field to rename it and set its options.', 'city-directory' ); ?></p>
				<ul class="cd-form-rows cd-custom-rows" data-cd-sortable>
					<?php if ( ! $fields ) : ?>
						<li class="cd-form-empty"><?php esc_html_e( 'No custom fields yet — click one on the left to add it.', 'city-directory' ); ?></li>
					<?php endif; ?>
					<?php foreach ( $fields as $field ) : ?>
						<?php
						$fid        = (int) $field['id'];
						$ftype      = $field['field_type'];
						$has_value  = CD_Custom_Fields::has_value( $ftype );
						$just_added = isset( $_GET['added'] ) && (int) $_GET['added'] === $fid;
						$base       = 'fields[' . $fid . ']';
						?>
						<li class="cd-form-row cd-custom-row" id="cd-field-<?php echo esc_attr( $fid ); ?>">
							<details <?php echo $just_added ? 'open' : ''; ?>>
								<summary>
									<span class="cd-drag-handle dashicons dashicons-menu" title="<?php esc_attr_e( 'Drag to reorder', 'city-directory' ); ?>" aria-hidden="true"></span>
									<span class="dashicons <?php echo esc_attr( CD_Custom_Fields::type_icon( $ftype ) ); ?>" aria-hidden="true"></span>
									<strong class="cd-row-label"><?php echo esc_html( $field['label'] ); ?></strong>
									<?php if ( ! empty( $field['is_required'] ) ) : ?><span class="cd-required">*</span><?php endif; ?>
									<span class="cd-row-type"><?php echo esc_html( $cd_field_types[ $ftype ] ?? $ftype ); ?></span>
									<?php if ( isset( $field['package_ids'] ) && null !== $field['package_ids'] ) : ?>
										<span class="cd-row-packages" title="<?php esc_attr_e( 'Only shown for some packages', 'city-directory' ); ?>">
											<?php
											$cd_names = wp_list_pluck( array_filter( $cd_packages, static fn( $p ) => in_array( (int) $p['id'], $field['package_ids'], true ) ), 'name' );
											echo esc_html( $cd_names ? implode( ', ', $cd_names ) : __( 'no packages', 'city-directory' ) );
											?>
										</span>
									<?php endif; ?>
								</summary>
								<div class="cd-row-settings">
									<p>
										<label><?php esc_html_e( 'Label (shown to visitors)', 'city-directory' ); ?><br />
										<input type="text" name="<?php echo esc_attr( $base ); ?>[label]" value="<?php echo esc_attr( $field['label'] ); ?>" class="regular-text" required /></label>
									</p>
									<?php if ( 'claimable' === $ftype ) : ?>
										<p class="description"><?php esc_html_e( 'Turns claiming on for this type: the admin screen shows "This listing can be claimed" (ticked by default) on listings nobody owns yet, and those listings show a Claim button. Remove it for a type whose listings are only ever yours.', 'city-directory' ); ?></p>
									<?php else : ?>
									<p>
										<label><?php esc_html_e( 'Help text (optional)', 'city-directory' ); ?><br />
										<input type="text" name="<?php echo esc_attr( $base ); ?>[help_text]" value="<?php echo esc_attr( $field['help_text'] ?? '' ); ?>" class="regular-text" /></label>
									</p>
									<?php endif; ?>
									<?php if ( in_array( $ftype, CD_Custom_Fields::OPTION_TYPES, true ) ) : ?>
										<p>
											<label><?php esc_html_e( 'Options (one per line)', 'city-directory' ); ?><br />
											<textarea name="<?php echo esc_attr( $base ); ?>[options]" rows="4" class="regular-text"><?php echo esc_textarea( implode( "\n", (array) $field['options'] ) ); ?></textarea></label>
										</p>
									<?php endif; ?>
									<?php if ( $has_value ) : ?>
										<p>
											<label><input type="checkbox" name="<?php echo esc_attr( $base ); ?>[is_required]" value="1" <?php checked( ! empty( $field['is_required'] ) ); ?> /> <?php esc_html_e( 'Required', 'city-directory' ); ?></label>
											<?php if ( in_array( $ftype, CD_Custom_Fields::SEARCHABLE_TYPES, true ) ) : ?>
												&nbsp; <label><input type="checkbox" name="<?php echo esc_attr( $base ); ?>[is_searchable]" value="1" <?php checked( ! empty( $field['is_searchable'] ) ); ?> /> <?php esc_html_e( 'Show as a search filter', 'city-directory' ); ?></label>
											<?php endif; ?>
										</p>
									<?php else : ?>
										<input type="hidden" name="<?php echo esc_attr( $base ); ?>[is_required]" value="" />
									<?php endif; ?>
									<?php if ( $cd_packages && 'claimable' !== $ftype ) : ?>
										<p><?php $cd_package_boxes( $base . '[packages]', $field['package_ids'] ?? null ); ?></p>
									<?php endif; ?>
									<p class="cd-row-meta">
										<?php
										/* translators: %s: internal field key */
										printf( esc_html__( 'Field key: %s', 'city-directory' ), '<code>' . esc_html( $field['field_key'] ) . '</code>' );
										?>
										<button type="submit" name="delete_field" value="<?php echo esc_attr( $fid ); ?>" class="button-link cd-remove-field" formnovalidate data-confirm="<?php echo esc_attr( $has_value ? __( 'Remove this field? Anything already entered in it on existing listings is deleted and cannot be recovered.', 'city-directory' ) : ( 'claimable' === $ftype ? __( 'Remove claiming from this type? Its listings will no longer show a Claim button.', 'city-directory' ) : __( 'Remove this section heading?', 'city-directory' ) ) ); ?>"><?php esc_html_e( 'Remove', 'city-directory' ); ?></button>
									</p>
								</div>
							</details>
						</li>
					<?php endforeach; ?>
				</ul>

				<?php submit_button( __( 'Save Form', 'city-directory' ) ); ?>
			</form>
		</div>
	</div>

	<?php endif; ?>
</div>

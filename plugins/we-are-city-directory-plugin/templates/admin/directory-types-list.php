<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var array $types */
/** @var array|null $editing */
?>
<div class="wrap">
	<h1><?php esc_html_e( 'Custom Post Types', 'city-directory' ); ?></h1>
	<p class="description">
		<?php esc_html_e( 'Each custom post type is its own listing type (like "Business" or "Event"), with its own field set and category/tag lists. Manage a type\'s own fields from Custom Fields once it exists.', 'city-directory' ); ?>
	</p>

	<?php if ( isset( $_GET['saved'] ) ) : ?>
		<div class="notice notice-success"><p><?php esc_html_e( 'Custom post type saved.', 'city-directory' ); ?></p></div>
	<?php elseif ( isset( $_GET['deleted'] ) ) : ?>
		<div class="notice notice-success"><p><?php esc_html_e( 'Custom post type deleted.', 'city-directory' ); ?></p></div>
	<?php elseif ( isset( $_GET['default_set'] ) ) : ?>
		<div class="notice notice-success"><p><?php esc_html_e( 'Default custom post type updated.', 'city-directory' ); ?></p></div>
	<?php endif; ?>

	<table class="widefat striped">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Name', 'city-directory' ); ?></th>
				<th><?php esc_html_e( 'Post Type Key', 'city-directory' ); ?></th>
				<th><?php esc_html_e( 'Slug', 'city-directory' ); ?></th>
				<th><?php esc_html_e( 'Status', 'city-directory' ); ?></th>
				<th><?php esc_html_e( 'Actions', 'city-directory' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php if ( empty( $types ) ) : ?>
				<tr><td colspan="5"><?php esc_html_e( 'No custom post types yet.', 'city-directory' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $types as $type ) : ?>
				<tr>
					<td>
						<span class="dashicons <?php echo esc_attr( $type['icon'] ?: 'dashicons-location-alt' ); ?>" aria-hidden="true"></span>
						<strong><?php echo esc_html( $type['name_plural'] ); ?></strong>
						<?php if ( $type['is_default'] ) : ?> <span class="dashicons dashicons-star-filled" title="<?php esc_attr_e( 'Default type', 'city-directory' ); ?>"></span><?php endif; ?>
						<div><?php echo esc_html( $type['name_singular'] ); ?></div>
					</td>
					<td><code><?php echo esc_html( $type['post_type'] ); ?></code></td>
					<td><code><?php echo esc_html( $type['slug'] ); ?></code></td>
					<td><?php echo $type['active'] ? esc_html__( 'Active', 'city-directory' ) : esc_html__( 'Inactive', 'city-directory' ); ?></td>
					<td>
						<a href="<?php echo esc_url( add_query_arg( array( 'page' => CD_Directory_Types::MENU_SLUG, 'edit' => $type['id'] ) ) ); ?>"><?php esc_html_e( 'Edit', 'city-directory' ); ?></a>
						|
						<a href="<?php echo esc_url( CD_Custom_Fields::editor_url( $type['post_type'] ) ); ?>"><?php esc_html_e( 'Custom Fields', 'city-directory' ); ?></a>
						<?php if ( ! $type['is_default'] ) : ?>
							|
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;">
								<?php wp_nonce_field( 'cd_set_default_directory_type' ); ?>
								<input type="hidden" name="action" value="cd_set_default_directory_type" />
								<input type="hidden" name="id" value="<?php echo esc_attr( $type['id'] ); ?>" />
								<button type="submit" class="button-link"><?php esc_html_e( 'Set as Default', 'city-directory' ); ?></button>
							</form>
						<?php endif; ?>
						|
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;" onsubmit="return confirm('<?php echo esc_js( __( 'Delete this custom post type permanently? This drops its entire field table and cannot be undone. Only possible when it has zero listings.', 'city-directory' ) ); ?>');">
							<?php wp_nonce_field( 'cd_delete_directory_type' ); ?>
							<input type="hidden" name="action" value="cd_delete_directory_type" />
							<input type="hidden" name="id" value="<?php echo esc_attr( $type['id'] ); ?>" />
							<button type="submit" class="button-link" style="color:#b32d2e;"><?php esc_html_e( 'Delete', 'city-directory' ); ?></button>
						</form>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<h2><?php echo $editing ? esc_html__( 'Edit Custom Post Type', 'city-directory' ) : esc_html__( 'Add New Custom Post Type', 'city-directory' ); ?></h2>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'cd_save_directory_type' ); ?>
		<input type="hidden" name="action" value="cd_save_directory_type" />
		<?php if ( $editing ) : ?>
			<input type="hidden" name="id" value="<?php echo esc_attr( $editing['id'] ); ?>" />
		<?php endif; ?>

		<table class="form-table">
			<tr>
				<th><label for="name_singular"><?php esc_html_e( 'Singular Name', 'city-directory' ); ?></label></th>
				<td><input type="text" id="name_singular" name="name_singular" class="regular-text" placeholder="<?php esc_attr_e( 'Business', 'city-directory' ); ?>" value="<?php echo esc_attr( $editing['name_singular'] ?? '' ); ?>" required /></td>
			</tr>
			<tr>
				<th><label for="name_plural"><?php esc_html_e( 'Plural Name', 'city-directory' ); ?></label></th>
				<td><input type="text" id="name_plural" name="name_plural" class="regular-text" placeholder="<?php esc_attr_e( 'Businesses', 'city-directory' ); ?>" value="<?php echo esc_attr( $editing['name_plural'] ?? '' ); ?>" required /></td>
			</tr>
			<tr>
				<th><label for="slug"><?php esc_html_e( 'Archive Slug', 'city-directory' ); ?></label></th>
				<td>
					<input type="text" id="slug" name="slug" class="regular-text" placeholder="<?php esc_attr_e( 'businesses', 'city-directory' ); ?>" value="<?php echo esc_attr( $editing['slug'] ?? '' ); ?>" />
					<p class="description"><?php esc_html_e( 'Leave blank to derive it from the plural name. Not editable-safe once real URLs are shared — changing it later moves the archive URL.', 'city-directory' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label for="icon"><?php esc_html_e( 'Menu Icon', 'city-directory' ); ?></label></th>
				<td>
					<?php $cd_current_icon = $editing['icon'] ?? 'dashicons-location-alt'; ?>
					<div class="cd-icon-picker" data-cd-icon-picker>
						<span class="cd-icon-preview dashicons <?php echo esc_attr( $cd_current_icon ); ?>" aria-hidden="true"></span>
						<input type="text" id="icon" name="icon" class="regular-text" placeholder="dashicons-store" value="<?php echo esc_attr( $cd_current_icon ); ?>" />
						<button type="button" class="button cd-icon-toggle" aria-expanded="false" aria-controls="cd-icon-panel"><?php esc_html_e( 'Choose Icon', 'city-directory' ); ?></button>
						<div class="cd-icon-panel" id="cd-icon-panel" hidden>
							<input type="search" class="cd-icon-search" placeholder="<?php esc_attr_e( 'Search icons (e.g. store, calendar, food)…', 'city-directory' ); ?>" aria-label="<?php esc_attr_e( 'Search icons', 'city-directory' ); ?>" />
							<div class="cd-icon-grid" role="listbox" aria-label="<?php esc_attr_e( 'Dashicons', 'city-directory' ); ?>">
								<?php foreach ( CD_Directory_Types::dashicon_names() as $cd_icon ) : ?>
									<?php $cd_icon_label = str_replace( '-', ' ', substr( $cd_icon, strlen( 'dashicons-' ) ) ); ?>
									<button type="button" class="cd-icon-option<?php echo $cd_icon === $cd_current_icon ? ' is-selected' : ''; ?>" role="option" aria-selected="<?php echo $cd_icon === $cd_current_icon ? 'true' : 'false'; ?>" data-icon="<?php echo esc_attr( $cd_icon ); ?>" title="<?php echo esc_attr( $cd_icon ); ?>" aria-label="<?php echo esc_attr( $cd_icon_label ); ?>">
										<span class="dashicons <?php echo esc_attr( $cd_icon ); ?>" aria-hidden="true"></span>
									</button>
								<?php endforeach; ?>
							</div>
							<p class="cd-icon-empty" hidden><?php esc_html_e( 'No icons match that search.', 'city-directory' ); ?></p>
						</div>
					</div>
					<p class="description"><?php esc_html_e( 'Click "Choose Icon" to pick from every Dashicon, or type a class name such as dashicons-store.', 'city-directory' ); ?></p>
				</td>
			</tr>
			<?php if ( ! $editing && $types ) : ?>
				<tr>
					<th><label for="clone_from"><?php esc_html_e( 'Clone Fields From', 'city-directory' ); ?></label></th>
					<td>
						<select id="clone_from" name="clone_from">
							<option value=""><?php esc_html_e( '— Start with no custom fields —', 'city-directory' ); ?></option>
							<?php foreach ( $types as $existing_type ) : ?>
								<option value="<?php echo esc_attr( $existing_type['post_type'] ); ?>"><?php echo esc_html( $existing_type['name_plural'] ); ?></option>
							<?php endforeach; ?>
						</select>
						<p class="description"><?php esc_html_e( 'Copies that type\'s current custom field set (as real columns) onto the new type.', 'city-directory' ); ?></p>
					</td>
				</tr>
			<?php endif; ?>
			<tr>
				<th><?php esc_html_e( 'Active', 'city-directory' ); ?></th>
				<td><label><input type="checkbox" name="active" value="1" <?php checked( 1, (int) ( $editing['active'] ?? 1 ) ); ?> /> <?php esc_html_e( 'Registered and visible on the front end', 'city-directory' ); ?></label></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Facebook', 'city-directory' ); ?></th>
				<td>
					<label><input type="checkbox" name="facebook_autopost" value="1" <?php checked( 1, $editing ? (int) $editing['facebook_autopost'] : 1 ); // A new type starts checked. ?> /> <?php esc_html_e( 'Auto-post new listings of this type to Facebook', 'city-directory' ); ?></label>
					<p class="description"><?php esc_html_e( 'Needs a Facebook Page ID and Page Access Token in Settings → City Directory. A listing only ever posts once, the moment it\'s first published. Listings from the CSV and Google Places imports are never auto-posted.', 'city-directory' ); ?></p>
				</td>
			</tr>
			<?php
			$cd_all_packages = CD_Packages::all();
			// null = all. A new type starts with only the default "Standard" package ticked.
			$cd_default_pkg  = CD_Packages::default_id();
			$cd_offered      = $editing ? CD_Packages::ids_for_type( $editing['post_type'] ) : ( $cd_default_pkg ? array( $cd_default_pkg ) : null );
			?>
			<tr>
				<th><?php esc_html_e( 'Packages', 'city-directory' ); ?></th>
				<td>
					<?php if ( ! $cd_all_packages ) : ?>
						<p class="description">
							<?php
							printf(
								/* translators: %s: link to the Packages screen */
								wp_kses( __( 'No packages yet. <a href="%s">Create packages</a> first, then choose which ones this type offers.', 'city-directory' ), array( 'a' => array( 'href' => array() ) ) ),
								esc_url( admin_url( 'admin.php?page=' . CD_Packages::PAGE_SLUG ) )
							);
							?>
						</p>
					<?php else : ?>
						<input type="hidden" name="cd_packages_submitted" value="1" />
						<?php foreach ( $cd_all_packages as $cd_package ) : ?>
							<label style="display:block">
								<input type="checkbox" name="package_ids[]" value="<?php echo esc_attr( $cd_package['id'] ); ?>" <?php checked( null === $cd_offered || in_array( (int) $cd_package['id'], $cd_offered, true ) ); ?> />
								<?php echo esc_html( $cd_package['name'] ); ?>
								<span class="description">
									— <?php echo esc_html( CD_Packages::is_free( $cd_package ) ? __( 'Free', 'city-directory' ) : '$' . number_format_i18n( $cd_package['price_cents'] / 100, 2 ) . '/' . ( 'year' === $cd_package['billing_interval'] ? __( 'yr', 'city-directory' ) : __( 'mo', 'city-directory' ) ) ); ?>
									<?php echo $cd_package['active'] ? '' : esc_html__( '(inactive)', 'city-directory' ); ?>
								</span>
							</label>
						<?php endforeach; ?>
						<p class="description"><?php esc_html_e( 'Which packages people can choose when submitting this type. With every box ticked, packages you create later are offered here automatically too.', 'city-directory' ); ?></p>
					<?php endif; ?>
				</td>
			</tr>
			<?php $pages = get_pages( array( 'sort_column' => 'post_title' ) ); ?>
			<tr>
				<th><label for="archive_page_id"><?php esc_html_e( 'Custom Archive Page', 'city-directory' ); ?></label></th>
				<td>
					<select id="archive_page_id" name="archive_page_id">
						<option value=""><?php esc_html_e( '— Use the built-in template —', 'city-directory' ); ?></option>
						<?php foreach ( $pages as $page ) : ?>
							<option value="<?php echo esc_attr( $page->ID ); ?>" <?php selected( (int) ( $editing['archive_page_id'] ?? 0 ), $page->ID ); ?>><?php echo esc_html( $page->post_title ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'Renders that Page\'s own content (built with any editor/page builder) at this type\'s archive URL instead of the default layout. Add the Listings/Search Form blocks or shortcodes to it wherever you want them.', 'city-directory' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label for="single_page_id"><?php esc_html_e( 'Custom Detail Page', 'city-directory' ); ?></label></th>
				<td>
					<select id="single_page_id" name="single_page_id">
						<option value=""><?php esc_html_e( '— Use the built-in template —', 'city-directory' ); ?></option>
						<?php foreach ( $pages as $page ) : ?>
							<option value="<?php echo esc_attr( $page->ID ); ?>" <?php selected( (int) ( $editing['single_page_id'] ?? 0 ), $page->ID ); ?>><?php echo esc_html( $page->post_title ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'Used as every listing\'s detail-page design. Use the Listing dynamic-tag shortcodes/blocks (title, address, map, fields, reviews...) in it to pull in each listing\'s own data.', 'city-directory' ); ?></p>
				</td>
			</tr>
		</table>
		<?php submit_button( $editing ? __( 'Save Changes', 'city-directory' ) : __( 'Add Custom Post Type', 'city-directory' ) ); ?>
	</form>
</div>

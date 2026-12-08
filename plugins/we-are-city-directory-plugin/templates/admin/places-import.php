<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var array $types */
/** @var string $current_post_type */
/** @var string $default_region */
/** @var bool $google_configured */
/** @var array<string,string> $place_type_options */
?>
<div class="wrap cd-places-import-wrap">
	<h1><?php esc_html_e( 'Import from Google Places', 'city-directory' ); ?></h1>

	<?php if ( ! $google_configured ) : ?>
		<div class="notice notice-warning">
			<p>
				<?php
				printf(
					/* translators: %s: link to Settings page */
					wp_kses_post( __( 'Add a Google Maps API key in %s first — it needs Places API (New) and Geocoding API enabled.', 'city-directory' ) ),
					'<a href="' . esc_url( admin_url( 'admin.php?page=' . CD_Admin_Settings::PAGE_SLUG ) ) . '">' . esc_html__( 'Settings → We Are City Hub', 'city-directory' ) . '</a>'
				);
				?>
			</p>
		</div>
	<?php elseif ( empty( $types ) ) : ?>
		<p><?php esc_html_e( 'No custom post types exist yet.', 'city-directory' ); ?></p>
	<?php else : ?>
		<p class="description"><?php esc_html_e( 'Search Google Places for real businesses, review and edit each one, then import your picks as new listings. Every import is re-fetched fresh from Google at the moment you confirm it, and a business already imported before is automatically skipped.', 'city-directory' ); ?></p>

		<div class="cd-places-mode-toggle">
			<button type="button" id="cd-places-mode-category" class="button cd-places-mode-active"><?php esc_html_e( 'Browse by Category', 'city-directory' ); ?></button>
			<button type="button" id="cd-places-mode-name" class="button"><?php esc_html_e( 'Search by Name', 'city-directory' ); ?></button>
		</div>

		<table class="form-table">
			<tr>
				<th><label for="cd-places-post-type"><?php esc_html_e( 'Custom Post Type', 'city-directory' ); ?></label></th>
				<td>
					<select id="cd-places-post-type">
						<?php foreach ( $types as $type ) : ?>
							<option value="<?php echo esc_attr( $type['post_type'] ); ?>" <?php selected( $current_post_type, $type['post_type'] ); ?>><?php echo esc_html( $type['name_plural'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th><label for="cd-places-region"><?php esc_html_e( 'Region / Location', 'city-directory' ); ?></label></th>
				<td>
					<input type="text" id="cd-places-region" class="regular-text" value="<?php echo esc_attr( $default_region ); ?>" placeholder="<?php esc_attr_e( 'e.g. Goliad, TX', 'city-directory' ); ?>" />
					<p class="description"><?php esc_html_e( 'Defaults to this site\'s configured Primary City/State — change it to search a nearby town instead.', 'city-directory' ); ?></p>
				</td>
			</tr>
			<tr id="cd-places-row-categories">
				<th><?php esc_html_e( 'Google Place Categories', 'city-directory' ); ?></th>
				<td>
					<div style="margin-bottom:8px;">
						<button type="button" class="button" id="cd-places-select-all-cats"><?php esc_html_e( 'Select All', 'city-directory' ); ?></button>
						<button type="button" class="button" id="cd-places-deselect-all-cats"><?php esc_html_e( 'Deselect All', 'city-directory' ); ?></button>
					</div>
					<div id="cd-places-category-list" class="cd-places-category-list">
						<?php foreach ( $place_type_options as $value => $label ) : ?>
							<label>
								<input type="checkbox" class="cd-places-cat-check" value="<?php echo esc_attr( $value ); ?>" checked />
								<?php echo esc_html( $label ); ?>
							</label>
						<?php endforeach; ?>
					</div>
				</td>
			</tr>
			<tr id="cd-places-row-city-filter">
				<th><?php esc_html_e( 'City Filter', 'city-directory' ); ?></th>
				<td>
					<label>
						<input type="checkbox" id="cd-places-city-filter" checked />
						<?php esc_html_e( 'Only import businesses with the city name in their address', 'city-directory' ); ?>
					</label>
				</td>
			</tr>
			<tr id="cd-places-row-name" style="display:none;">
				<th><label for="cd-places-name"><?php esc_html_e( 'Business Name', 'city-directory' ); ?></label></th>
				<td>
					<input type="text" id="cd-places-name" class="regular-text" placeholder="<?php esc_attr_e( 'e.g. Goliad County Courthouse', 'city-directory' ); ?>" />
					<p class="description"><?php esc_html_e( 'The Region above is appended to narrow the search.', 'city-directory' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label for="cd-places-status"><?php esc_html_e( 'Import As', 'city-directory' ); ?></label></th>
				<td>
					<select id="cd-places-status">
						<option value="draft"><?php esc_html_e( 'Draft (review before publishing)', 'city-directory' ); ?></option>
						<option value="pending"><?php esc_html_e( 'Pending Review', 'city-directory' ); ?></option>
						<option value="publish"><?php esc_html_e( 'Published (go live immediately)', 'city-directory' ); ?></option>
					</select>
				</td>
			</tr>
		</table>

		<p>
			<button type="button" id="cd-places-preview-btn" class="button button-primary button-hero"><?php esc_html_e( 'Search & Preview', 'city-directory' ); ?></button>
			<span id="cd-places-spinner" class="cd-places-spinner" hidden><?php esc_html_e( 'Searching Google…', 'city-directory' ); ?></span>
		</p>

		<div id="cd-places-preview-wrap" hidden>
			<div class="cd-places-preview-header">
				<h2><?php esc_html_e( 'Preview Results', 'city-directory' ); ?></h2>
				<span id="cd-places-preview-count"></span>
				<button type="button" class="button" id="cd-places-check-all"><?php esc_html_e( 'Check All', 'city-directory' ); ?></button>
				<button type="button" class="button" id="cd-places-uncheck-all"><?php esc_html_e( 'Uncheck All', 'city-directory' ); ?></button>
			</div>
			<div style="overflow-x:auto;">
				<table class="widefat striped">
					<thead>
						<tr>
							<th style="width:30px;"></th>
							<th><?php esc_html_e( 'Business', 'city-directory' ); ?></th>
							<th><?php esc_html_e( 'Address', 'city-directory' ); ?></th>
							<th><?php esc_html_e( 'Category', 'city-directory' ); ?></th>
							<th><?php esc_html_e( 'Description', 'city-directory' ); ?></th>
							<th><?php esc_html_e( 'Status', 'city-directory' ); ?></th>
						</tr>
					</thead>
					<tbody id="cd-places-preview-body"></tbody>
				</table>
			</div>
			<p>
				<button type="button" class="button button-primary button-hero" id="cd-places-confirm-btn" disabled><?php esc_html_e( 'Import Selected', 'city-directory' ); ?></button>
				<span id="cd-places-import-spinner" class="cd-places-spinner" hidden><?php esc_html_e( 'Importing…', 'city-directory' ); ?></span>
			</p>
		</div>

		<div id="cd-places-log-wrap" hidden>
			<h2><?php esc_html_e( 'Import Log', 'city-directory' ); ?></h2>
			<ul id="cd-places-log"></ul>
		</div>
	<?php endif; ?>
</div>

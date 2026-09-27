<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * <Type> → SEO (CD_SEO::render_page()).
 *
 * @var string $post_type
 * @var array  $type
 * @var array  $settings CD_SEO::settings().
 */
$rows = array(
	'single'  => __( 'Listing pages', 'city-directory' ),
	'archive' => __( 'The type\'s archive page', 'city-directory' ),
	'term'    => __( 'Category and tag pages', 'city-directory' ),
);
$examples = array(
	'single_title'  => '%%title%% %%sep%% %%category%% in %%city%% %%sep%% %%sitename%%',
	'single_desc'   => '%%excerpt%%',
	'archive_title' => '%%pt_plural%% in %%city%% %%page%% %%sep%% %%sitename%%',
	'archive_desc'  => 'Find %%count%% local %%pt_plural%% in %%city%%.',
	'term_title'    => '%%category%% in %%city%% %%page%% %%sep%% %%sitename%%',
	'term_desc'     => 'The best %%category%% in %%city%%: %%count%% listings.',
);
?>
<div class="wrap">
	<h1><?php echo esc_html( sprintf( /* translators: %s: type plural name */ __( '%s SEO', 'city-directory' ), $type['name_plural'] ) ); ?></h1>
	<?php if ( ! empty( $_GET['saved'] ) ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Saved.', 'city-directory' ); ?></p></div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="cd_save_seo" />
		<input type="hidden" name="post_type" value="<?php echo esc_attr( $post_type ); ?>" />
		<?php wp_nonce_field( 'cd_save_seo_' . $post_type ); ?>

		<h2><?php esc_html_e( 'Structured data for Google', 'city-directory' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Add structured data', 'city-directory' ); ?></th>
				<td>
					<label><input type="checkbox" name="cd_seo[schema]" value="1" <?php checked( '1', (string) $settings['schema'] ); ?> /> <?php esc_html_e( 'Yes', 'city-directory' ); ?></label>
					<p class="description"><?php esc_html_e( 'Describes each listing to search engines (name, address, hours, phone, photos) so it can appear in rich results. A private address only gives the town.', 'city-directory' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="cd_seo_schema_type"><?php esc_html_e( 'Schema type', 'city-directory' ); ?></label></th>
				<td>
					<select id="cd_seo_schema_type" name="cd_seo[schema_type]">
						<?php foreach ( CD_SEO::schema_types() as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $settings['schema_type'], $key ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'Each category can override this on its own edit screen (e.g. Restaurant for Food).', 'city-directory' ); ?></p>
				</td>
			</tr>
		</table>

		<h2><?php esc_html_e( 'Titles and descriptions', 'city-directory' ); ?></h2>
		<p class="description">
			<?php esc_html_e( 'Leave a box blank to keep what WordPress or your SEO plugin (Yoast, Rank Math) already shows. With one of those active, these templates are passed through it rather than printed separately.', 'city-directory' ); ?>
		</p>
		<table class="form-table" role="presentation">
			<?php foreach ( $rows as $kind => $label ) : ?>
				<tr>
					<th scope="row"><?php echo esc_html( $label ); ?></th>
					<td>
						<p><label><?php esc_html_e( 'Title', 'city-directory' ); ?><br />
							<input type="text" class="large-text" name="cd_seo[<?php echo esc_attr( $kind ); ?>_title]" value="<?php echo esc_attr( $settings[ $kind . '_title' ] ); ?>" placeholder="<?php echo esc_attr( $examples[ $kind . '_title' ] ); ?>" /></label></p>
						<p><label><?php esc_html_e( 'Description', 'city-directory' ); ?><br />
							<input type="text" class="large-text" name="cd_seo[<?php echo esc_attr( $kind ); ?>_desc]" value="<?php echo esc_attr( $settings[ $kind . '_desc' ] ); ?>" placeholder="<?php echo esc_attr( $examples[ $kind . '_desc' ] ); ?>" /></label></p>
					</td>
				</tr>
			<?php endforeach; ?>
		</table>

		<h3><?php esc_html_e( 'Variables', 'city-directory' ); ?></h3>
		<table class="widefat striped" style="max-width:760px">
			<?php foreach ( CD_SEO::variables() as $variable => $meaning ) : ?>
				<tr><td><code><?php echo esc_html( $variable ); ?></code></td><td><?php echo esc_html( $meaning ); ?></td></tr>
			<?php endforeach; ?>
		</table>

		<?php submit_button( __( 'Save', 'city-directory' ) ); ?>
	</form>
</div>

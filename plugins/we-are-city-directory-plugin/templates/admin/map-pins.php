<?php
/**
 * Listings > Map Pins (Phase 110): the pin style, each type's pin color and default icon, and every
 * category with the pin it gets. A category's own icon is set on its edit screen (or in bulk through the
 * Map Pins routes); a category with none uses its type's default icon.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cd_types = CD_Directory_Types::all( false );
$cd_style = CD_Map_Pins::style();
?>
<div class="wrap">
	<h1><?php esc_html_e( 'Map Pins', 'city-directory' ); ?></h1>
	<?php if ( ! empty( $_GET['saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Saved.', 'city-directory' ); ?></p></div>
	<?php endif; ?>
	<?php if ( ! empty( $_GET['bad_icons'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
		<div class="notice notice-warning is-dismissible"><p><?php
		/* translators: %d: icons that were not found */
		echo esc_html( sprintf( _n( '%d icon name was not found and was left as it was.', '%d icon names were not found and were left as they were.', (int) $_GET['bad_icons'], 'city-directory' ), (int) $_GET['bad_icons'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		?></p></div>
	<?php endif; ?>
	<p class="description">
		<?php esc_html_e( 'With the icon style, each map pin is a teardrop in its type\'s color with a solid black icon in the white circle. The icon comes from the listing\'s category (set on the category\'s own screen, in the Icon field); a category with no icon of its own uses its type\'s default icon below. A category Image (a pin picture you upload) still wins, and a category Color replaces the type color for that category.', 'city-directory' ); ?>
	</p>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="cd_save_map_pins" />
		<?php wp_nonce_field( 'cd_save_map_pins' ); ?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="cd_pin_style_select"><?php esc_html_e( 'Pin style', 'city-directory' ); ?></label></th>
				<td>
					<select id="cd_pin_style_select" name="pin_style">
						<option value="classic" <?php selected( $cd_style, 'classic' ); ?>><?php esc_html_e( "Google's red pin (or a category's own color or image)", 'city-directory' ); ?></option>
						<option value="icon" <?php selected( $cd_style, 'icon' ); ?>><?php esc_html_e( 'Teardrop in the type\'s color with the category\'s icon', 'city-directory' ); ?></option>
					</select>
				</td>
			</tr>
		</table>

		<h2><?php esc_html_e( 'Types', 'city-directory' ); ?></h2>
		<table class="widefat striped" style="max-width:760px">
			<thead><tr><th><?php esc_html_e( 'Type', 'city-directory' ); ?></th><th><?php esc_html_e( 'Pin color', 'city-directory' ); ?></th><th><?php esc_html_e( 'Default icon (Font Awesome name)', 'city-directory' ); ?></th><th><?php esc_html_e( 'Pin', 'city-directory' ); ?></th></tr></thead>
			<tbody>
			<?php
			foreach ( $cd_types as $cd_type ) :
				$cd_set   = CD_Map_Pins::type_settings( $cd_type['post_type'] );
				$cd_glyph = CD_Map_Pins::glyph( $cd_set['icon'] );
				?>
				<tr>
					<td><strong><?php echo esc_html( $cd_type['name_plural'] ); ?></strong></td>
					<td><input type="color" name="pin_color[<?php echo esc_attr( $cd_type['post_type'] ); ?>]" value="<?php echo esc_attr( $cd_set['color'] ); ?>" /></td>
					<td><input type="text" class="regular-text" name="pin_icon[<?php echo esc_attr( $cd_type['post_type'] ); ?>]" value="<?php echo esc_attr( $cd_set['icon'] ); ?>" placeholder="store" /></td>
					<td><?php echo $cd_glyph ? CD_Map_Pins::svg( $cd_set['color'], $cd_glyph ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- built and escaped in svg(). ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<p class="description"><?php esc_html_e( 'Icon names are Font Awesome Solid names, for example store, cake-candles, scissors, landmark, calendar-days.', 'city-directory' ); ?></p>

		<?php submit_button( __( 'Save', 'city-directory' ) ); ?>

		<style>
			.cd-pin-browser{position:sticky;top:32px;z-index:5;background:#fff;border:1px solid #c3c4c7;padding:10px 12px;margin:18px 0;max-width:1100px}
			.cd-pin-browser-grid{display:flex;flex-wrap:wrap;gap:4px;max-height:210px;overflow:auto;margin-top:8px}
			.cd-pin-icon{display:flex;flex-direction:column;align-items:center;width:92px;padding:4px 2px;border:1px solid #dcdcde;background:#fff;cursor:pointer;border-radius:3px}
			.cd-pin-icon:hover{border-color:#2271b1;background:#f0f6fc}
			.cd-pin-icon img{width:28px;height:28px}
			.cd-pin-icon span{font-size:10px;line-height:1.2;word-break:break-all;margin-top:2px;color:#50575e}
			tr.cd-pin-changed td{background:#fcf9e8}
			tr.cd-pin-target td{box-shadow:inset 0 0 0 1px #2271b1}
		</style>
		<div class="cd-pin-browser">
			<strong><?php esc_html_e( 'Icon browser', 'city-directory' ); ?></strong>
			<input type="search" id="cd-pin-browser-search" class="regular-text" placeholder="<?php esc_attr_e( 'Search icons: cake, tooth, truck…', 'city-directory' ); ?>" />
			<span id="cd-pin-browser-note" class="description"></span>
			<div id="cd-pin-browser-grid" class="cd-pin-browser-grid"></div>
		</div>
		<p class="description"><?php esc_html_e( 'To set a category\'s icon: click its icon box in a table below, then click an icon above (or type the name). Changed rows turn yellow. Press Save at the end of any table. Empty the box to go back to the type\'s default icon.', 'city-directory' ); ?></p>

		<?php
		foreach ( $cd_types as $cd_type ) :
			$cd_terms = get_terms( array( 'taxonomy' => CD_Directory_Types::category_tax( $cd_type['post_type'] ), 'hide_empty' => false, 'orderby' => 'name', 'number' => 500 ) );
			if ( is_wp_error( $cd_terms ) || ! $cd_terms ) {
				continue;
			}
			$cd_default = CD_Map_Pins::type_settings( $cd_type['post_type'] )['icon'];
			$cd_missing = 0;
			foreach ( $cd_terms as $cd_term ) {
				if ( ! CD_Map_Pins::category_pin( $cd_type['post_type'], $cd_term->term_id )['own_icon'] ) {
					$cd_missing++;
				}
			}
			?>
			<h2>
				<?php echo esc_html( $cd_type['name_plural'] ); ?>:
				<?php
				/* translators: 1: categories, 2: categories without an icon of their own */
				echo esc_html( sprintf( __( '%1$d categories, %2$d without an icon of their own', 'city-directory' ), count( $cd_terms ), $cd_missing ) );
				?>
			</h2>
			<table class="widefat striped" style="max-width:760px">
				<thead><tr><th style="width:60px"><?php esc_html_e( 'Pin', 'city-directory' ); ?></th><th><?php esc_html_e( 'Category', 'city-directory' ); ?></th><th><?php esc_html_e( 'Icon (Font Awesome name)', 'city-directory' ); ?></th><th><?php esc_html_e( 'Listings', 'city-directory' ); ?></th></tr></thead>
				<tbody>
				<?php
				foreach ( $cd_terms as $cd_term ) :
					$cd_pin   = CD_Map_Pins::category_pin( $cd_type['post_type'], $cd_term->term_id );
					$cd_glyph = CD_Map_Pins::glyph( $cd_pin['icon'] );
					$cd_link  = get_edit_term_link( $cd_term->term_id, $cd_term->taxonomy, $cd_type['post_type'] );
					$cd_label = html_entity_decode( $cd_term->name, ENT_QUOTES, 'UTF-8' );
					$cd_own   = $cd_pin['own_icon'] ? $cd_pin['icon'] : '';
					?>
					<tr>
						<td class="cd-pin-preview"><?php echo $cd_glyph ? CD_Map_Pins::svg( $cd_pin['color'], $cd_glyph ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- built and escaped in svg(). ?></td>
						<td><a href="<?php echo esc_url( (string) $cd_link ); ?>"><?php echo esc_html( $cd_label ); ?></a></td>
						<td>
							<input type="text" class="cd-pin-cat-icon regular-text" name="cat_icon[<?php echo esc_attr( $cd_type['post_type'] ); ?>][<?php echo (int) $cd_term->term_id; ?>]" value="<?php echo esc_attr( $cd_own ); ?>" placeholder="<?php echo esc_attr( $cd_pin['icon'] ); ?>" data-orig="<?php echo esc_attr( $cd_own ); ?>" data-default="<?php echo esc_attr( $cd_default ); ?>" data-color="<?php echo esc_attr( $cd_pin['color'] ); ?>" data-label="<?php echo esc_attr( $cd_label ); ?>" />
							<?php if ( ! $cd_pin['own_icon'] ) : ?>
								<em class="description"><?php esc_html_e( '(using the type\'s default)', 'city-directory' ); ?></em>
							<?php endif; ?>
						</td>
						<td><?php echo (int) $cd_term->count; ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<?php submit_button( __( 'Save', 'city-directory' ) ); ?>
		<?php endforeach; ?>
	</form>
</div>

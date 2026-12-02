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
	</form>

	<?php
	foreach ( $cd_types as $cd_type ) :
		$cd_terms = get_terms( array( 'taxonomy' => CD_Directory_Types::category_tax( $cd_type['post_type'] ), 'hide_empty' => false, 'orderby' => 'name', 'number' => 500 ) );
		if ( is_wp_error( $cd_terms ) || ! $cd_terms ) {
			continue;
		}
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
			<thead><tr><th style="width:60px"><?php esc_html_e( 'Pin', 'city-directory' ); ?></th><th><?php esc_html_e( 'Category', 'city-directory' ); ?></th><th><?php esc_html_e( 'Icon', 'city-directory' ); ?></th><th><?php esc_html_e( 'Listings', 'city-directory' ); ?></th></tr></thead>
			<tbody>
			<?php
			foreach ( $cd_terms as $cd_term ) :
				$cd_pin   = CD_Map_Pins::category_pin( $cd_type['post_type'], $cd_term->term_id );
				$cd_glyph = CD_Map_Pins::glyph( $cd_pin['icon'] );
				$cd_link  = get_edit_term_link( $cd_term->term_id, $cd_term->taxonomy, $cd_type['post_type'] );
				?>
				<tr>
					<td><?php echo $cd_glyph ? CD_Map_Pins::svg( $cd_pin['color'], $cd_glyph ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- built and escaped in svg(). ?></td>
					<td><a href="<?php echo esc_url( (string) $cd_link ); ?>"><?php echo esc_html( html_entity_decode( $cd_term->name, ENT_QUOTES, 'UTF-8' ) ); ?></a></td>
					<td>
						<?php echo esc_html( $cd_pin['icon'] ); ?>
						<?php if ( ! $cd_pin['own_icon'] ) : ?>
							<em class="description"><?php esc_html_e( '(the type\'s default)', 'city-directory' ); ?></em>
						<?php endif; ?>
					</td>
					<td><?php echo (int) $cd_term->count; ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	<?php endforeach; ?>
</div>

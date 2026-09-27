<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * <Type> → Sorting & Layout (CD_Sorting::render_page()).
 *
 * @var string $post_type
 * @var array  $type
 * @var array  $config   CD_Sorting::config().
 * @var array  $sources  CD_Sorting::sources(): group label => [ source => label ].
 * @var array  $archive  CD_Listing_Display::archive_settings().
 */
$schema = CD_Listing_Display::schema( 'listings' );

$render_key = static function ( $name, $key, $sources ) {
	$source = $key['source'] ?? '';
	$dir    = $key['dir'] ?? 'desc';
	echo '<span class="cd-sort-key">';
	echo '<select name="' . esc_attr( $name ) . '[source]"><option value="">' . esc_html__( '—', 'city-directory' ) . '</option>';
	$known = false;
	foreach ( $sources as $group => $choices ) {
		echo '<optgroup label="' . esc_attr( $group ) . '">';
		foreach ( $choices as $value => $label ) {
			$known = $known || $value === $source;
			printf( '<option value="%s"%s>%s</option>', esc_attr( $value ), selected( $source, $value, false ), esc_html( $label ) );
		}
		echo '</optgroup>';
	}
	if ( $source && ! $known ) {
		// Kept but hidden right now (e.g. Rating while reviews are off, or a deleted field).
		printf( '<option value="%s" selected>%s</option>', esc_attr( $source ), esc_html__( '(not available right now)', 'city-directory' ) );
	}
	echo '</select>';
	echo '<select name="' . esc_attr( $name ) . '[dir]">';
	printf( '<option value="desc"%s>%s</option>', selected( $dir, 'desc', false ), esc_html__( 'Descending (Z-A, newest, highest, has it first)', 'city-directory' ) );
	printf( '<option value="asc"%s>%s</option>', selected( $dir, 'asc', false ), esc_html__( 'Ascending (A-Z, oldest, lowest, nearest)', 'city-directory' ) );
	echo '</select></span>';
};

$render_row = static function ( $index, $option, $is_default ) use ( $render_key, $sources ) {
	$base = 'cd_sort[' . $index . ']';
	?>
	<tr class="cd-sort-row">
		<td class="cd-sort-handle" title="<?php esc_attr_e( 'Drag to reorder', 'city-directory' ); ?>"><span class="dashicons dashicons-menu"></span></td>
		<td>
			<input type="hidden" name="<?php echo esc_attr( $base ); ?>[id]" value="<?php echo esc_attr( $option['id'] ?? '' ); ?>" />
			<input type="text" name="<?php echo esc_attr( $base ); ?>[label]" value="<?php echo esc_attr( $option['label'] ?? '' ); ?>" class="regular-text" aria-label="<?php esc_attr_e( 'Name visitors see', 'city-directory' ); ?>" />
		</td>
		<td class="cd-sort-keys">
			<?php
			$keys = $option['keys'] ?? array();
			for ( $k = 0; $k < CD_Sorting::MAX_KEYS; $k++ ) {
				if ( $k > 0 ) {
					echo '<span class="cd-sort-then">' . esc_html__( 'then', 'city-directory' ) . '</span>';
				}
				$render_key( $base . '[keys][' . $k . ']', $keys[ $k ] ?? array(), $sources );
			}
			?>
		</td>
		<td class="cd-sort-center"><input type="checkbox" name="<?php echo esc_attr( $base ); ?>[active]" value="1" <?php checked( ! empty( $option['active'] ) ); ?> aria-label="<?php esc_attr_e( 'Active', 'city-directory' ); ?>" /></td>
		<td class="cd-sort-center"><input type="radio" name="cd_sort_default" value="<?php echo esc_attr( $index ); ?>" <?php checked( $is_default ); ?> aria-label="<?php esc_attr_e( 'Default', 'city-directory' ); ?>" /></td>
		<td class="cd-sort-center"><label><input type="checkbox" name="<?php echo esc_attr( $base ); ?>[remove]" value="1" /> <?php esc_html_e( 'Remove', 'city-directory' ); ?></label></td>
	</tr>
	<?php
};

$archive_field = static function ( $key ) use ( $schema, $archive ) {
	$field = $schema[ $key ];
	$value = $archive[ $key ];
	$name  = 'cd_archive[' . $key . ']';
	echo '<tr><th scope="row">' . esc_html( $field['label'] ) . '</th><td>';
	if ( 'toggle' === $field['type'] ) {
		printf( '<label><input type="checkbox" name="%s" value="yes" %s /> %s</label>', esc_attr( $name ), checked( $value, 'yes', false ), esc_html__( 'Yes', 'city-directory' ) );
	} elseif ( 'multicheck' === $field['type'] ) {
		$picked = array_filter( explode( ',', $value ) );
		foreach ( CD_Listing_Display::layout_options() as $option ) {
			printf( '<label class="cd-inline-choice"><input type="checkbox" name="%s[]" value="%s" %s /> %s</label> ', esc_attr( $name ), esc_attr( $option['value'] ), checked( in_array( $option['value'], $picked, true ), true, false ), esc_html( $option['label'] ) );
		}
	} elseif ( 'number' === $field['type'] ) {
		printf( '<input type="number" min="0" class="small-text" name="%s" value="%s" />', esc_attr( $name ), esc_attr( $value ) );
	} else {
		echo '<select name="' . esc_attr( $name ) . '">';
		foreach ( $field['options'] as $option_value => $label ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $option_value ), selected( $value, (string) $option_value, false ), esc_html( $label ) );
		}
		echo '</select>';
	}
	if ( ! empty( $field['help'] ) ) {
		echo '<p class="description">' . esc_html( $field['help'] ) . '</p>';
	}
	echo '</td></tr>';
};
?>
<div class="wrap cd-sorting-screen">
	<h1><?php echo esc_html( sprintf( /* translators: %s: type plural name */ __( '%s Sorting & Layout', 'city-directory' ), $type['name_plural'] ) ); ?></h1>

	<?php if ( ! empty( $_GET['saved'] ) ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Saved.', 'city-directory' ); ?></p></div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="cd_save_sorting" />
		<input type="hidden" name="post_type" value="<?php echo esc_attr( $post_type ); ?>" />
		<?php wp_nonce_field( 'cd_save_sorting_' . $post_type ); ?>

		<h2><?php esc_html_e( 'Sort options', 'city-directory' ); ?></h2>
		<p class="description">
			<?php esc_html_e( 'These are the choices in the Sort dropdown, in this order. The default is how archive and category pages are sorted, and what blocks use unless they pick another option. Each option can sort by up to three things, e.g. Featured badge first, then newest.', 'city-directory' ); ?>
		</p>

		<table class="widefat cd-sort-table">
			<thead>
				<tr>
					<th class="cd-sort-handle-col"></th>
					<th><?php esc_html_e( 'Name', 'city-directory' ); ?></th>
					<th><?php esc_html_e( 'Sort by', 'city-directory' ); ?></th>
					<th class="cd-sort-center"><?php esc_html_e( 'Active', 'city-directory' ); ?></th>
					<th class="cd-sort-center"><?php esc_html_e( 'Default', 'city-directory' ); ?></th>
					<th></th>
				</tr>
			</thead>
			<tbody data-cd-sort-rows>
				<?php
				foreach ( $config['options'] as $index => $option ) {
					$render_row( $index, $option, $option['id'] === $config['default'] );
				}
				?>
			</tbody>
		</table>
		<script type="text/template" id="cd-sort-row-template">
			<?php $render_row( '__INDEX__', array( 'active' => 1 ), false ); ?>
		</script>
		<p><button type="button" class="button" data-cd-sort-add><?php esc_html_e( 'Add sort option', 'city-directory' ); ?></button></p>

		<h2><?php esc_html_e( 'Archive and category pages', 'city-directory' ); ?></h2>
		<p class="description"><?php esc_html_e( "How this type's own archive, category and tag pages lay out their listings. A custom archive page template uses its own blocks' settings instead.", 'city-directory' ); ?></p>
		<table class="form-table" role="presentation">
			<?php
			foreach ( CD_Listing_Display::ARCHIVE_KEYS as $key ) {
				$archive_field( $key );
			}
			?>
		</table>

		<?php CD_Listing_Page::render_settings( $post_type ); ?>

		<p class="submit">
			<?php submit_button( __( 'Save', 'city-directory' ), 'primary', 'submit', false ); ?>
			<button type="submit" name="cd_reset" value="1" class="button" onclick="return confirm('<?php echo esc_js( __( 'Reset the sort options to the starting list?', 'city-directory' ) ); ?>');"><?php esc_html_e( 'Reset sort options', 'city-directory' ); ?></button>
		</p>
	</form>
</div>

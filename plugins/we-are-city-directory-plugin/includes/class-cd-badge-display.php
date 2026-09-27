<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * How each badge looks and where it sits (Phase 47), set on the badge's own edit screen with a
 * live preview. Modelled on GeoDirectory's Post Badge settings (text and/or icon, colors, badge
 * or pill, size, shadow, corner or ribbon position, link, tooltip), but stored once per badge
 * rather than on every template that shows it.
 *
 * Which listings hold a badge is CD_Badges' job; this class only draws them.
 */
class CD_Badge_Display {

	const META = 'cd_badge_style';

	/** @return array<string, array{label:string, options?:array, default:string}> */
	public static function fields() {
		return array(
			'text'          => array( 'label' => __( 'Text', 'city-directory' ), 'default' => '', 'help' => __( 'Blank uses the badge name.', 'city-directory' ) ),
			'icon'          => array( 'label' => __( 'Icon', 'city-directory' ), 'default' => '' ),
			'show'          => array(
				'label'   => __( 'Show', 'city-directory' ),
				'options' => array(
					'both' => __( 'Icon and text', 'city-directory' ),
					'text' => __( 'Text only', 'city-directory' ),
					'icon' => __( 'Icon only', 'city-directory' ),
				),
				'default' => 'both',
			),
			'bg'            => array( 'label' => __( 'Background color', 'city-directory' ), 'default' => '#f5a623' ),
			'color'         => array( 'label' => __( 'Text color', 'city-directory' ), 'default' => '#1a1a1a' ),
			'shape'         => array(
				'label'   => __( 'Shape', 'city-directory' ),
				'options' => array( 'badge' => __( 'Badge (square corners)', 'city-directory' ), 'pill' => __( 'Pill (round ends)', 'city-directory' ) ),
				'default' => 'badge',
			),
			'size'          => array(
				'label'   => __( 'Size', 'city-directory' ),
				'options' => array( 'small' => __( 'Small', 'city-directory' ), 'medium' => __( 'Medium', 'city-directory' ), 'large' => __( 'Large', 'city-directory' ) ),
				'default' => 'small',
			),
			'shadow'        => array(
				'label'   => __( 'Shadow', 'city-directory' ),
				'options' => array( 'none' => __( 'None', 'city-directory' ), 'small' => __( 'Small', 'city-directory' ), 'medium' => __( 'Medium', 'city-directory' ), 'large' => __( 'Large', 'city-directory' ) ),
				'default' => 'none',
			),
			'card_position' => array(
				'label'   => __( 'Position on cards', 'city-directory' ),
				'options' => array(
					'inline'       => __( 'In a row above the name', 'city-directory' ),
					'top-left'     => __( 'Top left corner', 'city-directory' ),
					'top-right'    => __( 'Top right corner', 'city-directory' ),
					'bottom-left'  => __( 'Bottom left of the photo', 'city-directory' ),
					'bottom-right' => __( 'Bottom right of the photo', 'city-directory' ),
					'ribbon-left'  => __( 'Ribbon across the top left corner', 'city-directory' ),
					'ribbon-right' => __( 'Ribbon across the top right corner', 'city-directory' ),
				),
				'default' => 'inline',
			),
			'page_position' => array(
				'label'   => __( 'Position on the listing page', 'city-directory' ),
				'options' => array( 'above_title' => __( 'Above the name', 'city-directory' ), 'below_title' => __( 'Below the name', 'city-directory' ), 'hidden' => __( "Don't show", 'city-directory' ) ),
				'default' => 'above_title',
			),
			'link'          => array( 'label' => __( 'Link (optional)', 'city-directory' ), 'default' => '' ),
			'new_tab'       => array( 'label' => __( 'Open the link in a new tab', 'city-directory' ), 'default' => '' ),
			'tooltip'       => array( 'label' => __( 'Tooltip (optional)', 'city-directory' ), 'default' => '', 'help' => __( 'Shown when a visitor hovers over or focuses the badge.', 'city-directory' ) ),
		);
	}

	/** Starting looks for the built-in badges, so they don't all start out orange. */
	public static function builtin_defaults( $key ) {
		$looks = array(
			'featured' => array( 'icon' => 'dashicons-star-filled', 'bg' => '#f5a623', 'color' => '#1a1a1a' ),
			'new'      => array( 'icon' => 'dashicons-megaphone', 'bg' => '#1e7e34', 'color' => '#ffffff', 'shape' => 'pill' ),
			'claimed'  => array( 'icon' => 'dashicons-yes-alt', 'bg' => '#185fa5', 'color' => '#ffffff', 'shape' => 'pill', 'tooltip' => __( 'Managed by its owner', 'city-directory' ) ),
		);
		return $looks[ $key ] ?? array();
	}

	public static function style( $term_id ) {
		static $cache = array();
		if ( isset( $cache[ $term_id ] ) ) {
			return $cache[ $term_id ];
		}
		$saved = get_term_meta( $term_id, self::META, true );
		$saved = is_array( $saved ) ? $saved : array();
		$style = array();
		foreach ( self::fields() as $key => $field ) {
			$style[ $key ] = isset( $saved[ $key ] ) ? (string) $saved[ $key ] : $field['default'];
		}
		return $cache[ $term_id ] = $style;
	}

	public static function sanitize( array $raw ) {
		$out = array();
		foreach ( self::fields() as $key => $field ) {
			$value = isset( $raw[ $key ] ) ? wp_unslash( $raw[ $key ] ) : '';
			if ( isset( $field['options'] ) ) {
				$value = array_key_exists( $value, $field['options'] ) ? $value : $field['default'];
			} elseif ( in_array( $key, array( 'bg', 'color' ), true ) ) {
				$value = sanitize_hex_color( $value ) ?: $field['default'];
			} elseif ( 'icon' === $key ) {
				$value = preg_match( '/^dashicons-[a-z0-9-]+$/', (string) $value ) ? $value : '';
			} elseif ( 'link' === $key ) {
				$value = esc_url_raw( trim( (string) $value ) );
			} elseif ( 'new_tab' === $key ) {
				$value = empty( $value ) ? '' : '1';
			} else {
				$value = sanitize_text_field( (string) $value );
			}
			$out[ $key ] = $value;
		}
		return $out;
	}

	/* ------------------------------------------------------------------ *
	 * Drawing
	 * ------------------------------------------------------------------ */

	/** One badge's HTML. */
	public static function badge_html( WP_Term $term, $context = 'card' ) {
		$style = self::style( $term->term_id );
		$text  = '' !== $style['text'] ? $style['text'] : $term->name;
		$pos   = 'card' === $context ? $style['card_position'] : 'inline';

		$classes = array(
			'cd-badge',
			'cd-badge-' . $style['shape'],
			'cd-badge-size-' . $style['size'],
			'cd-badge-pos-' . $pos,
			'cd-badge-' . sanitize_html_class( $term->slug ),
		);
		if ( 'none' !== $style['shadow'] ) {
			$classes[] = 'cd-badge-shadow-' . $style['shadow'];
		}
		if ( '' !== $style['tooltip'] ) {
			$classes[] = 'cd-has-tooltip';
		}

		$inner = '';
		if ( $style['icon'] && 'text' !== $style['show'] ) {
			$inner .= '<span class="dashicons ' . esc_attr( $style['icon'] ) . '" aria-hidden="true"></span>';
		}
		if ( 'icon' === $style['show'] && $style['icon'] ) {
			$inner .= '<span class="screen-reader-text">' . esc_html( $text ) . '</span>';
		} else {
			$inner .= '<span class="cd-badge-text">' . esc_html( $text ) . '</span>';
		}

		$attrs = sprintf(
			' class="%s" style="--cd-badge-bg:%s;--cd-badge-color:%s"',
			esc_attr( implode( ' ', $classes ) ),
			esc_attr( $style['bg'] ),
			esc_attr( $style['color'] )
		);
		if ( '' !== $style['tooltip'] ) {
			$attrs .= ' data-cd-tooltip="' . esc_attr( $style['tooltip'] ) . '" title="' . esc_attr( $style['tooltip'] ) . '"';
		}

		if ( '' !== $style['link'] ) {
			$target = $style['new_tab'] ? ' target="_blank" rel="noopener"' : '';
			return '<a href="' . esc_url( $style['link'] ) . '"' . $attrs . $target . '>' . $inner . '</a>';
		}
		$focus = '' !== $style['tooltip'] ? ' tabindex="0"' : '';
		return '<span' . $attrs . $focus . '>' . $inner . '</span>';
	}

	/**
	 * A card's badges, split by where they sit: `inline` (a row in the card body) and `overlay`
	 * (corner and ribbon badges, absolutely positioned over the photo).
	 *
	 * @param WP_Term[] $terms
	 * @return array{inline:string, overlay:string}
	 */
	public static function card_html( array $terms ) {
		$groups = array();
		foreach ( $terms as $term ) {
			$pos              = self::style( $term->term_id )['card_position'];
			$groups[ $pos ][] = self::badge_html( $term, 'card' );
		}
		$inline = isset( $groups['inline'] ) ? '<div class="cd-card-badges">' . implode( '', $groups['inline'] ) . '</div>' : '';
		unset( $groups['inline'] );
		$overlay = '';
		foreach ( $groups as $pos => $badges ) {
			$overlay .= '<div class="cd-card-badge-corner cd-card-badge-corner-' . esc_attr( $pos ) . '">' . implode( '', $badges ) . '</div>';
		}
		return array( 'inline' => $inline, 'overlay' => $overlay );
	}

	/**
	 * The listing page's badges for one position (above_title or below_title).
	 *
	 * @param WP_Term[] $terms
	 */
	public static function page_html( array $terms, $position ) {
		$html = '';
		foreach ( $terms as $term ) {
			if ( self::style( $term->term_id )['page_position'] === $position ) {
				$html .= self::badge_html( $term, 'page' );
			}
		}
		return $html ? '<div class="cd-listing-badges cd-listing-badges-' . esc_attr( str_replace( '_', '-', $position ) ) . '">' . $html . '</div>' : '';
	}

	/* ------------------------------------------------------------------ *
	 * Badge edit screen
	 * ------------------------------------------------------------------ */

	public static function render_fields( $term = null ) {
		$style   = $term ? self::style( $term->term_id ) : array_map( static fn( $f ) => $f['default'], self::fields() );
		$name    = $term ? $term->name : __( 'Badge', 'city-directory' );
		$preview = $term ? $term : (object) array( 'term_id' => 0, 'name' => $name, 'slug' => 'preview' );
		?>
		<div class="cd-badge-style-fields" data-cd-badge-style>
			<div class="cd-badge-preview-box">
				<p class="cd-badge-preview-label"><?php esc_html_e( 'Preview', 'city-directory' ); ?></p>
				<div class="cd-badge-preview-card">
					<div class="cd-badge-preview-photo"></div>
					<div class="cd-card-badge-corner" data-cd-badge-preview-corner></div>
					<div class="cd-badge-preview-body">
						<div class="cd-card-badges" data-cd-badge-preview-inline></div>
						<strong><?php esc_html_e( 'Sample Business', 'city-directory' ); ?></strong>
					</div>
				</div>
				<span class="cd-badge" data-cd-badge-preview data-cd-badge-name="<?php echo esc_attr( $name ); ?>"><span class="dashicons" aria-hidden="true"></span><span class="cd-badge-text"></span></span>
			</div>
			<table class="form-table" role="presentation">
				<?php foreach ( self::fields() as $key => $field ) : ?>
					<?php
					$id    = 'cd_badge_style_' . $key;
					$fname = 'cd_badge_style[' . $key . ']';
					$value = $style[ $key ];
					?>
					<tr class="form-field">
						<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $field['label'] ); ?></label></th>
						<td>
							<?php if ( 'icon' === $key ) : ?>
								<?php CD_Directory_Types::render_icon_picker( $fname, $id, $value ); ?>
							<?php elseif ( isset( $field['options'] ) ) : ?>
								<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $fname ); ?>" data-cd-badge-field="<?php echo esc_attr( $key ); ?>">
									<?php foreach ( $field['options'] as $option => $label ) : ?>
										<option value="<?php echo esc_attr( $option ); ?>" <?php selected( $value, $option ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							<?php elseif ( in_array( $key, array( 'bg', 'color' ), true ) ) : ?>
								<input type="text" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $fname ); ?>" value="<?php echo esc_attr( $value ); ?>" class="cd-badge-color" data-cd-badge-field="<?php echo esc_attr( $key ); ?>" />
							<?php elseif ( 'new_tab' === $key ) : ?>
								<label><input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $fname ); ?>" value="1" <?php checked( '1', $value ); ?> /> <?php esc_html_e( 'Yes', 'city-directory' ); ?></label>
							<?php else : ?>
								<input type="<?php echo 'link' === $key ? 'url' : 'text'; ?>" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $fname ); ?>" value="<?php echo esc_attr( $value ); ?>" class="regular-text" data-cd-badge-field="<?php echo esc_attr( $key ); ?>" />
							<?php endif; ?>
							<?php if ( ! empty( $field['help'] ) ) : ?>
								<p class="description"><?php echo esc_html( $field['help'] ); ?></p>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</table>
		</div>
		<?php
	}
}

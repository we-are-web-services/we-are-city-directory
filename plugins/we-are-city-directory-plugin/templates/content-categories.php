<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * [cd_categories] (CD_Widgets::render_categories()).
 *
 * @var array     $s
 * @var WP_Term[] $terms
 */
$grid = 'grid' === $s['layout'];
?>
<ul class="cd-categories cd-categories-<?php echo esc_attr( $s['layout'] ); ?>"<?php echo $grid ? ' style="--cd-cols:' . (int) $s['columns'] . '"' : ''; ?>>
	<?php foreach ( $terms as $term ) : ?>
		<?php
		$color = CD_Category_Meta::color( $term->term_id );
		$icon  = CD_Category_Meta::icon( $term->term_id );
		$image = 'yes' === $s['show_image'] ? CD_Category_Meta::image_url( $term->term_id, 'medium' ) : '';
		$link  = get_term_link( $term );
		?>
		<li class="cd-category-item"<?php echo $color ? ' style="--cd-category-color:' . esc_attr( $color ) . '"' : ''; ?>>
			<a href="<?php echo esc_url( is_wp_error( $link ) ? '#' : $link ); ?>">
				<?php if ( $image ) : ?>
					<img class="cd-category-image" src="<?php echo esc_url( $image ); ?>" alt="" loading="lazy" />
				<?php endif; ?>
				<?php if ( 'yes' === $s['show_icon'] && $icon ) : ?>
					<span class="cd-category-icon dashicons <?php echo esc_attr( $icon ); ?>" aria-hidden="true"></span>
				<?php endif; ?>
				<span class="cd-category-name"><?php echo esc_html( $term->name ); ?></span>
				<?php if ( 'yes' === $s['show_count'] ) : ?>
					<span class="cd-category-count"><?php echo esc_html( number_format_i18n( $term->count ) ); ?></span>
				<?php endif; ?>
				<?php if ( 'yes' === $s['show_description'] && $term->description ) : ?>
					<span class="cd-category-description"><?php echo esc_html( wp_trim_words( $term->description, 20 ) ); ?></span>
				<?php endif; ?>
			</a>
		</li>
	<?php endforeach; ?>
</ul>

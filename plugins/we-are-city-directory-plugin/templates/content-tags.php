<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * [cd_tags] (CD_Widgets::render_tags()).
 *
 * @var array     $s
 * @var WP_Term[] $terms
 * @var int       $min Smallest listing count.
 * @var int       $max Largest listing count.
 */
?>
<ul class="cd-tags cd-tags-<?php echo esc_attr( $s['style'] ); ?>">
	<?php foreach ( $terms as $term ) : ?>
		<?php
		$link  = get_term_link( $term );
		$scale = $max > $min ? ( $term->count - $min ) / ( $max - $min ) : 0.5;
		$style = 'cloud' === $s['style'] ? ' style="font-size:' . round( 0.85 + $scale * 0.9, 2 ) . 'em"' : '';
		?>
		<li class="cd-tag-item"<?php echo $style; // phpcs:ignore -- built from numbers above. ?>>
			<a href="<?php echo esc_url( is_wp_error( $link ) ? '#' : $link ); ?>"><?php echo esc_html( $term->name ); ?><?php if ( 'yes' === $s['show_count'] ) : ?> <span class="cd-tag-count">(<?php echo esc_html( number_format_i18n( $term->count ) ); ?>)</span><?php endif; ?></a>
		</li>
	<?php endforeach; ?>
</ul>

<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

// Resolve which directory type this archive/taxonomy page belongs to, since every
// registered type now shares this one template — is_post_type_archive() tells us
// directly on a plain CPT archive; on a taxonomy page the taxonomy name itself encodes
// it (CD_Directory_Types::category_tax()/tag_tax() are just "{post_type}_category"/"_tag").
$post_type = get_query_var( 'post_type' );
if ( is_array( $post_type ) ) {
	$post_type = reset( $post_type );
}
if ( ! $post_type && is_tax() ) {
	$taxonomy  = get_queried_object()->taxonomy;
	$post_type = preg_replace( '/_(category|tag)$/', '', $taxonomy );
}
$type = CD_Directory_Types::get( $post_type ) ?: CD_Directory_Types::get( CD_Directory_Types::default_post_type() );
$post_type = $type['post_type'];

// The featured header (Phase 76): the same rotating featured business as the front page, full width at the
// top of every type's archive, category and tag page. It is the benefit of the Featured package. Draws
// nothing when no listing holds the badge. A site can change it, its text included, or drop it with the filter (return false).
$cd_featured_atts = apply_filters(
	'cd_archive_featured_header_atts',
	array(
		'image_ratio' => '21-9',
		'title_align' => 'center',
		'title_size'  => 'large',
		'radius'      => '0',
		'reshuffle'   => '1h',
		// The text over the header (Phase 78): the page's own title, e.g. "Businesses", or the category name.
		'overlay_headline' => is_tax() ? single_term_title( '', false ) : $type['name_plural'],
	),
	$post_type
);
$cd_featured_html = is_array( $cd_featured_atts ) ? CD_Search::render_featured_spotlight( $cd_featured_atts ) : '';
if ( '' !== $cd_featured_html ) {
	echo '<div class="alignfull cd-archive-featured">' . $cd_featured_html . '</div>'; // phpcs:ignore -- already escaped internally.
}
?>
<div class="cd-archive">
	<h1 class="cd-archive-title">
		<?php is_tax() ? single_term_title() : print( esc_html( $type['name_plural'] ) ); ?>
	</h1>

	<?php echo CD_Search::render_search_form( array( 'post_type' => $post_type ) ); ?>
	<?php
	// The type's archive display (layout, results bar, …) from its Sorting & Layout screen,
	// filtered to this category or tag page.
	echo CD_Search::render_listings( CD_Listing_Display::archive_atts( $post_type ) );
	?>
</div>
<?php
get_footer();

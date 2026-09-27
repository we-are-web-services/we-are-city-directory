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

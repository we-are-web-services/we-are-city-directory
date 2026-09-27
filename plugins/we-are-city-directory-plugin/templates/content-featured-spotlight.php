<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * @var int[] $post_ids
 * @var array $display CD_Listing_Display::display_vars().
 */
$items = array_filter( array_map( array( 'CD_Listing_Card', 'item_from_post' ), $post_ids ) );
?>
<div class="cd-featured-spotlight">
	<?php include CD_PLUGIN_DIR . 'templates/listing-items.php'; ?>
</div>

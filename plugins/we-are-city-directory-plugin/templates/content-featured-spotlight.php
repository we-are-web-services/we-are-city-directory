<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var int[] $post_ids */
?>
<div class="cd-featured-spotlight">
	<div class="cd-listing-grid">
		<?php foreach ( $post_ids as $post_id ) : ?>
			<?php echo CD_Listing_Card::render( $post_id ); ?>
		<?php endforeach; ?>
	</div>
</div>

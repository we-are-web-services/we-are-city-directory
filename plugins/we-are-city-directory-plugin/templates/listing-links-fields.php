<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var int $post_id */

$linked = CD_Listing_Links::get_linked_list_for_display( $post_id );
?>
<div class="cd-listing-links-fields">
	<?php CD_Listing_Form::open_row( __( 'Linked Listings', 'city-directory' ), array( 'for' => 'cd_link_search_' . $post_id ) ); ?>
		<div class="cd-listing-links-manager" data-listing-id="<?php echo esc_attr( $post_id ); ?>">
			<ul class="cd-linked-listing-list">
				<?php foreach ( $linked as $link ) : ?>
					<li class="cd-linked-listing-row" data-target-id="<?php echo esc_attr( $link['id'] ); ?>">
						<span><?php echo esc_html( $link['title'] . ' (' . $link['type_label'] . ')' ); ?></span>
						<button type="button" class="button-link cd-unlink-listing"><?php esc_html_e( 'Remove', 'city-directory' ); ?></button>
					</li>
				<?php endforeach; ?>
			</ul>
			<input type="text" id="cd_link_search_<?php echo esc_attr( $post_id ); ?>" class="cd-link-search-input" placeholder="<?php echo esc_attr( current_user_can( 'manage_options' ) ? __( 'Search this owner\'s listings and events by name…', 'city-directory' ) : __( 'Search your listings and events by name…', 'city-directory' ) ); ?>" autocomplete="off" />
			<ul class="cd-link-search-results" hidden></ul>
		</div>
	<?php CD_Listing_Form::close_row( current_user_can( 'manage_options' ) ? __( 'Link other listings or events with the same owner as this one. Listings owned by someone else can\'t be linked.', 'city-directory' ) : __( 'Link your other listings or events to this one. Only listings you own can be linked.', 'city-directory' ) ); ?>
</div>

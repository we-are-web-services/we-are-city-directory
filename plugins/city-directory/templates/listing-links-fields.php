<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var int $post_id */
/** @var array $details */

$linked = CD_Listing_Links::get_linked_list_for_display( $post_id );
?>
<fieldset class="cd-listing-links-fields">
	<legend><?php esc_html_e( 'Linked Listings', 'city-directory' ); ?></legend>

	<label>
		<input type="checkbox" name="cd_allow_external_links" value="1" <?php checked( ! empty( $details['allow_external_links'] ) ); ?> />
		<?php esc_html_e( 'Allow other users to link their own listings/events to this one', 'city-directory' ); ?>
	</label>

	<div class="cd-listing-links-manager" data-listing-id="<?php echo esc_attr( $post_id ); ?>">
		<ul class="cd-linked-listing-list">
			<?php foreach ( $linked as $link ) : ?>
				<li class="cd-linked-listing-row" data-target-id="<?php echo esc_attr( $link['id'] ); ?>">
					<span><?php echo esc_html( $link['title'] . ' (' . $link['type_label'] . ')' ); ?></span>
					<button type="button" class="button-link cd-unlink-listing"><?php esc_html_e( 'Remove', 'city-directory' ); ?></button>
				</li>
			<?php endforeach; ?>
		</ul>

		<label for="cd_link_search_<?php echo esc_attr( $post_id ); ?>"><?php esc_html_e( 'Link another listing or event', 'city-directory' ); ?></label>
		<input type="text" id="cd_link_search_<?php echo esc_attr( $post_id ); ?>" class="cd-link-search-input" placeholder="<?php esc_attr_e( 'Search by name…', 'city-directory' ); ?>" autocomplete="off" />
		<ul class="cd-link-search-results" hidden></ul>
	</div>
</fieldset>

<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var WP_Post $post */
/** @var string $post_type */
/** @var string|null $message */
?>
<?php if ( $message ) : ?>
	<div class="cd-form-message"><?php echo esc_html( $message ); ?></div>
<?php endif; ?>

<form class="cd-submission-form cd-listing-form" method="post" enctype="multipart/form-data">
	<?php wp_nonce_field( CD_Listing_Editor::NONCE_ACTION, CD_Listing_Editor::NONCE_FIELD ); ?>
	<input type="hidden" name="cd_listing_id" value="<?php echo esc_attr( $post->ID ); ?>" />

	<?php CD_Listing_Form::render_fields( 'edit', $post_type, $post ); ?>

	<div class="cd-form-actions">
		<button type="submit"><?php esc_html_e( 'Save Changes', 'city-directory' ); ?></button>
	</div>
</form>

<?php $cd_delete_form = CD_Listing_Editor::delete_form_html( $post ); ?>
<?php if ( $cd_delete_form ) : ?>
	<p class="cd-listing-delete"><?php echo $cd_delete_form; // phpcs:ignore -- escaped in CD_Listing_Editor. ?></p>
<?php endif; ?>

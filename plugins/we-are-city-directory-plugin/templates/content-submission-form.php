<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var array $packages */
/** @var array $type */
/** @var string $post_type */
/** @var string|null $message */
?>
<?php if ( $message ) : ?>
	<div class="cd-form-message"><?php echo esc_html( $message ); ?></div>
<?php endif; ?>

<?php if ( empty( $packages ) ) : ?>
	<p><?php esc_html_e( 'Listing submissions are temporarily unavailable — no packages have been configured yet.', 'city-directory' ); ?></p>
<?php else : ?>
<form class="cd-submission-form cd-listing-form" method="post" enctype="multipart/form-data">
	<?php wp_nonce_field( CD_Submission_Form::NONCE_ACTION, CD_Submission_Form::NONCE_FIELD ); ?>
	<?php echo CD_Recaptcha::form_markup( 'submit_listing' ); // phpcs:ignore -- already escaped internally. ?>
	<input type="hidden" name="cd_post_type" value="<?php echo esc_attr( $post_type ); ?>" />

	<?php CD_Listing_Form::render_fields( 'submit', $post_type, null, array( 'packages' => $packages ) ); ?>

	<div class="cd-form-actions">
		<button type="button" class="cd-preview-button"><?php esc_html_e( 'Preview', 'city-directory' ); ?></button>
		<button type="submit"><?php esc_html_e( 'Submit Listing', 'city-directory' ); ?></button>
	</div>
	<?php echo CD_Turnstile::form_markup( 'submit_listing' ); // phpcs:ignore -- already escaped internally. Shown under the Submit button, nothing for administrators and editors. ?>
</form>
<?php endif; ?>

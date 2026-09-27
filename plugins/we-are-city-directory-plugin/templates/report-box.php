<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * "Report this listing" (CD_Reports::render_box()) — folded away under a small link so it doesn't
 * compete with the listing itself.
 *
 * @var WP_Post $post
 * @var WP_User $current
 */
?>
<div class="cd-report-box" id="cd-report">
	<?php if ( isset( $_GET['cd_reported'] ) ) : ?>
		<p class="cd-report-thanks" role="status"><?php esc_html_e( 'Thanks for letting us know. We\'ll take a look.', 'city-directory' ); ?></p>
	<?php else : ?>
		<details>
			<summary><?php esc_html_e( 'Report this listing', 'city-directory' ); ?></summary>
			<form class="cd-report-form" method="post" action="<?php echo esc_url( get_permalink( $post ) ); ?>">
				<?php wp_nonce_field( CD_Reports::NONCE_ACTION, CD_Reports::NONCE_FIELD ); ?>
				<input type="hidden" name="cd_listing_id" value="<?php echo esc_attr( $post->ID ); ?>" />

				<fieldset>
					<legend><?php esc_html_e( 'What\'s wrong?', 'city-directory' ); ?></legend>
					<?php foreach ( CD_Reports::reasons() as $value => $label ) : ?>
						<label class="cd-report-reason"><input type="radio" name="cd_report_reason" value="<?php echo esc_attr( $value ); ?>" required /> <?php echo esc_html( $label ); ?></label>
					<?php endforeach; ?>
				</fieldset>

				<label for="cd_report_message"><?php esc_html_e( 'Details (optional, needed for "Something else")', 'city-directory' ); ?></label>
				<textarea id="cd_report_message" name="cd_report_message" rows="3" maxlength="<?php echo esc_attr( CD_Reports::MESSAGE_MAX ); ?>"></textarea>

				<?php if ( ! $current->exists() ) : ?>
					<label for="cd_report_name"><?php esc_html_e( 'Your name (optional)', 'city-directory' ); ?></label>
					<input type="text" id="cd_report_name" name="cd_report_name" autocomplete="name" />
					<label for="cd_report_email"><?php esc_html_e( 'Your email', 'city-directory' ); ?></label>
					<input type="email" id="cd_report_email" name="cd_report_email" required autocomplete="email" />
				<?php endif; ?>

				<div class="cd-contact-hp" aria-hidden="true">
					<label for="cd_report_website"><?php esc_html_e( 'Leave this empty', 'city-directory' ); ?></label>
					<input type="text" id="cd_report_website" name="cd_report_website" tabindex="-1" autocomplete="off" />
				</div>

				<?php echo CD_Recaptcha::form_markup( 'report' ); // phpcs:ignore -- already escaped internally. ?>

				<button type="submit"><?php esc_html_e( 'Send Report', 'city-directory' ); ?></button>
			</form>
		</details>
	<?php endif; ?>
</div>

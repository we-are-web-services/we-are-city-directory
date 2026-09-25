<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var WP_Post $post */
/** @var string $singular */
/** @var WP_User $current */
?>
<div class="cd-contact-box" id="cd-contact">
	<?php /* translators: %s: custom post type singular name, e.g. "Listing" */ ?>
	<h3><?php echo esc_html( sprintf( __( 'Contact This %s', 'city-directory' ), $singular ) ); ?></h3>

	<?php if ( isset( $_GET['cd_contact_sent'] ) ) : ?>
		<p class="cd-contact-message cd-contact-success" role="status"><?php esc_html_e( 'Thanks — your message has been sent. They\'ll reply to the email address you gave.', 'city-directory' ); ?></p>
	<?php else : ?>
		<form class="cd-contact-form" method="post" action="<?php echo esc_url( get_permalink( $post ) ); ?>">
			<?php wp_nonce_field( CD_Contact::NONCE_ACTION, CD_Contact::NONCE_FIELD ); ?>
			<input type="hidden" name="cd_listing_id" value="<?php echo esc_attr( $post->ID ); ?>" />

			<label for="cd_contact_name"><?php esc_html_e( 'Your Name', 'city-directory' ); ?></label>
			<input type="text" id="cd_contact_name" name="cd_contact_name" required autocomplete="name" value="<?php echo esc_attr( $current->exists() ? $current->display_name : '' ); ?>" />

			<label for="cd_contact_email"><?php esc_html_e( 'Your Email', 'city-directory' ); ?></label>
			<input type="email" id="cd_contact_email" name="cd_contact_email" required autocomplete="email" value="<?php echo esc_attr( $current->exists() ? $current->user_email : '' ); ?>" />

			<label for="cd_contact_phone"><?php esc_html_e( 'Phone (optional)', 'city-directory' ); ?></label>
			<input type="tel" id="cd_contact_phone" name="cd_contact_phone" autocomplete="tel" />

			<label for="cd_contact_message"><?php esc_html_e( 'Message', 'city-directory' ); ?></label>
			<textarea id="cd_contact_message" name="cd_contact_message" rows="5" required maxlength="<?php echo esc_attr( CD_Contact::MESSAGE_MAX ); ?>"></textarea>

			<?php // Honeypot: hidden from people and screen readers; only bots fill it in. ?>
			<div class="cd-contact-hp" aria-hidden="true">
				<label for="cd_contact_website"><?php esc_html_e( 'Leave this empty', 'city-directory' ); ?></label>
				<input type="text" id="cd_contact_website" name="cd_contact_website" tabindex="-1" autocomplete="off" />
			</div>

			<?php echo CD_Recaptcha::form_markup( 'contact' ); // phpcs:ignore -- already escaped internally. ?>

			<button type="submit"><?php esc_html_e( 'Send Message', 'city-directory' ); ?></button>
			<p class="cd-contact-privacy"><?php esc_html_e( 'Your message goes straight to the business by email. Your email address is only shared with them.', 'city-directory' ); ?></p>
		</form>
	<?php endif; ?>
</div>

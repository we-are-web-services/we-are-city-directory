<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var WP_Post $post */
/** @var array|null $existing_claim */
$cd_type_name  = CD_Directory_Types::singular_name( $post );        // "Event"
$cd_type_lower = CD_Directory_Types::singular_name( $post, true );  // "event"
?>
<div class="cd-claim-box">
	<?php if ( isset( $_GET['cd_claim_submitted'] ) ) : ?>
		<p class="cd-claim-message cd-claim-success"><?php esc_html_e( 'Thanks — check your email for a confirmation link to complete your claim.', 'city-directory' ); ?></p>
	<?php elseif ( isset( $_GET['cd_claim_exists'] ) ) : ?>
		<p class="cd-claim-message"><?php /* translators: %s: type name, lowercase, e.g. "event" */ echo esc_html( sprintf( __( 'You already have a claim in progress for this %s.', 'city-directory' ), $cd_type_lower ) ); ?></p>
	<?php elseif ( isset( $_GET['cd_claim_confirmed'] ) ) : ?>
		<p class="cd-claim-message cd-claim-success"><?php esc_html_e( 'Your email is confirmed and your claim has been submitted.', 'city-directory' ); ?></p>
	<?php elseif ( isset( $_GET['cd_claim_confirmation_resent'] ) ) : ?>
		<p class="cd-claim-message cd-claim-success"><?php esc_html_e( 'Confirmation email resent — please check your inbox.', 'city-directory' ); ?></p>
	<?php endif; ?>

	<?php if ( $existing_claim && 'pending_confirmation' === $existing_claim['status'] ) : ?>

		<h3><?php esc_html_e( 'Confirm Your Claim', 'city-directory' ); ?></h3>
		<p><?php esc_html_e( 'We\'ve sent a confirmation link to your email address — click it to complete your claim.', 'city-directory' ); ?></p>
		<a href="<?php echo esc_url( add_query_arg( 'cd_resend_claim_confirmation', $existing_claim['id'] ) ); ?>"><?php esc_html_e( 'Resend confirmation email', 'city-directory' ); ?></a>

	<?php elseif ( $existing_claim && 'pending' === $existing_claim['status'] ) : ?>

		<h3><?php esc_html_e( 'Claim Submitted', 'city-directory' ); ?></h3>
		<p><?php /* translators: %s: type name, lowercase */ echo esc_html( sprintf( __( 'Your claim is awaiting review. We\'ll update this %s once it\'s been processed.', 'city-directory' ), $cd_type_lower ) ); ?></p>

	<?php else : ?>

		<h3><?php /* translators: %s: type name, e.g. "Event" */ echo esc_html( sprintf( __( 'Is This Your %s?', 'city-directory' ), $cd_type_name ) ); ?></h3>

		<?php if ( $existing_claim && 'rejected' === $existing_claim['status'] ) : ?>
			<p class="description"><?php /* translators: %s: type name, lowercase */ echo esc_html( sprintf( __( 'Your previous claim on this %s wasn\'t approved. You can submit a new one below.', 'city-directory' ), $cd_type_lower ) ); ?></p>
		<?php endif; ?>

		<?php if ( is_user_logged_in() ) : ?>

			<form class="cd-claim-form" method="post">
				<?php wp_nonce_field( 'cd_submit_claim', 'cd_claim_nonce' ); ?>
				<input type="hidden" name="cd_listing_id" value="<?php echo esc_attr( $post->ID ); ?>" />
				<?php echo CD_Form_Guard::form_markup(); // phpcs:ignore -- already escaped internally. ?>
				<?php echo CD_Recaptcha::form_markup( 'claim' ); // phpcs:ignore -- already escaped internally. ?>
				<?php echo CD_Turnstile::form_markup( 'claim' ); // phpcs:ignore -- already escaped internally. ?>

				<label for="cd_claim_name"><?php esc_html_e( 'Your Name', 'city-directory' ); ?></label>
				<input type="text" id="cd_claim_name" name="cd_claim_name" value="<?php echo esc_attr( wp_get_current_user()->display_name ); ?>" required />

				<p class="description">
					<?php printf( esc_html__( 'Confirmation will be sent to %s.', 'city-directory' ), esc_html( wp_get_current_user()->user_email ) ); ?>
				</p>

				<label for="cd_claim_phone"><?php esc_html_e( 'Phone', 'city-directory' ); ?></label>
				<input type="text" id="cd_claim_phone" name="cd_claim_phone" />

				<label for="cd_claim_note"><?php esc_html_e( 'Anything else we should know? (optional)', 'city-directory' ); ?></label>
				<textarea id="cd_claim_note" name="cd_claim_note" rows="3"></textarea>

				<button type="submit"><?php /* translators: %s: type name, e.g. "Event" */ echo esc_html( sprintf( __( 'Claim This %s', 'city-directory' ), $cd_type_name ) ); ?></button>
			</form>

		<?php else : ?>

			<p class="cd-claim-login-hint">
				<?php
				printf(
					/* translators: %s: login URL */
					wp_kses( __( 'Already have an account? <a href="%s">Log in</a>, then come back to this page to claim it.', 'city-directory' ), array( 'a' => array( 'href' => array() ) ) ),
					esc_url( wp_login_url( get_permalink( $post ) ) )
				);
				?>
			</p>

			<form class="cd-claim-form cd-claim-register-form" method="post">
				<?php wp_nonce_field( 'cd_submit_claim', 'cd_claim_nonce' ); ?>
				<input type="hidden" name="cd_listing_id" value="<?php echo esc_attr( $post->ID ); ?>" />
				<?php echo CD_Form_Guard::form_markup(); // phpcs:ignore -- already escaped internally. ?>
				<?php echo CD_Recaptcha::form_markup( 'claim' ); // phpcs:ignore -- already escaped internally. ?>
				<?php echo CD_Turnstile::form_markup( 'claim' ); // phpcs:ignore -- already escaped internally. ?>

				<label for="cd_claim_name"><?php esc_html_e( 'Your Name', 'city-directory' ); ?></label>
				<input type="text" id="cd_claim_name" name="cd_claim_name" required />

				<label for="cd_claim_email"><?php esc_html_e( 'Email', 'city-directory' ); ?></label>
				<input type="email" id="cd_claim_email" name="cd_claim_email" required />

				<label for="cd_claim_password"><?php esc_html_e( 'Choose a Password', 'city-directory' ); ?></label>
				<input type="password" id="cd_claim_password" name="cd_claim_password" minlength="8" required />

				<label for="cd_claim_phone"><?php esc_html_e( 'Phone', 'city-directory' ); ?></label>
				<input type="text" id="cd_claim_phone" name="cd_claim_phone" />

				<label for="cd_claim_note"><?php esc_html_e( 'Anything else we should know? (optional)', 'city-directory' ); ?></label>
				<textarea id="cd_claim_note" name="cd_claim_note" rows="3"></textarea>

				<button type="submit"><?php /* translators: %s: type name, e.g. "Event" */ echo esc_html( sprintf( __( 'Create Account & Claim This %s', 'city-directory' ), $cd_type_name ) ); ?></button>
			</form>

		<?php endif; ?>

	<?php endif; ?>
</div>

<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="cd-submission-gate">
	<h3><?php esc_html_e( 'Log In or Create an Account to Submit a Listing', 'city-directory' ); ?></h3>

	<p class="cd-claim-login-hint">
		<?php
		printf(
			/* translators: %s: login URL */
			wp_kses( __( 'Already have an account? <a href="%s">Log in</a>.', 'city-directory' ), array( 'a' => array( 'href' => array() ) ) ),
			esc_url( wp_login_url( get_permalink() ) )
		);
		?>
	</p>

	<form class="cd-claim-form cd-claim-register-form" method="post">
		<?php wp_nonce_field( CD_Submission_Form::REGISTER_NONCE_ACTION, CD_Submission_Form::REGISTER_NONCE_FIELD ); ?>

		<label for="cd_register_name"><?php esc_html_e( 'Your Name', 'city-directory' ); ?></label>
		<input type="text" id="cd_register_name" name="cd_register_name" required />

		<label for="cd_register_email"><?php esc_html_e( 'Email', 'city-directory' ); ?></label>
		<input type="email" id="cd_register_email" name="cd_register_email" required />

		<label for="cd_register_password"><?php esc_html_e( 'Choose a Password', 'city-directory' ); ?></label>
		<input type="password" id="cd_register_password" name="cd_register_password" minlength="8" required />

		<button type="submit"><?php esc_html_e( 'Create Account', 'city-directory' ); ?></button>
	</form>
</div>

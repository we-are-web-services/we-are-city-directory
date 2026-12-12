<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="cd-submission-gate">
	<h3><?php esc_html_e( 'Log In or Create an Account to Submit a Listing', 'city-directory' ); ?></h3>

	<?php
	// Prefer this plugin's own [cd_login] page when the owner has set one up (see
	// CD_Login::find_login_page_url()'s doc-comment), carrying the current page back as
	// cd_redirect so a successful login returns here instead of stranding the visitor on the
	// login page. Falls back to wp-login.php, unchanged, when no such page exists yet.
	$cd_login_page_url = CD_Login::find_login_page_url();
	$cd_login_url      = $cd_login_page_url
		? add_query_arg( 'cd_redirect', rawurlencode( get_permalink() ), $cd_login_page_url )
		: wp_login_url( get_permalink() );
	?>
	<p class="cd-claim-login-hint">
		<?php
		printf(
			/* translators: %s: login URL */
			wp_kses( __( 'Already have an account? <a href="%s">Log in</a>.', 'city-directory' ), array( 'a' => array( 'href' => array() ) ) ),
			esc_url( $cd_login_url )
		);
		?>
	</p>

	<form class="cd-claim-form cd-claim-register-form" method="post">
		<?php wp_nonce_field( CD_Submission_Form::REGISTER_NONCE_ACTION, CD_Submission_Form::REGISTER_NONCE_FIELD ); ?>
		<?php echo CD_Recaptcha::form_markup( 'register' ); // phpcs:ignore -- already escaped internally. ?>
		<?php echo CD_Turnstile::form_markup( 'register' ); // phpcs:ignore -- already escaped internally. ?>
		<?php echo CD_Form_Guard::form_markup(); // phpcs:ignore -- already escaped internally. ?>

		<label for="cd_register_name"><?php esc_html_e( 'Your Name', 'city-directory' ); ?></label>
		<input type="text" id="cd_register_name" name="cd_register_name" required />

		<label for="cd_register_email"><?php esc_html_e( 'Email', 'city-directory' ); ?></label>
		<input type="email" id="cd_register_email" name="cd_register_email" required />

		<label for="cd_register_password"><?php esc_html_e( 'Choose a Password', 'city-directory' ); ?></label>
		<input type="password" id="cd_register_password" name="cd_register_password" minlength="8" required />

		<button type="submit"><?php esc_html_e( 'Create Account', 'city-directory' ); ?></button>
	</form>
</div>

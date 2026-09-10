<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var string|null $error */
?>
<div class="cd-login-form-wrap">
	<?php if ( $error ) : ?>
		<p class="cd-form-error"><?php echo esc_html( $error ); ?></p>
	<?php endif; ?>

	<form class="cd-claim-form cd-login-form" method="post">
		<?php wp_nonce_field( CD_Login::NONCE_ACTION, CD_Login::NONCE_FIELD ); ?>
		<?php echo CD_Recaptcha::form_markup( 'login' ); // phpcs:ignore -- already escaped internally. ?>
		<input type="hidden" name="cd_login_redirect" value="<?php echo esc_url( isset( $_GET['cd_redirect'] ) ? esc_url_raw( wp_unslash( $_GET['cd_redirect'] ) ) : '' ); ?>" />

		<label for="cd_login_username"><?php esc_html_e( 'Username or Email', 'city-directory' ); ?></label>
		<input type="text" id="cd_login_username" name="cd_login_username" required />

		<label for="cd_login_password"><?php esc_html_e( 'Password', 'city-directory' ); ?></label>
		<input type="password" id="cd_login_password" name="cd_login_password" required />

		<label class="cd-login-remember">
			<input type="checkbox" name="cd_login_remember" value="1" />
			<?php esc_html_e( 'Remember Me', 'city-directory' ); ?>
		</label>

		<button type="submit"><?php esc_html_e( 'Log In', 'city-directory' ); ?></button>
	</form>

	<p class="cd-login-lost-password">
		<a href="<?php echo esc_url( wp_lostpassword_url() ); ?>"><?php esc_html_e( 'Lost your password?', 'city-directory' ); ?></a>
	</p>
</div>

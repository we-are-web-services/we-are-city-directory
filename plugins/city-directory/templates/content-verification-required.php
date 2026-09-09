<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="cd-submission-gate">
	<?php if ( isset( $_GET['cd_registered'] ) ) : ?>
		<p class="cd-form-message"><?php esc_html_e( 'Account created! Check your email for a verification link, then come back here to submit your listing.', 'city-directory' ); ?></p>
	<?php elseif ( isset( $_GET['cd_verification_resent'] ) ) : ?>
		<p class="cd-form-message"><?php esc_html_e( 'Verification email resent — please check your inbox.', 'city-directory' ); ?></p>
	<?php else : ?>
		<p class="cd-form-message"><?php esc_html_e( 'Please verify your email address before submitting a listing.', 'city-directory' ); ?></p>
	<?php endif; ?>

	<p><a href="<?php echo esc_url( add_query_arg( 'cd_resend_verification', '1' ) ); ?>"><?php esc_html_e( 'Resend verification email', 'city-directory' ); ?></a></p>
</div>

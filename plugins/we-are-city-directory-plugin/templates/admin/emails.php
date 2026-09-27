<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Listings → Emails (CD_Emails::render_page()).
 *
 * @var array $settings CD_Emails::settings().
 */
$tag_help = CD_Emails::tag_help();
?>
<div class="wrap cd-emails-screen">
	<h1><?php esc_html_e( 'Emails', 'city-directory' ); ?></h1>
	<?php if ( ! empty( $_GET['saved'] ) ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Saved.', 'city-directory' ); ?></p></div>
	<?php endif; ?>
	<p class="description"><?php esc_html_e( 'Every email goes out through WordPress\'s normal mail sending, so your mail plugin (e.g. Postmark) delivers it. Which emails are sent at all is set in Settings → Email Notifications.', 'city-directory' ); ?></p>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="cd_save_emails" />
		<?php wp_nonce_field( 'cd_save_emails' ); ?>

		<h2><?php esc_html_e( 'Look', 'city-directory' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Format', 'city-directory' ); ?></th>
				<td>
					<label><input type="radio" name="cd_emails[format]" value="plain" <?php checked( 'plain', $settings['format'] ); ?> /> <?php esc_html_e( 'Plain text', 'city-directory' ); ?></label><br />
					<label><input type="radio" name="cd_emails[format]" value="branded" <?php checked( 'branded', $settings['format'] ); ?> /> <?php esc_html_e( 'Branded: your logo and brand color around the same text', 'city-directory' ); ?></label>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="cd_emails_logo"><?php esc_html_e( 'Logo (Branded)', 'city-directory' ); ?></label></th>
				<td>
					<input type="url" id="cd_emails_logo" name="cd_emails[logo]" value="<?php echo esc_attr( $settings['logo'] ); ?>" class="regular-text" placeholder="https://" />
					<p class="description"><?php esc_html_e( 'An image URL. Blank uses the theme\'s site logo, or the site name.', 'city-directory' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="cd_emails_footer"><?php esc_html_e( 'Footer (Branded)', 'city-directory' ); ?></label></th>
				<td><textarea id="cd_emails_footer" name="cd_emails[footer]" rows="2" class="large-text"><?php echo esc_textarea( $settings['footer'] ); ?></textarea></td>
			</tr>
		</table>

		<h2><?php esc_html_e( 'Wording', 'city-directory' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Leave a box blank to keep the built-in wording. Tags in square brackets, like [#listing_title#], are replaced when the email is sent.', 'city-directory' ); ?></p>
		<?php foreach ( CD_Emails::registry() as $key => $email ) : ?>
			<?php $template = $settings['templates'][ $key ] ?? array( 'subject' => '', 'body' => '' ); ?>
			<details class="cd-email-template"<?php echo ( $template['subject'] || $template['body'] ) ? ' open' : ''; ?>>
				<summary>
					<strong><?php echo esc_html( $email['label'] ); ?></strong>
					<span class="description">— <?php echo 'admin' === $email['to'] ? esc_html__( 'to the admin', 'city-directory' ) : esc_html__( 'to the owner or visitor', 'city-directory' ); ?><?php echo ( $template['subject'] || $template['body'] ) ? ' · ' . esc_html__( 'customized', 'city-directory' ) : ''; ?></span>
				</summary>
				<p><label><?php esc_html_e( 'Subject', 'city-directory' ); ?><br />
					<input type="text" class="large-text" name="cd_emails[templates][<?php echo esc_attr( $key ); ?>][subject]" value="<?php echo esc_attr( $template['subject'] ); ?>" /></label></p>
				<p><label><?php esc_html_e( 'Body', 'city-directory' ); ?><br />
					<textarea class="large-text" rows="7" name="cd_emails[templates][<?php echo esc_attr( $key ); ?>][body]"><?php echo esc_textarea( $template['body'] ); ?></textarea></label></p>
				<p class="description"><?php esc_html_e( 'Tags:', 'city-directory' ); ?>
					<?php foreach ( array_merge( array( 'site_name', 'site_url' ), $email['tags'] ) as $tag ) : ?>
						<code title="<?php echo esc_attr( $tag_help[ $tag ] ?? '' ); ?>">[#<?php echo esc_html( $tag ); ?>#]</code>
					<?php endforeach; ?>
				</p>
			</details>
		<?php endforeach; ?>

		<?php submit_button( __( 'Save', 'city-directory' ) ); ?>
	</form>
</div>

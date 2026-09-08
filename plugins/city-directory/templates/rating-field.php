<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<p class="comment-form-rating">
	<label><?php esc_html_e( 'Your Rating', 'city-directory' ); ?> <span class="required">*</span></label>
	<fieldset class="cd-star-input">
		<legend class="screen-reader-text"><?php esc_html_e( 'Your Rating', 'city-directory' ); ?></legend>
		<?php for ( $i = 5; $i >= 1; $i-- ) : ?>
			<input type="radio" id="cd_rating_<?php echo esc_attr( $i ); ?>" name="cd_rating" value="<?php echo esc_attr( $i ); ?>" required />
			<label for="cd_rating_<?php echo esc_attr( $i ); ?>" title="<?php echo esc_attr( sprintf( _n( '%d star', '%d stars', $i, 'city-directory' ), $i ) ); ?>">★</label>
		<?php endfor; ?>
	</fieldset>
</p>

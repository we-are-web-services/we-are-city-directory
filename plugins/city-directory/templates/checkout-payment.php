<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var WP_Post $post */
/** @var array $package */
?>
<div class="cd-checkout" id="cd-checkout-app" data-listing-id="<?php echo esc_attr( $post->ID ); ?>">
	<h2><?php esc_html_e( 'Complete Your Payment', 'city-directory' ); ?></h2>

	<div class="cd-checkout-summary">
		<p>
			<?php
			printf(
				/* translators: 1: listing title, 2: package name, 3: formatted price */
				esc_html__( '%1$s — %2$s (%3$s)', 'city-directory' ),
				esc_html( get_the_title( $post ) ),
				esc_html( $package['name'] ),
				esc_html(
					sprintf(
						'$%s / %s',
						number_format_i18n( $package['price_cents'] / 100, 2 ),
						'year' === $package['billing_interval'] ? __( 'year', 'city-directory' ) : __( 'month', 'city-directory' )
					)
				)
			);
			?>
		</p>
	</div>

	<form id="cd-checkout-form">
		<div id="cd-payment-element"><p><?php esc_html_e( 'Loading payment form…', 'city-directory' ); ?></p></div>
		<div id="cd-checkout-error" class="cd-checkout-error" role="alert"></div>
		<button type="submit" id="cd-checkout-submit" disabled>
			<?php esc_html_e( 'Pay & Activate Listing', 'city-directory' ); ?>
		</button>
	</form>

	<div id="cd-checkout-success" hidden>
		<p><?php esc_html_e( 'Payment successful! Your listing is being activated — this usually takes just a few seconds.', 'city-directory' ); ?></p>
		<p><a href="<?php echo esc_url( get_permalink( $post ) ); ?>"><?php esc_html_e( 'View your listing', 'city-directory' ); ?></a></p>
	</div>
</div>

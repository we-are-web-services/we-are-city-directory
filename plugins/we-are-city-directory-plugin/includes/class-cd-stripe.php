<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Thin wrapper around Stripe's REST API via wp_remote_*, matching this plugin's existing
 * no-SDK/no-Composer convention (see CD_Geocoding) — the Stripe API is plain HTTP with
 * form-encoded bodies, so a client library buys little here beyond dependency weight.
 */
class CD_Stripe {

	const API_BASE = 'https://api.stripe.com/v1';

	public static function mode() {
		return get_option( 'cd_stripe_mode', 'test' ) === 'live' ? 'live' : 'test';
	}

	public static function secret_key() {
		return get_option( 'cd_stripe_secret_key_' . self::mode(), '' );
	}

	public static function publishable_key() {
		return get_option( 'cd_stripe_publishable_key_' . self::mode(), '' );
	}

	public static function webhook_secret() {
		return get_option( 'cd_stripe_webhook_secret_' . self::mode(), '' );
	}

	public static function is_configured() {
		return '' !== self::secret_key();
	}

	/**
	 * @param string $method  GET|POST|DELETE
	 * @param string $path    e.g. 'customers' or 'subscriptions/sub_123'
	 * @param array  $params  Form params — nested arrays are encoded Stripe's expected way
	 *                        (bracket notation) by http_build_query(), no custom encoder needed.
	 * @param string $idempotency_key Optional — passed for create calls that must not
	 *                                double-fire on a network retry (e.g. create_subscription).
	 * @return array|WP_Error Decoded JSON body on success.
	 */
	public static function request( $method, $path, array $params = array(), $idempotency_key = '' ) {
		if ( ! self::is_configured() ) {
			return new WP_Error( 'cd_stripe_not_configured', __( 'Stripe is not configured (Settings → City Directory).', 'city-directory' ) );
		}

		$args = array(
			'method'  => $method,
			'timeout' => 15,
			'headers' => array(
				'Authorization' => 'Bearer ' . self::secret_key(),
			),
		);

		if ( $idempotency_key ) {
			$args['headers']['Idempotency-Key'] = $idempotency_key;
		}

		$url = self::API_BASE . '/' . ltrim( $path, '/' );

		if ( 'GET' === $method ) {
			if ( $params ) {
				$url .= '?' . http_build_query( $params );
			}
		} else {
			$args['headers']['Content-Type'] = 'application/x-www-form-urlencoded';
			$args['body']                    = http_build_query( $params );
		}

		$response = wp_remote_request( $url, $args );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( $code < 200 || $code >= 300 ) {
			$message = $body['error']['message'] ?? __( 'Unknown Stripe error.', 'city-directory' );
			return new WP_Error( 'cd_stripe_api_error', $message, array( 'status' => $code, 'stripe_error' => $body['error'] ?? null ) );
		}

		return $body;
	}

	public static function create_product( $name, $description = '' ) {
		return self::request( 'POST', 'products', array_filter( array( 'name' => $name, 'description' => $description ) ) );
	}

	public static function update_product( $product_id, $name, $description = '' ) {
		return self::request( 'POST', "products/{$product_id}", array_filter( array( 'name' => $name, 'description' => $description ) ) );
	}

	public static function archive_price( $price_id ) {
		return self::request( 'POST', "prices/{$price_id}", array( 'active' => 'false' ) );
	}

	/**
	 * Stripe Prices are immutable once created — an amount/interval change always means
	 * creating a brand new Price object, not editing the old one. Callers are responsible
	 * for archiving the previous price (CD_Packages does this on save).
	 */
	public static function create_price( $product_id, $amount_cents, $interval ) {
		$params = array(
			'product'    => $product_id,
			'currency'   => 'usd',
			'unit_amount' => (int) $amount_cents,
		);
		if ( $interval ) {
			$params['recurring'] = array( 'interval' => $interval );
		}
		return self::request( 'POST', 'prices', $params );
	}

	public static function create_customer( $email, $name, $user_id ) {
		return self::request(
			'POST',
			'customers',
			array(
				'email'    => $email,
				'name'     => $name,
				'metadata' => array( 'wp_user_id' => $user_id ),
			),
			'cd_customer_' . $user_id
		);
	}

	public static function get_or_create_customer_id( $user_id ) {
		$existing = get_user_meta( $user_id, 'cd_stripe_customer_id_' . self::mode(), true );
		if ( $existing ) {
			return $existing;
		}

		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return new WP_Error( 'cd_invalid_user', __( 'Invalid user for Stripe customer creation.', 'city-directory' ) );
		}

		$customer = self::create_customer( $user->user_email, $user->display_name, $user_id );
		if ( is_wp_error( $customer ) ) {
			return $customer;
		}

		update_user_meta( $user_id, 'cd_stripe_customer_id_' . self::mode(), $customer['id'] );
		return $customer['id'];
	}

	/**
	 * Creates a subscription in `default_incomplete` status — the recommended pattern for a
	 * custom (non-Checkout) integration: Stripe returns a PaymentIntent client_secret on the
	 * first invoice, which the front end confirms via the embedded Payment Element. The
	 * subscription only becomes `active` once that payment actually succeeds (via webhook).
	 */
	public static function create_subscription( $customer_id, $price_id, $idempotency_key ) {
		return self::request(
			'POST',
			'subscriptions',
			array(
				'customer'               => $customer_id,
				'items'                  => array( array( 'price' => $price_id ) ),
				'payment_behavior'       => 'default_incomplete',
				'payment_settings'       => array( 'save_default_payment_method' => 'on_subscription' ),
				'expand'                 => array( 'latest_invoice.payment_intent' ),
			),
			$idempotency_key
		);
	}

	public static function retrieve_subscription( $subscription_id ) {
		return self::request( 'GET', "subscriptions/{$subscription_id}", array( 'expand' => array( 'latest_invoice.payment_intent' ) ) );
	}

	public static function cancel_subscription( $subscription_id ) {
		return self::request( 'DELETE', "subscriptions/{$subscription_id}" );
	}

	/**
	 * Ends a subscription when its current paid period runs out (true), or takes that back
	 * (false). Stripe then sends customer.subscription.deleted at the end of the period.
	 */
	public static function set_cancel_at_period_end( $subscription_id, $cancel ) {
		return self::request( 'POST', "subscriptions/{$subscription_id}", array( 'cancel_at_period_end' => $cancel ? 'true' : 'false' ) );
	}

	/**
	 * Swaps a subscription to a new price with Stripe computing proration automatically.
	 * `proration_behavior: always_invoice` charges/credits the difference immediately
	 * rather than silently rolling it into the next regular invoice — the customer should
	 * always see what happened to their card right away, not be surprised later.
	 */
	public static function change_subscription_price( $subscription_id, $item_id, $new_price_id ) {
		return self::request(
			'POST',
			"subscriptions/{$subscription_id}",
			array(
				'items'               => array( array( 'id' => $item_id, 'price' => $new_price_id ) ),
				'proration_behavior'  => 'always_invoice',
			)
		);
	}

	public static function preview_upcoming_invoice( $customer_id, $subscription_id, $item_id, $new_price_id ) {
		return self::request(
			'GET',
			'invoices/upcoming',
			array(
				'customer'                     => $customer_id,
				'subscription'                 => $subscription_id,
				'subscription_items'           => array( array( 'id' => $item_id, 'price' => $new_price_id ) ),
				'subscription_proration_behavior' => 'always_invoice',
			)
		);
	}

	public static function list_invoices( $customer_id, $limit = 10 ) {
		return self::request( 'GET', 'invoices', array( 'customer' => $customer_id, 'limit' => $limit ) );
	}

	public static function create_setup_intent( $customer_id ) {
		return self::request(
			'POST',
			'setup_intents',
			array(
				'customer'             => $customer_id,
				'payment_method_types' => array( 'card' ),
			)
		);
	}

	public static function update_subscription_default_payment_method( $subscription_id, $payment_method_id ) {
		return self::request(
			'POST',
			"subscriptions/{$subscription_id}",
			array(
				'default_payment_method' => $payment_method_id,
				'expand'                 => array( 'latest_invoice' ),
			)
		);
	}

	public static function pay_invoice( $invoice_id ) {
		return self::request( 'POST', "invoices/{$invoice_id}/pay" );
	}

	/**
	 * Manual signature verification (Stripe's documented HMAC-SHA256 scheme) since we're not
	 * using stripe-php, which normally does this for you. `hash_equals()` specifically (not
	 * `===`) to avoid a timing side-channel on the comparison.
	 */
	public static function verify_webhook_signature( $payload, $sig_header, $secret ) {
		if ( ! $secret ) {
			return new WP_Error( 'cd_stripe_no_webhook_secret', __( 'No Stripe webhook secret configured.', 'city-directory' ) );
		}

		$parts = array();
		foreach ( explode( ',', (string) $sig_header ) as $part ) {
			$pair = explode( '=', $part, 2 );
			if ( 2 === count( $pair ) ) {
				$parts[ $pair[0] ] = $pair[1];
			}
		}

		if ( empty( $parts['t'] ) || empty( $parts['v1'] ) ) {
			return new WP_Error( 'cd_stripe_bad_signature_header', __( 'Malformed Stripe-Signature header.', 'city-directory' ) );
		}

		$signed_payload      = $parts['t'] . '.' . $payload;
		$expected_signature  = hash_hmac( 'sha256', $signed_payload, $secret );

		if ( ! hash_equals( $expected_signature, $parts['v1'] ) ) {
			return new WP_Error( 'cd_stripe_signature_mismatch', __( 'Stripe webhook signature verification failed.', 'city-directory' ) );
		}

		// Reject events older than 5 minutes — the standard replay-attack mitigation Stripe's
		// own libraries apply, since a valid-but-old signed payload could otherwise be replayed.
		if ( abs( time() - (int) $parts['t'] ) > 300 ) {
			return new WP_Error( 'cd_stripe_signature_stale', __( 'Stripe webhook timestamp is too old.', 'city-directory' ) );
		}

		return true;
	}
}

<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The custom (no Stripe-hosted-page) checkout and subscription-management flow — everything
 * here stays on the site: an embedded Stripe Payment Element for the initial charge, and
 * plain REST calls + Stripe's raw Subscription API for upgrade/downgrade/cancel/card-update,
 * rather than redirecting to Stripe Checkout or the Billing Portal.
 */
class CD_Checkout {

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
		add_shortcode( 'cd_my_subscription', array( __CLASS__, 'render_my_subscription' ) );
	}

	public static function register_routes() {
		register_rest_route(
			'city-directory/v1',
			'/create-subscription',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'create_subscription_intent' ),
				'permission_callback' => 'is_user_logged_in',
			)
		);
		register_rest_route(
			'city-directory/v1',
			'/stripe-webhook',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'webhook' ),
				'permission_callback' => '__return_true',
			)
		);
		register_rest_route(
			'city-directory/v1',
			'/preview-upgrade',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'preview_upgrade' ),
				'permission_callback' => 'is_user_logged_in',
			)
		);
		register_rest_route(
			'city-directory/v1',
			'/change-subscription',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'change_subscription' ),
				'permission_callback' => 'is_user_logged_in',
			)
		);
		register_rest_route(
			'city-directory/v1',
			'/cancel-subscription',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'cancel_subscription_route' ),
				'permission_callback' => 'is_user_logged_in',
			)
		);
		register_rest_route(
			'city-directory/v1',
			'/keep-plan',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'keep_plan_route' ),
				'permission_callback' => 'is_user_logged_in',
			)
		);
		register_rest_route(
			'city-directory/v1',
			'/resume-subscription',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'resume_subscription_route' ),
				'permission_callback' => 'is_user_logged_in',
			)
		);
		register_rest_route(
			'city-directory/v1',
			'/update-payment-method',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'update_payment_method_intent' ),
				'permission_callback' => 'is_user_logged_in',
			)
		);
		register_rest_route(
			'city-directory/v1',
			'/confirm-payment-method',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'confirm_payment_method_update' ),
				'permission_callback' => 'is_user_logged_in',
			)
		);
		register_rest_route(
			'city-directory/v1',
			'/begin-upgrade',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'begin_upgrade_route' ),
				'permission_callback' => 'is_user_logged_in',
			)
		);
		register_rest_route(
			'city-directory/v1',
			'/discard-upgrade',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'discard_upgrade_route' ),
				'permission_callback' => 'is_user_logged_in',
			)
		);
	}

	protected static function authorize_listing_owner( $listing_id ) {
		$post = get_post( $listing_id );
		if ( ! $post || ! CD_Directory_Types::is_registered( $post->post_type ) ) {
			return new WP_Error( 'cd_invalid_listing', __( 'Listing not found.', 'city-directory' ), array( 'status' => 404 ) );
		}
		if ( get_current_user_id() !== (int) $post->post_author && ! current_user_can( 'manage_options' ) ) {
			return new WP_Error( 'cd_forbidden', __( 'Not authorized.', 'city-directory' ), array( 'status' => 403 ) );
		}
		return $post;
	}

	/**
	 * Creates (or, on reload, safely reuses) a Stripe subscription in `default_incomplete`
	 * status for a listing's paid package, returning the PaymentIntent client_secret the
	 * front end needs to confirm payment via the embedded Payment Element.
	 */
	public static function create_subscription_intent( WP_REST_Request $request ) {
		$listing_id = (int) $request->get_param( 'listing_id' );
		$auth       = self::authorize_listing_owner( $listing_id );
		if ( is_wp_error( $auth ) ) {
			return $auth;
		}

		$sub_row = CD_Subscriptions::get_by_listing( $listing_id );
		if ( ! $sub_row || ! $sub_row['package_id'] ) {
			return new WP_Error( 'cd_no_package', __( 'This listing has no package assigned.', 'city-directory' ), array( 'status' => 400 ) );
		}
		$package = CD_Packages::get( $sub_row['package_id'] );
		if ( ! $package || CD_Packages::is_free( $package ) ) {
			return new WP_Error( 'cd_free_package', __( 'This package does not require payment.', 'city-directory' ), array( 'status' => 400 ) );
		}

		// Reuse an already-created-but-unfinished subscription on page reload, rather than
		// creating a second one — the idempotency key on create_subscription() below is a
		// second layer of the same protection for a same-request retry.
		if ( $sub_row['stripe_subscription_id'] ) {
			$existing = CD_Stripe::retrieve_subscription( $sub_row['stripe_subscription_id'] );
			if ( ! is_wp_error( $existing ) && 'incomplete' === $existing['status'] ) {
				$client_secret = $existing['latest_invoice']['payment_intent']['client_secret'] ?? null;
				if ( $client_secret ) {
					return new WP_REST_Response( array( 'client_secret' => $client_secret, 'publishable_key' => CD_Stripe::publishable_key() ), 200 );
				}
			}
		}

		$customer_id = CD_Stripe::get_or_create_customer_id( get_current_user_id() );
		if ( is_wp_error( $customer_id ) ) {
			return $customer_id;
		}

		$subscription = CD_Stripe::create_subscription( $customer_id, $package['stripe_price_id'], 'cd_sub_' . $listing_id );
		if ( is_wp_error( $subscription ) ) {
			return $subscription;
		}

		CD_Subscriptions::create_pending_subscription( $listing_id, get_current_user_id(), $package['id'], $customer_id, $subscription['id'] );

		$client_secret = $subscription['latest_invoice']['payment_intent']['client_secret'] ?? null;
		if ( ! $client_secret ) {
			return new WP_Error( 'cd_no_client_secret', __( 'Stripe did not return a payment confirmation token.', 'city-directory' ), array( 'status' => 500 ) );
		}

		return new WP_REST_Response( array( 'client_secret' => $client_secret, 'publishable_key' => CD_Stripe::publishable_key() ), 200 );
	}

	/**
	 * Stripe's own source of truth for subscription state — the client-side confirmPayment()
	 * success callback is cosmetic feedback only, never what actually activates a listing,
	 * since a closed tab or lost connection shouldn't leave a paid listing stuck.
	 */
	public static function webhook( WP_REST_Request $request ) {
		$payload    = $request->get_body();
		$sig_header = $request->get_header( 'stripe-signature' );

		$verified = CD_Stripe::verify_webhook_signature( $payload, $sig_header, CD_Stripe::webhook_secret() );
		if ( is_wp_error( $verified ) ) {
			return new WP_REST_Response( array( 'error' => $verified->get_error_message() ), 400 );
		}

		$event = json_decode( $payload, true );
		if ( ! $event || empty( $event['type'] ) ) {
			return new WP_REST_Response( array( 'error' => 'Malformed event' ), 400 );
		}

		switch ( $event['type'] ) {
			case 'customer.subscription.created':
			case 'customer.subscription.updated':
			case 'customer.subscription.deleted':
				CD_Subscriptions::update_from_stripe_subscription( $event['data']['object'] );
				break;

			case 'invoice.paid':
			case 'invoice.payment_failed':
				$subscription_id = $event['data']['object']['subscription'] ?? null;
				if ( $subscription_id ) {
					$subscription = CD_Stripe::retrieve_subscription( $subscription_id );
					if ( ! is_wp_error( $subscription ) ) {
						CD_Subscriptions::update_from_stripe_subscription( $subscription );
					}
				}
				break;
		}

		return new WP_REST_Response( array( 'received' => true ), 200 );
	}

	public static function preview_upgrade( WP_REST_Request $request ) {
		$listing_id     = (int) $request->get_param( 'listing_id' );
		$new_package_id = (int) $request->get_param( 'package_id' );

		$auth = self::authorize_listing_owner( $listing_id );
		if ( is_wp_error( $auth ) ) {
			return $auth;
		}

		$sub_row = CD_Subscriptions::get_by_listing( $listing_id );
		if ( ! $sub_row || ! $sub_row['stripe_subscription_id'] ) {
			return new WP_Error( 'cd_no_subscription', __( 'No billable subscription found for this listing.', 'city-directory' ), array( 'status' => 400 ) );
		}
		$new_package = CD_Packages::get( $new_package_id );
		if ( ! $new_package || ! $new_package['stripe_price_id'] || ! CD_Packages::is_offered_for_type( $new_package_id, get_post_type( $listing_id ) ) ) {
			return new WP_Error( 'cd_invalid_package', __( 'That package is not available.', 'city-directory' ), array( 'status' => 400 ) );
		}

		// A downgrade waits for the end of the paid period (Phase 53): nothing is charged today,
		// so there's nothing to ask Stripe.
		$current = CD_Packages::get( $sub_row['package_id'] );
		if ( $current && CD_Subscriptions::is_downgrade( $current, $new_package ) ) {
			return new WP_REST_Response(
				array(
					'kind'  => 'scheduled',
					'date'  => CD_Subscriptions::period_end_label( $sub_row ),
					'price' => $new_package['name'] . ' (' . CD_Packages::price_label( $new_package ) . ')',
				),
				200
			);
		}

		$subscription = CD_Stripe::retrieve_subscription( $sub_row['stripe_subscription_id'] );
		if ( is_wp_error( $subscription ) ) {
			return $subscription;
		}
		$item_id = $subscription['items']['data'][0]['id'] ?? null;

		$preview = CD_Stripe::preview_upcoming_invoice( $sub_row['stripe_customer_id'], $sub_row['stripe_subscription_id'], $item_id, $new_package['stripe_price_id'] );
		if ( is_wp_error( $preview ) ) {
			return $preview;
		}

		return new WP_REST_Response(
			array(
				'kind'       => 'now',
				'amount_due' => $preview['amount_due'],
				'currency'   => $preview['currency'],
			),
			200
		);
	}

	public static function change_subscription( WP_REST_Request $request ) {
		$listing_id     = (int) $request->get_param( 'listing_id' );
		$new_package_id = (int) $request->get_param( 'package_id' );

		$auth = self::authorize_listing_owner( $listing_id );
		if ( is_wp_error( $auth ) ) {
			return $auth;
		}

		$result = CD_Subscriptions::change_package( $listing_id, $new_package_id );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		if ( 'requires_action' === $result['result'] ) {
			$result['publishable_key'] = CD_Stripe::publishable_key();
		}
		return new WP_REST_Response( array( 'success' => true ) + $result, 200 );
	}

	/** Takes back a downgrade waiting for the end of the period (Phase 53). */
	public static function keep_plan_route( WP_REST_Request $request ) {
		$listing_id = (int) $request->get_param( 'listing_id' );

		$auth = self::authorize_listing_owner( $listing_id );
		if ( is_wp_error( $auth ) ) {
			return $auth;
		}

		$result = CD_Subscriptions::keep_current_plan( $listing_id );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return new WP_REST_Response( array( 'success' => true ), 200 );
	}

	/**
	 * Starts a self-service free-to-paid upgrade — just flips the row into 'incomplete' with a
	 * fallback recorded (CD_Subscriptions::begin_upgrade()); the front end then redirects to
	 * ?cd_checkout=<listing_id> on the same page to actually collect payment, reusing the exact
	 * same embedded Payment Element flow a brand-new paid submission goes through.
	 */
	public static function begin_upgrade_route( WP_REST_Request $request ) {
		$listing_id     = (int) $request->get_param( 'listing_id' );
		$new_package_id = (int) $request->get_param( 'package_id' );

		$auth = self::authorize_listing_owner( $listing_id );
		if ( is_wp_error( $auth ) ) {
			return $auth;
		}

		$new_package = CD_Packages::get( $new_package_id );
		if ( ! $new_package || ! $new_package['active'] || CD_Packages::is_free( $new_package ) || ! CD_Packages::is_offered_for_type( $new_package_id, get_post_type( $listing_id ) ) ) {
			return new WP_Error( 'cd_invalid_package', __( 'That package is not available to upgrade to.', 'city-directory' ), array( 'status' => 400 ) );
		}

		$result = CD_Subscriptions::begin_upgrade( $listing_id, $new_package_id );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return new WP_REST_Response( array( 'success' => true ), 200 );
	}

	public static function discard_upgrade_route( WP_REST_Request $request ) {
		$listing_id = (int) $request->get_param( 'listing_id' );

		$auth = self::authorize_listing_owner( $listing_id );
		if ( is_wp_error( $auth ) ) {
			return $auth;
		}

		$result = CD_Subscriptions::discard_upgrade( $listing_id );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return new WP_REST_Response( array( 'success' => true ), 200 );
	}

	public static function cancel_subscription_route( WP_REST_Request $request ) {
		$listing_id = (int) $request->get_param( 'listing_id' );

		$auth = self::authorize_listing_owner( $listing_id );
		if ( is_wp_error( $auth ) ) {
			return $auth;
		}

		$result = CD_Subscriptions::cancel( $listing_id );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return new WP_REST_Response( array( 'success' => true ), 200 );
	}

	/** "Keep My Plan": takes back a scheduled switch to free (Phase 52). */
	public static function resume_subscription_route( WP_REST_Request $request ) {
		$listing_id = (int) $request->get_param( 'listing_id' );

		$auth = self::authorize_listing_owner( $listing_id );
		if ( is_wp_error( $auth ) ) {
			return $auth;
		}

		$result = CD_Subscriptions::resume( $listing_id );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return new WP_REST_Response( array( 'success' => true ), 200 );
	}

	public static function update_payment_method_intent( WP_REST_Request $request ) {
		$listing_id = (int) $request->get_param( 'listing_id' );

		$auth = self::authorize_listing_owner( $listing_id );
		if ( is_wp_error( $auth ) ) {
			return $auth;
		}

		$sub_row = CD_Subscriptions::get_by_listing( $listing_id );
		if ( ! $sub_row || ! $sub_row['stripe_customer_id'] ) {
			return new WP_Error( 'cd_no_customer', __( 'No billing record found for this listing.', 'city-directory' ), array( 'status' => 400 ) );
		}

		$setup_intent = CD_Stripe::create_setup_intent( $sub_row['stripe_customer_id'] );
		if ( is_wp_error( $setup_intent ) ) {
			return $setup_intent;
		}

		return new WP_REST_Response( array( 'client_secret' => $setup_intent['client_secret'], 'publishable_key' => CD_Stripe::publishable_key() ), 200 );
	}

	/**
	 * Called after the front end confirms the SetupIntent above and has a new payment_method
	 * id — sets it as the subscription's default, then immediately retries any unpaid invoice
	 * rather than waiting for Stripe's own retry schedule, since the customer just fixed their
	 * card and expects the listing to come back now, not days later.
	 */
	public static function confirm_payment_method_update( WP_REST_Request $request ) {
		$listing_id        = (int) $request->get_param( 'listing_id' );
		$payment_method_id = sanitize_text_field( $request->get_param( 'payment_method_id' ) );

		$auth = self::authorize_listing_owner( $listing_id );
		if ( is_wp_error( $auth ) ) {
			return $auth;
		}

		$sub_row = CD_Subscriptions::get_by_listing( $listing_id );
		if ( ! $sub_row || ! $sub_row['stripe_subscription_id'] ) {
			return new WP_Error( 'cd_no_subscription', __( 'No subscription found for this listing.', 'city-directory' ), array( 'status' => 400 ) );
		}

		$updated = CD_Stripe::update_subscription_default_payment_method( $sub_row['stripe_subscription_id'], $payment_method_id );
		if ( is_wp_error( $updated ) ) {
			return $updated;
		}

		if ( ! empty( $updated['latest_invoice'] ) && 'open' === ( $updated['latest_invoice']['status'] ?? '' ) ) {
			CD_Stripe::pay_invoice( $updated['latest_invoice']['id'] );
		}

		$fresh = CD_Stripe::retrieve_subscription( $sub_row['stripe_subscription_id'] );
		if ( ! is_wp_error( $fresh ) ) {
			CD_Subscriptions::update_from_stripe_subscription( $fresh );
		}

		return new WP_REST_Response( array( 'success' => true ), 200 );
	}

	/**
	 * Called from both CD_Submission_Form::render_form() and render_my_subscription() below —
	 * the checkout step is shared between "pay for a brand-new paid listing" and "pay to
	 * complete a free-to-paid upgrade," since both are the same embedded-payment mechanism
	 * against a row already sitting in 'incomplete' status. Returns the payment step's HTML
	 * when the current shortcode's page is loaded with ?cd_checkout=<listing_id>, or null when
	 * this isn't a checkout request at all (the normal submission form should render instead).
	 */
	public static function maybe_render_checkout() {
		if ( empty( $_GET['cd_checkout'] ) ) {
			return null;
		}

		$listing_id = (int) $_GET['cd_checkout'];
		$post       = get_post( $listing_id );
		if ( ! $post || ! CD_Directory_Types::is_registered( $post->post_type ) ) {
			return null;
		}
		if ( get_current_user_id() !== (int) $post->post_author && ! current_user_can( 'manage_options' ) ) {
			return '<p>' . esc_html__( 'You are not authorized to complete payment for this listing.', 'city-directory' ) . '</p>';
		}

		$sub_row = CD_Subscriptions::get_by_listing( $listing_id );
		if ( ! $sub_row ) {
			return '<p>' . esc_html__( 'No pending payment found for this listing.', 'city-directory' ) . '</p>';
		}
		if ( in_array( $sub_row['status'], array( 'active', 'free', 'manual' ), true ) ) {
			return '<p>' . esc_html__( 'This listing is already active — there is nothing to pay.', 'city-directory' ) . '</p>';
		}

		$package = CD_Packages::get( $sub_row['package_id'] );
		if ( ! $package ) {
			return '<p>' . esc_html__( 'The package for this listing could not be found.', 'city-directory' ) . '</p>';
		}

		ob_start();
		include CD_PLUGIN_DIR . 'templates/checkout-payment.php';
		return ob_get_clean();
	}

	public static function render_my_subscription( $atts ) {
		if ( ! is_user_logged_in() ) {
			return '<p>' . esc_html__( 'Please log in to manage your listing subscriptions.', 'city-directory' ) . '</p>';
		}

		$checkout = self::maybe_render_checkout();
		if ( null !== $checkout ) {
			return $checkout;
		}

		$listings = get_posts(
			array(
				'post_type'   => wp_list_pluck( CD_Directory_Types::all( true ), 'post_type' ),
				'author'      => get_current_user_id(),
				'post_status' => array( 'publish', 'pending', 'draft' ),
				'numberposts' => -1,
			)
		);

		ob_start();
		include CD_PLUGIN_DIR . 'templates/my-subscription.php';
		return ob_get_clean();
	}
}

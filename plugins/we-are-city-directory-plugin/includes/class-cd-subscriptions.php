<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One row per listing (a listing has exactly one package/subscription at a time).
 * Status vocabulary: 'manual' (package set by an admin on the listing's edit screen — perks
 * apply, nothing is billed, Stripe is never involved), 'free' (no Stripe involved), 'incomplete' (awaiting first payment
 * confirmation), 'active', 'past_due', 'canceled' — mapped from Stripe's own richer status
 * set in update_from_stripe_subscription(). 'featured'/'package_id' are also cached onto
 * wp_cd_listing_details (CD_DB) so search sorting never has to join this table at query time.
 */
class CD_Subscriptions {

	public static function table_name() {
		global $wpdb;
		return $wpdb->prefix . 'cd_subscriptions';
	}

	public static function init() {
		// Nothing to hook yet — CD_Checkout/CD_REST own the webhook and submission-time calls
		// into this class. Kept as an init() for consistency with every other class's bootstrap.
	}

	public static function get_by_listing( $listing_id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table_name() . ' WHERE listing_id = %d', $listing_id ), ARRAY_A );
	}

	public static function get_by_stripe_subscription_id( $stripe_subscription_id ) {
		global $wpdb;
		return $wpdb->get_row(
			$wpdb->prepare( 'SELECT * FROM ' . self::table_name() . ' WHERE stripe_subscription_id = %s', $stripe_subscription_id ),
			ARRAY_A
		);
	}

	public static function status_label( $status ) {
		$labels = array(
			'manual'     => __( 'Set by admin', 'city-directory' ),
			'free'       => __( 'Free', 'city-directory' ),
			'incomplete' => __( 'Awaiting payment', 'city-directory' ),
			'active'     => __( 'Active', 'city-directory' ),
			'past_due'   => __( 'Payment failed', 'city-directory' ),
			'canceled'   => __( 'Canceled', 'city-directory' ),
		);
		return $labels[ $status ] ?? $status;
	}

	public static function get_package_for_listing( $listing_id ) {
		$row = self::get_by_listing( $listing_id );
		if ( ! $row ) {
			return null;
		}
		return CD_Packages::get( $row['package_id'] );
	}

	public static function assign_free_package( $listing_id, $user_id, $package_id ) {
		self::upsert(
			$listing_id,
			array(
				'user_id'    => $user_id,
				'package_id' => $package_id,
				'status'     => 'free',
			)
		);
		self::sync_listing_columns( $listing_id );
	}

	/**
	 * True when Stripe is actually billing (or trying to bill) this listing — then its package
	 * can only change through Stripe (the owner's Change Plan / Cancel), never the admin dropdown,
	 * so what's billed and what the listing gets can't drift apart.
	 */
	public static function is_billed_by_stripe( $row ) {
		return $row && ! empty( $row['stripe_subscription_id'] ) && in_array( $row['status'], array( 'incomplete', 'active', 'past_due' ), true );
	}

	/**
	 * Package chosen by an admin on the listing's edit screen (CD_Packages' "Package" box).
	 * A free package is stored as an ordinary 'free' row (so the owner can still self-upgrade
	 * later); a paid one as 'manual' — its perks apply without any charge. $package_id 0 removes
	 * the listing's package entirely, clearing its package badges and featured flag.
	 */
	public static function assign_by_admin( $listing_id, $package_id ) {
		global $wpdb;
		$listing_id = (int) $listing_id;
		if ( ! $package_id ) {
			$wpdb->delete( self::table_name(), array( 'listing_id' => $listing_id ) );
			CD_Badges::sync_listing( $listing_id );
			CD_DB::set_featured_package( $listing_id, null, false );
			return;
		}
		$package = CD_Packages::get( $package_id );
		if ( ! $package ) {
			return;
		}
		self::upsert(
			$listing_id,
			array(
				'user_id'                => (int) get_post_field( 'post_author', $listing_id ),
				'package_id'             => (int) $package_id,
				'status'                 => CD_Packages::is_free( $package ) ? 'free' : 'manual',
				'fallback_package_id'    => null,
				'stripe_subscription_id' => null,
			)
		);
		self::sync_listing_columns( $listing_id );
	}

	public static function create_pending_subscription( $listing_id, $user_id, $package_id, $stripe_customer_id = null, $stripe_subscription_id = null ) {
		self::upsert(
			$listing_id,
			array(
				'user_id'                => $user_id,
				'package_id'             => $package_id,
				'stripe_customer_id'     => $stripe_customer_id,
				'stripe_subscription_id' => $stripe_subscription_id,
				'status'                 => 'incomplete',
			)
		);
		self::sync_listing_columns( $listing_id );
	}

	/**
	 * Starts a self-service upgrade of an already-published free listing to a paid package.
	 * Records the current (free) package as fallback_package_id so the listing can be cleanly
	 * reverted — never left disrupted — if the upgrade is abandoned or fails outright; see
	 * update_from_stripe_subscription() for the other half of that mechanism.
	 */
	public static function begin_upgrade( $listing_id, $new_package_id ) {
		$row = self::get_by_listing( $listing_id );
		if ( ! $row || 'free' !== $row['status'] ) {
			return new WP_Error( 'cd_not_free', __( 'Only a listing currently on a free package can be upgraded this way.', 'city-directory' ) );
		}

		global $wpdb;
		$wpdb->update(
			self::table_name(),
			array(
				'fallback_package_id' => $row['package_id'],
				'package_id'          => $new_package_id,
				'status'              => 'incomplete',
				'updated_at'          => current_time( 'mysql' ),
			),
			array( 'listing_id' => $listing_id )
		);
		self::sync_listing_columns( $listing_id );

		return true;
	}

	protected static function upsert( $listing_id, array $fields ) {
		global $wpdb;
		$fields['updated_at'] = current_time( 'mysql' );

		$existing = self::get_by_listing( $listing_id );
		if ( $existing ) {
			$wpdb->update( self::table_name(), $fields, array( 'listing_id' => $listing_id ) );
		} else {
			$fields['listing_id'] = $listing_id;
			$fields['created_at'] = current_time( 'mysql' );
			$wpdb->insert( self::table_name(), $fields );
		}
	}

	/**
	 * Maps Stripe's own richer subscription status vocabulary down to ours and applies it —
	 * this is the one place Stripe's `status` string gets translated, so webhook handling and
	 * any direct API response (e.g. right after creating a subscription) can share it.
	 */
	public static function update_from_stripe_subscription( array $stripe_subscription ) {
		$row = self::get_by_stripe_subscription_id( $stripe_subscription['id'] );
		if ( ! $row ) {
			return;
		}

		// 'unpaid' is where Stripe leaves a subscription whose retries all failed (when the
		// account is set to mark it unpaid rather than cancel it), so it counts as ended too.
		$status_map = array(
			'active'             => 'active',
			'trialing'           => 'active',
			'past_due'           => 'past_due',
			'unpaid'             => 'canceled',
			'incomplete'         => 'incomplete',
			'incomplete_expired' => 'canceled',
			'canceled'           => 'canceled',
			'paused'             => 'canceled',
		);
		$status = $status_map[ $stripe_subscription['status'] ] ?? 'incomplete';

		// An upgrade attempted from a free listing never disrupts its (already live) visibility
		// while Stripe is still trying — it either fully succeeds (commit to the paid package)
		// or is fully abandoned (revert cleanly to free), with nothing in between ever touching
		// the listing. 'incomplete'/'past_due' while a fallback is set are deliberately no-ops.
		if ( $row['fallback_package_id'] ) {
			if ( 'active' === $status ) {
				self::commit_upgrade( $row, $status, $stripe_subscription );
			} elseif ( 'canceled' === $status ) {
				self::revert_upgrade( $row );
			}
			return;
		}

		// A paid plan that has ended — canceled by the owner (at the end of the period they paid
		// for), by the delete button, or by Stripe after failed payments — drops the listing to
		// the free package, still published (Phase 52).
		if ( 'canceled' === $status ) {
			if ( 'unpaid' === $stripe_subscription['status'] ) {
				CD_Stripe::cancel_subscription( $row['stripe_subscription_id'] ); // Stops further invoices; best effort.
			}
			self::downgrade_to_free( $row );
			return;
		}

		global $wpdb;
		$period_end = self::period_end( $stripe_subscription );

		// The package follows the price Stripe is actually billing (Phase 53): a downgrade
		// scheduled for the end of the period takes effect here when Stripe moves the price, and
		// an upgrade that was waiting on payment lands here once it's paid.
		$package_id = (int) $row['package_id'];
		$billed     = CD_Packages::get_by_price_id( self::price_id( $stripe_subscription ) );
		if ( $billed ) {
			$package_id = (int) $billed['id'];
		}
		$scheduled_done = ! empty( $row['scheduled_package_id'] ) && (int) $row['scheduled_package_id'] === $package_id;
		$cancel_at  = ! empty( $stripe_subscription['cancel_at'] )
			? (int) $stripe_subscription['cancel_at']
			: ( ! empty( $stripe_subscription['cancel_at_period_end'] ) ? $period_end : 0 );
		$wpdb->update(
			self::table_name(),
			array(
				'status'             => $status,
				'current_period_end' => $period_end ? gmdate( 'Y-m-d H:i:s', $period_end ) : null,
				'cancel_at'          => $cancel_at ? gmdate( 'Y-m-d H:i:s', $cancel_at ) : null,
				'package_id'         => $package_id,
				'updated_at'         => current_time( 'mysql' ),
			) + ( $scheduled_done ? array( 'scheduled_package_id' => null, 'stripe_schedule_id' => null ) : array() ),
			array( 'id' => $row['id'] )
		);

		self::sync_listing_columns( $row['listing_id'] );
		self::apply_publish_state( $row['listing_id'], $status );
	}

	/** The Stripe price the subscription is billed at (its first item's). */
	protected static function price_id( array $stripe_subscription ) {
		$price = $stripe_subscription['items']['data'][0]['price'] ?? '';
		return is_array( $price ) ? (string) ( $price['id'] ?? '' ) : (string) $price;
	}

	/**
	 * When the current paid period ends, as a timestamp. Newer Stripe API versions moved
	 * current_period_end from the subscription onto its items, so both places are read.
	 */
	protected static function period_end( array $stripe_subscription ) {
		if ( ! empty( $stripe_subscription['current_period_end'] ) ) {
			return (int) $stripe_subscription['current_period_end'];
		}
		return (int) ( $stripe_subscription['items']['data'][0]['current_period_end'] ?? 0 );
	}

	/**
	 * The free package a listing drops to when its paid plan ends: the site's default free
	 * package (Standard) when the listing's type offers it, otherwise the type's first active free
	 * package, otherwise 0 (the type has no free tier).
	 */
	public static function free_package_for( $listing_id ) {
		$post_type = get_post_type( $listing_id );
		$default   = CD_Packages::default_id();
		if ( $default ) {
			$package = CD_Packages::get( $default );
			if ( $package && CD_Packages::is_free( $package ) && ! empty( $package['active'] ) && CD_Packages::is_offered_for_type( $default, $post_type ) ) {
				return $default;
			}
		}
		foreach ( CD_Packages::for_type( $post_type ) as $package ) {
			if ( CD_Packages::is_free( $package ) ) {
				return (int) $package['id'];
			}
		}
		return 0;
	}

	/** @var bool Set while the delete button cancels a plan, so the owner isn't told it moved to free. */
	protected static $quiet = false;

	/**
	 * Moves a listing whose paid plan ended onto the free package. It stays published and loses
	 * its paid extras (package badges, Featured). A listing whose first payment never went through
	 * was never published, so it's now put through the normal review the way a free submission
	 * is. Only when the type has no free package at all does the old rule apply: the listing is
	 * unpublished.
	 */
	protected static function downgrade_to_free( array $row ) {
		global $wpdb;
		$listing_id = (int) $row['listing_id'];
		$free_id    = self::free_package_for( $listing_id );
		$post       = get_post( $listing_id );

		if ( ! $free_id ) {
			$wpdb->update( self::table_name(), array( 'status' => 'canceled', 'cancel_at' => null, 'updated_at' => current_time( 'mysql' ) ), array( 'id' => $row['id'] ) );
			self::sync_listing_columns( $listing_id );
			self::apply_publish_state( $listing_id, 'canceled' );
			return;
		}

		$wpdb->update(
			self::table_name(),
			array(
				'package_id'             => $free_id,
				'fallback_package_id'    => null,
				'status'                 => 'free',
				'stripe_subscription_id' => null,
				'current_period_end'     => null,
				'cancel_at'              => null,
				'scheduled_package_id'   => null,
				'stripe_schedule_id'     => null,
				'updated_at'             => current_time( 'mysql' ),
			),
			array( 'id' => $row['id'] )
		);
		self::sync_listing_columns( $listing_id );

		if ( ! $post || 'trash' === $post->post_status ) {
			return; // Deleted by its owner: nothing more to do, and nobody to tell.
		}
		// Drafts this plugin made while payment was pending (or, before Phase 52, past due) come
		// back; a draft for any other reason is left alone.
		if ( 'draft' === $post->post_status && in_array( $row['status'], array( 'incomplete', 'past_due' ), true ) ) {
			wp_update_post( array( 'ID' => $listing_id, 'post_status' => get_option( 'cd_require_moderation', 1 ) ? 'pending' : 'publish' ) );
		}
		if ( ! self::$quiet && in_array( $row['status'], array( 'active', 'past_due' ), true ) ) {
			CD_Notifications::plan_ended( get_post( $listing_id ), CD_Packages::get( $free_id ) );
		}
	}

	protected static function commit_upgrade( array $row, $status, array $stripe_subscription ) {
		global $wpdb;
		$wpdb->update(
			self::table_name(),
			array(
				'status'              => $status,
				'fallback_package_id' => null,
				'current_period_end' => self::period_end( $stripe_subscription ) ? gmdate( 'Y-m-d H:i:s', self::period_end( $stripe_subscription ) ) : null,
				'updated_at'         => current_time( 'mysql' ),
			),
			array( 'id' => $row['id'] )
		);
		self::sync_listing_columns( $row['listing_id'] );
		// No apply_publish_state() call — the listing was already published as a free listing
		// throughout the upgrade attempt and stays exactly that way, just on the new package now.
	}

	protected static function revert_upgrade( array $row ) {
		global $wpdb;
		$wpdb->update(
			self::table_name(),
			array(
				'package_id'             => $row['fallback_package_id'],
				'fallback_package_id'    => null,
				'status'                 => 'free',
				'stripe_subscription_id' => null,
				'current_period_end'     => null,
				'updated_at'             => current_time( 'mysql' ),
			),
			array( 'id' => $row['id'] )
		);
		self::sync_listing_columns( $row['listing_id'] );
	}

	/**
	 * Caches featured/package_id onto wp_cd_listing_details so CD_Search never has to join
	 * this table (or wp_cd_packages) at query time — same reasoning as rating_avg/rating_count.
	 *
	 * Also syncs the listing's cd_listing_badge terms to match its package's badge_term_ids
	 * (CD_Badges) — a full replace, not an append, since badges here are package-driven rather
	 * than independently, manually stackable. `featured` is then recomputed from whichever of
	 * those badges is the built-in Featured badge (CD_Badges::featured_badge_id()).
	 */
	/**
	 * The badges the listing's package grants right now: none unless the package is active
	 * (free, paid and current, or given by an admin).
	 *
	 * @return int[]
	 */
	public static function package_badge_ids( $listing_id ) {
		$row = self::get_by_listing( $listing_id );
		if ( ! $row || ! in_array( $row['status'], array( 'free', 'active', 'manual' ), true ) ) {
			return array();
		}
		$package = CD_Packages::get( $row['package_id'] );
		if ( ! $package || empty( $package['badge_term_ids'] ) ) {
			return array();
		}
		return array_map( 'absint', (array) json_decode( $package['badge_term_ids'], true ) );
	}

	public static function sync_listing_columns( $listing_id ) {
		$row = self::get_by_listing( $listing_id );
		if ( ! $row ) {
			return;
		}
		// Badges from every source, the package's included (Phase 47: this used to replace the
		// listing's badges with the package's, wiping any added by hand).
		CD_Badges::sync_listing( $listing_id );

		$is_featured = CD_Badges::listing_has_featured_badge( $listing_id );
		CD_DB::set_featured_package( $listing_id, $row['package_id'], $is_featured );
	}

	/**
	 * Re-syncs every listing currently on a package — called after CD_Packages::handle_save()
	 * edits an existing package, since its badge grant may have just changed and an
	 * already-subscribed listing shouldn't have to wait for its own subscription to
	 * independently change before that takes effect.
	 */
	public static function resync_listings_for_package( $package_id ) {
		global $wpdb;
		$listing_ids = $wpdb->get_col(
			$wpdb->prepare( 'SELECT listing_id FROM ' . self::table_name() . ' WHERE package_id = %d', $package_id )
		);
		foreach ( $listing_ids as $listing_id ) {
			self::sync_listing_columns( (int) $listing_id );
		}
	}

	/**
	 * A listing whose payment isn't (yet, or no longer) confirmed shouldn't sit published —
	 * flips it to draft rather than leaving a paid-tier listing publicly visible with nothing
	 * actually paid. Moderation (pending vs. publish) is applied separately, the normal way,
	 * once payment succeeds — payment status and moderation are deliberately orthogonal.
	 */
	protected static function apply_publish_state( $listing_id, $status ) {
		$post = get_post( $listing_id );
		// A listing its owner deleted (Phase 51) stays in the trash when Stripe confirms the cancel.
		if ( ! $post || ! CD_Directory_Types::is_registered( $post->post_type ) || 'trash' === $post->post_status ) {
			return;
		}

		if ( 'active' === $status ) {
			if ( 'draft' === $post->post_status ) {
				$target = get_option( 'cd_require_moderation', 1 ) ? 'pending' : 'publish';
				wp_update_post( array( 'ID' => $listing_id, 'post_status' => $target ) );
			}
		} elseif ( 'canceled' === $status && 'draft' !== $post->post_status ) {
			// Only reached for a type with no free package (downgrade_to_free()). A late payment
			// ('past_due') no longer unpublishes: the listing stays up while Stripe retries, and
			// drops to free if the retries fail (Phase 52).
			wp_update_post( array( 'ID' => $listing_id, 'post_status' => 'draft' ) );
		}
	}

	/**
	 * The owner's "Switch to Free Plan" (Phase 52): the paid plan runs to the end of the period
	 * already paid for, then Stripe ends it and the listing drops to the free package
	 * (downgrade_to_free()). A plan whose first payment never went through is ended right away,
	 * since nothing was paid for.
	 */
	public static function cancel( $listing_id ) {
		$row = self::get_by_listing( $listing_id );
		if ( ! $row || ! $row['stripe_subscription_id'] ) {
			return new WP_Error( 'cd_no_subscription', __( 'No active subscription found for this listing.', 'city-directory' ) );
		}
		if ( 'incomplete' === $row['status'] ) {
			return self::cancel_now( $listing_id );
		}
		// Switching to free replaces a downgrade waiting for the end of the period.
		$released = self::drop_scheduled_change( $row );
		if ( is_wp_error( $released ) ) {
			return $released;
		}

		$result = CD_Stripe::set_cancel_at_period_end( $row['stripe_subscription_id'], true );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		self::update_from_stripe_subscription( $result );
		return true;
	}

	/** Takes back a "Switch to Free Plan" before the period ends: the paid plan simply carries on. */
	public static function resume( $listing_id ) {
		$row = self::get_by_listing( $listing_id );
		if ( ! $row || ! $row['stripe_subscription_id'] || empty( $row['cancel_at'] ) ) {
			return new WP_Error( 'cd_nothing_to_resume', __( 'This plan is not set to end.', 'city-directory' ) );
		}
		$result = CD_Stripe::set_cancel_at_period_end( $row['stripe_subscription_id'], false );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		self::update_from_stripe_subscription( $result );
		return true;
	}

	/**
	 * Ends the paid plan immediately — for deleting a listing (CD_Listing_Editor), where there's
	 * nothing left to keep running to the end of the period. No refund is issued.
	 */
	public static function cancel_now( $listing_id ) {
		$row = self::get_by_listing( $listing_id );
		if ( ! $row || ! $row['stripe_subscription_id'] ) {
			return new WP_Error( 'cd_no_subscription', __( 'No active subscription found for this listing.', 'city-directory' ) );
		}

		if ( ! empty( $row['stripe_schedule_id'] ) ) {
			CD_Stripe::release_schedule( $row['stripe_schedule_id'] ); // Best effort: canceling below ends it anyway.
		}
		$result = CD_Stripe::cancel_subscription( $row['stripe_subscription_id'] );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		self::$quiet = true;
		self::update_from_stripe_subscription( $result );
		self::$quiet = false;
		return true;
	}

	/**
	 * Backs out of an in-progress free-to-paid upgrade (CD_Checkout's "Discard Upgrade" button)
	 * — cancels the real Stripe subscription first if one was actually created (i.e. the
	 * customer got as far as the payment page), otherwise there's nothing on Stripe's side to
	 * touch and this just reverts the row locally.
	 */
	public static function discard_upgrade( $listing_id ) {
		$row = self::get_by_listing( $listing_id );
		if ( ! $row || ! $row['fallback_package_id'] ) {
			return new WP_Error( 'cd_no_upgrade', __( 'No in-progress upgrade found for this listing.', 'city-directory' ) );
		}

		if ( $row['stripe_subscription_id'] ) {
			$result = CD_Stripe::cancel_subscription( $row['stripe_subscription_id'] );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
			self::update_from_stripe_subscription( $result );
			return true;
		}

		self::revert_upgrade( $row );
		return true;
	}

	/**
	 * Moves a paid listing to another paid package (Phase 53). Which way it goes decides when:
	 * - **Upgrade** (a higher yearly price): right away, charging the difference now. It only
	 *   takes effect once that charge succeeds; a declined card leaves the plan as it was, and a
	 *   bank that wants the owner to confirm returns a client secret for the browser to finish.
	 * - **Downgrade** (a lower yearly price): at the end of the period already paid for, through
	 *   a Stripe subscription schedule, with no credit to explain. Until then the owner keeps the
	 *   current plan and can take the change back (keep_current_plan()).
	 *
	 * @return array{result:string, client_secret?:string, date?:string}|WP_Error
	 *         result is 'changed', 'scheduled' or 'requires_action'.
	 */
	public static function change_package( $listing_id, $new_package_id ) {
		$row = self::get_by_listing( $listing_id );
		if ( ! $row || ! $row['stripe_subscription_id'] ) {
			return new WP_Error( 'cd_no_subscription', __( 'This listing has no billable subscription yet — use "Upgrade" instead of "Change Plan" to move a free listing onto a paid package.', 'city-directory' ) );
		}
		if ( 'active' !== $row['status'] ) {
			return new WP_Error( 'cd_not_active', __( 'Please update your payment method first; the plan can be changed once the subscription is paid up.', 'city-directory' ), array( 'status' => 400 ) );
		}
		if ( ! empty( $row['cancel_at'] ) ) {
			return new WP_Error( 'cd_ending', __( 'This plan is set to switch to free. Choose "Keep My Plan" first to change it instead.', 'city-directory' ), array( 'status' => 400 ) );
		}

		$new_package = CD_Packages::get( $new_package_id );
		$current     = CD_Packages::get( $row['package_id'] );
		if ( ! $new_package || ! $new_package['stripe_price_id'] || CD_Packages::is_free( $new_package ) || ! CD_Packages::is_offered_for_type( $new_package_id, get_post_type( $listing_id ) ) ) {
			return new WP_Error( 'cd_invalid_package', __( 'That package is not available.', 'city-directory' ) );
		}
		if ( (int) $new_package_id === (int) $row['package_id'] ) {
			return new WP_Error( 'cd_same_package', __( 'The listing is already on that plan.', 'city-directory' ), array( 'status' => 400 ) );
		}

		// Any earlier downgrade still waiting is replaced by this choice.
		$released = self::drop_scheduled_change( $row );
		if ( is_wp_error( $released ) ) {
			return $released;
		}

		if ( $current && self::is_downgrade( $current, $new_package ) ) {
			$schedule = CD_Stripe::schedule_price_change( $row['stripe_subscription_id'], $new_package['stripe_price_id'] );
			if ( is_wp_error( $schedule ) ) {
				return $schedule;
			}
			global $wpdb;
			$wpdb->update(
				self::table_name(),
				array( 'scheduled_package_id' => (int) $new_package_id, 'stripe_schedule_id' => $schedule['id'], 'updated_at' => current_time( 'mysql' ) ),
				array( 'listing_id' => $listing_id )
			);
			return array( 'result' => 'scheduled', 'date' => self::period_end_label( self::get_by_listing( $listing_id ) ) );
		}

		$subscription = CD_Stripe::retrieve_subscription( $row['stripe_subscription_id'] );
		if ( is_wp_error( $subscription ) ) {
			return $subscription;
		}
		$item_id = $subscription['items']['data'][0]['id'] ?? null;
		if ( ! $item_id ) {
			return new WP_Error( 'cd_subscription_item_missing', __( 'Could not find the subscription item to update.', 'city-directory' ) );
		}

		$updated = CD_Stripe::change_subscription_price( $row['stripe_subscription_id'], $item_id, $new_package['stripe_price_id'] );
		if ( is_wp_error( $updated ) ) {
			return $updated;
		}

		if ( ! empty( $updated['pending_update'] ) ) {
			// Not paid (yet): Stripe kept the old plan, and so does the listing.
			$intent = $updated['latest_invoice']['payment_intent'] ?? null;
			if ( is_array( $intent ) && 'requires_action' === ( $intent['status'] ?? '' ) && ! empty( $intent['client_secret'] ) ) {
				return array( 'result' => 'requires_action', 'client_secret' => $intent['client_secret'] );
			}
			return new WP_Error( 'cd_upgrade_unpaid', __( "The payment for the upgrade didn't go through, so your plan hasn't changed. Check your card (Update Payment Method) and try again.", 'city-directory' ), array( 'status' => 402 ) );
		}

		global $wpdb;
		$wpdb->update(
			self::table_name(),
			array( 'package_id' => $new_package_id, 'updated_at' => current_time( 'mysql' ) ),
			array( 'listing_id' => $listing_id )
		);

		self::update_from_stripe_subscription( $updated );
		return array( 'result' => 'changed' );
	}

	/** A move to a package with a lower yearly price. */
	public static function is_downgrade( array $from, array $to ) {
		return CD_Packages::yearly_cents( $to ) < CD_Packages::yearly_cents( $from );
	}

	/** The end of the paid period, as a date for people, or ''. */
	public static function period_end_label( $row ) {
		return $row && ! empty( $row['current_period_end'] ) ? date_i18n( get_option( 'date_format' ), strtotime( $row['current_period_end'] . ' UTC' ) ) : '';
	}

	/**
	 * "Keep My Plan" for a scheduled downgrade: releases the Stripe schedule, so the current plan
	 * simply carries on.
	 */
	public static function keep_current_plan( $listing_id ) {
		$row = self::get_by_listing( $listing_id );
		if ( ! $row || empty( $row['stripe_schedule_id'] ) ) {
			return new WP_Error( 'cd_nothing_scheduled', __( 'No plan change is waiting for this listing.', 'city-directory' ), array( 'status' => 400 ) );
		}
		return self::drop_scheduled_change( $row );
	}

	/** Releases a waiting downgrade's schedule and forgets it. No-op when there isn't one. */
	protected static function drop_scheduled_change( array $row ) {
		if ( empty( $row['stripe_schedule_id'] ) ) {
			return true;
		}
		$released = CD_Stripe::release_schedule( $row['stripe_schedule_id'] );
		if ( is_wp_error( $released ) ) {
			return $released;
		}
		global $wpdb;
		$wpdb->update(
			self::table_name(),
			array( 'scheduled_package_id' => null, 'stripe_schedule_id' => null, 'updated_at' => current_time( 'mysql' ) ),
			array( 'id' => $row['id'] )
		);
		return true;
	}
}

<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Transactional notification emails, to the site admin and to listing owners — everything that
 * isn't account/claim email verification (CD_Email_Verification owns those two). Plain-text, the
 * same as CD_Email_Verification's own emails, and sent through plain wp_mail() so whatever mail
 * plugin the site has configured (Postmark, SMTP, …) delivers them with no extra setup here.
 *
 * Admin emails (Settings → Email Notifications → "Admin notifications"):
 *   - a listing is waiting for review, or went live without needing review
 *   - a claim is waiting for review, or was auto-approved
 *   - a new review was posted (approved or held for moderation)
 * Owner emails ("Listing owner notifications"):
 *   - their listing was approved / is now live
 *   - their claim was approved or rejected
 *   - a new review on their listing was published
 *
 * Listing status emails are driven by transition_post_status rather than by the individual
 * call sites (front-end submission, Stripe webhook activation, admin "Publish" click) so every
 * path that moves a listing into pending/publish is covered in one place. Changes made by an
 * admin themselves (bulk imports, the Google Places bulk-publish, hand-editing) never email the
 * admin — they already know — which is also what keeps a 500-row CSV import from sending 500
 * emails.
 */
class CD_Notifications {

	public static function init() {
		add_action( 'transition_post_status', array( __CLASS__, 'on_listing_status_change' ), 10, 3 );

		// WordPress core's own generic "new comment on your post" / "please moderate" emails are
		// replaced (for listing post types only) by review-specific ones below — otherwise an
		// admin would get two emails per review, and an owner a core email that says "comment"
		// and omits the star rating. Priority 20 on comment_post so CD_Reviews::save_rating()
		// (priority 10) has already stored the rating this reads.
		add_filter( 'notify_post_author', array( __CLASS__, 'suppress_core_comment_email' ), 10, 2 );
		add_filter( 'notify_moderator', array( __CLASS__, 'suppress_core_comment_email' ), 10, 2 );
		add_action( 'comment_post', array( __CLASS__, 'on_review_posted' ), 20, 2 );
		add_action( 'transition_comment_status', array( __CLASS__, 'on_review_status_change' ), 10, 3 );
	}

	public static function admin_enabled() {
		return (bool) get_option( 'cd_notify_admin', 1 );
	}

	public static function owners_enabled() {
		return (bool) get_option( 'cd_notify_owners', 1 );
	}

	/**
	 * The Settings field if filled in, otherwise WordPress's own Settings → General admin email.
	 */
	public static function admin_address() {
		$address = get_option( 'cd_notify_admin_email', '' );
		return is_email( $address ) ? $address : get_option( 'admin_email' );
	}

	/**
	 * Subject lines get a "[Site Name]" prefix, same as WordPress core's own notification emails,
	 * so they're easy to filter in an inbox that receives mail from more than one city's site.
	 */
	protected static function send( $to, $subject, $body, $key = '', array $tags = array() ) {
		if ( ! is_email( $to ) ) {
			return false;
		}
		// The admin's own wording for this email, when set on Listings → Emails (Phase 50).
		if ( $key ) {
			list( $subject, $body ) = CD_Emails::apply( $key, $subject, $body, $tags );
		}
		$site_name = html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' );
		return CD_Emails::mail(
			$to,
			sprintf( '[%1$s] %2$s', $site_name, $subject ),
			$body . "\n\n— " . $site_name . "\n" . home_url( '/' )
		);
	}

	/** The [#tags#] every listing email offers (CD_Emails::registry()). */
	protected static function listing_tags( WP_Post $post, array $extra = array() ) {
		return array_merge(
			array(
				'listing_title' => self::listing_title( $post ),
				'listing_url'   => get_permalink( $post ),
				'edit_url'      => self::edit_listing_url( $post->ID ),
				'type'          => CD_Directory_Types::singular_name( $post ),
			),
			$extra
		);
	}

	/** A visitor reported a listing (Phase 49, CD_Reports). Sent even when other admin emails are off: it's a direct request for attention. */
	public static function listing_reported( WP_Post $post, $reason, $message, $name, $email ) {
		$title = html_entity_decode( $post->post_title, ENT_QUOTES, 'UTF-8' );
		$lines = array(
			/* translators: %s: listing title */
			sprintf( __( 'Someone reported "%s".', 'city-directory' ), $title ),
			'',
			/* translators: %s: report reason */
			sprintf( __( 'Reason: %s', 'city-directory' ), $reason ),
		);
		if ( '' !== $message ) {
			$lines[] = '';
			$lines[] = $message;
		}
		$lines[] = '';
		/* translators: 1: reporter name, 2: reporter email */
		$lines[] = sprintf( __( 'From: %1$s <%2$s>', 'city-directory' ), $name ?: '—', $email );
		/* translators: %s: URL */
		$lines[] = sprintf( __( 'Listing: %s', 'city-directory' ), get_permalink( $post ) );
		/* translators: %s: URL */
		$lines[] = sprintf( __( 'All reports: %s', 'city-directory' ), admin_url( 'admin.php?page=' . CD_Reports::PAGE_SLUG ) );
		/* translators: %s: listing title */
		return self::send(
			self::admin_address(),
			sprintf( __( 'Listing reported: %s', 'city-directory' ), $title ),
			implode( "\n", $lines ),
			'listing_reported',
			array(
				'listing_title' => $title,
				'listing_url'   => get_permalink( $post ),
				'reason'        => $reason,
				'message'       => $message,
				'reporter'      => trim( $name . ' <' . $email . '>' ),
				'reports_url'   => admin_url( 'admin.php?page=' . CD_Reports::PAGE_SLUG ),
			)
		);
	}

	/**
	 * An owner deleted their own listing (Phase 51, CD_Listing_Editor::handle_delete()). The
	 * listing is in the trash by now, so the email says how to restore it.
	 */
	public static function listing_deleted( $post, WP_User $user ) {
		if ( ! self::is_listing( $post ) ) {
			return false;
		}
		$title = self::listing_title( $post );
		$lines = array(
			/* translators: 1: owner name, 2: listing title */
			sprintf( __( '%1$s deleted their listing "%2$s".', 'city-directory' ), $user->display_name, $title ),
			'',
			/* translators: %s: URL */
			sprintf( __( 'It is in the trash and can be restored from there: %s', 'city-directory' ), admin_url( 'edit.php?post_status=trash&post_type=' . $post->post_type ) ),
		);
		return self::send_to_admin(
			/* translators: %s: listing title */
			sprintf( __( 'Listing deleted by its owner: %s', 'city-directory' ), $title ),
			implode( "\n", $lines ),
			'listing_deleted',
			array(
				'listing_title' => $title,
				'type'          => CD_Directory_Types::singular_name( $post ),
				'user_name'     => $user->display_name,
			)
		);
	}

	/**
	 * An owner edited a listing that's already live (Phase 51, CD_Listing_Editor). Lists what
	 * changed, from the field history, so the admin can check it without opening the listing.
	 *
	 * @param string[] $changed Labels of the changed fields.
	 */
	public static function listing_edited( WP_Post $post, WP_User $user, array $changed ) {
		if ( ! self::is_listing( $post ) || ! CD_Admin_Settings::get( 'cd_notify_owner_edits' ) ) {
			return false;
		}
		$title   = self::listing_title( $post );
		$details = $changed
			/* translators: %s: comma-separated field names */
			? sprintf( __( 'Changed: %s', 'city-directory' ), implode( ', ', $changed ) )
			: __( 'No field values changed (the listing was saved as it was).', 'city-directory' );
		$lines   = array(
			/* translators: 1: owner name, 2: listing title */
			sprintf( __( '%1$s edited their live listing "%2$s".', 'city-directory' ), $user->display_name, $title ),
			'',
			$details,
			'',
			/* translators: %s: URL */
			sprintf( __( 'View: %s', 'city-directory' ), get_permalink( $post ) ),
			/* translators: %s: URL */
			sprintf( __( 'Edit or see the field history: %s', 'city-directory' ), self::edit_listing_url( $post->ID ) ),
		);
		return self::send_to_admin(
			/* translators: %s: listing title */
			sprintf( __( 'Listing edited by its owner: %s', 'city-directory' ), $title ),
			implode( "\n", $lines ),
			'listing_edited',
			self::listing_tags( $post, array( 'user_name' => $user->display_name, 'details' => $details ) )
		);
	}

	/**
	 * A listing's paid plan ended and it moved to the free package (Phase 52): the owner
	 * canceled it (at the end of the period), or Stripe gave up after failed payments.
	 */
	public static function plan_ended( $post, $free_package ) {
		if ( ! self::is_listing( $post ) || ! $post->post_author || ! $free_package ) {
			return false;
		}
		$title = self::listing_title( $post );
		$body  = sprintf(
			/* translators: 1: listing title, 2: free package name */
			__( 'The paid plan for "%1$s" has ended, so it is now on the free %2$s plan. It stays listed in the directory; paid extras such as badges and featured placement are no longer shown.', 'city-directory' ),
			$title,
			$free_package['name']
		) . "\n\n" . sprintf(
			/* translators: %s: URL */
			__( 'You can upgrade again at any time from My Listings. Your listing: %s', 'city-directory' ),
			get_permalink( $post )
		);
		return self::send_to_user(
			(int) $post->post_author,
			/* translators: %s: listing title */
			sprintf( __( 'Your listing is now on the free plan: %s', 'city-directory' ), $title ),
			$body,
			'plan_ended',
			self::listing_tags( $post, array( 'package' => $free_package['name'] ) )
		);
	}

	protected static function send_to_admin( $subject, $body, $key = '', array $tags = array() ) {
		if ( ! self::admin_enabled() ) {
			return false;
		}
		return self::send( self::admin_address(), $subject, $body, $key, $tags );
	}

	protected static function send_to_user( $user_id, $subject, $body, $key = '', array $tags = array() ) {
		if ( ! self::owners_enabled() ) {
			return false;
		}
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return false;
		}
		$tags['user_name'] = $user->display_name;
		return self::send( $user->user_email, $subject, sprintf( __( 'Hi %s,', 'city-directory' ), $user->display_name ) . "\n\n" . $body, $key, $tags );
	}

	/**
	 * Built by hand instead of get_edit_post_link(), which returns nothing when there's no
	 * logged-in user who can edit the post — true during a Stripe webhook, which is exactly
	 * when a paid listing moves into the review queue.
	 */
	protected static function edit_listing_url( $post_id ) {
		return admin_url( 'post.php?post=' . (int) $post_id . '&action=edit' );
	}

	/**
	 * The raw title, entity-decoded for a plain-text email — get_the_title() would run it through
	 * wptexturize(), turning "Joe's Diner" into "Joe&#8217;s Diner" in the subject line.
	 */
	protected static function listing_title( $post ) {
		return html_entity_decode( $post->post_title, ENT_QUOTES, 'UTF-8' );
	}

	protected static function is_listing( $post ) {
		return $post instanceof WP_Post && CD_Directory_Types::is_registered( $post->post_type );
	}

	/* ------------------------------------------------------------------ listings */

	public static function on_listing_status_change( $new_status, $old_status, $post ) {
		if ( $new_status === $old_status || ! self::is_listing( $post ) ) {
			return;
		}

		$type       = CD_Directory_Types::get( $post->post_type );
		$type_label = CD_Directory_Types::singular_name( $post );
		$author_id  = (int) $post->post_author;
		$actor_is_admin = current_user_can( 'manage_options' );

		// Admin: something just entered the review queue, or went straight live without one.
		if ( ! $actor_is_admin && ( 'pending' === $new_status || 'publish' === $new_status ) ) {
			$author = $author_id ? get_userdata( $author_id ) : null;
			$lines  = array(
				sprintf( '%s: %s', $type_label, self::listing_title( $post ) ),
				sprintf( __( 'Submitted by: %s', 'city-directory' ), $author ? $author->display_name . ' <' . $author->user_email . '>' : __( '(no account)', 'city-directory' ) ),
			);
			$package = CD_Subscriptions::get_package_for_listing( $post->ID );
			if ( $package ) {
				$lines[] = sprintf( __( 'Package: %s', 'city-directory' ), $package['name'] );
			}

			if ( 'pending' === $new_status ) {
				self::send_to_admin(
					/* translators: 1: type name, e.g. "Event", 2: listing title */
					sprintf( __( '%1$s awaiting review: %2$s', 'city-directory' ), CD_Directory_Types::singular_name( $post ), self::listing_title( $post ) ),
					/* translators: %s: type name, lowercase */
					sprintf( __( 'A new %s is waiting for your review.', 'city-directory' ), CD_Directory_Types::singular_name( $post, true ) ) . "\n\n" . implode( "\n", $lines )
						. "\n\n" . __( 'Review and publish it here:', 'city-directory' ) . "\n" . self::edit_listing_url( $post->ID ),
			'listing_pending', self::listing_tags( $post, array( 'details' => implode( "\n", $lines ) ) )
		);
			} else {
				self::send_to_admin(
					/* translators: 1: type name, 2: listing title */
					sprintf( __( '%1$s now live: %2$s', 'city-directory' ), CD_Directory_Types::singular_name( $post ), self::listing_title( $post ) ),
					/* translators: %s: type name, lowercase */
					sprintf( __( 'A %s was just published on your directory (no review was required).', 'city-directory' ), CD_Directory_Types::singular_name( $post, true ) ) . "\n\n" . implode( "\n", $lines )
						. "\n\n" . __( 'View it:', 'city-directory' ) . "\n" . get_permalink( $post )
						. "\n\n" . __( 'Edit it:', 'city-directory' ) . "\n" . self::edit_listing_url( $post->ID ),
			'listing_live', self::listing_tags( $post, array( 'details' => implode( "\n", $lines ) ) )
		);
			}
		}

		// Owner: their listing was approved (or, for a paid listing without moderation, payment
		// went through and it's live). Skipped for the author's own action — a free submission
		// with moderation off already shows its own on-screen confirmation — and for a brand-new
		// insert ('new' → 'publish'), which is an import or an admin-created listing, not an
		// approval of something the owner submitted.
		if ( 'publish' === $new_status && in_array( $old_status, array( 'pending', 'draft', 'future' ), true )
			&& $author_id && get_current_user_id() !== $author_id ) {
			self::send_to_user(
				$author_id,
				/* translators: 1: type name, lowercase, 2: listing title */
				sprintf( __( 'Your %1$s is live: %2$s', 'city-directory' ), CD_Directory_Types::singular_name( $post, true ), self::listing_title( $post ) ),
				/* translators: 1: type name, lowercase, 2: listing title */
				sprintf( __( 'Good news — your %1$s "%2$s" has been approved and is now live on the directory.', 'city-directory' ), CD_Directory_Types::singular_name( $post, true ), self::listing_title( $post ) )
					. "\n\n" . __( 'View it:', 'city-directory' ) . "\n" . get_permalink( $post ),
			'listing_approved', self::listing_tags( $post )
		);
		}
	}

	/* -------------------------------------------------------------------- claims */

	/**
	 * Called by CD_Claims::confirm_claim() once the claimant's email link is clicked and the
	 * claim actually lands in the admin review queue.
	 */
	public static function claim_awaiting_review( array $claim ) {
		$post = get_post( $claim['listing_id'] );
		if ( ! $post ) {
			return;
		}
		self::send_to_admin(
			/* translators: 1: type name, e.g. "Event", 2: listing title */
			sprintf( __( '%1$s claim awaiting review: %2$s', 'city-directory' ), CD_Directory_Types::singular_name( $post ), self::listing_title( $post ) ),
			/* translators: %s: type name, lowercase */
			sprintf( __( 'Someone has claimed a %s and confirmed their email. The claim is waiting for your approval.', 'city-directory' ), CD_Directory_Types::singular_name( $post, true ) )
				. "\n\n" . self::claim_details( $claim, $post )
				. "\n\n" . __( 'Approve or reject it here:', 'city-directory' ) . "\n" . admin_url( 'admin.php?page=' . CD_Claims::PAGE_SLUG ),
			'claim_pending', self::listing_tags( $post, array( 'details' => self::claim_details( $claim, $post ), 'claims_url' => admin_url( 'admin.php?page=' . CD_Claims::PAGE_SLUG ) ) )
		);
	}

	/**
	 * @param bool $auto True when approved automatically (admin review turned off in Settings).
	 */
	public static function claim_approved( array $claim, $auto ) {
		$post = get_post( $claim['listing_id'] );
		if ( ! $post ) {
			return;
		}

		if ( $auto ) {
			self::send_to_admin(
				/* translators: 1: type name, 2: listing title */
				sprintf( __( '%1$s claimed: %2$s', 'city-directory' ), CD_Directory_Types::singular_name( $post ), self::listing_title( $post ) ),
				/* translators: %s: type name, lowercase */
				sprintf( __( 'A %s was claimed and approved automatically (admin review for claims is turned off in Settings).', 'city-directory' ), CD_Directory_Types::singular_name( $post, true ) )
					. "\n\n" . self::claim_details( $claim, $post )
					. "\n\n" . __( 'Review all claims here:', 'city-directory' ) . "\n" . admin_url( 'admin.php?page=' . CD_Claims::PAGE_SLUG ),
			'claim_auto', self::listing_tags( $post, array( 'details' => self::claim_details( $claim, $post ), 'claims_url' => admin_url( 'admin.php?page=' . CD_Claims::PAGE_SLUG ) ) )
		);
		}

		self::send_to_user(
			(int) $claim['user_id'],
			sprintf( __( 'Your claim was approved: %s', 'city-directory' ), self::listing_title( $post ) ),
			/* translators: 1: listing title, 2: type name, lowercase */
			sprintf( __( 'Your claim for "%1$s" has been approved — the %2$s is now yours to manage.', 'city-directory' ), self::listing_title( $post ), CD_Directory_Types::singular_name( $post, true ) )
				/* translators: %s: type name, lowercase */
				. "\n\n" . sprintf( __( 'View your %s:', 'city-directory' ), CD_Directory_Types::singular_name( $post, true ) ) . "\n" . get_permalink( $post ),
			'claim_approved', self::listing_tags( $post )
		);
	}

	/**
	 * @param bool $already_claimed True when rejected because someone else's claim on the same
	 *                              listing was approved first, rather than by an admin's decision.
	 */
	public static function claim_rejected( array $claim, $already_claimed = false ) {
		$post = get_post( $claim['listing_id'] );
		if ( ! $post ) {
			return;
		}
		$reason = $already_claimed
			/* translators: 1: listing title, 2: type name, lowercase */
			? sprintf( __( 'Your claim for "%1$s" could not be approved because the %2$s has already been claimed by its owner.', 'city-directory' ), self::listing_title( $post ), CD_Directory_Types::singular_name( $post, true ) )
			: sprintf( __( 'Your claim for "%s" was not approved.', 'city-directory' ), self::listing_title( $post ) );

		self::send_to_user(
			(int) $claim['user_id'],
			/* translators: 1: type name, lowercase, 2: listing title */
			sprintf( __( 'Update on your %1$s claim: %2$s', 'city-directory' ), CD_Directory_Types::singular_name( $post, true ), self::listing_title( $post ) ),
			$reason . "\n\n" . sprintf( __( 'If you think this is a mistake, please reply to this email or contact us through %s.', 'city-directory' ), home_url( '/' ) ),
			'claim_rejected', self::listing_tags( $post, array( 'reason' => $reason ) )
		);
	}

	protected static function claim_details( array $claim, WP_Post $post ) {
		$lines = array(
			/* translators: 1: type name, e.g. "Event", 2: listing title */
			sprintf( __( '%1$s: %2$s', 'city-directory' ), CD_Directory_Types::singular_name( $post ), self::listing_title( $post ) ),
			sprintf( __( 'Claimed by: %s <%s>', 'city-directory' ), $claim['name'], $claim['email'] ),
		);
		if ( '' !== (string) $claim['phone'] ) {
			$lines[] = sprintf( __( 'Phone: %s', 'city-directory' ), $claim['phone'] );
		}
		if ( '' !== (string) $claim['note'] ) {
			$lines[] = sprintf( __( 'Note: %s', 'city-directory' ), $claim['note'] );
		}
		return implode( "\n", $lines );
	}

	/* ------------------------------------------------------------------- reviews */

	public static function suppress_core_comment_email( $maybe_notify, $comment_id ) {
		$comment = get_comment( $comment_id );
		if ( $comment && CD_Directory_Types::is_registered( get_post_type( $comment->comment_post_ID ) ) ) {
			return false;
		}
		return $maybe_notify;
	}

	/**
	 * @param int        $comment_id
	 * @param int|string $approved 1, 0, 'spam', or 'trash' — as passed by comment_post.
	 */
	public static function on_review_posted( $comment_id, $approved ) {
		$comment = get_comment( $comment_id );
		if ( ! $comment || 'spam' === $approved || 'trash' === $approved ) {
			return;
		}
		$post = get_post( $comment->comment_post_ID );
		if ( ! self::is_listing( $post ) ) {
			return;
		}

		$is_approved = 1 === (int) $approved;
		$rating      = CD_Reviews::rating_for_comment( $comment_id );

		self::send_to_admin(
			$is_approved
				? sprintf( __( 'New review: %s', 'city-directory' ), self::listing_title( $post ) )
				: sprintf( __( 'Review awaiting moderation: %s', 'city-directory' ), self::listing_title( $post ) ),
			( $is_approved
				? __( 'A new review was posted and is live.', 'city-directory' )
				: __( 'A new review is waiting for your approval.', 'city-directory' ) )
				. "\n\n" . self::review_details( $comment, $post, $rating )
				. "\n\n" . ( $is_approved ? __( 'Manage it here:', 'city-directory' ) : __( 'Approve or remove it here:', 'city-directory' ) )
				. "\n" . admin_url( 'comment.php?action=editcomment&c=' . (int) $comment_id ),
			'review_admin', self::listing_tags( $post, array( 'details' => self::review_details( $comment, $post, $rating ), 'manage_url' => admin_url( 'comment.php?action=editcomment&c=' . (int) $comment_id ) ) )
		);

		if ( $is_approved ) {
			self::notify_owner_of_review( $comment, $post, $rating );
		}
	}

	/**
	 * A held review the admin approves later — the owner hears about it only then, never while
	 * it's still waiting (or if it's rejected/spammed).
	 */
	public static function on_review_status_change( $new_status, $old_status, $comment ) {
		if ( 'approved' !== $new_status || 'unapproved' !== $old_status ) {
			return;
		}
		$post = get_post( $comment->comment_post_ID );
		if ( ! self::is_listing( $post ) ) {
			return;
		}
		self::notify_owner_of_review( $comment, $post, CD_Reviews::rating_for_comment( $comment->comment_ID ) );
	}

	protected static function notify_owner_of_review( WP_Comment $comment, WP_Post $post, $rating ) {
		$author_id = (int) $post->post_author;
		if ( ! $author_id || (int) $comment->user_id === $author_id ) {
			return;
		}
		// Still claimable = owned by an admin (or nobody) standing in for the business, who
		// already got the admin copy of this review email.
		if ( CD_Claims::is_claimable( $post ) ) {
			return;
		}
		self::send_to_user(
			$author_id,
			/* translators: 1: type name, lowercase, 2: listing title */
			sprintf( __( 'New review on your %1$s: %2$s', 'city-directory' ), CD_Directory_Types::singular_name( $post, true ), self::listing_title( $post ) ),
			/* translators: 1: type name, lowercase, 2: listing title */
			sprintf( __( 'Your %1$s "%2$s" just received a new review.', 'city-directory' ), CD_Directory_Types::singular_name( $post, true ), self::listing_title( $post ) )
				. "\n\n" . self::review_details( $comment, $post, $rating, false )
				/* translators: %s: type name, lowercase */
				. "\n\n" . sprintf( __( 'See it on your %s:', 'city-directory' ), CD_Directory_Types::singular_name( $post, true ) ) . "\n" . get_comment_link( $comment ),
			'review_owner', self::listing_tags( $post, array( 'details' => self::review_details( $comment, $post, $rating, false ), 'review_url' => get_comment_link( $comment ) ) )
		);
	}

	protected static function review_details( WP_Comment $comment, WP_Post $post, $rating, $include_email = true ) {
		$author = $comment->comment_author;
		if ( $include_email && $comment->comment_author_email ) {
			$author .= ' <' . $comment->comment_author_email . '>';
		}
		$lines = array(
			/* translators: 1: type name, 2: listing title */
			sprintf( __( '%1$s: %2$s', 'city-directory' ), CD_Directory_Types::singular_name( $post ), self::listing_title( $post ) ),
			sprintf( __( 'Reviewer: %s', 'city-directory' ), $author ),
		);
		if ( $rating ) {
			$lines[] = sprintf( __( 'Rating: %1$s (%2$d out of 5)', 'city-directory' ), str_repeat( '★', $rating ) . str_repeat( '☆', 5 - $rating ), $rating );
		}
		$lines[] = '';
		$lines[] = wp_strip_all_tags( $comment->comment_content );
		return implode( "\n", $lines );
	}
}

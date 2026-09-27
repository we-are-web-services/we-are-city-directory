<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var WP_Post[] $listings */

$submission_page   = CD_Submission_Form::find_submission_page_url();
?>
<div class="cd-my-subscriptions">
	<h2><?php esc_html_e( 'My Listings', 'city-directory' ); ?></h2>

	<?php if ( ! empty( $_GET['cd_deleted'] ) ) : ?>
		<p class="cd-notice" role="status"><?php esc_html_e( 'Your listing was deleted.', 'city-directory' ); ?></p>
	<?php endif; ?>

	<?php if ( empty( $listings ) ) : ?>
		<p><?php esc_html_e( "You don't have any listings yet.", 'city-directory' ); ?></p>
	<?php endif; ?>

	<?php foreach ( $listings as $listing ) :
		// Every listing gets a card regardless of subscription state — an admin-created
		// listing that's since been claimed may never have gone through the package flow at
		// all, and should still show up here with at least an Edit link.
		$sub_row = CD_Subscriptions::get_by_listing( $listing->ID );
		// Upgrade / change-plan choices are this listing's own type's paid packages only.
		$paid_packages = array_filter( CD_Packages::for_type( $listing->post_type ), static fn( $p ) => ! CD_Packages::is_free( $p ) );
		$package = $sub_row ? CD_Packages::get( $sub_row['package_id'] ) : null;
		$is_paid = $package && ! CD_Packages::is_free( $package );
		?>
		<div class="cd-subscription-card" data-listing-id="<?php echo esc_attr( $listing->ID ); ?>" data-status="<?php echo esc_attr( $sub_row['status'] ?? '' ); ?>">
			<h3><a href="<?php echo esc_url( get_permalink( $listing ) ); ?>"><?php echo esc_html( get_the_title( $listing ) ); ?></a></h3>

			<p>
				<a class="cd-edit-listing-link" href="<?php echo esc_url( add_query_arg( 'cd_edit', $listing->ID, $submission_page ) ); ?>"><?php esc_html_e( 'Edit Listing', 'city-directory' ); ?></a>
				<?php $cd_delete_form = CD_Listing_Editor::delete_form_html( $listing ); ?>
				<?php if ( $cd_delete_form ) : ?>
					&middot; <?php echo $cd_delete_form; // phpcs:ignore -- escaped in CD_Listing_Editor. ?>
				<?php endif; ?>
			</p>

			<?php if ( $sub_row && $package ) : ?>
			<p>
				<?php
				printf(
					/* translators: 1: package name, 2: status label */
					esc_html__( 'Package: %1$s — Status: %2$s', 'city-directory' ),
					esc_html( $package['name'] ),
					esc_html( CD_Subscriptions::status_label( $sub_row['status'] ) )
				);
				?>
			</p>

			<?php if ( $is_paid && $sub_row['current_period_end'] && 'active' === $sub_row['status'] && empty( $sub_row['cancel_at'] ) ) : ?>
				<p class="description">
					<?php
					printf(
						esc_html__( 'Next billing date: %s', 'city-directory' ),
						esc_html( date_i18n( get_option( 'date_format' ), strtotime( $sub_row['current_period_end'] ) ) )
					);
					?>
				</p>
			<?php endif; ?>

			<?php if ( 'past_due' === $sub_row['status'] ) : ?>
				<p class="cd-subscription-alert">
					<?php esc_html_e( 'Your last payment failed. Update your payment method to keep your paid plan. If payment still fails after Stripe\'s retries, the listing moves to the free plan and stays listed.', 'city-directory' ); ?>
				</p>
			<?php endif; ?>

			<?php if ( 'incomplete' === $sub_row['status'] && ! empty( $sub_row['fallback_package_id'] ) ) : ?>
				<p class="cd-subscription-alert">
					<?php esc_html_e( 'Upgrade in progress — this listing stays exactly as it is on the free plan until payment is completed.', 'city-directory' ); ?>
				</p>
				<div class="cd-subscription-actions">
					<a class="cd-complete-upgrade-link" href="<?php echo esc_url( add_query_arg( 'cd_checkout', $listing->ID ) ); ?>">
						<?php esc_html_e( 'Complete Payment', 'city-directory' ); ?>
					</a>
					<button type="button" class="cd-discard-upgrade"><?php esc_html_e( 'Discard Upgrade', 'city-directory' ); ?></button>
				</div>
			<?php elseif ( 'free' === $sub_row['status'] && count( $paid_packages ) > 0 ) : ?>
				<div class="cd-subscription-actions">
					<label>
						<?php esc_html_e( 'Upgrade to:', 'city-directory' ); ?>
						<select class="cd-upgrade-select">
							<option value=""><?php esc_html_e( '— Select a plan —', 'city-directory' ); ?></option>
							<?php foreach ( $paid_packages as $option ) : ?>
								<option value="<?php echo esc_attr( $option['id'] ); ?>">
									<?php echo esc_html( $option['name'] ); ?> ($<?php echo esc_html( number_format_i18n( $option['price_cents'] / 100, 2 ) ); ?>/<?php echo esc_html( 'year' === $option['billing_interval'] ? __( 'yr', 'city-directory' ) : __( 'mo', 'city-directory' ) ); ?>)
								</option>
							<?php endforeach; ?>
						</select>
					</label>
					<button type="button" class="cd-upgrade-confirm" disabled><?php esc_html_e( 'Upgrade', 'city-directory' ); ?></button>
				</div>
				<p class="description"><?php esc_html_e( "Your listing stays exactly as it is, published on the free plan, unless and until you complete payment for the upgrade.", 'city-directory' ); ?></p>
			<?php endif; ?>

			<?php
			// Phase 52: ending a paid plan drops the listing to the free package, still listed.
			$cd_free_package = CD_Subscriptions::free_package_for( $listing->ID ) ? CD_Packages::get( CD_Subscriptions::free_package_for( $listing->ID ) ) : null;
			$cd_ends_on      = ! empty( $sub_row['cancel_at'] ) ? date_i18n( get_option( 'date_format' ), strtotime( $sub_row['cancel_at'] . ' UTC' ) ) : '';
			?>
			<?php if ( $is_paid && $cd_ends_on && in_array( $sub_row['status'], array( 'active', 'past_due' ), true ) ) : ?>
				<p class="cd-subscription-alert">
					<?php
					echo esc_html(
						$cd_free_package
							/* translators: 1: date, 2: free package name */
							? sprintf( __( 'Your paid plan ends on %1$s. After that, this listing moves to the free %2$s plan and stays listed.', 'city-directory' ), $cd_ends_on, $cd_free_package['name'] )
							/* translators: %s: date */
							: sprintf( __( 'Your paid plan ends on %s. After that, this listing will be unpublished.', 'city-directory' ), $cd_ends_on )
					);
					?>
				</p>
				<div class="cd-subscription-actions">
					<button type="button" class="cd-resume-subscription"><?php esc_html_e( 'Keep My Plan', 'city-directory' ); ?></button>
				</div>
			<?php elseif ( $is_paid && in_array( $sub_row['status'], array( 'active', 'past_due' ), true ) ) : ?>
				<div class="cd-subscription-actions">
					<button type="button" class="cd-update-payment-method"><?php esc_html_e( 'Update Payment Method', 'city-directory' ); ?></button>

					<?php
					// Phase 53: a pricier package starts now; a cheaper one when the paid period ends.
					$cd_scheduled = ! empty( $sub_row['scheduled_package_id'] ) ? CD_Packages::get( $sub_row['scheduled_package_id'] ) : null;
					$cd_renews_on = CD_Subscriptions::period_end_label( $sub_row );
					$cd_ups       = array();
					$cd_downs     = array();
					foreach ( $paid_packages as $option ) {
						if ( (int) $option['id'] === (int) $package['id'] || empty( $option['stripe_price_id'] ) ) {
							continue;
						}
						if ( CD_Subscriptions::is_downgrade( $package, $option ) ) {
							$cd_downs[] = $option;
						} else {
							$cd_ups[] = $option;
						}
					}
					?>
					<?php if ( $cd_scheduled ) : ?>
						</div>
						<p class="cd-subscription-alert">
							<?php
							echo esc_html(
								sprintf(
									/* translators: 1: package name, 2: price, 3: date */
									__( 'Moving to %1$s (%2$s) on %3$s, when the period you have paid for ends. Until then this listing keeps its current plan.', 'city-directory' ),
									$cd_scheduled['name'],
									CD_Packages::price_label( $cd_scheduled ),
									$cd_renews_on ?: __( 'the next billing date', 'city-directory' )
								)
							);
							?>
						</p>
						<div class="cd-subscription-actions">
							<?php /* translators: %s: current package name */ ?>
							<button type="button" class="cd-keep-plan"><?php echo esc_html( sprintf( __( 'Keep %s', 'city-directory' ), $package['name'] ) ); ?></button>
					<?php elseif ( 'active' === $sub_row['status'] && ( $cd_ups || $cd_downs ) ) : ?>
						<label>
							<?php esc_html_e( 'Change plan:', 'city-directory' ); ?>
							<select class="cd-change-package-select">
								<option value=""><?php esc_html_e( '— Select a plan —', 'city-directory' ); ?></option>
								<?php
								$cd_groups = array(
									__( 'Upgrade (starts today)', 'city-directory' ) => $cd_ups,
									/* translators: %s: date */
									( $cd_renews_on ? sprintf( __( 'Downgrade (starts %s)', 'city-directory' ), $cd_renews_on ) : __( 'Downgrade (starts at renewal)', 'city-directory' ) ) => $cd_downs,
								);
								?>
								<?php foreach ( $cd_groups as $cd_group_label => $cd_options ) : ?>
									<?php if ( ! $cd_options ) : continue; endif; ?>
									<optgroup label="<?php echo esc_attr( $cd_group_label ); ?>">
										<?php foreach ( $cd_options as $option ) : ?>
											<option value="<?php echo esc_attr( $option['id'] ); ?>"><?php echo esc_html( $option['name'] . ' (' . CD_Packages::price_label( $option ) . ')' ); ?></option>
										<?php endforeach; ?>
									</optgroup>
								<?php endforeach; ?>
							</select>
						</label>
						<span class="cd-change-package-preview"></span>
						<button type="button" class="cd-change-package-confirm" hidden><?php esc_html_e( 'Confirm Change', 'city-directory' ); ?></button>
					<?php endif; ?>

					<?php
					$cd_cancel_confirm = $cd_free_package
						/* translators: %s: free package name */
						? sprintf( __( 'Switch to the free %s plan? Your paid plan and its extras stay until the end of the period you have paid for, then the listing moves to the free plan and stays listed. You will not be charged again.', 'city-directory' ), $cd_free_package['name'] )
						: __( 'Cancel this subscription? It runs until the end of the period you have paid for, then the listing is unpublished.', 'city-directory' );
					?>
					<button type="button" class="cd-cancel-subscription" data-confirm="<?php echo esc_attr( $cd_cancel_confirm ); ?>"><?php echo esc_html( $cd_free_package ? __( 'Switch to Free Plan', 'city-directory' ) : __( 'Cancel Subscription', 'city-directory' ) ); ?></button>
				</div>
				<div class="cd-subscription-payment-method" hidden>
					<div class="cd-setup-element"></div>
					<div class="cd-setup-error" role="alert"></div>
					<button type="button" class="cd-setup-confirm"><?php esc_html_e( 'Save Card', 'city-directory' ); ?></button>
				</div>
			<?php endif; ?>
			<?php endif; // $sub_row && $package ?>

			<div class="cd-subscription-message" role="status"></div>
		</div>
	<?php endforeach; ?>
</div>

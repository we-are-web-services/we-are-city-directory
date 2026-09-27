/* global Stripe, cdSettings */
(function () {
	'use strict';

	function restPost(endpoint, body) {
		return fetch(cdSettings.restBase + endpoint, {
			method: 'POST',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': cdSettings.restNonce,
			},
			body: JSON.stringify(body),
		}).then(function (response) {
			return response.json().then(function (data) {
				if (!response.ok) {
					throw new Error(data.message || 'Something went wrong.');
				}
				return data;
			});
		});
	}

	function setMessage(card, text, isError) {
		var el = card.querySelector('.cd-subscription-message');
		el.textContent = text || '';
		el.style.color = isError ? '#b32d2e' : '#1a7f37';
	}

	function initCard(card) {
		var listingId = card.getAttribute('data-listing-id');

		var cancelBtn = card.querySelector('.cd-cancel-subscription');
		if (cancelBtn) {
			cancelBtn.addEventListener('click', function () {
				if (!window.confirm(cancelBtn.getAttribute('data-confirm'))) {
					return;
				}
				cancelBtn.disabled = true;
				restPost('cancel-subscription', { listing_id: listingId })
					.then(function () {
						setMessage(card, 'Done. Your paid plan runs to the end of this period.', false);
						setTimeout(function () { window.location.reload(); }, 1500);
					})
					.catch(function (err) {
						setMessage(card, err.message, true);
						cancelBtn.disabled = false;
					});
			});
		}

		var keepBtn = card.querySelector('.cd-keep-plan');
		if (keepBtn) {
			keepBtn.addEventListener('click', function () {
				keepBtn.disabled = true;
				restPost('keep-plan', { listing_id: listingId })
					.then(function () {
						setMessage(card, 'Your current plan will carry on as before.', false);
						setTimeout(function () { window.location.reload(); }, 1500);
					})
					.catch(function (err) {
						setMessage(card, err.message, true);
						keepBtn.disabled = false;
					});
			});
		}

		var resumeBtn = card.querySelector('.cd-resume-subscription');
		if (resumeBtn) {
			resumeBtn.addEventListener('click', function () {
				resumeBtn.disabled = true;
				restPost('resume-subscription', { listing_id: listingId })
					.then(function () {
						setMessage(card, 'Your paid plan will carry on as before.', false);
						setTimeout(function () { window.location.reload(); }, 1500);
					})
					.catch(function (err) {
						setMessage(card, err.message, true);
						resumeBtn.disabled = false;
					});
			});
		}

		var select = card.querySelector('.cd-change-package-select');
		var preview = card.querySelector('.cd-change-package-preview');
		var confirmBtn = card.querySelector('.cd-change-package-confirm');
		if (select && confirmBtn) {
			select.addEventListener('change', function () {
				var packageId = select.value;
				if (!packageId) {
					preview.textContent = '';
					confirmBtn.hidden = true;
					return;
				}
				preview.textContent = 'Calculating…';
				restPost('preview-upgrade', { listing_id: listingId, package_id: packageId })
					.then(function (data) {
						if (data.kind === 'scheduled') {
							// A downgrade (Phase 53): nothing today, the new plan starts at renewal.
							preview.textContent = 'No charge today. Your plan changes to ' + data.price + ' on ' + (data.date || 'your next billing date') + ', when the period you have paid for ends.';
						} else {
							var amount = (data.amount_due / 100).toFixed(2);
							preview.textContent = data.amount_due > 0
								? 'Upgrade now: $' + amount + ' will be charged today for the rest of this period. The new plan starts once the payment goes through.'
								: 'Upgrade now: no extra charge today.';
						}
						confirmBtn.hidden = false;
					})
					.catch(function (err) {
						preview.textContent = '';
						setMessage(card, err.message, true);
					});
			});

			confirmBtn.addEventListener('click', function () {
				confirmBtn.disabled = true;
				restPost('change-subscription', { listing_id: listingId, package_id: select.value })
					.then(function (data) {
						if (data.result === 'requires_action') {
							// The bank wants the owner to confirm the upgrade charge; the plan changes
							// once it's paid (the webhook moves the listing to the new package).
							var stripe = Stripe(data.publishable_key);
							return stripe.confirmCardPayment(data.client_secret).then(function (res) {
								if (res.error) {
									throw new Error(res.error.message + ' Your plan has not changed.');
								}
								setMessage(card, 'Payment confirmed. Your new plan starts in a moment.', false);
								setTimeout(function () { window.location.reload(); }, 2500);
							});
						}
						setMessage(card, data.result === 'scheduled'
							? 'Done. Your plan changes on ' + (data.date || 'your next billing date') + '.'
							: 'Plan changed successfully.', false);
						setTimeout(function () { window.location.reload(); }, 1500);
					})
					.catch(function (err) {
						setMessage(card, err.message, true);
						confirmBtn.disabled = false;
					});
			});
		}

		var upgradeSelect = card.querySelector('.cd-upgrade-select');
		var upgradeConfirm = card.querySelector('.cd-upgrade-confirm');
		if (upgradeSelect && upgradeConfirm) {
			upgradeSelect.addEventListener('change', function () {
				upgradeConfirm.disabled = !upgradeSelect.value;
			});

			upgradeConfirm.addEventListener('click', function () {
				upgradeConfirm.disabled = true;
				restPost('begin-upgrade', { listing_id: listingId, package_id: upgradeSelect.value })
					.then(function () {
						var url = new URL(window.location.href);
						url.searchParams.set('cd_checkout', listingId);
						window.location.href = url.toString();
					})
					.catch(function (err) {
						setMessage(card, err.message, true);
						upgradeConfirm.disabled = false;
					});
			});
		}

		var discardBtn = card.querySelector('.cd-discard-upgrade');
		if (discardBtn) {
			discardBtn.addEventListener('click', function () {
				if (!window.confirm('Discard this upgrade attempt? Your listing will stay on the free plan.')) {
					return;
				}
				discardBtn.disabled = true;
				restPost('discard-upgrade', { listing_id: listingId })
					.then(function () {
						setMessage(card, 'Upgrade discarded — back on the free plan.', false);
						setTimeout(function () { window.location.reload(); }, 1500);
					})
					.catch(function (err) {
						setMessage(card, err.message, true);
						discardBtn.disabled = false;
					});
			});
		}

		var updateCardBtn = card.querySelector('.cd-update-payment-method');
		var paymentMethodBox = card.querySelector('.cd-subscription-payment-method');
		if (updateCardBtn && paymentMethodBox) {
			updateCardBtn.addEventListener('click', function () {
				updateCardBtn.disabled = true;
				restPost('update-payment-method', { listing_id: listingId })
					.then(function (data) {
						var stripe = Stripe(data.publishable_key);
						var elements = stripe.elements({ clientSecret: data.client_secret });
						elements.create('payment').mount(paymentMethodBox.querySelector('.cd-setup-element'));
						paymentMethodBox.hidden = false;
						updateCardBtn.hidden = true;

						var setupError = paymentMethodBox.querySelector('.cd-setup-error');
						paymentMethodBox.querySelector('.cd-setup-confirm').addEventListener('click', function () {
							setupError.textContent = '';
							stripe.confirmSetup({ elements: elements, redirect: 'if_required' }).then(function (result) {
								if (result.error) {
									setupError.textContent = result.error.message;
									return;
								}
								restPost('confirm-payment-method', {
									listing_id: listingId,
									payment_method_id: result.setupIntent.payment_method,
								})
									.then(function () {
										setMessage(card, 'Payment method updated.', false);
										setTimeout(function () { window.location.reload(); }, 1500);
									})
									.catch(function (err) {
										setMessage(card, err.message, true);
									});
							});
						});
					})
					.catch(function (err) {
						setMessage(card, err.message, true);
						updateCardBtn.disabled = false;
					});
			});
		}
	}

	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('.cd-subscription-card').forEach(initCard);
	});
})();

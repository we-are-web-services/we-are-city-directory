/* global Stripe, cdSettings */
(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		var app = document.getElementById('cd-checkout-app');
		if (!app || typeof Stripe === 'undefined') {
			return;
		}

		var listingId = app.getAttribute('data-listing-id');
		var form = document.getElementById('cd-checkout-form');
		var submitButton = document.getElementById('cd-checkout-submit');
		var errorEl = document.getElementById('cd-checkout-error');
		var elementContainer = document.getElementById('cd-payment-element');
		var successEl = document.getElementById('cd-checkout-success');

		var stripe, elements;

		function showError(message) {
			errorEl.textContent = message || '';
		}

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

		restPost('create-subscription', { listing_id: listingId })
			.then(function (data) {
				stripe = Stripe(data.publishable_key);
				elements = stripe.elements({ clientSecret: data.client_secret });
				elements.create('payment').mount('#cd-payment-element');
				submitButton.disabled = false;
			})
			.catch(function (err) {
				elementContainer.innerHTML = '';
				showError(err.message);
			});

		form.addEventListener('submit', function (event) {
			event.preventDefault();
			if (!stripe || !elements) {
				return;
			}
			submitButton.disabled = true;
			showError('');

			// `redirect: 'if_required'` keeps the customer on this page for the vast majority
			// of cards/challenges — Stripe only navigates away for the rare payment method or
			// 3DS flow that genuinely can't complete inline.
			stripe
				.confirmPayment({ elements: elements, redirect: 'if_required' })
				.then(function (result) {
					if (result.error) {
						showError(result.error.message);
						submitButton.disabled = false;
						return;
					}
					form.hidden = true;
					successEl.hidden = false;
				});
		});
	});
})();

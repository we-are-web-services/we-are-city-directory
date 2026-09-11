/* global grecaptcha, cdRecaptcha */
(function () {
	'use strict';

	// One shared binder for every reCAPTCHA v3-protected form on the page (registration,
	// submission, login) — each just needs a CD_Recaptcha::form_markup() hidden input, this
	// discovers the rest from its data-cd-recaptcha-action attribute and its closest <form>.
	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('.cd-recaptcha-token').forEach(function (input) {
			var form = input.closest('form');
			if (!form || !window.cdRecaptcha || !cdRecaptcha.siteKey) {
				return;
			}

			form.addEventListener('submit', function (e) {
				if (!window.grecaptcha) {
					return; // The recaptcha script failed to load (CDN hiccup/ad-blocker) — let the form submit normally rather than trap the visitor with no way to proceed.
				}
				e.preventDefault();
				grecaptcha.ready(function () {
					grecaptcha.execute(cdRecaptcha.siteKey, { action: input.dataset.cdRecaptchaAction }).then(function (token) {
						input.value = token;
						// HTMLFormElement.submit() (unlike a user clicking Submit) never fires
						// the 'submit' event at all, so this can't re-trigger this same handler.
						form.submit();
					});
				});
			});
		});
	});
})();

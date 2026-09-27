/**
 * Menu Icon picker on the Directory Types form: a live preview of whatever is in the Menu Icon
 * text field, plus a searchable grid of every Dashicon (rendered server-side from core's own
 * dashicons.css). The text field stays the real, submitted value — this only fills it in — so
 * typing a class name by hand still works exactly as before, and nothing breaks if this script
 * doesn't load.
 */
(function () {
	'use strict';

	function init(picker) {
		var input = picker.querySelector('input[data-cd-icon-input]') || picker.querySelector('input[name="icon"]');
		// What the preview shows for an empty or invalid value: the type form's location pin, or
		// nothing where an icon is optional (categories, badges).
		var fallback = picker.hasAttribute('data-cd-icon-default') ? picker.getAttribute('data-cd-icon-default') : 'dashicons-location-alt';
		var preview = picker.querySelector('.cd-icon-preview');
		var toggle = picker.querySelector('.cd-icon-toggle');
		var panel = picker.querySelector('.cd-icon-panel');
		var search = picker.querySelector('.cd-icon-search');
		var empty = picker.querySelector('.cd-icon-empty');
		var options = Array.prototype.slice.call(picker.querySelectorAll('.cd-icon-option'));
		if (!input || !preview || !toggle || !panel) {
			return;
		}

		function setPreview(value) {
			preview.className = 'cd-icon-preview dashicons ' + (/^dashicons-[a-z0-9-]+$/.test(value) ? value : fallback);
			options.forEach(function (option) {
				var on = option.getAttribute('data-icon') === value;
				option.classList.toggle('is-selected', on);
				option.setAttribute('aria-selected', on ? 'true' : 'false');
			});
		}

		function openPanel(open) {
			panel.hidden = !open;
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
			if (open && search) {
				search.focus();
			}
		}

		toggle.addEventListener('click', function () {
			openPanel(panel.hidden);
		});

		input.addEventListener('input', function () {
			setPreview(input.value.trim());
		});

		options.forEach(function (option) {
			option.addEventListener('click', function () {
				input.value = option.getAttribute('data-icon');
				setPreview(input.value);
				openPanel(false);
				toggle.focus();
			});
		});

		if (search) {
			search.addEventListener('input', function () {
				var terms = search.value.toLowerCase().trim().split(/\s+/).filter(Boolean);
				var shown = 0;
				options.forEach(function (option) {
					var name = option.getAttribute('data-icon').slice('dashicons-'.length).replace(/-/g, ' ');
					var match = terms.every(function (term) { return name.indexOf(term) !== -1; });
					option.hidden = !match;
					if (match) {
						shown++;
					}
				});
				if (empty) {
					empty.hidden = shown > 0;
				}
			});
			search.addEventListener('keydown', function (e) {
				// Enter in the search box would otherwise submit the whole Directory Type form.
				if (e.key === 'Enter') {
					e.preventDefault();
					var first = options.filter(function (option) { return !option.hidden; })[0];
					if (first) {
						first.click();
					}
				}
			});
		}

		picker.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && !panel.hidden) {
				openPanel(false);
				toggle.focus();
			}
		});

		setPreview(input.value.trim());
	}

	document.addEventListener('DOMContentLoaded', function () {
		Array.prototype.forEach.call(document.querySelectorAll('[data-cd-icon-picker]'), init);
	});
})();

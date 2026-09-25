/**
 * Custom Fields editor (templates/admin/fields-list.php): drag-and-drop ordering of a type's
 * custom fields, the directory-type switcher, a confirm before "Remove", and the row heading
 * following the Label box as it's typed. Row order is saved by the order the rows' inputs are
 * posted in, so dragging just moves the <li>; nothing else to keep in sync.
 */
/* global jQuery */
(function ($) {
	'use strict';

	$(function () {
		var $list = $('[data-cd-sortable]');
		if ($list.length && $.fn.sortable) {
			$list.sortable({
				handle: '.cd-drag-handle',
				items: '> .cd-custom-row',
				axis: 'y',
				placeholder: 'cd-sort-placeholder',
				forcePlaceholderSize: true
			});
		}

		// A drag on the handle shouldn't also toggle the <details> open/closed.
		$list.on('click', '.cd-drag-handle', function (e) {
			e.preventDefault();
		});

		$list.on('input', 'input[name$="[label]"]', function () {
			var text = this.value.trim();
			if (text) {
				$(this).closest('.cd-custom-row').find('.cd-row-label').text(text);
			}
		});

		$(document).on('click', '.cd-remove-field', function (e) {
			var message = $(this).data('confirm');
			if (message && !window.confirm(message)) {
				e.preventDefault();
			}
		});

		$('[data-cd-navigate]').on('change', function () {
			if (this.value) {
				window.location.href = this.value;
			}
		});
	});
})(jQuery);

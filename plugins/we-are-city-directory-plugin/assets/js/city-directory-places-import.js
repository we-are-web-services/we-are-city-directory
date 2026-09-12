/* global cdPlacesImport */
(function () {
	'use strict';

	function request(endpoint, body) {
		return fetch(cdPlacesImport.restBase + endpoint, {
			method: 'POST',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': cdPlacesImport.restNonce
			},
			body: JSON.stringify(body)
		}).then(function (response) {
			return response.json().then(function (data) {
				if (!response.ok) {
					throw new Error(data.message || 'Something went wrong.');
				}
				return data;
			});
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		var previewBtn = document.getElementById('cd-places-preview-btn');
		if (!previewBtn) {
			return;
		}

		var modeCategoryBtn = document.getElementById('cd-places-mode-category');
		var modeNameBtn = document.getElementById('cd-places-mode-name');
		var rowCategories = document.getElementById('cd-places-row-categories');
		var rowCityFilter = document.getElementById('cd-places-row-city-filter');
		var rowName = document.getElementById('cd-places-row-name');
		var searchMode = 'category';

		function setMode(mode) {
			searchMode = mode;
			var isCategory = mode === 'category';
			rowCategories.style.display = isCategory ? '' : 'none';
			rowCityFilter.style.display = isCategory ? '' : 'none';
			rowName.style.display = isCategory ? 'none' : '';
			modeCategoryBtn.classList.toggle('cd-places-mode-active', isCategory);
			modeNameBtn.classList.toggle('cd-places-mode-active', !isCategory);
		}

		modeCategoryBtn.addEventListener('click', function () { setMode('category'); });
		modeNameBtn.addEventListener('click', function () { setMode('name'); });

		document.getElementById('cd-places-select-all-cats').addEventListener('click', function () {
			document.querySelectorAll('.cd-places-cat-check').forEach(function (cb) { cb.checked = true; });
		});
		document.getElementById('cd-places-deselect-all-cats').addEventListener('click', function () {
			document.querySelectorAll('.cd-places-cat-check').forEach(function (cb) { cb.checked = false; });
		});

		var previewWrap = document.getElementById('cd-places-preview-wrap');
		var previewBody = document.getElementById('cd-places-preview-body');
		var previewCount = document.getElementById('cd-places-preview-count');
		var spinner = document.getElementById('cd-places-spinner');
		var confirmBtn = document.getElementById('cd-places-confirm-btn');
		var logWrap = document.getElementById('cd-places-log-wrap');
		var logList = document.getElementById('cd-places-log');

		var currentPreviews = [];

		previewBtn.addEventListener('click', function () {
			var postType = document.getElementById('cd-places-post-type').value;
			var region = document.getElementById('cd-places-region').value.trim();
			if (!region) {
				window.alert('Enter a region to search.');
				return;
			}

			var payload = { post_type: postType, region: region, search_mode: searchMode };

			if (searchMode === 'name') {
				var placeName = document.getElementById('cd-places-name').value.trim();
				if (!placeName) {
					window.alert('Enter a business name to search for.');
					return;
				}
				payload.place_name = placeName;
			} else {
				var categories = Array.prototype.map.call(
					document.querySelectorAll('.cd-places-cat-check:checked'),
					function (cb) { return cb.value; }
				);
				if (!categories.length) {
					window.alert('Choose at least one category.');
					return;
				}
				payload.categories = categories;
				payload.city_filter = document.getElementById('cd-places-city-filter').checked;
			}

			previewBtn.disabled = true;
			spinner.hidden = false;
			previewWrap.hidden = true;
			logWrap.hidden = true;

			request('places-import/preview', payload)
				.then(function (data) {
					currentPreviews = data.previews || [];
					renderPreviews();
				})
				.catch(function (err) {
					window.alert(err.message);
				})
				.finally(function () {
					previewBtn.disabled = false;
					spinner.hidden = true;
				});
		});

		function renderPreviews() {
			previewBody.innerHTML = '';
			previewCount.textContent = currentPreviews.length + ' found';
			previewWrap.hidden = false;
			confirmBtn.disabled = currentPreviews.length === 0;

			currentPreviews.forEach(function (item, index) {
				var tr = document.createElement('tr');

				var tdCheck = document.createElement('td');
				var checkbox = document.createElement('input');
				checkbox.type = 'checkbox';
				checkbox.className = 'cd-places-row-check';
				checkbox.checked = !item.is_duplicate;
				checkbox.setAttribute('data-index', index);
				tdCheck.appendChild(checkbox);
				tr.appendChild(tdCheck);

				var tdName = document.createElement('td');
				tdName.innerHTML = '<strong>' + escapeHtml(item.name) + '</strong>' +
					(item.phone ? '<br><small>' + escapeHtml(item.phone) + '</small>' : '');
				tr.appendChild(tdName);

				var tdAddress = document.createElement('td');
				tdAddress.textContent = item.address || '';
				tr.appendChild(tdAddress);

				var tdCategory = document.createElement('td');
				tdCategory.textContent = item.category || '—';
				tr.appendChild(tdCategory);

				var tdDescription = document.createElement('td');
				var textarea = document.createElement('textarea');
				textarea.rows = 3;
				textarea.style.width = '100%';
				textarea.value = item.description || '';
				textarea.setAttribute('data-index', index);
				textarea.className = 'cd-places-description';
				textarea.addEventListener('input', function () {
					currentPreviews[index].description = textarea.value;
					currentPreviews[index].description_source = 'edited';
				});
				tdDescription.appendChild(textarea);
				tr.appendChild(tdDescription);

				var tdStatus = document.createElement('td');
				tdStatus.textContent = item.is_duplicate ? (item.duplicate_reason || 'Already imported') : 'New';
				tr.appendChild(tdStatus);

				previewBody.appendChild(tr);
			});
		}

		function escapeHtml(str) {
			var div = document.createElement('div');
			div.textContent = str || '';
			return div.innerHTML;
		}

		document.getElementById('cd-places-check-all').addEventListener('click', function () {
			document.querySelectorAll('.cd-places-row-check').forEach(function (cb) { cb.checked = true; });
		});
		document.getElementById('cd-places-uncheck-all').addEventListener('click', function () {
			document.querySelectorAll('.cd-places-row-check').forEach(function (cb) { cb.checked = false; });
		});

		confirmBtn.addEventListener('click', function () {
			var postType = document.getElementById('cd-places-post-type').value;
			var status = document.getElementById('cd-places-status').value;
			var selections = [];

			document.querySelectorAll('.cd-places-row-check:checked').forEach(function (cb) {
				var item = currentPreviews[parseInt(cb.getAttribute('data-index'), 10)];
				selections.push({
					place_id: item.place_id,
					description: item.description || '',
					description_source: item.description_source || 'google'
				});
			});

			if (!selections.length) {
				window.alert('No listings selected.');
				return;
			}

			confirmBtn.disabled = true;
			document.getElementById('cd-places-import-spinner').hidden = false;

			request('places-import/confirm', { post_type: postType, status: status, selections: selections })
				.then(function (data) {
					logWrap.hidden = false;
					logList.innerHTML = '';
					(data.log || []).forEach(function (entry) {
						var li = document.createElement('li');
						li.className = 'cd-places-log-' + entry.type;
						li.textContent = entry.message;
						logList.appendChild(li);
					});
				})
				.catch(function (err) {
					window.alert(err.message);
				})
				.finally(function () {
					confirmBtn.disabled = false;
					document.getElementById('cd-places-import-spinner').hidden = true;
				});
		});
	});
})();

/* global cdSettings */
(function () {
	'use strict';

	function restRequest(method, endpoint, body) {
		var url = cdSettings.restBase + endpoint;
		if ('GET' === method && body) {
			var params = new URLSearchParams(body);
			url += '?' + params.toString();
		}
		return fetch(url, {
			method: method,
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': cdSettings.restNonce,
			},
			body: 'GET' === method ? undefined : JSON.stringify(body),
		}).then(function (response) {
			return response.json().then(function (data) {
				if (!response.ok) {
					throw new Error(data.message || 'Something went wrong.');
				}
				return data;
			});
		});
	}

	function renderLinkedRow(list, listingId, link) {
		var row = document.createElement('li');
		row.className = 'cd-linked-listing-row';
		row.setAttribute('data-target-id', link.id);

		var label = document.createElement('span');
		label.textContent = link.title + ' (' + link.type_label + ')';
		row.appendChild(label);

		var removeBtn = document.createElement('button');
		removeBtn.type = 'button';
		removeBtn.className = 'button-link cd-unlink-listing';
		removeBtn.textContent = 'Remove';
		removeBtn.addEventListener('click', function () {
			removeBtn.disabled = true;
			restRequest('POST', 'unlink-listing', { listing_id: listingId, target_id: link.id })
				.then(function () {
					row.remove();
				})
				.catch(function (err) {
					window.alert(err.message);
					removeBtn.disabled = false;
				});
		});
		row.appendChild(removeBtn);

		list.appendChild(row);
	}

	function initManager(manager) {
		var listingId    = manager.getAttribute('data-listing-id');
		var searchInput  = manager.querySelector('.cd-link-search-input');
		var resultsBox   = manager.querySelector('.cd-link-search-results');
		var linkedList   = manager.querySelector('.cd-linked-listing-list');
		var searchTimer  = null;

		if (!searchInput || !resultsBox) {
			return;
		}

		function search(term) {
			restRequest('GET', 'linkable-listings', { search: term, exclude: listingId })
				.then(function (results) {
					resultsBox.innerHTML = '';
					if (!results.length) {
						resultsBox.innerHTML = '<li class="cd-link-search-empty">No matching listings found.</li>';
						resultsBox.hidden = false;
						return;
					}
					results.forEach(function (result) {
						var item = document.createElement('li');
						item.className = 'cd-link-search-result';

						var button = document.createElement('button');
						button.type = 'button';
						button.className = 'button-link';
						button.textContent = result.title + ' (' + result.type_label + ')';
						button.addEventListener('click', function () {
							button.disabled = true;
							restRequest('POST', 'link-listing', { listing_id: listingId, target_id: result.id })
								.then(function () {
									renderLinkedRow(linkedList, listingId, result);
									resultsBox.hidden = true;
									resultsBox.innerHTML = '';
									searchInput.value = '';
								})
								.catch(function (err) {
									window.alert(err.message);
									button.disabled = false;
								});
						});

						item.appendChild(button);
						resultsBox.appendChild(item);
					});
					resultsBox.hidden = false;
				})
				.catch(function (err) {
					resultsBox.innerHTML = '<li class="cd-link-search-empty">' + err.message + '</li>';
					resultsBox.hidden = false;
				});
		}

		searchInput.addEventListener('keydown', function (event) {
			if ('Enter' === event.key) {
				event.preventDefault();
			}
		});

		searchInput.addEventListener('input', function () {
			var term = searchInput.value.trim();
			window.clearTimeout(searchTimer);
			if (term.length < 2) {
				resultsBox.hidden = true;
				resultsBox.innerHTML = '';
				return;
			}
			searchTimer = window.setTimeout(function () {
				search(term);
			}, 300);
		});

		document.addEventListener('click', function (event) {
			if (!manager.contains(event.target)) {
				resultsBox.hidden = true;
			}
		});

		if (linkedList) {
			linkedList.querySelectorAll('.cd-unlink-listing').forEach(function (btn) {
				btn.addEventListener('click', function () {
					var row      = btn.closest('.cd-linked-listing-row');
					var targetId = row.getAttribute('data-target-id');
					btn.disabled = true;
					restRequest('POST', 'unlink-listing', { listing_id: listingId, target_id: targetId })
						.then(function () {
							row.remove();
						})
						.catch(function (err) {
							window.alert(err.message);
							btn.disabled = false;
						});
				});
			});
		}
	}

	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('.cd-listing-links-manager').forEach(initManager);
	});
})();

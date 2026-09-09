/* global cdSettings */
(function () {
	'use strict';

	var SEARCH_DEFAULT_LIMIT = 10;
	var SEARCH_STEP          = 10;
	var SEARCH_MAX_LIMIT     = 50; // matches CD_Listing_Links::SEARCH_MAX_LIMIT server-side.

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
		var currentLimit = SEARCH_DEFAULT_LIMIT;

		if (!searchInput || !resultsBox) {
			return;
		}

		function search(term, limit) {
			restRequest('GET', 'linkable-listings', { search: term, exclude: listingId, limit: limit })
				.then(function (data) {
					resultsBox.innerHTML = '';
					if (!data.results.length) {
						resultsBox.innerHTML = '<li class="cd-link-search-empty">No matching listings found.</li>';
						resultsBox.hidden = false;
						return;
					}
					data.results.forEach(function (result) {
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
									currentLimit = SEARCH_DEFAULT_LIMIT;
								})
								.catch(function (err) {
									window.alert(err.message);
									button.disabled = false;
								});
						});

						item.appendChild(button);
						resultsBox.appendChild(item);
					});

					if (data.truncated && limit < SEARCH_MAX_LIMIT) {
						var moreItem = document.createElement('li');
						moreItem.className = 'cd-link-search-show-more';

						var moreBtn = document.createElement('button');
						moreBtn.type = 'button';
						moreBtn.className = 'button-link';
						moreBtn.textContent = 'Show more results…';
						moreBtn.addEventListener('click', function () {
							currentLimit = Math.min(SEARCH_MAX_LIMIT, limit + SEARCH_STEP);
							search(term, currentLimit);
						});

						moreItem.appendChild(moreBtn);
						resultsBox.appendChild(moreItem);
					}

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
			currentLimit = SEARCH_DEFAULT_LIMIT;
			searchTimer = window.setTimeout(function () {
				search(term, currentLimit);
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

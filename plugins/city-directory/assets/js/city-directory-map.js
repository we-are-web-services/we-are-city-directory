/* global google, cdSettings */
(function () {
	'use strict';

	function parseListings(el) {
		try {
			return JSON.parse(el.getAttribute('data-listings') || '[]');
		} catch (e) {
			return [];
		}
	}

	window.cdInitMap = function () {
		// Runs as the Maps script's own load callback, so this is the one point
		// guaranteed to fire after google.maps.places is actually available —
		// DOMContentLoaded can fire before or after that, since the script loads async.
		bindLocationAutocomplete();
		bindAddressAutocomplete();
		bindPrimaryCitySearch();
		bindAdditionalCitiesSearch();

		var mapEl = document.getElementById('cd-map');
		if (!mapEl) {
			return;
		}

		var listings = parseListings(mapEl).filter(function (item) {
			return item.lat && item.lng;
		});

		var center = listings.length
			? { lat: listings[0].lat, lng: listings[0].lng }
			: { lat: 39.8283, lng: -98.5795 }; // continental US fallback

		var map = new google.maps.Map(mapEl, {
			center: center,
			zoom: listings.length > 1 ? 11 : listings.length === 1 ? 14 : 4,
		});

		var bounds = new google.maps.LatLngBounds();
		var infoWindow = new google.maps.InfoWindow();
		var markers = [];

		listings.forEach(function (item) {
			var position = { lat: item.lat, lng: item.lng };
			var marker = new google.maps.Marker({ position: position, title: item.title });

			marker.addListener('click', function () {
				infoWindow.setContent(
					'<div class="cd-map-infowindow"><a href="' + item.permalink + '">' + item.title + '</a></div>'
				);
				infoWindow.open(map, marker);
			});

			bounds.extend(position);
			markers.push(marker);
		});

		// Falls back to plain individual markers (this function's old, pre-clustering behavior)
		// if the clustering library never loaded — a CDN hiccup/ad-blocker shouldn't take the
		// whole map down, same defensive-no-op convention this file already uses for Maps/Places.
		if (window.markerClusterer && markers.length) {
			new markerClusterer.MarkerClusterer({
				map: map,
				markers: markers,
				algorithm: new markerClusterer.SuperClusterAlgorithm({ radius: (window.cdSettings && cdSettings.clusterRadius) || 60 }),
				renderer: { render: renderCluster },
			});
		} else {
			markers.forEach(function (marker) {
				marker.setMap(map);
			});
		}

		if (listings.length > 1) {
			map.fitBounds(bounds);
		}
	};

	/**
	 * A cluster's marker: a plain colored circle with a count label, sized/colored by how many
	 * listings it holds. Thresholds (<10/<100/100+) and colors are fixed to match the classic,
	 * recognizable clustering look; the colors themselves are owner-configurable (Settings → Map
	 * Marker Clustering). Only ever called for a real cluster (2+ nearby markers) — an isolated
	 * listing still renders as its own plain google.maps.Marker, untouched by any of this.
	 */
	function renderCluster(cluster) {
		var count = cluster.count;
		var color = count < 10
			? cdSettings.clusterColorSmall
			: count < 100
				? cdSettings.clusterColorMedium
				: cdSettings.clusterColorLarge;

		return new google.maps.Marker({
			position: cluster.position,
			icon: {
				path: google.maps.SymbolPath.CIRCLE,
				fillColor: color || '#1a73e8',
				fillOpacity: 0.9,
				strokeColor: '#ffffff',
				strokeWeight: 2,
				scale: 16 + Math.min(count, 100) / 8,
			},
			label: { text: String(count), color: '#ffffff', fontSize: '12px', fontWeight: 'bold' },
			zIndex: 1000 + count,
		});
	}

	function bindLocationAutocomplete() {
		var input = document.querySelector('.cd-location-input');
		if (!input || input.dataset.cdBound || !window.google || !google.maps.places) {
			return;
		}
		input.dataset.cdBound = '1';

		var autocomplete = new google.maps.places.Autocomplete(input);
		autocomplete.addListener('place_changed', function () {
			var place = autocomplete.getPlace();
			if (!place.geometry) {
				return;
			}
			var form = input.closest('form');
			form.querySelector('.cd-lat-input').value = place.geometry.location.lat();
			form.querySelector('.cd-lng-input').value = place.geometry.location.lng();
		});
	}

	/**
	 * Pulls the handful of address components every other autocomplete binding below actually
	 * needs out of a Places result — the same shape whether the result came from a full-address
	 * search or a cities-only one (the latter just never has street_number/route/postal_code).
	 */
	function parseAddressComponents(place) {
		var out = { streetNumber: '', route: '', city: '', state: '', postalCode: '', country: '' };
		(place.address_components || []).forEach(function (component) {
			var types = component.types;
			if (types.indexOf('street_number') !== -1) {
				out.streetNumber = component.long_name;
			} else if (types.indexOf('route') !== -1) {
				out.route = component.long_name;
			} else if (types.indexOf('locality') !== -1) {
				out.city = component.long_name;
			} else if (types.indexOf('administrative_area_level_1') !== -1) {
				out.state = component.short_name;
			} else if (types.indexOf('postal_code') !== -1) {
				out.postalCode = component.long_name;
			} else if (types.indexOf('country') !== -1) {
				out.country = component.short_name;
			}
		});
		return out;
	}

	/**
	 * Full street-address search for the listing submission/edit forms' Location fieldset — a
	 * separate binding from bindLocationAutocomplete() above (which only ever needs lat/lng for
	 * the search-by-location form) since this one splits a selected place into the individual
	 * address_line1/city/region/postal_code/country fields those forms already have, leaving
	 * them all visible and still editable afterward rather than replacing them with one opaque
	 * "address" value. Geocoding still happens server-side on save exactly as it already did —
	 * this only saves the person typing, it doesn't feed lat/lng into the save pipeline directly.
	 */
	function bindAddressAutocomplete() {
		var input = document.querySelector('.cd-address-autocomplete-input');
		if (!input || input.dataset.cdBound || !window.google || !google.maps.places) {
			return;
		}
		input.dataset.cdBound = '1';

		var autocomplete = new google.maps.places.Autocomplete(input, {
			types: ['address'],
			componentRestrictions: { country: 'us' },
		});
		autocomplete.addListener('place_changed', function () {
			var place = autocomplete.getPlace();
			if (!place.address_components) {
				return;
			}
			var parsed = parseAddressComponents(place);
			var form = input.closest('form');
			if (!form) {
				return;
			}

			var line1Field = form.querySelector('.cd-address-line1-input');
			var cityField = form.querySelector('.cd-city-input');
			var regionField = form.querySelector('.cd-region-input');
			var postalField = form.querySelector('.cd-postal-input');
			var countryField = form.querySelector('.cd-country-input');

			if (line1Field) {
				line1Field.value = (parsed.streetNumber + ' ' + parsed.route).trim();
			}
			if (cityField) {
				cityField.value = parsed.city;
			}
			if (regionField) {
				regionField.value = parsed.state;
			}
			if (postalField) {
				postalField.value = parsed.postalCode;
			}
			if (countryField) {
				countryField.value = parsed.country;
			}
		});
	}

	/**
	 * Cities-only search (no street address) shared by the two Settings bindings below — calls
	 * back with just {city, state} and clears the search box, leaving what happens with that
	 * selection up to the caller.
	 */
	function bindCityOnlyAutocomplete(input, onSelect) {
		if (!input || input.dataset.cdBound || !window.google || !google.maps.places) {
			return;
		}
		input.dataset.cdBound = '1';

		var autocomplete = new google.maps.places.Autocomplete(input, {
			types: ['(cities)'],
			componentRestrictions: { country: 'us' },
		});
		autocomplete.addListener('place_changed', function () {
			var place = autocomplete.getPlace();
			if (!place.address_components) {
				return;
			}
			var parsed = parseAddressComponents(place);
			if (!parsed.city || !parsed.state) {
				return;
			}
			onSelect(parsed.city, parsed.state);
			input.value = '';
		});
	}

	function bindPrimaryCitySearch() {
		var input = document.getElementById('cd_primary_city_search');
		if (!input) {
			return;
		}
		bindCityOnlyAutocomplete(input, function (city, state) {
			var cityField = document.getElementById('cd_primary_city');
			var stateField = document.getElementById('cd_primary_state');
			if (cityField) {
				cityField.value = city;
			}
			if (stateField) {
				stateField.value = state;
			}
		});
	}

	/**
	 * The "Additional Accepted Cities" field is really a plain textarea (one "City, ST" per
	 * line) server-side — CD_Admin_Settings::sanitize_additional_cities() only ever reads that
	 * format, unchanged by this. This layers a search-driven add/remove list on top of it: the
	 * textarea itself is hidden and kept in sync as the real thing submitted, while the visible
	 * list is just this function's own rendering of its current value. If Maps never loads (no
	 * API key, network failure), the textarea is simply never hidden and stays exactly as
	 * editable as it always was — this only enhances, never replaces, that fallback.
	 */
	function bindAdditionalCitiesSearch() {
		var input  = document.getElementById('cd_additional_cities_search');
		var list   = document.getElementById('cd_additional_cities_list');
		var hidden = document.getElementById('cd_additional_cities');
		if (!input || !list || !hidden || input.dataset.cdBound || !window.google || !google.maps.places) {
			return;
		}

		hidden.hidden = true;

		function currentEntries() {
			return hidden.value.split('\n').map(function (line) { return line.trim(); }).filter(Boolean);
		}

		function render() {
			list.innerHTML = '';
			currentEntries().forEach(function (entry, index) {
				var row = document.createElement('li');
				row.className = 'cd-additional-city-row';

				var label = document.createElement('span');
				label.textContent = entry;
				row.appendChild(label);

				var removeBtn = document.createElement('button');
				removeBtn.type = 'button';
				removeBtn.className = 'button-link';
				removeBtn.textContent = 'Remove';
				removeBtn.addEventListener('click', function () {
					var entries = currentEntries();
					entries.splice(index, 1);
					hidden.value = entries.join('\n');
					render();
				});
				row.appendChild(removeBtn);

				list.appendChild(row);
			});
		}

		bindCityOnlyAutocomplete(input, function (city, state) {
			var entry = city + ', ' + state;
			var entries = currentEntries();
			if (entries.indexOf(entry) === -1) {
				entries.push(entry);
				hidden.value = entries.join('\n');
				render();
			}
		});

		render();
	}

	function bindUseMyLocation() {
		var button = document.querySelector('.cd-use-location');
		if (!button || !navigator.geolocation) {
			return;
		}

		button.addEventListener('click', function () {
			navigator.geolocation.getCurrentPosition(function (position) {
				var form = button.closest('form');
				form.querySelector('.cd-lat-input').value = position.coords.latitude;
				form.querySelector('.cd-lng-input').value = position.coords.longitude;
				form.submit();
			});
		});
	}

	/**
	 * Grid/List toggle for the search-results page (content-listings.php) — a plain CSS class
	 * swap on the same .cd-listing-grid markup, no query/backend change, since both views render
	 * the exact same server-supplied items. Remembered in localStorage per this app's existing
	 * "browser storage for lightweight per-viewer convenience" convention; degrades to always-grid
	 * if localStorage throws (private browsing, blocked site data) rather than erroring.
	 */
	function bindViewToggle() {
		var toggle = document.querySelector('.cd-view-toggle');
		var target = document.querySelector('[data-cd-view-target]');
		if (!toggle || !target) {
			return;
		}

		var STORAGE_KEY = 'cd_listing_view';

		function applyView(view) {
			target.classList.toggle('cd-view-list', view === 'list');
			var buttons = toggle.querySelectorAll('.cd-view-toggle-btn');
			for (var i = 0; i < buttons.length; i++) {
				var isActive = buttons[i].getAttribute('data-cd-view') === view;
				buttons[i].classList.toggle('active', isActive);
				buttons[i].setAttribute('aria-pressed', isActive ? 'true' : 'false');
			}
		}

		var savedView = 'grid';
		try {
			savedView = window.localStorage.getItem(STORAGE_KEY) || 'grid';
		} catch (e) {
			// Private browsing / blocked site data — just stays on the default grid view.
		}
		applyView(savedView);

		toggle.addEventListener('click', function (e) {
			var button = e.target.closest('.cd-view-toggle-btn');
			if (!button) {
				return;
			}
			var view = button.getAttribute('data-cd-view');
			applyView(view);
			try {
				window.localStorage.setItem(STORAGE_KEY, view);
			} catch (e) {
				// Nothing to persist if storage isn't available — the toggle still works this visit.
			}
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		bindLocationAutocomplete();
		bindAddressAutocomplete();
		bindPrimaryCitySearch();
		bindAdditionalCitiesSearch();
		bindUseMyLocation();
		bindViewToggle();
	});
})();

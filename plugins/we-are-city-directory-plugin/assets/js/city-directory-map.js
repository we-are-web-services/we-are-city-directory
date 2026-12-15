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

		// The add/edit listing form's "Set Address on Map" pin (city-directory-listing-form.js).
		if (typeof window.cdInitPinMaps === 'function') {
			window.cdInitPinMaps();
		}

		// Every listings map on the page (Phase 46: the Listings display's map and any number of
		// Map blocks). With lazy loading on, each is drawn when it first comes near the screen.
		var mapEls = Array.prototype.slice.call(document.querySelectorAll('.cd-map[data-listings]'));
		var lazy = window.cdSettings && cdSettings.lazyMaps && 'IntersectionObserver' in window;
		if (!lazy) {
			mapEls.forEach(initListingsMap);
			return;
		}
		var observer = new IntersectionObserver(function (entries) {
			entries.forEach(function (entry) {
				if (entry.isIntersecting) {
					observer.unobserve(entry.target);
					initListingsMap(entry.target);
				}
			});
		}, { rootMargin: '300px' });
		mapEls.forEach(function (el) {
			observer.observe(el);
		});
	};

	/** A marker's icon: its category's image, else a pin in the category's color, else the site default. */
	function markerIcon(item) {
		var look = item.marker || (item.category ? categoryLook(item.category) : null);
		if (look && look.image) {
			return { url: look.image, scaledSize: new google.maps.Size(32, 32), anchor: new google.maps.Point(16, 16) };
		}
		var pin = iconPin(item, look);
		if (pin) {
			return pin;
		}
		if (look && look.color) {
			return {
				path: 'M12 0C7.03 0 3 4.03 3 9c0 6.75 9 15 9 15s9-8.25 9-15c0-4.97-4.03-9-9-9zm0 12.5A3.5 3.5 0 1 1 12 5.5a3.5 3.5 0 0 1 0 7z',
				fillColor: look.color,
				fillOpacity: 1,
				strokeColor: '#ffffff',
				strokeWeight: 1.5,
				scale: 1.4,
				anchor: new google.maps.Point(12, 24),
			};
		}
		if (window.cdSettings && cdSettings.defaultMarker) {
			return { url: cdSettings.defaultMarker, scaledSize: new google.maps.Size(32, 32) };
		}
		return undefined;
	}

	function categoryLook(category) {
		if (category.image) {
			return { image: category.image };
		}
		var look = {};
		if (category.color) {
			look.color = category.color;
		}
		if (category.icon) {
			look.icon = category.icon;
		}
		return look.color || look.icon ? look : null;
	}

	/**
	 * Settings > Map Pins (Phase 110), with the icon pin style: the owner's teardrop in the type's color (or the
	 * category's own color) with the category's solid icon in the white circle; a category with no icon of its own
	 * uses its type's default icon. Returns nothing (so the older looks apply) when the style is off or a piece is missing.
	 */
	function iconPin(item, look) {
		var s = window.cdSettings;
		if (!s || s.pinStyle !== 'icon' || !window.cdPins || !s.pinTypes) {
			return null;
		}
		var type = s.pinTypes[item.post_type] || null;
		var color = (look && look.color) || (type && type.color);
		var glyphs = s.pinGlyphs || {};
		var name = cdPins.nameFromClass(look && look.icon);
		var glyph = (name && glyphs[name]) || (type && glyphs[type.icon]) || null;
		if (!color || !glyph) {
			return null;
		}
		return { url: cdPins.url(color, glyph), scaledSize: new google.maps.Size(38, 56), anchor: new google.maps.Point(19, 56) };
	}

	/** The marker pop-up, built as DOM nodes so a listing's title can never inject markup. */
	function infoContent(item) {
		var wrap = document.createElement('div');
		wrap.className = 'cd-map-infowindow';
		if (item.thumbnail) {
			var img = document.createElement('img');
			img.src = item.thumbnail;
			img.alt = '';
			wrap.appendChild(img);
		}
		var link = document.createElement('a');
		link.href = item.permalink;
		link.textContent = item.title;
		wrap.appendChild(link);
		if (item.address) {
			var address = document.createElement('p');
			address.textContent = item.address;
			wrap.appendChild(address);
		}
		// Fields set to show in the map pop-up (Phase 50), as plain text.
		(item.popup_fields || []).forEach(function (line) {
			var p = document.createElement('p');
			p.textContent = line;
			wrap.appendChild(p);
		});
		return wrap;
	}

	function initListingsMap(mapEl) {
		if (mapEl.cdMap || typeof google === 'undefined' || !google.maps) {
			return mapEl.cdMap || null;
		}
		var options = {};
		try {
			options = JSON.parse(mapEl.getAttribute('data-cd-map-options') || '{}') || {};
		} catch (e) {
			options = {};
		}

		var listings = parseListings(mapEl).filter(function (item) {
			return item.lat && item.lng;
		});

		// With no pins of its own, the map opens on the middle of the site's listings (the town), and only
		// falls back to the whole continental US when the site has no pins anywhere (Phase 97).
		var home = window.cdSettings && cdSettings.defaultCenter && cdSettings.defaultCenter.lat ? cdSettings.defaultCenter : null;
		var center = listings.length
			? { lat: listings[0].lat, lng: listings[0].lng }
			: home
				? { lat: parseFloat(home.lat), lng: parseFloat(home.lng) }
				: { lat: 39.8283, lng: -98.5795 }; // continental US fallback

		var mapOptions = {
			center: center,
			zoom: options.zoom || (listings.length > 1 ? 11 : listings.length === 1 ? 14 : home ? 12 : 4),
			scrollwheel: options.scrollwheel !== false,
			gestureHandling: options.scrollwheel === false ? 'cooperative' : 'auto',
			// Google's newer default hides + and - behind a "camera controls" button; show the plain buttons (Phase 124).
			zoomControl: true,
			cameraControl: false,
		};
		// Settings > Map Look (Phase 108): Google's JSON style, when one is chosen.
		if (window.cdSettings && Array.isArray(cdSettings.mapStyles) && cdSettings.mapStyles.length) {
			mapOptions.styles = cdSettings.mapStyles;
		}
		var map = new google.maps.Map(mapEl, mapOptions);

		var infoWindow = new google.maps.InfoWindow();
		var entries = listings.map(function (item) {
			var marker = new google.maps.Marker({
				position: { lat: item.lat, lng: item.lng },
				title: item.title,
				icon: markerIcon(item),
			});
			marker.addListener('click', function () {
				infoWindow.setContent(infoContent(item));
				infoWindow.open(map, marker);
			});
			return { item: item, marker: marker };
		});

		// Falls back to plain individual markers (this function's old, pre-clustering behavior)
		// if the clustering library never loaded — a CDN hiccup/ad-blocker shouldn't take the
		// whole map down, same defensive-no-op convention this file already uses for Maps/Places.
		var clusterer = null;
		if (options.cluster !== false && window.markerClusterer) {
			clusterer = new markerClusterer.MarkerClusterer({
				map: map,
				markers: [],
				algorithm: new markerClusterer.SuperClusterAlgorithm({ radius: (window.cdSettings && cdSettings.clusterRadius) || 60 }),
				renderer: { render: renderCluster },
			});
		}

		var state = { map: map, entries: entries, clusterer: clusterer, infoWindow: infoWindow, fitZoom: !options.zoom };
		mapEl.cdMap = state;
		bindMapFilters(mapEl, state);
		showEntries(state, entries);
		return state;
	}

	function showEntries(state, visible) {
		var markers = visible.map(function (e) {
			return e.marker;
		});
		if (state.clusterer) {
			state.clusterer.clearMarkers();
			state.clusterer.addMarkers(markers);
		}
		state.entries.forEach(function (e) {
			if (!state.clusterer) {
				e.marker.setMap(visible.indexOf(e) !== -1 ? state.map : null);
			}
		});
		if (state.fitZoom && markers.length > 1) {
			var bounds = new google.maps.LatLngBounds();
			markers.forEach(function (m) {
				bounds.extend(m.getPosition());
			});
			state.map.fitBounds(bounds);
		}
	}

	/** The Map block's type switches and category filter, applied without reloading the page. */
	function bindMapFilters(mapEl, state) {
		var block = mapEl.closest('[data-cd-map-block]');
		if (!block) {
			return;
		}
		var typeBoxes = Array.prototype.slice.call(block.querySelectorAll('[data-cd-map-type]'));
		var categorySelect = block.querySelector('[data-cd-map-category]');
		if (!typeBoxes.length && !categorySelect) {
			return;
		}
		function apply() {
			var types = typeBoxes.filter(function (b) {
				return b.checked;
			}).map(function (b) {
				return b.value;
			});
			var category = categorySelect ? categorySelect.value : '';
			state.infoWindow.close();
			showEntries(state, state.entries.filter(function (e) {
				var typeOk = !typeBoxes.length || types.indexOf(e.item.post_type) !== -1;
				var catOk = !category || (e.item.cats && Object.prototype.hasOwnProperty.call(e.item.cats, category));
				return typeOk && catOk;
			}));
		}
		typeBoxes.forEach(function (b) {
			b.addEventListener('change', apply);
		});
		if (categorySelect) {
			categorySelect.addEventListener('change', apply);
		}
	}

	/**
	 * "Show on map" on a card (Phase 46): the map in the same listings display (or the first map
	 * on the page), drawn now if lazy loading hadn't reached it yet, centered on that listing
	 * with its pop-up open.
	 */
	document.addEventListener('click', function (e) {
		var button = e.target.closest && e.target.closest('[data-cd-show-on-map]');
		if (!button) {
			return;
		}
		e.preventDefault();
		var wrap = button.closest('[data-cd-listings]');
		var mapEl = (wrap && wrap.querySelector('.cd-map[data-listings]')) || document.querySelector('.cd-map[data-listings]');
		if (!mapEl) {
			return;
		}
		var state = initListingsMap(mapEl);
		if (!state) {
			return;
		}
		var id = parseInt(button.getAttribute('data-cd-show-on-map'), 10);
		var entry = state.entries.filter(function (x) {
			return x.item.id === id;
		})[0];
		if (!entry) {
			return;
		}
		mapEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
		state.map.panTo(entry.marker.getPosition());
		state.map.setZoom(Math.max(state.map.getZoom() || 0, 15));
		state.infoWindow.setContent(infoContent(entry.item));
		state.infoWindow.open(state.map, entry.marker);
	});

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

	/**
	 * True once the Maps script has loaded with the Places library — specifically the Places API
	 * (New) pieces this file uses (AutocompleteSuggestion / Place.fetchFields), not the legacy
	 * google.maps.places.Autocomplete widget, which Google closed to new projects in 2025.
	 */
	function placesAvailable() {
		return !!(window.google && google.maps && google.maps.places && google.maps.places.AutocompleteSuggestion);
	}

	/**
	 * One shared suggestion dropdown for every Places search box in this plugin, built on the
	 * programmatic Places API (New) — AutocompleteSuggestion.fetchAutocompleteSuggestions() for the
	 * suggestions, then placePrediction.toPlace().fetchFields() for the chosen one — rather than
	 * Google's drop-in PlaceAutocompleteElement, which replaces the <input> with its own widget.
	 * Keeping the plugin's own <input> means every form keeps its existing markup, field names,
	 * placeholder and theme styling unchanged; only the dropdown under it is new.
	 *
	 * A session token is reused across every keystroke of one search and renewed after each
	 * selection, which is how Google bills a whole type-and-pick as one session.
	 *
	 * @param {HTMLInputElement} input
	 * @param {Object}           request Extra fetchAutocompleteSuggestions() options
	 *                                   (includedPrimaryTypes, includedRegionCodes).
	 * @param {string[]}         fields  Place fields to fetch for the chosen suggestion.
	 * @param {Function}         onPlace Called with the fetched google.maps.places.Place.
	 */
	function attachPlacesAutocomplete(input, request, fields, onPlace) {
		if (!input || input.dataset.cdBound || !placesAvailable()) {
			return false;
		}
		input.dataset.cdBound = '1';
		injectAutocompleteStyles();

		var places = google.maps.places;
		var listId = 'cd-ac-list-' + Math.random().toString(36).slice(2, 9);
		var sessionToken = new places.AutocompleteSessionToken();
		var suggestions = [];
		var activeIndex = -1;
		var requestSeq = 0;
		var debounceTimer = null;

		// A sibling right after the input, absolutely positioned under it at render time (see
		// position()), rather than wrapping the input in a new element — wrapping would change how
		// a full-width or flex-laid-out search box sizes itself under some themes.
		var list = document.createElement('ul');
		list.className = 'cd-ac-list';
		list.id = listId;
		list.setAttribute('role', 'listbox');
		list.hidden = true;
		input.parentNode.insertBefore(list, input.nextSibling);

		input.setAttribute('autocomplete', 'off');
		input.setAttribute('role', 'combobox');
		input.setAttribute('aria-autocomplete', 'list');
		input.setAttribute('aria-controls', listId);
		input.setAttribute('aria-expanded', 'false');

		function close() {
			list.hidden = true;
			list.innerHTML = '';
			suggestions = [];
			activeIndex = -1;
			input.setAttribute('aria-expanded', 'false');
			input.removeAttribute('aria-activedescendant');
		}

		function highlight(index) {
			var items = list.querySelectorAll('.cd-ac-item');
			activeIndex = index;
			for (var i = 0; i < items.length; i++) {
				var on = i === index;
				items[i].classList.toggle('cd-ac-active', on);
				items[i].setAttribute('aria-selected', on ? 'true' : 'false');
			}
			if (index >= 0 && items[index]) {
				input.setAttribute('aria-activedescendant', items[index].id);
			} else {
				input.removeAttribute('aria-activedescendant');
			}
		}

		// The list and the input share the same offsetParent (the list is the input's sibling), so
		// the input's offset* values place the list directly beneath it.
		function position() {
			list.style.left = input.offsetLeft + 'px';
			list.style.top = (input.offsetTop + input.offsetHeight + 2) + 'px';
			list.style.width = input.offsetWidth + 'px';
		}

		function render() {
			list.innerHTML = '';
			if (!suggestions.length) {
				close();
				return;
			}
			suggestions.forEach(function (prediction, index) {
				var item = document.createElement('li');
				item.className = 'cd-ac-item';
				item.id = listId + '-' + index;
				item.setAttribute('role', 'option');
				item.textContent = prediction.text ? prediction.text.toString() : '';
				// mousedown, not click — fires before the input's blur closes the list.
				item.addEventListener('mousedown', function (e) {
					e.preventDefault();
					choose(index);
				});
				list.appendChild(item);
			});
			// Google's terms require attribution wherever Places suggestions are shown without a map.
			var credit = document.createElement('li');
			credit.className = 'cd-ac-credit';
			credit.setAttribute('aria-hidden', 'true');
			credit.textContent = 'Google Maps';
			list.appendChild(credit);

			position();
			list.hidden = false;
			input.setAttribute('aria-expanded', 'true');
			highlight(-1);
		}

		function fetchSuggestions() {
			var text = input.value.trim();
			if (text.length < 2) {
				close();
				return;
			}
			var seq = ++requestSeq;
			var options = { input: text, sessionToken: sessionToken };
			Object.keys(request || {}).forEach(function (key) {
				options[key] = request[key];
			});
			places.AutocompleteSuggestion.fetchAutocompleteSuggestions(options).then(function (response) {
				if (seq !== requestSeq) {
					return; // A newer keystroke's request already superseded this one.
				}
				suggestions = (response.suggestions || [])
					.map(function (suggestion) { return suggestion.placePrediction; })
					.filter(Boolean);
				render();
			}).catch(function () {
				close();
			});
		}

		function choose(index) {
			var prediction = suggestions[index];
			if (!prediction) {
				return;
			}
			input.value = prediction.text ? prediction.text.toString() : input.value;
			close();
			var place = prediction.toPlace();
			sessionToken = new places.AutocompleteSessionToken();
			place.fetchFields({ fields: fields }).then(function () {
				onPlace(place);
			}).catch(function () {
				// Leave whatever was typed in place; the forms still work without the lookup.
			});
		}

		input.addEventListener('input', function () {
			window.clearTimeout(debounceTimer);
			debounceTimer = window.setTimeout(fetchSuggestions, 200);
		});

		input.addEventListener('keydown', function (e) {
			if (list.hidden) {
				return;
			}
			var count = suggestions.length;
			if (e.key === 'ArrowDown') {
				e.preventDefault();
				highlight((activeIndex + 1) % count);
			} else if (e.key === 'ArrowUp') {
				e.preventDefault();
				highlight(activeIndex <= 0 ? count - 1 : activeIndex - 1);
			} else if (e.key === 'Enter' && activeIndex >= 0) {
				// Only swallow Enter when a suggestion is highlighted — otherwise it still
				// submits the form, same as before this dropdown existed.
				e.preventDefault();
				choose(activeIndex);
			} else if (e.key === 'Escape') {
				close();
			}
		});

		input.addEventListener('blur', function () {
			window.setTimeout(close, 150);
		});

		return true;
	}

	/**
	 * Self-contained so the dropdown looks right on the Settings page too, which loads neither of
	 * this plugin's stylesheets, and under any theme. Uses the plugin's brand color variable.
	 */
	function injectAutocompleteStyles() {
		if (document.getElementById('cd-ac-styles')) {
			return;
		}
		var style = document.createElement('style');
		style.id = 'cd-ac-styles';
		style.textContent =
			'.cd-ac-list{position:absolute;z-index:100000;box-sizing:border-box;margin:0;padding:4px 0;list-style:none;' +
			'background:#fff;color:#1d2327;border:1px solid #c3c4c7;border-radius:4px;box-shadow:0 4px 12px rgba(0,0,0,.15);min-width:240px;text-align:left;}' +
			'.cd-ac-item{margin:0;padding:8px 12px;cursor:pointer;font-size:14px;line-height:1.35;}' +
			'.cd-ac-item.cd-ac-active,.cd-ac-item:hover{background:var(--cd-primary-color,#185fa5);color:#fff;}' +
			'.cd-ac-credit{margin:0;padding:4px 12px 2px;font-size:11px;color:#646970;text-align:right;}';
		document.head.appendChild(style);
	}

	/**
	 * Places API (New) returns address parts as {longText, shortText, types}; pulls out the handful
	 * every binding below needs — the same shape whether the result came from a full-address
	 * search or a cities-only one (the latter just never has street number/route/postal code).
	 */
	function parseAddressComponents(place) {
		var out = { streetNumber: '', route: '', city: '', state: '', postalCode: '', country: '' };
		(place.addressComponents || []).forEach(function (component) {
			var types = component.types || [];
			if (types.indexOf('street_number') !== -1) {
				out.streetNumber = component.longText;
			} else if (types.indexOf('route') !== -1) {
				out.route = component.longText;
			} else if (types.indexOf('locality') !== -1) {
				out.city = component.longText;
			} else if (types.indexOf('administrative_area_level_1') !== -1) {
				out.state = component.shortText;
			} else if (types.indexOf('postal_code') !== -1) {
				out.postalCode = component.longText;
			} else if (types.indexOf('country') !== -1) {
				out.country = component.shortText;
			}
		});
		return out;
	}

	/**
	 * The search-by-location form: any place (city, address, ZIP), just to fill in lat/lng.
	 */
	function bindLocationAutocomplete() {
		var input = document.querySelector('.cd-location-input');
		attachPlacesAutocomplete(input, {}, ['location'], function (place) {
			if (!place.location) {
				return;
			}
			var form = input.closest('form');
			form.querySelector('.cd-lat-input').value = place.location.lat();
			form.querySelector('.cd-lng-input').value = place.location.lng();
		});
	}

	/**
	 * Full street-address search for the listing submission/edit forms' Location fieldset — a
	 * separate binding from bindLocationAutocomplete() above (which only ever needs lat/lng for
	 * the search-by-location form) since this one splits a selected place into the individual
	 * address_line1/city/region/postal_code/country fields those forms already have, leaving
	 * them all visible and still editable afterward rather than replacing them with one opaque
	 * "address" value. The place's coordinates go to the listing form's map pin and its
	 * Latitude/Longitude boxes, which are saved as-is (no server-side geocoding needed then).
	 */
	function bindAddressAutocomplete() {
		var input = document.querySelector('.cd-address-autocomplete-input');
		attachPlacesAutocomplete(
			input,
			{ includedPrimaryTypes: ['street_address', 'premise', 'subpremise', 'route'], includedRegionCodes: ['us'] },
			['addressComponents', 'location', 'displayName'],
			function (place) {
				var parsed = parseAddressComponents(place);
				var form = input.closest('form');
				if (!form) {
					return;
				}

				// Hands the chosen place's coordinates to the listing form's map pin, which fills
				// in Latitude/Longitude and moves the pin (city-directory-listing-form.js).
				if (place.location) {
					form.dispatchEvent(new CustomEvent('cd:place-picked', {
						detail: { lat: place.location.lat(), lng: place.location.lng() }
					}));
				}

				var line1Field = form.querySelector('.cd-address-line1-input');
				var cityField = form.querySelector('.cd-city-input');
				var regionField = form.querySelector('.cd-region-input');
				var postalField = form.querySelector('.cd-postal-input');
				var countryField = form.querySelector('.cd-country-input');

				if (line1Field) {
					// A named spot with no street number (a square, a park) falls back to its own name.
					line1Field.value = (parsed.streetNumber + ' ' + parsed.route).trim() || place.displayName || line1Field.value;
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
			}
		);
	}

	/**
	 * Cities-only search (no street address) shared by the two Settings bindings below — calls
	 * back with just {city, state}, leaving what happens with that selection up to the caller.
	 * Clears the search box afterward unless keepValue is set (the Primary City box is itself the
	 * saved field, so the chosen city stays in it).
	 */
	function bindCityOnlyAutocomplete(input, onSelect, keepValue) {
		return attachPlacesAutocomplete(
			input,
			{ includedPrimaryTypes: ['(cities)'], includedRegionCodes: ['us'] },
			['addressComponents'],
			function (place) {
				var parsed = parseAddressComponents(place);
				if (!parsed.city || !parsed.state) {
					return;
				}
				onSelect(parsed.city, parsed.state);
				if (!keepValue) {
					input.value = '';
				}
			}
		);
	}

	/**
	 * The Primary City box is both the saved field and its own search box: choosing a suggestion
	 * replaces the "Goliad, TX, USA" suggestion text with just "Goliad" and sets Primary State.
	 */
	function bindPrimaryCitySearch() {
		var input = document.getElementById('cd_primary_city');
		if (!input) {
			return;
		}
		bindCityOnlyAutocomplete(input, function (city, state) {
			input.value = city;
			var stateField = document.getElementById('cd_primary_state');
			if (stateField) {
				stateField.value = state;
			}
		}, true);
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
		if (!input || !list || !hidden || input.dataset.cdBound || !placesAvailable()) {
			return;
		}

		function currentEntries() {
			return hidden.value.split('\n').map(function (line) { return line.trim(); }).filter(Boolean);
		}

		function render() {
			list.innerHTML = '';
			currentEntries().forEach(function (entry, index) {
				var row = document.createElement('li');
				row.className = 'cd-city-chip';

				var label = document.createElement('span');
				label.textContent = entry;
				row.appendChild(label);

				var removeBtn = document.createElement('button');
				removeBtn.type = 'button';
				removeBtn.className = 'cd-city-chip-remove';
				removeBtn.textContent = '\u00d7';
				removeBtn.setAttribute('aria-label', 'Remove ' + entry);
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

		hidden.hidden = true;

		// Pressing Enter in this box must never submit the Settings form: a city only counts once
		// it has been picked from the suggestions, and a submit here would reload the page and
		// lose the cities that have not been saved yet.
		input.addEventListener('keydown', function (e) {
			if (e.key === 'Enter') {
				e.preventDefault();
			}
		});

		// Clicking anywhere in the box puts the cursor in the search field.
		var box = document.getElementById('cd_additional_cities_box');
		if (box) {
			box.addEventListener('click', function (e) {
				if (e.target === box || e.target === list) {
					input.focus();
				}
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
		if (!navigator.geolocation) {
			return;
		}
		// Every search form's button, since a page can hold more than one form.
		Array.prototype.forEach.call(document.querySelectorAll('.cd-use-location'), function (button) {
			button.addEventListener('click', function () {
				navigator.geolocation.getCurrentPosition(function (position) {
					var form = button.closest('form');
					form.querySelector('.cd-lat-input').value = position.coords.latitude;
					form.querySelector('.cd-lng-input').value = position.coords.longitude;
					form.submit();
				});
			});
		});
	}

	// The Grid/List buttons moved to city-directory-listings.js in Phase 45.

	document.addEventListener('DOMContentLoaded', function () {
		bindLocationAutocomplete();
		bindAddressAutocomplete();
		bindPrimaryCitySearch();
		bindAdditionalCitiesSearch();
		bindUseMyLocation();
		keepCitiesEditableIfMapsFails();
	});

	/**
	 * With a Maps key saved, the Additional Accepted Cities textarea is hidden by the server so it
	 * never flashes. If Maps then fails to load (blocked, offline, bad key), put the textarea back
	 * after a while so the cities can still be typed by hand.
	 */
	function keepCitiesEditableIfMapsFails() {
		var input  = document.getElementById('cd_additional_cities_search');
		var hidden = document.getElementById('cd_additional_cities');
		if (!input || !hidden || !hidden.hidden) {
			return;
		}
		window.setTimeout(function () {
			if (!input.dataset.cdBound) {
				hidden.hidden = false;
				var box = document.getElementById('cd_additional_cities_box');
				if (box) {
					box.style.display = 'none';
				}
			}
		}, 10000);
	}
})();

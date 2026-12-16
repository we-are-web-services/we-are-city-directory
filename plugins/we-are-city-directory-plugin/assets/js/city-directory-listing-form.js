/* global google, cdListingForm, jQuery */
/**
 * The add/edit listing form (front-end submission and edit forms, and the admin edit screen):
 *
 * 1. Package-dependent fields — rows marked data-cd-packages="1,3" only show while one of those
 *    packages is chosen; hidden rows' inputs are disabled so they're neither submitted nor
 *    required. The server applies the same rule (CD_Custom_Fields::for_package()).
 * 2. Images — checks each chosen image before upload (image type, landscape and minimum size for
 *    the featured image, how many additional images fit) and scales anything over 1920px down in
 *    the browser, so phone photos fit under the size limit. The server checks everything again.
 * 3. The category pickers — the Main category and More categories become searchable pickers (Choices.js);
 *    More categories show their picks as tags with an x, and the Main category is never also a tag.
 * 4. The map pin — "Set Address on Map" finds the typed address, the pin can be dragged, and
 *    Latitude/Longitude follow it (and move it when typed into).
 */
(function () {
	'use strict';

	var rules = (window.cdListingForm && window.cdListingForm.images) || {};
	var messages = rules.messages || {};
	var mapMessages = (window.cdListingForm && window.cdListingForm.map) || {};
	var catMessages = (window.cdListingForm && window.cdListingForm.categories) || {};

	// ── 3. Category pickers ───────────────────────────────────────────────────────────────

	function initCategoryPickers() {
		var main = document.querySelector('select.cd-category-primary');
		var more = document.querySelector('select.cd-category-more');
		if (!main || !more || main.dataset.cdReady) {
			return;
		}
		main.dataset.cdReady = '1';
		var mainPicker = null;
		var morePicker = null;
		// Every category the More list can offer (kept here so the Main category can be left out of it).
		var moreChoices = Array.prototype.map.call(more.options, function (o) {
			return { value: String(o.value), label: o.textContent };
		});
		var lockMain = null;
		if (typeof window.Choices === 'function') {
			var common = { allowHTML: false, shouldSort: false, itemSelectText: '', noResultsText: 'No category found', searchEnabled: true };
			mainPicker = new window.Choices(main, Object.assign({}, common, {
				searchPlaceholderValue: main.getAttribute('data-cd-search-placeholder') || ''
			}));
			morePicker = new window.Choices(more, Object.assign({}, common, {
				removeItemButton: true,
				placeholder: true,
				placeholderValue: more.getAttribute('data-cd-placeholder') || '',
				searchPlaceholderValue: more.getAttribute('data-cd-search-placeholder') || '',
				noChoicesText: 'No more categories to add'
			}));
			// The Main category is not also a tag: it is taken out of More (dropped if already added,
			// and left out of the list so it cannot be picked there).
			lockMain = function () {
				var value = String(mainPicker.getValue(true));
				var chosen = (morePicker.getValue(true) || []).map(String).filter(function (v) { return v !== value; });
				// Start the list from scratch: replacing alone would leave the old tags and options behind.
				morePicker.clearStore();
				morePicker.setChoices(
					moreChoices.filter(function (c) { return c.value !== value; }).map(function (c) {
						return { value: c.value, label: c.label, selected: chosen.indexOf(c.value) !== -1 };
					}),
					'value', 'label', true
				);
			};
		} else {
			// Plain selects: hide and clear the Main category's entry in More.
			lockMain = function () {
				Array.prototype.forEach.call(more.options, function (o) {
					var isMain = String(o.value) === String(main.value);
					o.disabled = isMain;
					o.hidden = isMain;
					if (isMain) {
						o.selected = false;
					}
				});
			};
		}
		main.addEventListener('change', lockMain);
		lockMain();
		var hooks = {
			add: function (id, label) {
				moreChoices.push({ value: String(id), label: label });
				lockMain();
			}
		};
		bindNewCategory(main, more, mainPicker, morePicker, hooks);
	}

	/**
	 * "+ Add a new category" (administrators only; the server renders it only for them and checks
	 * again): posts the name to admin-ajax, then adds the new category to both pickers and makes it
	 * the Main category. Works with the Choices pickers or with the plain selects.
	 */
	function bindNewCategory(main, more, mainPicker, morePicker, hooks) {
		var box = document.querySelector('.cd-new-category');
		if (!box || box.dataset.cdReady) {
			return;
		}
		box.dataset.cdReady = '1';
		var toggle = box.querySelector('.cd-new-category-toggle');
		var fields = box.querySelector('.cd-new-category-fields');
		var nameInput = box.querySelector('.cd-new-category-name');
		var parentSelect = box.querySelector('.cd-new-category-parent');
		var addButton = box.querySelector('.cd-new-category-add');
		var message = box.querySelector('.cd-new-category-message');

		function say(text, isError) {
			message.textContent = text || '';
			message.className = 'cd-new-category-message' + (isError ? ' is-error' : '');
		}

		toggle.addEventListener('click', function () {
			var open = fields.hidden;
			fields.hidden = !open;
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
			if (open) {
				nameInput.focus();
			}
		});

		function addChoice(select, picker, id, label, selectIt) {
			if (picker) {
				picker.setChoices([{ value: id, label: label, selected: !!selectIt }], 'value', 'label', false);
				if (selectIt) {
					picker.setChoiceByValue(id);
				}
				return;
			}
			var option = new Option(label, id, false, !!selectIt);
			select.add(option);
			if (selectIt) {
				select.value = id;
			}
		}

		function submit() {
			var name = nameInput.value.trim();
			if (!name) {
				say(catMessages.categoryName || 'Type a name for the category first.', true);
				return;
			}
			addButton.disabled = true;
			say('');
			var body = new URLSearchParams();
			body.set('action', 'cd_add_category');
			body.set('nonce', box.getAttribute('data-nonce'));
			body.set('post_type', box.getAttribute('data-post-type'));
			body.set('name', name);
			body.set('parent', parentSelect.value);
			fetch(box.getAttribute('data-ajax-url'), { method: 'POST', credentials: 'same-origin', body: body })
				.then(function (r) { return r.json(); })
				.then(function (res) {
					addButton.disabled = false;
					if (!res || !res.success) {
						say(res && res.data && res.data.message ? res.data.message : (catMessages.categoryFailed || 'The category could not be added.'), true);
						return;
					}
					var id = String(res.data.id);
					var known = main.querySelector('option[value="' + id + '"]');
					if (!known) {
						addChoice(main, mainPicker, id, res.data.label, false);
						if (hooks) {
							hooks.add(id, res.data.label);
						} else {
							addChoice(more, morePicker, id, res.data.label, false);
						}
					}
					if (mainPicker) {
						mainPicker.setChoiceByValue(id);
					} else {
						main.value = id;
					}
					main.dispatchEvent(new Event('change', { bubbles: true }));
					nameInput.value = '';
					say(res.data.created ? (catMessages.categoryAdded || 'Added and chosen as the Main category.') : (catMessages.categoryExists || 'That category already exists. It is chosen as the Main category.'), false);
				})
				.catch(function () {
					addButton.disabled = false;
					say(catMessages.categoryFailed || 'The category could not be added.', true);
				});
		}

		addButton.addEventListener('click', submit);
		nameInput.addEventListener('keydown', function (e) {
			if (e.key === 'Enter') {
				e.preventDefault();
				submit();
			}
		});
	}

	// ── 1. Package-dependent fields ───────────────────────────────────────────────────────

	function currentPackage() {
		var inputs = document.querySelectorAll('[data-cd-package-input]');
		for (var i = 0; i < inputs.length; i++) {
			if (inputs[i].type !== 'radio' || inputs[i].checked) {
				return String(inputs[i].value || '');
			}
		}
		return '';
	}

	function setControlsEnabled(container, enabled) {
		container.querySelectorAll('input, select, textarea, button').forEach(function (control) {
			if (!enabled) {
				if (!control.disabled) {
					control.dataset.cdPackageDisabled = '1';
					control.disabled = true;
				}
			} else if (control.dataset.cdPackageDisabled) {
				delete control.dataset.cdPackageDisabled;
				control.disabled = false;
			}
		});
	}

	function applyPackage() {
		if (!document.querySelector('[data-cd-package-input]')) {
			return; // No package choice on this form (the front-end edit form prints only its package's fields).
		}
		var pkg = currentPackage();
		document.querySelectorAll('[data-cd-packages]').forEach(function (el) {
			var allowed = el.getAttribute('data-cd-packages').split(',').filter(Boolean);
			var show = !pkg || pkg === '0' || allowed.indexOf(pkg) !== -1;
			if (el.classList.contains('cd-image-box')) {
				el.classList.toggle('cd-package-excluded', !show); // Admin sidebar box: keep the box, show a note.
			} else {
				el.hidden = !show;
			}
			setControlsEnabled(el, show);
		});
		// Additional Images: each package has its own number, so the upload box follows the
		// chosen package (data-cd-limits is a package ID => limit map).
		document.querySelectorAll('[data-cd-limits]').forEach(function (input) {
			var limits;
			try {
				limits = JSON.parse(input.getAttribute('data-cd-limits'));
			} catch (e) {
				return;
			}
			if (!pkg || pkg === '0' || typeof limits[pkg] === 'undefined') {
				return;
			}
			input.setAttribute('data-cd-max', String(limits[pkg]));
			var help = input.parentNode && input.parentNode.querySelector('.cd-field-help');
			if (help) {
				help.textContent = help.textContent.replace(/(\d+) of \d+ used/, '$1 of ' + limits[pkg] + ' used');
			}
		});
	}

	// ── 2. Images ─────────────────────────────────────────────────────────────────────────

	function loadImage(file) {
		return new Promise(function (resolve, reject) {
			var url = URL.createObjectURL(file);
			var img = new Image();
			img.onload = function () {
				resolve({ img: img, url: url, width: img.naturalWidth, height: img.naturalHeight });
			};
			img.onerror = function () {
				URL.revokeObjectURL(url);
				reject(new Error('decode'));
			};
			img.src = url;
		});
	}

	function toBlob(canvas, type, quality) {
		return new Promise(function (resolve) {
			canvas.toBlob(resolve, type, quality);
		});
	}

	/**
	 * Scales an image down to fit rules.maxDimension (and re-encodes it) when it's too big in
	 * either pixels or bytes. PNGs stay PNG for Image Upload fields (logos can be transparent);
	 * featured and additional images become JPEG, which is far smaller for photos.
	 */
	function shrink(file, loaded, role) {
		var maxDim = rules.maxDimension || 1920;
		var longest = Math.max(loaded.width, loaded.height);
		if (longest <= maxDim && file.size <= rules.maxBytes) {
			return Promise.resolve(file);
		}
		var scale = Math.min(1, maxDim / longest);
		var canvas = document.createElement('canvas');
		canvas.width = Math.round(loaded.width * scale);
		canvas.height = Math.round(loaded.height * scale);
		var ctx = canvas.getContext('2d');
		var keepPng = file.type === 'image/png' && role === 'image';
		var type = keepPng ? 'image/png' : (file.type === 'image/webp' ? 'image/webp' : 'image/jpeg');
		if (type === 'image/jpeg') {
			ctx.fillStyle = '#fff'; // Transparent areas become white rather than black.
			ctx.fillRect(0, 0, canvas.width, canvas.height);
		}
		ctx.drawImage(loaded.img, 0, 0, canvas.width, canvas.height);
		return toBlob(canvas, type, 0.85).then(function (blob) {
			if (blob && blob.size > rules.maxBytes && type !== 'image/png') {
				return toBlob(canvas, type, 0.7);
			}
			return blob;
		}).then(function (blob) {
			if (!blob) {
				return file;
			}
			var ext = type === 'image/png' ? '.png' : (type === 'image/webp' ? '.webp' : '.jpg');
			var name = file.name.replace(/\.[^.]+$/, '') + ext;
			return new File([blob], name, { type: type, lastModified: Date.now() });
		});
	}

	function messageEl(input) {
		var el = input.parentNode.querySelector('.cd-image-message');
		if (!el) {
			el = document.createElement('p');
			el.className = 'cd-image-message';
			el.setAttribute('role', 'status');
			input.insertAdjacentElement('afterend', el);
		}
		return el;
	}

	function previewEl(input) {
		var el = input.parentNode.querySelector('.cd-upload-preview');
		if (!el) {
			el = document.createElement('div');
			el.className = 'cd-upload-preview';
			messageEl(input).insertAdjacentElement('afterend', el);
		}
		return el;
	}

	function showMessage(input, text, isError) {
		var el = messageEl(input);
		el.textContent = text || '';
		el.hidden = !text;
		el.classList.toggle('cd-image-error', !!isError);
	}

	function setBusy(input, busy) {
		var form = input.form;
		if (!form) {
			return;
		}
		form.dataset.cdBusy = busy ? '1' : '';
		form.querySelectorAll('[type="submit"]').forEach(function (btn) {
			btn.disabled = busy;
		});
	}

	function remainingGallerySlots(input) {
		var max = parseInt(input.getAttribute('data-cd-max'), 10) || 0;
		var existing = parseInt(input.getAttribute('data-cd-existing'), 10) || 0;
		var scope = input.closest('.cd-form-input, .cd-image-box') || document;
		var removed = scope.querySelectorAll('input[name="cd_gallery_remove[]"]:checked').length;
		return Math.max(0, max - (existing - removed));
	}

	function reject(input, text) {
		input.value = '';
		previewEl(input).innerHTML = '';
		showMessage(input, text, true);
	}

	function handleImageInput(input) {
		var role = input.getAttribute('data-cd-image-role');
		var files = Array.prototype.slice.call(input.files || []);
		previewEl(input).innerHTML = '';
		showMessage(input, '');
		if (!files.length) {
			return;
		}

		if (role === 'gallery') {
			var room = remainingGallerySlots(input);
			if (files.length > room) {
				reject(input, (messages.tooMany || '').replace('%d', room));
				return;
			}
		}

		showMessage(input, messages.resizing);
		setBusy(input, true);

		var results = [];
		var chain = Promise.resolve();
		files.forEach(function (file) {
			chain = chain.then(function () {
				if (!/^image\/(jpeg|png|webp|gif)$/.test(file.type)) {
					throw new Error(messages.notImage);
				}
				return loadImage(file).then(function (loaded) {
					if (role === 'featured') {
						if (loaded.width <= loaded.height) {
							URL.revokeObjectURL(loaded.url);
							throw new Error(messages.portrait);
						}
						if (loaded.width < rules.minWidth || loaded.height < rules.minHeight) {
							URL.revokeObjectURL(loaded.url);
							throw new Error(messages.tooSmall);
						}
					}
					var shrunk = file.type === 'image/gif' ? Promise.resolve(file) : shrink(file, loaded, role);
					return shrunk.then(function (out) {
						if (out.size > rules.maxBytes) {
							URL.revokeObjectURL(loaded.url);
							throw new Error(messages.tooBig);
						}
						results.push({ file: out, url: loaded.url });
					});
				}, function (err) {
					if (err && err.message && err.message !== 'decode') {
						throw err;
					}
					throw new Error(messages.notImage);
				});
			});
		});

		chain.then(function () {
			if (window.DataTransfer) {
				try {
					var dt = new DataTransfer();
					results.forEach(function (r) { dt.items.add(r.file); });
					input.files = dt.files;
				} catch (e) {
					// Older browsers can't replace the chosen files; the originals upload and the server resizes them.
				}
			}
			var preview = previewEl(input);
			results.forEach(function (r) {
				var img = document.createElement('img');
				img.src = r.url;
				img.alt = '';
				preview.appendChild(img);
			});
			showMessage(input, '');
		}).catch(function (err) {
			results.forEach(function (r) { URL.revokeObjectURL(r.url); });
			reject(input, err && err.message ? err.message : messages.notImage);
		}).then(function () {
			setBusy(input, false);
		});
	}

	// ── 3. The map pin ────────────────────────────────────────────────────────────────────

	function formFor(el) {
		return el.closest('form') || document;
	}

	function setCoords(scope, lat, lng) {
		var latInput = scope.querySelector('.cd-lat-input');
		var lngInput = scope.querySelector('.cd-lng-input');
		if (latInput) {
			latInput.value = Number(lat).toFixed(7);
		}
		if (lngInput) {
			lngInput.value = Number(lng).toFixed(7);
		}
	}

	function pinMessage(scope, text) {
		var el = scope.querySelector('.cd-pin-map-message');
		if (el) {
			el.textContent = text || '';
			el.hidden = !text;
		}
	}

	function addressFrom(scope) {
		return ['.cd-address-line1-input', '.cd-city-input', '.cd-region-input', '.cd-postal-input', '.cd-country-input']
			.map(function (sel) {
				var input = scope.querySelector(sel);
				return input ? input.value.trim() : '';
			})
			.filter(Boolean)
			.join(', ');
	}

	/** Splits a Geocoder result's address_components into the address fields' values. */
	function parseGeocodeComponents(result) {
		var out = { streetNumber: '', route: '', city: '', state: '', postalCode: '', country: '' };
		(result.address_components || []).forEach(function (c) {
			var types = c.types || [];
			if (types.indexOf('street_number') !== -1) {
				out.streetNumber = c.long_name;
			} else if (types.indexOf('route') !== -1) {
				out.route = c.long_name;
			} else if (types.indexOf('locality') !== -1) {
				out.city = c.long_name;
			} else if (!out.city && (types.indexOf('postal_town') !== -1 || types.indexOf('sublocality') !== -1)) {
				out.city = c.long_name;
			} else if (types.indexOf('administrative_area_level_1') !== -1) {
				out.state = c.short_name;
			} else if (types.indexOf('postal_code') !== -1) {
				out.postalCode = c.long_name;
			} else if (types.indexOf('country') !== -1) {
				out.country = c.short_name;
			}
		});
		return out;
	}

	/** Fills the address boxes from the spot the pin was dropped on (Address Line 2 is left alone). */
	function fillAddressFromSpot(scope, position, geocoder) {
		if (!geocoder) {
			return;
		}
		geocoder.geocode({ location: position }, function (res, status) {
			if (status !== 'OK' || !res || !res[0]) {
				return;
			}
			var parsed = parseGeocodeComponents(res[0]);
			var set = function (sel, value) {
				var input = scope.querySelector(sel);
				if (input) {
					input.value = value;
				}
			};
			var street = (parsed.streetNumber + ' ' + parsed.route).trim();
			set('.cd-address-line1-input', street);
			set('.cd-city-input', parsed.city);
			set('.cd-region-input', parsed.state);
			set('.cd-postal-input', parsed.postalCode);
			set('.cd-country-input', parsed.country);
			pinMessage(scope, street ? '' : mapMessages.noStreet);
		});
	}

	function initPinMap(mapEl) {
		if (mapEl.dataset.cdReady) {
			return;
		}
		mapEl.dataset.cdReady = '1';

		var scope = formFor(mapEl);
		var lat = parseFloat(mapEl.getAttribute('data-lat'));
		var lng = parseFloat(mapEl.getAttribute('data-lng'));
		var hasPin = !isNaN(lat) && !isNaN(lng);
		var center = hasPin ? { lat: lat, lng: lng } : { lat: 39.5, lng: -98.35 };

		var formMapOptions = {
			center: center,
			zoom: hasPin ? 16 : 4,
			mapTypeControl: true,
			streetViewControl: false,
			zoomControl: true,
			cameraControl: false,
			gestureHandling: 'cooperative'
		};
		// Settings > Map Look (Phase 108): the same style as the site's other maps.
		if (window.cdSettings && Array.isArray(cdSettings.mapStyles) && cdSettings.mapStyles.length) {
			formMapOptions.styles = cdSettings.mapStyles;
		}
		var map = new google.maps.Map(mapEl, formMapOptions);
		// The pin is always on the map so it can be dragged to any spot (or the map clicked).
		var marker = new google.maps.Marker({ map: map, position: center, draggable: true, visible: true });
		var geocoder = google.maps.Geocoder ? new google.maps.Geocoder() : null;

		function placePin(position, zoom) {
			marker.setPosition(position);
			marker.setVisible(true);
			map.panTo(position);
			if (zoom) {
				map.setZoom(zoom);
			}
		}

		marker.addListener('dragend', function () {
			var pos = marker.getPosition();
			setCoords(scope, pos.lat(), pos.lng());
			pinMessage(scope, '');
			fillAddressFromSpot(scope, pos, geocoder);
		});

		map.addListener('click', function (e) {
			placePin(e.latLng);
			setCoords(scope, e.latLng.lat(), e.latLng.lng());
			pinMessage(scope, '');
			fillAddressFromSpot(scope, e.latLng, geocoder);
		});

		// Start on the directory's own city when there's no pin yet.
		var centerAddress = mapEl.getAttribute('data-center-address');
		if (!hasPin && centerAddress && geocoder) {
			geocoder.geocode({ address: centerAddress }, function (res, status) {
				if (status === 'OK' && res[0]) {
					map.setCenter(res[0].geometry.location);
					map.setZoom(12);
					marker.setPosition(res[0].geometry.location);
				}
			});
		}

		var button = scope.querySelector('.cd-set-on-map');
		if (button) {
			button.addEventListener('click', function () {
				var address = addressFrom(scope);
				if (!address || !geocoder) {
					pinMessage(scope, mapMessages.noAddress);
					return;
				}
				geocoder.geocode({ address: address }, function (res, status) {
					if (status === 'OK' && res[0]) {
						var loc = res[0].geometry.location;
						placePin(loc, 16);
						setCoords(scope, loc.lat(), loc.lng());
						pinMessage(scope, '');
					} else {
						// Drop the pin in the middle of the map so it can be dragged into place.
						placePin(map.getCenter());
						pinMessage(scope, mapMessages.notFound);
					}
				});
			});
		}

		scope.addEventListener('cd:place-picked', function (e) {
			placePin({ lat: e.detail.lat, lng: e.detail.lng }, 16);
			setCoords(scope, e.detail.lat, e.detail.lng);
			pinMessage(scope, '');
		});

		['.cd-lat-input', '.cd-lng-input'].forEach(function (sel) {
			var input = scope.querySelector(sel);
			if (!input) {
				return;
			}
			input.addEventListener('change', function () {
				var la = parseFloat(scope.querySelector('.cd-lat-input').value);
				var ln = parseFloat(scope.querySelector('.cd-lng-input').value);
				if (!isNaN(la) && !isNaN(ln) && Math.abs(la) <= 90 && Math.abs(ln) <= 180) {
					placePin({ lat: la, lng: ln }, 16);
				}
			});
		});
	}

	/** Called by the Maps script's load callback (cdInitMap in city-directory-map.js). */
	window.cdInitPinMaps = function () {
		if (!(window.google && google.maps && google.maps.Map)) {
			return;
		}
		document.querySelectorAll('.cd-pin-map').forEach(initPinMap);
	};

	// ── Show-if conditions (Phase 50) ─────────────────────────────────────────────────────

	/** The current value of a custom field's input(s), matching how the server reads it. */
	function fieldValue(key) {
		var inputs = document.querySelectorAll('[name="cd_field_' + key + '"], [name="cd_field_' + key + '[]"]');
		var values = [];
		inputs.forEach(function (input) {
			if (input.type === 'checkbox' || input.type === 'radio') {
				if (input.checked) {
					values.push(input.type === 'checkbox' && input.name.slice(-2) !== '[]' ? '1' : input.value);
				}
			} else if (input.value) {
				values.push(input.value);
			}
		});
		return values;
	}

	function conditionMet(row) {
		var values = fieldValue(row.getAttribute('data-cd-cond-field'));
		var joined = values.join(',').trim();
		var on = joined !== '' && joined !== '0';
		switch (row.getAttribute('data-cd-cond-rule')) {
			case 'not_checked':
				return !on;
			case 'equals':
				var want = (row.getAttribute('data-cd-cond-value') || '').toLowerCase();
				return values.some(function (v) { return v.toLowerCase() === want; });
			case 'not_empty':
				return joined !== '';
			default:
				return on;
		}
	}

	function applyConditions() {
		document.querySelectorAll('[data-cd-cond-field]').forEach(function (row) {
			var show = conditionMet(row);
			// A class rather than the hidden attribute, which the package rules above already use:
			// a row shows only when both its package and its condition allow it.
			row.classList.toggle('cd-cond-hidden', !show);
			// A hidden required input would block the browser from submitting the form.
			row.querySelectorAll('input, select, textarea').forEach(function (input) {
				if (!show && input.required) {
					input.required = false;
					input.setAttribute('data-cd-was-required', '1');
				} else if (show && input.hasAttribute('data-cd-was-required')) {
					input.required = true;
					input.removeAttribute('data-cd-was-required');
				}
			});
		});
	}

	// ── Wiring ────────────────────────────────────────────────────────────────────────────

	document.addEventListener('DOMContentLoaded', function () {
		initCategoryPickers();
		document.querySelectorAll('[data-cd-package-input]').forEach(function (input) {
			input.addEventListener('change', applyPackage);
		});
		applyPackage();

		if (document.querySelector('[data-cd-cond-field]')) {
			document.addEventListener('change', function (e) {
				if (e.target.name && e.target.name.indexOf('cd_field_') === 0) {
					applyConditions();
				}
			});
			document.addEventListener('input', function (e) {
				if (e.target.name && e.target.name.indexOf('cd_field_') === 0) {
					applyConditions();
				}
			});
			applyConditions();
		}

		document.querySelectorAll('input[type="file"][data-cd-image-role]').forEach(function (input) {
			input.addEventListener('change', function () {
				handleImageInput(input);
			});
		});

		document.querySelectorAll('form').forEach(function (form) {
			form.addEventListener('submit', function (e) {
				if (form.dataset.cdBusy) {
					e.preventDefault();
				}
			});
		});

		if (window.jQuery && jQuery.fn.sortable) {
			jQuery('.cd-gallery-sortable').sortable({ items: '> li', tolerance: 'pointer' });
		}

		window.cdInitPinMaps(); // In case the Maps script finished loading first.
	});
})();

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

		listings.forEach(function (item) {
			var position = { lat: item.lat, lng: item.lng };
			var marker = new google.maps.Marker({ position: position, map: map, title: item.title });

			marker.addListener('click', function () {
				infoWindow.setContent(
					'<div class="cd-map-infowindow"><a href="' + item.permalink + '">' + item.title + '</a></div>'
				);
				infoWindow.open(map, marker);
			});

			bounds.extend(position);
		});

		if (listings.length > 1) {
			map.fitBounds(bounds);
		}
	};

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

	document.addEventListener('DOMContentLoaded', function () {
		bindLocationAutocomplete();
		bindUseMyLocation();
	});
})();

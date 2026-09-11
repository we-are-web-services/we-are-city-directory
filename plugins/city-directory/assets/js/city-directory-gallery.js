/* global document */
(function () {
	'use strict';

	/**
	 * A lightweight click-to-enlarge lightbox for a listing's gallery (single-listing.php's
	 * [data-cd-gallery] block) — keeps the visitor on the page rather than navigating to the raw
	 * attachment URL a plain <a href> would otherwise open. One small standalone script, no
	 * jQuery/heavy library, same convention as city-directory-recaptcha.js.
	 */
	function bindGalleryLightbox() {
		var galleries = document.querySelectorAll('[data-cd-gallery]');
		if (!galleries.length) {
			return;
		}

		var overlay = document.createElement('div');
		overlay.className = 'cd-gallery-lightbox';
		overlay.hidden = true;
		overlay.innerHTML =
			'<button type="button" class="cd-gallery-lightbox-close" aria-label="Close">&times;</button>' +
			'<button type="button" class="cd-gallery-lightbox-prev" aria-label="Previous">&#8249;</button>' +
			'<img class="cd-gallery-lightbox-image" alt="" />' +
			'<button type="button" class="cd-gallery-lightbox-next" aria-label="Next">&#8250;</button>';
		document.body.appendChild(overlay);

		var image = overlay.querySelector('.cd-gallery-lightbox-image');
		var urls = [];
		var currentIndex = 0;

		function show(index) {
			if (!urls.length) {
				return;
			}
			currentIndex = (index + urls.length) % urls.length;
			image.src = urls[currentIndex];
		}

		function open(clickedUrls, startIndex) {
			urls = clickedUrls;
			overlay.hidden = false;
			show(startIndex);
		}

		function close() {
			overlay.hidden = true;
			image.src = '';
		}

		galleries.forEach(function (gallery) {
			var links = gallery.querySelectorAll('[data-cd-gallery-link]');
			var galleryUrls = Array.prototype.map.call(links, function (link) {
				return link.getAttribute('href');
			});

			links.forEach(function (link, index) {
				link.addEventListener('click', function (e) {
					e.preventDefault();
					open(galleryUrls, index);
				});
			});
		});

		overlay.querySelector('.cd-gallery-lightbox-close').addEventListener('click', close);
		overlay.querySelector('.cd-gallery-lightbox-prev').addEventListener('click', function () {
			show(currentIndex - 1);
		});
		overlay.querySelector('.cd-gallery-lightbox-next').addEventListener('click', function () {
			show(currentIndex + 1);
		});
		overlay.addEventListener('click', function (e) {
			if (e.target === overlay) {
				close(); // Clicking the dark backdrop itself (not the image/buttons) also closes.
			}
		});
		document.addEventListener('keydown', function (e) {
			if (overlay.hidden) {
				return;
			}
			if (e.key === 'Escape') {
				close();
			} else if (e.key === 'ArrowLeft') {
				show(currentIndex - 1);
			} else if (e.key === 'ArrowRight') {
				show(currentIndex + 1);
			}
		});
	}

	document.addEventListener('DOMContentLoaded', bindGalleryLightbox);
})();

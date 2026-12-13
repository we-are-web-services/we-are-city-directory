/**
 * Facebook box on a listing page: nothing is requested from Facebook until the visitor clicks.
 * Then the Page Plugin iframe is added in place of the button.
 */
( function () {
	'use strict';

	function init() {
		var boxes = document.querySelectorAll( '.cd-facebook-box' );
		Array.prototype.forEach.call( boxes, function ( box ) {
			var btn = box.querySelector( '.cd-facebook-box__load' );
			var src = box.getAttribute( 'data-src' ) || '';
			if ( ! btn || 0 !== src.indexOf( 'https://www.facebook.com/plugins/page.php' ) ) {
				return;
			}
			btn.addEventListener( 'click', function () {
				var frame = document.createElement( 'iframe' );
				frame.src = src;
				frame.title = 'Facebook';
				frame.loading = 'lazy';
				frame.width = '500';
				frame.height = box.getAttribute( 'data-height' ) || '600';
				frame.setAttribute( 'scrolling', 'no' );
				frame.setAttribute( 'frameborder', '0' );
				frame.setAttribute( 'allowfullscreen', 'true' );
				frame.setAttribute( 'allow', 'encrypted-media' );
				frame.className = 'cd-facebook-box__frame';
				var note = box.querySelector( '.cd-facebook-box__note' );
				btn.parentNode.replaceChild( frame, btn );
				if ( note ) {
					note.parentNode.removeChild( note );
				}
			} );
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();

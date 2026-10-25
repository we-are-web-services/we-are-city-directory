/**
 * Slides mode of the Featured Listing block (CD_Listing_Display::render_slides()). The server draws
 * every slide; this only adds the arrows, dots, swipe and automatic change. No automatic change
 * when the visitor prefers reduced motion; it pauses while the pointer or focus is inside.
 */
( function () {
	'use strict';

	function init( root ) {
		var slides = root.querySelectorAll( '.cd-slide' );
		var dots = root.querySelectorAll( '.cd-slides-dot' );
		if ( slides.length < 2 ) {
			return;
		}
		var current = 0;
		var timer = null;
		var delay = parseInt( root.getAttribute( 'data-cd-autoplay' ), 10 ) || 0;
		var reduced = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

		function show( index ) {
			current = ( index + slides.length ) % slides.length;
			for ( var i = 0; i < slides.length; i++ ) {
				var on = i === current;
				slides[ i ].classList.toggle( 'is-active', on );
				slides[ i ].setAttribute( 'aria-hidden', on ? 'false' : 'true' );
				if ( dots[ i ] ) {
					dots[ i ].classList.toggle( 'is-active', on );
					dots[ i ].setAttribute( 'aria-current', on ? 'true' : 'false' );
				}
			}
		}

		function stop() {
			if ( timer ) {
				window.clearInterval( timer );
				timer = null;
			}
		}

		function start() {
			stop();
			if ( delay > 0 && ! reduced ) {
				timer = window.setInterval( function () {
					show( current + 1 );
				}, delay );
			}
		}

		var prev = root.querySelector( '.cd-slides-prev' );
		var next = root.querySelector( '.cd-slides-next' );
		if ( prev ) {
			prev.addEventListener( 'click', function () { show( current - 1 ); start(); } );
		}
		if ( next ) {
			next.addEventListener( 'click', function () { show( current + 1 ); start(); } );
		}
		for ( var d = 0; d < dots.length; d++ ) {
			( function ( n ) {
				dots[ n ].addEventListener( 'click', function () { show( n ); start(); } );
			}( d ) );
		}

		var startX = null;
		root.addEventListener( 'touchstart', function ( e ) {
			startX = e.touches[ 0 ].clientX;
		}, { passive: true } );
		root.addEventListener( 'touchend', function ( e ) {
			if ( null === startX ) {
				return;
			}
			var dx = e.changedTouches[ 0 ].clientX - startX;
			startX = null;
			if ( Math.abs( dx ) > 40 ) {
				show( dx < 0 ? current + 1 : current - 1 );
				start();
			}
		}, { passive: true } );

		root.addEventListener( 'mouseenter', stop );
		root.addEventListener( 'mouseleave', start );
		root.addEventListener( 'focusin', stop );
		root.addEventListener( 'focusout', start );

		show( 0 );
		start();
	}

	function ready() {
		var all = document.querySelectorAll( '[data-cd-slides]' );
		for ( var i = 0; i < all.length; i++ ) {
			init( all[ i ] );
		}
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', ready );
	} else {
		ready();
	}
}() );

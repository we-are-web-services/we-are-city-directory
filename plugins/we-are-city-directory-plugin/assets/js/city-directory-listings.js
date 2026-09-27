/**
 * Listings displays (Phase 45): the visitor layout buttons and the carousel.
 *
 * Layout buttons: each listings display on the page has its own buttons and grid. The choice is
 * remembered in localStorage (this plugin's convention for small per-visitor conveniences) and
 * reapplied on the next page, when that display offers the same layout. It degrades to the
 * display's own starting layout if storage is blocked.
 *
 * Carousel: the row scrolls natively (swipe, trackpad, keyboard); this adds arrows, dots and an
 * optional autoplay that pauses on hover and focus, and never runs for visitors who prefer
 * reduced motion.
 */
( function () {
	'use strict';

	var STORAGE_KEY = 'cd_listing_view';

	function readSaved() {
		try {
			return window.localStorage.getItem( STORAGE_KEY );
		} catch ( e ) {
			return null;
		}
	}

	function save( view ) {
		try {
			window.localStorage.setItem( STORAGE_KEY, view );
		} catch ( e ) {
			// Private browsing / blocked site data: the choice just isn't remembered.
		}
	}

	function applyView( grid, buttons, view ) {
		var isList = 'list' === view;
		grid.classList.toggle( 'cd-view-list', isList );
		var match = /^grid(\d)$/.exec( view );
		if ( match ) {
			grid.classList.add( 'cd-layout-grid' );
			grid.style.setProperty( '--cd-cols', match[ 1 ] );
		}
		buttons.forEach( function ( button ) {
			var active = button.getAttribute( 'data-cd-view' ) === view;
			button.classList.toggle( 'active', active );
			button.setAttribute( 'aria-pressed', active ? 'true' : 'false' );
		} );
	}

	function bindLayoutButtons( wrap ) {
		var grid = wrap.querySelector( '[data-cd-view-target]' );
		var toggle = wrap.querySelector( '.cd-view-toggle' );
		if ( ! grid || ! toggle ) {
			return;
		}
		var buttons = Array.prototype.slice.call( toggle.querySelectorAll( '[data-cd-view]' ) );
		var choices = buttons.map( function ( b ) {
			return b.getAttribute( 'data-cd-view' );
		} );
		var saved = readSaved();
		var initial = grid.getAttribute( 'data-cd-initial-view' ) || choices[ 0 ];
		applyView( grid, buttons, saved && choices.indexOf( saved ) !== -1 ? saved : initial );

		toggle.addEventListener( 'click', function ( e ) {
			var button = e.target.closest( '[data-cd-view]' );
			if ( ! button ) {
				return;
			}
			var view = button.getAttribute( 'data-cd-view' );
			applyView( grid, buttons, view );
			save( view );
		} );
	}

	function bindCarousel( root ) {
		var track = root.querySelector( '[data-cd-carousel]' );
		if ( ! track ) {
			return;
		}
		var prev = root.querySelector( '[data-cd-carousel-prev]' );
		var next = root.querySelector( '[data-cd-carousel-next]' );
		var dotsWrap = root.querySelector( '[data-cd-carousel-dots]' );
		var reduceMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

		function step() {
			var first = track.firstElementChild;
			if ( ! first ) {
				return track.clientWidth;
			}
			var gap = parseFloat( getComputedStyle( track ).columnGap ) || 0;
			return first.getBoundingClientRect().width + gap;
		}

		function perView() {
			return Math.max( 1, Math.round( ( track.clientWidth + ( parseFloat( getComputedStyle( track ).columnGap ) || 0 ) ) / step() ) );
		}

		function pageCount() {
			return Math.max( 1, Math.ceil( track.children.length / perView() ) );
		}

		function currentPage() {
			return Math.round( track.scrollLeft / ( step() * perView() ) );
		}

		function atEnd() {
			return track.scrollLeft + track.clientWidth >= track.scrollWidth - 2;
		}

		function goToPage( page ) {
			track.scrollTo( { left: page * step() * perView(), behavior: reduceMotion ? 'auto' : 'smooth' } );
		}

		function buildDots() {
			if ( ! dotsWrap ) {
				return;
			}
			dotsWrap.innerHTML = '';
			var pages = pageCount();
			if ( pages < 2 ) {
				return;
			}
			for ( var i = 0; i < pages; i++ ) {
				var dot = document.createElement( 'button' );
				dot.type = 'button';
				dot.className = 'cd-carousel-dot';
				dot.setAttribute( 'aria-label', ( window.cdListingsI18n && window.cdListingsI18n.slide ? window.cdListingsI18n.slide : 'Slide %d' ).replace( '%d', String( i + 1 ) ) );
				dot.setAttribute( 'data-page', String( i ) );
				dotsWrap.appendChild( dot );
			}
		}

		function update() {
			if ( prev ) {
				prev.disabled = track.scrollLeft <= 2;
			}
			if ( next ) {
				next.disabled = atEnd();
			}
			if ( dotsWrap ) {
				var page = atEnd() ? pageCount() - 1 : currentPage();
				Array.prototype.forEach.call( dotsWrap.children, function ( dot, i ) {
					dot.setAttribute( 'aria-current', i === page ? 'true' : 'false' );
				} );
			}
		}

		if ( prev ) {
			prev.addEventListener( 'click', function () {
				track.scrollBy( { left: -step() * perView(), behavior: reduceMotion ? 'auto' : 'smooth' } );
			} );
		}
		if ( next ) {
			next.addEventListener( 'click', function () {
				track.scrollBy( { left: step() * perView(), behavior: reduceMotion ? 'auto' : 'smooth' } );
			} );
		}
		if ( dotsWrap ) {
			dotsWrap.addEventListener( 'click', function ( e ) {
				var dot = e.target.closest( '.cd-carousel-dot' );
				if ( dot ) {
					goToPage( parseInt( dot.getAttribute( 'data-page' ), 10 ) );
				}
			} );
		}

		var scrollTimer;
		track.addEventListener( 'scroll', function () {
			window.clearTimeout( scrollTimer );
			scrollTimer = window.setTimeout( update, 60 );
		} );
		window.addEventListener( 'resize', function () {
			buildDots();
			update();
		} );
		buildDots();
		update();

		var seconds = parseInt( track.getAttribute( 'data-cd-autoplay' ), 10 ) || 0;
		if ( seconds > 0 && ! reduceMotion ) {
			var paused = false;
			[ 'mouseenter', 'focusin', 'touchstart' ].forEach( function ( type ) {
				root.addEventListener( type, function () {
					paused = true;
				}, { passive: true } );
			} );
			[ 'mouseleave', 'focusout' ].forEach( function ( type ) {
				root.addEventListener( type, function () {
					paused = false;
				} );
			} );
			window.setInterval( function () {
				if ( paused || document.hidden ) {
					return;
				}
				if ( atEnd() ) {
					goToPage( 0 );
				} else {
					track.scrollBy( { left: step() * perView(), behavior: 'smooth' } );
				}
			}, seconds * 1000 );
		}
	}

	/**
	 * Recently Viewed (Phase 49): the visitor's own history, kept only in their browser. Each
	 * listing page adds itself (window.cdCurrentListing, printed by CD_Widgets); each Recently
	 * Viewed block asks the /recent route for those cards and appears only when there are some.
	 */
	var RECENT_KEY = 'cd_recently_viewed';

	function readRecent() {
		try {
			var list = JSON.parse( window.localStorage.getItem( RECENT_KEY ) || '[]' );
			return Array.isArray( list ) ? list : [];
		} catch ( e ) {
			return [];
		}
	}

	function recordView() {
		var current = window.cdCurrentListing;
		if ( ! current || ! current.id ) {
			return;
		}
		var list = readRecent().filter( function ( entry ) {
			return entry && entry.id !== current.id;
		} );
		list.unshift( { id: current.id, type: current.type } );
		try {
			window.localStorage.setItem( RECENT_KEY, JSON.stringify( list.slice( 0, 20 ) ) );
		} catch ( e ) {
			// Blocked storage: nothing is remembered.
		}
	}

	function loadRecent( section ) {
		var atts = {};
		try {
			atts = JSON.parse( section.getAttribute( 'data-cd-recent' ) || '{}' );
		} catch ( e ) {
			atts = {};
		}
		var current = window.cdCurrentListing ? window.cdCurrentListing.id : 0;
		var ids = readRecent().filter( function ( entry ) {
			return entry && entry.id !== current && ( ! atts.post_type || entry.type === atts.post_type );
		} ).map( function ( entry ) {
			return entry.id;
		} );
		var base = window.cdListingsI18n && window.cdListingsI18n.restBase;
		if ( ! ids.length || ! base || ! window.fetch ) {
			return;
		}
		// With plain permalinks the REST base is "…/?rest_route=/city-directory/v1/", which already
		// has a query string.
		var url = base + 'recent' + ( base.indexOf( '?' ) === -1 ? '?' : '&' ) + 'ids=' + encodeURIComponent( ids.join( ',' ) ) + '&atts=' + encodeURIComponent( JSON.stringify( atts ) );
		window.fetch( url, { credentials: 'same-origin' } ).then( function ( r ) {
			return r.ok ? r.json() : { html: '' };
		} ).then( function ( data ) {
			if ( ! data || ! data.html ) {
				return;
			}
			section.querySelector( '[data-cd-recent-items]' ).innerHTML = data.html;
			section.hidden = false;
			section.querySelectorAll( '.cd-carousel' ).forEach( bindCarousel );
		} ).catch( function () {} );
	}

	function init() {
		document.querySelectorAll( '[data-cd-listings]' ).forEach( bindLayoutButtons );
		document.querySelectorAll( '.cd-carousel' ).forEach( bindCarousel );
		document.querySelectorAll( '[data-cd-recent]' ).forEach( loadRecent );
		recordView();
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();

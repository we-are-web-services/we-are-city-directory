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
			// Nothing to scroll (fewer cards than fit in the row): hide the arrows and dots.
			var scrolls = track.scrollWidth > track.clientWidth + 2;
			if ( prev ) {
				prev.hidden = ! scrolls;
			}
			if ( next ) {
				next.hidden = ! scrolls;
			}
			if ( dotsWrap ) {
				dotsWrap.hidden = ! scrolls;
			}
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

	/**
	 * Favourites (Phase 62): the thumbs-up. Picks are kept only in this browser (localStorage), up to
	 * cdListingsI18n.favCap, oldest dropped first. Buttons print hidden and are shown only when the
	 * browser can really save. Each [cd_favourites] shell asks the /favourites route for the cards.
	 */
	var FAV_KEY = 'cd_favourites';
	var favOk = null;

	function favAvailable() {
		if ( null === favOk ) {
			try {
				window.localStorage.setItem( '__cd_test', '1' );
				window.localStorage.removeItem( '__cd_test' );
				favOk = true;
			} catch ( e ) {
				favOk = false;
			}
		}
		return favOk;
	}

	function readFavs() {
		try {
			var list = JSON.parse( window.localStorage.getItem( FAV_KEY ) || '[]' );
			return Array.isArray( list ) ? list.filter( function ( e ) {
				return e && e.id;
			} ) : [];
		} catch ( e ) {
			return [];
		}
	}

	function writeFavs( list ) {
		var cap = ( window.cdListingsI18n && window.cdListingsI18n.favCap ) || 100;
		try {
			window.localStorage.setItem( FAV_KEY, JSON.stringify( list.slice( -cap ) ) );
			return true;
		} catch ( e ) {
			return false;
		}
	}

	function favText( key, fallback ) {
		return ( window.cdListingsI18n && window.cdListingsI18n[ key ] ) || fallback;
	}

	function paintFavs( root ) {
		if ( ! favAvailable() ) {
			return;
		}
		var picked = {};
		readFavs().forEach( function ( e ) {
			picked[ e.id ] = true;
		} );
		( root || document ).querySelectorAll( '[data-cd-favourite]' ).forEach( function ( btn ) {
			var on = !! picked[ parseInt( btn.getAttribute( 'data-cd-favourite' ), 10 ) ];
			var label = on ? favText( 'favRemove', 'Remove from favourites' ) : favText( 'favAdd', 'Add to favourites' );
			btn.hidden = false;
			btn.classList.toggle( 'is-picked', on );
			btn.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			btn.setAttribute( 'aria-label', label );
			btn.setAttribute( 'title', label );
		} );
	}

	function toggleFav( btn ) {
		var id = parseInt( btn.getAttribute( 'data-cd-favourite' ), 10 );
		if ( ! id ) {
			return;
		}
		var list = readFavs();
		var had = list.some( function ( e ) {
			return e.id === id;
		} );
		list = list.filter( function ( e ) {
			return e.id !== id;
		} );
		if ( ! had ) {
			list.push( { id: id, type: btn.getAttribute( 'data-cd-type' ) || '' } );
		}
		if ( ! writeFavs( list ) ) {
			return;
		}
		paintFavs( document );
		// On the favourites list itself, an un-picked card goes away at once.
		if ( had ) {
			var card = btn.closest( '[data-cd-favourites] .cd-listing-card' );
			if ( card ) {
				var section = card.closest( '[data-cd-favourites]' );
				card.remove();
				if ( ! section.querySelector( '.cd-listing-card' ) ) {
					section.querySelector( '[data-cd-favourites-empty]' ).hidden = false;
				}
			}
		}
	}

	function loadFavourites( section ) {
		var atts = {};
		try {
			atts = JSON.parse( section.getAttribute( 'data-cd-favourites' ) || '{}' );
		} catch ( e ) {
			atts = {};
		}
		var items = section.querySelector( '[data-cd-favourites-items]' );
		var empty = section.querySelector( '[data-cd-favourites-empty]' );
		if ( ! favAvailable() ) {
			items.innerHTML = '';
			empty.textContent = favText( 'favBlocked', 'Your browser is blocking saved favourites, so they cannot be kept here.' );
			empty.hidden = false;
			return;
		}
		var ids = readFavs().reverse().map( function ( e ) {
			return e.id;
		} ); // Newest pick first.
		var base = window.cdListingsI18n && window.cdListingsI18n.restBase;
		if ( ! ids.length || ! base || ! window.fetch ) {
			items.innerHTML = '';
			empty.hidden = false;
			return;
		}
		var url = base + 'favourites' + ( base.indexOf( '?' ) === -1 ? '?' : '&' ) + 'ids=' + encodeURIComponent( ids.join( ',' ) ) + '&atts=' + encodeURIComponent( JSON.stringify( atts ) );
		window.fetch( url, { credentials: 'same-origin' } ).then( function ( r ) {
			return r.ok ? r.json() : null;
		} ).then( function ( data ) {
			if ( ! data ) {
				return;
			}
			// Forget picks for listings that no longer exist or are not published.
			var found = data.ids || [];
			var keep = readFavs().filter( function ( e ) {
				return found.indexOf( e.id ) !== -1;
			} );
			if ( keep.length !== readFavs().length ) {
				writeFavs( keep );
			}
			items.innerHTML = data.html || '';
			empty.hidden = !! data.html;
			items.querySelectorAll( '.cd-carousel' ).forEach( bindCarousel );
			paintFavs( items );
		} ).catch( function () {} );
	}

	function initFavourites() {
		document.addEventListener( 'click', function ( ev ) {
			var btn = ev.target.closest && ev.target.closest( '[data-cd-favourite]' );
			if ( ! btn ) {
				return;
			}
			ev.preventDefault();
			ev.stopPropagation();
			toggleFav( btn );
		} );
		paintFavs( document );
		document.querySelectorAll( '[data-cd-favourites]' ).forEach( loadFavourites );
		// Cards added later (a filtered or paged list) get painted too.
		if ( window.MutationObserver ) {
			new MutationObserver( function ( muts ) {
				var added = muts.some( function ( m ) {
					return m.addedNodes.length;
				} );
				if ( added ) {
					paintFavs( document );
				}
			} ).observe( document.body, { childList: true, subtree: true } );
		}
		// Another tab changed the picks.
		window.addEventListener( 'storage', function ( ev ) {
			if ( ev.key !== FAV_KEY ) {
				return;
			}
			paintFavs( document );
			document.querySelectorAll( '[data-cd-favourites]' ).forEach( loadFavourites );
		} );
	}

	/**
	 * Phone and email tiles on a listing page show only their name; the copy button beside one copies the
	 * value and shows it in the tile for a few seconds (so it can also just be read). Where the browser
	 * blocks copying, the value is still shown so it can be selected.
	 */
	function copyText( text ) {
		if ( navigator.clipboard && window.isSecureContext ) {
			return navigator.clipboard.writeText( text );
		}
		return new Promise( function ( resolve, reject ) {
			var area = document.createElement( 'textarea' );
			area.value = text;
			area.setAttribute( 'readonly', '' );
			area.style.position = 'fixed';
			area.style.opacity = '0';
			document.body.appendChild( area );
			area.select();
			var ok = false;
			try {
				ok = document.execCommand( 'copy' );
			} catch ( e ) {
				ok = false;
			}
			document.body.removeChild( area );
			ok ? resolve() : reject( new Error( 'copy failed' ) );
		} );
	}

	function showCopied( btn, value, ok ) {
		var tile = btn.closest( '.cd-info-tile' );
		var link = tile && tile.querySelector( '.cd-info-value a' );
		if ( ! link ) {
			return;
		}
		if ( ! link.hasAttribute( 'data-cd-name' ) ) {
			link.setAttribute( 'data-cd-name', link.textContent );
		}
		link.textContent = value;
		tile.classList.add( 'is-copied' );
		var live = document.getElementById( 'cd-copy-live' );
		if ( ! live ) {
			live = document.createElement( 'div' );
			live.id = 'cd-copy-live';
			live.className = 'screen-reader-text';
			live.setAttribute( 'role', 'status' );
			document.body.appendChild( live );
		}
		live.textContent = ( ok ? favText( 'copied', 'Copied' ) : favText( 'copyFailed', 'Could not copy automatically; it is shown so you can select it' ) ) + ': ' + value;
		window.clearTimeout( tile._cdCopyTimer );
		tile._cdCopyTimer = window.setTimeout( function () {
			link.textContent = link.getAttribute( 'data-cd-name' );
			tile.classList.remove( 'is-copied' );
		}, 5000 );
	}

	function initCopy() {
		document.addEventListener( 'click', function ( ev ) {
			var btn = ev.target.closest && ev.target.closest( '[data-cd-copy]' );
			if ( ! btn ) {
				return;
			}
			ev.preventDefault();
			var value = btn.getAttribute( 'data-cd-copy' );
			copyText( value ).then(
				function () {
					showCopied( btn, value, true );
				},
				function () {
					showCopied( btn, value, false );
				}
			);
		} );
	}

	function init() {
		initFavourites();
		initCopy();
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

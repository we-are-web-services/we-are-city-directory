/**
 * Bottom menu spacer (theme 1.1.0): measures the fixed bottom bar and stores its real height,
 * including the iPhone home-bar area, in --cd-bottom-nav-height, which style.css uses to keep
 * that much space free at the bottom of every page. Re-measures whenever the bar changes size
 * (labels wrapping, rotation, fonts loading). 0 when the bar isn't fixed (e.g. "phones only" on
 * a wide screen).
 */
( function () {
	var nav = document.getElementById( 'site-navigation' );
	if ( ! nav ) {
		return;
	}
	var root = document.documentElement;

	function measure() {
		var fixed = 'fixed' === window.getComputedStyle( nav ).position;
		root.style.setProperty( '--cd-bottom-nav-height', fixed ? Math.ceil( nav.getBoundingClientRect().height ) + 'px' : '0px' );
	}

	measure();
	if ( 'ResizeObserver' in window ) {
		new ResizeObserver( measure ).observe( nav );
	}
	window.addEventListener( 'resize', measure );
	window.addEventListener( 'load', measure );

	/*
	 * Sub-menu pop-ups (theme 1.1.0). In the bottom bar, a top-level item with sub-items opens
	 * them as a pop-up above the bar, centered on the screen (style.css). Tapping the item again,
	 * tapping anywhere else, pressing Escape or opening another item closes it. The item itself
	 * only opens and closes the pop-up, so make it a Custom Link with "#" as its URL.
	 */
	var topMenu = nav.querySelector( 'ul' );
	if ( ! topMenu ) {
		return;
	}
	var parents = Array.prototype.filter.call( topMenu.children, function ( li ) {
		return li.querySelector( ':scope > ul' ) && li.querySelector( ':scope > a' );
	} );

	function isBar() {
		return 'fixed' === window.getComputedStyle( nav ).position;
	}

	function closeAll( except ) {
		parents.forEach( function ( li ) {
			if ( li !== except ) {
				li.classList.remove( 'cd-open' );
				li.querySelector( ':scope > a' ).setAttribute( 'aria-expanded', 'false' );
			}
		} );
		document.body.classList.toggle( 'cd-bottom-nav-open', !! except );
	}

	parents.forEach( function ( li, i ) {
		var link = li.querySelector( ':scope > a' );
		var sub = li.querySelector( ':scope > ul' );
		sub.id = sub.id || 'cd-bottom-nav-sub-' + i;
		link.setAttribute( 'aria-haspopup', 'true' );
		link.setAttribute( 'aria-expanded', 'false' );
		link.setAttribute( 'aria-controls', sub.id );

		link.addEventListener( 'click', function ( e ) {
			if ( ! isBar() ) {
				return;
			}
			e.preventDefault();
			var opening = ! li.classList.contains( 'cd-open' );
			closeAll( opening ? li : null );
			li.classList.toggle( 'cd-open', opening );
			link.setAttribute( 'aria-expanded', opening ? 'true' : 'false' );
			// From the keyboard (no pointer), move into the pop-up.
			if ( opening && 0 === e.detail ) {
				var first = sub.querySelector( 'a' );
				if ( first ) {
					first.focus();
				}
			}
		} );
	} );

	document.addEventListener( 'click', function ( e ) {
		if ( ! nav.contains( e.target ) ) {
			closeAll( null );
		}
	} );

	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' !== e.key ) {
			return;
		}
		var open = parents.filter( function ( li ) {
			return li.classList.contains( 'cd-open' );
		} )[ 0 ];
		if ( open ) {
			closeAll( null );
			open.querySelector( ':scope > a' ).focus();
		}
	} );

	// Keyboard users tabbing out of an open pop-up close it.
	nav.addEventListener( 'focusout', function ( e ) {
		if ( e.relatedTarget && ! nav.contains( e.relatedTarget ) ) {
			closeAll( null );
		}
	} );

	window.addEventListener( 'resize', function () {
		if ( ! isBar() ) {
			closeAll( null );
		}
	} );
}() );

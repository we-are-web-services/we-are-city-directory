/* global cdFeatured */
/**
 * Featured Listing block (Phase 56): keeps the rotation right on pages served from a cache.
 *
 * The block records the time slot it was built in. When the page opens, this works out the
 * current slot from the same schedule; if they match (the usual case, and always on a site
 * without page caching) it does nothing at all. If the page is an older cached copy, it asks
 * the site once for the listing that's current now and swaps it in. It never changes while the
 * visitor is on the page.
 */
( function () {
	'use strict';

	function check( block ) {
		var len = parseInt( block.getAttribute( 'data-cd-slot-len' ), 10 );
		var shift = parseInt( block.getAttribute( 'data-cd-slot-shift' ), 10 ) || 0;
		var tz = parseInt( block.getAttribute( 'data-cd-tz' ), 10 ) || 0;
		var built = parseInt( block.getAttribute( 'data-cd-slot' ), 10 );
		if ( ! len || isNaN( built ) || ! window.fetch || ! window.cdFeatured ) {
			return;
		}
		var now = Math.floor( ( Date.now() / 1000 + tz - shift ) / len );
		if ( now === built ) {
			return; // Built in this slot: already showing the right listing.
		}
		// The slot is in the address, so the answer can be cached for everyone in the same slot.
		var url = cdFeatured.url + ( cdFeatured.url.indexOf( '?' ) === -1 ? '?' : '&' ) +
			'atts=' + encodeURIComponent( block.getAttribute( 'data-cd-featured' ) || '{}' ) + '&slot=' + now;
		fetch( url, { credentials: 'omit' } )
			.then( function ( r ) {
				return r.ok ? r.json() : null;
			} )
			.then( function ( data ) {
				if ( ! data ) {
					return;
				}
				var current = block.querySelector( '[data-cd-featured-id]' );
				if ( ! data.html ) {
					block.hidden = true; // Nothing qualifies any more.
					return;
				}
				if ( ! current || String( data.id ) !== current.getAttribute( 'data-cd-featured-id' ) ) {
					block.innerHTML = data.html;
				}
				block.setAttribute( 'data-cd-slot', String( data.slot ) );
			} )
			.catch( function () {} );
	}

	function init() {
		Array.prototype.forEach.call( document.querySelectorAll( '[data-cd-featured]' ), check );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );

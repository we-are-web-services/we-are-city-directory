/* Listings > Map Pins: the icon browser and the category icon fields (Phase 111). */
( function () {
	'use strict';
	var cfg = window.cdMapPinsAdmin;
	if ( ! cfg || ! window.cdPins ) { return; }

	var search = document.getElementById( 'cd-pin-browser-search' );
	var grid = document.getElementById( 'cd-pin-browser-grid' );
	var note = document.getElementById( 'cd-pin-browser-note' );
	var target = null; // the category input an icon click fills
	var terms = {}; // icon name -> search words, from Font Awesome's list
	var LIMIT = 120;
	var glyphs = {};

	function setNote( text ) { if ( note ) { note.textContent = text; } }

	function draw( input ) {
		var cell = input.closest( 'tr' ).querySelector( '.cd-pin-preview' );
		var name = input.value.trim().toLowerCase() || input.getAttribute( 'data-default' );
		input.closest( 'tr' ).classList.toggle( 'cd-pin-changed', input.value.trim().toLowerCase() !== input.getAttribute( 'data-orig' ) );
		if ( ! /^[a-z0-9]+(-[a-z0-9]+)*$/.test( name ) || cfg.icons.indexOf( name ) < 0 ) {
			cell.innerHTML = '<span class="description">?</span>';
			return;
		}
		glyph( name ).then( function ( g ) {
			cell.innerHTML = window.cdPins.svg( input.getAttribute( 'data-color' ), g );
		} );
	}

	function glyph( name ) {
		if ( glyphs[ name ] ) { return glyphs[ name ]; }
		glyphs[ name ] = fetch( cfg.svgBase + name + '.svg' ).then( function ( r ) { return r.text(); } ).then( function ( t ) {
			var vb = t.match( /viewBox="0 0 (\d+) (\d+)"/ );
			var d = t.match( /<path[^>]*\sd="([^"]+)"/ );
			return [ +vb[ 1 ], +vb[ 2 ], d[ 1 ] ];
		} );
		return glyphs[ name ];
	}

	function render() {
		var q = ( search.value || '' ).toLowerCase().trim();
		var hits = cfg.icons.filter( function ( n ) {
			return ! q || n.indexOf( q ) >= 0 || ( terms[ n ] || '' ).indexOf( q ) >= 0;
		} );
		var shown = hits.slice( 0, LIMIT );
		grid.innerHTML = '';
		shown.forEach( function ( n ) {
			var b = document.createElement( 'button' );
			b.type = 'button';
			b.className = 'cd-pin-icon';
			b.title = n;
			b.innerHTML = '<img loading="lazy" width="28" height="28" alt="" src="' + cfg.svgBase + n + '.svg"><span>' + n + '</span>';
			b.addEventListener( 'click', function () { choose( n ); } );
			grid.appendChild( b );
		} );
		setNote( hits.length ? ( hits.length > LIMIT ? 'Showing the first ' + LIMIT + ' of ' + hits.length + '. Type to narrow it down.' : hits.length + ' icons.' ) : 'No icons match that search.' );
	}

	function choose( name ) {
		if ( target ) {
			target.value = name;
			draw( target );
			setNote( name + ' chosen for ' + target.getAttribute( 'data-label' ) + '. Press Save when you are done.' );
		} else if ( navigator.clipboard ) {
			navigator.clipboard.writeText( name );
			setNote( name + ' copied. Click a category\'s icon box first to fill it in directly.' );
		}
	}

	fetch( cfg.termsUrl ).then( function ( r ) { return r.json(); } ).then( function ( list ) {
		list.forEach( function ( row ) { terms[ row[ 0 ] ] = ( row[ 2 ] || '' ).toLowerCase(); } );
		render();
	} ).catch( function () { /* names alone still work */ } );

	if ( search ) { search.addEventListener( 'input', render ); render(); }

	document.querySelectorAll( 'input.cd-pin-cat-icon' ).forEach( function ( input ) {
		input.addEventListener( 'focus', function () {
			target = input;
			document.querySelectorAll( '.cd-pin-target' ).forEach( function ( r ) { r.classList.remove( 'cd-pin-target' ); } );
			input.closest( 'tr' ).classList.add( 'cd-pin-target' );
			setNote( 'Click an icon above to use it for ' + input.getAttribute( 'data-label' ) + '.' );
		} );
		input.addEventListener( 'input', function () { draw( input ); } );
	} );
}() );

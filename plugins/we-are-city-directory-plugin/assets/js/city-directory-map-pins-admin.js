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
	var FI = /^fi:[a-z0-9]+(?:-[a-z0-9]+)*\/[a-z0-9]+(?:-[a-z0-9]+)*$/;
	var source = document.getElementById( 'cd-pin-browser-source' );
	var packSelect = document.getElementById( 'cd-pin-browser-pack' );
	var flat = []; // Flaticon icons: [ pack, slug, name ]
	var flatKnown = {}; // 'fi:pack/slug' -> true

	function setNote( text ) { if ( note ) { note.textContent = text; } }

	function draw( input ) {
		var cell = input.closest( 'tr' ).querySelector( '.cd-pin-preview' );
		var name = input.value.trim().toLowerCase() || input.getAttribute( 'data-default' );
		input.closest( 'tr' ).classList.toggle( 'cd-pin-changed', input.value.trim().toLowerCase() !== input.getAttribute( 'data-orig' ) );
		var isFlat = FI.test( name );
		if ( ! isFlat && ( ! /^[a-z0-9]+(-[a-z0-9]+)*$/.test( name ) || cfg.icons.indexOf( name ) < 0 ) ) {
			cell.innerHTML = '<span class="description">?</span>';
			return;
		}
		glyph( name ).then( function ( g ) {
			cell.innerHTML = g ? window.cdPins.svg( input.getAttribute( 'data-color' ), g ) : '<span class="description">?</span>';
		} );
	}

	function glyph( name ) {
		if ( glyphs[ name ] ) { return glyphs[ name ]; }
		if ( FI.test( name ) ) {
			glyphs[ name ] = fetch( cfg.flatBase + name.slice( 3 ) + '.svg' ).then( function ( r ) { return r.text(); } ).then( function ( t ) {
				return window.cdPins.glyphFromSvg( t );
			} );
			return glyphs[ name ];
		}
		glyphs[ name ] = fetch( cfg.svgBase + name + '.svg' ).then( function ( r ) { return r.text(); } ).then( function ( t ) {
			var vb = t.match( /viewBox="0 0 (\d+) (\d+)"/ );
			var d = t.match( /<path[^>]*\sd="([^"]+)"/ );
			return [ +vb[ 1 ], +vb[ 2 ], d[ 1 ] ];
		} );
		return glyphs[ name ];
	}

	function renderFlat() {
		var q = ( search.value || '' ).toLowerCase().trim();
		var pack = packSelect ? packSelect.value : '';
		var hits = flat.filter( function ( row ) {
			return ( ! pack || row[ 0 ] === pack ) && ( ! q || row[ 2 ].indexOf( q ) >= 0 || row[ 0 ].indexOf( q ) >= 0 );
		} );
		grid.innerHTML = '';
		hits.slice( 0, LIMIT ).forEach( function ( row ) {
			var name = 'fi:' + row[ 0 ] + '/' + row[ 1 ];
			var b = document.createElement( 'button' );
			b.type = 'button';
			b.className = 'cd-pin-icon';
			b.title = row[ 2 ] + ' (' + row[ 0 ].replace( /^\d+-/, '' ).replace( /-/g, ' ' ) + ')';
			var img = document.createElement( 'img' );
			img.loading = 'lazy';
			img.width = 28;
			img.height = 28;
			img.alt = '';
			img.src = cfg.flatBase + row[ 0 ] + '/' + row[ 1 ] + '.svg';
			var span = document.createElement( 'span' );
			span.textContent = row[ 2 ];
			b.appendChild( img );
			b.appendChild( span );
			b.addEventListener( 'click', function () { choose( name ); } );
			grid.appendChild( b );
		} );
		setNote( hits.length ? ( hits.length > LIMIT ? 'Showing the first ' + LIMIT + ' of ' + hits.length + '. Pick a pack or type to narrow it down.' : hits.length + ' icons.' ) : 'No icons match that search.' );
	}

	function render() {
		if ( source && source.value === 'flaticon' ) {
			if ( packSelect ) { packSelect.hidden = false; }
			renderFlat();
			return;
		}
		if ( packSelect ) { packSelect.hidden = true; }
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
	if ( source ) { source.addEventListener( 'change', render ); }
	if ( packSelect ) { packSelect.addEventListener( 'change', render ); }
	if ( cfg.flatUrl ) {
		fetch( cfg.flatUrl ).then( function ( r ) { return r.json(); } ).then( function ( idx ) {
			flat = idx.icons || [];
			flat.forEach( function ( row ) { flatKnown[ 'fi:' + row[ 0 ] + '/' + row[ 1 ] ] = true; } );
			if ( packSelect ) {
				( idx.packs || [] ).forEach( function ( p ) {
					var o = document.createElement( 'option' );
					o.value = p.id;
					o.textContent = p.title + ' (' + p.count + ')';
					packSelect.appendChild( o );
				} );
			}
			if ( source && source.value === 'flaticon' ) { render(); }
		} ).catch( function () { /* the Font Awesome set still works */ } );
	}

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

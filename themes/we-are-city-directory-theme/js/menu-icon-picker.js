/* global cdMenuIcons */
/**
 * Menu icon picker (theme 1.1.0, inc/menu-icon-picker.php), in Appearance → Menus and
 * Customizer → Menus. Each menu item's Icon row reads and writes the icon's classes in that
 * item's own CSS Classes box — a Dashicon ("dashicons-list-view") or a Font Awesome icon
 * ("fa-solid fa-mug-hot") — so both editors save it the normal way. One shared, searchable grid
 * (All / WordPress / Solid / Outline / Brands) serves every item; it's built the first time it
 * opens, loading Font Awesome's list once. Rows added later (new items, Customizer sections
 * opening) are picked up as they appear.
 */
( function () {
	'use strict';

	var DASH = /^dashicons-[a-z0-9-]+$/;
	var FA_STYLE = /^fa-(solid|regular|brands)$/;
	var FA_NAME = /^fa-[a-z0-9-]+$/;
	var LIMIT = 300;
	var data = window.cdMenuIcons || { dashicons: [], faUrl: '', i18n: {} };
	var t = function ( key, fallback ) {
		return ( data.i18n && data.i18n[ key ] ) || fallback;
	};
	var dialog, search, setsWrap, grid, empty, icons = null, activeSet = 'all', current = null, lastFocus = null;

	/** The CSS Classes input that belongs to this Icon row. */
	function classesInput( row ) {
		var item = row.closest( '.menu-item-settings, .menu-item-settings-container, .customize-control-nav_menu_item, li.menu-item' );
		return item ? item.querySelector( 'input.edit-menu-item-classes' ) : null;
	}

	/** The icon the classes name: "dashicons-…", "fa-solid fa-…", or ''. */
	function iconOf( input ) {
		var classes = input ? input.value.split( /\s+/ ).filter( Boolean ) : [];
		var dash = classes.filter( function ( c ) {
			return DASH.test( c );
		} )[ 0 ];
		if ( dash ) {
			return dash;
		}
		var style = classes.filter( function ( c ) {
			return FA_STYLE.test( c );
		} )[ 0 ];
		var name = classes.filter( function ( c ) {
			return FA_NAME.test( c ) && ! FA_STYLE.test( c );
		} )[ 0 ];
		return style && name ? style + ' ' + name : '';
	}

	function iconEl( cls ) {
		var el = document.createElement( DASH.test( cls ) ? 'span' : 'i' );
		el.className = ( DASH.test( cls ) ? 'dashicons ' : 'cd-fa ' ) + cls;
		el.setAttribute( 'aria-hidden', 'true' );
		return el;
	}

	function label( cls ) {
		return cls.replace( /^dashicons-|^fa-(solid|regular|brands) fa-/, '' ).replace( /-/g, ' ' );
	}

	function render( row ) {
		var icon = iconOf( classesInput( row ) );
		var preview = row.querySelector( '.cd-menu-icon-preview' );
		preview.className = 'cd-menu-icon-preview';
		preview.innerHTML = '';
		if ( icon ) {
			preview.appendChild( iconEl( icon ) );
		}
		row.querySelector( '.cd-menu-icon-name' ).textContent = icon ? label( icon ) : t( 'none', 'No icon' );
		row.querySelector( '.cd-menu-icon-remove' ).hidden = ! icon;
		row.classList.toggle( 'has-icon', !! icon );
	}

	function setIcon( row, icon ) {
		var input = classesInput( row );
		if ( ! input ) {
			return;
		}
		// Drop whatever icon classes were there (either kind), keep everything else.
		var classes = input.value.split( /\s+/ ).filter( function ( c ) {
			return c && ! DASH.test( c ) && ! FA_NAME.test( c );
		} );
		if ( icon ) {
			classes = classes.concat( icon.split( ' ' ) );
		}
		input.value = classes.join( ' ' );
		// Both editors listen for these: the Customizer marks the menu changed, and
		// Appearance → Menus warns about unsaved changes.
		input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		if ( window.jQuery ) {
			window.jQuery( input ).trigger( 'change' );
		}
		render( row );
	}

	function loadIcons() {
		var dash = ( data.dashicons || [] ).map( function ( cls ) {
			return { cls: cls, name: label( cls ), terms: '', set: 'dashicons' };
		} );
		if ( ! data.faUrl || ! window.fetch ) {
			return Promise.resolve( dash );
		}
		return fetch( data.faUrl, { credentials: 'same-origin' } )
			.then( function ( r ) {
				return r.ok ? r.json() : [];
			} )
			.catch( function () {
				return [];
			} )
			.then( function ( list ) {
				var styles = { s: 'solid', r: 'regular', b: 'brands' };
				var fa = [];
				list.forEach( function ( row ) {
					row[ 1 ].split( '' ).forEach( function ( letter ) {
						if ( styles[ letter ] ) {
							fa.push( { cls: 'fa-' + styles[ letter ] + ' fa-' + row[ 0 ], name: row[ 0 ].replace( /-/g, ' ' ), terms: ( row[ 2 ] || '' ).toLowerCase(), set: styles[ letter ] } );
						}
					} );
				} );
				return fa.concat( dash );
			} );
	}

	function renderGrid() {
		if ( ! icons ) {
			return;
		}
		var terms = search.value.toLowerCase().trim().split( /\s+/ ).filter( Boolean );
		var chosen = current ? iconOf( classesInput( current ) ) : '';
		var matches = icons.filter( function ( icon ) {
			if ( 'all' !== activeSet && icon.set !== activeSet ) {
				return false;
			}
			var hay = icon.name + ' ' + icon.terms;
			return terms.every( function ( term ) {
				return hay.indexOf( term ) !== -1;
			} );
		} );
		matches.sort( function ( a, b ) {
			return ( b.cls === chosen ) - ( a.cls === chosen );
		} );
		var frag = document.createDocumentFragment();
		matches.slice( 0, LIMIT ).forEach( function ( icon ) {
			var b = document.createElement( 'button' );
			b.type = 'button';
			b.className = 'cd-menu-icon-option' + ( icon.cls === chosen ? ' is-selected' : '' );
			b.setAttribute( 'role', 'option' );
			b.setAttribute( 'aria-selected', icon.cls === chosen ? 'true' : 'false' );
			b.setAttribute( 'data-icon', icon.cls );
			b.title = icon.name + ( 'dashicons' === icon.set ? '' : ' (' + t( icon.set, icon.set ) + ')' );
			b.setAttribute( 'aria-label', b.title );
			b.appendChild( iconEl( icon.cls ) );
			frag.appendChild( b );
		} );
		grid.innerHTML = '';
		grid.appendChild( frag );
		empty.hidden = matches.length > 0 && matches.length <= LIMIT;
		empty.textContent = matches.length ? t( 'more', 'Showing the first %d. Search to find more.' ).replace( '%d', LIMIT ) : t( 'noMatch', 'No icons match that search.' );
	}

	function openDialog( row ) {
		current = row;
		lastFocus = document.activeElement;
		search.value = '';
		dialog.hidden = false;
		search.focus();
		if ( icons ) {
			renderGrid();
			return;
		}
		grid.textContent = t( 'loading', 'Loading icons…' );
		loadIcons().then( function ( list ) {
			icons = list;
			renderGrid();
		} );
	}

	function closeDialog() {
		dialog.hidden = true;
		current = null;
		if ( lastFocus && lastFocus.focus ) {
			lastFocus.focus();
		}
	}

	function initRows( root ) {
		Array.prototype.forEach.call( ( root || document ).querySelectorAll( '[data-cd-menu-icon]:not(.is-ready)' ), function ( row ) {
			row.classList.add( 'is-ready' );
			render( row );
		} );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		dialog = document.querySelector( '[data-cd-menu-icon-dialog]' );
		if ( ! dialog ) {
			return;
		}
		document.body.appendChild( dialog ); // Above everything, in both screens.
		search = dialog.querySelector( '.cd-menu-icon-search' );
		setsWrap = dialog.querySelector( '.cd-menu-icon-sets' );
		grid = dialog.querySelector( '.cd-menu-icon-grid' );
		empty = dialog.querySelector( '.cd-menu-icon-empty' );

		[ [ 'all', t( 'all', 'All' ) ], [ 'dashicons', t( 'dashicons', 'WordPress' ) ], [ 'solid', t( 'solid', 'Solid' ) ], [ 'regular', t( 'regular', 'Outline' ) ], [ 'brands', t( 'brands', 'Brands' ) ] ].forEach( function ( set ) {
			var b = document.createElement( 'button' );
			b.type = 'button';
			b.className = 'button button-small cd-menu-icon-set' + ( set[ 0 ] === activeSet ? ' is-active' : '' );
			b.setAttribute( 'aria-pressed', set[ 0 ] === activeSet ? 'true' : 'false' );
			b.setAttribute( 'data-set', set[ 0 ] );
			b.textContent = set[ 1 ];
			setsWrap.appendChild( b );
		} );
		setsWrap.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( '.cd-menu-icon-set' );
			if ( ! b ) {
				return;
			}
			activeSet = b.getAttribute( 'data-set' );
			Array.prototype.forEach.call( setsWrap.children, function ( x ) {
				x.classList.toggle( 'is-active', x === b );
				x.setAttribute( 'aria-pressed', x === b ? 'true' : 'false' );
			} );
			renderGrid();
		} );

		initRows( document );
		new MutationObserver( function () {
			initRows( document );
		} ).observe( document.body, { childList: true, subtree: true } );

		document.addEventListener( 'click', function ( e ) {
			var choose = e.target.closest( '.cd-menu-icon-choose' );
			var remove = e.target.closest( '.cd-menu-icon-remove' );
			if ( choose ) {
				e.preventDefault();
				openDialog( choose.closest( '[data-cd-menu-icon]' ) );
			} else if ( remove ) {
				e.preventDefault();
				setIcon( remove.closest( '[data-cd-menu-icon]' ), '' );
			}
		} );

		// Typing in the CSS Classes box by hand keeps the preview in step.
		document.addEventListener( 'input', function ( e ) {
			if ( e.target.matches && e.target.matches( 'input.edit-menu-item-classes' ) ) {
				var item = e.target.closest( '.menu-item-settings, .customize-control-nav_menu_item, li.menu-item' );
				var row = item && item.querySelector( '[data-cd-menu-icon]' );
				if ( row ) {
					render( row );
				}
			}
		} );

		grid.addEventListener( 'click', function ( e ) {
			var option = e.target.closest( '.cd-menu-icon-option' );
			if ( option && current ) {
				setIcon( current, option.getAttribute( 'data-icon' ) );
				closeDialog();
			}
		} );

		search.addEventListener( 'input', renderGrid );
		search.addEventListener( 'keydown', function ( e ) {
			if ( 'Enter' === e.key ) {
				e.preventDefault(); // Would otherwise submit the whole menu form.
				var first = grid.querySelector( '.cd-menu-icon-option' );
				if ( first ) {
					first.click();
				}
			}
		} );

		dialog.querySelector( '.cd-menu-icon-close' ).addEventListener( 'click', closeDialog );
		dialog.addEventListener( 'click', function ( e ) {
			if ( e.target === dialog ) {
				closeDialog();
			}
		} );
		document.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && ! dialog.hidden ) {
				e.stopPropagation();
				closeDialog();
			}
		}, true );
	} );
}() );

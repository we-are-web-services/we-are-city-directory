/**
 * Menu icon picker (theme 1.1.0, inc/menu-icon-picker.php), in Appearance → Menus and
 * Customizer → Menus. Each menu item's Icon row reads and writes the dashicons-… class in that
 * item's own CSS Classes box, so both editors save it the normal way. One shared, searchable
 * grid serves every item. Rows added later (new items, Customizer sections opening) are picked
 * up as they appear.
 */
( function () {
	'use strict';

	var ICON = /^dashicons-[a-z0-9-]+$/;
	var dialog, search, grid, options, empty, current = null, lastFocus = null;

	/** The CSS Classes input that belongs to this Icon row. */
	function classesInput( row ) {
		var item = row.closest( '.menu-item-settings, .menu-item-settings-container, .customize-control-nav_menu_item, li.menu-item' );
		return item ? item.querySelector( 'input.edit-menu-item-classes' ) : null;
	}

	function iconOf( input ) {
		return ( input && input.value.split( /\s+/ ).filter( function ( c ) {
			return ICON.test( c );
		} )[ 0 ] ) || '';
	}

	function render( row ) {
		var icon = iconOf( classesInput( row ) );
		row.querySelector( '.cd-menu-icon-preview' ).className = 'cd-menu-icon-preview dashicons ' + ( icon || '' );
		row.querySelector( '.cd-menu-icon-name' ).textContent = icon ? icon.slice( 10 ).replace( /-/g, ' ' ) : ( window.cdMenuIcons && cdMenuIcons.none ) || 'No icon';
		row.querySelector( '.cd-menu-icon-remove' ).hidden = ! icon;
		row.classList.toggle( 'has-icon', !! icon );
	}

	function setIcon( row, icon ) {
		var input = classesInput( row );
		if ( ! input ) {
			return;
		}
		var classes = input.value.split( /\s+/ ).filter( function ( c ) {
			return c && ! ICON.test( c );
		} );
		if ( icon ) {
			classes.push( icon );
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

	function openDialog( row ) {
		current = row;
		lastFocus = document.activeElement;
		var icon = iconOf( classesInput( row ) );
		options.forEach( function ( o ) {
			var on = o.getAttribute( 'data-icon' ) === icon;
			o.classList.toggle( 'is-selected', on );
			o.setAttribute( 'aria-selected', on ? 'true' : 'false' );
			o.hidden = false;
		} );
		search.value = '';
		empty.hidden = true;
		dialog.hidden = false;
		search.focus();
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
		grid = dialog.querySelector( '.cd-menu-icon-grid' );
		empty = dialog.querySelector( '.cd-menu-icon-empty' );
		options = Array.prototype.slice.call( grid.querySelectorAll( '.cd-menu-icon-option' ) );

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
				var row = current;
				setIcon( row, option.getAttribute( 'data-icon' ) );
				closeDialog();
			}
		} );

		search.addEventListener( 'input', function () {
			var terms = search.value.toLowerCase().trim().split( /\s+/ ).filter( Boolean );
			var shown = 0;
			options.forEach( function ( o ) {
				var name = o.getAttribute( 'data-icon' ).slice( 10 ).replace( /-/g, ' ' );
				var match = terms.every( function ( t ) {
					return name.indexOf( t ) !== -1;
				} );
				o.hidden = ! match;
				shown += match ? 1 : 0;
			} );
			empty.hidden = shown > 0;
		} );

		search.addEventListener( 'keydown', function ( e ) {
			if ( 'Enter' === e.key ) {
				e.preventDefault(); // Would otherwise submit the whole menu form.
				var first = options.filter( function ( o ) {
					return ! o.hidden;
				} )[ 0 ];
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

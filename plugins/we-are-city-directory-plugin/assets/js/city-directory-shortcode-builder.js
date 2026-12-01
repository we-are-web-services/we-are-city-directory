/* global cdShortcodeBuilder */
(function () {
	'use strict';

	var registry = cdShortcodeBuilder.registry;
	var fieldsByType = cdShortcodeBuilder.fieldsByType;
	var sources = cdShortcodeBuilder.sources || {};

	/**
	 * Options for a listings-display setting whose choices come from a named list (see
	 * CD_Listing_Display::sources()); categories, tags and sort options depend on the type picked.
	 */
	function sourceOptions( source, postType ) {
		var type = postType || sources.defaultPostType;
		switch ( source ) {
			case 'post_types':
				return sources.post_types || [];
			case 'sort':
				return ( sources.sort || {} )[ type ] || [];
			case 'categories':
				return ( sources.categories || {} )[ type ] || [];
			case 'categories_all':
				return sources.categories_all || [];
			case 'categories_typed':
				return sources.categories_typed || [];
			case 'tags':
				return ( sources.tags || {} )[ type ] || [];
			case 'badges':
				return sources.badges || [];
			case 'layouts':
				return sources.layouts || [];
		}
		return [];
	}

	function fillSelect( select, options ) {
		var current = select.value;
		select.innerHTML = '';
		select.appendChild( el( 'option', { value: '' } ) );
		options.forEach( function ( opt ) {
			var o = el( 'option', { value: opt.value } );
			o.appendChild( text( opt.label ) );
			select.appendChild( o );
		} );
		select.value = current;
	}

	/** Term names can arrive HTML-encoded ("Arts &amp; Culture"); show them as text. */
	function decodeLabel( str ) {
		var box = document.createElement( 'textarea' );
		box.innerHTML = String( str );
		return box.value;
	}

	// Lists of categories, tags and custom post types are always a search box with the picks shown as
	// tags (Choices.js, the same picker as the category fields on the Add a listing page), however
	// short they are today. Small fixed sets (badges, layouts) stay as checkboxes.
	var SEARCH_SOURCES = [ 'categories', 'categories_all', 'categories_typed', 'tags', 'post_types' ];

	function usesSearchBox( field ) {
		return SEARCH_SOURCES.indexOf( field.source ) !== -1;
	}

	/** A checklist whose picked values live comma-separated in a hidden input (the control). */
	function fillChecklist( box, hidden, options, searchBox ) {
		var picked = hidden.value ? hidden.value.split( ',' ) : [];
		if ( box.cdChoices ) {
			box.cdChoices.destroy();
			box.cdChoices = null;
		}
		box.innerHTML = '';
		// Drop picks that aren't in the new list (e.g. after changing type).
		picked = picked.filter( function ( v ) {
			return options.some( function ( o ) {
				return o.value === v;
			} );
		} );
		hidden.value = picked.join( ',' );

		if ( searchBox && 'function' === typeof window.Choices ) {
			var select = el( 'select', { multiple: 'multiple' } );
			options.forEach( function ( opt ) {
				var o = el( 'option', { value: opt.value } );
				if ( picked.indexOf( opt.value ) !== -1 ) {
					o.selected = true;
				}
				o.appendChild( text( decodeLabel( opt.label ) ) );
				select.appendChild( o );
			} );
			box.className += ' cd-sb-checklist-choices';
			box.appendChild( select );
			box.cdChoices = new window.Choices( select, {
				removeItemButton: true,
				searchEnabled: true,
				shouldSort: false,
				allowHTML: false,
				itemSelectText: '',
				placeholder: true,
				placeholderValue: 'Type to search',
				searchPlaceholderValue: 'Type to search',
				noResultsText: 'No match found',
				noChoicesText: 'Nothing more to add',
			} );
			select.addEventListener( 'change', function () {
				var values = [];
				Array.prototype.forEach.call( select.selectedOptions, function ( o ) {
					values.push( o.value );
				} );
				hidden.value = values.join( ',' );
				hidden.dispatchEvent( new Event( 'change' ) );
			} );
			return;
		}

		options.forEach( function ( opt ) {
			var label = el( 'label', { class: 'cd-sb-check' } );
			var input = el( 'input', { type: 'checkbox', value: opt.value } );
			input.checked = picked.indexOf( opt.value ) !== -1;
			input.addEventListener( 'change', function () {
				var values = [];
				box.querySelectorAll( 'input:checked' ).forEach( function ( c ) {
					values.push( c.value );
				} );
				hidden.value = values.join( ',' );
				hidden.dispatchEvent( new Event( 'change' ) );
			} );
			label.appendChild( input );
			label.appendChild( text( ' ' + decodeLabel( opt.label ) ) );
			box.appendChild( label );
		} );
		if ( ! options.length ) {
			box.appendChild( text( '—' ) );
		}
	}

	function el( tag, attrs, children ) {
		var e = document.createElement( tag );
		attrs = attrs || {};
		Object.keys( attrs ).forEach( function ( k ) {
			e.setAttribute( k, attrs[ k ] );
		} );
		( children || [] ).forEach( function ( c ) { e.appendChild( c ); } );
		return e;
	}

	function text( str ) {
		return document.createTextNode( str );
	}

	function buildFieldControl( field, container ) {
		var wrap = el( 'div', { class: 'cd-sb-field' } );
		var label = el( 'label' );
		label.appendChild( text( field.label ) );
		wrap.appendChild( label );

		var control;
		if ( 'multicheck' === field.type ) {
			control = el( 'input', { type: 'hidden', 'data-key': field.key } );
			var box = el( 'div', { class: 'cd-sb-checklist' } );
			control.cdChecklist = box;
			fillChecklist( box, control, field.options || sourceOptions( field.source, '' ), usesSearchBox( field ) );
			wrap.appendChild( box );
		} else if ( 'toggle' === field.type ) {
			control = el( 'select', { 'data-key': field.key } );
			fillSelect( control, [ { value: 'yes', label: cdShortcodeBuilder.yes || 'Yes' }, { value: 'no', label: cdShortcodeBuilder.no || 'No' } ] );
		} else if ( 'select' === field.type ) {
			control = el( 'select', { 'data-key': field.key } );
			fillSelect( control, field.options || sourceOptions( field.source, '' ) );
		} else if ( 'field_key' === field.type ) {
			control = el( 'select', { 'data-key': field.key } );
			var placeholder = el( 'option', { value: '' } );
			placeholder.appendChild( text( 'Pick a custom post type above first' ) );
			control.appendChild( placeholder );
		} else if ( 'number' === field.type ) {
			control = el( 'input', { type: 'number', min: '0', 'data-key': field.key } );
		} else {
			control = el( 'input', { type: 'text', 'data-key': field.key } );
		}
		wrap.appendChild( control );
		if ( field.help ) {
			var help = el( 'p', { class: 'description' } );
			help.appendChild( text( field.help ) );
			wrap.appendChild( help );
		}
		container.appendChild( wrap );
		return control;
	}

	function populateFieldKeyOptions( select, postType ) {
		select.innerHTML = '';
		select.appendChild( el( 'option', { value: '' } ) );
		( fieldsByType[ postType ] || [] ).forEach( function ( f ) {
			var o = el( 'option', { value: f.key } );
			o.appendChild( text( f.label ) );
			select.appendChild( o );
		} );
	}

	function buildShortcode( tag, values ) {
		var attrs = '';
		Object.keys( values ).forEach( function ( key ) {
			var v = values[ key ];
			if ( v ) {
				attrs += ' ' + key + '="' + String( v ).replace( /"/g, '&quot;' ) + '"';
			}
		} );
		return '[' + tag + attrs + ']';
	}

	function insertIntoEditor( editorId, shortcode ) {
		if ( window.tinymce ) {
			var editor = window.tinymce.get( editorId );
			if ( editor && ! editor.isHidden() ) {
				editor.execCommand( 'mceInsertContent', false, shortcode );
				return;
			}
		}
		var textarea = document.getElementById( editorId );
		if ( textarea ) {
			var start = textarea.selectionStart || 0;
			var end = textarea.selectionEnd || 0;
			textarea.value = textarea.value.substring( 0, start ) + shortcode + textarea.value.substring( end );
			textarea.focus();
			textarea.selectionStart = textarea.selectionEnd = start + shortcode.length;
		}
	}

	// Who opened the pop-up: a classic editor's id, or (block editor) a function to hand the text to.
	var insertTarget = { editorId: 'content', handler: null };
	var returnFocus = null;

	function openModal( target, opener ) {
		var modal = document.getElementById( 'cd-shortcode-builder-modal' );
		if ( ! modal ) {
			return;
		}
		insertTarget = { editorId: target.editorId || 'content', handler: target.handler || null };
		returnFocus = opener || document.activeElement;
		modal.hidden = false;
		var first = modal.querySelector( '.cd-sb-shortcode-select' );
		if ( first ) {
			first.focus();
		}
	}

	function closeModal() {
		var modal = document.getElementById( 'cd-shortcode-builder-modal' );
		if ( ! modal || modal.hidden ) {
			return;
		}
		modal.hidden = true;
		if ( returnFocus && returnFocus.focus && document.contains( returnFocus ) ) {
			returnFocus.focus();
		}
		returnFocus = null;
	}

	// For the block editor's menu item (city-directory-shortcode-builder-editor.js).
	window.cdShortcodeBuilderOpen = openModal;

	function initBuilder( container ) {
		var mode = container.getAttribute( 'data-mode' ); // 'insert' or 'copy'

		var select = el( 'select', { class: 'cd-sb-shortcode-select' } );
		var placeholder = el( 'option', { value: '' } );
		placeholder.appendChild( text( '— Choose a shortcode —' ) );
		select.appendChild( placeholder );
		Object.keys( registry ).forEach( function ( tag ) {
			var o = el( 'option', { value: tag } );
			o.appendChild( text( registry[ tag ].label ) );
			select.appendChild( o );
		} );

		var fieldsWrap = el( 'div', { class: 'cd-sb-fields' } );
		var outputRow = el( 'p', { class: 'cd-sb-output-row' } );
		var output = el( 'input', { type: 'text', class: 'cd-sb-output', readonly: 'readonly', placeholder: '[shortcode]' } );
		var actionBtn = el( 'button', { type: 'button', class: 'button button-primary cd-sb-action' } );
		actionBtn.appendChild( text( 'insert' === mode ? ( cdShortcodeBuilder.insert || 'Insert' ) : ( cdShortcodeBuilder.copy || 'Copy to Clipboard' ) ) );
		var status = el( 'span', { class: 'cd-sb-status', role: 'status', 'aria-live': 'polite' } );
		var statusTimer = null;

		function showStatus( ok ) {
			status.className = 'cd-sb-status' + ( ok ? '' : ' is-error' );
			status.textContent = ok ? ( cdShortcodeBuilder.copied || 'Copied!' ) : ( cdShortcodeBuilder.copyFailed || 'Couldn\'t copy.' );
			clearTimeout( statusTimer );
			statusTimer = setTimeout( function () {
				status.textContent = '';
			}, 2500 );
		}

		outputRow.appendChild( output );
		outputRow.appendChild( actionBtn );
		outputRow.appendChild( status );

		container.appendChild( select );
		container.appendChild( fieldsWrap );
		container.appendChild( outputRow );

		var controls = {};

		function update() {
			var tag = select.value;
			if ( ! tag ) {
				output.value = '';
				return;
			}
			var values = {};
			Object.keys( controls ).forEach( function ( key ) {
				if ( controls[ key ].field.helper_only ) {
					return;
				}
				values[ key ] = controls[ key ].el.value;
			} );
			output.value = buildShortcode( tag, values );
		}

		function render() {
			fieldsWrap.innerHTML = '';
			controls = {};
			var tag = select.value;
			if ( ! tag ) {
				output.value = '';
				return;
			}
			var lastGroup = null;
			registry[ tag ].fields.forEach( function ( field ) {
				if ( field.group && field.group !== lastGroup ) {
					var heading = el( 'h4', { class: 'cd-sb-group' } );
					heading.appendChild( text( field.group ) );
					fieldsWrap.appendChild( heading );
					lastGroup = field.group;
				}
				var control = buildFieldControl( field, fieldsWrap );
				controls[ field.key ] = { field: field, el: control };
				control.addEventListener( 'change', update );
				control.addEventListener( 'keyup', update );
			} );

			// Categories, tags and sort options follow the chosen type.
			if ( controls.post_type && 'post_types' === controls.post_type.field.source ) {
				controls.post_type.el.addEventListener( 'change', function () {
					var type = controls.post_type.el.value;
					Object.keys( controls ).forEach( function ( key ) {
						var c = controls[ key ];
						if ( [ 'categories', 'tags', 'sort' ].indexOf( c.field.source ) === -1 ) {
							return;
						}
						if ( c.el.cdChecklist ) {
							fillChecklist( c.el.cdChecklist, c.el, sourceOptions( c.field.source, type ), usesSearchBox( c.field ) );
						} else {
							fillSelect( c.el, sourceOptions( c.field.source, type ) );
						}
					} );
					update();
				} );
			}

			var helperKey = Object.keys( controls ).filter( function ( k ) { return controls[ k ].field.helper_only; } )[ 0 ];
			var fieldKeyKey = Object.keys( controls ).filter( function ( k ) { return 'field_key' === controls[ k ].field.type; } )[ 0 ];
			if ( helperKey && fieldKeyKey ) {
				controls[ helperKey ].el.addEventListener( 'change', function () {
					populateFieldKeyOptions( controls[ fieldKeyKey ].el, controls[ helperKey ].el.value );
					update();
				} );
			}
			update();
		}

		select.addEventListener( 'change', render );

		actionBtn.addEventListener( 'click', function () {
			if ( ! output.value ) {
				return;
			}
			if ( 'insert' === mode ) {
				var shortcode = output.value;
				closeModal(); // First, so focus is back in the editor before inserting.
				if ( insertTarget.handler ) {
					insertTarget.handler( shortcode );
				} else {
					insertIntoEditor( insertTarget.editorId, shortcode );
				}
			} else {
				output.select();
				if ( navigator.clipboard && navigator.clipboard.writeText ) {
					navigator.clipboard.writeText( output.value ).then( function () {
						showStatus( true );
					}, function () {
						showStatus( document.execCommand( 'copy' ) );
					} );
				} else {
					showStatus( document.execCommand( 'copy' ) );
				}
			}
		} );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		document.querySelectorAll( '.cd-sb-builder' ).forEach( initBuilder );

		document.addEventListener( 'click', function ( e ) {
			var opener = e.target.closest && e.target.closest( '.cd-shortcode-builder-btn' );
			if ( opener ) {
				e.preventDefault();
				openModal( { editorId: opener.getAttribute( 'data-editor-id' ) }, opener );
			}
			if ( e.target.closest && e.target.closest( '.cd-sb-modal-backdrop, .cd-sb-modal-close' ) ) {
				closeModal();
			}
		} );

		document.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key ) {
				var modal = document.getElementById( 'cd-shortcode-builder-modal' );
				if ( modal && ! modal.hidden ) {
					e.preventDefault();
					e.stopPropagation(); // Keep the block editor from also acting on it.
					closeModal();
				}
			}
		}, true );
	} );
})();

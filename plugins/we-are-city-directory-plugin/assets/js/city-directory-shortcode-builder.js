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

	/** A checklist whose picked values live comma-separated in a hidden input (the control). */
	function fillChecklist( box, hidden, options ) {
		var picked = hidden.value ? hidden.value.split( ',' ) : [];
		box.innerHTML = '';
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
			label.appendChild( text( ' ' + opt.label ) );
			box.appendChild( label );
		} );
		if ( ! options.length ) {
			box.appendChild( text( '—' ) );
		}
		// Drop picks that aren't in the new list (e.g. after changing type).
		hidden.value = picked.filter( function ( v ) {
			return options.some( function ( o ) {
				return o.value === v;
			} );
		} ).join( ',' );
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
			fillChecklist( box, control, field.options || sourceOptions( field.source, '' ) );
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

	function closeModal() {
		var modal = document.getElementById( 'cd-shortcode-builder-modal' );
		if ( modal ) {
			modal.hidden = true;
		}
	}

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
		actionBtn.appendChild( text( 'insert' === mode ? 'Insert' : 'Copy to Clipboard' ) );

		outputRow.appendChild( output );
		outputRow.appendChild( actionBtn );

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
							fillChecklist( c.el.cdChecklist, c.el, sourceOptions( c.field.source, type ) );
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
				var modal = document.getElementById( 'cd-shortcode-builder-modal' );
				var editorId = modal ? modal.getAttribute( 'data-editor-id' ) : 'content';
				insertIntoEditor( editorId, output.value );
				closeModal();
			} else {
				output.select();
				if ( navigator.clipboard && navigator.clipboard.writeText ) {
					navigator.clipboard.writeText( output.value );
				} else {
					document.execCommand( 'copy' );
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
				var modal = document.getElementById( 'cd-shortcode-builder-modal' );
				if ( modal ) {
					modal.setAttribute( 'data-editor-id', opener.getAttribute( 'data-editor-id' ) || 'content' );
					modal.hidden = false;
				}
			}
			if ( e.target.closest && e.target.closest( '.cd-sb-modal-backdrop' ) ) {
				closeModal();
			}
		} );
	} );
})();

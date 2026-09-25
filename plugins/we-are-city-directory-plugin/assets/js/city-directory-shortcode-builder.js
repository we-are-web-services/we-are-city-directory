/* global cdShortcodeBuilder */
(function () {
	'use strict';

	var registry = cdShortcodeBuilder.registry;
	var fieldsByType = cdShortcodeBuilder.fieldsByType;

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
		if ( 'select' === field.type ) {
			control = el( 'select', { 'data-key': field.key } );
			control.appendChild( el( 'option', { value: '' } ) );
			( field.options || [] ).forEach( function ( opt ) {
				var o = el( 'option', { value: opt.value } );
				o.appendChild( text( opt.label ) );
				control.appendChild( o );
			} );
		} else if ( 'field_key' === field.type ) {
			control = el( 'select', { 'data-key': field.key } );
			var placeholder = el( 'option', { value: '' } );
			placeholder.appendChild( text( 'Pick a custom post type above first' ) );
			control.appendChild( placeholder );
		} else {
			control = el( 'input', { type: 'text', 'data-key': field.key } );
		}
		wrap.appendChild( control );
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
			registry[ tag ].fields.forEach( function ( field ) {
				var control = buildFieldControl( field, fieldsWrap );
				controls[ field.key ] = { field: field, el: control };
				control.addEventListener( 'change', update );
				control.addEventListener( 'keyup', update );
			} );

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

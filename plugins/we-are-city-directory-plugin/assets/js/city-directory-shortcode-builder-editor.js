/* global cdShortcodeBuilderEditor */
/**
 * Adds "City Directory Shortcode" to the block editor's ⋮ (Options) menu. It opens the same
 * Shortcode Builder pop-up as the classic editor's button (city-directory-shortcode-builder.js)
 * and inserts the result as a Shortcode block where the cursor is. Plain JS against the wp.*
 * globals, so it needs no build step.
 */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.plugins || ! wp.element || ! window.cdShortcodeBuilderOpen ) {
		return;
	}

	// WordPress 6.6 moved this to wp.editor; wp.editPost still has it for older versions.
	var MenuItem = ( wp.editor && wp.editor.PluginMoreMenuItem ) || ( wp.editPost && wp.editPost.PluginMoreMenuItem );
	if ( ! MenuItem ) {
		return;
	}

	function insertShortcode( shortcode ) {
		var editor = wp.data.select( 'core/block-editor' );
		var point = editor.getBlockInsertionPoint();
		var block = wp.blocks.createBlock( 'core/shortcode', { text: shortcode } );
		wp.data.dispatch( 'core/block-editor' ).insertBlock( block, point.index, point.rootClientId );
	}

	wp.plugins.registerPlugin( 'city-directory-shortcode-builder', {
		render: function () {
			return wp.element.createElement(
				MenuItem,
				{
					icon: 'location-alt',
					onClick: function () {
						window.cdShortcodeBuilderOpen( { handler: insertShortcode } );
					},
				},
				cdShortcodeBuilderEditor.label
			);
		},
	} );
} )( window.wp );

/* global jQuery, wp, cdTermMeta */
/**
 * Category screens (CD_Category_Meta): the color picker and the media-library image chooser.
 * The icon uses the shared Dashicon picker (city-directory-icon-picker.js).
 */
jQuery( function ( $ ) {
	$( '.cd-color-field' ).wpColorPicker();

	$( document ).on( 'click', '[data-cd-term-image-choose]', function ( e ) {
		e.preventDefault();
		var $wrap = $( this ).closest( '[data-cd-term-image]' );
		var frame = wp.media( {
			title: cdTermMeta.choose,
			button: { text: cdTermMeta.use },
			library: { type: 'image' },
			multiple: false,
		} );
		frame.on( 'select', function () {
			var image = frame.state().get( 'selection' ).first().toJSON();
			var url = image.sizes && image.sizes.thumbnail ? image.sizes.thumbnail.url : image.url;
			$wrap.find( 'input[name="cd_image_id"]' ).val( image.id );
			$wrap.find( 'img' ).attr( 'src', url ).prop( 'hidden', false );
			$wrap.find( '[data-cd-term-image-remove]' ).prop( 'hidden', false );
		} );
		frame.open();
	} );

	$( document ).on( 'click', '[data-cd-term-image-remove]', function ( e ) {
		e.preventDefault();
		var $wrap = $( this ).closest( '[data-cd-term-image]' );
		$wrap.find( 'input[name="cd_image_id"]' ).val( '' );
		$wrap.find( 'img' ).attr( 'src', '' ).prop( 'hidden', true );
		$( this ).prop( 'hidden', true );
	} );

	// The add-term form is submitted by AJAX and cleared afterwards; reset the extra fields too.
	$( document ).ajaxComplete( function ( event, xhr, settings ) {
		if ( settings.data && typeof settings.data === 'string' && settings.data.indexOf( 'action=add-tag' ) !== -1 ) {
			$( '#addtag [data-cd-term-image-remove]' ).trigger( 'click' );
			$( '#addtag .cd-color-field' ).wpColorPicker( 'color', '' );
			$( '#addtag [data-cd-icon-input]' ).val( '' ).trigger( 'input' );
		}
	} );
} );

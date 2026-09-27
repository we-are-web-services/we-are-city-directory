/* global jQuery, wp */
/**
 * <Type> → Sorting & Layout: drag rows into order, and add new sort options from the row
 * template. Rows post in the order they sit on screen, which is the saved order.
 */
jQuery( function ( $ ) {
	var $rows = $( '[data-cd-sort-rows]' );
	var next = 1000;

	$rows.sortable( {
		handle: '.cd-sort-handle',
		axis: 'y',
		helper: function ( e, tr ) {
			var $original = tr.children();
			var $helper = tr.clone();
			$helper.children().each( function ( i ) {
				$( this ).width( $original.eq( i ).width() );
			} );
			return $helper;
		},
	} );

	$( '[data-cd-sort-add]' ).on( 'click', function () {
		var html = $( '#cd-sort-row-template' ).html().replace( /__INDEX__/g, String( next++ ) );
		var $row = $( html );
		$rows.append( $row );
		$row.find( 'input[type="text"]' ).first().trigger( 'focus' );
	} );

	// Listing pages → Default image (Phase 51): the media-library chooser.
	$( document ).on( 'click', '[data-cd-page-image-choose]', function ( e ) {
		e.preventDefault();
		var $wrap = $( this ).closest( '[data-cd-page-image]' );
		var frame = wp.media( { library: { type: 'image' }, multiple: false } );
		frame.on( 'select', function () {
			var image = frame.state().get( 'selection' ).first().toJSON();
			var url = image.sizes && image.sizes.thumbnail ? image.sizes.thumbnail.url : image.url;
			$wrap.find( 'input[type="hidden"]' ).val( image.id );
			$wrap.find( 'img' ).attr( 'src', url ).prop( 'hidden', false );
			$wrap.find( '[data-cd-page-image-remove]' ).prop( 'hidden', false );
		} );
		frame.open();
	} );
	$( document ).on( 'click', '[data-cd-page-image-remove]', function ( e ) {
		e.preventDefault();
		var $wrap = $( this ).closest( '[data-cd-page-image]' );
		$wrap.find( 'input[type="hidden"]' ).val( '' );
		$wrap.find( 'img' ).attr( 'src', '' ).prop( 'hidden', true );
		$( this ).prop( 'hidden', true );
	} );
} );

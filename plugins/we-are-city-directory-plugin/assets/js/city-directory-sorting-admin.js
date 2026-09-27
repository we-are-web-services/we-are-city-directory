/* global jQuery */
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
} );

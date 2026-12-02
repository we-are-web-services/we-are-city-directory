/* global jQuery */
/**
 * Badge edit screen (Phase 47): color pickers and a live preview of the badge, drawn with the
 * same classes the front end uses (city-directory.css is loaded on this screen), both on its own
 * and on a sample card in the chosen corner.
 */
jQuery( function ( $ ) {
	var $wrap = $( '[data-cd-badge-style]' );
	if ( ! $wrap.length ) {
		return;
	}
	var $badge = $wrap.find( '[data-cd-badge-preview]' );
	var $corner = $wrap.find( '[data-cd-badge-preview-corner]' );
	var $inline = $wrap.find( '[data-cd-badge-preview-inline]' );

	function val( key ) {
		var $f = $wrap.find( '[name="cd_badge_style[' + key + ']"]' );
		if ( $f.is( ':checkbox' ) ) {
			return $f.is( ':checked' ) ? '1' : '';
		}
		return String( $f.val() || '' );
	}

	function update() {
		var text = val( 'text' ) || $badge.attr( 'data-cd-badge-name' );
		var nameField = $( '#tag-name, #name' ).first();
		if ( ! val( 'text' ) && nameField.val() ) {
			text = nameField.val();
		}
		var raw = val( 'icon' ).trim();
		var icon = /^dashicons-[a-z0-9-]+$/.test( raw ) || /^fa-(solid|regular|brands) fa-[a-z0-9-]+$/.test( raw ) || /^fi:[a-z0-9-]+\/[a-z0-9-]+$/.test( raw ) ? raw : '';
		var show = val( 'show' );
		var pos = val( 'card_position' );
		var classes = [ 'cd-badge', 'cd-badge-' + val( 'shape' ), 'cd-badge-size-' + val( 'size' ), 'cd-badge-pos-' + pos ];
		if ( val( 'shadow' ) && val( 'shadow' ) !== 'none' ) {
			classes.push( 'cd-badge-shadow-' + val( 'shadow' ) );
		}
		$badge.attr( 'class', classes.join( ' ' ) );
		$badge[ 0 ].style.setProperty( '--cd-badge-bg', val( 'bg' ) || '#f5a623' );
		$badge[ 0 ].style.setProperty( '--cd-badge-color', val( 'color' ) || '#1a1a1a' );
		// Dashicons or Font Awesome (Phase 55): the slot holds whichever the chosen icon is.
		var $slot = $badge.find( '.cd-badge-icon-slot' ).empty();
		if ( icon ) {
			if ( /^fi:/.test( icon ) ) {
				var flatUrl = ( ( window.cdIconPicker && window.cdIconPicker.flatBase ) || '' ) + icon.slice( 3 ) + '.svg';
				$slot.append( $( '<span class="cd-flat"></span>' ).css( { '-webkit-mask-image': 'url(' + flatUrl + ')', 'mask-image': 'url(' + flatUrl + ')' } ) );
			} else {
				$slot.append( /^dashicons-/.test( icon ) ? $( '<span class="dashicons"></span>' ).addClass( icon ) : $( '<i class="cd-fa"></i>' ).addClass( icon ) );
			}
		}
		$slot.toggle( !! icon && show !== 'text' );
		$badge.find( '.cd-badge-text' ).text( text ).toggle( show !== 'icon' || ! icon );
		$badge.attr( 'title', val( 'tooltip' ) || null );

		$corner.empty().attr( 'class', 'cd-card-badge-corner cd-card-badge-corner-' + pos );
		$inline.empty();
		( pos === 'inline' ? $inline : $corner ).append( $badge.clone().removeAttr( 'data-cd-badge-preview' ) );
	}

	$wrap.find( '.cd-badge-color' ).wpColorPicker( { change: function () {
		setTimeout( update, 0 );
	}, clear: update } );
	$wrap.on( 'input change', 'input, select', update );
	$( '#tag-name, #name' ).on( 'input', update );
	update();
} );

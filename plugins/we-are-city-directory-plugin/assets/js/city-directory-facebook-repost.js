/**
 * "Post to Facebook again" / "Post to Facebook now" on a listing's edit screen (administrators
 * only; the server renders the button only for them and checks again).
 */
( function () {
	'use strict';

	var cfg = window.cdFacebookRepost || {};
	var S = cfg.strings || {};

	function init() {
		var button = document.querySelector( '.cd-facebook-repost-button' );
		if ( ! button || button.getAttribute( 'data-ready' ) ) {
			return;
		}
		button.setAttribute( 'data-ready', '1' );
		var message = button.parentNode.querySelector( '.cd-facebook-repost-message' );
		var status = document.querySelector( '.cd-facebook-status' );

		function say( text, isError ) {
			message.textContent = text || '';
			message.className = 'cd-facebook-repost-message' + ( isError ? ' is-error' : ' is-ok' );
		}

		button.addEventListener( 'click', function () {
			if ( button.getAttribute( 'data-posted' ) === '1' && ! window.confirm( S.confirm || 'Post this listing to the Facebook Page again? The earlier post stays on the Page.' ) ) {
				return;
			}
			button.disabled = true;
			say( S.working || 'Posting…', false );
			var body = new URLSearchParams();
			body.set( 'action', 'cd_facebook_repost' );
			body.set( 'nonce', button.getAttribute( 'data-nonce' ) );
			body.set( 'post_id', button.getAttribute( 'data-post' ) );
			fetch( cfg.ajaxUrl || window.ajaxurl, { method: 'POST', credentials: 'same-origin', body: body } )
				.then( function ( r ) { return r.json(); } )
				.then( function ( res ) {
					button.disabled = false;
					if ( ! res || ! res.success ) {
						say( res && res.data && res.data.message ? res.data.message : ( S.failed || 'The post could not be made.' ), true );
						return;
					}
					say( res.data.message, false );
					button.setAttribute( 'data-posted', '1' );
					button.textContent = S.again || 'Post to Facebook again';
					if ( status ) {
						status.className = 'cd-facebook-status posted';
						status.textContent = ( S.postedOn || 'Posted to Facebook on' ) + ' ' + res.data.date;
						if ( res.data.url ) {
							status.appendChild( document.createTextNode( ' — ' ) );
							var a = document.createElement( 'a' );
							a.href = res.data.url;
							a.target = '_blank';
							a.rel = 'noopener noreferrer';
							a.textContent = ( S.view || 'View post' ) + ' →';
							status.appendChild( a );
						}
					}
				} )
				.catch( function () {
					button.disabled = false;
					say( S.failed || 'The post could not be made.', true );
				} );
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );

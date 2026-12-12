/* Listing Stats (Phase 125): fills the box after the page has loaded, so Google is never waited on. */
( function () {
	var box = document.getElementById( 'cd-listing-stats' );
	if ( ! box || typeof cdListingStats === 'undefined' ) {
		return;
	}
	var body = box.querySelector( '.cd-listing-stats__body' );
	var data = new FormData();
	data.append( 'action', cdListingStats.action );
	data.append( 'nonce', cdListingStats.nonce );
	data.append( 'listing', box.getAttribute( 'data-listing' ) );
	fetch( cdListingStats.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: data } )
		.then( function ( r ) { return r.json(); } )
		.then( function ( res ) {
			if ( res && res.success && res.data && res.data.html ) {
				body.innerHTML = res.data.html; // HTML is built and escaped on the server.
			} else {
				body.textContent = ( res && res.data && res.data.message ) || cdListingStats.error;
			}
		} )
		.catch( function () { body.textContent = cdListingStats.error; } );
}() );

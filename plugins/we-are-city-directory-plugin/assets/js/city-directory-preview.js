/**
 * "Preview" on the Add Listing form: shows what has been typed so far as a simple listing page in a
 * pop-up, with "Keep editing" and "Submit Listing". Nothing is sent to the server; it reads the form
 * as it stands (including photos chosen from the computer). It is a preview of the content, not a
 * copy of the final page's design, and it says so.
 */
( function () {
	'use strict';

	var STR = ( window.cdPreview && window.cdPreview.strings ) || {};
	function t( key, fallback ) {
		return STR[ key ] || fallback;
	}

	function el( tag, cls, text ) {
		var node = document.createElement( tag );
		if ( cls ) {
			node.className = cls;
		}
		if ( text !== undefined && text !== null ) {
			node.textContent = text;
		}
		return node;
	}

	function visible( node ) {
		return !! node && ! node.closest( '[hidden]' ) && node.offsetParent !== null;
	}

	function labelOf( row ) {
		var label = row.querySelector( '.cd-form-label label' ) || row.querySelector( '.cd-form-label' );
		return label ? label.textContent.replace( /\*/g, '' ).replace( /\s+/g, ' ' ).trim() : '';
	}

	function paragraphs( text ) {
		var box = el( 'div', 'cd-preview-text' );
		String( text ).split( /\n{2,}/ ).forEach( function ( chunk ) {
			if ( chunk.trim() === '' ) {
				return;
			}
			var p = el( 'p' );
			chunk.split( '\n' ).forEach( function ( line, i ) {
				if ( i ) {
					p.appendChild( document.createElement( 'br' ) );
				}
				p.appendChild( document.createTextNode( line ) );
			} );
			box.appendChild( p );
		} );
		return box;
	}

	function selectedLabels( select ) {
		return Array.prototype.filter.call( select.options, function ( o ) {
			return o.selected && o.value !== '' && o.value !== '0';
		} ).map( function ( o ) {
			return o.textContent.replace( /^[\s—–-]+/, '' ).trim();
		} );
	}

	function thumbs( input, cls ) {
		var box = el( 'div', cls );
		Array.prototype.forEach.call( input.files || [], function ( file ) {
			if ( file.type && file.type.indexOf( 'image/' ) === 0 ) {
				var img = el( 'img' );
				img.src = URL.createObjectURL( file );
				img.alt = file.name;
				box.appendChild( img );
			}
		} );
		return box.children.length ? box : null;
	}

	function build( form ) {
		var root = el( 'div', 'cd-preview-listing' );
		var missing = [];
		Array.prototype.forEach.call( form.querySelectorAll( ':invalid' ), function ( c ) {
			var row = c.closest( '.cd-form-row' );
			var name = row ? labelOf( row ) : '';
			if ( name && missing.indexOf( name ) === -1 ) {
				missing.push( name );
			}
		} );
		if ( missing.length ) {
			root.appendChild( el( 'p', 'cd-preview-missing', t( 'missing', 'Still needed before you can submit:' ) + ' ' + missing.join( ', ' ) + '.' ) );
		}

		var title = form.querySelector( '[name="cd_title"]' );
		root.appendChild( el( 'h2', 'cd-preview-title', title && title.value.trim() ? title.value.trim() : t( 'noTitle', '(No title yet)' ) ) );

		var main = form.querySelector( 'select.cd-category-primary' );
		var more = form.querySelector( 'select.cd-category-more' );
		var tags = [];
		if ( main ) {
			tags = tags.concat( selectedLabels( main ) );
		}
		if ( more ) {
			tags = tags.concat( selectedLabels( more ) );
		}
		if ( tags.length ) {
			var cats = el( 'p', 'cd-preview-cats' );
			tags.forEach( function ( tag ) {
				cats.appendChild( el( 'span', 'cd-preview-tag', tag ) );
			} );
			root.appendChild( cats );
		}

		var featured = form.querySelector( '[name="cd_featured_image"]' );
		var hero = featured ? thumbs( featured, 'cd-preview-hero' ) : null;
		if ( hero ) {
			root.appendChild( hero );
		}

		var desc = form.querySelector( '[name="cd_description"]' );
		if ( desc && desc.value.trim() ) {
			root.appendChild( paragraphs( desc.value.trim() ) );
		}

		// Every other filled-in row, in form order, labelled as on the form.
		var list = el( 'dl', 'cd-preview-details' );
		var skip = /^(cd_title|cd_description|cd_featured_image|cd_package|cd_category|cd_category_primary|cd_lat|cd_lng|cd_gallery_images\[\]|cd_field_facebook_posts)/;
		var hoursBlock = null;
		Array.prototype.forEach.call( form.querySelectorAll( '.cd-form-row' ), function ( row ) {
			if ( ! visible( row ) ) {
				return;
			}
			var label = labelOf( row );
			var inputs = Array.prototype.filter.call( row.querySelectorAll( 'input, select, textarea' ), function ( c ) {
				return c.name && ! c.disabled && c.type !== 'hidden' && ! skip.test( c.name ) && ! /^cd_address_|^cd_(city|region|postal_code|country)$/.test( c.name ) && ! c.classList.contains( 'choices__input' );
			} );
			if ( ! inputs.length || ! label ) {
				return;
			}
			if ( row.querySelector( '.cd-hours-field' ) ) {
				var table = el( 'table', 'cd-preview-hours' );
				Array.prototype.forEach.call( row.querySelectorAll( '.cd-hours-row' ), function ( hr ) {
					var input = hr.querySelector( 'input[type="text"]' );
					var day = hr.querySelector( 'label' );
					if ( input && input.value.trim() && day ) {
						var tr = el( 'tr' );
						tr.appendChild( el( 'th', '', day.textContent ) );
						tr.appendChild( el( 'td', '', input.value.trim() ) );
						table.appendChild( tr );
					}
				} );
				if ( table.rows.length ) {
					hoursBlock = el( 'div', 'cd-preview-hours-wrap' );
					hoursBlock.appendChild( el( 'h3', '', label ) );
					hoursBlock.appendChild( table );
				}
				return;
			}
			var values = [];
			var images = null;
			inputs.forEach( function ( c ) {
				if ( c.type === 'file' ) {
					images = images || thumbs( c, 'cd-preview-thumbs' );
					if ( ! images && c.files && c.files.length ) {
						values.push( Array.prototype.map.call( c.files, function ( f ) { return f.name; } ).join( ', ' ) );
					}
				} else if ( c.type === 'checkbox' || c.type === 'radio' ) {
					if ( c.checked ) {
						var l = c.closest( 'label' );
						values.push( l ? l.textContent.trim() : c.value );
					}
				} else if ( c.tagName === 'SELECT' ) {
					values = values.concat( selectedLabels( c ) );
				} else if ( c.value.trim() ) {
					values.push( c.value.trim() );
				}
			} );
			if ( ! values.length && ! images ) {
				return;
			}
			list.appendChild( el( 'dt', '', label ) );
			var dd = el( 'dd' );
			if ( values.length ) {
				dd.appendChild( paragraphs( values.join( '\n' ) ) );
			}
			if ( images ) {
				dd.appendChild( images );
			}
			list.appendChild( dd );
		} );
		if ( list.children.length ) {
			root.appendChild( list );
		}
		if ( hoursBlock ) {
			root.appendChild( hoursBlock );
		}

		var addr = [];
		[ 'cd_address_line1', 'cd_address_line2' ].forEach( function ( n ) {
			var c = form.querySelector( '[name="' + n + '"]' );
			if ( c && c.value.trim() ) {
				addr.push( c.value.trim() );
			}
		} );
		var cityLine = [ 'cd_city', 'cd_region', 'cd_postal_code' ].map( function ( n ) {
			var c = form.querySelector( '[name="' + n + '"]' );
			return c ? c.value.trim() : '';
		} ).filter( Boolean ).join( ' ' );
		if ( cityLine ) {
			addr.push( cityLine );
		}
		if ( addr.length ) {
			var block = el( 'div', 'cd-preview-address' );
			block.appendChild( el( 'h3', '', t( 'address', 'Address' ) ) );
			block.appendChild( paragraphs( addr.join( '\n' ) ) );
			var lat = form.querySelector( '[name="cd_lat"]' );
			block.appendChild( el( 'p', 'cd-preview-note', lat && lat.value ? t( 'pinSet', 'The map pin is set.' ) : t( 'pinNotSet', 'The map pin is not set yet.' ) ) );
			root.appendChild( block );
		}

		var gallery = form.querySelector( '[name="cd_gallery_images[]"]' );
		var gthumbs = gallery ? thumbs( gallery, 'cd-preview-thumbs' ) : null;
		if ( gthumbs ) {
			var gblock = el( 'div', 'cd-preview-gallery' );
			gblock.appendChild( el( 'h3', '', t( 'photos', 'Photos' ) ) );
			gblock.appendChild( gthumbs );
			root.appendChild( gblock );
		}

		var pkg = form.querySelector( '[name="cd_package"]:checked' ) || form.querySelector( '[name="cd_package"]' );
		if ( pkg ) {
			var pl = pkg.closest( 'label' );
			if ( pl && pl.textContent.trim() ) {
				root.appendChild( el( 'p', 'cd-preview-package', t( 'package', 'Package:' ) + ' ' + pl.textContent.replace( /\s+/g, ' ' ).trim() ) );
			}
		}
		return root;
	}

	function open( form ) {
		var overlay = el( 'div', 'cd-preview-overlay' );
		overlay.setAttribute( 'role', 'dialog' );
		overlay.setAttribute( 'aria-modal', 'true' );
		overlay.setAttribute( 'aria-label', t( 'heading', 'Preview' ) );
		var dialog = el( 'div', 'cd-preview-dialog' );
		dialog.appendChild( el( 'p', 'cd-preview-banner', t( 'banner', 'This is a preview of what you have entered. Nothing has been submitted yet. The final page may be laid out a little differently.' ) ) );
		var body = el( 'div', 'cd-preview-body' );
		body.appendChild( build( form ) );
		dialog.appendChild( body );
		var actions = el( 'div', 'cd-preview-actions' );
		var back = el( 'button', 'cd-preview-back', t( 'keepEditing', 'Keep editing' ) );
		back.type = 'button';
		var submit = el( 'button', 'cd-preview-submit', t( 'submit', 'Submit Listing' ) );
		submit.type = 'button';
		actions.appendChild( back );
		actions.appendChild( submit );
		dialog.appendChild( actions );
		overlay.appendChild( dialog );
		document.body.appendChild( overlay );
		document.body.classList.add( 'cd-preview-open' );
		back.focus();

		function close() {
			overlay.parentNode.removeChild( overlay );
			document.body.classList.remove( 'cd-preview-open' );
			document.removeEventListener( 'keydown', onKey );
			Array.prototype.forEach.call( overlay.querySelectorAll( 'img' ), function ( img ) {
				URL.revokeObjectURL( img.src );
			} );
		}
		function onKey( e ) {
			if ( e.key === 'Escape' ) {
				close();
			}
		}
		document.addEventListener( 'keydown', onKey );
		back.addEventListener( 'click', close );
		overlay.addEventListener( 'click', function ( e ) {
			if ( e.target === overlay ) {
				close();
			}
		} );
		submit.addEventListener( 'click', function () {
			close();
			var real = form.querySelector( 'button[type="submit"]' );
			if ( form.requestSubmit ) {
				form.requestSubmit( real || undefined );
			} else {
				form.submit();
			}
		} );
	}

	function init() {
		Array.prototype.forEach.call( document.querySelectorAll( 'button.cd-preview-button' ), function ( button ) {
			button.addEventListener( 'click', function () {
				var form = button.closest( 'form' );
				if ( form ) {
					open( form );
				}
			} );
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );

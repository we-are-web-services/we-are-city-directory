/**
 * Weekly Hours picker. Each day's plain text box (what the server saves, e.g. "9:00 AM - 5:00 PM,
 * 6:00 PM - 9:00 PM", "Closed" or "Open 24 hours") is hidden and replaced by a state menu and
 * time menus that write the same text back into it. A day whose existing text can't be read stays
 * a plain text box, so nothing typed or imported is ever lost. Without JavaScript the text boxes
 * simply stay as they are.
 */
( function () {
	'use strict';

	var STR = ( window.cdHours && window.cdHours.strings ) || {};
	function t( key, fallback ) {
		return STR[ key ] || fallback;
	}

	function formatMinutes( m ) {
		m = ( ( m % 1440 ) + 1440 ) % 1440;
		var h = Math.floor( m / 60 );
		var mm = m % 60;
		var suffix = h >= 12 ? 'PM' : 'AM';
		var h12 = h % 12 === 0 ? 12 : h % 12;
		return h12 + ':' + ( mm < 10 ? '0' : '' ) + mm + ' ' + suffix;
	}

	function toMinutes( hour, minute, meridiem ) {
		if ( minute > 59 ) {
			return null;
		}
		if ( meridiem === 'am' || meridiem === 'pm' ) {
			if ( hour < 1 || hour > 12 ) {
				return null;
			}
			hour = ( hour % 12 ) + ( meridiem === 'pm' ? 12 : 0 );
		} else if ( hour > 24 ) {
			return null;
		}
		return hour * 60 + minute;
	}

	/**
	 * Mirrors CD_Hours::parse_day(). Returns { state: 'empty'|'closed'|'24h'|'hours', ranges: [[start,end],...] }
	 * with minutes 0..1439 (an end of midnight is 0), or null when the text can't be read.
	 */
	function parse( text ) {
		text = String( text || '' ).toLowerCase().trim();
		text = text.replace( /[   ]/g, ' ' ).replace( /[–—]/g, '-' ).replace( / to /g, '-' ).replace( /a\.m\./g, 'am' ).replace( /p\.m\./g, 'pm' );
		if ( text === '' ) {
			return { state: 'empty', ranges: [] };
		}
		if ( text.indexOf( 'closed' ) !== -1 ) {
			return { state: 'closed', ranges: [] };
		}
		if ( text.indexOf( '24 hours' ) !== -1 || text.indexOf( '24 hrs' ) !== -1 || text.indexOf( '24/7' ) !== -1 ) {
			return { state: '24h', ranges: [] };
		}
		var ranges = [];
		var parts = text.split( /[,;&]|\band\b/ );
		for ( var i = 0; i < parts.length; i++ ) {
			var part = parts[ i ];
			if ( part.trim() === '' ) {
				continue;
			}
			var m = part.match( /^\s*(\d{1,2})(?::(\d{2}))?\s*(am|pm)?\s*-\s*(\d{1,2})(?::(\d{2}))?\s*(am|pm)?\s*$/ );
			if ( ! m ) {
				return null;
			}
			var end = toMinutes( parseInt( m[ 4 ], 10 ), parseInt( m[ 5 ] || '0', 10 ), m[ 6 ] || '' );
			var start;
			if ( ! m[ 3 ] && m[ 6 ] ) {
				start = toMinutes( parseInt( m[ 1 ], 10 ), parseInt( m[ 2 ] || '0', 10 ), m[ 6 ] );
				if ( start !== null && end !== null && start >= end && end !== 0 ) {
					start = toMinutes( parseInt( m[ 1 ], 10 ), parseInt( m[ 2 ] || '0', 10 ), 'am' );
				}
			} else {
				start = toMinutes( parseInt( m[ 1 ], 10 ), parseInt( m[ 2 ] || '0', 10 ), m[ 3 ] || '' );
			}
			if ( start === null || end === null ) {
				return null;
			}
			ranges.push( [ start % 1440, end % 1440 ] );
		}
		return ranges.length ? { state: 'hours', ranges: ranges } : null;
	}

	function el( tag, attrs, children ) {
		var node = document.createElement( tag );
		Object.keys( attrs || {} ).forEach( function ( k ) {
			if ( k === 'text' ) {
				node.textContent = attrs[ k ];
			} else {
				node.setAttribute( k, attrs[ k ] );
			}
		} );
		( children || [] ).forEach( function ( c ) {
			node.appendChild( c );
		} );
		return node;
	}

	function timeSelect( value, label ) {
		var select = el( 'select', { 'class': 'cd-hours-time', 'aria-label': label } );
		var seen = {};
		function add( minutes ) {
			if ( seen[ minutes ] ) {
				return;
			}
			seen[ minutes ] = true;
			var option = el( 'option', { value: String( minutes ), text: formatMinutes( minutes ) } );
			select.appendChild( option );
		}
		for ( var m = 0; m < 1440; m += 30 ) {
			add( m );
		}
		add( value ); // A saved time that isn't on the half hour (e.g. 9:15 AM) stays choosable.
		var options = Array.prototype.slice.call( select.options ).sort( function ( a, b ) {
			return parseInt( a.value, 10 ) - parseInt( b.value, 10 );
		} );
		options.forEach( function ( o ) {
			select.appendChild( o );
		} );
		select.value = String( value );
		return select;
	}

	function enhanceRow( row, dayName ) {
		var input = row.querySelector( 'input[type="text"]' );
		if ( ! input || row.getAttribute( 'data-cd-hours' ) ) {
			return null;
		}
		var parsed = parse( input.value );
		if ( ! parsed ) {
			return null; // Unreadable text stays a text box so nothing is lost.
		}
		row.setAttribute( 'data-cd-hours', '1' );
		input.style.display = 'none';

		var state = el( 'select', { 'class': 'cd-hours-state', 'aria-label': dayName } );
		[
			[ 'empty', t( 'notSet', 'Not set' ) ],
			[ 'hours', t( 'hours', 'Open' ) ],
			[ 'closed', t( 'closed', 'Closed' ) ],
			[ '24h', t( 'open24', 'Open 24 hours' ) ]
		].forEach( function ( pair ) {
			state.appendChild( el( 'option', { value: pair[ 0 ], text: pair[ 1 ] } ) );
		} );
		state.value = parsed.state;

		var rangesBox = el( 'div', { 'class': 'cd-hours-ranges' } );
		var addButton = el( 'button', { type: 'button', 'class': 'cd-hours-add', text: t( 'addHours', '+ Add hours' ) } );
		var picker = el( 'div', { 'class': 'cd-hours-picker' }, [ state, rangesBox ] );
		input.parentNode.insertBefore( picker, input.nextSibling );

		function write() {
			var value = '';
			if ( state.value === 'closed' ) {
				value = 'Closed';
			} else if ( state.value === '24h' ) {
				value = 'Open 24 hours';
			} else if ( state.value === 'hours' ) {
				var out = [];
				Array.prototype.forEach.call( rangesBox.querySelectorAll( '.cd-hours-range' ), function ( r ) {
					var selects = r.querySelectorAll( 'select' );
					out.push( formatMinutes( parseInt( selects[ 0 ].value, 10 ) ) + ' - ' + formatMinutes( parseInt( selects[ 1 ].value, 10 ) ) );
				} );
				value = out.join( ', ' );
			}
			input.value = value;
		}

		function addRange( start, end ) {
			var range = el( 'span', { 'class': 'cd-hours-range' } );
			var from = timeSelect( start, dayName + ' ' + t( 'opens', 'opens' ) );
			var to = timeSelect( end, dayName + ' ' + t( 'closes', 'closes' ) );
			var remove = el( 'button', { type: 'button', 'class': 'cd-hours-remove', 'aria-label': t( 'remove', 'Remove these hours' ), text: '×' } );
			range.appendChild( from );
			range.appendChild( el( 'span', { 'class': 'cd-hours-to', text: t( 'to', 'to' ) } ) );
			range.appendChild( to );
			range.appendChild( remove );
			rangesBox.insertBefore( range, addButton );
			from.addEventListener( 'change', write );
			to.addEventListener( 'change', write );
			remove.addEventListener( 'click', function () {
				range.parentNode.removeChild( range );
				if ( ! rangesBox.querySelector( '.cd-hours-range' ) ) {
					state.value = 'empty';
					show();
				}
				write();
			} );
		}

		function show() {
			rangesBox.style.display = state.value === 'hours' ? '' : 'none';
		}

		rangesBox.appendChild( addButton );
		parsed.ranges.forEach( function ( r ) {
			addRange( r[ 0 ], r[ 1 ] );
		} );
		show();

		state.addEventListener( 'change', function () {
			if ( state.value === 'hours' && ! rangesBox.querySelector( '.cd-hours-range' ) ) {
				addRange( 540, 1020 ); // 9:00 AM - 5:00 PM.
			}
			show();
			write();
		} );
		addButton.addEventListener( 'click', function () {
			var last = rangesBox.querySelectorAll( '.cd-hours-range' );
			var start = 1080; // 6:00 PM
			if ( last.length ) {
				var lastEnd = parseInt( last[ last.length - 1 ].querySelectorAll( 'select' )[ 1 ].value, 10 );
				start = ( lastEnd + 60 ) % 1440;
			}
			addRange( start, ( start + 180 ) % 1440 );
			write();
		} );

		return { state: state, rangesBox: rangesBox, addRange: addRange, write: write, show: show, input: input, picker: picker, row: row };
	}

	/**
	 * Copies one day's hours to any days chosen from a small panel ("Copy to..." on each day):
	 * ticked days, or the quick choices Weekdays, Weekend, All other days. A day that holds typed
	 * text the picker could not read is listed too (marked) and is replaced when ticked.
	 */
	function enhanceField( field ) {
		if ( field.getAttribute( 'data-cd-hours-field' ) ) {
			return;
		}
		field.setAttribute( 'data-cd-hours-field', '1' );
		var rows = Array.prototype.slice.call( field.querySelectorAll( '.cd-hours-row' ) );
		var names = rows.map( function ( row ) {
			var label = row.querySelector( 'label' );
			return label ? label.textContent : '';
		} );
		var handles = rows.map( function ( row, i ) {
			return enhanceRow( row, names[ i ] );
		} );
		if ( rows.length < 2 || ! handles.some( Boolean ) ) {
			return;
		}

		function ensureHandle( i ) {
			if ( ! handles[ i ] ) {
				var input = rows[ i ].querySelector( 'input[type="text"]' );
				if ( input ) {
					input.value = '';
					handles[ i ] = enhanceRow( rows[ i ], names[ i ] );
				}
			}
			return handles[ i ];
		}

		var panel = el( 'div', { 'class': 'cd-hours-copy-panel', role: 'group' } );
		panel.hidden = true;
		var panelTitle = el( 'p', { 'class': 'cd-hours-copy-title' } );
		var boxes = el( 'div', { 'class': 'cd-hours-copy-days' } );
		var quick = el( 'p', { 'class': 'cd-hours-copy-quick' } );
		var actions = el( 'p', { 'class': 'cd-hours-copy-actions' } );
		var doCopy = el( 'button', { type: 'button', 'class': 'cd-hours-copy-do', text: t( 'copyDo', 'Copy' ) } );
		var cancel = el( 'button', { type: 'button', 'class': 'cd-hours-copy-cancel', text: t( 'cancel', 'Cancel' ) } );
		actions.appendChild( doCopy );
		actions.appendChild( cancel );
		panel.appendChild( panelTitle );
		panel.appendChild( quick );
		panel.appendChild( boxes );
		panel.appendChild( actions );
		var source = -1;

		function boxFor( i ) {
			return boxes.querySelector( 'input[data-day="' + i + '"]' );
		}
		function tick( indexes ) {
			Array.prototype.forEach.call( boxes.querySelectorAll( 'input' ), function ( b ) {
				b.checked = false;
			} );
			indexes.forEach( function ( i ) {
				var b = boxFor( i );
				if ( b && i !== source ) {
					b.checked = true;
				}
			} );
		}
		function quickButton( label, indexes ) {
			var b = el( 'button', { type: 'button', 'class': 'cd-hours-quick', text: label } );
			b.addEventListener( 'click', function () {
				tick( typeof indexes === 'function' ? indexes() : indexes );
			} );
			quick.appendChild( b );
		}
		quickButton( t( 'weekdays', 'Weekdays' ), [ 0, 1, 2, 3, 4 ] );
		quickButton( t( 'weekend', 'Weekend' ), [ 5, 6 ] );
		quickButton( t( 'allOther', 'All other days' ), function () {
			return rows.map( function ( r, i ) { return i; } );
		} );
		quickButton( t( 'none', 'None' ), [] );

		function openPanel( i ) {
			source = i;
			panelTitle.textContent = t( 'copyFrom', 'Copy {day}\u2019s hours to:' ).replace( '{day}', names[ i ] );
			boxes.textContent = '';
			rows.forEach( function ( row, j ) {
				if ( j === i ) {
					return;
				}
				var label = el( 'label', { 'class': 'cd-hours-copy-day' } );
				var box = el( 'input', { type: 'checkbox', 'data-day': String( j ) } );
				label.appendChild( box );
				label.appendChild( document.createTextNode( ' ' + names[ j ] + ( handles[ j ] ? '' : ' ' + t( 'typed', '(typed text will be replaced)' ) ) ) );
				boxes.appendChild( label );
			} );
			row_after( rows[ i ] );
			panel.hidden = false;
		}
		function row_after( row ) {
			row.parentNode.insertBefore( panel, row.nextSibling );
		}

		handles.forEach( function ( h, i ) {
			if ( ! h ) {
				return;
			}
			var button = el( 'button', { type: 'button', 'class': 'cd-hours-copyto', text: t( 'copyTo', 'Copy to\u2026' ) } );
			button.setAttribute( 'aria-label', t( 'copyFrom', 'Copy {day}\u2019s hours to:' ).replace( '{day}', names[ i ] ).replace( /:$/, '' ) );
			button.addEventListener( 'click', function () {
				if ( ! panel.hidden && source === i ) {
					panel.hidden = true;
					return;
				}
				openPanel( i );
			} );
			h.picker.appendChild( button );
		} );

		cancel.addEventListener( 'click', function () {
			panel.hidden = true;
		} );
		doCopy.addEventListener( 'click', function () {
			var from = handles[ source ];
			if ( ! from ) {
				return;
			}
			var copied = [];
			Array.prototype.forEach.call( boxes.querySelectorAll( 'input:checked' ), function ( b ) {
				var j = parseInt( b.getAttribute( 'data-day' ), 10 );
				var target = ensureHandle( j );
				if ( ! target ) {
					return;
				}
				target.state.value = from.state.value;
				Array.prototype.forEach.call( target.rangesBox.querySelectorAll( '.cd-hours-range' ), function ( r ) {
					r.parentNode.removeChild( r );
				} );
				Array.prototype.forEach.call( from.rangesBox.querySelectorAll( '.cd-hours-range' ), function ( r ) {
					var sel = r.querySelectorAll( 'select' );
					target.addRange( parseInt( sel[ 0 ].value, 10 ), parseInt( sel[ 1 ].value, 10 ) );
				} );
				target.show();
				target.write();
				// A day that has just become a picker gets its own Copy to... button.
				if ( ! target.picker.querySelector( '.cd-hours-copyto' ) ) {
					var extra = el( 'button', { type: 'button', 'class': 'cd-hours-copyto', text: t( 'copyTo', 'Copy to\u2026' ) } );
					extra.addEventListener( 'click', function () { openPanel( j ); } );
					target.picker.appendChild( extra );
				}
				copied.push( names[ j ] );
			} );
			panel.hidden = true;
		} );
	}

	function init() {
		Array.prototype.forEach.call( document.querySelectorAll( '.cd-hours-field' ), enhanceField );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
	window.cdHoursInit = init;
}() );

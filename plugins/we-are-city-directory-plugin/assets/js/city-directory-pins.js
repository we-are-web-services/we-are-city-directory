/**
 * The map pin with a category icon (Phase 110): the owner's teardrop in a color, with a solid black icon in the
 * white circle. window.cdPins.url(color, glyph) returns a data: address for a Google Maps marker icon;
 * glyph is [width, height, path] of a Font Awesome Solid icon. The same drawing as CD_Map_Pins::svg() (PHP).
 */
(function (root) {
	'use strict';

	var cache = {};

	function svg(color, glyph) {
		var w = glyph[0];
		var h = glyph[1];
		var box = 19.5;
		var k = box / Math.max(w, h);
		var tx = (25 - (w * k) / 2).toFixed(2);
		var ty = (24.85 - (h * k) / 2).toFixed(2);
		return (
			'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 50 73" width="38" height="56">' +
			'<path fill="' + color + '" fill-opacity="0.74" d="M9.83,24.82A15.12,15.12,0,0,1,25,9.75V0A24.92,24.92,0,0,0,0,24.83c0,.32,0,.68.05,1.07A21.27,21.27,0,0,0,2.88,35L25,73V39.88A15.11,15.11,0,0,1,9.83,24.82Z"/>' +
			'<path fill="' + color + '" d="M25,0V9.75h0a15.07,15.07,0,1,1,0,30.13h0V73L47.12,35A21.27,21.27,0,0,0,50,25.9c0-.39,0-.75,0-1.07A24.92,24.92,0,0,0,25,0Z"/>' +
			'<circle fill="#fff" cx="25" cy="24.85" r="15.49"/>' +
			'<path fill="#000" transform="translate(' + tx + ' ' + ty + ') scale(' + k.toFixed(5) + ')" d="' + glyph[2] + '"/></svg>'
		);
	}

	function url(color, glyph) {
		var key = color + '|' + glyph[2];
		if (!cache[key]) {
			cache[key] = 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(svg(color, glyph));
		}
		return cache[key];
	}

	/** The icon name in a stored class such as "fa-solid fa-mug-hot", or '' (a Dashicon or nothing). */
	function nameFromClass(cls) {
		var m = /\bfa-(?:solid|regular|brands)\s+fa-([a-z0-9-]+)/.exec(cls || '');
		return m ? m[1] : '';
	}

	root.cdPins = { svg: svg, url: url, nameFromClass: nameFromClass };
	if (typeof module !== 'undefined' && module.exports) {
		module.exports = root.cdPins;
	}
})(typeof window !== 'undefined' ? window : this);

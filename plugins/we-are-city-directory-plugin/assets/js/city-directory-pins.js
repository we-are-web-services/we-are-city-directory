/**
 * The map pin with a category icon (Phase 110): the owner's teardrop in a color, with a solid black icon in the
 * white circle. window.cdPins.url(color, glyph) returns a data: address for a Google Maps marker icon;
 * glyph is [width, height, path] of a Font Awesome Solid icon, or (Phase 112, a Flaticon icon) [width, height, shapes, left, top] where
 * shapes is clean markup starting with "<" and left/top are the viewBox's corner. The same drawing as CD_Map_Pins::svg() (PHP).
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
			(String(glyph[2]).charAt(0) === '<'
				? '<g fill="#000" transform="translate(' + tx + ' ' + ty + ') scale(' + k.toFixed(5) + ') translate(' + (-(glyph[3] || 0)).toFixed(4) + ' ' + (-(glyph[4] || 0)).toFixed(4) + ')">' + glyph[2] + '</g>'
				: '<path fill="#000" transform="translate(' + tx + ' ' + ty + ') scale(' + k.toFixed(5) + ')" d="' + glyph[2] + '"/>') +
			'</svg>'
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
		var fi = /^fi:[a-z0-9]+(?:-[a-z0-9]+)*\/[a-z0-9]+(?:-[a-z0-9]+)*$/.exec(String(cls || '').trim());
		if (fi) {
			return fi[0]; // A Flaticon icon is its own name.
		}
		var m = /\bfa-(?:solid|regular|brands)\s+fa-([a-z0-9-]+)/.exec(cls || '');
		return m ? m[1] : '';
	}

	/** The glyph of a clean Flaticon file (CD_Flaticon::build_file()): [width, height, shapes, left, top], or null. */
	function glyphFromSvg(text) {
		var vb = /viewBox="(-?[0-9.]+) (-?[0-9.]+) ([0-9.]+) ([0-9.]+)"/.exec(text || '');
		var inner = /^<svg[^>]*>([\s\S]*)<\/svg>\s*$/.exec(text || '');
		return vb && inner ? [parseFloat(vb[3]), parseFloat(vb[4]), inner[1], parseFloat(vb[1]), parseFloat(vb[2])] : null;
	}

	root.cdPins = { svg: svg, url: url, nameFromClass: nameFromClass, glyphFromSvg: glyphFromSvg };
	if (typeof module !== 'undefined' && module.exports) {
		module.exports = root.cdPins;
	}
})(typeof window !== 'undefined' ? window : this);

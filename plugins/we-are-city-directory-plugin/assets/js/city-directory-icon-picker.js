/* global cdIconPicker */
/**
 * Icon picker (Phase 55): a live preview of whatever is in the icon text field, plus a
 * searchable grid of Dashicons and Font Awesome Free, with set filters (All, WordPress, Solid,
 * Outline, Brands, and Flaticon once packs are uploaded, Phase 112, with a pack filter). The grid is built the first time a picker opens, from lists CD_Icons supplies
 * (Dashicons inline, Font Awesome's ~2,000 icons fetched once as JSON and shared by every picker
 * on the page), so a screen with many pickers stays quick.
 *
 * The text field stays the real, submitted value — this only fills it in — so typing a class by
 * hand still works, and nothing breaks if this script doesn't load. A picker marked
 * data-cd-icon-sets="dashicons" (a type's admin menu icon) only offers Dashicons.
 */
(function () {
	'use strict';

	var DASH = /^dashicons-[a-z0-9-]+$/;
	var FA = /^fa-(solid|regular|brands) fa-[a-z0-9-]+$/;
	var FI = /^fi:[a-z0-9-]+\/[a-z0-9-]+$/;
	var LIMIT = 300;
	var data = window.cdIconPicker || { dashicons: [], faUrl: '', i18n: {} };
	var t = function (key, fallback) {
		return (data.i18n && data.i18n[key]) || fallback;
	};
	var faPromise = null;
	var flatPromise = null;
	var packList = [];

	/** Every icon as { cls, name, terms, set }, loading Font Awesome's list on first use. */
	function loadFlat() {
		if (!data.flatUrl || !window.fetch) {
			return Promise.resolve({ icons: [], packs: [] });
		}
		if (!flatPromise) {
			flatPromise = fetch(data.flatUrl, { credentials: 'same-origin' })
				.then(function (r) {
					return r.ok ? r.json() : { icons: [], packs: [] };
				})
				.then(function (idx) {
					var titles = {};
					(idx.packs || []).forEach(function (p) {
						titles[p.id] = p.title;
					});
					return {
						packs: idx.packs || [],
						icons: (idx.icons || []).map(function (row) {
							return { cls: 'fi:' + row[0] + '/' + row[1], name: row[2], terms: (titles[row[0]] || '').toLowerCase(), set: 'flaticon', pack: row[0] };
						})
					};
				})
				.catch(function () {
					return { icons: [], packs: [] };
				});
		}
		return flatPromise;
	}

	function loadIcons(withFa) {
		var dash = (data.dashicons || []).map(function (cls) {
			return { cls: cls, name: cls.slice(10).replace(/-/g, ' '), terms: '', set: 'dashicons' };
		});
		if (!withFa || !data.faUrl || !window.fetch) {
			return Promise.resolve(dash);
		}
		var flat = loadFlat();
		if (!faPromise) {
			faPromise = fetch(data.faUrl, { credentials: 'same-origin' })
				.then(function (r) {
					return r.ok ? r.json() : [];
				})
				.then(function (list) {
					var out = [];
					var styles = { s: ['solid', 'fa-solid'], r: ['regular', 'fa-regular'], b: ['brands', 'fa-brands'] };
					list.forEach(function (row) {
						row[1].split('').forEach(function (letter) {
							var style = styles[letter];
							if (style) {
								out.push({ cls: style[1] + ' fa-' + row[0], name: row[0].replace(/-/g, ' '), terms: (row[2] || '').toLowerCase(), set: style[0] });
							}
						});
					});
					return out;
				})
				.catch(function () {
					return [];
				});
		}
		return Promise.all([faPromise, flat]).then(function (both) {
			packList = both[1].packs;
			return both[0].concat(dash, both[1].icons);
		});
	}

	/** Markup for one icon: a Dashicons span or a Font Awesome <i>. */
	function iconEl(cls) {
		var el;
		if (DASH.test(cls)) {
			el = document.createElement('span');
			el.className = 'dashicons ' + cls;
		} else if (FI.test(cls)) {
			el = document.createElement('span');
			el.className = 'cd-flat';
			var u = 'url(' + (data.flatBase || '') + cls.slice(3) + '.svg)';
			el.style.webkitMaskImage = u;
			el.style.maskImage = u;
		} else {
			el = document.createElement('i');
			el.className = 'cd-fa ' + cls;
		}
		el.setAttribute('aria-hidden', 'true');
		return el;
	}

	function init(picker) {
		var input = picker.querySelector('input[data-cd-icon-input]') || picker.querySelector('input[name="icon"]');
		var fallback = picker.hasAttribute('data-cd-icon-default') ? picker.getAttribute('data-cd-icon-default') : 'dashicons-location-alt';
		var onlyDash = picker.getAttribute('data-cd-icon-sets') === 'dashicons';
		var preview = picker.querySelector('.cd-icon-preview');
		var toggle = picker.querySelector('.cd-icon-toggle');
		var panel = picker.querySelector('.cd-icon-panel');
		var search = picker.querySelector('.cd-icon-search');
		var setsWrap = picker.querySelector('.cd-icon-sets');
		var grid = picker.querySelector('.cd-icon-grid');
		var empty = picker.querySelector('.cd-icon-empty');
		if (!input || !preview || !toggle || !panel || !grid) {
			return;
		}
		var icons = null;
		var activeSet = 'all';
		var activePack = '';
		var packSelect = null;

		function valid(value) {
			return DASH.test(value) || (!onlyDash && (FA.test(value) || FI.test(value)));
		}

		function setPreview(value) {
			preview.innerHTML = '';
			var cls = valid(value) ? value : fallback;
			if (cls) {
				preview.appendChild(iconEl(cls));
			}
			Array.prototype.forEach.call(grid.children, function (option) {
				var on = option.getAttribute('data-icon') === value;
				option.classList.toggle('is-selected', on);
				option.setAttribute('aria-selected', on ? 'true' : 'false');
			});
		}

		function render() {
			if (!icons) {
				return;
			}
			var terms = (search ? search.value : '').toLowerCase().trim().split(/\s+/).filter(Boolean);
			var matches = icons.filter(function (icon) {
				if (activeSet !== 'all' && icon.set !== activeSet) {
					return false;
				}
				if (activeSet === 'flaticon' && activePack && icon.pack !== activePack) {
					return false;
				}
				var hay = icon.name + ' ' + icon.terms;
				return terms.every(function (term) {
					return hay.indexOf(term) !== -1;
				});
			});
			// The current icon first, so it's always visible to see what's chosen.
			var current = input.value.trim();
			matches.sort(function (a, b) {
				return (b.cls === current) - (a.cls === current);
			});
			var frag = document.createDocumentFragment();
			var limit = onlyDash ? matches.length : LIMIT; // WordPress's ~350 icons all fit.
			matches.slice(0, limit).forEach(function (icon) {
				var b = document.createElement('button');
				b.type = 'button';
				b.className = 'cd-icon-option' + (icon.cls === current ? ' is-selected' : '');
				b.setAttribute('role', 'option');
				b.setAttribute('aria-selected', icon.cls === current ? 'true' : 'false');
				b.setAttribute('data-icon', icon.cls);
				b.title = icon.name + (icon.set === 'dashicons' ? '' : ' (' + (icon.set === 'flaticon' ? icon.terms : t(icon.set, icon.set)) + ')');
				b.setAttribute('aria-label', b.title);
				b.appendChild(iconEl(icon.cls));
				frag.appendChild(b);
			});
			grid.innerHTML = '';
			grid.appendChild(frag);
			if (empty) {
				empty.hidden = matches.length > 0 && matches.length <= limit;
				empty.textContent = matches.length ? t('more', 'Showing the first %d. Search to find more.').replace('%d', LIMIT) : t('none', 'No icons match that search.');
			}
		}

		function buildSets() {
			if (!setsWrap || onlyDash) {
				return;
			}
			var sets = [['all', t('all', 'All')], ['dashicons', t('dashicons', 'WordPress')], ['solid', t('solid', 'Solid')], ['regular', t('regular', 'Outline')], ['brands', t('brands', 'Brands')]];
			if (data.flatUrl) {
				sets.push(['flaticon', t('flaticon', 'Flaticon')]);
			}
			sets.forEach(function (set) {
				var b = document.createElement('button');
				b.type = 'button';
				b.className = 'button button-small cd-icon-set' + (set[0] === activeSet ? ' is-active' : '');
				b.setAttribute('aria-pressed', set[0] === activeSet ? 'true' : 'false');
				b.setAttribute('data-set', set[0]);
				b.textContent = set[1];
				setsWrap.appendChild(b);
			});
			setsWrap.addEventListener('click', function (e) {
				var b = e.target.closest('.cd-icon-set');
				if (!b) {
					return;
				}
				activeSet = b.getAttribute('data-set');
				showPacks();
				Array.prototype.forEach.call(setsWrap.children, function (x) {
					var on = x === b;
					x.classList.toggle('is-active', on);
					x.setAttribute('aria-pressed', on ? 'true' : 'false');
				});
				render();
			});
		}

		// The pack filter, shown only on the Flaticon set (packs are known once the icons have loaded).
		function showPacks() {
			if (!setsWrap || activeSet !== 'flaticon' || !packList.length) {
				if (packSelect) {
					packSelect.hidden = true;
				}
				activePack = '';
				return;
			}
			if (!packSelect) {
				packSelect = document.createElement('select');
				packSelect.className = 'cd-icon-pack';
				var all = document.createElement('option');
				all.value = '';
				all.textContent = t('allPacks', 'All packs');
				packSelect.appendChild(all);
				packList.forEach(function (p) {
					var o = document.createElement('option');
					o.value = p.id;
					o.textContent = p.title + ' (' + p.count + ')';
					packSelect.appendChild(o);
				});
				packSelect.addEventListener('change', function () {
					activePack = packSelect.value;
					render();
				});
				setsWrap.parentNode.insertBefore(packSelect, setsWrap.nextSibling);
			}
			packSelect.hidden = false;
		}

		function openPanel(open) {
			panel.hidden = !open;
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
			if (open && !icons) {
				grid.textContent = t('loading', 'Loading icons…');
				buildSets();
				loadIcons(!onlyDash).then(function (list) {
					icons = list;
					render();
				});
			}
			if (open && search) {
				search.focus();
			}
		}

		toggle.addEventListener('click', function () {
			openPanel(panel.hidden);
		});

		input.addEventListener('input', function () {
			setPreview(input.value.trim());
		});

		grid.addEventListener('click', function (e) {
			var option = e.target.closest('.cd-icon-option');
			if (!option) {
				return;
			}
			input.value = option.getAttribute('data-icon');
			input.dispatchEvent(new Event('input', { bubbles: true }));
			input.dispatchEvent(new Event('change', { bubbles: true }));
			openPanel(false);
			toggle.focus();
		});

		if (search) {
			search.addEventListener('input', render);
			search.addEventListener('keydown', function (e) {
				// Enter in the search box would otherwise submit the whole form.
				if (e.key === 'Enter') {
					e.preventDefault();
					var first = grid.querySelector('.cd-icon-option');
					if (first) {
						first.click();
					}
				}
			});
		}

		picker.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && !panel.hidden) {
				openPanel(false);
				toggle.focus();
			}
		});

		setPreview(input.value.trim());
	}

	function initAll(root) {
		Array.prototype.forEach.call((root || document).querySelectorAll('[data-cd-icon-picker]:not([data-cd-icon-ready])'), function (picker) {
			picker.setAttribute('data-cd-icon-ready', '');
			init(picker);
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		initAll(document);
	});
	// Pickers added later (e.g. a field row added on the Custom Fields screen).
	window.cdInitIconPickers = initAll;
})();

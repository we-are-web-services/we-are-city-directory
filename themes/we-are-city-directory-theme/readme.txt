=== We Are City Hub Theme ===

Contributors: We Are Web Services
Tags: custom-background, custom-logo, custom-menu, featured-images, threaded-comments, translation-ready

Requires at least: 4.5
Requires PHP: 5.6
License: GNU General Public License v2 or later
License URI: LICENSE

The companion starter theme for the We Are City Hub plugin.

== Description ==

A minimal, unstyled starter theme built specifically to pair with the We Are City Hub
plugin (`plugins/city-directory` in this same repo) — the site template used to stand up a new
single-city hub. It's based on Underscores (_s), Automattic's well-known
starting-point theme: full WordPress template hierarchy (header/footer/page/single/archive/
search/404), a mobile navigation toggle, and no design opinions baked in, so the actual look of
each city's site is built on top of this rather than fighting against a pre-styled theme.

This theme carries no city-specific branding of its own — logo, colors, and every other
per-site setting live in that site's own WordPress database, never in this theme's code. See the
root README.md for the full multi-city deployment model this theme and plugin are built around.

== Installation ==

1. In your admin panel, go to Appearance > Themes and click the Add New button.
2. Click Upload Theme and Choose File, then select the theme's .zip file. Click Install Now.
3. Click Activate to use your new theme right away.

(For this project specifically, the theme is deployed by cloning the repo directly rather than
uploading a zip — see the root README.md's "Multi-city deployment model" section.)

== Frequently Asked Questions ==

= Does this theme support any plugins? =

Inherited from Underscores: support for WooCommerce and for Infinite Scroll in Jetpack (neither
is required or expected to be active for a city hub site). Its actual intended companion
is the We Are City Hub plugin in this same repo.

== Changelog ==

= 1.4.1 =
* On a page with a featured image, the page title now sits centred over the image in white (the white band above the photo is gone), and the photo's crop keeps the top of the picture so people's heads are not cut off.

= 1.4.0 =
* A page's featured image now runs edge to edge at the same shape as a listing page's photo (21:9, no taller than 560px, 4:3 on a phone), so the Add pages and any page given a featured image match.

= 1.3.10 and 1.3.11 =
* The theme is now called We Are City Hub Theme (1.3.10), and the Customizer panel "We Are City Hub Branding". 1.3.11 brings this readme and the translation template in line. Nothing about how the site looks or works changes; the folder and text-domain names are the same.

= 1.3.9 =
* Sky blue accent lines: a 1px line between the front page's sections and a 1px border on the map's filter bar.

= 1.3.8 =
* The thin red border on the bottom menu's pop-up (added in 1.3.7) is removed.

= 1.3.7 =
* One button look everywhere: no fully rounded (pill) buttons; the Contact Us and Web Services forms use the same primary-color buttons and white fields as the rest of the site; the 404 page and an empty search result use the site's own look (search box, buttons, links to the home page and each directory) instead of the WordPress default.

= 1.3.6 =
* On a phone the map's type switches no longer cover Google's street view and camera buttons.

= 1.3.5 =
* The front page's map fills its section edge to edge with no heading, and its type switches (Businesses, Non-Profits...) float inside the map. The bottom menu has 1px white dividers between its buttons and between the items of an open pop-up.

= 1.3.4 =
* Pages that start with the featured header image (About Us, FAQ, Contact Us) lose about 56px of white between the image and their first heading.

= 1.3.3 =
* The featured block's name sits over the image in the bottom right (with plugin 0.68.0) and the white gap under it is gone: on the front page the first band sits flush under the image.

= 1.3.2 =
* The events calendar keeps its own navy border and month bar (it no longer gets the soft-card look). Needs plugin 0.67.1.

= 1.3.1 =
* The bottom menu is the same blue as the header, with white labels (its pop-ups too, and a red line marks the current page). Category tiles are filled with the same blue as the buttons, red on hover.

= 1.3.0 =
* Less white: the front page's sections become alternating light and gray bands (they are made when the page is shown; the page's saved content is not changed), cards are white with a soft shadow, buttons are filled. Listing pages get a crisper look: small corners, thin borders, red buttons and pale blue boxes. Colors are CSS variables at the end of style.css.

= 1.2.14 =
* A page with no footer ends with some room above the bottom bar, instead of its last line sitting right against it.

= 1.2.13 =
* The footer credit line ("Proudly powered by WordPress | Theme: ...") is removed. A site with no footer menu no longer draws a footer at all.

= 1.2.12 =
* Links no longer turn purple once visited: a visited link keeps the same color as an unvisited one, card titles included.

= 1.2.11 =
* A listing page's photo runs edge to edge under the site header, like the front page's featured block; the title, category pills and contact tiles stay at the content width. Needs plugin 0.66.0.

= 1.2.10 =
* Repair release: puts back two theme files that were left empty in 1.2.9 (pages showed an error). Same changes as 1.2.9.

= 1.2.9 =
* A page that starts with the featured block no longer shows its title bar above it (About Us, FAQ, Contact Us, like the front page). The title stays in the page for screen readers.

= 1.2.8 =
* Directory archive pages (Businesses, Non-Profits, Events, Points of Interest, Posts, and their category and tag pages) show the featured business header at the top, full width like the front page. Needs plugin 0.62.0.

= 1.2.7 =
* One menu: the fixed bottom menu now looks like the footer menu did (16px text in the primary color, no little arrows), with its pop-ups unchanged. Leave the footer menu location empty so the menu is not shown twice.

= 1.2.6 =
* Front page: the featured image sits flush under the header (a white strip of about 24 px between them is gone).
* Bottom menu: the labels and the pop-up items are dark again. With a colored header band they had turned white on the white bar, so only the current page showed. The bar is also at least 48 px tall.

= 1.2.5 =
* The "All Businesses" / "All Events" link under a section is centered (the plugin's own style leaves it at the right).

= 1.2.4 =
* The stylesheet and scripts now take their cache-busting version from the theme's own version number, so a visitor's browser fetches the new stylesheet after an update. (It was fixed at 1.1.0.)
* The "No listings found" note inside a section is a quiet, centered grey box. This style moved here from the plugin (0.57.1), which now only changes behavior.

= 1.2.3 =
* Footer: centered, with a thin top rule and steadier spacing; front-page section headings get consistent spacing.

= 1.2.2 =
* Page width: on a wide screen the content sits in a centered column (1200 px) with side gutters instead of running to the browser's edges. "Full width" blocks such as the front page's featured slide still go edge to edge.

= 1.2.1 =
* Customizer > We Are City Hub Branding > "Search strip on the front page": show or hide the search form the front page shows under the header. On by default.
* The front page's own title is no longer drawn (still there for screen readers).

= 1.2.0 =
* Customizer > We Are City Hub Branding > "Header on a color band": the header on a band of the Primary / Brand Color with a centered logo and white text. Off by default.

= 1.0 =
* Forked from Underscores (_s) and rebranded for the We Are City Hub project.

== Credits ==

* Based on Underscores https://underscores.me/, (C) 2012-2020 Automattic, Inc., [GPLv2 or later](https://www.gnu.org/licenses/gpl-2.0.html)
* normalize.css https://necolas.github.io/normalize.css/, (C) 2012-2018 Nicolas Gallagher and Jonathan Neal, [MIT](https://opensource.org/licenses/MIT)

# Browser-only favourites (thumbs-up): plan

Status: **built as plugin 0.55.0 (Phase 62 in README.md).** David's answers, 2026-10-16: the button is a thumbs-up icon alone (no word) that changes colour when picked; on by default everywhere (site switch in Settings, per-display setting); a Favourites page among the self-building standard pages; a cap of 100; a small thumbs-up over the corner of the photo. The plan below is kept as proposed.

From `docs/geodirectory-parity.md`: favourites are **to build**, as David decided on 2026-10-15:
- **Browser-only.** No account, no login, no profile, nothing about the visitor stored on the server, and **no logged-in or account-synced version, ever**.
- **A thumbs-up icon, not a heart.**

GeoDirectory's own favourites need a logged-in user (they are saved to the user's profile). This plan is the opposite on purpose.

## What the plugin already has that this reuses

- **Recently Viewed (Phase 49)** is the same shape: the visitor's own list kept only in the browser's local storage (`cd_recently_viewed`), a hidden section on the page, and a small server route (`/city-directory/v1/recent?ids=...`) that returns the listing cards for those IDs. Favourites copies that design, so there is nothing new to learn or to secure.
- **Cards** (`templates/listing-card.php`) already have an actions row (`Directions`, `Show on map`) and a photo area; the button joins that pattern.
- **Icons:** the bundled Font Awesome (7.3.1) has `fa-thumbs-up` in outline and solid. Drawn through `CD_Icons::html()`, as the plugin's rule requires.
- **One settings list** (`CD_Listing_Display::schema()`) feeds blocks, shortcodes, the Shortcode Builder and Divi modules, so a setting added there appears in all of them.

## What visitors see

1. **A thumbs-up button on every listing card** (next to Directions / Show on map) **and on the listing page.** Outline when not picked, solid and highlighted when picked. A click picks or unpicks it. It never opens the listing (the card is a link; the button stops that).
2. **A "My favourites" page** (`[cd_favourites]`, with a block, a Divi module and a Shortcode Builder entry) that lists the picked listings as cards, using the usual display settings (grid, columns...). With none picked it shows a friendly line: "You haven't picked any favourites yet. Tap the thumbs-up on a listing to keep it here." Under the list: "Saved in this browser only."
3. **Listing pages built from a Page** (like jchctx.org's) get a `[cd_listing_favourite]` tag so the button can be placed in the design; the built-in single template includes it automatically.

## How it works

- **Storage:** local storage key `cd_favourites`, a list of `{id, type}`, newest first, capped (100 proposed). If the browser blocks storage (private window), the thumbs-up button is not shown rather than pretending to save.
- **Showing the saved cards:** the page asks a new route `/city-directory/v1/favourites?ids=...` (same code path as `/recent`) for the cards. IDs that are no longer published are ignored, and the browser drops them from its list.
- **State on cards:** pages stay cacheable; the button's picked/not-picked look is applied by the script after the page loads, from the browser's list. Several tabs stay in step (the `storage` event).
- **Accessible:** a real `<button>` with `aria-pressed`, a text label for screen readers, works with Enter and Space.
- **No counts.** Nothing is shared between visitors, so there is no "12 people like this" and no sorting by favourites.
- **Privacy:** nothing is sent to or kept on the server, so the Phase 50 privacy tools need no change (to be re-checked when built).

## Settings and existing sites

- A site-wide switch, **Settings, "Favourites (thumbs-up)"**, and a per-display setting `show_favourite` in the shared settings list (like `show_address`), so a block or shortcode can hide it.
- **Existing sites are not changed by the update.** The switch is **off** on a site that already has the plugin (so jchctx.org does not suddenly show thumbs-ups on every card) and **on** for new installs. Turning it on is one checkbox.
- **My favourites page:** added to the standard pages (`favourites`, title "Favourites", adopted or created the same way as the others) so a new site has it; on an existing site it is created at the update but is not linked anywhere.

## Version, files and testing

- Plugin 0.55.0. New `CD_Favourites` class, `assets/js/city-directory-favourites.js`, a block, a Divi module, the `[cd_favourite]`/`[cd_favourites]` shortcodes and the `[cd_listing_favourite]` tag; edits to the card template, the single template, the settings list and the standard pages. README: a new phase and the parity checklist updated.
- **Tests, on a fresh WordPress (SQLite) driven by a headless browser** (Chromium, as in the earlier phases), plus `php -l`: the thumbs-up on a card and on a listing page; picked state survives a reload and a second tab; the My favourites page lists the picked listings and updates when one is un-picked; empty state; an unpublished or deleted listing drops out; clicking the button does not open the listing; keyboard use and `aria-pressed`; blocked storage hides the button; block, shortcode and tag give the same result; the switch off means no button anywhere; an existing-site update leaves the switch off.
- **Not verifiable without a real device:** how it looks and feels on a phone, and in a particular theme.

## Decisions needed from David

1. **Wording on the button.** A thumbs-up alone, or with a word? Suggested: icon with the word **"Favourite"**, and "Favourited" once picked. (A thumbs-up usually means "like", so a word avoids confusion.)
2. **Default:** off on existing sites and on for new installs (recommended), or on everywhere, or off everywhere?
3. **My favourites page:** add it to the standard pages (recommended), or leave it for the owner to make?
4. **Cap:** 100 saved listings (recommended), or more, or fewer?
5. **Where on the card:** next to Directions / Show on map in the actions row (recommended), or as a small thumbs-up over the corner of the photo? Listing pages: next to the title.

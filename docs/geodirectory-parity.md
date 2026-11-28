# GeoDirectory parity checklist

Written 2026-10-15 at David's request: "I want We Are City Directory to have as much of what GeoDirectory has."

## How to read this

- **Scope rule (David, 2026-10-15):** parity stays inside the City Directory's own scope: **one city, one website, one product**. Multi-city, multi-location, franchise and chain-branch features are ruled out (see `CLAUDE.md`, "Product scope"). They are listed at the bottom as *not wanted*, not as gaps.
- **Where GeoDirectory's side comes from:** the plugins' own readme files and file lists, read through the plugin editor on jchctx.org (GeoDirectory core 2.8.191, plus the Events, Custom Post Types, Location Manager, Marker Cluster and Custom Map Styles add-ons), and the core installer and uninstall code. **None of it was seen running**: the plugins were switched off and could not be switched on, so a feature that only shows in the live admin screens may be missing from this list.
- **Where the City Directory's side comes from:** the phase titles in `README.md` and a search of the plugin code. **Not re-tested.** A status of "has it" means a phase says so, not that it was checked again today.
- **Status:** **Has** (built), **Partly** (built, but narrower or not compared in detail), **Missing** (not found in the code, and **no decision recorded**: never discussed), **Left out on purpose** (David decided against it earlier: README, "Considered and left out", from the roadmap agreed 2026-09-27, or another recorded decision), **Held** (decided to wait), **Not wanted** (outside the scope rule).
- **"No decision recorded" means none in `README.md`, `CLAUDE.md` or `docs/`.** A decision made only in conversation would not show up here; David may remember one.
- **Correction, 2026-10-15:** the first version of this list marked several items "Missing" that were already decided against. They are now marked **Left out on purpose**, with the reason the README gives. David was asked about each of them again and confirmed they stay left out (see "Earlier decisions: all confirmed").
- Premium add-on names are GeoDirectory's own; as far as David knows they are paid AyeCode products. The core plugin is free.

## 1. Top priority: standard pages that build themselves (built: Phase 61, plugin 0.54.0)

**GeoDirectory:** on install (and again if they are missing) its installer creates **seven pages** with default content and remembers each page's ID in its settings: Add Listing (`add-listing`), Search page (`search`), Terms and Conditions, Location (`location`), and three template pages (GD Archive, GD Archive Item, GD Details). A site owner never builds them.

**City Directory today: Missing.** The plugin has a shortcode or block for each of these, but it creates no pages; a new city site needs each page made by hand (found moving jchctx.org, where they were reused from GeoDirectory's pages). David's decision: **they should build themselves, with no button to press.**

Suggested design (to agree before building):

- **When:** on plugin activation, and on every plugin update, "create what is missing". Safe to run repeatedly.
- **Which pages** (one shortcode set each): Add Listing `[cd_submit_listing]`; Search `[cd_search_form]` + `[cd_listings use_current="yes"]`; a Browse/Map page (the single-city answer to GeoDirectory's Location page) `[cd_search_form]` + `[cd_map]` + `[cd_listings]`; Login `[cd_login]`; My Subscription `[cd_my_subscription]` (only when a paid package exists); Terms and Conditions (placeholder text; the plugin already has a "terms page" setting).
- **Detail and archive pages are not needed**: the built-in single and archive templates already work without any page (a type's "Use the built-in template" setting). GeoDirectory needs its three template pages because it has no built-in layout; the City Directory does.
- **Never overwrite or delete.** If a page with that slug or shortcode already exists, adopt it. If an owner deletes one, recreate it only after a plugin update, and say so in the admin. Record each page's ID in a plugin option (for example `cd_page_add_listing`).
- **Lesson from GeoDirectory's uninstall code:** it force-deletes every page it created, including ones the owner has since filled with other content (this is why removing it from jchctx.org needs care). The City Directory's uninstall must **never delete pages**.
- **Not verified:** the exact page list and titles; that adopting a page by slug is always right; how this should behave on a site that already has pages with these names.

## 2. Listings, forms and fields

| GeoDirectory feature | Status | Notes |
|---|---|---|
| Front-end Add Listing form builder with many field types | Partly | Phases 38-39, 50: field master list, per-type form editor, fields per package, image rules, map pin. GeoDirectory advertises "40+" field types; the count was not compared. |
| Extended opening hours, Open Now, temporarily closed | Has | Phase 47 |
| Conditional ("show-if") fields | Has | Phase 50 |
| Custom Post Types add-on (unlimited listing types, each with own fields, categories, tags) | Has | Phases 4, 38; types made in the plugin ("Custom Post Types") |
| "Location-less" listing types (online businesses, websites) | Partly | Private Address (Phase 17) and address-less types on jchctx.org; not tested as a full "no location" type |
| Frontend edit, owner dashboard (My Listings) | Has | Phase 7 |
| Owner delete, field history / post revisions | Has | Phase 51 |
| Listing moderation | Has | `cd_require_moderation` setting |
| Duplicate alert while submitting (add-on) | Missing | No decision recorded. Only a "report a duplicate" option on the Report form (Phase 49). |
| Per-user listing limits | Replaced by posts per week | Phase 71 (plugin 0.59.0): the listing limits of Phase 70 were removed; each package has "Posts per week" for updates posted from a listing (0 = unlimited). Listings stay unlimited. It takes over the old User Posts Limit plugin's rule. |
| Setup wizard, sample data, maintenance tools | Left out on purpose | README lists "GeoDirectory's setup wizard, sample data and maintenance tools" as considered and left out. Settings export/import (Phase 51) covers copying one city's setup to the next. |
| Classifieds statuses, "Big Data" mode | Left out on purpose | README, considered and left out |
| Details-tab builder (tabs on a listing page) | **Confirmed left out** | David, 2026-10-15: does not want tabs on a listing page and never used them with GeoDirectory |
| Posting a listing while logged out | Left out on purpose | README: contradicts Phase 7 (mandatory registration) |

## 3. Search, maps and browsing

| GeoDirectory feature | Status | Notes |
|---|---|---|
| Proximity ("near me") and radius search | Has | Radius search is part of the core (Phase 1); Phases 14, 27, 43 |
| Searching custom fields | Has | Phase 8 |
| Advanced Search Filters add-on (any custom field as a filter, AJAX, smart autocomplete) | Partly | Searchable custom fields and Places autocomplete; a per-field filter builder was not found |
| A-Z search, "Best of" lists | Missing | No decision recorded. (Sorting A-Z already exists: Phase 22, Phase 45.) |
| Google Maps | Has | Phases 14, 27, 46 |
| OpenStreetMap option | Left out on purpose | README: "Real sites will have a Google key." |
| Marker Cluster add-on | Has | Phase 16 |
| Custom Map Styles add-on (colour pickers, Snazzy presets) | Missing | No decision recorded |
| Category and tag browsing pages and displays | Has | Phases 5, 46 |
| Next / previous listing | Has | `[cd_listing_next_prev]` |
| Recently viewed | Has | Phase 49 |
| Favourites / saved listings | **Built, Phase 62 (plugin 0.55.0)** | Earlier left out ("the owner doesn't want the extra user features"); reversed for a version with **no account and no login**: kept in the visitor's own browser, like Recently Viewed. **Thumbs-up icon, not a heart** (David). GeoDirectory's own favourites need a logged-in user (its code saves them to the user's profile and does nothing when nobody is logged in). |

## 4. Reviews, trust and messaging

| GeoDirectory feature | Status | Notes |
|---|---|---|
| Reviews and star ratings | Has | Phases 2, 35, 49 (per type) |
| MultiRatings add-on (several rating categories, photos in reviews) | Missing | No decision recorded |
| Recent Reviews block, star styles, one review per user | Held | README: held until reviews are switched on for a type |
| Contact the listing owner | Has | Phase 31 (built-in form; GeoDirectory needs a form plugin) |
| Claim Listing Manager add-on | Has | Phases 6, 42 |
| Report a listing | Has | Phase 49 |
| reCAPTCHA add-on | Has | Phase 18 (v3) |
| Badges | Has | Phases 19, 47 |
| Automatic rule-based badges beyond Claimed | Left out on purpose | README, considered and left out |

## 5. Money

| GeoDirectory feature | Status | Notes |
|---|---|---|
| Pricing Manager add-on (paid packages, per-package features, invoices) | Partly | Stripe packages, upgrades and downgrades (Phases 3, 37, 40, 52, 53). The Stripe-hosted side (payment, 3D Secure, proration) is unverified. Invoices and taxes were not compared. |

## 6. Events

| GeoDirectory feature | Status | Notes |
|---|---|---|
| Events add-on: events type with start and end, recurring events, calendar | Has | Phases 9, 28 |
| Recurrence options (daily, weekly, monthly, yearly, intervals 1-30, custom dates) | Partly | "Recurring dates" exist; whether every GeoDirectory option exists was not compared |
| Upcoming / today / past event lists, events on a map | Partly | Month calendar and listing displays; the exact filters were not compared |

## 7. Import, export and integrations

| GeoDirectory feature | Status | Notes |
|---|---|---|
| CSV import and export of listings | Has | Phase 12 (upload, preview, map columns) |
| CSV import of categories and reviews, re-import to update | Partly | Listings only were confirmed; categories travel in Settings export (Phase 51) |
| Social Importer add-on (Facebook, Google, Yelp, Trip Advisor, one at a time) | Partly | Bulk Google Places import (Phase 24); Facebook is outbound auto-post (Phase 15), not an import |
| WP All Import add-on | Missing | No decision recorded |
| REST API with API keys | Left out on purpose | README: "an API-key REST API" considered and left out. The plugin's own routes exist for its own use. |
| Structured data and SEO templates | Has | Phase 48 |
| Privacy export and erase tools | Has | Phase 50 |
| Editable notification emails | Has | Phases 25, 50 |

## 8. Design and page builders

| GeoDirectory feature | Status | Notes |
|---|---|---|
| Works with any theme; Gutenberg blocks | Has | Phases 5, 46, 56 |
| Divi | Has | Phases 21, 57 (native modules) |
| Elementor, Bricks, Beaver Builder, Breakdance | Left out on purpose | Phase 21 and the README: Divi is the only builder in use, so Elementor was deliberately never built; "Elementor/Bricks support" is on the left-out list. Shortcodes work in all of them. |
| Template pages built from a page builder | Has | Phase 5 (assigned Pages, dynamic tags); a sample-listing preview on those pages is not built (GeoDirectory fills them with a sample listing) |
| Sidebar widgets | Partly | Blocks and shortcodes only; the classic widget screen was not compared |
| 40+ widgets, shortcodes and blocks | Partly | 35 shortcodes and 12 blocks; the lists were not compared one by one |
| Per-site branding (colours, logo) | Has | Phases 20, 26 |

## 9. Community extras (not needed yet, listed so they are not lost)

| GeoDirectory add-on | Status | Notes |
|---|---|---|
| BuddyPress integration | Missing | No decision recorded; for David |
| List Manager (users make public lists) | Missing | No decision recorded; for David |
| Compare Listings | Missing | No decision recorded; for David |
| Embeddable Ratings Badge | Missing | No decision recorded; for David |
| Multilingual (WPML, Polylang) | Not checked | Not compared |

## 10. Not wanted (outside the single-site, single-city scope)

- **Location Manager** (many countries, regions, cities, neighbourhoods; per-location SEO pages): ruled out.
- **Franchise Manager** (one listing in many locations): ruled out.
- Anything that runs several directories from one install (WordPress Multisite): ruled out; each city is its own install.
- **Events RSVP / ticketing** (a "who's coming" list, calendar export, ticketing): ruled out by the owner, 2026-09-11 (README, "Not yet built").
- **Location-based permalinks and multi-city settings**: out of scope (README, left-out list).

## Earlier decisions: all confirmed (David, 2026-10-15)

These were decided against earlier (README, "Considered and left out"). David was asked again, because the goal had widened to "as much of what GeoDirectory has", and **kept every earlier decision: they stay left out.**

1. OpenStreetMap option: stays left out (real sites will have a Google key).
2. Setup wizard and sample data: stays left out (the settings export/import already helps a new city).
3. Per-user listing limits: stays left out (no limit wanted).
4. A REST API with keys: stays left out.
5. Elementor, Bricks and other builders: stays left out (Divi only; shortcodes work in all of them).
6. Classifieds statuses and Big Data mode: stay left out.

Settled the same night: favourites are **to build** (browser-only, thumbs-up icon, no login or account option for visitors, ever); the details-tab builder is confirmed left out.

## Suggested order (for David to change)

Only items with no earlier decision, plus the two items David asked for directly (the standard pages and favourites):

1. Standard pages that build themselves (section 1).
2. Browser-only favourites with a thumbs-up icon (see below).
3. Duplicate alert while submitting.
4. Custom map styles.
5. Multiple rating categories (and the held review extras when reviews are switched on).
6. A-Z search and per-field search filters.
7. Community extras (lists, compare, ratings badge, BuddyPress) if wanted.

Each item would be its own phase, branch and pull request, with the "Verified / not verified" write-up the README already uses.

## Favourites: what David asked for (2026-10-15)

- **Browser-only:** no profile, no login, nothing about the visitor stored on the server. The saved listing IDs live in the visitor's own browser (local storage), the way Recently Viewed already does.
- **Icon: a thumbs-up, not a heart.** Font Awesome is already bundled with the plugin and theme (Phase 55), so a thumbs-up icon is available; confirm the exact icon and its filled/unfilled look when building.
- **Likely pieces (to agree before building):** the thumbs-up button on listing cards and the listing page; a "My favourites" block and shortcode that lists the saved ones; the same settings pattern as the other displays (`CD_Listing_Display::schema()`); a plain-language note that favourites stay on this browser and device.
- **What visitors give up:** they stay on one browser and device; clearing browsing data or a private window loses them; they can't be emailed or shared.
- **No account option, ever (David, 2026-10-15):** no login, profile or account-synced favourites for visitors. Favourites stay browser-only.
- **Not verified:** nothing is built or tested; the privacy tools (Phase 50) would need no change if nothing is stored on the server, but that should be re-checked when it is built.

**Built 2026-10-16 (Phase 62):** David's answers were a thumbs-up icon alone that changes colour, on by default, a Favourites page among the standard pages, a cap of 100, and a small thumbs-up over the corner of the photo. Not verified: a real theme, Divi, a phone.

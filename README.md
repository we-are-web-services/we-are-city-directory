# We Are City Directory

A GeoDirectory-style WordPress listing directory, built as a plugin (`plugins/we-are-city-directory-plugin`)
rather than a theme, so it works with any theme via template overrides — same pattern GeoDirectory
itself uses.

**Product scope, stated directly by the owner:** this is a **single-city, single-website**
directory — one deployment per city, highlighting locally owned and operated businesses,
non-profits, and similar. Not a multi-tenant/multi-city platform and not a place for chains or
franchises to list every branch — **franchise mode is explicitly out of scope**, not just
deferred (see "Not yet built" below). Keep this in mind when scoping future features: prefer
depth for a single local directory (richer per-listing data, better local discovery/search) over
breadth toward running many directories or multi-location brands from one install.

## Parked discussions

- **The WAWS hub** — one place to run the business with Claude (code, live sites, WHMCS, WHM,
  Drive). The plan and setup now live in the `waws-hub` repo (`docs/hub-plan.md`), not here.
- **Claude working directly on live WordPress sites** — parked 2026-09-28; the notes now live in the `waws-hub` repo (`docs/parked-live-site-access.md`).

## Known gaps & follow-ups

A running list of things deliberately deferred or still unverified — add to this whenever
something ships without being fully checked out, remove an item once it's actually resolved.

- **Flaticon icons (Phase 112) were never run in a real WordPress**: the cleaner, importer, pin drawing and both pickers were tested outside WordPress (stubs and test pages). Still to check on a real site: the upload and remove forms, `ZipArchive`, the uploads folder, the front-end map and category lists, and the badge and custom-field screens. Flaticon's free license needs a credit and forbids handing the icons out: the plugin must never bundle them.

- **Slides on the Featured Listing block (Phase 63)** are verified in a real WordPress with a browser, but not through the media-library dialog by hand, on a touch device, in Divi, or in other themes (see Phase 63).
- **GeoDirectory parity (David, 2026-10-15): "as much of what GeoDirectory has", inside the single-city, single-site scope.** The checklist, with what is built, partly built, missing and ruled out, is `docs/geodirectory-parity.md`. ~~**First item: the standard pages should build themselves on activation and update, with no button, and the uninstall must never delete pages.**~~ **Closed, Phase 61.** ~~Next: browser-only favourites (thumbs-up, no login).~~ **Closed, Phase 62.** The Divi module for Favourites and a real theme are unverified (see Phase 62).
- **Found moving the first real site (jchctx.org, a Divi site, 2026-10-14), not yet fixed:**
  - ~~**A detail page built from a Page doesn't load the plugin's scripts or styles.** When a type's
    Single Page is an assigned Page, `CD_Assets::should_load()` only looks for the older shortcodes
    (`cd_listings`, `cd_map`, `cd_search_form`, …) in that Page's content. A Page made only of the
    per-listing tags (`[cd_listing_map]`, `[cd_listing_gallery]`, …) loads nothing: no map, photos
    stacked instead of a slider, no styling. Workaround used on the site: a hidden `[cd_tags]` in the
    Page. The fix is to treat any `cd_listing_*` tag (and the Divi equivalents) as a reason to load.~~ **Closed, Phase 58.**
  - ~~**A card's address line can be just a comma.** For a listing with no address, the card builds the
    line from empty parts and shows "," (a listing with a city but no street shows ", City"). It
    should show nothing when the street is blank. Workaround: `show_address="no"` on types without
    addresses.~~ **Closed, Phase 58.**
  - ~~**An assigned archive Page has no tag for the type's name**, so one shared archive Page can't
    title itself ("Places", "Stories"); the site uses one small Page per type. A `[cd_archive_title]`
    tag would let one Page serve every type.~~ **Closed, Phase 58.**
  - The CSV import has no latitude/longitude columns, so pins come from geocoding the address
    (placeholder addresses land at the county centre); pins were corrected by hand.
  - Other things not seen on that site, and the full record: the `waws-hub` repo's
    `docs/jchctx-city-directory-move.md`.

- **Very little real browser testing has happened.** Most phases (map/search, reviews, paid
  packages) have only been verified via `curl`/`wp-cli` against the real dev environment — never
  clicked through in an actual browser. Exceptions so far: Phases 27, 29, 30, 38 and 39 were driven in
  headless Chromium via Playwright (Phase 27 against a stand-in for Google), and the owner confirmed
  the plugin's GitHub auto-update works on a real site in a real browser (see Phase 23). In particular the Google Maps
  integration (map rendering, marker clustering, and every Places Autocomplete search box —
  the original search-form location field, plus Phase 14's Settings city-search and submission/
  edit address-search) has never been exercised with real predictions at all, since no Google
  Maps API key has been added to Settings yet. Phase 14's, Phase 16's, and Phase 17's own writeups
  cover exactly what could and couldn't be verified without one. Phase 27 moved every search box
  onto Places API (New) and tested its own dropdown in real headless Chromium, but against a
  stand-in for Google's library, so real suggestions still need a real key.
- **Stripe's real hosted side is unverified.** The webhook activation logic, package CRUD, and
  checkout page markup are all verified — but actual payment confirmation, 3D Secure, and the
  proration math on plan changes need real Stripe test-mode keys in Settings → Stripe (Paid
  Packages), plus the webhook URL shown there added to the Stripe Dashboard. Phase 52's "ends on
  the free package" flows (end-of-period cancel, Keep My Plan, failed payments dropping to free)
  were only run against a stand-in for Stripe, as were Phase 53's paid-to-paid changes (scheduled
  downgrades, pay-first upgrades, 3D Secure on an upgrade, the new preview endpoint).
- **Phase 38's Embedded Video field has never embedded a real video.** It uses WordPress's own
  oEmbed (`wp_oembed_get()`), which needs outbound access to YouTube/Vimeo; this test environment
  has none, so only the fallback (a plain link when a URL can't be embedded) was seen working. See
  Phase 38 below.
- **Phase 51's owner delete hasn't canceled a real Stripe subscription.** Deleting a paid
  listing cancels its subscription first through the existing `CD_Subscriptions::cancel()` and
  stops if Stripe refuses, but with no Stripe keys here only unpaid listings were deleted for real.
  The settings file was also only round-tripped on one install, not into a real second city's
  site. See Phase 51 below.
- **Phase 46's map behavior has only run against a stand-in for Google Maps.** The Map block's
  type switches, category filter, category-colored pins, lazy loading and "Show on map" were
  driven in headless Chromium against a scripted stand-in; the real tiles, markers and
  clustering still need a real key. See Phase 46 below.
- **Phase 45's Divi settings panels haven't been opened in a real Divi.** The Listings and
  Featured Spotlight modules now build their fields from the shared settings list; the field
  definitions and the conversion of saved values were checked by calling the code, but no Divi
  install exists here. The block editor, Shortcode Builder, carousel and layout buttons were
  driven in headless Chromium. See Phase 45 below.
- **Phase 57's Divi Listing Field module hasn't been opened in a real Divi.** Its fields, the
  way it registers and what it renders were checked by calling the code with a stand-in for
  Divi's module class; the settings panel, the "show only for this choice" fields and the
  builder placeholder still need a real Divi (the owner's one Divi client). See Phase 57 below.
- **Phase 39's map pin has only run against a stand-in for Google Maps.** "Set Address on Map",
  the draggable pin and the Latitude/Longitude sync were driven in headless Chromium against a
  scripted stand-in (no API key here), so the real map tiles, real geocoding of a typed address and
  real marker dragging still need a real key. The new admin screen and forms were also only seen
  under a default theme (Twenty Twenty-Five), not under Divi. See Phase 39 below.
- **Phase 24's Google Places import and AI descriptions are unverified against real APIs.** No
  real Google Maps or Anthropic API key exists in this environment — every request/response shape
  was traced against real code paths, but an actual search-preview-import round trip, and whether
  Claude's written descriptions read well, both need real keys in Settings. See Phase 24 below.
- ~~Sites installed before the move to `we-are-web-services` still check the old `tigred24/…`
  update URLs.~~ **Not applicable (owner, 2026-09-25): there are no live sites yet**, so every
  install will start from plugin 0.22.0+ / theme 1.0.2+, which already point at the new org. Still
  true for every future site: the Settings → Automatic Updates token must be a fine-grained token
  created while signed in as `we-are-web-services`, the account that owns the repos (a token made
  under a different account, like `tigred24`, can't read them).
- ~~`max_photos` was dropped from package features before it was ever added — there's no
  photo-gallery feature to cap yet.~~ **Closed, Phase 19.** A real multi-photo gallery
  (`CD_Gallery`) now exists, capped per listing by its package's `max_photos`; see Phase 19 below.
- ~~Custom Fields' "Searchable" checkbox does nothing yet.~~ **Closed, Phase 8.** Now filters
  search results (exact-match for Dropdown/Price Range, partial-match for everything else);
  Checkbox and Weekly Hours fields are excluded since there's no sensible way to filter by either.
  ~~Still only filters — a searchable field still can't be chosen as a *sort* option the way
  rating/title/date already can.~~ **Closed, Phase 45** — each type's Sorting & Layout screen can
  sort by any text, number, date, time, price range, dropdown, radio or checkbox field.
- ~~A directory type's admin list screens are the plain generic ones WordPress gives any CPT —
  no per-type list-table columns, no read-only custom-field display.~~ **Closed, Phase 10.**
  Every directory type's `edit.php` list now shows one real, sortable column per custom field
  (Weekly Hours excluded — no sensible single-column display or sort order for a JSON blob).
- ~~The Events-specific behavior GeoDirectory's own Events add-on has is not built.~~ **Closed,
  Phase 9** — recurring dates and a real month-view calendar are built, matching what
  GeoDirectory's own Events add-on actually does. RSVP and ICS/calendar export were deliberately
  *not* built (GeoDirectory's own Events add-on doesn't include RSVP either — a real
  course-correction from what this bullet originally said Phase 5 had scoped). "Upcoming vs.
  past" auto-filtering on the regular search/archive pages is still genuinely unbuilt — the
  calendar itself is the "what's coming up" view instead.
- ~~**The Shortcode Builder's classic-editor button is effectively dormant on this (and most modern)
  WordPress sites.** It only appears inside a genuine `wp_editor()` instance, and the block editor
  — the default for Pages/Posts here — doesn't render one at all.~~ **Closed, Phase 57.** The block
  editor now has its own way in (⋮ menu → "City Directory Shortcode", which inserts a Shortcode
  block), the classic-editor pop-up only loads where a classic editor actually is, and Divi gained
  a Listing Field module for the listing-page shortcodes. See Phase 57 below.
- ~~No real Divi module or Elementor widget integration.~~ **Closed for Divi, Phase 21** — the
  owner confirmed Divi is the only page builder actually in use (this project is his alone), so
  Elementor was deliberately never built. See Phase 21 below, including exactly what could and
  couldn't be verified without a real Divi installation in the dev environment.
- ~~`wp_die()` calls without an explicit HTTP status code, found across several earlier phases
  (`CD_Directory_Types`, `CD_Custom_Fields`, `CD_Packages`).~~ **Closed, Phase 8.** Every remaining
  bare `wp_die()` across the whole plugin now passes an explicit `response` (403 for
  "not authorized," 404 for "not found," 400 for validation/already-in-that-state errors) —
  including one more pre-existing instance in `CD_Submission_Form` (`'Unknown directory type.'`)
  missed during Phase 6's own partial fix of that same file. Confirmed via
  `grep -rn "wp_die(" includes/` that nothing bare remains.
- **The plugin's own emails haven't been received for real yet. Mail delivery itself works.**
  **Update (owner, 2026-09-27):** Postmark is set up on a real site, and its test email arrived.
  So `wp_mail()` on a real deployment reaches a real inbox, and a mail service is no longer the
  missing piece.
  The emails this plugin sends haven't been triggered and received on that site yet: account
  verification, claim confirmation, and (since Phase 25) every admin and owner notification. They
  were checked by tracing the code and the token records in the database, and Phase 25's by
  intercepting `wp_mail()` in a real WordPress install (see Phase 25). Still needed: register a
  test account, submit a claim and a listing on the Postmark site, then confirm each email
  arrives, reads correctly, and has working links (verification and claim links especially).
- ~~No front-end "edit my listing" page.~~ **Closed, Phase 7.** `CD_Listing_Editor` now provides
  one at `?cd_edit=<id>` on the same page as `[cd_submit_listing]`, and claim approval no longer
  promotes anyone to the Author role as a result — see Phase 7 below.
- ~~Linked Listings' search box (Phase 11) caps results at 10 per directory type per search, with
  no way to see more.~~ **Closed, Phase 11.1.** `search_linkable()` now takes a `limit_per_type`
  and reports whether any type's results were actually cut off by it; the search box shows a
  "Show more results…" link whenever that happens, requesting 10 more per click up to a
  server-enforced ceiling of 50 per type (a client-supplied `limit` above that is silently
  clamped, not rejected — the search box is the only caller today, but the REST route itself
  can't assume that stays true forever).
- ~~CSV import (Phase 12) doesn't handle a listing's featured image.~~ **Closed.** A "Featured
  Image URL" column is now a real export column and import mapping target
  (`CD_Import_Export::attach_featured_image_from_url()`), sitting right after Description in both
  directions. Import downloads the URL via WordPress's own `media_sideload_image()` and sets it as
  the listing's featured image — deliberately best-effort: a bad or unreachable URL never fails
  the row, since the listing itself is already created by that point and a missing image is
  something the owner can add by hand afterward, same as before this column existed. One real,
  worth-knowing limitation inherited from `media_sideload_image()` itself: it validates by the
  URL's file extension, not by fetching and checking the actual `Content-Type` — a direct link
  ending in `.jpg`/`.png`/etc. works (confirmed against a real external URL, including through the
  full `import_row()` path a real CSV import uses), but a dynamic/extensionless image URL (a CDN
  or signed-URL host that doesn't put a file extension in the path) will be silently skipped, not
  fixed up. Not a concern for the realistic case this was built for — a CSV column holding a
  direct link to an actual image file — so no extra Content-Type-sniffing logic was added for it.
- ~~This dev environment has no theme installed at all, so every plain WordPress Page renders an
  empty body.~~ **Closed for local dev, 2026-09-10.** `themes/we-are-city-directory-theme` (a
  rebrand of Underscores) now exists and is active in the dev environment — confirmed via `curl`
  that a plain Page renders a full, real body for the first time, and that `cd_listing`
  singular/archive pages (which never depended on a theme existing, per the note this bullet
  originally made) still render correctly alongside it. See "Multi-city deployment model" below
  for why this theme exists and what it is. **Still open, a separate thing:** no real *browser*
  testing has happened for any of this — see the standing bullet above — and each real city
  server still needs its own theme installed the same way (part of that same section's still-open
  branding-mechanism follow-up, not something this local-dev fix addresses).

## Phase 1 — core (done)

- `cd_listing` custom post type + `cd_listing_category`/`cd_listing_tag` taxonomies.
- Structured location fields (address, phone, website, hours, price range) in a dedicated
  `wp_cd_listing_details` table, not postmeta — needed for indexed radius/distance search.
- Google Maps Geocoding API integration: addresses are geocoded to lat/lng on save, only when the
  address text actually changed.
- Map + radius search: bounding-box pre-filter + Haversine distance, category filter, keyword search.
- Front-end submission form (`[cd_submit_listing]`) with moderation (submissions default to
  `pending`, configurable in Settings).
- Admin metabox for editing all structured fields per listing.
- REST endpoint (`/wp-json/city-directory/v1/listings`) backing the map/list search UI.

## Phase 2 (current) — reviews & ratings

Built on WordPress's native comment system rather than a separate table — `cd_listing` already
supported comments, so moderation, spam handling, and the admin Comments screen all come for free.

- Every review is a 1-5 star rating (required, via a CSS-only star-radio widget — no JS dependency)
  plus the normal comment text. Reviews are flat, not threaded — `reviews.php` forces `max_depth => 1`
  and never renders a reply link, so a listing's comment list is always "one review per row."
- One review per person per listing, enforced server-side (`preprocess_comment`) — by user ID when
  logged in, by email for guests. A second attempt is rejected with a clear message, not a raw DB error.
- The rating itself is stored as comment meta (`cd_rating`); `wp_cd_listing_details` caches
  `rating_avg`/`rating_count` per listing (recalculated from *approved* comments only, on every
  insert/approve/unapprove/spam/trash/delete) so search/sort never has to join+average at query time.
- Star display everywhere a listing appears: search result cards, the single-listing header (shown
  even if comments are administratively closed, since it just reads the cached columns directly), and
  each review row in the list.
- "Highest Rated" added to the search form's sort dropdown (`cd_orderby=rating`) — only applies when
  the search isn't location-based, since distance always takes priority over rating when both are in
  play, same as the existing title/date sort options.
- **Sitewide on/off switch** (Settings → "Reviews & Ratings"): `cd_reviews_enabled`, default on. When
  off, the review form/list disappear from every listing (`CD_Reviews::enabled()` gates the
  `comments_template` override, the header/card star badges, and the "Highest Rated" sort option), and
  a direct POST to `wp-comments-post.php` is rejected server-side too — this is a real kill-switch, not
  just a hidden form. Nothing is deleted when toggled off; existing reviews and their cached
  `rating_avg`/`rating_count` are untouched and reappear as soon as it's re-enabled. To close reviews
  on just *one* listing instead, use that listing's own Discussion setting in the post editor (a native
  WordPress control, separate from this plugin, that already worked before this toggle existed).
- `reviews.php` replaces the theme's `comments.php` for `cd_listing` singular pages only (via the
  `comments_template` filter, same theme-override convention as `single-listing.php`/`archive-listing.php`
  — a theme can still override it by placing its own `city-directory/reviews.php`).

**Verified against the real dev environment, not just written**: submitted a real guest review via
`wp-comments-post.php`, confirmed it's held for moderation (WP's own default first-time-commenter
behavior, not something this plugin controls) with the rating meta already saved and correctly
excluded from the average; approved it via `wp-cli` and confirmed `rating_avg`/`rating_count`
recalculated correctly; confirmed a second submission from the same email is rejected
("You have already reviewed this listing"); confirmed a submission with no rating selected is
rejected ("Please choose a star rating..."); confirmed the star badge, review text, and "Highest
Rated" REST sort all render/return correctly. `debug.log` stayed empty throughout.

## Phase 3 (current) — paid listing packages via Stripe

Custom, no-redirect Stripe integration (not Stripe Checkout, not the Billing Portal, not
WooCommerce/GetPaid) — chosen deliberately so a customer never leaves the site during checkout or
subscription management, in exchange for owning the payment-edge-case code ourselves (see the
conversation that led here for the full tradeoff discussion). Raw REST calls throughout
(`CD_Stripe`), same no-SDK convention as Google Maps.

- **Packages** (Listings → Packages): name, price, monthly/yearly billing, feature toggles
  (featured placement, max categories per listing — `max_photos` was considered but dropped since
  there's no photo-gallery feature yet to cap; the submission form only supports one image today).
  Saving a paid package auto-creates/updates a Stripe Product + Price; since Stripe Prices are
  immutable, changing the amount or interval later creates a fresh Price and archives the old one
  rather than editing it — existing subscribers keep their current price until they renew or switch.
  A package already assigned to a listing can't be deleted (only deactivated), enforced server-side.
- **Checkout, fully on-site**: the submission form gains a package picker. A paid selection saves
  the listing as `draft` and redirects (same page, `?cd_checkout=<id>`) to an embedded Stripe
  Payment Element — no Stripe-hosted page. `redirect: 'if_required'` keeps the customer on-page for
  the large majority of cards/3DS challenges; Stripe's own infrastructure still occasionally
  requires a brief redirect for certain payment methods or authentication flows, which is a Stripe
  platform constraint no custom integration can fully eliminate.
- **Webhooks remain the actual source of truth for activation** (`/wp-json/city-directory/v1/stripe-webhook`,
  manually HMAC-verified — no SDK), exactly as with the reasoning documented elsewhere in this
  project: the client-side "payment succeeded" callback is cosmetic feedback only. A listing only
  ever moves off `draft` once Stripe confirms payment via `customer.subscription.*`/`invoice.paid`/
  `invoice.payment_failed` events; a failed renewal payment moves it back to `draft` automatically.
- **Featured placement**: `is_featured`/`package_id` are cached directly onto
  `wp_cd_listing_details` (same reasoning as `rating_avg`/`rating_count` — search sorting never
  joins the packages/subscriptions tables at query time). Featured listings sort first under every
  search mode (distance/rating/title/date), with the chosen sort breaking ties within each group.
- **Self-service subscription management** (`[cd_my_subscription]`): change plan (with a live
  Stripe-computed proration preview before confirming — `proration_behavior: always_invoice`, so the
  charge/credit happens immediately and visibly rather than silently rolling into the next regular
  invoice), cancel, and update payment method (which also immediately retries any unpaid invoice via
  `pay_invoice`, rather than waiting for Stripe's own retry schedule) — all built directly against
  Stripe's Subscription/SetupIntent APIs, no Billing Portal redirect.
- **Self-service upgrade from a *paid* plan to another paid plan works; upgrading a *free* listing
  to a paid plan does not yet** — see "Known gaps & follow-ups" above.

**Verified against the real dev environment**: package CRUD (including the graceful, non-fatal
rejection of a paid-package save with no Stripe key configured — confirmed no partial row is left
behind), the submission form's package picker, a real free-package submission through to a
published listing with `package_id`/`featured` correctly synced, `max_categories` actually
truncating an over-selection (submitted 2 categories against a 1-category cap, confirmed only 1
attached), and — the part that actually matters most here — **the entire webhook activation chain,
end to end, using a real HTTP request through the real REST route with a correctly HMAC-SHA256-signed
synthetic payload** (computed via plain `openssl`, no Stripe account needed to test the signature
scheme itself): a `customer.subscription.updated` event with `status: active` correctly flipped a
synthetic `incomplete` subscription to `active`, synced `featured`/`package_id`, and moved the
listing from `draft` to `pending`; a follow-up `past_due` event correctly moved it back to `draft`;
a tampered signature was correctly rejected with `400` before either event could touch anything.
`debug.log` stayed empty through all of it. The actual Stripe-hosted side (payment confirmation,
3DS, proration) is still unverified — see "Known gaps & follow-ups" above.

## Phase 3.1 — free-to-paid self-service upgrade (done)

Closed the one gap left open from Phase 3. `[cd_my_subscription]` now shows an "Upgrade to:"
picker for any listing currently on a free package, reusing the exact same embedded-checkout
mechanism a brand-new paid submission goes through (`CD_Subscriptions::begin_upgrade()` just puts
the row into the same `incomplete` state a fresh paid submission starts in, then redirects to
`?cd_checkout=<id>` on the current page).

- **The one real design question this raised**: what should happen to an already-live free
  listing if the upgrade payment fails or is abandoned? The answer built here: **nothing, until
  Stripe is certain.** A new `fallback_package_id` column records the free package to revert to;
  while it's set, `update_from_stripe_subscription()` never touches the listing's visibility for
  `incomplete`/`past_due` — it only ever does one of two things: **commit** to the new paid
  package once Stripe reports `active`, or **revert** cleanly back to free once Stripe reports
  `canceled` (its own terminal give-up state, reached automatically ~23 hours after an unpaid
  `incomplete` subscription, or immediately on an explicit cancel). A listing that worked fine on
  the free tier is never disrupted by a failed upgrade attempt — the visible state only ever moves
  forward once payment is confirmed, exactly the same principle already applied to webhooks being
  the source of truth elsewhere in this project.
- **"Discard Upgrade"** button (`[cd_my_subscription]`, shown while an upgrade is in-progress)
  lets the owner back out manually rather than waiting on Stripe's ~23-hour auto-expiry —
  `CD_Subscriptions::discard_upgrade()` cancels the real Stripe subscription first if one was
  actually created (i.e. they reached the payment page), otherwise there's nothing on Stripe's
  side yet and it just reverts the row locally.

**Verified against the real dev environment**: began a real upgrade via the REST endpoint,
confirmed the listing's `post_status` was completely untouched while `incomplete` (`package_id`/
`fallback_package_id` updated, nothing else); sent a signed `active` webhook and confirmed
`commit_upgrade()` correctly moved onto the new package, cleared the fallback, and synced
`featured`; separately, on a fresh listing, sent a signed `canceled` webhook and confirmed
`revert_upgrade()` restored the original free package with the listing still `publish` throughout
— it was never touched at any point; and tested "Discard Upgrade" specifically in the
no-Stripe-subscription-yet case (backing out before ever reaching the payment page), confirming it
reverts locally with no Stripe API call attempted. `debug.log` stayed empty throughout.

## Phase 4 — Directory Types & Custom Fields (done)

Turns this plugin from "one hardcoded CPT" into a real GeoDirectory-style multi-type system —
create a new directory type (its own real WordPress post type, e.g. "Business" or "Event") from
the admin, each with its own field set, category/tag taxonomies, and search/submission/display
behavior, mirroring GeoDirectory's own Places/Events/Jobs model. `cd_listing` itself is completely
unchanged under the hood (same post type key, same table, same taxonomies) — it's now just the
first row in this new system rather than the one thing the plugin knows how to do.

- **Two new tables**: `wp_cd_directory_types` (one row per type — post type key, singular/plural name, archive
  slug, menu icon, which one is the default, active flag) and `wp_cd_custom_fields` (one row per
  field, scoped to a type — label, field type, dropdown options, required/searchable flags, sort
  order). New classes `CD_Directory_Types` and `CD_Custom_Fields` own them.
- **Real per-type tables, not postmeta/EAV** — chosen deliberately over a generic key/value fields
  table, matching this plugin's existing "real indexed columns are what make search/sort/filter
  fast" philosophy (the same reasoning `CD_DB`'s original docblock already gave for using a
  dedicated table over postmeta in Phase 1). Every directory type gets its own
  `wp_cd_{type}_details` table; adding a custom field runs a real `ALTER TABLE ADD COLUMN`,
  deleting one drops it. A field's type and internal key are immutable once created — matches this
  project's established "can't safely edit in place, delete and recreate instead" convention
  (already used for Stripe Prices in Phase 3).
- **`cd_listing` seeded automatically, non-destructively, on upgrade** — the very first time this
  runs on an existing site, `cd_listing`'s five pre-existing columns (phone, website, email,
  price_range, hours) are seeded as ordinary rows in `wp_cd_custom_fields`, pointing at the
  columns that already exist in `wp_cd_listing_details` — no `ALTER TABLE` needed for this one
  case, since those columns were already there. This is what makes cd_listing's fields visible,
  editable, and (this is the point of this whole phase) *clonable* through the new admin UI
  instead of being permanently hardcoded in PHP.
- **Base columns vs. custom fields** — geolocation (address/lat/lng/geocoding), ratings, and paid
  package/featured state apply the same way to every directory type regardless of what it's
  listing, so those stay hardcoded base columns on every type's table, never exposed as removable
  fields. Everything else (contact info, price range, hours, and whatever a new type needs) is a
  custom field.
- **Twelve field types**: Text, Text Area, Number, Dropdown, Checkbox, URL, Email, Phone, Date,
  Time, Weekly Hours (the existing per-day hours widget, now generic), and Price Range ($-$$$$,
  the existing price-tier widget, also now generic and reusable by any type, not just Places'
  historical one).
- **New admin area: one "City Directory" top-level menu**, replacing `cd_listing`'s own former
  top-level menu — Directory Types, each registered post type's own list/add-new screens
  (WordPress adds these automatically once a CPT's `show_in_menu` points at this slug), Custom
  Fields, Settings, and Packages all nest here now instead of Settings/Packages living under
  `edit.php?post_type=cd_listing` specifically.
- **Creating a type can clone another type's entire field set in one step** — exactly the
  "make new CPTs with the same field sets Places does" ask this phase was built for. The Add
  Directory Type form's "Clone Fields From" dropdown copies the source type's fields (and their
  real columns) onto the new type via `CD_Custom_Fields::clone_fields()`.
- **Submission form, admin metabox, search, and display templates are all type-aware now** — the
  front-end submission form (`[cd_submit_listing post_type="cd_business"]`, or the site's default
  type if omitted), the admin edit-screen metabox, `CD_Search::query()`/the REST endpoint, and
  every display template (`single-listing.php`, `archive-listing.php`, `content-search-form.php`)
  all resolve a directory type dynamically and render/collect/search whatever fields that type
  actually has, instead of a fixed phone/website/email/hours/price_range list. One behavior change
  worth knowing: **Business Hours is now submittable from the front end**, not admin-only as
  before — there's no per-field "admin only" flag in this system, so every field defined for a
  type appears on both the metabox and the public submission form uniformly.
- **Delete-guarded, not soft-deletable** — a directory type can only be deleted once it has zero
  listings (checked via `wp_count_posts()`), and deleting one really does `DROP TABLE` its details
  table — this is the one part of the plugin with no Remove/Restore grace period at all, same
  reasoning as files: once a type (and its whole field schema) is gone, rebuilding it isn't a
  simple restore.

**Verified against the real dev environment, end to end** — not just written and assumed: created
a new "Business" directory type cloned from Listings via direct wp-cli/eval (Custom Fields' own
admin form uses this exact same code path, `CD_Directory_Types::handle_save()` /
`CD_Custom_Fields::clone_fields()` — going through wp-cli instead of a real browser click was the
only difference, and only because no browser session was available this session, see "Known gaps"
above); confirmed `wp_cd_business_details` has the base columns plus all five cloned fields as
real columns; confirmed both `cd_business` and `cd_listing` registered correctly as real post
types with their own `cd_business_category`/`cd_business_tag` taxonomies, appearing correctly in
the new "City Directory" admin menu alongside Directory Types/Custom Fields/Settings/Packages;
submitted a real front-end listing through `[cd_submit_listing post_type="cd_business"]` end to
end and confirmed the resulting post (`cd_business`, `pending` status) and its details row (all
five custom field values, including price_range) saved correctly; confirmed the existing
`cd_listing` type kept working completely unaffected throughout (its 3 pre-existing test listings,
its archive/single/REST pages, its review form) — a genuine regression check, not just a fresh-type
smoke test. **Found and fixed one real bug during this pass**: `CD_Directory_Types::handle_save()`
originally called `flush_rewrite_rules()` without first re-registering the type just saved — since
`register_all()` had already run earlier in that same request's `init` hook, before the new/edited
row existed, the flush baked in stale rewrite rules and the new type's archive page 404'd until an
unrelated later request happened to trigger another flush. Fixed by explicitly re-registering the
saved type immediately before the flush, so the correct rules are always the ones actually cached.
`debug.log` stayed empty throughout, `php -l` clean on every changed file (no JS/TS changed this
phase, so `npm run lint`/`npm run build` don't apply here).

**Left in place after testing, not cleaned up**: the "Business" directory type itself (cloned from
Listings, zero listings on it) — since creating exactly this was the point of this phase, it's
left ready to use rather than deleted as throwaway test scaffolding. The one test listing created
to verify the submission flow ("Test Bakery") and its temporary submission-test page were deleted
afterward.

## Phase 5 — Custom Archive/Detail Pages, Dynamic Tags, Shortcode Builder, Gutenberg Blocks (done)

Lets a directory type's archive and/or listing-detail page be a real WordPress Page instead of
this plugin's own built-in templates — built with Gutenberg, Elementor, Divi, or anything else —
plus three ways to actually place this plugin's content inside one: raw shortcodes (already
existed), a visual shortcode-builder tool, and real native Gutenberg blocks.

- **The mechanism** (`CD_Custom_Pages`) is the same trick WooCommerce uses to let a Page be
  assigned as the shop page: on `template_redirect`, before WordPress decides which template file
  to use, the main query is rewritten to look exactly like a normal visit to the chosen Page —
  same URL, but every `is_*()` check and the whole template hierarchy behaves as if the visitor
  navigated there directly. This is what makes it work with any page builder with zero
  builder-specific integration code: a builder decides its own rendering from the queried page's
  id, which is now set correctly, not from the literal requested URL. Two new nullable columns on
  `wp_cd_directory_types`, `archive_page_id`/`single_page_id`, plus two new dropdowns on each
  type's admin edit form. If the assigned Page is later deleted or unpublished, it falls back to
  the built-in template automatically rather than erroring.
- **Dynamic tags** (`CD_Dynamic_Tags`) — new shortcodes usable inside a custom detail page, since
  a plain Page has no inherent idea of "which listing is being viewed": `[cd_listing_title]`,
  `[cd_listing_content]`, `[cd_listing_image size="..."]`, `[cd_listing_address]`,
  `[cd_listing_map]`, `[cd_listing_categories]`, `[cd_listing_rating]`, `[cd_listing_reviews]`,
  `[cd_listing_field key="..."]` (any one custom field by key), and `[cd_listing_fields]` (all of
  them at once). `CD_Custom_Pages` stashes the real listing being viewed here before swapping the
  query, so these tags keep working even though the global `$post`/queried object now points at
  the wrapper Page, not the listing. `[cd_listing_reviews]` renders the review list + submission
  form directly against the real listing's id (`comment_form( $args, $listing_id )`, an explicit
  post-id override) rather than via `comments_template()`, which depends on the global `$post`
  being correct — it no longer is, once the query's been swapped.
- **Shortcode Builder** (`CD_Shortcode_Builder`) — pick a shortcode, fill in its options via a
  form, get the generated text. Two entry points share one `registry()` (so they can never drift
  apart): a classic-editor toolbar button + modal (`media_buttons` action, inserts directly into
  whichever `wp_editor()` instance opened it), and a standalone "Shortcode Builder" page under the
  City Directory admin menu (builds the text to copy/paste anywhere, including into Elementor's
  Shortcode widget or Divi's Text module). **Real limitation found during verification, worth
  knowing:** the classic-editor button never actually appears anywhere on this site as configured
  — `media_buttons` only fires from inside a genuine `wp_editor()` instance, and this WordPress
  install (like essentially every current one) edits Pages/Posts with the block editor by default,
  which doesn't render that classic toolbar at all unless the Classic Editor plugin is active or a
  "Classic" block is explicitly added. Confirmed directly: the modal markup renders on the edit
  screen, but its opening button does not. The standalone admin page (verified working) is the one
  that actually matters for Divi/Elementor day to day — this plugin does **not** include real Divi
  module or Elementor widget PHP classes (an appearing-inside-their-canvas integration), which
  would be its own separate, product-specific undertaking. *(Phase 57 later added a block-editor way in — the ⋮ menu — and a
  Divi Listing Field module.)*
- **Gutenberg blocks** (`CD_Blocks`) — real native blocks, not just shortcodes-in-a-generic-block:
  Listings Grid + Map, Search Form, Submission Form, My Subscription Manager, and a consolidated
  "Listing Data" block (covering all ten dynamic tags via a dropdown, rather than ten near-identical
  blocks). Each has a real Inspector Controls settings sidebar and a live preview via
  `@wordpress/server-side-render`, which calls the block's own `render.php` through the standard
  `wp/v2/block-renderer` REST route — the *exact* same PHP the equivalent shortcode already calls
  (`CD_Search::render_listings()`, etc.), so the block and its shortcode can never behave
  differently. New tooling this phase: `plugins/we-are-city-directory-plugin/package.json` (a separate npm
  project, deliberately not merged into the repo-root one, since the root's is specifically for
  the *local dev environment* via wp-env, not the plugin's own build needs — a real deployment of
  this plugin is just the `plugins/we-are-city-directory-plugin` folder, independent of this repo's dev tooling)
  with `@wordpress/scripts` as its one devDependency. Run `npm install && npm run build` inside
  that directory to compile `src/blocks/*` into `build/blocks/*` — `CD_Blocks::register()` no-ops
  gracefully (not fatally) if `build/blocks` doesn't exist yet, so the plugin's shortcodes keep
  working even on a checkout where this hasn't been run. `build/blocks` is committed to the repo
  (not gitignored), so a fresh checkout works immediately without requiring Node on a deploy
  target — only `node_modules` is ignored. The "Listing Data" block always shows an in-editor
  notice that its preview renders blank while editing the template itself (there's no real
  listing to show data *for* until the page is actually viewed as one), which was confirmed
  directly via the REST render endpoint returning `{"rendered":""}` with zero errors.

**Verified against the real dev environment, end to end**: built a real Business-type detail page
(`[cd_listing_title]`/`[cd_listing_address]`/`[cd_listing_field key="phone"]`/`[cd_listing_map]`/
`[cd_listing_fields]`/`[cd_listing_rating]`/`[cd_listing_reviews]`) and archive page
(`[cd_search_form]`/`[cd_listings]`), assigned both to the Business type, created a real listing
with real address/phone/lat-lng data, and confirmed every tag rendered the correct real data at
both the listing's own permalink and the type's archive URL — same URLs as always, custom page
content in place of the built-in templates. Separately confirmed the graceful-fallback behavior by
deleting the assigned detail page while it was still referenced and confirming the listing's page
reverted cleanly to the built-in template with no error. Compiled all five Gutenberg blocks with
`npm run build` (clean, zero warnings) and confirmed all five registered correctly
(`WP_Block_Type_Registry`); called the real `wp/v2/block-renderer` REST endpoint for each — the
exact mechanism the editor's own live preview uses — and confirmed each returned real, correct
markup (Listings showed the real "Test Coffee Shop" listing; Search Form showed real category
terms; Submission Form included a real nonce; My Subscription correctly showed its empty state for
a user with no listings; Listing Data correctly rendered blank with no error, matching its
documented editor-only limitation). Confirmed the pre-existing `cd_listing` type, its archive/
single/REST pages, and its review form all kept working unaffected throughout. `debug.log` stayed
empty across all of it; `php -l` clean on every PHP file touched.

## Phase 6 — Claim Listing Flow (done)

Lets a listing with no real owner (`post_author = 0` — an admin-added business nobody's claimed
yet, or a guest's own free submission) be claimed by a real account, with a manual-review step the
owner can toggle off. Scoped through several rounds of clarifying questions: what triggers the
claim button, how a claim gets approved, what happens to the listing's package on approval, and —
raised directly mid-build, after the first pass only handled already-logged-in claimants — what
happens when a real business owner with *no* account at all tries to claim their listing.

- **Claimable = `post_author = 0`, nothing else.** No new flag needed — this already means
  exactly "nobody's claimed this" given how listings get created (an admin-added listing an author
  was never assigned to, or a guest's anonymous free submission).
- **The claim box handles three different visitors in one place** (`CD_Claims::render_claim_box()`,
  shared by `single-listing.php` and the new `[cd_listing_claim]` dynamic tag/block, so a custom
  detail page gets identical behavior): an anonymous visitor with an existing account gets a plain
  link to the normal WordPress login page (redirecting back here once logged in); an anonymous
  visitor with **no** account gets a combined register-and-claim form right there — creating the
  account, logging them in, and submitting the claim all in one submit, regardless of whether the
  site's general "anyone can register" setting is on or off (this is a controlled, plugin-mediated
  account creation path, not the generic signup form); a logged-in visitor gets a simpler
  claim-only form (name/phone/note — email is always their real account email, shown read-only,
  never something typed into the form).
- **One shared email-confirmation mechanism does double duty** (`CD_Email_Verification`, new
  `wp_cd_verification_tokens` table — `purpose: 'account' | 'claim'`, one-time, 48-hour expiry):
  every new account gets a verification email on registration; a submitted claim sends its own
  confirmation email to the account's real registered email (never whatever the claim form's
  "email" field says, which is just contact info for the admin) — clicking it verifies the account
  *and* stands in as the claimant's attestation that they're the rightful owner and accept the
  site's Terms & Conditions (a new optional "Terms & Conditions Page" picker in Settings, linked
  from the email/form when set), in one click. When a brand-new account registers specifically to
  submit a claim, only the claim's own confirmation email is sent — the separate account-only one
  is deliberately suppressed (`CD_Email_Verification::suppress_next_registration_email()`), so the
  claimant gets one email doing both jobs instead of two confusingly-similar ones landing at once.
- **A logged-in, unverified account is blocked from submitting a listing or claiming one** — a
  guest (no account at all) submitting a free listing is unaffected, since verification is
  inherently an account-level gate. Every existing account from before this feature shipped was
  grandfathered in as already-verified (`CD_DB::maybe_grandfather_existing_users_as_verified()`,
  runs exactly once, gated on its own option flag) — nobody already using the site got retroactively
  locked out. A "Resend verification email" link accompanies the blocking message.
- **Approval is either manual or automatic, by a new Settings toggle** ("Require admin review for
  listing claims," on by default). Confirming a claim by email always moves it to `pending` first;
  from there, if the toggle is on, an admin approves/rejects it from a new Claims screen (added to
  the City Directory admin menu); if off, `CD_Claims::confirm_claim()` calls `approve()`
  immediately with no admin action at all, recorded as `auto_approved = 1` (vs. a real admin id in
  `resolved_by` otherwise) so the Claims screen can still show which claims were ever reviewed by a
  person. Approving reassigns `post_author` and auto-rejects any other still-open claim on the same
  listing — only one owner ever makes sense. **Whatever package/subscription the listing already
  had carries over unchanged** — approval never touches `wp_cd_subscriptions` at all, confirmed by
  testing that a listing's existing free-tier subscription row survived a claim approval untouched
  and immediately showed up under the new owner's own "My Listing Subscriptions" page with zero
  extra code needed, since that page already queries by `post_author`.
- **Claim approval promotes the claimant to the Author role**, but only if their current role
  can't already edit posts — this plugin has no front-end "edit my listing" page, so a brand-new
  account (WordPress's default Subscriber role, which can't touch the post editor at all) needs at
  least Author to actually manage what they just claimed via wp-admin's existing metabox. Never
  downgrades anyone who already has a higher role.
- **A real bug found and fixed mid-testing**: an auto-approved claim reassigns `post_author`
  *immediately*, so by the time the browser follows the confirmation redirect back to the listing,
  it's no longer claimable — the claim box (and therefore the success message it would have shown)
  simply vanished instead of confirming anything happened. Fixed by checking for the
  just-confirmed state before the claimable gate, showing a dedicated "approved — this listing is
  now yours to manage" message regardless of current claimability.
- **A real, plugin-wide `wp_die()` status-code bug found along the way** — see "Known gaps &
  follow-ups" above for the full account of what was fixed now vs. left for a dedicated later pass.

**Verified against the real dev environment, end to end, not just written**: created a real
admin-added unclaimed listing; submitted the combined register-and-claim form as a brand-new
anonymous visitor and confirmed the account, the claim row (`pending_confirmation`), and exactly
one confirmation token were all created correctly; clicked the real confirmation link and
confirmed both the account flipped to verified *and* the claim advanced to `pending` in one step;
approved it as an admin and confirmed `post_author` reassignment, the Subscriber→Author promotion,
and the claim's `resolved_by`/`auto_approved` fields all recorded correctly; separately, logged in
as that same (already-verified) account and claimed a *second* unclaimed listing with the
admin-review toggle off, confirming it auto-approved immediately with `resolved_by = NULL` and
`auto_approved = 1`, no admin action taken — this is what surfaced the redirect-message bug above,
fixed and re-verified. Created a genuinely fresh, unverified account separately and confirmed it
was blocked from submitting a new listing (`403`, not the wrong default `500`), that the resend
link generated a real new token, and that submission succeeded normally right after confirming it.
Confirmed the pre-existing `cd_listing`/`cd_business` types, their archive/single pages, and the
Shortcode Builder/Gutenberg blocks (both gained the new "Claim This Listing" option, confirmed via
the real block-renderer REST endpoint) all kept working unaffected. All test accounts, listings,
claims, and tokens were deleted afterward; the admin-review setting was restored to its default
(on). `debug.log` stayed empty throughout; `php -l` clean on every file touched.

## Phase 7 — Mandatory Registration, Front-End Listing Edit, My Listings Dashboard (done)

Started as "build a front-end edit page" and grew, through direct questions about how account
permissions actually worked, into a real correction: submitting a listing has never required an
account until now, and a claimed listing's new owner was being handed more wp-admin access
(the Author role) than the task actually called for. Both are fixed together, since the fix for
one enabled removing the other.

- **No more guest submissions — every listing always has a real owner from the moment it's
  created.** `[cd_submit_listing]` now requires being logged in before it ever shows the
  submission form. Not logged in → a two-state choice: a login link (redirecting back to the same
  page) for someone with an account, or a plain registration form (name/email/password) for
  someone without one — deliberately **not** the claim flow's combined register-and-act-in-one-step
  pattern. Registering here just creates the account and sends the standard verification email;
  actually submitting the listing is a separate, later step once that's confirmed. This was a
  direct owner call, weighing a simpler build (reusing the existing account-verification
  machinery and the already-built "unverified accounts can't submit" gate as-is) against the
  claim flow's smoother one-step UX, and choosing simplicity — a real, considered tradeoff, not a
  default.
- **`CD_Email_Verification::register_account()`** — the account-creation validation (valid/
  available email, minimum password length, `wp_insert_user()`) was factored out of `CD_Claims`
  into a shared helper, since both the claim flow and the new registration form need the exact
  same rules and shouldn't be able to drift apart. `CD_Claims::register_claimant_account()` is now
  a two-line wrapper that suppresses the registration email first (its own confirmation email
  still does both jobs in one click, unchanged) then calls the shared helper.
  - **Real bug found and fixed during verification**: the "resend verification email" link used
    `wp_get_referer()` to figure out where to redirect back to — reasonable-looking, but wrong for
    a plain `<a href>` link (as opposed to a form POST, which has a `_wp_http_referer` fallback):
    the browser's `Referer` header isn't guaranteed to be sent at all, and when it's missing the
    redirect silently fell back to the home page instead of back to the submission form. Fixed by
    using `remove_query_arg()`/`add_query_arg()` with no URL argument, which operate on the
    current request's own URI instead of trying to reconstruct where the click came from —
    correct by construction, since the link is always rendered on the exact page it should return
    to. Confirmed via the literal repro that surfaced it (a `curl` request with no `Referer`
    header, which most real browsers *would* normally send for a same-page link click, but which
    isn't something to depend on).
- **`CD_Listing_Editor`** (new) — a front-end "Edit Listing" page, piggybacking on the
  `[cd_submit_listing]` shortcode/page via `?cd_edit=<id>`, the same way `CD_Checkout` already
  piggybacks via `?cd_checkout=<id>`. Authorization is exactly "are you this listing's
  `post_author`, or an admin" — nothing about *how* that ownership was established (self-submitted
  vs. claimed) matters, by design. Reuses the exact same field-collection code the submission form
  and admin metabox already share (`CD_Metabox::collect_fields_from_request()`,
  `CD_DB::save_details()`) so there's exactly one place that knows how to read a listing's fields
  out of a form submission, not three slightly-different copies.
- **"My Listings" dashboard** — `[cd_my_subscription]`'s underlying page (still literally titled
  "My Subscription" today, not yet renamed as a WordPress Page) now shows **every** listing a
  viewer owns, not just ones with a subscription/package record. That "skip if no subscription
  row" line existed because every listing used to get one automatically at submission time — but
  an admin-created listing (the whole reason `CD_Claims` exists) never goes through that flow, so
  once claimed, it would have been genuinely invisible on this page forever. Each card now always
  shows an "Edit Listing" link (`CD_Submission_Form::find_submission_page_url()` locates a
  published Page containing the `[cd_submit_listing]` shortcode to link into, since — unlike
  checkout's own redirect, which already knows the referring page — a dashboard link has no
  "current page" context to build the URL from); the existing subscription-management section
  (package/status, upgrade, cancel, payment method) still only renders when a subscription record
  actually exists.
- **Author-role promotion removed from claim approval entirely.** With front-end editing in
  place, nothing about managing a listing needs wp-admin access anymore — `CD_Claims::approve()`
  no longer touches the claimant's WordPress role at all. Every front-end user, whether they
  submitted their own listing or had one approved through a claim, now stays on WordPress's
  default Subscriber role permanently: real front-end access to their own listing, zero wp-admin
  content access (no Posts menu, no ability to touch unrelated site content) — closing a real
  over-permissioning gap the previous design had, where "Author" granted meaningfully more than
  "let them manage the one listing they own."

**Verified against the real dev environment, end to end, not just written**: the full two-step
flow — registered a brand-new account through the gate, confirmed it was blocked from submitting
directly (defensive backstop, matching the message already used for a returning unverified user),
confirmed the resend link's bug and its fix, clicked the real verification link, confirmed the
actual submission form only then appeared, and submitted a real listing with the correct
`post_author`. Edited that listing through the front end and confirmed both the title and its
structured address fields updated correctly; separately confirmed a *different*, unrelated
verified account gets a clean denial with no form leaked when attempting to edit someone else's
listing. Confirmed the "My Listings" dashboard shows a listing with no subscription row at all
(simulated the exact blind-spot scenario the fix targets) with a working Edit link and correctly
no subscription section, alongside listings that do have one. Ran a full claim → confirm → admin
approval cycle and confirmed the claimant's WordPress role stayed `subscriber` throughout — no
promotion — and that they could immediately edit their newly-claimed listing through the front end
with zero wp-admin access needed. All test accounts, listings, claims, and tokens were deleted
afterward, and the one listing temporarily reassigned for testing was restored to its original
unclaimed (`post_author = 0`) state. `debug.log` stayed empty throughout (surviving a mid-session
Docker Desktop restart along the way); `php -l` clean on every file touched.

## Phase 8 — wp_die() Status-Code Sweep, Searchable Custom Fields (done)

Two small, independent housekeeping items closed in one pass — a full status-code cleanup left
incomplete during Phase 6, and the Custom Fields "Searchable" checkbox that had been sitting
write-only since Phase 4.

- **Every remaining bare `wp_die()` in the plugin now passes an explicit `response`** —
  `CD_Directory_Types`/`CD_Custom_Fields`/`CD_Packages` (the three files named as a known gap in
  Phase 6) plus one more pre-existing instance in `CD_Submission_Form` found during the sweep
  itself (`'Unknown directory type.'`, missed when that file was otherwise fully fixed in Phase
  6). Same convention as everywhere else in this plugin: 403 for "not authorized," 404 for "not
  found," 400 for validation errors and "can't do that in this state" (a package/directory type
  still in use, a required field missing, Stripe sync failing).
- **Custom Fields' "Searchable" checkbox now actually filters search results.**
  `CD_Search::query()` accepts a `custom_fields` arg (`[field_key => value]`), validated against
  that type's own `is_searchable` fields before ever touching SQL — a request can't filter by an
  arbitrary or non-searchable column no matter what query string it sends, confirmed directly by
  crafting a filter against a non-searchable field and checking it was silently ignored rather
  than narrowing results. Dropdown and Price Range fields filter by exact match; every other
  filterable type (Text, Number, URL, Email, Phone, Date) filters by partial match, matching how
  the existing keyword search already works. Checkbox and Weekly Hours are excluded outright —
  neither has a sensible "filter by this" meaning. The search form (`content-search-form.php`)
  renders one input per searchable field automatically, reusing `CD_Custom_Fields::render_field_input()`
  unchanged (the exact same renderer already used for the submission and edit forms) rather than
  building separate filter-specific markup — a Dropdown field's existing "— None —" empty option
  doubles cleanly as "no filter" for this purpose. Wired through all three ways a search can be
  run: the `[cd_listings]`/`[cd_search_form]` shortcodes (`cd_field_{key}` GET params), the REST
  endpoint (the same params via `$request->get_params()`), and directly via `CD_Search::query()`.

**Verified against the real dev environment**: confirmed every previously-bare `wp_die()` call
site now specifies a `response` via a full-file grep sweep (`grep -rn "wp_die(" includes/` with
nothing left unmatched). Marked Price Range and Phone searchable on two real test listings with
different values, confirmed an exact-match filter on Price Range returned only the matching
listing (tested both values), confirmed a partial-match filter on Phone returned only the
matching listing, confirmed the REST endpoint and the front-end archive page both filtered
identically, and confirmed a crafted filter against a *non-searchable* field (Email) was
correctly ignored rather than narrowing results. All test data (field values, the temporarily-searchable
flags) restored to their original state afterward. `debug.log` stayed empty throughout; `php -l`
clean on every file touched.

## Phase 9 — Events: recurring dates, month-view calendar (done)

Scoped through a real course-correction: the first plan (recurring events + RSVP + ICS export)
was what the owner picked when this was first raised back in Phase 5, but revisiting it here the
owner clarified the actual want was closer to GeoDirectory's own Events add-on specifically — a
real month-view calendar, both admin- and user-creatable events, one-time or recurring — with
**no RSVP and no import/export**, the opposite of what RSVP/ICS would have added. Built to match
that corrected scope, after checking what GeoDirectory Events actually does (its own calendar
widget + a recurring-event toggle, not RSVP/ticketing, which even GeoDirectory treats as a
separate integration).

- **Events is a capability any directory type can turn on, not a hardcoded type** — a new
  "Supports Events" checkbox on the Directory Type admin form (`CD_Directory_Types`), matching
  this plugin's standing rule of never hardcoding behavior to a specific `post_type` string.
  Turning it on adds four real columns to that type's own details table —
  `event_start`/`event_end` (DATETIME), `event_recurrence` (none/daily/weekly/monthly),
  `event_recurrence_until` (DATE) — via the same `ALTER TABLE` mechanism `CD_Custom_Fields`
  already uses for per-field columns, just triggered by this flag instead of the generic
  field-add flow. These are deliberately **not** Custom Fields (no row in
  `wp_cd_custom_fields`) — recurrence math needs real, reliably-typed columns, not the generic
  field system's looser ones.
  - **Superseded, Phase 11**: the owner clarified Events should be its own fixed CPT, not a
    capability any type can opt into — the checkbox described here was removed from the admin
    form entirely. `supports_events` itself, and the four event columns/save pipeline described
    below, are unchanged and still work exactly as documented — only the *admin UI for turning it
    on* changed, and only the real seeded `cd_event` type has it now. See Phase 11 below.
  - **Real Events type created as part of this phase** (`cd_event`, "Events", slug `events`,
    Supports Events on) — the same "the type itself is the deliverable" convention already used
    for "Business" back in Phase 4, left in place rather than deleted as test scaffolding.
- **`CD_Events`** (new class) — `ensure_event_columns()` (the `ALTER TABLE`, safe to call
  repeatedly), `sanitize_submitted()`/the shared save pipeline (below), `format_event_details()`
  (the human-readable "September 20, 2026, 9:00 am – 1:00 pm" / "...— Repeats weekly until
  October 31, 2026" summary shown on the listing page), and `occurrences_in_range()` — the
  recurrence-expansion function the calendar is actually built on: given an event and a date
  range, returns every date within that range the event actually falls on, whether that's a
  single day, a multi-day span (every day the event covers), or every occurrence of a recurring
  event up to whichever comes first, the range's end or the event's own "repeat until" date —
  which is what keeps a recurring event with no practical occurrence cap from ever generating an
  unbounded list.
- **One shared save pipeline, not three separate ones** — `CD_Metabox::collect_fields_from_request()`
  merges in `CD_Events::sanitize_submitted()` whenever the type supports events, and
  `CD_DB::save_details()` writes the four event columns the same way it already writes custom
  fields — meaning the admin metabox, the front-end submission form, and the front-end edit page
  (`CD_Listing_Editor`) all gained working event fields by extending these two shared functions
  once, not by touching each form's own handler separately. A new shared template partial,
  `templates/event-fields.php` (Start/End Date, Start/End Time, Repeats, Repeat Until), is
  `include`d by all three forms' own templates.
- **`[cd_events_calendar]`** — a real month-view calendar: a 7-column grid, Prev/Next month
  navigation (plain query-string links, `cd_month=YYYY-MM`, no JS calendar library), each event
  plotted on every day it actually occurs (including every computed occurrence of a recurring
  event within the displayed month) and linking through to its listing. Optional `post_type`
  attribute; if omitted, resolves to the first directory type with events support turned on.
  Also a new Gutenberg block, `CD: Events Calendar` (`src/blocks/events-calendar`), and a new
  `[cd_listing_event_details]` dynamic tag plus its own "Event Details" option on the
  consolidated Gutenberg "Listing Data" block and the Shortcode Builder — the same
  every-listing-action-gets-a-tag-and-a-block consistency Phase 5 established for everything
  else.
- **Deliberately not built, per the corrected scope**: RSVP, calendar/ICS export, and an "all
  day" toggle as its own field (an event with no time set displays as all-day automatically,
  which covers the common case without the extra UI).

**Verified against the real dev environment, end to end**: created the real `cd_event` type
through the actual admin form with Supports Events checked, confirmed all four columns landed on
its details table via a live `DESCRIBE`; registered and verified a real test account (mandatory
registration, per Phase 7, applies here too — Events is just another directory type), submitted
one real one-time event and one real weekly-recurring event through the front-end form, and
confirmed both saved with exactly the right column values. Confirmed the single-listing page's
event summary rendered correctly for both (including the recurrence phrasing). Loaded the real
calendar for September 2026 and confirmed the one-time event appeared on exactly its one day and
the recurring event appeared on all four of its actual Tuesdays that month (the 8th, 15th, 22nd,
29th) — verified by inspecting which exact day cells contained which events, not just a total
count. Navigated to October (four more correctly-dated occurrences, the last landing on the 27th)
and November (correctly zero, past the "repeat until" October 31 boundary) to confirm both the
navigation links and the recurrence cutoff work. Confirmed the new Gutenberg block renders
correctly via the real `wp/v2/block-renderer` REST endpoint. All test pages, events, and the test
account were deleted afterward; the real `cd_event` directory type itself was left in place.
`debug.log` stayed empty throughout; `php -l` clean on every file touched; the Gutenberg build
compiled clean with the new block included.

## Phase 10 — Per-Type Admin List Columns (done)

Closed the last piece of a named gap: the front-end and the metabox were both fully
custom-field-aware, but the plain wp-admin list table (`edit.php?post_type=X`) — the screen an
admin actually scans to manage listings day to day — was still the same generic Title/Author/Date
table any WordPress CPT gets, with no way to see a Business's phone number, or sort by it,
without opening each listing individually.

- **`CD_Admin_List_Columns`** (new) — adds one real column per custom field a type defines
  (right after Title, in the field's own configured order), for every directory type
  automatically — no separate admin toggle needed, since a field already being defined for a
  type is signal enough that it's worth seeing in the list. Weekly Hours is the one field type
  excluded, both from the column list and from sorting — a JSON blob has no sensible single-cell
  display or sort order. Cell values reuse `CD_Custom_Fields::display_value()` unchanged (the
  exact same renderer the single-listing page and the searchable-fields work in Phase 8 already
  use), so a phone number shows as a real `tel:` link in the list table too, not a bare string.
- **Real sorting, not just display** — every custom field's values live in that type's own
  details table, not postmeta, so WordPress's built-in `orderby=meta_value` sorting (which joins
  postmeta) can't reach them. A `posts_clauses` filter joins the type's own details table
  directly and orders by the requested column instead, activated only when the query is actually
  asking to sort by one of these columns — `$field_key` is checked against that type's real,
  already-defined fields before it's ever interpolated into SQL, the same safe-column pattern
  already used for the `ALTER TABLE` calls elsewhere in this plugin (Custom Fields' own
  add/delete, and Events' `ensure_event_columns()`).

**Verified against the real dev environment**: loaded the real `cd_listing` admin list and
confirmed Phone/Website/Email/Price Range all appeared as sortable columns with Hours correctly
excluded, confirmed a phone number rendered as a working `tel:` link and an unset field showed a
plain em dash rather than blank/broken markup; sorted by Price Range descending and confirmed the
one listing with a value sorted before the two without one (`NULL` correctly sorting last); sorted
by Phone ascending and confirmed no errors. Confirmed the Events type (zero custom fields defined)
correctly showed no extra columns at all, and that Business correctly showed its own four cloned
fields — proving this works generically per type rather than being tied to any one of them.
`debug.log` stayed empty throughout; `php -l` clean on the one new file.

## Phase 11 — Linked Listings, a Shared Listing Card Component (done)

Started as a course-correction on Phase 9's "Events is a capability any type can turn on" design
("i don't want other CPTs to have a support events. the events is itself it's own type of CPT.")
and grew into a substantial new feature: any registered user's listings/events, across every
directory type (same-type included), can now be linked to each other — a business linking to the
event it's hosting, that event linking back to the business, a business linking to another
business, etc. — surfaced as a real "Linked Listings" section on both sides, discoverable via a
live search UI.

- **"Supports Events" checkbox removed from the Directory Type admin form.** The underlying
  `supports_events` column, save pipeline, and calendar all still work exactly as Phase 9 built
  them — only the seeded `cd_event` type has it now, and there's no way to grant it to another
  type through the UI anymore. `CD_Directory_Types::handle_save()` was fixed carefully here: since
  the form field is gone, `$_POST['supports_events']` is simply never present again, so the
  column is left out of the UPDATE array entirely (preserving whatever value is already in the
  database) rather than being explicitly reset to 0 on every future save of every type — the
  naive fix would have silently disabled Events on its own real type the next time anyone edited
  it.
- **Linking rules** (`CD_Listing_Links`, new): a listing can only be linked to another listing the
  same user owns, by default. A new per-listing `allow_external_links` checkbox (a real base
  column on every type's details table, alongside `featured`/`package_id` — applies uniformly
  across all directory types, not a custom field) opts a listing into being linked *to* by other
  users' listings too. Many-to-many (a listing can link to more than one other listing), same-type
  linking allowed (a business can link to another business), no approval queue — linking to a
  shared listing is immediate. Either side of an existing link can remove it at any time,
  regardless of who created the link or whether "allow others to link" is still on for either
  side. A `wp-admin` user (`manage_options`) can manage links for any listing regardless of
  ownership or sharing, matching how the metabox already lets an admin edit any listing's other
  fields.
- **Storage**: one new table, `wp_cd_listing_links` (`listing_id_a`/`listing_id_b`, always stored
  smaller-ID-first so the same pair can never be stored twice depending on which side initiated
  it, `created_by`, `created_at`), rather than per-type link tables — a link is a relationship
  between two posts, not something that needs to live inside any one type's own details table.
- **A shared card component, factored out for this feature**: `CD_Listing_Card` (new) +
  `templates/listing-card.php` render the exact same listing-card markup the search/archive grid
  already used — previously only inline markup inside `content-listings.php`, with no way to reuse
  it for a single listing outside of a search result row. `content-listings.php` was refactored
  (behavior-preserving — same markup, same classes) to call the new shared renderer instead of
  duplicating it, so this is the one place a card's design lives now, whether it's shown in search
  results or a Linked Listings section.
- **Follows the existing dynamic-tag/shortcode/block pattern, not hardcoded only into
  single-listing.php** — a direct, explicit ask: "In geodirectory when building an archive page
  template there are blocks or widgets or shortcodes to display listings... I'd like there to be a
  similar block or widget or shortcode to be able to display linked listings and a selector for
  which to show." `[cd_listing_linked]` (optional `post_type` attribute, narrowing to just one
  directory type) joins the `[cd_listing_*]` family in all three places Phase 5 established:
  usable as a raw shortcode, rendered automatically on `single-listing.php`, listed in the
  Shortcode Builder registry (with a Directory Type dropdown), and available as a "Linked
  Listings" option (with its own post-type sub-control) on the consolidated Gutenberg "Listing
  Data" block. Every one of these calls the same `CD_Listing_Links::render_linked_section()`,
  which groups results under a heading per directory type and renders each with the new shared
  card component.
- **Search-driven link/unlink UI**, not a plain dropdown (a direct ask, since a site can have many
  listings): a new shared partial, `templates/listing-links-fields.php` (the "allow external
  links" checkbox, the current-links list, and a live search box), is `include`d by both the
  admin metabox and the front-end edit form (`CD_Listing_Editor`) — the same
  one-partial-many-forms convention `templates/event-fields.php` already established in Phase 9.
  A new shared JS file, `assets/js/city-directory-listing-links.js` (same `fetch()`-based
  REST-calling pattern as `city-directory-subscription.js`), debounces the search box, renders
  matching listings by title with their type label, and lets a click both create the link and
  immediately reflect it in the current-links list — no page reload needed. Three new REST routes
  under `city-directory/v1`: `GET /linkable-listings` (search, excluding a listing's own already-
  linked ids and itself), `POST /link-listing`, `POST /unlink-listing` — all real authorization
  happens server-side in `CD_Listing_Links` itself, not just in what the UI happens to show.
- **`allow_external_links` flows through the one existing shared save pipeline** —
  `CD_Metabox::collect_fields_from_request()` (already the one place extended for Events' fields
  in Phase 9) picks up the checkbox, and `CD_DB::save_details()` writes it, so the admin metabox,
  the front-end edit form, and (for a brand-new listing, defaulting to unchecked/0, matching the
  column default) the submission form all handle it identically without three separate handlers.

**Verified against the real dev environment, end to end, not just written**: created two real test
listings owned by two different real accounts (a `cd_business` and a cross-type `cd_event`, the
second owned by the same user as the business to test same-owner same/cross-type linking) plus a
third owned by the other account with "allow external links" on. Confirmed, directly against the
backend, every authorization branch: an owner can link their own two listings across types; an
owner can link to another user's listing only when it's marked shareable, and is correctly
rejected when it isn't; a user cannot initiate a link from a listing they don't own; a listing
can't be linked to itself; either owner on an existing link can remove it; `wp-admin`
(`manage_options`) can search/link/unlink regardless of ownership or sharing. Loaded the real
front-end edit page as the listing's actual owner and confirmed the linking UI rendered correctly
with the right `data-listing-id`; exercised the same search → link → unlink round trip over real
HTTP against the actual REST routes using a session-matched nonce scraped from that real page load
(not a synthetically-generated one — an early attempt using a nonce from a separate `wp-cli`
process correctly failed, since a nonce is tied to the session that requested it); submitted the
real front-end edit form with the checkbox checked and again unchecked, confirming the database
column flips both ways. Loaded the real `wp-admin` post-edit screen for a test listing as an admin
and confirmed the linking UI, its checkbox's checked state, and its localized REST settings were
all present and correct. Confirmed `render_linked_section()`, the `[cd_listing_linked]` shortcode,
and the dynamic tag all render identical, correctly-grouped-by-type output, and that the
`post_type` filter attribute correctly narrows it to one type. Rebuilt the Gutenberg blocks
(`npm run build`, clean) and confirmed the compiled bundle includes the new "Linked Listings"
option and its `post_type` sub-control. All test accounts, listings, links, and details rows were
deleted afterward; the admin password (changed to authenticate a real browser-equivalent session
during testing) was restored to wp-env's default. `debug.log` stayed empty throughout; `php -l`
clean on every file touched. Also fixed, found while writing the test data: `CD_DB::empty_details()`
was missing the new `allow_external_links` key, which would have thrown an undefined-array-key
warning for any listing with no details row yet (e.g. one created without going through the normal
save pipeline).

## Phase 11.1 — Linked Listings search pagination (done)

Closed the one gap Phase 11 shipped with and flagged in its own write-up: the search box's
10-per-type cap had no way to see past it.

- **`CD_Listing_Links::search_linkable()`** takes a `$limit_per_type` argument now (still 10 by
  default) and, via a by-reference `$truncated` out-parameter, reports whether any single
  directory type's result set was actually cut off by that limit — computed by checking whether
  that type's query returned exactly `$limit_per_type` rows, not by running a second `COUNT(*)`
  query per type. `route_search()` accepts an optional `limit` request param and returns
  `{ results, truncated }` instead of a bare array (a breaking response-shape change, but this
  endpoint has exactly one real caller, the search box's own JS, updated in the same pass).
- **A hard server-side ceiling, `SEARCH_MAX_LIMIT = 50`**, clamps whatever a request asks for
  (`min(50, max(1, $limit))`) rather than trusting it outright — confirmed directly by requesting
  `limit=1000` and inspecting the actual executed SQL's `LIMIT` clause, not just the returned row
  count (a request for more rows than actually exist would return the same result whether or not
  the clamp was working, so the row count alone can't prove the clamp is real).
  Requesting an over-ceiling value is silently capped, not rejected with an error.
- **The search box's JS** tracks its own current limit (reset to 10 on every new search term),
  and renders a "Show more results…" link at the bottom of the dropdown whenever the response
  says `truncated: true` and the current limit hasn't already hit the ceiling — clicking it
  re-runs the same search at `limit + 10` and replaces the dropdown's contents. Deliberately kept
  as simple, replace-not-append pagination rather than infinite scroll or numbered pages, matching
  the scale this feature actually needs to handle.

**Verified against the real dev environment, not just written**: seeded 15 real same-owner test
listings sharing a title substring (one more than a single "show more" click needs to fully
resolve, to prove the multi-step case, not just "does one extra page exist"), confirmed the
default search returned exactly 10 with `truncated: true`, confirmed `limit=20` returned all 15
with `truncated: false`, and confirmed a request for `limit=1000` was clamped to a real `LIMIT 50`
in the executed SQL. All test data was deleted afterward. `debug.log` stayed empty throughout;
`php -l` clean on every file touched; `node --check` clean on the changed JS.

## Phase 12 — CSV Import/Export (done)

One directory type at a time, matching this plugin's per-type-table architecture (there's no
single "all listings" table to dump/load generically). Scoped through four clarifying questions
before building, given how many real design decisions a CSV feature has hiding in it: a flexible
column-mapping UI (not a strict "your headers must already match" file) since a real-world CSV
rarely already uses this plugin's internal field names, matching how GeoDirectory's own import
add-on works; **create-only** import (every row always becomes a brand-new listing, never
updates an existing one) as the safer default over a Listing-ID-driven update mode, since an
import can never silently overwrite real data this way; **no image handling in v1** (add a photo
manually afterward) to avoid the real complexity of downloading/validating arbitrary remote URLs
during import; and export scoped to "every listing of a chosen type," a self-contained admin page
rather than folded into each type's existing list-table UI.

- **New "Import / Export" admin page** (`CD_Import_Export`, under the City Directory menu). A
  plain admin-post-driven download for export (matching Directory Types/Custom Fields' own
  `admin_post_*` convention for pure admin actions); a REST-backed wizard for import — upload a
  CSV → preview its actual detected columns and sample values → map each one to a target field
  via a dropdown → run, all client-side JS talking to two new `city-directory/v1` REST routes
  (matching this plugin's established REST-for-JS-interactions convention, e.g. Listing Links,
  rather than introducing a new admin-ajax pattern).
- **One shared column/field-target list per type** (`column_definitions()`) backs both
  directions — Title/Description/Status/Owner/the base address fields/Categories/Tags/"Allow
  Others to Link to This Listing," every custom field that type defines, and (only if that type
  has `supports_events` on) the six event columns split into separate date/time/recurrence
  targets matching the front-end form's own separate inputs. Export's column headers *are* these
  same field labels, which is also what makes re-uploading a previous export auto-map correctly
  in the import wizard (the JS matches a CSV header to a target by label or key, case-insensitive)
  — confirmed directly by re-importing a real export.
- **Large imports don't risk a PHP timeout** — a CSV is uploaded once (stored as a random-token-
  named temp file under a locked-down `wp-content/uploads/cd-imports/` subfolder, tracked by a
  1-hour transient keyed to that token and the uploading admin's user id), then processed in
  batches of 25 rows per REST call, looping from the browser until every row's done, with a
  running progress readout and a final summary of how many rows were created vs. skipped (and
  why). **A bad row never aborts the rest of the import** — a missing title, for instance, is
  recorded as a per-row error and processing continues; the two shared sanitization pipelines
  this reuses (`CD_Custom_Fields::sanitize_value()`/`sanitize_value_from_csv()`, refactored out
  of the existing `$_POST`-reading `sanitize_submitted()` so form-based saves and CSV import can
  never drift onto two different validation rules for the same field type; and
  `CD_Events::build_event_fields()`, factored out of `sanitize_submitted()` the same way for the
  date/time-combining and recurrence-validating logic) mean a per-row failure is almost always a
  real data problem (an unparseable date, an invalid dropdown value) rather than a code path CSV
  import invented separately from the admin form's own rules.
- **Categories/tags** are plain comma-separated name lists on both sides — import matches an
  existing term by name or creates it if none exists (the standard WordPress-importer
  convention), export lists a listing's actual term names. **Owner** resolves an "email or
  username" column to a real user account via `get_user_by()` (falls back to whoever's running
  the import if the column's empty or the value doesn't match a real user) — export writes back
  that owner's real email specifically, so a re-imported export attributes rows to the same
  account rather than always the importing admin.
- **Geocoding needs no special CSV-import code at all** — every imported row's address fields
  flow through the exact same `CD_DB::save_details()` every other creation path (the admin
  metabox, the front-end submission form) already calls, so an imported listing with an address
  gets geocoded on creation automatically, with the same graceful `geocode_status: failed`
  fallback (rather than aborting the row) an unresolvable address already produces anywhere else
  in this plugin.

**Verified against the real dev environment, end to end, not just written**: uploaded a real
3-row CSV (one deliberately missing a title) against the real `cd_business` type with a manually
built column mapping and confirmed exactly 2 listings were created with every mapped field
(address/phone/email/website/categories) correct, the bad row reported by row number with a clear
message, `post_status` defaulting to `publish` and `post_author` to the importing admin when
neither was mapped. Exported those same two listings and confirmed the downloaded CSV's headers,
values, and `Content-Disposition` were all correct; **re-imported that exact export** and
confirmed all fields round-tripped correctly including the owner's email resolving back to the
same real account (create-only means this correctly produces two new duplicate listings rather
than updating the originals — the intended behavior, not a bug). Separately imported two real
`cd_event` rows and confirmed the date+time columns combined into the correct `event_start`/
`event_end` datetimes and `event_recurrence` saved correctly. Directly verified the "hours" field
type's JSON-string CSV representation round-trips through `sanitize_value_from_csv()` correctly,
and that `allow_external_links` saves via its CSV column the same way the front-end/admin
checkbox already does. Confirmed a non-admin got a real `403 rest_forbidden` from both REST
routes (tested with a session-matched nonce, not a `wp-cli`-generated one — see the note on this
gotcha elsewhere in this doc) and from the admin menu page itself. Confirmed a completed import's
temp file and transient are both cleaned up (re-using its token afterward is correctly rejected),
and that the plain `index.php`/`.htaccess` pair protecting the upload subfolder are both created
on first use. All test listings/users/taxonomy terms were deleted afterward. `debug.log` stayed
empty throughout; `php -l` clean on every file touched; `node --check` clean on the new JS.

## Phase 13 — Service Area Restriction (done)

Directly followed from the owner stating this project's real product scope (see "Product scope"
at the top of this file): each deployment is one city's directory, and every submission's
address must actually be in that city — not just plausible-looking. GeoDirectory's own answer to
"more than one place name" is neighborhoods; the owner was explicit that isn't wanted here —
just a small, flat list of additional accepted cities (small outlying towns considered part of
the same community, e.g. Goliad, TX might also accept Berclair, TX), each with its own state
rather than assuming they all share the primary's, since a state line can run through the middle
of what's practically one community. No country field needed — US-only, and a state is as
granular as this ever needs to go per the owner's own words.

- **New "Service Area" Settings section** (`CD_Locations` + three new `CD_Admin_Settings`
  fields): a Primary City (plain text) and Primary State (a real `<select>` of all 50 states + DC,
  not free text — avoids "Texas" vs "TX" vs "tx" ever failing to match itself), plus an
  "Additional Accepted Cities" textarea, one `City, ST` per line — the same lightweight
  newline-per-entry convention Custom Fields' own Dropdown-options field already uses, rather
  than a dynamic JS repeater UI for what's normally a short, rarely-edited list. Both the state
  dropdown and the additional-cities textarea sanitize against the same fixed 50-state-code list,
  silently dropping a malformed line (no comma, or a state that isn't real) rather than saving
  something `CD_Locations` couldn't parse back apart correctly later.
- **Leaving Primary City/State blank accepts any address** — deliberate, so a fresh install (or
  this project's own dev environment, which has nothing configured) isn't broken with every
  submission rejected before the owner has had a chance to set this up.
- **Enforced on both ways an owner's address can be set — new submission and front-end edit —
  but not the wp-admin metabox.** `CD_Submission_Form::handle_submission()` and
  `CD_Listing_Editor::handle_edit_submission()` both check the submitted city/state against
  `CD_Locations::is_allowed()` before touching the database (a rejected submission never even
  reaches `wp_insert_post()` — confirmed directly, no orphaned post is left behind), each
  following its own flow's existing error convention: the submission form redirects back with a
  `cd_error=location` query var and a specific message (extending the same `cd_submitted=0`
  message-resolution `render_form()` already had, rather than replacing it), the edit form
  `wp_die()`s with a clear message and a back-link, matching how it already does for a missing
  title. **A `manage_options` user is exempt on both fronts** — a real design choice, not an
  oversight: the wp-admin metabox has never had any address restriction and still doesn't, and
  the same trust extends to an admin using the front-end forms too, matching how admins already
  bypass ownership checks elsewhere in this plugin (Linked Listings' `can_manage()`).
- **Both front-end forms show a plain-language hint** ("This directory only accepts listings in:
  Goliad, TX; Berclair, TX...") above the address fields whenever a service area is actually
  configured, and Region becomes a `required` field at the same time (previously always
  optional) — since matching needs both city and state, leaving state blank would otherwise
  always fail with no clue why.
- **Matching is case-insensitive and trimmed** ("goliad"/"Goliad "/"GOLIAD" all match), but
  otherwise an exact match — no fuzzy/partial matching, no attempt to geocode-and-verify against
  the real address (this is a plain text-field check against the configured list, not a
  reverse-geocoding lookup).

**Verified against the real dev environment, end to end, not just written**: configured a real
"Goliad, TX" primary + "Berclair, TX"/"Fannin, TX" additional cities through the actual Settings
form; confirmed `CD_Locations::is_allowed()` directly for a matching case, a case-different
match, a wrong-city, and a right-city-wrong-state case; submitted a real out-of-area address
("Houston, TX") through the live front-end submission form and confirmed it was rejected with
the correct message *and* that no post was created at all; submitted a real Goliad address and a
real lowercase "berclair, tx" address and confirmed both succeeded and saved correctly; attempted
to edit an existing listing's address to an out-of-area city through the real front-end edit form
and confirmed it was rejected with a `400` and the listing's address was completely untouched
afterward; confirmed a `manage_options` user editing that same listing through the same front-end
form *can* set an out-of-area address (the deliberate admin bypass); confirmed an unconfigured
site (both settings blank) accepts anything; confirmed the settings sanitizers reject a
malformed state and a comma-less line while keeping valid ones. All test listings/users were
deleted afterward and the settings reset to unconfigured (this dev environment's own neutral
default, not a real deployment). `debug.log` stayed empty throughout; `php -l` clean on every
file touched.

## Phase 14 — Google Places City/Address Search (done)

Wires actual Google Places Autocomplete into the two places Phase 13 introduced plain city/state
fields — the Settings page's Service Area section and the front-end submission/edit forms'
address fields — matching the owner's explicit ask: "I want to be able to search a city to select
from a dropdown both in setting the default cities and when users add an address to their listing
submission." Before this, Places Autocomplete existed in exactly one place in this plugin (the
public search form's free-text "City, address, or ZIP" field, feeding lat/lng only) — it had never
touched Settings or a listing's own structured address fields at all.

- **Submission-form address search is plain nationwide (US) search, not biased toward the
  configured service area** — a real scope decision, made explicitly rather than assumed:
  biasing would need geocoding every configured city to a lat/lng bounding box on Settings save
  (new server-side work) just to nudge which suggestions rank first, when Phase 13's server-side
  rejection is already the actual enforcement regardless of what the autocomplete suggests. Kept
  simple, matching the existing search-form autocomplete's own precedent (also unbiased).
- **`CD_Assets::enqueue_google_maps_script()`** (new, factored out of `maybe_enqueue()`) is the
  one place that knows the Maps JS API URL shape and the "only load this if a real API key is
  configured" gate — shared by the front-end (unchanged behavior, just refactored) and a new
  `CD_Admin_Settings::enqueue()` hook that loads the same bundle on the Settings page specifically
  (`admin_enqueue_scripts`, scoped to that one page), so its new city-search boxes work too.
- **Three new binding functions in `city-directory-map.js`**, alongside the existing
  `bindLocationAutocomplete()`: `bindAddressAutocomplete()` (full street-address search for the
  submission/edit forms — splits a selected place's `address_components` into the existing
  separate address_line1/city/region/postal_code/country inputs, all of which stay visible and
  individually editable afterward rather than being replaced by one opaque field), and
  `bindPrimaryCitySearch()`/`bindAdditionalCitiesSearch()` (cities-only search, `types:
  ['(cities)']`, for the two Settings fields) built on a shared `bindCityOnlyAutocomplete()`
  helper. Every binding follows the same defensive pattern `bindLocationAutocomplete()` already
  established: a no-op if Maps/Places never loaded (no API key, network failure), so the plain
  text fields underneath are always the real fallback, never something the search box replaces
  outright.
- **"Additional Accepted Cities" gained a real search-driven add/remove list**, layered on top
  of its existing plain textarea rather than replacing it: the textarea (still exactly what
  `CD_Admin_Settings::sanitize_additional_cities()` reads, unchanged) is hidden by JS only once
  the search UI actually initializes successfully, and a visible `<ul>` list — kept in sync with
  the hidden textarea's value on every add/remove — takes its place. If Maps never loads, the
  textarea is simply never hidden and works exactly as it did in Phase 13, typed by hand.
- **No lat/lng shortcut taken** — a selected address's geometry is available from the Places
  result but deliberately not threaded into the save pipeline to skip the existing Geocoding API
  call; that would mean trusting client-supplied coordinates directly in a shared save path used
  by several other callers (admin metabox, CSV import), for a minor efficiency gain not worth the
  added risk surface. `CD_DB::save_details()` geocodes exactly as it always has, off of whatever
  ends up in the address fields regardless of how they got filled in.

**Verified without a live Google Maps API key** (none exists in this dev environment — a
standing, named gap since Phase 1, and this phase doesn't change that): confirmed the Maps
`<script>` tag is correctly *omitted* on both the Settings page and the submission form when no
key is configured (the plain text fields/textarea are the only thing present, exactly as before
this phase); set a placeholder key and confirmed the script tag's URL is built correctly
(`key`/`libraries=places`/`loading=async`/`callback=cdInitMap`) on both pages, and that `cd-map`
(defining `window.cdInitMap`) is enqueued *before* the Maps script that calls it; confirmed every
new DOM id/class the JS depends on (`cd_primary_city_search`, `cd_primary_city`,
`cd_primary_state`, `cd_additional_cities_search`, `cd_additional_cities_list`,
`cd_additional_cities`, `.cd-address-autocomplete-input`, `.cd-address-line1-input`,
`.cd-city-input`, `.cd-region-input`, `.cd-postal-input`, `.cd-country-input`) actually renders on
the real pages. Unit-tested the address-component-splitting logic directly against Google's
documented, stable Place-result shape (a synthetic "101 Courthouse Square, Goliad, TX 77963"
result and a synthetic cities-only result) and confirmed both parse correctly. **What this
doesn't and can't verify**: real Places predictions actually appearing as the owner types, since
that needs a real API key in a real browser — the next real check, once a key is added, is typing
a partial address/city in each of the three search boxes and confirming Google's own suggestions
appear and populate the right fields on selection. `debug.log` stayed empty throughout; `php -l`
clean on every file touched; `node --check` clean on the changed JS.

## Phase 15 — Facebook Auto-Post (done)

Every listing of a directory type with auto-post enabled posts to a Facebook Page the moment it's
first published — the same outcome Uncanny Automator Pro gets by talking to Facebook's Graph API
directly rather than routing through IFTTT, built directly into this plugin instead of depending on
either.

- **One Facebook Page per site, opt-in per directory type.** A new "Facebook Auto-Post" Settings
  section (`cd_facebook_page_id`/`cd_facebook_page_access_token`) holds the one Page this whole
  site posts to — matches the single-city-per-install scope, one deployment per city means one
  Page. Each directory type (Business, Event, etc.) has its own "Auto-post new listings to
  Facebook" checkbox (Directory Types → edit a type, new `facebook_autopost` column on
  `wp_cd_directory_types`) so, e.g., Events can auto-post while a quieter directory type doesn't.
- **Manual Page Access Token, not an OAuth "Connect" flow — a deliberate choice, decided with the
  owner before building.** The owner generates a long-lived Page Access Token once via Facebook's
  Graph API Explorer (needs `pages_manage_posts` + `pages_read_engagement`, using a Facebook App
  created once in Meta for Developers) and pastes it into Settings, same pattern this plugin
  already uses for Stripe and Google Maps credentials. A real "Connect" button would need its own
  registered Facebook App with a public HTTPS redirect URI — this environment doesn't have one —
  and Facebook Apps require *some* setup either way, so the simpler manual-paste path was chosen
  over building real OAuth code-exchange handling for comparatively little gain.
- **Photo post when a featured image exists, plain link post otherwise — chosen because this site
  has no Open Graph tags anywhere**, confirmed by grep before building: a plain link post would
  leave Facebook's own link-scraper guessing at a preview image with nothing to find. The photo
  post (`POST /{page_id}/photos`) passes the image's own public URL as Facebook's `url` parameter
  rather than uploading raw bytes — Facebook fetches it directly, which is simpler than building
  multipart upload handling, but does mean this only works on a real publicly-reachable domain;
  Facebook can't reach into this local dev environment to fetch an image. The link post
  (`POST /{page_id}/feed`, `message` + `link`) is the fallback when there's no featured image.
- **Fires on `transition_post_status`, not `save_post`** — the hook that actually means "just
  became published," not "saved while already published." The real once-only guard is a second,
  independent check though: `client.tasks`-style status-transition logic alone wouldn't stop a
  duplicate post if a listing is ever unpublished and republished, so `maybe_post_on_publish()`
  also bails if the listing already has a `facebook_post_id` on file — a new
  `facebook_post_id`/`facebook_posted_at` column pair on every directory type's own details table
  (`base_columns_sql()`, backfilled onto every already-existing type's table via a new
  `ensure_facebook_columns()`, same pattern `ensure_linking_column()` already established for
  exactly this "column added after other types' tables already existed" situation).
- **Never lets a Facebook failure block the actual publish.** `CD_Facebook::publish_listing()`
  logs any error via `error_log()` and returns — the listing stays published regardless, and the
  Listing Details metabox shows a plain "Not yet posted to Facebook" line (only when that type has
  auto-post enabled) as the visible signal something needs attention, rather than a separate
  error-state column that wasn't asked for. Once a post succeeds, that line becomes "Posted to
  Facebook on {date} — View post →", linking to `https://www.facebook.com/{facebook_post_id}`
  (preferring the Graph API response's `post_id` over its `id` — `post_id` is what actually
  resolves to a real timeline permalink).
- **Deliberately not built:** a configurable message template (fixed title + trimmed excerpt +
  permalink for now), a manual "post now" button for an already-published listing, and an
  interactive test-connection/test-post button in Settings — none of these were asked for, and the
  existing Stripe integration sets the precedent of not building a test button either.

**Verified against the real dev environment, real Facebook API included — not just written**:
`php -l` clean on every file touched. Confirmed the schema migration actually reaches
already-existing tables, not just new ones (`SHOW COLUMNS` on `wp_cd_directory_types` and
`wp_cd_listing_details` after bumping `CD_DB_VERSION`). Round-tripped the per-type checkbox through
the real `CD_Directory_Types::handle_save()` code path (a simulated real form POST, nonce and all)
in both directions. With Facebook left unconfigured — this dev environment's actual starting
state, and what most real installs will be in until the owner adds credentials — published a real
`cd_listing` and confirmed `debug.log` stayed empty and `facebook_post_id` stayed null: a true
no-op, not just an assumption. Then, with fake-but-present credentials (so `is_configured()` is
true), published a real listing and confirmed a genuine HTTP round trip to Facebook's actual Graph
API happened — the failure was a real Facebook error (`"Invalid OAuth access token data."`), not a
connection failure, proving the request/response/error-handling pipeline works end to end; the
publish itself was unaffected either way. Separately confirmed the once-only guard: manually
marked a listing as already-posted, republished it, and confirmed no second API call fired at all
(no new log entry) and the existing `facebook_post_id` stayed untouched. **What this can't verify
from here**: an actual post landing on a real Facebook Page, since that needs the owner's own real
Page ID and Page Access Token, and running it would post to their real public Page — the owner's
first real test, once configured, is the next real check, the same way Stripe's and Google Maps'
own entries in this file already say for their live-credential boundaries.

## Phase 16 — Map Marker Clustering (done)

Nearby listings on the map now collapse into a numbered, colored cluster marker instead of
overlapping individual pins once there are enough of them close together — the classic
GeoDirectory/Google-Maps clustering look, using Google's own official library rather than a
hand-rolled distance-grouping algorithm.

- **`@googlemaps/markerclusterer` (v2.6.2, pinned), loaded from unpkg** — same "no bundler in this
  plugin, load a UMD build straight from a CDN" convention already used for `stripe-js`, except
  version-pinned rather than always-latest: `stripe-js` is a vendor endpoint designed to be served
  unpinned, this is an ordinary versioned npm package, so pinning is the right default. Declared as
  `cd-map`'s dependency (`CD_Assets::maybe_enqueue()`) so WordPress prints its `<script>` tag first —
  `cd-map`'s `cdInitMap` references `window.markerClusterer` directly and needs it already loaded.
- **Defensive fallback, matching this file's existing convention for Maps/Places going missing**:
  if `window.markerClusterer` never loaded (CDN hiccup, ad-blocker, offline), `cdInitMap` falls back
  to its old pre-clustering behavior — every listing renders as its own plain
  `google.maps.Marker`, exactly as before this phase, rather than the map silently breaking.
- **Cluster appearance is owner-configurable, not hardcoded** — a new "Map Marker Clustering"
  Settings section: three colors (Small/Medium/Large, thresholds fixed at <10 / 10-99 / 100+ to
  match the classic recognizable clustering look) via `wp-color-picker` swatches, and a Cluster
  Radius (px) number field controlling how close markers need to be before they merge, passed
  straight through to `SuperClusterAlgorithm`. All four are `wp_localize_script`ed into the existing
  `cdSettings` object alongside the map's other front-end config, with sensible defaults
  (`#1a73e8`/`#f9ab00`/`#ea4335`/`60`) if never touched.
- **`sanitize_hex_color()` (new `CD_Admin_Settings` method)** wraps core's own `sanitize_hex_color()`
  (which returns `null` for invalid input) to a plain empty string instead — kept consistent with
  this codebase's existing sanitize-callback convention of never returning `null` back into
  `register_setting`.
- **Deliberately not built:** per-directory-type cluster colors (the spec/owner ask was site-wide,
  matching the single-city/single-map scope this whole plugin already commits to), and a cluster
  click behavior beyond the library's own default (zoom-to-bounds) — no custom cluster popup/list
  view was asked for.

**Verified against the real dev environment — real option persistence and real front-end
localization, not just written**: `php -l` clean on both changed PHP files, `node --check` clean on
`city-directory-map.js`. Confirmed the three new settings fields are genuinely wired through
WordPress's own registered-settings machinery, not just present as static methods — invoked the
real `sanitize_option_cd_cluster_color_small`/`sanitize_option_cd_cluster_radius` filter chains
directly (what `options.php` itself calls on save) and confirmed a garbage color sanitizes to an
empty string while a valid hex passes through unchanged. Set real option values via `wp option
update` (`cd_cluster_color_medium` → `#00cc66`, `cd_cluster_radius` → `80`) and confirmed, via a
real `curl` against the live archive page, that `cd-marker-clusterer`'s `<script>` tag prints
*before* `cd-map`'s (confirming the dependency order that makes `window.markerClusterer` safe to
reference), and that the page's real `cdSettings` object reflects the updated values
(`clusterColorMedium":"#00cc66"`, `clusterRadius":"80"`) while the two untouched colors correctly
fall back to their code defaults. **What this can't verify from here**: real clusters actually
rendering/splitting on user interaction, since — same standing gap as every Maps/Places feature in
this file since Phase 1 — no Google Maps API key is configured in this dev environment; the map
script itself is never fetched without one, so `cdInitMap` never runs at all yet. The owner's first
real test, once a key is added, is loading a search results page with enough nearby listings to
actually trigger a cluster and confirming it renders in the configured colors and expands on click/
zoom.

## Phase 17 — Private Address (done)

> **Changed in Phase 43:** private-address listings are now left out of "near me" / radius
> searches entirely (the distance figure, and even the ranking, could be used to narrow down where
> the listing is). The rest of this phase still applies.

A per-listing "Private Address" flag, set by the site owner in the admin metabox — the listing
keeps showing normally everywhere (search results, category browsing, "near me" radius search,
its own detail page), but its exact street address and map pin never appear publicly. Built for a
real, named use case the owner raised directly: a home-based business, or any listing whose exact
location shouldn't be public knowledge for safety/privacy reasons.

- **Scope, confirmed with the owner before building** (two clarifying questions, since "private"
  and "not on maps" could each mean more than one thing): private hides *both* the map pin and the
  public street-address text, replacing the address with just city/region (e.g. "Goliad TX")
  everywhere it would otherwise show — not only the map. It's still fully findable via "near me"/
  radius search using its real coordinates server-side (still ranked by real distance, still shows
  a "X km away" figure) — only the exact position and address text are ever withheld from a
  visitor, never its discoverability.
- **`private_address` is a new base column** (`CD_DB::base_columns_sql()`, alongside
  `allow_external_links`/`featured`), so every directory type gets it automatically —
  `ensure_private_address_column()` backfills it onto every already-existing type's table, same
  pattern `ensure_linking_column()`/`ensure_facebook_columns()` already established for exactly
  this "column added after other types' tables already existed" situation.
- **Two small `CD_DB` helpers, `is_private_address()`/`public_area_line()`, are the one place this
  rule lives** — every public-facing rendering surface calls these instead of re-deriving the
  check itself: `CD_Search::hydrate_row()` (search results + the archive grid + the map's own
  `data-listings` JSON — the map JS itself needed *no* changes at all, since it already skips any
  item whose `lat`/`lng` come back falsy), `CD_Listing_Card::item_from_post()` (Linked Listings'
  card rendering, which builds the identical shaped array from a post ID directly rather than a
  search row), `single-listing.php` (the detail page's own address line + embedded single-pin
  map), and `CD_Dynamic_Tags::tag_address()`/`tag_map()` (the `[cd_listing_address]`/
  `[cd_listing_map]` shortcodes used inside a custom Shortcode-Builder detail-page template).
  Missing any one of these would have left a real leak — a visitor could still find the exact
  address on whichever surface wasn't updated, or (worse, since lat/lng are real numbers, not just
  displayed text) read the raw coordinates straight out of that surface's own JSON with the pin
  simply not drawn.
- **The real coordinates are always nulled out before reaching the client, not just left off the
  map** — `hydrate_row()`/`item_from_post()` both null `lat`/`lng` in the array handed to the
  browser rather than only skipping the marker client-side, since a marker's absence alone
  wouldn't stop someone from reading the real position straight out of the page's own
  `data-listings`/REST JSON with dev tools. `distance_km` is still included — a rounded "how far
  away" figure doesn't reveal a position the way raw coordinates do, and the owner explicitly
  wanted radius search to keep working.
- **Admin-only, not exposed on either front-end form** — this is the site owner's call, not the
  listing's own claimant's, per the original ask ("the owner may not want..."). The checkbox lives
  only in the admin metabox (`templates/admin/metabox-details.php`), not the front-end submission
  or "edit my listing" forms. Since `CD_Metabox::collect_fields_from_request()` is the one shared
  field-collector all three forms funnel through, adding an unconditional `private_address` key
  there would have silently reset an admin-set private flag back to 0 every time a business owner
  edited their own listing (checkboxes never submit anything at all when unchecked, so there'd be
  no way to tell "this form doesn't have the field" from "the field was there and unchecked").
  Fixed with a hidden sentinel input (`cd_private_address_present`) that only the admin form
  renders alongside the real checkbox — `collect_fields_from_request()` only ever sets the
  `private_address` key when that sentinel is present, and `CD_DB::save_details()` only writes the
  column when the key is actually present in `$fields` (same `array_key_exists()` guard
  `allow_external_links` already uses), so a front-end save simply leaves the column untouched.
- **Added as a real CSV export/import column**, matching `allow_external_links`'s own precedent —
  `export_row_values()`'s existing `default` case (reads whichever raw column value is already in
  the details row) needed no changes at all; import gained the same `yes`/`true`/`1`/`y`
  normalization block already used for `allow_external_links`.
- **`CD_DB_VERSION` 10 → 11** (new column), **`CD_VERSION` 0.16.0** (asset/behavior-relevant,
  matching this project's per-phase bump convention).
- **Deliberately not built:** no per-type or per-role override of this rule (it's a flat, single
  checkbox per listing, matching the scope of every other base-column flag in this plugin), and no
  admin list-table column for it — unlike a real custom field, this is a base column outside
  `CD_Custom_Fields`'s per-type list-column system (Phase 10), and wasn't asked for.

**Verified against the real dev environment, database through browser, not just written**:
`php -l` clean on every changed PHP file. Reactivated the plugin to run the real
`CD_DB::maybe_upgrade()` migration path and confirmed `private_address` actually landed on the
existing `wp_cd_listing_details` table (`SHOW COLUMNS`) and `cd_db_version` advanced to 11. Created
a real published listing with a real address, geocoded coordinates set directly (this dev
environment still has no Google Maps API key — the same standing gap Phase 1 named, so no live
geocode call to trace), marked it private, and confirmed via the real REST endpoint
(`/wp-json/city-directory/v1/listings`) that `lat`/`lng` come back `null` and `address` comes back
`"Goliad TX"` while the real DB row still holds the real coordinates and street address — then
un-privatized it and confirmed the exact same request now returns the real coordinates and full
address, proving the gate is genuinely conditional rather than accidentally always-on. Confirmed
radius search still finds and correctly ranks the private listing by real distance
(`has_location: true`, a real `distance_km`) while still withholding its coordinates. Fetched the
real single-listing page via `curl` and confirmed no `id="cd-map"` element exists on it at all
while private, and that the street address string never appears anywhere in the page's HTML —
then confirmed both reappear once un-privatized. Called `CD_Dynamic_Tags::tag_address()`/
`tag_map()` and `CD_Listing_Card::item_from_post()` directly and confirmed each respects the flag
identically to the search/single-listing paths. Round-tripped the real admin metabox save path
(`CD_Metabox::save()`, real nonce, real `current_user_can()` check) in both directions — checkbox
unchecked correctly clears the flag, checked correctly sets it — and separately confirmed a
simulated front-end-form save (no sentinel field present at all) leaves an already-set flag
untouched rather than resetting it. Verified the CSV export column reads the real value and a CSV
import row with `private_address` set to `"yes"` correctly creates a new listing with the flag on.
All test listings/options cleaned up afterward. **What this can't verify from here**: no browser
was used (this dev environment's standing gap since Phase 1) — the one thing worth a real click-
through once one's available is opening the archive/search map with a mix of private and public
listings nearby and confirming visually that only the public ones ever get a pin, since this was
only confirmed via the JSON/HTML each page actually serves, not by watching the map render.

## Phase 18 — reCAPTCHA v3 + a custom login page (done)

Google reCAPTCHA v3 (invisible, score-based bot protection) added to this plugin's three most
bot-exposed front-end entry points — account registration, listing submission, and a brand-new
custom login form — after the owner asked directly whether reCAPTCHA was built in anywhere (it
wasn't, confirmed by grepping the whole codebase before answering). Scoped with the owner via a
few clarifying questions before building, since "recaptcha for login" turned out to raise a real
architectural question of its own: this plugin has never had its own login form at all — every
"Log in" link in it has always pointed straight at WordPress's native `wp-login.php`.

- **reCAPTCHA v3 chosen over v2 or Turnstile** — no visible checkbox/challenge for a real visitor,
  just a background score. **Coverage scoped to registration + submission only**, not listing
  claims or the front-end "edit my listing" form (both already require an existing, already-
  verified account to reach at all, making them a much smaller bot surface than "anyone can try to
  register or submit"). **wp-login.php itself is deliberately left alone** — a new `[cd_login]`
  shortcode is built as a branded *alternative*, not a replacement; the owner explicitly chose this
  over redirecting/replacing the native screen site-wide.
- **`CD_Recaptcha` (new)** — the one place reCAPTCHA's own config and Google's verification call
  live, following this plugin's established "credentials gate the feature" convention (same as
  Stripe/Google Maps/Facebook): `is_configured()` is true only once both a Site Key and Secret Key
  are set in Settings; every protected form behaves exactly as it did before this feature existed
  when they're not. `verify_request( $expected_action )` reads `$_POST['cd_recaptcha_token']`,
  posts it to Google's real `siteverify` endpoint, and checks three things: a genuine `success`
  flag, that the returned `action` matches the specific form that requested verification (so a
  token minted for, say, registration can't be replayed against submission), and a score at or
  above the owner's configured threshold (default 0.5, Google's own suggested default, editable in
  Settings). **Fails open on a genuine network error talking to Google** — a transient outage on
  Google's end (or this site's own outbound network) blocking every real registration/submission
  would be worse than occasionally letting one bot through undetected.
- **One shared hidden-input helper, `CD_Recaptcha::form_markup( $action )`**, and one shared JS
  file, `city-directory-recaptcha.js` — every protected `<form>` just needs one
  `<?php echo CD_Recaptcha::form_markup('some_action'); ?>` line next to its nonce field (a no-op,
  empty string, when reCAPTCHA isn't configured, so templates never need their own
  `is_configured()` check). The JS finds every `.cd-recaptcha-token` input on the page via its
  `data-cd-recaptcha-action` attribute, intercepts that form's submit, calls
  `grecaptcha.execute(siteKey, {action})`, fills the token in, then calls the form's own
  `.submit()` — which (unlike a real user click) never re-fires the `submit` event, so this can't
  loop. `CD_Assets::maybe_enqueue()` only loads Google's `api.js` (keyed to the site key, via
  `?render=`) and this script at all when `CD_Recaptcha::is_configured()` is true and the current
  page actually has one of the protected shortcodes (`cd_submit_listing` or the new `cd_login`) —
  a page with neither loads nothing extra.
- **`CD_Login` (new)** — `[cd_login]`, authenticating via `wp_signon()` so a visitor never has to
  leave this site's own styling/domain to log in. Shows a plain "you're already logged in / log
  out" message when already authenticated; otherwise a branded form (username/email, password,
  Remember Me, and a "Lost your password?" link that still points at core WP's own
  lost-password screen — deliberately out of scope, not asked for). `find_login_page_url()`
  mirrors `CD_Submission_Form::find_submission_page_url()`'s exact pattern — finds whichever
  published Page contains `[cd_login]`, so the owner never has to configure a URL by hand anywhere.
- **The registration gate's own "Log in" link now prefers this new page over wp-login.php**, but
  only once the owner has actually placed `[cd_login]` on a real Page — falls back to
  `wp_login_url()`, completely unchanged, until then. Carries the page the visitor was actually
  trying to reach as a `cd_redirect` query parameter (mirroring `wp_login_url()`'s own
  `redirect_to` parameter), threaded through a hidden form field so a successful login sends the
  visitor on to finish what they came to do (submitting a listing) rather than stranding them on
  the login page itself.
- **Deliberately not built:** no CAPTCHA on listing claims or "edit my listing" (see scoping
  above), no replacement of wp-login.php's own lost-password/logout screens, and no
  "remember this device" cookie beyond WordPress's own native Remember Me mechanism.

**Verified against the real dev environment, including a genuine round trip to Google's real API
— not just written**: `php -l` clean on every new/changed PHP file, `node --check` clean on the
new JS. Confirmed the exact registered `sanitize_option_cd_recaptcha_threshold` filter chain
(what Settings' own save actually invokes) clamps garbage/out-of-range input back to 0.5 while a
valid value passes through untouched. Confirmed `CD_Recaptcha` is a true no-op with no keys
configured (`is_configured()` false, `form_markup()` returns an empty string, `verify_request()`
returns `true` with no token present at all) — proving registration/submission behave completely
unchanged until the owner actually sets this up. Set real (intentionally fake) site/secret keys
and confirmed `verify_request()` correctly rejects both a missing token and a bogus one — the
bogus-token rejection is a **real HTTPS round trip to `https://www.google.com/recaptcha/api/siteverify`**,
confirmed by capturing its actual response body (`{"success":false,"error-codes":
["invalid-input-response"]}`, Google's own documented shape) rather than trusting a stub. For the
new login page: this dev environment turned out to have **no theme installed at all**
(`wp theme list` returns zero rows) — a separate, pre-existing gap discovered while trying to
`curl` the real page, explaining why *every* plain WordPress Page (even the default "Sample
Page," unrelated to any of this session's code) returns an empty body, while `cd_listing`
singular/archive pages still render fully (this plugin ships its own complete templates for
those, bypassing the theme entirely — see the Architecture section on working with any theme via
overrides). Worked around it by calling `CD_Login::render_form()`/`CD_Submission_Form::render_form()`
directly and inspecting their real returned HTML instead of the theme-wrapped page: confirmed the
nonce, the `cd-recaptcha-token` hidden input with the right `data-cd-recaptcha-action`, the
already-logged-in branch's real logout link, and — with a real Page created containing
`[cd_login]` — that `find_login_page_url()` resolves it and the registration form's "Log in" link
correctly carries a real, URL-encoded `cd_redirect` back to the submission page. Confirmed the
`cd_login_redirect` hidden field picks up a `cd_redirect` query parameter correctly. Verified the
two things `handle_login()` composes directly, since a bare `wp eval` process can't gracefully
continue past its own `wp_safe_redirect()`/`exit` the way a real browser follows a redirect:
`wp_signon()` itself correctly returns a `WP_Error` for a wrong password and a real `WP_User` for
the right one, against a real test account. All test pages/users/options cleaned up afterward.
**What this can't verify from here**: no real browser, so no real Google-issued token — the
owner's first real check, once a real Site Key/Secret Key are in Settings, is opening the actual
registration/submission/login forms in a browser and confirming a legitimate submission passes
through invisibly with no user-visible friction, plus installing an actual theme at some point,
independent of this feature, so plain Pages (not just this plugin's own CPT templates) render
normally too.

## Phase 19 — Photo Gallery, Listing Badges & Featured Spotlight, Grid/List View, Theme Homepage & App Nav (done)

Four loosely related pieces built in the same session, off two standing owner asks: a real photo
gallery (formalizing the "worth adding if a real photo gallery gets built later" gap noted above)
and Featured Spotlight/badges as a generalization of packages' old single `is_featured` flag, plus
two smaller adds bundled the same session — a grid/list view toggle for the search results page,
and the theme's homepage hero + app-style bottom mobile nav + footer menu (building on the
companion theme's own scaffold, added earlier the same day — see the "Closed for local dev" note
above).

**Photo Gallery (`CD_Gallery`, new).** A real multi-photo gallery per listing, beyond the one
featured image every listing already has (`_thumbnail_id`), capped by the listing's package
(`CD_Packages.max_photos` — new column, `0` meaning no gallery at all beyond the featured image,
unlike `max_categories`'s own "0 = unlimited" convention, since a gallery genuinely defaults to off
rather than unlimited). Deliberately postmeta (`_cd_gallery_ids`, an ordered array of attachment
IDs) rather than a new `wp_cd_listing_details` column — matches the existing precedent that the
featured photo itself is already `_thumbnail_id` postmeta, not a structured/searchable column;
nobody needs to search/sort/filter by gallery contents.
- Shared upload/remove logic (`CD_Gallery::handle_upload()`/`remove_id()`) is called from three
  places rather than triplicated: the front-end submission form (`CD_Submission_Form`, where the
  just-chosen package's `max_photos` is passed in directly, since no subscription row exists yet to
  look one up through), the front-end "edit my listing" form (`CD_Listing_Editor`), and the admin
  metabox (`CD_Metabox`). Upload is a plain loop, not all-or-nothing — one bad file among several
  shouldn't lose the rest, matching this plugin's existing best-effort convention (e.g. CSV import's
  featured-image-URL column).
- CSV import/export gained a matching `gallery_image_urls` column (comma-separated), reusing
  `media_sideload_image()` the same best-effort way the existing `featured_image_url` column
  already does — no `max_photos` cap applied on import, since CSV rows are create-only and never
  assign a package.
- Single-listing pages show the gallery as a thumbnail strip with a click-to-enlarge lightbox
  (`city-directory-gallery.js`, new — a small standalone script, no library, same convention as
  `city-directory-recaptcha.js`).

**Listing Badges & Featured Spotlight (`CD_Badges`, new; `[cd_featured_spotlight]`).**
Generalizes what used to be a single hardcoded "featured" checkbox on a package into an
open-ended, owner-managed taxonomy (`cd_listing_badge` — Featured, Sponsored, New, Editor's Pick,
whatever the owner wants), registered across every directory type at once (same reasoning
`register_taxonomy()`'s own docblock gives: packages already work across every type, so badges need
to too). A badge can be marked "boost to top" right on its own term-edit screen (real term meta,
`cd_badge_boost_sort`) — which badge(s), if any, count as "featured" for sorting is now
owner-configurable data, not a hardcoded name. A package's `badge_term_ids` column (JSON-encoded
term IDs, replacing the old `is_featured` boolean outright — confirmed zero real rows used it
before dropping, no migration needed) grants a fixed set of badges to every listing subscribed to
it; `CD_Subscriptions::sync_listing_columns()` does a full-replace `wp_set_object_terms()` on each
sync (not additive — badges here are package-driven, not independently stackable), and
`CD_Packages::handle_save()` now re-syncs every listing already on a package the moment its badge
grant changes, so an existing subscriber doesn't have to wait for their own subscription to
independently change first.
- `[cd_featured_spotlight badge="" count="6" post_type=""]` (new, `CD_Search`) — a rotating
  showcase of whichever listings currently hold a boost-flagged badge, spanning every directory
  type by default or narrowed to one via `post_type`, or to one specific badge via its slug. Reuses
  `CD_Listing_Card::render()` per listing (same shared-card-component pattern Linked Listings
  already established) and renders nothing at all — no empty wrapper — if no badge resolves or
  nothing currently qualifies, matching this plugin's existing convention for an
  empty/misconfigured shortcode. Ordered by `CD_Search::badge_rand_seed()` — a plain `RAND(seed)`
  in MySQL, seeded off the current UTC day (`gmdate('Ymd')`) — so a paid placement holds a stable
  position across every page load for a full day rather than reshuffling mid-browse, while still
  rotating fairly among every boosted listing once the day changes; a genuinely one-off "surprise
  me" visitor sort (search's own new `random` orderby option, plain unseeded `RAND()`) has no need
  for that stability and doesn't get it.
- **A real gap found and fixed while verifying this, not by inspection alone:** badges assigned to
  a listing *outside* the package flow — e.g. an owner tagging a listing directly through its own
  post-edit screen, which gets the standard WordPress tag-style metabox for free since this
  taxonomy is `public`/non-hierarchical — correctly showed up in `[cd_featured_spotlight]` (which
  reads live term data) but never floated the listing to the top of search results or showed its
  card's "Featured" badge, both of which read the *cached* `featured` column on
  `wp_cd_*_details` instead. Two different sources of truth for the same question, silently
  disagreeing. Fixed with `CD_Badges::maybe_sync_featured_column()`, hooked to WordPress's own
  `set_object_terms` action (filtered to this taxonomy) — the one action guaranteed to fire for
  every way a post's terms can be set, package-driven or direct — recomputing the cached column
  from live badge data every time. Verified in a throwaway listing in the real dev environment:
  assigning the badge directly now correctly sets the cache and floats the listing to the top of
  `CD_Search::query()`'s results; removing it clears the cache again; the pre-existing
  package-driven sync path (`CD_Subscriptions::sync_listing_columns()`) still works unchanged.
- Packages admin (`packages-form.php`/`packages-list.php`) now shows badge checkboxes (with a
  helper link to the term-management screen when no badges exist yet) and a Max Gallery Photos
  field in place of the old single "Featured placement" checkbox.

**Grid/List view toggle (`content-listings.php`, `city-directory-map.js`).** A plain CSS class
swap on the same `.cd-listing-grid` markup — no query or backend change, since both views render
the exact same server-supplied items. Remembered per-visitor in `localStorage` (this plugin's
existing "lightweight per-viewer convenience" convention), degrading silently to always-grid if
storage throws (private browsing, blocked site data).

**Theme: homepage hero + app-style bottom mobile nav + footer menu.** Three small additions to
the companion theme scaffolded earlier the same day. `front-page.php` (new) adds a hero/search
section (`[cd_search_form]` via `do_shortcode()` — shortcodes are this plugin's stable public
interface for a theme to embed its content, matching the "works with any theme" architecture, so
the theme calls into the plugin through the shortcode layer rather than its PHP classes directly)
above the normal page-content loop, so whatever's set as the site's actual Front Page in Settings →
Reading still displays underneath it unchanged. The primary menu becomes an always-visible,
icon-row-style bottom tab bar below a small-screen breakpoint (`.cd-app-nav` in `style.css`) — the
*same* menu, CSS-repositioned, not a second `wp_nav_menu()` call or a second registered location; a
fixed bottom bar has no room for flyout sub-menus, so sub-items simply don't render there (this
menu's real content is already flat, so that's not a loss in practice). A new `menu-2` ("Footer")
nav location gives `footer.php` an optional secondary link row, shown only when the owner has
actually assigned a menu to it (`has_nav_menu()`).

**Deliberately not built:** a real photo-gallery editor/cropper for gallery images (mirrors the
earlier decision to remove the single-image editor entirely, not revisited here); a way for the
owner to configure `badge_rand_seed()`'s rotation window (fixed at one UTC day, not exposed as a
setting — judged not worth a Settings field for what's a reasonable, documented default).

**Verified against the real dev environment**: `php -l` clean on every new/changed PHP file (23
files), `node --check` clean on both new/changed JS files. Confirmed live in the running dev
container (already up from earlier the same day) rather than a fresh boot: the plugin/theme are
active at the bumped version (0.19.0 / DB version 12), confirming `CD_DB::ensure_package_columns()`'s
migration (adds `max_photos`/`badge_term_ids`, drops the old `is_featured` column) already ran
cleanly against real data with nothing left to migrate. `[cd_featured_spotlight]` and the
featured-column sync fix were verified end to end in the real dev environment via a throwaway
badge term and listing (cleaned up after): `badge_rand_seed()` is stable within the same call; a
listing assigned the boost badge directly is found by `featured_spotlight_ids()`, renders in the
default shortcode and via an explicit `badge=` slug, shows its card's Featured badge, and floats to
the top of `CD_Search::query()`'s results; an unresolvable `badge=` slug and a badge with nothing
currently boosted both correctly render nothing; removing the badge reverses all of the above; the
pre-existing package-driven sync path (`CD_Subscriptions::sync_listing_columns()`) still sets the
same cached column and badge assignment correctly, unchanged by this session's fix. **What this
can't verify from here**: no real browser, so the lightbox, the grid/list toggle, the bottom
app-nav tab bar, and the homepage hero have only been confirmed by code tracing and `php -l`/`node
--check`, not by actually clicking through them — same standing gap as every other phase (see the
top-of-file note).

## Phase 20 — Per-City Branding: Primary Color (done)

Closes the "no actual mechanism yet for setting a per-city logo or color scheme" gap the
Multi-city deployment model section named as a real, open follow-up when the companion theme was
first scaffolded. Split into two questions before building, since only one of them turned out to
need any new code: **logo** needed nothing at all — the theme already ships `_s`'s stock
`add_theme_support('custom-logo')` (`functions.php`) with `the_custom_logo()` already called in
`header.php`'s site-branding block, so WordPress's own native Customizer → Site Identity → Logo
already covers a per-city logo completely; that was just never recognized as already satisfying
the gap. **Color** genuinely needed building.

- **One new Customizer control, "City Directory Branding" → Primary/Brand Color**
  (`themes/we-are-city-directory-theme/inc/branding.php`, new — following the theme's existing
  `inc/*.php`-per-concern convention rather than growing the pre-existing `inc/customizer.php`).
  A single `cd_primary_color` setting (`WP_Customize_Color_Control`, sanitized via
  `sanitize_hex_color`), output via `wp_head` as one CSS custom property:
  `:root{--cd-primary-color:<hex>;}`. Deliberately no default hex on the setting itself — an
  unset/blank value means nothing is output at all, so every existing install (or a fresh one
  where the owner hasn't touched this yet) keeps its exact current colors unchanged, matching this
  plugin's standing "existing behavior unchanged until explicitly configured" convention
  (`CD_Recaptcha::is_configured()`, `CD_Badges`'s boost flag, etc.). Re-validated with a plain hex
  regex at output time too, not just trusting `sanitize_hex_color()` at save time — same
  defense-in-depth already applied to the reCAPTCHA threshold's own clamping filter.
- **Both this theme's `style.css` and the City Directory plugin's own `city-directory.css` read
  the same variable**, each with its own historical color as the `var()` fallback — so the two
  stylesheets converge to one shared brand color the moment a city sets it, but a city that never
  does sees zero visual change from before this phase. Theme: the site's base link color
  (`a { color: var(--cd-primary-color, #4169e1); }` — `_s`'s stock royalblue default;
  `:visited`/`:hover` left as plain theme defaults rather than trying to derive a whole
  hover/visited palette from one brand color). Plugin: every "primary action" blue across
  `city-directory.css` — buttons, active states, borders on the search form, packages, and view
  toggle — twelve occurrences. **A real, harmless inconsistency found and fixed along the way**:
  those twelve occurrences were actually two slightly different blues left over from different
  build phases (`#185fa5` dominant everywhere, `#1a73e8` on just the grid/list view-toggle's
  active state from Phase 19) — consolidated onto one shared fallback (`#185fa5`) so the whole
  plugin now has one consistent default brand color even before a city sets anything, not just a
  shared variable name pointing at two different literal defaults. Deliberately **not** touched:
  the star-rating orange, and the success/error greens/reds — those are semantic status colors,
  not brand identity, and remapping them would be a real behavior/meaning change, not a
  consolidation.
- `CD_VERSION` bumped to `0.19.1` (cache-bust for the changed `city-directory.css` — no schema
  change, so `CD_DB_VERSION` stays at `12`); the theme's own version (`style.css` header +
  `WE_ARE_CITY_DIRECTORY_THEME_VERSION`) bumped to `1.0.1` for the same reason.

**Verified against the real dev environment**: `php -l` clean on every changed/new PHP file;
plugin/theme still active with no fatal at the bumped versions after adding the new
`inc/branding.php` require. The Customizer control itself was verified by bootstrapping a real
`WP_Customize_Manager` (`register_controls()` then firing `customize_register`, matching how core
actually initializes it) via `wp eval-file`, confirming the setting and a genuine
`WP_Customize_Color_Control` instance are both registered. The CSS-variable output was verified
against a **real HTTP request** (`curl` against the running dev site, not just `wp eval-file`):
unset renders no `<style id="cd-branding-vars">` tag at all; `wp theme mod set cd_primary_color
"#ff5500"` makes it appear on the real homepage response with the exact value; removing the mod
makes it disappear again; the plugin's own `city-directory.css`, fetched live over HTTP, confirmed
serving the new `var(--cd-primary-color, #185fa5)` rules; the listings archive page still returns
a real `200`. A non-hex value was also confirmed to render nothing rather than broken CSS (defense
in depth), and `sanitize_hex_color()` itself confirmed to reject it the way the real Customizer
save path would. All test theme_mods removed afterward — the real dev environment is left exactly
as it was. **What this can't verify from here**: no real browser, so the Customizer's own color-
picker UI and live front-end appearance have only been confirmed via `curl`/`wp-cli`, not by
actually opening Appearance → Customize and picking a color by hand — same standing gap as every
other phase.

**Housekeeping, 2026-09-11: the plugin folder was renamed `plugins/city-directory` →
`plugins/we-are-city-directory-plugin`**, matching the repo's own name (the owner noticed the
mismatch on GitHub). A `git mv` (tracked as a clean rename, not add+delete), a matching update to
`.wp-env.json`'s `plugins` entry, and a sweep of every `plugins/city-directory` path reference in
this file and CLAUDE.md — nothing inside the plugin's own code hardcoded that path except one
docblock comment (`CD_Blocks`), also fixed. **Deliberately not renamed**: the plugin's main file
(`city-directory.php` — a folder name and main file name don't need to match in WordPress, and
many real plugins differ), its `Text Domain` (`city-directory`), `CD_*` class names, `cd_*`
shortcodes/table names, and its own dev-tooling `package.json` `name` field — none of those were
what was asked, and touching them would mean rewriting hundreds of unrelated strings for a
purely cosmetic mismatch. **A real operational consequence, not just a path change:** WordPress
identifies an active plugin by its folder+file path, so this rename made the dev site's copy show
up as a brand-new, *inactive* plugin the moment the folder changed — confirmed via `wp plugin
list` right after restarting the dev environment (`we-are-city-directory-plugin`, `inactive`,
still correctly at version `0.19.1`) and fixed with one `wp plugin activate
we-are-city-directory-plugin`. Verified safe before and after: `dbDelta()`-based table creation is
idempotent by design, and `cd_db_version` read back as `12` (unchanged) after reactivation — no
migration re-ran, confirming this was purely a re-registration, not a fresh install. All of
`wp_cd_custom_fields`/`wp_cd_directory_types`/`wp_cd_subscriptions`/`wp_cd_verification_tokens`'s
existing real row counts were confirmed unchanged before and after. The dev environment itself
needed a full stop/start to pick up the new mount path from `.wp-env.json` (a plain `wp-env start`
re-run alone didn't bring the WordPress/cli containers back up for reasons not fully chased down —
`docker compose up -d wordpress cli` against the regenerated compose file did). **Anyone else with
a local checkout of this repo** will hit the same "shows as inactive" moment after pulling this
change and restarting their own dev environment — that's expected, not a bug, and the fix is the
same one-line `wp plugin activate we-are-city-directory-plugin`.

## Phase 21 — Native Divi Builder Modules (done, verification-limited — see below)

Closes the "no real Divi module or Elementor widget integration" gap — the owner confirmed Divi
is the only page builder he actually uses (this project is entirely his own), so this is scoped to
Divi only; Elementor was deliberately never built, not just deferred alongside it. Before this,
Divi could already *embed* this plugin's shortcodes (Divi's own generic "Code"/"Shortcode" module
runs `do_shortcode()` like anything else that does), just without a native settings panel — the
same jump the Gutenberg blocks (`CD_Blocks`, Phase 5) already made over raw shortcode text.

- **`CD_Divi` (new) + `includes/divi-modules/` (7 new files)** — one real `ET_Builder_Module`
  subclass per general-purpose, drop-anywhere shortcode: Listings, Search Form, Submit Listing,
  Login, Featured Spotlight, My Subscription, Events Calendar. Registered the standard, documented
  way (hook `et_builder_ready`, defensively re-check `class_exists('ET_Builder_Module')`, then
  `require` and instantiate each module class — Divi's own `ET_Builder_Element` constructor is
  what actually registers the module, and the real WordPress shortcode backing it, the moment it's
  instantiated) — a complete no-op with zero output when Divi isn't installed/active, same
  dependency-gates-the-feature convention as `CD_Recaptcha`/`CD_Stripe`/`CD_Geocoding`. Every
  module's `render()` calls straight into the exact same public static method its shortcode
  already calls (`CD_Search::render_listings()`, `CD_Login::render_form()`, etc.) — same
  "can never drift apart" discipline `CD_Blocks`' own docblock already commits to for the
  Gutenberg blocks. `$vb_support = 'on'` on every module, for live editing in Divi's front-end
  Visual Builder, not just the legacy backend builder.
- **Deliberately excluded**: `CD_Dynamic_Tags`' `cd_listing_*` shortcodes (the Gutenberg
  "listing-tag" block's own real counterpart) — those are for building a custom single-listing
  detail template one field at a time, a different use case from "drop a whole feature on any
  page." Divi's own equivalent would be its Theme Builder's dynamic-content system, a separate,
  not-yet-scoped integration.
- **Directory Type fields reuse `CD_Directory_Types::select_options()`** (already shared by
  `CD_Shortcode_Builder` and `CD_Blocks` "so both offer identical choices," per that method's own
  docblock — this makes it a third consumer of the same one list, not a new one) via a small
  `CD_Divi::post_type_field_options()` wrapper that adds the blank "use the plugin's own default"
  option every `post_type` field elsewhere in this plugin already supports. `category` (Listings)
  and `badge` (Featured Spotlight) stayed plain text fields taking a raw slug, matching the
  shortcode's own interface exactly — a fully dynamic, post-type-dependent category dropdown would
  need real JS wiring Divi's declarative field system doesn't give for free, judged not worth
  building for a field used relatively rarely.
- **A real, load-bearing gap found and fixed while building this, not just for Divi's benefit:**
  `CD_Assets::should_load()`/`has_shortcode()` gate every piece of this plugin's CSS/JS
  (`city-directory.css`, the map bundle, etc.) on `has_shortcode( $post->post_content, '<tag>' )`
  — but since a Divi module is registered as its *own*, differently-named WordPress shortcode
  (`cd_divi_listings`, not `cd_listings`), a page built entirely with Divi modules would never
  match any of the existing checks at all, meaning **zero** plugin CSS/JS would load and every
  Divi-built module would render completely unstyled. Fixed with a `DIVI_TAG_MAP` inside
  `CD_Assets` and one small change to `has_shortcode()` itself — it now also checks a tag's
  Divi-module equivalent, so every existing call site (the base CSS/map bundle, the Stripe
  checkout/subscription scripts, the reCAPTCHA script) picked this up with **zero** call-site
  changes, Divi-aware by construction. **While tracing this, found and fixed a second, entirely
  separate pre-existing gap, unrelated to Divi**: `cd_events_calendar` (Phase 9) and
  `cd_featured_spotlight` (Phase 19) were never added to `should_load()`'s own shortcode-tag list
  in the first place — either one embedded alone on an otherwise-plain page (not a directory-type
  singular/archive/taxonomy page, where the base CSS loads for an unrelated reason) has been
  rendering completely unstyled since the day each was built, plain shortcode or not, Divi or not.
  Both are now covered.
- `CD_VERSION` bumped to `0.20.0` (a real new feature, not just a cache-bust — `CD_DB_VERSION`
  stays at `12`, no schema change).

**Verified against the real dev environment, with one real, stated limit this write-up won't
paper over: this dev environment has no actual Divi installation, and Divi is a paid product this
environment can't install on its own** (same category of gap as the still-open "no real Google
Maps API key"/"no real Stripe test-mode keys" — see the top-of-file Known gaps list). What *was*
verified for real, not just by inspection: `php -l` clean on every new/changed file; the plugin
stays active with no fatal at the bumped version, with `ET_Builder_Module` confirmed absent and
`CD_Divi` confirmed present — proving the no-op-when-Divi's-not-installed path genuinely does
nothing rather than erroring. The `CD_Assets` fix was verified two ways against real WordPress
posts, not simulated: real pages containing a plain `[cd_events_calendar]`/`[cd_featured_spotlight]`
were confirmed (via real `curl` requests) to now load `city-directory.css`, where they previously
wouldn't have. For the Divi-tag path specifically — which genuinely can't be exercised without
Divi actually registering `cd_divi_*` as real shortcodes (confirmed directly: WordPress's own
`has_shortcode()` only matches *already-registered* tags, not just bracket-text in a string, so a
real page containing literal `[cd_divi_listings]` text shows `city-directory.css` *not* loading in
this Divi-less environment — expected, not a bug) — the fix was still verified against the actual
production `CD_Assets::has_shortcode()` method itself (via reflection, not a re-derived copy of
the logic) by registering the same fake shortcodes Divi's own `ET_Builder_Element` constructor is
documented to register the moment a module is instantiated, then re-checking real database-backed
test pages: all five directory-type-bearing modules' Divi tags correctly resolved to their base
tag afterward. All test pages/posts were deleted afterward, leaving no trace. **What this genuinely
cannot verify from here, and needs the owner's own real Divi install to confirm**: that the field
definitions (`get_fields()`/`get_settings_modal_toggles()`) actually render a working settings
panel in Divi's real admin UI, that Visual Builder live-preview (`$vb_support = 'on'`) behaves as
expected, and that each module's output looks and functions correctly once dropped on a real Divi
page — none of that can be exercised without Divi itself. **First real check once Divi is
installed on an actual site**: add each module to a page from Divi's own module list, confirm its
Content-tab fields appear and work, and confirm the front end renders identically to the
equivalent shortcode.

## Phase 22 — Configurable Default Sort Order for Listings (done)

Owner question, direct: can a Listings display be set to a fixed sort order (date added,
alphabetical, random, etc.) rather than only whatever a visitor picks? Sorting itself already
existed (`CD_Search::query()`'s `orderby` branches — Newest/Alphabetical/Random/Highest Rated) but
was **only ever settable by a visitor**, via `[cd_search_form]`'s Sort dropdown or a hand-typed
`?cd_orderby=` URL parameter — a bare `[cd_listings]` with no paired search form always showed
Newest-first, with nothing anywhere to change that default. True across all three ways this
plugin's Listings display can be used (shortcode, Gutenberg block, and Phase 21's new Divi
module), since all three ultimately call the same `CD_Search::render_listings()`.

- **One new `orderby` shortcode attribute**, `[cd_listings orderby="title"]` — same four values
  the search form's own dropdown already uses (`''` Newest, `title` Alphabetical A-Z, `random`
  Random, `rating` Highest Rated). Precedence follows the exact pattern `category` already
  established one line above it in `render_listings()`: a visitor's own `$_GET['cd_orderby']`
  (from a paired search form, or a hand-typed URL) always wins when present; this attribute is
  only the fallback when it's genuinely absent from the request. Verified this precedence holds
  even for a visitor *explicitly* picking "Newest" (an `isset`-but-empty `$_GET['cd_orderby']`,
  not merely a missing one) against a shortcode configured for a different default — PHP's `??`
  only falls through on unset/null, never on an isset-but-empty string, so this was correct by
  construction, confirmed rather than assumed.
- **Gutenberg "Listings" block** gained a matching "Default Sort Order" dropdown in its Inspector
  panel (`orderby` attribute, `src/blocks/listings/`), with the same visitor-always-wins note as
  its own help text. `CD_Blocks::enqueue_editor_data()`'s localized `cdBlocksData` gained a new
  `reviewsEnabled` flag so this dropdown can conditionally show "Highest Rated" the same way the
  front-end search form's own dropdown already does (`CD_Reviews::enabled()`), rather than always
  showing an option that might do nothing useful. Required a real rebuild
  (`npm install && npm run build` in `plugins/we-are-city-directory-plugin/`) to take effect —
  `node_modules` didn't exist in this checkout yet, so this was a fresh install, not just a
  re-build.
- **The Divi "Listings" module (Phase 21)** gained the same field — `CD_Divi::orderby_field_options()`
  (new, mirrors the existing `post_type_field_options()` pattern) builds the same four-option list,
  again conditional on `CD_Reviews::enabled()`.
- `CD_VERSION` bumped to `0.20.1` (no schema change, `CD_DB_VERSION` stays at `12`) — not strictly
  needed for the block's own JS/CSS cache-busting, since `wp-scripts`' compiled `index.asset.php`
  already self-versions off a content hash independent of `CD_VERSION`, but bumped anyway for this
  plugin's own version-tracking consistency.

**Verified against the real dev environment with real data, not just by inspection**: `php -l`
clean on every changed PHP file; `npm run build` completed with "webpack ... compiled
successfully" (the real check for the block's JSX, since `node --check` can't parse JSX at all).
Three throwaway listings with distinct titles and timestamps, created and torn down in the real
dev environment, confirmed all of: no `orderby` attribute at all still defaults to Newest exactly
as before this phase (no regression); `orderby="title"` genuinely sorts alphabetically; an absent
`$_GET['cd_orderby']` correctly falls through to the shortcode's own configured default; a real,
*present* `$_GET['cd_orderby']` (including an explicitly-empty "Newest" selection) still correctly
overrides a differently-configured shortcode default. The plugin stayed active with no fatal
throughout, at the bumped version. **What this can't verify from here**: no real browser, so the
Gutenberg block's own Inspector dropdown and the Divi module's settings-panel field (same standing
limitation as Phase 21) haven't been clicked through by hand — only their compiled/registered
output was confirmed correct.

## Phase 23 — Native WordPress Update Notifications, and Splitting the Plugin/Theme into Their Own Repos (done)

Owner question, direct: "how will updates be made live on the [test] website... isn't there a way
to make the github repo notify wordpress themes and plugins when there's a new update available?"
Confirmed this is exactly the same mechanism already proven working in the owner's own
`gd-google-places-importer` plugin (checked its real, public source directly rather than assuming)
— `YahnisElsts/plugin-update-checker` v5.7, vendored straight into the plugin, giving WordPress a
real, native "Update Available" banner and one-click update sourced from GitHub instead of
wordpress.org.

- **A real blocker found before any of it was wired up, not discovered live**: this library
  expects a plugin/theme's main file to sit at the *root* of the GitHub repo it watches (confirmed
  directly in the vendored source — `getRemoteFile()` is called with `basename($pluginFile)`, no
  path prefix, and the archive-download URL is a zipball of the *entire* repo at that ref) — a
  method invented mid-build (`setSubdirectory()`) to work around `we-are-city-directory` being a
  monorepo with the plugin and theme each nested a level down turned out not to exist at all.
  Caught by grepping the real vendored library source before ever running the code, not by a
  runtime crash.
- **Resolution: split the deployable code into two new repos**, `we-are-city-directory-plugin` and
  `we-are-city-directory-theme` — each a lean, root-level mirror of just that piece, matching
  `gd-google-places-importer`'s own shape exactly. **This repo stays the real development home**:
  every future commit, the full phase-by-phase history, and this README/CLAUDE.md all continue to
  live and get edited here exactly as before — nothing about day-to-day work changes. The two new
  repos are "publish" targets, synced from here (current subdirectory contents copied over,
  version bumped, pushed) whenever a change is actually ready to go live on real sites, not on
  every small commit — the same way most projects don't auto-deploy every commit straight to
  production. Both created with **fresh git history** (not preserved/filtered from this repo's own
  history) — a deliberate choice, not a limitation: the real narrative record for this whole
  project has always lived in README/CLAUDE.md prose, not in individual commit messages, and that
  stays fully intact here regardless of what the two mirrors' own git logs look like. Each mirror
  got its own single initial commit plus a short `README.md` pointing back here for full context.
- **`YahnisElsts/plugin-update-checker` v5.7 vendored into both** `plugins/we-are-city-directory-plugin/vendor/plugin-update-checker/`
  and `themes/we-are-city-directory-theme/vendor/plugin-update-checker/` — two independent copies
  (not shared/symlinked), which is the library's own intended, supported usage for exactly this
  "bundled into more than one thing active on the same site" case: every one of its class
  declarations is wrapped in `class_exists(..., false)` guards specifically so two copies (even
  different versions) can coexist without a redeclaration fatal. Confirmed this holds for real —
  the dev site boots clean with both the plugin's and the theme's own copies loading simultaneously.
- **Wired into `city-directory.php` and `functions.php`** (`PucFactory::buildUpdateChecker()`,
  `setBranch('main')`), each pointed at its own new distribution repo (**not** the combined dev
  repo — that's the one thing that had to differ from `gd-google-places-importer`'s setup, since
  this library only ever watches one specific repo per instance). Both repos are private, so a
  GitHub personal access token is required for the check to actually succeed — added a new
  **Settings → Automatic Updates** field (`cd_github_access_token`, plain WP option, `type=password`
  input, same convention as every other credential on this page) that both the plugin's and the
  theme's update checker read; the theme's own `functions.php` reads this same
  plugin-defined option directly (`get_option('cd_github_access_token')`) rather than duplicating a
  second settings field, since it's genuinely one shared credential for one owner across both
  private repos.

**Verified against the real dev environment, with the same honest limit this project has already
applied to Stripe/Maps/reCAPTCHA/Divi**: no real GitHub personal access token exists in this
environment (can't be generated without the owner's own GitHub account), so the actual
authenticated "does WordPress correctly detect and offer a real update" round trip is unverified
from here. What *was* verified for real: `php -l` clean on every changed file; the dev site boots
with no fatal with both plugins' PUC copies loaded simultaneously, confirming the
class-redeclaration-safety claim rather than just trusting the library's own docs; the new Settings
section/field render correctly via a direct function call; both `we-are-city-directory-plugin` and
`we-are-city-directory-theme` were confirmed to genuinely exist and hold real, correctly-rooted
content (`city-directory.php`/`style.css` at repo root, matching what the update checker expects)
via `git ls-remote` and the GitHub Contents API — a request for `city-directory.php` at each new
repo's root correctly returns a clean `404 Not Found` (the *expected* response for an
unauthenticated request against a real, existing *private* repo, not a malformed-path or
repo-doesn't-exist error), confirming the request shape the update checker will make is exactly
right and the only missing piece is the access token. **First real check once a token is added**:
paste a GitHub personal access token (scoped read-only to just these two repos) into Settings →
Automatic Updates, then confirm both the Plugins and Themes screens actually show an update
notification the next time either repo's `Version` is bumped past what's installed.

**Plugin half confirmed by the owner on a real site, in a real browser (2026-09-25).** With a
fine-grained token owned by `we-are-web-services` saved in Settings → Automatic Updates, the site
was offered a newer plugin version from the private `we-are-city-directory-plugin` repo and updated
through WordPress's normal Update button. That exercises the whole chain: authenticated update check,
authenticated download, and the folder staying `we-are-city-directory-plugin`-named across the update.
The theme half uses the identical mechanism and token but hasn't been exercised yet, because no newer
theme version has been published since that site installed 1.0.3.

## Phase 24 — Bulk Import from Google Places, with Optional AI Descriptions (done)

Owner request: bring the feature set of `gd-google-places-importer` (the owner's standalone
plugin that bulk-imports businesses from the Google Places API into GeoDirectory, optionally
writing each description via Claude) into this plugin — but this plugin isn't GeoDirectory, so
the source plugin's approach was read in full first and re-targeted at this plugin's own
architecture rather than copied as-is. New: `CD_Google_Places_Import`
(`includes/class-cd-google-places-import.php`), a **Directory Types → Import from Google
Places** admin page (search by category or business name, preview + edit each result, select
and import) plus a **Places Import History** page (place-ID-based dedupe, bulk-publish drafts).

- **Reuses `cd_google_maps_api_key`** (Settings → City Directory) for both the Places API (New)
  and Geocoding calls — no separate Google key, since README's own setup instructions already
  told the owner to enable Places API alongside Geocoding/Maps JavaScript on that one key.
- **Maps into this plugin's real schema, not GeoDirectory's**: address fields go through
  `CD_DB::save_details()` (auto-geocoded exactly like a front-end submission or CSV import would
  be), phone/website/hours are only written when the *chosen directory type* actually has a
  custom field with that exact key (via `CD_Custom_Fields::for_type()` /
  `sanitize_value_from_csv()` — the same sanitization CSV import already uses), and categories are
  auto-created/assigned in that type's own `{post_type}_category` taxonomy rather than a
  GeoDirectory-specific one.
- **More robust address parsing than the source plugin's**: Google's Places API (New) returns
  structured `addressComponents` (street number, route, locality, administrative area, postal
  code, country as separate typed parts); this reads those directly instead of splitting the
  human-readable `formattedAddress` string on commas the way the original plugin did.
- **A new shared table, `wp_cd_places_import_log`** (`CD_DB_VERSION` bumped 12 → 13), one row per
  Google Place ID regardless of which directory type it went into — a business is only ever
  importable once, globally, matching the source plugin's own duplicate-prevention intent but
  simpler (no secondary title-match heuristic, which risks false positives across two genuinely
  different businesses that happen to share a name).
- **AI descriptions are optional** (Settings → new "AI Business Descriptions" section:
  `cd_use_ai_descriptions`, `cd_anthropic_api_key`, `cd_anthropic_model`) — off by default, falling
  back to Google's own editorial summary (or a blank description) when off or unconfigured. The
  source plugin hardcoded an invalid placeholder model ID and a fixed "small Texas community"
  framing left over from the owner's own test site; this instead defaults to `claude-sonnet-5` (a
  current, inexpensive model — fits the per-listing cost this feature is meant to stay cheap at)
  and builds the prompt's community framing from this site's own configured `cd_primary_city`/
  `cd_primary_state`, so the prompt is actually correct for whichever city a given install serves.
  A user-edited description in the preview step is always sent through verbatim (AI is never
  re-run over text a human already wrote), same as the source plugin's own behavior.
- **REST routes** `POST /city-directory/v1/places-import/preview` and `.../confirm`, following
  this plugin's existing convention (`CD_Import_Export`'s CSV import) rather than the source
  plugin's admin-ajax handlers — the confirm step always re-fetches full place details fresh from
  Google by place ID rather than trusting whatever the browser last saw, so a stale/tampered
  preview payload can't get saved. History's "clear" and "bulk publish" actions are plain
  `admin-post.php` handlers with nonces, matching `CD_Directory_Types`/`CD_Custom_Fields`'s own
  delete-action pattern, rather than another REST route each.

**Verified against the real dev environment, with the same honest limit this project has already
applied to Stripe/Maps/reCAPTCHA/GitHub updates**: no real Google Maps or Anthropic API key exists
in this environment, so the actual "search Google, preview real businesses, generate a real AI
description, save a real listing" round trip is unverified from here. What *was* verified for
real: `php -l` clean on every changed/new file; `node --check` clean on the new JS; the new
Settings section and both new admin-menu pages render correctly via direct function calls; the new
`wp_cd_places_import_log` table is created by `CD_DB::maybe_upgrade()` alongside this plugin's
other tables; and the request/response shapes for both new REST routes and the two admin-post
handlers were traced end-to-end against `CD_DB::save_details()`, `CD_Custom_Fields`, and
`CD_Directory_Types` to confirm every field this importer writes lands on a real column or a real
custom-field key rather than a hardcoded assumption. **First real check once keys are added**: add
a Google Maps API key with Places API (New) enabled, run a category search against a real city,
confirm preview results look right, import a handful, and (optionally) add an Anthropic key and
confirm the AI-written descriptions read naturally and stay within the requested word count.

## Phase 25 — Admin & Listing Owner Notification Emails (done)

Owner request: until now the plugin only ever sent the two email-verification emails (account,
claim), so the admin had to go looking in wp-admin to find new submissions/claims/reviews, and a
listing owner never heard that their listing was approved, their claim decided, or a review
posted. New: `CD_Notifications` (`includes/class-cd-notifications.php`) plus a **Settings → Email
Notifications** section. Stripe receipts were deliberately left to Stripe itself (owner decision).

**Admin emails** (on by default; sent to a new "Send Admin Notifications To" address, falling back
to Settings → General's admin email when blank):
- A listing is **awaiting review** (moved into `pending`) — covers a free front-end submission
  with moderation on *and* a paid listing the moment Stripe's webhook confirms payment — or went
  **live without review** (moderation off).
- A claim is **awaiting review** (claimant clicked their confirmation link, admin review on), or was
  **auto-approved** (admin review off) — an FYI either way, with the claimant's name/email/phone/note.
- A **new review** — "live" or "awaiting moderation," with the star rating and text.

**Listing owner emails** (on by default, one toggle):
- Their listing was **approved / is now live** (`pending`/`draft`/`future` → `publish`).
- Their claim was **approved** (manually or automatically) or **rejected** — including the case
  where someone else's claim on the same listing got approved first (only claimants who'd already
  confirmed are told; an unconfirmed `pending_confirmation` claim was never really submitted).
- A **new review** on their listing is published — immediately if auto-approved, or only once an
  admin approves a held one; never for their own review of their own listing.

Design decisions:
- **Listing emails hang off `transition_post_status`**, not the individual call sites, so every path
  into `pending`/`publish` (front-end form, Stripe webhook via `CD_Subscriptions::apply_publish_state()`,
  an admin's Publish click) is covered in one place.
- **Anything done by a logged-in admin never emails the admin** — they already know, and this is
  what keeps a CSV import or the Google Places bulk-publish from sending one email per row. The
  owner "your listing is live" email is likewise skipped for a brand-new insert (`new` → `publish`,
  i.e. an import or admin-created listing, not an approval) and for the owner's own action.
- **WordPress core's generic comment emails are suppressed for listing reviews only**
  (`notify_post_author`/`notify_moderator` filters) and replaced by review-specific ones — otherwise
  the admin would get two emails per review and the owner a core email saying "comment" with no
  rating. Regular blog-post comments are untouched.
- **Plain text through plain `wp_mail()`**, matching `CD_Email_Verification`'s existing emails, so
  whichever mail plugin a site uses (Postmark, for this owner) delivers them and sets the From
  address — nothing to configure in this plugin. Subjects are prefixed `[Site Name]`, like core's.
- Admin links are built with `admin_url( 'post.php?…' )` rather than `get_edit_post_link()`, which
  returns nothing when there's no logged-in user — exactly the Stripe-webhook case.
- Not built: an owner email when an admin trashes a pending listing (trashing is also how spam gets
  cleared, so "your listing was rejected" would be wrong often enough to skip it for now).

`CD_VERSION` bumped 0.21.0 → 0.22.0; no schema change, so `CD_DB_VERSION` stays 13.

**Verified against a real WordPress install — but not the usual wp-env one, and not a real send.**
Docker's wp-env wasn't usable from this session, so this was checked in a throwaway WordPress
6.8.3 on SQLite (the official `sqlite-database-integration` drop-in) with this plugin activated via
wp-cli, `wp_mail()` intercepted via `pre_wp_mail` to capture every recipient/subject/body. Twelve
scenarios run through the real code paths (`wp_insert_post`/`wp_update_post`, `CD_Claims::submit_claim()`/
`confirm_claim()`/`approve()`/`reject()`, `wp_new_comment()`/`wp_set_comment_status()`), each
checked for exactly the expected emails and no others: owner submits → 1 admin email; admin
publishes → 1 owner email, no admin email; paid draft → nothing, then webhook-style (no user)
`draft`→`pending` → 1 admin email; moderation-off submit → admin "now live"; admin-run inserts
(pending and publish, other author) → 0 emails; claim confirmed → admin email with phone/note;
admin approves → claimant approved + the competing confirmed claimant rejected; admin reject → 1
email, re-rejecting the same claim → 0; auto-approved claim → admin FYI + claimant; auto-approved
review → admin + owner, with core's own "new comment" email confirmed absent; held review → admin
"awaiting moderation" only, then admin approval → owner email; both toggles off → 0; custom admin
address honored. This also caught and fixed a real bug before commit: `get_the_title()`'s
texturizing put `Joe&#8217;s Diner` into plain-text subjects (now uses the entity-decoded raw
title). The Settings section was confirmed to render via `do_settings_sections()`. `php -l` clean
on every changed file. **Still unverified**: a real send through Postmark and how these look in a
real inbox — see the email bullet in Known gaps above.

## Phase 25.1 — Everything Pointed at the `we-are-web-services` GitHub Account (done)

All three repos (`we-are-city-directory`, `-plugin`, `-theme`) now live under the
`we-are-web-services` organization instead of the owner's personal `tigred24` account. (**Correction, Phase 31:** `we-are-web-services` is a personal
GitHub account, not an organization — confirmed via the GitHub API. The Settings help text this
phase wrote, which said a personal-account token couldn't see "organization repos", was wrong and
has been reworded; the real rule is just that the token must come from the account that owns the
repos.) Every
remaining `tigred24` reference was updated: the plugin's update-checker URL (`city-directory.php`),
the theme's (`functions.php`), the Settings → Automatic Updates help text (which now also says the
token's Resource owner must be `we-are-web-services`), the theme's `Theme URI` in `style.css`/
`style-rtl.css` and its `.pot` file, CLAUDE.md, and both mirrors' own READMEs. Theme bumped
1.0.1 → 1.0.2 so installed sites pick up its new update-checker URL (it had no other changes);
the plugin carries this inside the still-unpublished 0.22.0.

**Both mirrors were also brought up to date, for the first time since Phase 23.** The plugin mirror
was still at 0.20.1 and missing all of Phase 24 (Google Places import) and Phase 25 (notification
emails); it's now at 0.22.0. The theme mirror is at 1.0.2. CLAUDE.md now spells out the sync steps.

**Verified:** `grep -rn tigred24` finds nothing in any of the three repos except the notes in README/CLAUDE.md about the move itself; `diff -rq` shows each
mirror identical to its monorepo subfolder (apart from each mirror's own README/.gitignore);
`php -l` is clean on every changed PHP file; and the synced plugin + theme were activated together
in a throwaway WordPress 6.8.3 (SQLite) install with no errors, reporting 0.22.0 / 1.0.2. **Not
verified:** a real site actually being offered an update from the new org (needs a site plus a
real org-owned token). The owner confirmed there are no live sites yet, so no existing install
depends on the old `tigred24` URLs.

## Phase 26 — Brand Color Without the Companion Theme (done)

Owner question: the plugin doesn't depend on the theme, but its brand color (Phase 20) could only be
set from the companion theme's Customizer, so a site on any other theme was stuck with the default
blue. Now the plugin owns the setting itself: **Settings → Branding → Primary / Brand Color**
(`cd_primary_color`, a plain option with the same color picker the cluster colors use).

- **One stored color, not two.** The companion theme's Customizer → City Directory Branding control
  now edits that same option (`'type' => 'option'` on the Customizer setting) instead of its own
  theme_mod, so the color can be changed from either screen and they can never disagree.
- **The plugin prints the CSS variable** (`CD_Assets::output_branding_css()`, on `wp_head`, every
  front-end page) as the same `<style id="cd-branding-vars">:root{--cd-primary-color:…}</style>`
  tag Phase 20 introduced, so the plugin's buttons/active states/borders recolor under any theme,
  and a theme's own CSS can read the variable too (the companion theme's link color does). The
  theme only prints the tag itself when the plugin isn't active, so it's never printed twice.
- **Nothing changes until a color is set**, same as Phase 20: unset prints nothing and every
  stylesheet keeps its own `var()` fallback (`#185fa5` for the plugin). The value is re-validated as
  a 6-digit hex at output time, not just at save time.
- **The old theme_mod is still read as a fallback** (by `CD_Assets::primary_color()` and the theme's
  own output), so a color set in the Customizer before this change isn't lost. There are no live
  sites, so this is just a safety net.
- `CD_VERSION` 0.22.0 → 0.23.0; theme 1.0.2 → 1.0.3. No schema change.

**Verified against a real WordPress install over real HTTP**: the same throwaway WordPress 6.8.3
(SQLite) install as Phase 25, served with PHP's built-in web server and checked with `curl` against
the real homepage. With a stock theme (Twenty Twenty-One): no tag when unset; setting the plugin
option makes exactly one tag appear with that value. With the companion theme and the plugin active:
still exactly one tag (not a duplicate from the theme). Plugin deactivated: the theme alone prints
the same color from the same option. Only the legacy theme_mod set: that color is used. An invalid
value written straight into the database renders no tag rather than broken CSS, and the Settings
sanitizer rejects it. The Customizer setting was confirmed (via a real `WP_Customize_Manager` +
`customize_register`) to be a `WP_Customize_Color_Control` of `type=option` that reads the plugin's
saved value, and the new Settings section renders its color field. `php -l` clean on every changed
file. **Not verified**: no real browser, so the color picker UI and the on-screen result were
checked via markup only.

## Phase 27 — Search Boxes Moved to Places API (New) (done)

Owner decision: use Google's newest Places API only, so nothing depends on something Google is
phasing out. Every address/city search box (the search form's location field, the submission and
edit forms' address search, and Settings' Primary City / Additional Cities searches) used Google's
legacy `google.maps.places.Autocomplete` widget, which needs the legacy **Places API**. Google
closed the legacy Places API and that widget to new projects in 2025, so on a fresh Google Cloud
project those boxes would likely have shown no suggestions at all. The map, geocoding and the
Phase 24 Google Places import were already on current APIs and are unchanged.

- **One shared dropdown, `attachPlacesAutocomplete()`** (`assets/js/city-directory-map.js`), built on
  the programmatic Places API (New): `AutocompleteSuggestion.fetchAutocompleteSuggestions()` for
  suggestions, then `placePrediction.toPlace().fetchFields()` for the chosen one. All four search
  boxes now go through it.
- **Keeps the plugin's own `<input>`** instead of Google's drop-in `PlaceAutocompleteElement`, which
  replaces the input with Google's own widget. Every form keeps its markup, field names, placeholder
  and theme styling; only the dropdown under it is new. The dropdown is a sibling placed under the
  input at render time (not a wrapper), so full-width or flex-laid-out search boxes size exactly as
  before. Its small built-in stylesheet makes it look the same on the Settings page (which loads
  neither plugin stylesheet) and under any theme; the highlight uses `--cd-primary-color`.
- **Behaves like the old widget**: arrow keys, Enter to choose, Escape to close, click to choose;
  Enter with nothing highlighted still submits the form. Screen-reader combobox/listbox roles and
  `aria-activedescendant`. A 200ms typing debounce, out-of-order responses ignored, and one session
  token per type-and-pick (renewed after each choice), which is how Google bills a search as one
  session. A "Google Maps" attribution line is shown under the suggestions, as Google's terms
  require when suggestions appear without a map.
- **Same filters as before**: address search = street addresses in the US
  (`street_address`/`premise`/`subpremise`/`route`, region `us`); city searches = `(cities)` in the
  US; the search-form location box is unfiltered, as it was. Only the fields each box needs are
  fetched (`location`, or `addressComponents`), and address parsing now reads Places (New)'s
  `longText`/`shortText` parts.
- **No Google key → no change in behavior**: the boxes stay plain text inputs and the Additional
  Cities textarea stays visible and editable, exactly as before.
- Settings' API-key help text, the README setup steps and CLAUDE.md now list the three APIs to enable
  (Maps JavaScript API, Geocoding API, Places API (New)) and warn against a website restriction.
  `CD_VERSION` 0.23.0 → 0.24.0. No schema change.

**Verified in a real browser, against a stand-in for Google.** No Google key exists here, so a
Playwright script drove headless Chromium through real pages of a throwaway WordPress 6.8.3
(SQLite) install, with `google.maps.places` replaced by a stub that returns canned suggestions and
records each request. 23 checks, all passing: the search form's dropdown appears under the input
(at least as wide, input width unchanged), shows the attribution, sends a session token and no type
filter, ArrowDown+Enter picks a suggestion without submitting the form and fills lat/lng, Escape
closes it, and Enter with nothing highlighted submits the search as normal; the submission form's
address search sends the address types + US filter and clicking a suggestion fills street, city,
state, ZIP and country; Settings' Primary City search sends `(cities)` + US and fills city/state,
and Additional Cities adds "Berclair, TX" to both the hidden textarea and the visible list; no
JavaScript errors on any page. A second run with no Google library at all confirmed the plain-input
fallback (no dropdown, textarea visible, no errors). `node --check` and `php -l` clean. **Not
verified**: real suggestions from Google, and Google's current exact rules for the attribution line.
Both need a real key; the Known gaps bullet above covers this.

## Phase 28 — The Events Type Is Created Automatically (done)

Owner expectation: Events should come built in alongside listings. It was built (Phase 9's recurring
dates and month-view calendar, made its own fixed type in Phase 11), but **a fresh install never got
it.** Two real gaps, found by checking a brand-new install rather than the long-lived dev database:

1. **Nothing ever created the Events type.** Activation only seeds the default "Listing" type
   (`maybe_seed_default_directory_type()`). The `cd_event` type Phases 9/11 describe was created by
   hand in the dev database. Since Phase 11 also removed the "Supports Events" checkbox from the
   Directory Type form, a new site had no way to get Events at all.
2. **`CD_Events::ensure_event_columns()` was never called anywhere.** It used to run from that
   removed checkbox's save path, so even a hand-made Events type on a new site would have had no
   `event_start`/`event_end`/`event_recurrence`/`event_recurrence_until` columns to save into.

The fix, `CD_DB::maybe_seed_events_type()`, runs from `maybe_upgrade()` (so on activation of a new
install, and on existing installs via the `CD_DB_VERSION` 13 → 14 bump):
- Creates **Events** (`cd_event`, slug `events`, calendar icon, `supports_events = 1`, sorted after
  existing types, not the default type) with its details table and all four event columns. If a
  type already supports events (e.g. a hand-made `cd_event`), that one is kept as-is and only has its
  table/columns checked; a `cd_event` row without event support gets it turned on.
- **Runs once, ever**, gated on its own `cd_events_type_seeded` flag rather than the DB version, so an
  owner who deletes Events on purpose doesn't get it back on the next schema bump (same pattern as
  `maybe_grandfather_existing_users_as_verified()`).
- **Fixes the archive URL immediately**: it sets `cd_flush_rewrite_rules`, and
  `CD_Directory_Types::register_all()` now flushes rewrite rules right after registering every type
  when that flag is set, so `/events/` works on the very next request instead of 404ing. An upgrade
  runs on `plugins_loaded`, before post types are registered, which is why the flush can't happen
  inside the seeding function itself.

`CD_VERSION` 0.24.0 → 0.25.0, `CD_DB_VERSION` 13 → 14.

**Verified against real WordPress installs (6.8.3 on SQLite), both paths.** *Upgrade:* the existing
test site, on DB version 13 with only "Listing", upgraded to 14 on its first request; Events was
created with all four event columns, registered as a post type, and the pending-flush flag was
consumed. *Fresh install:* a brand-new WordPress install from an empty database, with the plugin
activated, has both "Listings" (still the default type) and "Events", all four event columns, and a
real `events/?$` rewrite rule with pretty permalinks on. *End to end on that fresh site, over real
HTTP* (PHP's built-in server with a pretty-permalink router, checked with `curl`): a weekly event
saved through the real `CD_Metabox::collect_fields_from_request()` → `CD_DB::save_details()`
pipeline stored the right start/end/recurrence values and rendered "October 3, 2026, 9:00 am –
1:00 pm — Repeats weekly until October 31, 2026" on its own page (200); `/events/` (200) lists it;
and a `[cd_events_calendar]` page for October 2026 plots it on exactly the 3rd, 10th, 17th, 24th and
31st. `[cd_submit_listing post_type="cd_event"]` renders all four event fields while the plain
Listing form has none. Deleting the Events type and forcing another schema upgrade left it deleted.
`php -l` clean on every changed file. **Not verified**: no real browser; pages were checked via
`curl` markup only.

## Phase 29 — Visual Menu Icon Picker for Directory Types (done)

Owner request: see the actual Dashicons when choosing a directory type's Menu Icon, instead of
typing a class name blind.

- **Picker on the Directory Types form** (`templates/admin/directory-types-list.php`, new
  `assets/js/city-directory-icon-picker.js`, styles in `city-directory-admin.css`): a live preview of
  the chosen icon beside the Menu Icon field, and a **Choose Icon** button that opens a searchable
  grid of every Dashicon. Clicking an icon fills the field and updates the preview; the search box
  filters by name ("store", "calendar", "food"), Enter picks the first match without submitting the
  form, Escape closes the panel, and the current icon is highlighted. Each option has the class name
  as its tooltip and a readable name for screen readers.
- **The icon list comes from WordPress itself** — `CD_Directory_Types::dashicon_names()` reads core's
  own `wp-includes/css/dashicons.css` and collects every `.dashicons-{name}:before` rule (349 on
  WordPress 6.8.3), so the picker always matches the icons the installed WordPress actually has,
  with no hardcoded list to go stale.
- **The text field is still the real submitted value**, so typing a class name by hand still works
  (the preview follows it live), and the form works exactly as before if the script doesn't load.
  The picker's script and the admin stylesheet load only on the Directory Types page.
- **Each type's icon now also shows next to its name** in the Directory Types list.
- **A pre-existing limitation, found while testing this:** every directory type is registered with
  `show_in_menu => 'cd-directory'`, so it appears as a sub-item under "City Directory" in the admin
  sidebar, and WordPress doesn't draw icons on sub-items. The Menu Icon setting therefore had no
  visible effect anywhere before this phase (confirmed: the saved icon is passed to
  `register_post_type()` correctly as `menu_icon`, it's just never rendered). The Directory Types
  list is now the one place it shows. ~~Making types their own top-level sidebar menus, where the icon
  would appear, is left as an open decision for the owner.~~ **Closed, Phase 30** — each type is now
  its own top-level menu with its icon.

`CD_VERSION` 0.25.0 → 0.26.0. No schema change.

**Verified in a real browser.** Playwright drove headless Chromium through the real Directory Types
edit screen of a fresh WordPress 6.8.3 (SQLite) install, 13 checks passing: the preview shows the
saved icon; the panel stays hidden until Choose Icon is clicked, then opens with the search box
focused; the grid lists all 349 core Dashicons with the current one highlighted; "store" narrows it
to `dashicons-store`; a nonsense search shows the no-match message; Enter in the search picks the
first match (`dashicons-food`) without submitting; clicking an icon fills the field, updates the
preview and closes the panel; typing a class name updates the preview live; saving the form stores
the new icon, which then shows beside the type on the list page; no JavaScript errors. A screenshot
of the open picker confirmed the icons actually render. `php -l` and `node --check` clean.

## Phase 30 — Each Directory Type Gets Its Own Top-Level Admin Menu (done)

Follow-up to Phase 29's finding that the Menu Icon setting never showed anywhere: owner decision to
give every directory type its own top-level sidebar menu with its chosen icon.

- **`register_post_type()` now uses `show_in_menu => true` and `menu_position => 26`**
  (`CD_Directory_Types::register_post_type_for()`) instead of nesting every type under "City
  Directory". 26 is just after City Directory's own 25; WordPress bumps each later type to the next
  free slot, so the types appear right after City Directory, in their own sort order.
- **Categories and Tags now have sidebar links too**, under each type's menu (as "Listings
  Categories", "Events Tags", etc.) — a side effect of the change: WordPress only adds a taxonomy's
  sidebar link when its post type has a top-level menu, so before this they had none. The shared
  "Listing Badges" taxonomy (Phase 19) likewise appears under each type.
- **"City Directory" keeps every settings/tools page** (Directory Types, Custom Fields, Settings,
  Packages, Shortcode Builder, Claims, Import / Export, the Google Places import pages); only the
  types themselves moved out of it.
- **Menu icons are now validated** (`CD_Directory_Types::valid_icon()`), both when a type is saved
  and when it's registered: anything that isn't a `dashicons-…` class name becomes the default
  location pin. WordPress treats any other `menu_icon` value as an image URL, so a typo would have
  shown a broken image in the sidebar now that the icon is actually displayed.

`CD_VERSION` 0.26.0 → 0.27.0. No schema change. **Regression found later, fixed in Phase 36.1:**
this change broke the Custom Fields page ("Cannot load city-directory-fields.") because it was
opened with `&post_type=` in its URL; see Phase 36.1.

**Verified in a real browser** (Playwright + headless Chromium, fresh WordPress 6.8.3 on SQLite, with
Listings set to `dashicons-store` and Events to `dashicons-tickets-alt`): both are top-level sidebar
menus showing those icons, ordered City Directory → Listings → Events; each has its own list, Add New,
Categories and Tags links; City Directory still holds all nine settings/tools pages and no longer
lists the types; the Events list screen and the Event Categories screen both load with the Events
menu highlighted; typing an invalid icon ("tickets alt oops") and saving gave the default pin rather
than a broken image; no JavaScript errors. A screenshot of the sidebar confirmed the icons render.
`php -l` clean.

## Phase 31 — "Can Be Claimed" Checkbox, a Built-In Contact Form, and a Help-Text Correction (done)

Owner question: GeoDirectory relies on Ninja Forms for claims and contact — how does this plugin do
it? Claims were already built in (Phase 6); contact wasn't built at all. Looking into it found a
real gap in claims first.

**The gap: imported listings couldn't be claimed.** `CD_Claims::is_claimable()` only allowed a
listing with no owner (`post_author = 0`), but the Google Places import, the CSV import (by
default) and WordPress itself (for anything added in wp-admin) all make the admin the owner. So
every imported business showed no Claim button and could never be taken over by its owner, which
breaks the core "import a city, let businesses claim" flow.

**Fix (owner's design): a per-listing "This {type} can be claimed" checkbox.**
- A **Claiming** box on the edit screen of any listing owned by an admin or by nobody, labeled with
  the type's own singular name ("This Listing can be claimed", "This Event can be claimed").
  **Checked by default** (owner decision), so admin-added and imported listings are claimable out
  of the box; uncheck it for a listing the admin owns themselves. Hidden on listings a business
  already owns. Stored as `_cd_claimable` post meta, written only when unchecked/checked through
  that box (absent = claimable), nonce- and `manage_options`-checked.
- `is_claimable()` is now: no business owner (no owner, or an admin owner —
  `CD_Claims::has_no_business_owner()`) **and** the box isn't unchecked. Once a claim is approved
  the listing belongs to the business, so it stops being claimable exactly as before. No importer
  changes were needed, since an absent flag already means claimable.
- A review on a still-claimable listing no longer sends the owner copy of the review email, since
  that "owner" is the admin standing in for the business, who already gets the admin copy.

**New: "Contact This {type}" form** (`CD_Contact`, `includes/class-cd-contact.php`,
`templates/contact-box.php`), GeoDirectory's Ninja Forms contact form done natively.
- Shown on the listing page (under the Claim box's spot) **only when the listing has a real owner
  to send to**, meaning never on a listing that's still claimable (owner decision: "for unclaimed
  listing there should be no button"). A business-owned listing's messages go to that owner's
  account email; an admin-owned listing with claiming turned off is the admin's own, so its messages
  go to the admin. Hidden from the owner viewing their own listing, and on unpublished listings.
- Name, email, optional phone, message (max 5,000 characters). Emailed via plain `wp_mail()` (so
  Postmark delivers it) with **Reply-To set to the visitor**, so the owner just hits Reply. The
  owner's email address never appears on the page. The Reply-To display name is stripped of line
  breaks, quotes and angle brackets, so it can't be used to inject extra mail headers.
- Spam protection: the site's reCAPTCHA v3 when configured (action `contact`; the reCAPTCHA
  script now also loads on single listing pages), a hidden honeypot field (a filled one shows the
  normal success message but sends nothing), and a limit of 5 messages per visitor IP per hour
  (the 6th gets a 429). Validation failures use `wp_die()` with 400 and a back link, matching the
  rest of the plugin; an unknown or uncontactable listing is 404.
- Also available as a `[cd_listing_contact]` dynamic tag, a "Contact Form" option on the "Listing
  Data" block, and in the Shortcode Builder, same as the claim box. The block option was added to
  both `src/` and the compiled `build/blocks/listing-tag/` files by hand (one exact line each, plus
  the matching `render.php` allow-list), so a future `npm run build` produces the same result.
  Not added to Divi, which has no claim-box module either.
- **Settings → Listing Claims → Contact Form** switch (`cd_contact_enabled`, on by default).

**Help-text correction.** Settings → Automatic Updates told the owner to make the GitHub token with
"we-are-web-services" as its Resource owner because "a token owned by a personal account can't
see organization repos". `we-are-web-services` is actually a personal account (confirmed via the
GitHub API), and the real rule is just that the token must be created by the account that owns
the repos. The text now says that. CLAUDE.md and the Known gaps bullet were corrected the same
way, and Phase 25.1 got a correction note.

`CD_VERSION` 0.27.0 → 0.28.0. No schema change.

**Verified against a real WordPress 6.8.3 (SQLite) install, in a real browser.** A test-only
must-use plugin on the throwaway site logged every `wp_mail()` instead of sending it. Four listings
covered every case: imported/admin-owned (claimable), no owner (claimable), admin-owned with
claiming off, and business-owned. Playwright + headless Chromium, 21 checks:
- The first two show the Claim box and no contact form; the last two show the contact form and no
  Claim box. The heading reads "Contact This Listing" and the owner's email isn't in the page.
- Sending a message from Betty's Bakery showed the success message and sent exactly one email, to
  the business owner, with the right subject, sender, phone and message. A name containing quotes,
  `<x>` and a newline + `Bcc:` produced a single-line `Reply-To: "Sam Sneaky Bcc: evil@example.com"
  <sam@example.com>`, so there was no header injection. (The one "failed" check was the test
  expecting a slightly different stripped name; the header itself is safe.)
- A filled honeypot showed success and sent nothing. An invalid email got a 400. After one real
  message, four more went through and the sixth in the hour got a 429. The owner viewing their own
  listing saw no form.
- In wp-admin, the admin-owned listing's edit screen showed "This Listing can be claimed", checked;
  the business-owned one had no Claiming box; a new Event showed "This Event can be claimed",
  checked by default. No JavaScript errors.
- Via `wp eval`: unchecking and saving made the listing unclaimable, with messages to the admin;
  re-checking restored it; a bad nonce was ignored. The `[cd_listing_contact]` tag and the block's
  Contact Form option both render the form, and the Settings switch hides it. A review on the
  claimable admin-owned listing sent only the admin email, no duplicate owner copy.

`php -l` and `node --check` are clean on every changed file. **Not verified**: a real email through
Postmark, and reCAPTCHA with real keys on the contact form (the same shared code path as the
already-built login/submission forms, but not exercised here).

## Phase 32 — Claim and Notification Text Uses Each Type's Own Name (done)

Owner request, after asking how claiming an event works: the claim box said "Is This Your
Business?" and "Claim This Listing" on every type, including events. Now all claim text, and every
notification email that said "listing", uses the directory type's own singular name.

- New shared helper `CD_Directory_Types::singular_name( $post_or_type, $lowercase = false )` —
  takes a post, post ID or post type key; falls back to "Listing" for anything that isn't a
  directory type. Also now used by Phase 31's Claiming checkbox and contact box, which had their
  own copies of the same lookup.
- **Claim box** (`templates/claim-box.php`): "Is This Your Event?", "Claim This Event", "Create
  Account & Claim This Event", and "this event" in the in-progress / awaiting-review / previously
  rejected messages. A Listing-type page reads "Is This Your Listing?".
- **Claim messages and errors** (`CD_Claims`): "This event has already been claimed…", "This event
  is no longer available to claim.", and the approved message "…this event is now yours to manage."
- **Claim confirmation email** (`CD_Email_Verification`): subject "Confirm your event claim"; the
  body now also names *which* one — "the rightful owner of this event ("Spring Fair")". Before, it
  never said which listing was being claimed.
- **Notification emails** (`CD_Notifications`, Phase 25): "Event awaiting review: …", "Event now
  live: …", "Your event is live: …", "Event claim awaiting review: …", "Event claimed: …", "Update
  on your event claim: …", "New review on your event: …", "View your event:", and the detail line
  "Event: …" instead of "Listing: …". The contact-form email's footer reads "Your event: …".
- Admin-only screens that cover every type at once (e.g. the "Listing Claims" page title) keep
  the general word.

`CD_VERSION` 0.28.0 → 0.29.0. No schema change.

**Verified against the same WordPress 6.8.3 (SQLite) test install**, with the must-use mail logger
capturing every email. For an Event: logged out, the claim box heading was "Is This Your Event?"
with a "Create Account & Claim This Event" button; logged in, "Claim This Event"; with a claim
pending, "…We'll update this event once it's been processed." A Listing-type page read "Is This
Your Listing?". A full event claim flow (submit, confirm, approve, and separately submit, confirm,
reject), plus an event going from pending to approved, produced exactly the expected emails:
"Confirm your event claim" ("…rightful owner of this event ("Fall Festival")"), "Event claim
awaiting review", "Your claim was approved" ("…the event is now yours to manage." / "View your
event:"), "Update on your event claim", "Event awaiting review" and "Your event is live". Phase 31's
contact-form browser test was re-run against this code with the same results (every real check
passing; the Reply-To check's strict expected string is the only mismatch, and the header is safe).
`php -l` is clean on every changed file.

## Phase 33 — Facebook Auto-Post On by Default, Imports Never Auto-Post, and a Duplicate-Post Fix (done)

Owner request: make "Auto-post new listings of this type to Facebook" (Phase 15) checked by default.

- **On by default** (owner chose "existing + new types"). The Directory Type form's checkbox now
  starts checked for a new type; the seeded Listing and Events types are created with it on; and a
  one-time step, `CD_DB::maybe_default_facebook_autopost_on()` (via the `CD_DB_VERSION` 14 → 15
  bump), turns it on for every type that already exists. It's gated on its own
  `cd_facebook_autopost_default_on` flag, so a type the owner later turns off stays off. Nothing is
  posted until a Facebook Page ID and Page Access Token are saved in Settings, same as before.
- **Imported listings never auto-post** (owner choice). Auto-post fires the first time *any*
  listing of an enabled type is published, so with it on by default, importing a city and then
  bulk-publishing would have posted every imported business to the Page in a burst. The CSV import
  and the Google Places import now mark each listing they create with `_cd_imported`
  (`CD_Facebook::IMPORTED_META`, via `wp_insert_post()`'s `meta_input`, which WordPress saves before
  it fires `transition_post_status`), and `CD_Facebook::maybe_post_on_publish()` skips those —
  whether they're published during the import or as a draft later, one at a time or through the
  Places Import History bulk-publish. Listings people submit and ones the admin adds by hand still
  post. An imported listing's edit screen says so instead of "Not yet posted to Facebook".
- **Bug fix found while testing this, present since Phase 15:** after a successful post,
  `publish_listing()` saved the Facebook post ID with a plain UPDATE on the listing's details row.
  A brand-new listing published on its very first save has no details row yet at that moment: a
  free front-end submission with moderation off (`wp_insert_post()` publishes before
  `CD_DB::save_details()` runs), or the block editor's first "Publish" click (the Listing Details
  box saves in a separate request just after). So the UPDATE matched nothing, the edit screen went
  on saying "Not yet posted", and since the once-only guard reads that saved ID, the listing would
  be **posted again** if it was ever unpublished and republished. It now inserts the row when there
  isn't one; `save_details()` then finds it and updates it without touching the Facebook columns.

`CD_VERSION` 0.29.0 → 0.30.0, `CD_DB_VERSION` 14 → 15.

**Verified against the WordPress 6.8.3 (SQLite) test install**, with a test-only must-use plugin
standing in for Facebook: it intercepted every request to `graph.facebook.com`, recorded it, and
returned a success response, so no real Facebook call was made. The upgrade from DB 14 turned auto-
post on for both Listings and Events. With a fake Page ID/token saved: a business's pending
submission made no post; the admin approving it made one; a listing the admin added by hand made one;
three rows through the real CSV `import_row()` code path, published immediately, made none, and an
imported draft published later made none (each carries `_cd_imported`, and its edit screen shows the
"Imported — not auto-posted" note). Turning auto-post off for Events and forcing another upgrade
left it off. The new-type form's checkbox renders checked. The duplicate-post bug reproduced first
(the same listing was posted twice after an unpublish/republish), then after the fix: a listing
published on its first save posted once, kept its post ID when its details were saved right after
(address saved too), wasn't posted again after an unpublish/republish, and its edit screen reads
"Posted to Facebook on September 25, 2026". `php -l` clean on every changed file. **Not verified**:
real posting to a real Facebook Page, which still needs a real Page ID and token (see Phase 15).

## Phase 34 — Stop Browsers Filling the Admin Login into API Key Fields (done)

Owner report: on the Settings page, the Facebook Page ID and Page Access Token fields were filled
in with the owner's WordPress username and password. That's the browser's password manager, not
the plugin. A plain text box followed by a password box looks like a login form, so it fills the
saved site login into them. The same layout existed for the reCAPTCHA site key + secret key and the
Stripe keys. The fields used `autocomplete="off"`, which browsers deliberately ignore on password
inputs. This was also a real leak risk: saving the page in that state would store the admin's
WordPress password as the "Page Access Token" (or reCAPTCHA secret), which the plugin then sends to
Facebook (or Google) on its next API call.

All in `CD_Admin_Settings`, applied to all 13 key/ID/token fields (Google Maps key, Facebook Page ID
and token, reCAPTCHA site and secret keys, Anthropic key, GitHub token, and Stripe's six test/live
keys), listed once in `credential_fields()`:
- **Autofill blocked:** `credential_attrs()` adds `autocomplete="new-password"` to password boxes
  (which browsers honor: a field for a *new* secret is never filled with the saved login) and
  `autocomplete="off"` to the text boxes, plus the ignore markers LastPass, 1Password, Bitwarden
  and Dashlane each respect (`data-lpignore`, `data-1p-ignore`, `data-bwignore`,
  `data-form-type="other"`). The form itself is also `autocomplete="off"`.
- **Placeholders** on every one: "Numbers only, e.g. 123456789012345", "Paste your Page Access Token
  (starts with EAA…)", "Paste your site key (starts with 6L…)", `sk-ant-…`, `github_pat_…`, and so on.
- **Refuses to save the admin's own login:** `guard_credential()` runs on
  `sanitize_option_{$option}` after each field's own sanitizer. If the value matches the saving
  admin's WordPress username, email or password (checked with `wp_check_password()` against the
  stored hash), it saves blank instead and shows "…was not saved: it matched your WordPress login,
  probably filled in by your browser's password manager." Other fields in the same save still save.
- **Cleans up an existing one:** `clear_saved_logins()` runs when the Settings page opens and blanks
  any of these fields that already holds the current admin's login, with a notice naming them and
  suggesting a password change if any were saved while holding the password.
- The page now calls `settings_errors()` itself. It lives under the plugin's own menu, and WordPress
  only prints settings messages automatically on its own Settings screens.

`CD_VERSION` 0.30.0 → 0.31.0. No schema change.

**Verified in a real browser** (Playwright + headless Chromium, WordPress 6.8.3 SQLite test install,
logged in as `admin` / `password`). With the Facebook Page ID pre-set to `admin`, and the token and
reCAPTCHA secret pre-set to `password`: opening Settings cleared exactly those three, named them in
the warning, and left a real reCAPTCHA site key untouched. All 13 fields carry the right
`autocomplete` value for their type, the password-manager ignore markers, and a placeholder.
Submitting `password` as the token was refused with the message, while a real Page ID in the same
save did save; a real-looking token then saved normally. No JavaScript errors. **Not verified**: an
actual browser password manager with a saved login (headless Chromium has none to offer), so whether
Chrome/Safari/Firefox and each manager honor these attributes is based on their documented behavior.
The save guard and page-open cleanup are the backstop either way.

## Phase 35 — Star Ratings & Reviews Off by Default (done)

Owner request: "Enable star ratings & reviews across the directory" (Settings → Reviews & Ratings)
should start unchecked. The default for `cd_reviews_enabled` changed from 1 to 0 in all three places
that define it: `CD_Reviews::enabled()`, its `register_setting()` default, and the Settings
checkbox. A site that has already saved its Settings keeps whatever value it saved (the Settings
page stores this option on every save), so this only changes what a new site starts with. No other
code needed changing: every place that shows ratings already checks `CD_Reviews::enabled()` — the
listing page's stars and review form, listing cards, the `[cd_listing_rating]` tag/block, and the
"Highest Rated" sort option in the search form, the Listings block and the Divi module — and
`CD_Reviews::validate()` rejects a review sent directly while it's off.

`CD_VERSION` 0.31.0 → 0.32.0. No schema change.

**Verified against the WordPress 6.8.3 (SQLite) test install, over real HTTP**, with the option
deleted to match a new site: a listing page showed no stars and no review form, the Settings
checkbox rendered unchecked, the search form offered no "Highest Rated" sort, and a review POSTed
straight to `wp-comments-post.php` got a 403. With the option set to 1: stars and the review form
appeared and "Highest Rated" was offered. With it explicitly saved as 0: `enabled()` returned false.
`php -l` clean.

## Phase 36 — Primary City Search and Field Combined into One Box (done)

Owner request: Settings → Service Area had a "Search for a city…" box and, separately, the actual
Primary City text field that the search filled in. They're now one box.

- `CD_Admin_Settings::field_primary_city()` renders a single `#cd_primary_city` input (the saved
  `cd_primary_city` field itself), placeholder "Start typing a city, e.g. Goliad". The separate
  `#cd_primary_city_search` box is gone.
- `bindPrimaryCitySearch()` (`city-directory-map.js`) now attaches the Phase 27 Places (New) city
  dropdown directly to that field. Choosing a suggestion replaces the suggestion text ("Berclair,
  TX, USA") with just the city name and sets Primary State. `bindCityOnlyAutocomplete()` gained a
  `keepValue` flag for this, since it otherwise clears its box after a pick (still the behavior for
  Additional Accepted Cities' add-a-city search, which is unchanged).
- Without a Google Maps key it's a plain text box, so typing the city and choosing the state by hand
  works exactly as the old City field did.

`CD_VERSION` 0.32.0 → 0.33.0. No schema change.

**Verified in a real browser** (Playwright + headless Chromium, WordPress 6.8.3 SQLite test install).
With the Phase 27 stand-in for Google's Places library: Settings shows one Primary City box and no
separate search box; typing "Ber" in it showed city suggestions under it; ArrowDown + Enter left
"Berclair" in the box and set the state to TX; saving stored Berclair / TX. With no Google library
at all: the same single box, and typing "Goliad" with TX chosen saved normally. No JavaScript errors
either way. `php -l` and `node --check` clean. **Not verified**: real Google suggestions (needs a
key; same gap as Phase 27).

## Phase 36.1 — Fix "Cannot load city-directory-fields." (a Phase 30 regression) (done)

Owner report: opening a directory type's **Custom Fields** showed WordPress's "Cannot load
city-directory-fields." error. Reproduced for every type, not only newly created ones.

**Cause, introduced by Phase 30:** the Custom Fields page (a sub-page of the "City Directory" menu)
was opened as `admin.php?page=city-directory-fields&post_type=cd_listing`. WordPress reads a
`post_type` in an admin URL as "the current post type" and, now that every directory type has its
own top-level menu, looks for the page under *that type's* menu instead of City Directory's. It
isn't registered there, so WordPress stops with "Cannot load …". Before Phase 30 the types weren't
top-level menus, so that lookup never came into play.

**Fix:** these admin pages now use their own URL parameter, `cd_type`, which WordPress doesn't
interpret: the Custom Fields page (its type dropdown, its links from the Directory Types list, and
its after-save / after-delete redirects) plus the Import / Export and Import from Google Places
pages, which read the same parameter to pre-select a type. POST forms that still send
`post_type` (to `admin-post.php` or the REST routes) weren't affected and are unchanged.

`CD_VERSION` 0.33.0 → 0.33.1. No schema change.

**Verified in a real browser** (Playwright + headless Chromium, WordPress 6.8.3 SQLite test install
with Listings, Events and a new "Restaurants" type). The bug reproduced first (all three types'
Custom Fields links showed "Cannot load city-directory-fields."). After the fix: all three links
open the page with the right type selected; the type dropdown switches to Restaurants; adding a
"Cuisine" field shows "Field added." with the field listed, and deleting it shows "Field deleted.";
Import / Export and Import from Google Places both pre-select a type from `?cd_type=`; and a sweep
of all 9 City Directory admin menu pages found none showing "Cannot load" or a permissions error.
No JavaScript errors. `php -l` clean.

## Phase 37 — Packages Chosen per Directory Type, and an Admin "Package" Box on Listings (done)

Owner question: shouldn't creating a directory type include choosing its packages? Until now
packages (Phase 3) weren't tied to types at all: one shared list, every active package offered on
every type's submission form, so Events and business Listings always offered the same packages
(GeoDirectory ties each package to one post type). A related gap: an admin had no way to set a
listing's package in wp-admin, so listings added by hand or imported never had one.

**Per-type packages** (owner chose "pick on the type"):
- New `package_ids` column on the directory types table (`CD_DB_VERSION` 15 → 16): `NULL` means
  "every package, including ones created later", otherwise a JSON list of package IDs. Existing
  types start as `NULL`, so nothing changes until a type is narrowed.
- **Directory Type form → Packages**: one checkbox per package (name, price, "(inactive)" note),
  all ticked for a new type. Saving with every box ticked stores `NULL`; anything narrower stores the
  exact list. With no packages yet, it links to the Packages screen instead.
- `CD_Packages::ids_for_type()`, `for_type()` and `is_offered_for_type()` are used wherever a package
  is offered or accepted: the submission form's choices (`[cd_submit_listing]`) and its server-side
  check (a hand-built POST choosing another type's package is rejected like any invalid package), the
  My Listings dashboard's Upgrade and Change Plan choices (now computed per listing, from that
  listing's own type), and the REST routes behind them (`preview_upgrade`, `begin_upgrade_route`,
  and `CD_Subscriptions::change_package()`).

**Admin "Package" box** (owner said yes) on every listing's edit screen, for admins:
- A dropdown of that type's packages plus "— No package —". A package the type no longer offers is
  still listed if the listing already has it, so saving never silently drops it.
- `CD_Subscriptions::assign_by_admin()`: a free package is stored as an ordinary `free`
  subscription, so the owner can still self-upgrade later; a paid package gets the new **`manual`
  status, "Set by admin"**: the package's photo limit, badges and featured placement apply
  (`sync_listing_columns()` treats `manual` as active), and nobody is charged. Checkout treats it as
  nothing to pay. "No package" removes the subscription row and clears the package's badges and
  featured flag.
- **Read-only when Stripe is billing the listing** (`is_billed_by_stripe()`: a Stripe subscription
  in `incomplete`/`active`/`past_due`), so billing and perks can't drift apart; those change only
  through the owner's Change Plan or Cancel. Its save handler also refuses a package the type doesn't
  offer, and runs after the Listing Details save (priority 20) so the details row exists.

`CD_VERSION` 0.33.1 → 0.34.0, `CD_DB_VERSION` 15 → 16.

**Verified against the WordPress 6.8.3 (SQLite) test install.** The upgrade added `package_ids` and
left both types offering every package (`NULL`). With two packages, Basic (free) and Premium
($25/mo, a badge, 10 photos), in a real browser (Playwright + headless Chromium): the Events type form
listed both, ticked; unticking Premium and saving reloaded as Basic only (stored `[id]`); ticking
both again reloaded all ticked. Logged in as a business user, the Events submission form offered only
Basic while the Listings form offered both. A hand-built Premium submission for an Event, run
through the real `handle_submission()`, redirected with `cd_submitted=0` and created nothing. Admin
Package box (via `render_…`/`save_…` with a real nonce): a Listing offered No package / Basic /
Premium; setting Premium gave "Premium / Set by admin", its badge and a 10-photo limit; Basic gave
"Basic / Free" with the badge removed; No package removed it all. An Event offered only Basic, and
forcing Premium onto it was refused. A listing with an active Stripe subscription showed the
read-only "Billed through Stripe…" text and ignored an admin change. The block editor's edit screen
rendered the Package box with no JavaScript errors. `php -l` clean on every changed file.
**Not verified**: the My Listings dashboard's per-type Upgrade/Change Plan lists and the Stripe REST
checks in a browser, since they need real Stripe keys (code-traced only; same gap as Phase 3).

## Phase 37.1 — Custom Field "Label" Placeholder (done)

Owner request: the Custom Fields screen's "Label" box used "Ticket Price" as its placeholder, which
only fits events. It's now "e.g. Parking Details", an example that fits a business, an event or a
non-profit alike (`templates/admin/fields-list.php`). `CD_VERSION` 0.34.0 → 0.34.1. **Changed
again at the owner's request (0.34.2):** the placeholder is now simply "Field Label".

**Verified:** `php -l` clean on the template, and rendering the real Custom Fields page
(`CD_Custom_Fields::render_page()` via `wp eval` on the WordPress 6.8.3 test install) output the
Label box with `placeholder="e.g. Parking Details"`.

## Phase 38 — A Field Master List and a Per-Type Form Editor (GeoDirectory-Style) (done)

Owner request: a master list of custom fields to choose from for each directory type, and a link
to each type's own custom fields editor. After the first answers (copy rather than link, pre-fill
the list, link from each type's sidebar menu) the owner paused and showed GeoDirectory's
screen as the model: a list of every available field on one side, click one to add it to that
type's add-listing form, rename it there (a generic Text field becomes "Business Tagline", a
generic Textarea becomes "Business Description"), plus a master list where new fields can be
added and given a type: radio, dropdown, checkbox, text, image upload, URL, file upload, HTML,
email, phone, time, date, embedded video, and so on. Two follow-up answers: the built-in form fields
(title, description, category, location, photos) are **rename only**: they keep their fixed
places and can't be removed. GeoDirectory's predefined fields form the starter list, minus the
property- and job-specific ones.

**Field Master List** (City Directory → Field Master List, new `wp_cd_field_library` table,
`CD_Field_Library`), seeded once (flag `cd_field_library_seeded`) with three sections:
- **Field Types**: one generic entry per type: Text, Textarea, Number, Checkbox, Radio,
  Dropdown, Multi Select, Date, Time, Phone, Email, URL, HTML, File Upload, Image Upload, Embedded
  Video, and Section Heading.
- **Predefined Fields**: ready-made ones with sensible labels and help text: Business
  Hours, Contact Email, Website, Company Logo, Facebook, X, Instagram, TikTok, Video, Price, Price
  Range, Special Offers, Temporarily Closed, and Terms & Conditions.
- **Your Fields**: anything the admin adds with the form on that page (label, type, options, help
  text). Entries can be edited or removed. Removing one never touches fields already copied onto a
  type.

**Per-type Custom Fields editor**: every active type's sidebar menu now has a **Custom Fields**
link (e.g. Listings → Custom Fields, `edit.php?post_type=cd_listing&page=cd-fields-cd_listing`).
The old City Directory → Custom Fields page and the Directory Types list's link still work and
open the same editor. Two panels:
- **Left: the master list.** Clicking an entry **copies** it onto this type's form as a real column
  on that type's details table, then opens it so it can be renamed. A generic type can be added any
  number of times, and repeat keys get a suffix (`text`, `text_2`). A predefined field already on
  the form shows a ✓ and is disabled.
- **Right: this type's add-listing form.** The built-in fields each have a rename box, with the
  default label as its placeholder, stored in a new `field_labels` column on the types table
  (`CD_Directory_Types::core_label()`). "Choose a Package", "%s Name", Description, Category,
  Location, Photo, and Gallery Photos can all be renamed. Below them, the custom fields are
  drag-to-reorder rows (jQuery UI Sortable). Each row expands to show its label, help text (a new
  `help_text` column on the fields table), options for Radio/Dropdown/Multi Select, Required, "Show
  as a search filter" (for types that can be searched), the field key, and Remove (with a warning
  that data already entered is deleted). One **Save Form** saves labels, settings and order
  together.
- Phase 37.1's "Field Label" placeholder now lives on the Master List's add form, since the editor
  no longer has a blank Label box.

**New field types, end to end.** These are Radio, Multi Select (stored as JSON, shown as a
comma-separated list), HTML (`wp_kses_post`), File Upload and Image Upload (stored as a Media
Library attachment ID via `media_handle_upload()`, with images checked against their MIME type),
Embedded Video (a URL shown through WordPress oEmbed, falling back to a link), and Section Heading
(no column; it prints a heading on forms, and on the listing page only when a field under it has a
value). Every form uses one renderer, `CD_Custom_Fields::render_form_row()`: the front-end
submission and edit forms and the admin Listing Details box, which is now `multipart`. On edit
forms, uploads show the current file with a "Remove" checkbox, and a new file replaces the old one.
**Required fields are now enforced**: the browser's `required` attribute, plus a server check
(`missing_required()`) in the submission and edit handlers that returns a 400 naming the missing
fields. The listing page, `[cd_listing_fields]`/dynamic tags, search filters, admin list columns,
and CSV export/import all handle the new types. Export writes Multi Select as `a|b` and uploads as
their URL. Import accepts `a|b`, JSON or commas, and downloads upload URLs into the Media Library.

`CD_VERSION` 0.34.2 → 0.35.0, `CD_DB_VERSION` 16 → 17.

**Verified against the WordPress 6.8.3 (SQLite) test install**, upgraded from 0.34.2. The upgrade
created the master-list table with 31 entries and set `cd_db_version` to 17. The existing Listings
fields (phone, website, email, price range, hours) came through untouched.

A 27-check browser run (Playwright + headless Chromium) passed in full:
- Listings and Events each had a Custom Fields sidebar link, and the editor opened under Listings
  with all 31 entries. Website, Contact Email and Business Hours showed as already on the form.
- Adding Text, Radio, Multi Select, Image Upload, File Upload, Embedded Video, Section Heading,
  Facebook, and a second Text created every column, with keys `text` and `text_2`.
- Renaming, options, help text, Required, renaming two built-in fields, and dragging the section
  heading to the top all survived Save Form and a reload. Remove deleted `text_2`.
- A "Pet Friendly" checkbox added on the Master List page appeared in the editor.
- As a subscriber on `/submit-listing/`:
  - The renamed built-in labels, section heading, radio and multi-select choices, image picker,
    help text and `required` attribute all showed.
  - A hand-built POST missing the required field got a 400.
  - A real submission with an image, a PDF, radio/multi-select choices and a video URL was
    accepted.
  - Its listing page showed the heading, "Catering only", "Wi-Fi, Patio", the image, a link to the
    PDF, and the fallback video link.
- No JavaScript errors from plugin pages. The only error seen is in WordPress core's own
  `profile.php`, where subscribers land after logging in.

Separately:
- The front-end edit form showed the current image with Remove. Ticking Remove and changing the
  multi-select saved correctly: the image was cleared, and the choices became `["Parking","Patio"]`.
- In the **block editor**, a file picked in the Listing Details box and saved with the editor's
  own Save stored a new attachment ID. Gutenberg sends meta boxes as `FormData`, so files arrive
  even without a multipart form.
- CSV export gave `Catering only`, `Wi-Fi|Patio`, the image and PDF URLs, and no column for the
  section heading.
- `php -l` was clean on every changed PHP file, and `node --check` was clean on the new editor
  script.

**Not verified:**
- A real YouTube/Vimeo embed. There's no outbound network here, so only the link fallback was seen
  (added to Known gaps).
- CSV import of upload URLs, which downloads from the URL (code-traced only, for the same reason).
- The classic editor's metabox upload. Only the block editor was driven.

## Phase 38.1 — "Directory Types" Renamed to "Custom Post Types" (done)

Owner request: "Directory Types" isn't the most exact description, since each one is a real WordPress
custom post type. Every piece of text people see now says **Custom Post Types** / **custom post type**
instead:
- the City Directory → Custom Post Types menu item and page (heading, add/edit form, buttons, notices,
  delete confirmation)
- the Custom Fields and Field Master List pages, Import/Export, and Import from Google Places
- Settings help text, error messages, and the "Custom Post Type" picker in the Shortcode Builder,
  every block, and every Divi module

Blocks were rebuilt (`npm run build`). Only wording changed. Code names, the `cd-directory` page
slug, database tables and option names are unchanged, so existing links and settings keep working.
Earlier phases in this log still say "Directory Types" because that was the screen's name then.
`CD_VERSION` 0.35.0 → 0.35.1.

**Verified:**
- `php -l` was clean on every changed PHP file, and `node --check` was clean on the Shortcode
  Builder script.
- The block build compiled cleanly, and none of its output contains "directory type" any more.
- Logged in as admin on the WordPress 6.8.3 test install, the page at `admin.php?page=cd-directory`
  returned 200. It showed the "Custom Post Types" heading and menu item, "Add New Custom Post Type",
  and the "Add Custom Post Type" button, with no remaining "Directory Type" text.

**Not verified:**
- The renamed block and Divi picker labels in a browser, since only their source/build text was
  checked.

## Phase 39 — GeoDirectory-Style Add Listing Forms, Fields per Package, Image Rules and a Map Pin (done)

Owner request, with three screenshots of GeoDirectory's "Add New Business" screen: lay out the add
listing forms, both the admin screen and the front end, the way GeoDirectory does. Anything tied to
the chosen package should update as soon as a package is picked. Add a separate Featured Image box
and Additional Images box, with a note that featured images must be landscape at a recommended
size. The owner also asked whether images have size limits. Until now they had none, apart from
the server's upload limit.

The owner's answers:
- **Admin screen:** the classic editor with one combined box.
- **Packages:** remove the photo and category limits from the package editor. Each custom field
  instead gets a "Show for packages" setting, and the photo field gets its own photo limit
  ("don't think that's needed anywhere else").
- **Map:** add GeoDirectory's map pin.
- **Images:** reject portrait featured images, with a size cap chosen with server space in mind.
  The owner suggested 2 MB or even 1 MB.

**One shared form layout** (`CD_Listing_Form`, `templates/listing-form-fields.php`,
`assets/css/city-directory-listing-form.css`). Every field is a row, label on the left and input on
the right with help text underneath, stacking on narrow screens. The same rows, in the same order,
are used by the front-end submission form, the front-end edit form, and the admin screen:
- Package, Name, Description, Categories.
- The type's custom fields, in the Custom Fields editor's order.
- Event details.
- **Location:** address search, Address, Address Line 2, City, Region, Zip, Country, "Set Address on
  Map" with the map, Latitude, Longitude.
- Linked listings.
- Featured Image and Additional Images.

All styles are scoped to `.cd-listing-form-fields`, so a theme (Divi included) can't reshape it. The
event and linked-listing templates were converted to rows too.

**Admin screen** (`CD_Metabox`):
- Directory types now open in the **classic editor** (`use_block_editor_for_post_type`; pages and
  posts are untouched), with one **"{Type} Information"** box under the description.
- The box holds the package as radio buttons with price and description, including "No package"
  (it replaces Phase 37's sidebar Package box). It also holds a categories checklist (replacing
  WordPress's category box), every field, the address and map pin, Private Address, and "This
  {type} can be claimed" (replacing Phase 31's separate Claiming box).
- The sidebar has **Featured Image** and **Additional Images** boxes, replacing WordPress's own
  Featured image box. Additional images can be dragged to reorder, and each has Remove.
- A rejected image on this screen doesn't stop the save. It's skipped and named in a notice at the
  top of the box.

**Fields per package:**
- New `package_ids` column on custom fields (`NULL` = every package). In each type's Custom Fields
  editor, every field has **"Show for packages"** checkboxes, all ticked by default. A restricted
  field shows its package names in its row header.
- Picking a package on the submission form or the admin screen shows or hides those rows
  immediately (`city-directory-listing-form.js`). Hidden rows' inputs are disabled, so they're
  neither submitted nor required.
- The server applies the same rule (`CD_Custom_Fields::for_package()`) when reading, requiring and
  uploading. A hand-built POST can't fill a field its package leaves out.
- The front-end edit form prints only the listing's package's fields.
- The listing page and the `[cd_listing_field]`/`[cd_listing_fields]` tags show only the fields the
  listing's current package includes (`for_listing()`). A listing that moves to a smaller package
  keeps its stored values hidden, not deleted.

**Photo and category limits moved:**
- Packages lose "Max categories" and "Max gallery photos" (the columns stay but are unused).
  Categories are now unlimited.
- The built-in **Additional Images** field (default label, was "Gallery Photos (optional)"; the
  photo field is now "Featured Image") gets **Max photos** (default 10) and its own "Show for
  packages" in the editor. These are stored in a new `form_settings` column on the types table and
  read by `CD_Directory_Types::gallery_limit()`.
- A one-time migration (`cd_gallery_limits_moved`) carries over existing limits. Each type gets the
  largest limit its packages had, and when some of those packages allowed no gallery, Additional
  Images is shown only for the ones that did.
- On the forms, the Additional Images input knows how many more fit. Picking too many is refused on
  the spot, and the server checks again.

**Image rules** (`CD_Images`, Settings → **Listing Images**):
- **Size cap: 2 MB per image** by default (adjustable from 0.25 to 20 MB, never above the server's
  own limit).
- Every image is scaled to at most **1920px** on its longest side twice: in the browser before
  uploading (canvas, JPEG at 85%), and again on the server as it's stored (a `wp_handle_upload`
  filter added only around the plugin's own uploads, before WordPress makes its smaller copies).
- So a 5 MB phone photo uploads at about 300–600 KB and fits easily. The cap then only stops images
  that are still huge after resizing.
- **The Featured Image must be landscape** (wider than tall, with EXIF rotation accounted for) and at
  least 1200 × 675. 1920 × 1080 (16:9) is recommended, and the help under every Featured Image
  upload says so.
- Additional Images may be any orientation. Image Upload custom fields get the size cap and resize
  but no orientation rule, and a PNG there stays PNG so transparent logos survive.
- On the front end, every image is checked **before** the listing is created
  (`validate_request()`), so a rejected image never leaves a half-made listing behind.

**Map pin:**
- "Set Address on Map" geocodes the typed address in the browser and drops a **draggable** pin.
  Dragging it fills in **Latitude/Longitude**, and typing into those boxes moves the pin.
- Picking an address from the search box now also passes its coordinates to the pin (the address
  search fetches `location` as well).
- With no pin yet, the map starts on the directory's primary city.
- `CD_DB::save_details()` saves submitted coordinates as `geocode_status = 'manual'`, with no
  server geocoding call, when they differ from what's stored. Otherwise it geocodes a changed
  address as before, and emptying both boxes re-geocodes. The admin box shows "Map pin: lat, lng"
  for a manual pin.
- Without a Maps API key, the map and address search are hidden, and Latitude/Longitude can still
  be typed.

Also fixed along the way: `CD_Claims::get_by_listing_and_user()`'s implicitly nullable parameter,
which printed a deprecation notice on PHP 8.4. `CD_VERSION` 0.35.1 → 0.36.0, `CD_DB_VERSION`
17 → 18.

**Verified against the WordPress 6.8.3 (SQLite) test install.** The upgrade from 0.35.1 added both
columns. The migration turned Basic (no gallery) / Premium (10 photos) into Additional Images for
Premium only, Max photos 10.

A 35-check browser run (Playwright + headless Chromium) passed in full, twice.
- **Custom Fields editor:** made Facebook Premium-only and set Max photos to 2. Both survived a
  reload, and the package editor no longer shows the limits.
- **As a subscriber on `/submit-listing/`, with JavaScript on:**
  - Basic was pre-selected. Facebook and Additional Images were hidden, with Facebook's input
    disabled, and both appeared on switching to Premium. Nested categories showed as a checklist.
  - A 1080 × 1920 featured image was refused as not landscape, and an 800 × 450 one as too small.
  - A 5.3 MB 4000 × 2250 photo was resized in the browser to a 346 KB 1920 × 1080 JPEG, and a
    preview appeared.
  - Three additional images were refused ("2 more"). Two, one of them portrait, were accepted.
  - The Premium submission saved a 1920 × 1080 featured image, both additional images, Facebook,
    the child category, and the typed coordinates as a manual pin.
- **With JavaScript off**, so only the server's checks apply:
  - A portrait featured image and the 5.3 MB original each got a 400, and neither left a listing
    behind.
  - A Basic submission with a 3000 × 1700 image was stored at 1920 × 1088.
  - Its Facebook value, submitted anyway, wasn't saved.
- **Listing page:** after writing a Facebook value into that Basic listing directly, the page didn't
  show it.
- **Admin edit screen:**
  - The classic editor, one "Listing Information" box, and the new image boxes, with WordPress's own
    featured image and category boxes gone.
  - With Basic chosen, Facebook was hidden and Additional Images showed its "not included" note.
    Switching to Premium showed both.
  - A portrait featured image was refused.
  - Saving with a typed pin, a ticked category and one new additional image stored Premium
    ("Set by admin"), the manual pin, the category and the image. The box then read "Map pin:
    28.67…", and the listing page now showed the Facebook value.
- No JavaScript errors from plugin pages.

A second run used a scripted stand-in for Google Maps. The edit form showed the map with the pin at
the stored coordinates, draggable. Each of these filled in Latitude/Longitude or moved the pin:
- "Set Address on Map" (it geocoded "101 Main St, Goliad, TX").
- A simulated drag.
- Typing a latitude.
- Picking an address suggestion.

An address the map couldn't find showed its message. Additional Images read "2 of 2 used" and
refused a third, then accepted one after Remove was ticked on another. Saving swapped the images and
kept the suggestion's pin. The admin Add New screen's pin worked too.

`php -l` was clean on every changed PHP file, and `node --check` was clean on every script.

**Not verified:**
- A real Google map, real browser-side geocoding and real dragging (needs a key; added to Known
  gaps).
- The screens under **Divi**, which the owner is testing with. Only the default theme was seen here.
- Image handling on iPhone HEIC photos. Safari normally converts them to JPEG on upload; other
  browsers can't read them, so the server's checks and resize are what apply.
- Stripe checkout after a paid submission. Only the redirect to it was seen, same as before.

## Phase 40 — A Default Free "Standard" Package (done)

Owner request: a default package called "Standard", free at $0.00, that any new custom post type
starts out with.

- **Created once per site** (`CD_Packages::maybe_seed_default()`, flag `cd_default_package_seeded`)
  as an active $0.00 package first in the list. An existing free package already named "Standard"
  is adopted instead. Its ID is stored in `cd_default_package_id`, and `CD_Packages::default_id()` /
  `is_default()` read it.
- **New custom post types** start with only Standard ticked under Packages (Custom Post Types →
  Add New). Existing types keep what they had. A type set to "every package" (all boxes ticked)
  now offers Standard as well.
- **New listings start on it:**
  - The front-end submission form pre-selects Standard when the type offers it; otherwise it picks
    the first package, as before.
  - The admin Add New screen pre-selects Standard too, so saving puts the listing on Standard.
  - Existing listings keep their own package, including "No package"
    (`CD_Packages::initial_id_for_type()`).
- **Protected:**
  - Standard can be renamed or described differently, but not deleted. It has no Delete link, and
    a direct delete request gets a 400.
  - Its price stays $0.00: the box is read-only, and the save handler forces 0 even if a price is
    posted.
  - It's marked "Default" in the Packages list.
- Fields restricted to specific packages (Phase 39) aren't changed by the new package appearing.
  A field or Additional Images limited to, say, Premium stays Premium-only.

`CD_VERSION` 0.36.0 → 0.37.0, `CD_DB_VERSION` 18 → 19.

**Verified against the WordPress 6.8.3 (SQLite) test install.** The upgrade created Standard (ID 4,
$0.00) alongside the existing Basic and Premium and set it as the default. An 11-check browser run
(Playwright + headless Chromium) passed in full:
- **Packages list:** Standard was marked Default and Free, with no Delete link.
- **Standard's edit form:** the price was read-only at 0.00. Forcing 19.99 into it and saving still
  stored 0, while the new description saved. A hand-built delete request got a 400.
- **New type:** Add New Custom Post Type had only Standard ticked. Saving a "Church" type stored
  `[4]`.
- **Admin listings:** Add New pre-selected Standard, and publishing put the listing on it. An
  existing listing still showed its own package (Basic).
- **Front end:** the submission form pre-selected Standard.
- No JavaScript errors.

`php -l` was clean on every changed file. **Not verified:** nothing here needs an outside service.
This change doesn't touch the Stripe checkout path, since Standard is free.

## Phase 40.1 — No "No package" Option on the Admin Screen (done)

Owner report: the admin add form still offered "No package". Phase 37 added that choice so an admin
could leave a listing without one. Now that every site has the free default "Standard" package, the
choice is gone:
- The Package row lists only the type's packages.
- A listing with no package yet (a new one, or an older one added or imported before it had one)
  shows the default package selected. If the type doesn't offer Standard, it shows the type's
  first package. Saving then puts the listing on that package.
- The save handler also ignores a posted 0, so nothing can remove a listing's package from this
  screen.

Package-dependent fields still treat "no package on file" as "show everything", for any listing
that's never been saved since. `CD_VERSION` 0.37.0 → 0.37.1.

**Verified against the WordPress 6.8.3 (SQLite) test install** with a 6-check browser run
(Playwright + headless Chromium):
- Add New Listing listed only Basic, Standard and Premium, with Standard selected.
- A published listing created with no package opened with Standard selected, and Update put it on
  Standard.
- A hand-edited radio posting 0 left it on Standard.
- No JavaScript errors.

`php -l` was clean.

## Phase 41 — Users Can Only Link Their Own Listings (done)

Owner request: stop letting users link to other people's listings, and remove the "Allow other
users to link their own listings/events to this one" option. Only allow linking between a user's
own listings.

- **The rule** (`CD_Listing_Links::can_link_to()`): a user can link one of their listings only to
  another listing they own. The owner's opt-in (`allow_external_links`) is no longer read. The link
  search (`search_linkable()`) returns only the user's own published listings, and the link route
  refuses anything else with a 403.
- **Admins** can still link any listings, since they manage the whole directory. For example, an
  event an admin posts can be linked to a business.
- **The checkbox is gone** from the Linked Listings row on the front-end edit form and the admin
  screen, and so is its save. Its CSV export/import column ("Allow Others to Link to This
  Listing") is gone too. An old CSV with that column still imports; the column is just left
  unmatched. The database column stays but is unused.
- **Existing links are kept**, including ones made under the old opt-in. Either side can still
  remove a link at any time.
- The Linked Listings help text for users now says "Only listings you own can be linked," and the
  search box says "Search your listings and events…".

`CD_VERSION` 0.37.1 → 0.38.0.

**Verified against the WordPress 6.8.3 (SQLite) test install.** Setup: two listings owned by the
business user, and one owned by a second subscriber with the old opt-in turned on in the database.
An 8-check browser run (Playwright + headless Chromium, through the real REST routes the link
picker uses) passed in full:
- The edit form had no checkbox and showed the new help text.
- The user's link search returned only their own listing, not the opted-in one.
- Linking to the other owner's listing got a 403 ("That listing isn't available to link to"), while
  linking the user's two listings worked.
- As admin, search found the other owner's listing and linking it worked.
- The business user could still remove that link from their side.

`php -l` was clean on every changed file.

## Phase 41.1 — Admins Can't Link Across Owners Either (done)

Owner follow-up to Phase 41: "restrict admins too. No linking cross user owned allowed."

- **Same owner only, for everyone** (`CD_Listing_Links::same_owner()`). A link needs both listings
  to have the same owner (`post_author`). An admin can still add or remove links on anyone's
  listing from the admin screen, but only between that owner's listings. `can_link_to()` now
  takes the listing being linked from, and the link route refuses anything else with a 403:
  "Only listings with the same owner can be linked."
- **Search follows the listing's owner:** the link search returns the edited listing's owner's
  other listings, whoever is searching. For a user that's their own listings. An admin editing a
  business's listing sees only that business's listings.
- **Older cross-owner links are hidden, not deleted.** This covers links made under the old opt-in
  or by an admin before this change, and links left behind when a listing is claimed by a new
  owner. `get_linked_ids()` returns only same-owner links, so those links no longer show on the
  listing page or in the edit screen's list.
- The admin help text now reads "Link other listings or events with the same owner as this one."

**How linked listings show on a listing's page** (unchanged, for reference): below the listing's
details and above reviews, as one section per linked type. Each section has a heading with that
type's plural name ("Events", "Listings") and a grid of the same cards the search results use:
image, title, stars if reviews are on, and address. Only published linked listings are shown.
The same section can be placed elsewhere with the `[cd_listing_linked]` shortcode, optionally
`post_type="…"` for one type, or with the "Listing Data" block's Linked Listings option.

`CD_VERSION` 0.38.0 → 0.38.1.

**Verified against the WordPress 6.8.3 (SQLite) test install.** Setup: two listings owned by the
business user, one owned by a second subscriber, and a cross-owner link inserted directly in the
database. Two browser runs (Playwright + headless Chromium, 6 and 8 checks, through the real REST
routes) passed in full:
- **As admin:**
  - The admin edit screen didn't list the cross-owner link.
  - The link search on the business's listing returned only that business's other listing.
  - A cross-owner link got a 403 with the new message, while linking the business's two listings
    worked.
- **As the business user:** the same restrictions held, and removing a link still worked.
- **Listing page:** the linked section showed the business's other listing as a card under a
  "Listings" heading, without the cross-owner one.

`php -l` was clean on both changed files.

## Phase 42 — Claiming Is a Field You Add to a Type (done)

Owner request: some custom post types will only ever be admin-run, so rather than ticking or
unticking "This {type} can be claimed" on every listing, make claiming a predefined field that a
type either has or doesn't.

- **"Claim Listing" in the Field Master List** (Predefined Fields; field type `claimable`, listed
  in `CD_Custom_Fields::PREDEFINED_ONLY_TYPES`).
  - It stores nothing in the details table (it's in `NO_VALUE_TYPES`, so no column). The
    per-listing choice stays in the `_cd_claimable` postmeta as before.
  - It never appears on the front-end forms, the listing page, search, admin list columns, CSV, or
    the shortcode/block field pickers.
  - It can't be picked as the type for a new Master List entry, and it can't be removed from the
    Master List (no Remove link; a direct request gets a 400), since it couldn't be recreated.
- **A type with the field** works exactly as before. On the admin screen, while a listing has no
  business owner, "This {type} can be claimed" shows where the field sits in the form order
  (ticked by default), and unowned listings show the Claim box.
- **A type without it** has no checkbox and no Claim box on any listing, and
  `CD_Claims::is_claimable()` is false for all its listings. Unowned listings show the "Contact
  this {type}" form instead (Phase 31's rule: contact shows wherever claiming doesn't).
- **Add or remove it** in a type's Custom Fields editor like any other field: click it in the left
  panel, or Remove it from the form. Its row there has no help text or package settings, and
  removing it asks "Remove claiming from this type?".
- **Upgrade** (`CD_Field_Library::maybe_add_claim_field()`, flag `cd_claim_field_added`,
  `CD_DB_VERSION` 19 → 20): adds the Master List entry to sites seeded before it existed, and the
  field to every existing type, since until now every type had claiming. Nothing changes until a
  type's field is removed. **Types created from now on start without it**, unless copied from a
  type that has it.

`CD_VERSION` 0.38.1 → 0.39.0.

**Verified against the WordPress 6.8.3 (SQLite) test install.** The upgrade added "Claim Listing"
to the Master List and to all four existing types. A 14-check browser run (Playwright + headless
Chromium) passed in full:
- **Master List:** the entry had no Remove link, and the new-entry type dropdown didn't offer it.
- **Church type:** its form listed the field, whose row had no help text box or package
  checkboxes. Removing it took claiming off the type, and the left panel offered it again. An
  admin-owned Church listing then had no checkbox on its admin screen and no Claim box on its page.
- **Listings type:** an admin-owned Listings listing still showed the ticked checkbox and a Claim
  box.
- **Adding it back** to Church from the left panel brought back both the checkbox and the Claim
  box.
- **Front end:** the submission form had no claim checkbox.
- No JavaScript errors.

`php -l` was clean on every changed file.

## Phase 43 — Private Addresses Left Out of "Near Me" Searches (done)

Owner question about the Private Address help text ("It still appears normally everywhere else,
including 'near me' search"): what does "normally everywhere else" mean? And "near me" shouldn't
be right for a private address. Phase 17 had deliberately kept private listings in radius searches,
ranked by their real coordinates and showing "X km away". Searching from a few spots and comparing
those figures (or just the ranking) could narrow down where a home-based business is. The owner
chose to leave them out of location searches entirely, over the alternative of treating them as
located at their city's center.

- **`CD_Search::query()`** adds `d.private_address = 0` whenever the search has a location. So a
  private-address listing never appears in a "near me" / distance search: the search form's "use
  my location" and location box, a `[cd_listings]` or REST `/listings` request with lat/lng.
- It still shows in searches without a location (keyword, category, browsing, archive pages) and on
  its own page, with only the city/state and no map pin, as before.
- **`hydrate_row()`** also never returns a `distance_km` for a private listing, as a backstop.
- **Help text** under the admin screen's Private Address checkbox now says exactly what it does:
  "Hides the street address (only the city and state show) and the map pin everywhere, and leaves
  the listing out of 'near me' / distance searches so its location can't be worked out. It still
  shows in keyword and category searches, category pages and its own page."

`CD_VERSION` 0.39.0 → 0.39.1.

**Verified against the WordPress 6.8.3 (SQLite) test install** with two published listings at the
same Goliad coordinates, one private:
- The REST `/listings` search with `lat`/`lng`/`radius=25` returned only the public one (0.3 km).
- The same search without a location returned both. The private one came back with
  `lat`/`lng`/`distance_km` null and the address "Goliad TX".
- The `/listings/` archive page with `cd_lat`/`cd_lng`/`cd_radius` showed only the public listing,
  and with just a keyword it showed both.

`php -l` was clean on both changed files.

## Phase 44 — The Default Type Is "Business" (`cd_business`), Not "Listing" (done)

Owner request: rename the default custom post type from `cd_listing` to `cd_business`, with
everything about it reflecting a business, since businesses and events are what this directory is
mostly about. The owner confirmed no listings existed on any site yet, so this was the cheapest
point to change the key itself and not just the labels.

- **New sites** now start with **Business** (`cd_business`, "Business" / "Businesses", slug
  `businesses`, store icon) as the default type, alongside Events. It keeps the same five starter
  fields (Phone, Website, Email, Price Range, Business Hours) plus Claim Listing, and its details
  table is `wp_cd_business_details`. `CD_DB::DEFAULT_POST_TYPE` is the one place the key lives;
  the seed, the default table's legacy columns, and `CD_Directory_Types::default_post_type()`'s
  fallback all read it.
- **Older sites are moved once** (`CD_DB::maybe_rename_listing_type()`, flag
  `cd_listing_renamed_to_business`, `CD_DB_VERSION` 20 → 21). It runs at the very start of the
  upgrade, before `dbDelta()` could create an empty `cd_business` table. Everything keyed by the
  type moves:
  - the type's row: the default names Listing/Listings/`listings` and the default icon become
    Business/Businesses/`businesses` and the store icon, while names or a slug the owner had
    changed are kept
  - its custom fields, and its Google Places import history
  - its posts (`post_type`), and its category/tag taxonomies (`cd_listing_category` →
    `cd_business_category`, same for tags)
  - nav-menu items pointing at its archive or categories
  - the exact quoted key wherever a page, post, reusable block, template or Divi layout picked the
    type in a shortcode, block or module. For example, `post_type="cd_listing"` and
    `{"postType":"cd_listing"}` become `cd_business`, while the `[cd_listings]` shortcode name and
    other text containing the word are untouched.
  - its details table, renamed to `wp_cd_business_details`. Where the database layer can't rename
    tables (WordPress's SQLite integration accepts the statement without doing it),
    `copy_details_table()` copies every row and column into the new table after `dbDelta()`, then
    drops the old one once the counts match.

  A site with no `cd_listing`, or one that already has a `cd_business` type, is left alone.
  Rewrite rules are flushed afterward.
- Old `/listings/…` addresses redirect (301) to the new `/businesses/…` ones on their own, through
  WordPress's usual guess-the-moved-post redirect.

`CD_VERSION` 0.39.1 → 0.40.0. CLAUDE.md's architecture notes now name the per-type
`wp_cd_{type}_details` table.

**Verified against the WordPress 6.8.3 (SQLite) test install:**
- **Before the upgrade:** `cd_listing` had 22 test posts, 14 fields, 3 categories, 11 detail rows
  and a page with `[cd_submit_listing post_type="cd_listing"]`.
- **After:** all of it sat under `cd_business` ("Business"/"Businesses", `/businesses/`), with
  nothing left under `cd_listing`. The detail rows had been copied by the fallback, with values
  intact (e.g. a Facebook URL). The page read `post_type="cd_business"`.
- **Pages:** `/businesses/`, a business page, the admin list, its Custom Fields editor, Add New,
  the Businesses Categories screen and the submission form all loaded (200). An old
  `/listings/field-test-bistro/` address redirected with a 301.

**Verified on MariaDB 10.11** (a MySQL-backed WordPress):
- **Upgrade from the published 0.39.1**, with a `cd_listing` listing that had a phone number and a
  "Food" category, a page with `[cd_listings post_type="cd_listing"]`, and a menu item for the
  Listings archive. Afterwards the table had been renamed directly (no fallback needed): the
  listing kept its phone number and category, the menu item pointed at `cd_business`, and the page
  read `post_type="cd_business"`. The old table was gone, and there were no database errors.
- **Fresh install** of the new code: it created Business (default) and Events, the
  `wp_cd_business_details`/`wp_cd_event_details` tables and the Standard package, with no
  `cd_listing` anywhere.

`php -l` was clean.

**Not verified:** Divi layouts saved in Divi's own library, and shortcodes inside theme template
files. Both were code-traced only. The content replacement covers anything stored as post content,
but not theme PHP files; the companion theme has no `cd_listing` references.

## Phase 45 — Listings Block Settings and a Per-Type Sorting Screen (done)

Owner request: give every listings display GeoDirectory-style Content and Style settings (which
type, categories, sort, how many, grid/list/carousel, columns, card look) and a GeoDirectory-style
Sorting screen per type, replacing the four hard-coded sorts and the "Boost to top" badge flag.
GeoDirectory 2.8.185's own code (its `gd_listings` widget and per-CPT sorting screen) was read as
a reference only. None of it was copied.

**One settings list for every way of placing listings.** `CD_Listing_Display::schema()` defines
every setting once: label, type, default, choices and when it shows. The places that read it are:
- the `[cd_listings]` and `[cd_featured_spotlight]` shortcodes
- the Listings block and a **new Featured Spotlight block**, whose sidebar is built from the list
  (`src/shared/display-controls.js`); Content settings go on the block's Settings tab and
  Layout/Cards/Map on its Styles tab, like GeoDirectory's Content/Design split
- the Divi Listings and Featured Spotlight modules (`CD_Divi::display_fields()`), with Design-tab
  groups
- the Shortcode Builder

A setting added to the list shows up in all four. Values are strings, as shortcode attributes are:
toggles are `yes`/`no`, lists are comma-separated slugs.

**Listings settings**
- **Content**
  - Type, and **"Use the page's own type and category"**: on an archive or category page, or in a
    custom archive page template, one block follows the page it's on. `CD_Custom_Pages` now saves
    the archive being viewed before it swaps in the custom page, so the block can still read it.
  - Categories and tags (several allowed), and "only listings with these badges".
  - Specific listing IDs, "only with a photo", and a minimum rating (offered only while reviews
    are on).
  - Sort, listings per page, page numbers on or off (top, bottom or both), "hide when empty", and
    a "View all" link to the type's archive (or the category's page when one category is chosen).
- **Results bar:** "Showing 1–20 of 84", a Sort dropdown, and layout buttons.
  - A **"Let visitors switch layout"** setting controls the buttons, along with which layouts
    they offer.
- **Layout:**
  - List, Grid (1–5 columns, with separate tablet and phone column counts), or **Carousel**.
  - Column and row spacing.
- **Carousel:** arrows, dots, and autoplay with seconds per slide. It pauses on hover and focus,
  and never autoplays for visitors who prefer reduced motion.
- **Cards:**
  - Which parts show: image, badge, rating, address, distance, description (with length),
    "Read more".
  - Image shape (1:1, 4:3, 3:2, 16:9), border on or off, and shadow (none, small, medium, large).
- **Map:** on or off, and its height.

**Existing pages don't change.** A display with none of the new settings renders as before: grid,
the Grid/List buttons, map on top, paginated. The older attributes still work: `category` and
`orderby` on `[cd_listings]`, `badge` on `[cd_featured_spotlight]`, the block's `postType`, and a
Divi module's saved `category`/`orderby`/`badge`. A block saved before this phase opens with those
values applied.

**Sorting & Layout screen, one per type** (`CD_Sorting`, under each type's own admin menu). It
builds the list of sort options visitors see.
- **Options:**
  - Drag to reorder, rename, switch on or off, remove, and pick one default.
  - Each option sorts by up to three things, e.g. "Featured badge first → then Newest".
  - Sources: date added, date updated, name, random, distance, rating and review count (while
    reviews are on), event date (Events), any badge ("has the X badge"), and sortable custom
    fields (text, number, date, time, price range, dropdown, radio, checkbox). That closes the
    Phase 8 gap that searchable fields could filter but not sort.
- **Every sort reads from it:**
  - the search form's Sort dropdown and the results bar's
  - archive and category pages (which use the default)
  - blocks, Divi modules and the Shortcode Builder ("Type's default", or a chosen option)
- **Starting list** (nothing needs seeding: an unsaved type uses it):
  - Featured (the Featured badge first → Newest) as the default, which is how every site sorted
    before.
  - Newest, Name (A-Z), Highest Rated, Nearest and Random.
  - Events start with **Upcoming** as the default: events that haven't finished, soonest first,
    then finished ones. Before, Events sorted by publish date.
- **A "near me" search with no pick in the dropdown** keeps the default's badge keys, then puts
  the nearest first. That is how a location search behaved before (featured first, then nearest).
  An explicit pick in the dropdown is honored as chosen.
- The same screen sets the type's **archive page layout**: layout, columns, results bar, which
  layouts visitors can pick, page-number position, map, image shape and description. Nothing
  saved means the old layout plus the results bar.
- Sort SQL comes only from a fixed list or from the plugin's own badge and field records. A saved
  source that isn't one of the type's options is dropped (checked with a crafted
  `field:post_title; DROP TABLE wp_posts` source).

**Badges: "Boost to top" is gone.**
- **Built-in Featured badge:** every site now has one (`CD_Badges::featured_badge_id()`). A badge
  already slugged `featured` is adopted. The badges screen says it's built in and where sorting
  lives now.
- **The `featured` column** on the details tables now means "has the Featured badge". That's what
  the card's "Featured" label reads until Phase 47 draws real badges.
- **One-time migration** (`maybe_seed_and_migrate()`, flag `cd_badges_phase45_done`): badges that
  were marked "Boost to top" become the keys of the default Featured sort option, so an existing
  site sorts exactly as before. Then their flags are deleted and every listing's `featured`
  column is recomputed.
- **Package and badge screen wording** was updated to match.

**Featured Spotlight**
- **Which badges it shows:** you pick them; none ticked means Featured.
- **Reshuffle schedule:** every 1, 3, 6 or 12 hours, daily, or weekly. You also pick the time of
  day (in the site's timezone) and, for weekly, the day. The shuffle seed is the start of the
  current period (`CD_Listing_Display::reshuffle_seed()`), so every visitor sees the same order
  until the next reshuffle.
- **Style settings:** the same as the listings display, including the carousel. There is now a
  Featured Spotlight block as well.

**Fixed along the way**
- **Tag archive pages** (`/?cd_business_tag=…`) showed every listing; they now show that tag's
  listings. The archive template only ever filtered by category.
- **Blocks on an ordinary page never loaded the plugin's stylesheet or scripts.** Asset loading
  only looked for shortcodes; it now also sees `<!-- wp:city-directory/… -->` blocks.
- **The block editor's preview was unstyled.** The plugin stylesheet now loads inside the editor
  too.
- **Map beside the results.** The listings wrapper was always a two-column grid meant to put the
  map beside the results, but the Grid/List buttons added in Phase 19 became its second item and
  pushed the cards under the map. The results now sit in their own column, and the wrapper is
  full width when the map is off.
- **A category filter no longer uses a JOIN,** so a listing in two chosen categories can't appear
  twice.

**Differences from the roadmap as first written**
- **The results bar is a setting, not a separate block.** It's part of the Listings display (on by
  default for archive pages). A separate block would have needed to share the display's query
  across two blocks on a page.
- **The carousel is the plugin's own:** CSS scroll-snap plus about 150 lines of script, not
  Swiper, so there's no extra library or CDN request.
- **In Divi, some lists are typed as comma-separated slugs:** categories, tags and badges. Divi
  stores ticked checkboxes by position, which would silently shift as terms are added. Layouts,
  a fixed list, are real checkboxes. Divi's Sort dropdown lists every type's options, since Divi
  can't refresh one field's choices when another changes.
- **Recurring events sort by their first date,** not their next occurrence. Working out the next
  occurrence in SQL needs date arithmetic the SQLite layer can't be relied on for.

`CD_VERSION` 0.40.0 → 0.41.0. `CD_DB_VERSION` stays 21: no table changes, and the badge migration
is gated on its own flag. The plugin header now states `License: GPL-2.0-or-later`.

**Verified against the WordPress 6.8.3 (SQLite) test install, over real HTTP and in headless
Chromium (Playwright)**, with 8 test businesses (categories, a tag, the Featured badge on two, a
Veteran Owned badge on one) and 5 test events:
- **The query** (wp-cli):
  - default order (Featured first, then newest)
  - `sort="title"`, and the older `orderby="title"`
  - two categories, the older single `category`, a tag, a badge filter, and IDs
  - "near me" with no pick (Featured first, then nearest), and "near me" with a pick
  - page 2 of 3 per page
  - Events' Upcoming default (unfinished first, finished last)
- **Pages and archives:** shortcode pages, a pre-Phase-45 block (`postType`/`category`/`orderby`
  only) and a Spotlight block, plus the type archive, a category archive and a tag archive, all
  returned 200 with the expected listings. Each loaded the stylesheet and script.
- **Sorting & Layout screen:**
  - It loads and appears in each type's menu.
  - A save kept the dragged order, a rename, a new option (Veteran Owned → Featured → Name) made
    the default, a removed row and a switched-off row. It dropped the crafted source.
  - The archive then sorted and laid out as saved (2 columns; List / Grid 2 / Grid 4 buttons),
    and its dropdown listed the options in order.
- **Browser:**
  - The layout buttons switched columns and list, and the choice was remembered after a reload.
  - The results bar's Sort dropdown reloaded the page sorted.
  - The carousel's arrows and dots moved a page at a time, and the dots matched the columns at
    desktop and phone widths. This also caught and fixed arrows that widened the page.
- **Block editor:**
  - Inserting a Listings block showed Content / Results bar panels on Settings and Layout /
    Carousel / Cards / Map on Styles, with Carousel appearing only once Carousel was picked.
  - Ticking Food and picking Name (A-Z) updated the live preview (styled now), and the saved
    block held only the changed values.
- **Shortcode Builder:** grouped settings, categories and sort options that follow the chosen
  type, and the expected shortcodes for both displays.
- **Spotlight:** the reshuffle periods were checked against a fixed time for every schedule, and
  the same seed always returned the same order.
- **Migration:** a badge flagged "Boost to top" became the default sort's first key, its flag was
  deleted, and the `featured` column was recomputed to the Featured holders only.
- **Divi:** the field list, tabs, groups and show-if rules, and the conversion of saved props
  (on/off, positional checkboxes, older `orderby`) back into settings, were checked by calling the
  code directly.

`php -l` was clean on every PHP file in the plugin, `node --check` on the changed scripts, and
`npm run build` compiled.

**Not verified:**
- **Divi itself.** There's no Divi install here, so the modules' settings panels haven't been
  opened.
- **The map beside a carousel or grid with a real Google map,** since there's no API key.
- **Real touch swiping** on the carousel (only desktop and a narrow viewport in headless
  Chromium).

## Phase 46 — Map, Categories and Tags Blocks; Map and Search Settings (done)

From the agreed roadmap (see "Planned roadmap" below), built on Phase 45's shared settings list:
each new display is one more `CD_Listing_Display::schema()` kind (`search`, `map`, `categories`,
`tags`), so its block sidebar, Divi module and Shortcode Builder entry come from the same
definitions.

**Map block, `[cd_map]`** (`CD_Widgets::render_map()`, `templates/content-map.php`)
- **What it shows:** one or more types' listings (none ticked means the default type), limited
  by categories and a marker cap.
  - A chosen category only narrows the types that have it; types without it show in full.
  - With "Follow the page's search" on (the default), a search form on the page steers it:
    keyword, category, location and radius, and the searched type.
- **Visitor switches:** each type can be switched on and off (shown when there's more than one
  type, with a count), plus an optional category dropdown. Both hide and show markers without
  reloading.
- **Map settings:** height, starting zoom (blank fits the markers), stick to the top while
  scrolling, mouse-wheel zoom (off switches to Google's two-finger "cooperative" gestures), and
  grouping nearby markers on or off.
- **Private addresses stay off the map.** They never reach it: `CD_Search::hydrate_row()`
  already strips their coordinates.

**Category icon, color and image** (`CD_Category_Meta`, on every type's category add/edit
screen)
- **Icon** uses the Phase 29 icon picker, now reusable (`CD_Directory_Types::render_icon_picker()`).
- **Color** uses WordPress's color picker; **image** uses the media library.
- **Map markers** use the first category's image, else a pin in its color, else the new
  **Default Map Marker Image** setting, else Google's red pin. This applies on both the Map
  block and the listings display's map.
- **Cards** can show the first category as a colored label with its icon (new card setting,
  off by default).

**Categories block, `[cd_categories]`:** grid (2–6 columns) or list.
- Options: top level only, hide empty, order by name or count, and how many.
- Parts shown: icon, image, count and description, with the category's color as an accent.

**Tags block, `[cd_tags]`:** pills, a list, or a cloud (bigger for more listings).
- Options: order by count or name, how many, hide empty, and counts.

**Search form settings, `[cd_search_form]` and its block and Divi module:** each part can be
hidden (keyword box, category dropdown, searchable fields, location box, radius, "Use My
Location", Sort dropdown). There are also placeholder texts, a default radius for this form, and
the button text. A search form with no settings looks as before.

**Settings → Map & Search**
- **Distance unit:** km or miles (`CD_Units`).
  - Distances are still stored and queried in km; only what visitors see and pick changes: the
    radius choices, the default-radius setting, "X away" on cards, and the REST `radius`
    parameter.
- **Map language.**
- **Load maps when scrolled into view** (on by default): a map further down the page isn't drawn
  until the visitor nears it.
- **Default marker image.**

These are declared as data (`CD_Admin_Settings::extra_fields()`) rather than a hand-written
renderer each, for the settings the later phases add too.

**"Show on map" button on cards** (listings display, Map settings, off by default): it draws the
display's map if lazy loading hadn't yet, centers on that listing, zooms in and opens its pop-up.
- **To make room for a real button,** the card changed from one big `<a>` to an `<article>`
  whose title link is stretched over the whole card (`::after`). The whole card is still one
  click target (checked in the browser), and a link can't legally contain a button.

**Also fixed**
- **Marker pop-ups** used to build HTML by joining strings, so a listing title containing markup
  would have been inserted as markup. They are now built as DOM nodes.
- **"Use My Location"** only worked on the first search form on a page; now every form's button
  works.
- **Several maps on one page** each get drawn. Before, only the element with `id="cd-map"` was.

`CD_VERSION` 0.41.0 → 0.42.0. No table changes.

**Verified against the WordPress 6.8.3 (SQLite) test install, over HTTP and in headless Chromium
(Playwright):**
- **Rendered pages:**
  - A two-type map listed 13 markers (8 businesses, 5 events), with type switches showing
    counts and a category dropdown of Food, Music, Services and Shops. Each marker carried its
    type and categories.
  - The Categories block showed the Food category's color and icon, and correct counts.
  - The tag cloud scaled font size by count.
  - A search form with the keyword box and Sort hidden, a "Where?" placeholder and a "Go" button
    rendered as set.
- **Miles:** "Within 5 mi" choices, and a 5-mile search returned listings labelled "1.1 mi away"
  and so on.
- **Map behavior,** against a scripted stand-in for Google's library (no API key here):
  - Switching Events off left 8 markers; adding Food left 4; Events back on plus Music left 2.
  - A Food listing's marker was a pin in the category's red; one without a look used Google's
    default.
  - The pop-up showed the title and address.
  - On a listings display with its map, "Show on map" opened that listing's pop-up at zoom 15.
  - A map 2,500px down the page wasn't drawn until scrolled to.
- **Admin:** on a category's edit screen, picking an icon through the picker's search and setting
  a color saved both.
- **Block editor:** the Map, Categories, Tags and Search Form blocks inserted with their settings
  panels, and the Categories preview listed the categories.
- **Divi:** the field lists for the four new modules and the conversion of saved values were
  checked by calling the code.

`php -l` was clean on every PHP file, `node --check` on every script, and `npm run build`
compiled.

**Not verified:**
- **Real Google Maps:** tiles, real markers, clustering and pop-ups with a real key (the same
  standing gap as earlier phases).
- **Divi's own settings panels** for these modules.
- **Choosing a category image through the media library.** The chooser is WordPress's own; only
  its markup and the save were checked.

## Phase 47 — Open Now, Temporarily Closed, Styled Badges, Directions (done)

From the agreed roadmap (see "Planned roadmap" below).

**Open now / Closed now** (`CD_Hours`)
- **Where it shows:** cards (a new "Open now / Closed now" card setting, on by default), the
  listing page above the hours table, and a new `[cd_listing_hours]` tag.
- **Worked out in the site's timezone,** from the type's first Weekly Hours field.
- **Reading free-text hours:** hours are whatever the owner typed, or Google's wording from a
  Places import, so `parse_day()` reads all of these:
  - "9:00 AM - 5:00 PM", "9am-5pm", "17:00-23:30"
  - split days such as "11:00 AM – 2:00 PM, 5:00 – 9:00 PM" (the start borrows the end's PM)
  - Google's narrow no-break spaces and en dashes
  - "Closed" and "Open 24 hours"
  - ranges past midnight ("6 PM - 2 AM" still counts as open at 1:30 the next morning)

  Text it can't read (e.g. "call for hours") is shown as typed and just gets no status.
- **Labels:** "Open now · until 5:00 pm", "Closed now · opens at 9:00 am / tomorrow at … /
  Friday at …", "Open 24 hours".
- **Open now filter:** an optional "Open now" checkbox on the search form, and an "Only listings
  open right now" setting on the Listings display. Hours can't be read in SQL, so
  `CD_Search::query()` asks `CD_Hours::open_now_ids()` and narrows the query to those IDs.

**Temporarily Closed:** a listing whose type has the field-library "Temporarily Closed" checkbox
(Phase 38), ticked, shows:
- a "This listing is temporarily closed" notice on its page
- "Temporarily closed" in place of Open/Closed
- no hours table

It's also never counted as open.

**Badges get their own look** (`CD_Badge_Display`, on each badge's edit screen with a live
preview on a sample card)
- **Content:** text (blank uses the badge name), an icon (the shared icon picker), and show icon
  and text, text only, or icon only (the text stays for screen readers).
- **Style:** background and text colors, badge or pill shape, small/medium/large, and shadow.
- **Position on cards:** a row above the name; the top-left, top-right, bottom-left or
  bottom-right corner of the photo; or an angled ribbon across either top corner. A corner badge
  moves aside when a ribbon shares its corner.
- **Position on the listing page:** above or below the name, or hidden.
- **Link and tooltip:** an optional link (optionally in a new tab), and an optional tooltip
  shown on hover and keyboard focus.
- **Badges actually show now,** on cards and listing pages and through a new
  `[cd_listing_badges]` tag. Before this phase only a hard-coded "Featured" label ever appeared.

**Where badges come from** (`CD_Badges`): each badge says which ways it can reach a listing.
- **Packages can grant it:** only such badges are listed on the package screen.
- **Admins can tick it on a listing:** the listing's Badges box now lists only those, and
  shows which other badges it has from elsewhere.
- **A field decides it:** a field (any type's) plus a rule (is checked, is not empty, equals,
  contains). E.g. a "Veteran Owned" checkbox + "is checked". There's no admin approval, as
  agreed: the badge appears when the owner ticks the box and goes away when they untick it.
- **Claimed:** it has no settings. It's added to every listing with an approved claim whose
  claimant still owns it, and removed if the owner changes.

`CD_Badges::sync_listing()` recomputes a listing's badges from all of these and writes them as
its terms, which is what filters, sort options and the Spotlight read. It runs when:
- details are saved from any form or import (a new `cd_details_saved` action)
- the listing is saved in wp-admin
- a package is applied or re-synced
- a claim is approved
- a badge's sources or rule change (every listing is re-synced then)

**Built-in badges:** Featured (Phase 45), plus **New** and **Claimed**, created on every site
with their own starting looks (star, megaphone, check).

**Fixed:** hand-added badges were wiped when a package was re-applied, because
`CD_Subscriptions::sync_listing_columns()` replaced the listing's badges with the package's.

**One-time migration** (`maybe_migrate_phase47()`, flag `cd_badges_phase47_done`):
- It creates New and Claimed and gives Featured its starting look.
- Any badge a listing held that didn't come from its package is recorded as admin-given, so
  nothing disappears.
- Then every listing is synced, which also adds Claimed where it belongs.

**The block editor's own badge panel is off** (the taxonomy is no longer in REST). Badges can
only change through the sources above.

**Directions**
- A "Get Directions" button on the listing page opens Google Maps directions.
- There's an optional "Directions" button for cards (card setting, off by default), and a
  `[cd_listing_directions]` tag.
- **Private addresses get none:** directions would give the location away.
- "X km/mi away" on cards after a location search already existed.

**Also added:**
- The Listing Tag block and the Shortcode Builder offer Badges, Hours (Open now) and Get
  Directions.
- Front-end pages load Dashicons for badge and category icons.

`CD_VERSION` 0.42.0 → 0.43.0. No table changes (badge settings are term meta, admin badges post
meta).

**Verified against the WordPress 6.8.3 (SQLite) test install, with wp-cli and in headless
Chromium:**
- **Parser:** the ten formats above parsed as expected (and "call for hours" didn't).
- **Status labels,** checked at seven fixed times across a sample week: open until 5, opens at 9,
  opens tomorrow, opens Friday (skipping a blank Thursday), open until 2 am past midnight, and
  so on.
- **Migration** on the test site: Veteran Owned, Featured and Featured stayed on their three
  listings, recorded as admin badges, and New and Claimed were created.
- **Badge sources:**
  - Veteran Owned was set to "field: veteran_owned is checked" only. Goliad Garage (hand-given
    before) lost it, Alamo Diner gained it when ticked, lost it when unticked, and gained it
    again.
  - Dune Hardware had New from an admin tick, then got Featured from the Standard package with
    New kept, including after a package re-sync. Its `featured` column became 1.
  - Approving a claim gave Elm Street Bakery Claimed. Changing its owner to an admin removed it,
    and restoring the claimant brought it back.
- **Open now:** with two listings open all day today, one closed, one Temporarily Closed and the
  rest without hours, the filter returned exactly the two (wp-cli and `?cd_open_now=1` over
  HTTP).
- **Browser:**
  - Cards showed a corner pill (Veteran Owned, with its tooltip), ribbons (Featured), a top-left
    pill that moved aside for the ribbon (New), an inline pill (Claimed), and green/red
    Open/Closed labels.
  - The listing page put Veteran Owned below the name and offered Get Directions.
  - Harbor Pizza showed the notice, "Temporarily closed" and no hours table.
  - On the badge edit screen, changing the shape, position and text updated the preview's
    classes and sample card, and the saved sources and rule showed.
  - The listing edit screen's Badges box listed Featured and New (New ticked) and "Also has,
    from its package…: Featured".

`php -l` was clean on every PHP file, `node --check` on every script, and `npm run build`
compiled.

**Not verified:**
- Saving the Badges box through the block editor's meta-box save. It posts the same form fields
  WordPress always does, but only the rendered box was checked.
- Real Google Maps directions opening on a phone.

## Phase 48 — Structured Data and SEO Templates (done)

From the agreed roadmap (see "Planned roadmap" below). New class `CD_SEO`, plus a **<Type> →
SEO** screen under each type's menu.

**Structured data (schema.org JSON-LD) on every listing page**
- **Type:** LocalBusiness by default, Event for event types. A type can pick a more specific type
  (Restaurant, Café, Store, Professional service, Organization / non-profit, and others), and
  each category can override it (e.g. Food → Restaurant). A listing uses its first category
  that sets one.
- **Business fields:** name, URL, description (the excerpt, else the first 50 words), photos
  (featured image plus up to four gallery photos), and the address. Also coordinates, phone,
  email, price range ($–$$$$), and opening hours built from the Weekly Hours that `CD_Hours`
  can read (a Temporarily Closed listing gives none). Links from the website and social fields
  go in `sameAs`, and the company logo in `logo`.
- **Events:** start and end date in the site's timezone, a status of scheduled and in person,
  and a Place location. With no start date there's no Event data, since Google requires one.
- **Ratings** (`aggregateRating`) are included only while reviews are on and the listing has
  some.
- **A private address** gives only the town, state and country: no street, no postal code, no
  coordinates. That's the Phase 17 rule, applied here too.
- It can be switched off per type. A `cd_listing_schema` filter lets a site adjust it.
- It works with a custom listing-page template (`CD_Custom_Pages`) too, using the real listing
  rather than the template page.

**Title and description templates, per type:** listing pages, the archive, and category/tag
pages.
- **Variables:** `%%title%%`, `%%excerpt%%`, `%%category%%`, `%%in_category%%`, `%%city%%` (the
  listing's city, else the site's primary city), `%%pt_single%%`, `%%pt_plural%%`,
  `%%sitename%%`, `%%sitedesc%%`, `%%sep%%`, `%%page%%` ("Page 2 of 5" only on later pages) and
  `%%count%%`. What empty variables leave behind (doubled spaces and separators) is tidied.
- **A blank template changes nothing.**
- **Without an SEO plugin,** templates set the page title and print a `<meta name="description">`.
- **With Yoast or Rank Math active,** they go through that plugin's own title and description
  filters (`wpseo_title`/`wpseo_metadesc`, `rank_math/frontend/*`), and this plugin prints
  nothing itself, so there's never a second description tag. Structured data is still added: it
  describes the business, alongside the SEO plugin's own data.

`CD_VERSION` 0.43.0 → 0.44.0. No table changes (settings in the `cd_seo` option, category
overrides in term meta).

**Verified against the WordPress 6.8.3 (SQLite) test install, over HTTP:**
- **Cactus Coffee** (in Food, set to Café in its category) output a `CafeOrCoffeeShop` with its
  full address, coordinates, phone, `$$`, its website in `sameAs`, its photo, and
  opening hours of Mon–Fri 07:00–15:00 and Sat 08:00–13:00, with Sunday "Closed" left out.
- **Blue Bonnet Books,** marked private, output only its town and state: no street, no ZIP, no
  coordinates.
- **An event** output `Event` with its start date in the site's timezone and a Place.
- **Templates:**
  - The listing page title read "Cactus Coffee – Food in Goliad – Test" and its description
    was the excerpt.
  - The archive read "Businesses in Goliad – Test" with "Find 8 local Businesses in Goliad."
  - The Food page read "Food in Goliad – Test" and printed no description (its template was
    blank).
- **SEO screen:** it loaded for Events with Event preselected and saved over a real form post.
- **With a Yoast stand-in:**
  - The page kept WordPress's own title and printed no description tag.
  - The `wpseo_title` filter returned the template's title.

`php -l` was clean.

**Not verified:**
- Google's Rich Results Test against these pages (this environment can't reach it). The output
  follows schema.org's property names, and it was checked as valid JSON.
- Real Yoast or Rank Math installs, beyond the stand-in above.

## Phase 49 — Per-Type Reviews and Ratings, Recently Viewed, Report a Listing (done)

From the agreed roadmap (see "Planned roadmap" below).

**Reviews and star ratings are switched per type** (Settings → Reviews & Ratings)
- **The site-wide checkbox is replaced by a table:** one row per type, with **Allow reviews**
  and **Show star ratings**. Both are off by default: the owner wants to avoid friction from bad
  reviews, so nothing shows for a type unless it's switched on. Star ratings need reviews on.
- **What each switch controls:**
  - **Reviews:** the review list and form on the listing page, the `[cd_listing_reviews]` tag,
    and whether a review sent straight to `wp-comments-post.php` is accepted (403 when off).
  - **Ratings:**
    - the stars on the form (required when on, not shown when off)
    - the stars on the listing, on cards and in reviews
    - the Rating and Number of reviews sort options, and the Minimum rating filter
    - `aggregateRating` in the structured data

  So a type can take written reviews without stars.
- **API:** `CD_Reviews::reviews_on( $type )` and `ratings_on( $type )`. `enabled()` with no type
  now means "any type has ratings on" (for settings offered site-wide).
- **Migration:** a site that had the old site-wide switch on gets both switches on for every
  type, once. A site that had it off (every site so far) stays off everywhere.

**Recently Viewed block, `[cd_recently_viewed]`**
- **Settings:** a heading, the type (or all types), how many, and the Spotlight's layout,
  carousel and card settings. It has a block, a Divi module and a Shortcode Builder entry.
- **History lives only in the visitor's browser** (localStorage, the last 20). Each listing page
  adds itself; the page tells the script which listing it is through a small `wp_footer` line,
  which works with custom listing-page templates too.
- **How it draws:** the block prints a hidden shell. The script asks a new public REST route,
  `city-directory/v1/recent`, to render those cards (published listings only, at most 30 IDs,
  in the visitor's order), leaving out the listing being viewed. The block appears only when
  there's something to show.
- There's no editor preview, since what shows depends on each visitor.

**Report this listing** (`CD_Reports`, new `wp_cd_reports` table, `CD_DB_VERSION` 21 → 22)
- **The form:** a folded "Report this listing" link on listing pages (and a
  `[cd_listing_report]` tag).
  - **Reasons:** wrong details, permanently closed, duplicate, spam or scam, offensive, or
    something else. "Something else" needs details.
  - Name and email are asked only when logged out. The listing's own owner doesn't see it.
- **Protections,** the same as the contact form: nonce, honeypot, reCAPTCHA when configured, 5
  reports an hour per visitor, and one open report per person per listing.
- **Listings → Reports:**
  - New/Resolved/Dismissed/All tabs, a count bubble for new reports, and Resolve, Dismiss,
    Reopen and Delete (nonce-checked).
  - Each new report is emailed to the admin address.
  - A listing deleted for good takes its reports with it.
- **It can be switched off** in Settings → Listing Claims ("Report This Listing", on by default).

**Also fixed:** the Recently Viewed script found that with plain permalinks the REST base
already has a query string (`?rest_route=…`). Its URL is now built with `&` when needed.

`CD_VERSION` 0.44.0 → 0.45.0.

**Verified against the WordPress 6.8.3 (SQLite) test install, over HTTP and in headless
Chromium:**
- **Database:** the upgrade created `wp_cd_reports`, and `cd_db_version` became 22.
- **Reviews and ratings over real HTTP:**
  - With Businesses on for both and Events on for reviews only: the business page showed the
    star field, reviews and the rating summary, and the event page showed reviews without stars.
  - A 4-star business review was saved with its rating. A business review without stars was
    refused (400). An event review without stars was accepted and stored with no rating.
  - With Events switched off, an event review was refused (403).
  - "Highest Rated" was offered for Businesses only.

  WordPress's own flood control (one IP, several posts) had to be switched off for the test run.
- **Recently Viewed, in the browser:**
  - The block stayed hidden before any views.
  - After four listing pages, history held them newest first, and the block showed the last
    three (Frontier Feed, Cactus Coffee, Dune Hardware).
- **Reports, in the browser:**
  - A "permanently closed" report with details was saved and showed the thank-you.
  - The same person reporting again got a 400 with "You've already reported this listing".
- **Admin:**
  - Reports showed the report with its reason and a count bubble of 1.
  - Resolve moved it to resolved (count 0), and a forged nonce got a 403.
  - Settings showed the per-type table and the new toggle without errors.

`php -l` was clean on every PHP file, `node --check` on every script, and `npm run build`
compiled.

**Not verified:**
- The report email being received (the standing mail-transport gap); the call site was checked
  only by reading the code.
- reCAPTCHA on the report form (no keys here).

## Phase 50 — Field Options, Show-If Fields, Editable Emails, Privacy Tools (done)

From the agreed roadmap (see "Planned roadmap" below).

**More options on every field** (the type's Custom Fields editor, each field's new "More options").
They're stored in one new JSON `settings` column on the custom fields table
(`CD_DB::ensure_field_settings_column()`, `CD_DB_VERSION` 22 → 23) and read with
`CD_Custom_Fields::setting()`.
- **Where the value shows:** on the listing page (on by default), on cards, and in the map pop-up.
  - Cards list the chosen fields with their icon, or label. Links such as phone numbers stay
    clickable over the card's link.
  - The pop-up gets them as plain text (they travel in the map's JSON).
  - Hiding one from the listing page also hides it from `[cd_listing_fields]`.
- **Placeholder, default value and required message:**
  - The default only pre-fills a brand-new listing, never an existing one left blank.
  - The required message replaces the label in the "please fill in" error.
- **Admin only:** the field never appears on the front-end add or edit forms, and a front-end
  save never changes it. This is the Phase 17 Private Address safeguard reused: only the admin
  form sends a `cd_admin_fields_present` marker, and without it `sanitize_submitted()` skips
  admin-only fields, since an unticked checkbox sends nothing and would otherwise wipe the
  admin's value.
- **Icon:** a Dashicon (the shared picker) shown with the value on the listing page and on cards.
- **Validation:**
  - Text, phone, URL and email fields can require a pattern (e.g. `\d{5}` for a ZIP) with its
    own message. It's checked in the browser (`pattern`) and on the server
    (`CD_Custom_Fields::invalid_values()`).
  - Date fields can have an earliest and a latest date.
  - Only valid regular expressions are saved.
  - The server check runs before anything is saved. In the submission form that's before the
    listing is created, and in the edit form before its title is changed.
- **Show only when another field meets a rule** (is checked, is not checked, equals, is filled
  in). For example, "Veteran branch" shows only when "Veteran Owned" is ticked.
  - The form shows and hides the row as the other field changes
    (`city-directory-listing-form.js`). A hidden row drops its `required` so the browser doesn't
    block the form.
  - The server doesn't require a hidden field, and the listing page, cards and pop-up don't show
    one.
  - It combines with the Phase 39 package rules: a field shows only when its package includes it
    and its condition holds. A separate class is used so the two rules don't overwrite each
    other's `hidden`.

**Emails** (`CD_Emails`, a new **Listings → Emails** screen)
- **Format:** **Plain** (the default, and how every email looked before) or **Branded**. Branded
  is the same text, made safe and linked, in a simple HTML frame with the site's logo (or the
  theme's logo, or the site name) on the brand color, plus a footer.
- **Wording:** each of the 14 emails the plugin sends can have its own subject and/or body, using
  `[#tags#]` (listing title and link, edit link, type, details, recipient's name, reason,
  confirmation link, and so on; each email lists its own). A blank box keeps the built-in
  wording, which stays in the code and translatable.
- **One sender:** every email now goes through `CD_Emails::mail()`, so the format applies to all
  of them: notifications, the account and claim confirmations, and the contact form (whose
  visitor message isn't editable but follows the format). Everything still goes out through
  `wp_mail()`, so Postmark delivers it.

**Personal data** (`CD_Privacy`, through WordPress's Tools → Export/Erase Personal Data)
- **Export:** the person's listings (every filled field), their claims and their reports.
  Reviews are comments, which WordPress exports itself.
- **Erase:**
  - It deletes their reports, their email-confirmation tokens and any claim not yet approved.
  - An approved claim is anonymized instead (name, email, phone and note blanked), so the
    listing stays Claimed.
  - Their listings are kept and reported as retained, with a message saying why: a listing is a
    public business record, and erasing a person shouldn't silently take a business off the
    directory.
- **Privacy policy text:** suggested text is added to WordPress's privacy policy guide, covering
  listings, claims, reports, the contact form, and Recently Viewed staying in the browser.

`CD_VERSION` 0.45.0 → 0.46.0.

**Verified against the WordPress 6.8.3 (SQLite) test install, over HTTP and in headless
Chromium:**
- **Database:** the upgrade added the `settings` column.
- **Test fields:**
  - Phone: on cards, phone icon, placeholder, pattern with a message.
  - Veteran branch: required, shown only when Veteran Owned is ticked, custom required message.
  - Internal notes: admin only, not on the page.
  - Average price: pop-up only, default 12.
- **Display:**
  - Cards showed the phone with its icon.
  - The Map block's JSON carried "Average price: 9" for Cactus Coffee.
  - The listing page showed the phone with its icon and hid the internal notes and average
    price.
- **Submission form, in the browser:**
  - No Internal notes field. The phone had its placeholder, pattern and message. Average price
    started at 12.
  - Veteran branch was hidden and not required until Veteran Owned was ticked, then shown and
    required, then hidden again when unticked.
- **Server checks,** with the browser's own checks switched off:
  - A bad phone got a 400 with "Please use the format 361-555-0100."
  - Veteran Owned ticked with no branch got a 400 with the custom message.
  - Unticked with a good phone, the listing was created, with the default average price and no
    internal notes.
- **Front-end edit:** the owner's edit form had no Internal notes field and no admin marker.
  Saving it changed the phone and kept the admin's "Verified by phone". The admin screen showed
  the field and the marker.
- **Field editor:** setting a placeholder, "on cards" and an icon (through the picker's search)
  for Average price saved them, and the other fields' settings were unchanged.
- **Emails,** captured by a test-only `pre_wp_mail` logger (no mail transport here):
  - The report email in Plain matched the built-in wording.
  - With Branded and a custom subject and body, the subject read "Report on Dune Hardware", the
    body had its tags filled and links made clickable, the email was HTML with the footer, and
    it was checked in a screenshot.
  - The Emails screen showed all 14 emails and saved a custom subject, ignoring an unknown key.
- **Privacy:**
  - Both exporters and the eraser were registered.
  - The owner's export listed their listing with 7 fields and their claim.
  - A visitor's reports were exported and then erased.
  - Erasing the owner kept their listing, reported it as retained with the message, and
    anonymized their approved claim, and the listing kept its Claimed badge.

`php -l` was clean on every PHP file, `node --check` on every script, and `npm run build`
compiled.

**Not verified:**
- A Branded email as rendered by real mail clients (Gmail, Outlook). The layout uses
  table-based, inline-styled HTML for that reason, but only a browser screenshot was checked.
- Real delivery (the standing mail gap).

## Phase 51 — Listing Page Extras, Owner Delete, Settings Import/Export, Field History, Redirects (done)

From the agreed roadmap (see "Planned roadmap" below). This completes Phases 45–51.

**Listing page extras** (`CD_Listing_Page`, new; per-type settings in the option
`cd_listing_page`, edited in a new **Listing pages** section of each type's Sorting & Layout
screen)
- **Photos:** either the main photo plus a grid of thumbnails (as before) or a **slider** of every
  photo, main photo first.
  - The slider reuses the Phase 45 carousel (arrows, dots, swipe), so no new script was needed.
  - Autoplay is set in seconds (0 = off). It pauses on hover or touch and never runs for visitors
    who ask for reduced motion.
  - **Captions** (the Media Library caption) can show under each photo in either style.
  - Clicking a photo still opens the lightbox.
- **Default image per type:** used on cards, in map pop-ups (`CD_Listing_Page::thumbnail_url()`,
  used by `CD_Listing_Card` and `CD_Search`), on the listing page and by `[cd_listing_image]`,
  for listings without a main photo of their own. It is deliberately left out of the listing's
  structured data, since it isn't a photo of that business.
- **Next / previous listing** links, by date added, within the same type. They can be switched on
  for the built-in listing page. On a custom detail page, `[cd_listing_next_prev]` or the Listing
  Data block can limit them to the same category.
- **Features list** (`[cd_listing_features]`, and "Features" in the Listing Data block): the
  listing's ticked checkbox fields (each with its Phase 50 icon, or a tick) and/or its tags,
  optionally limited to certain fields.
- **Show If** (`[cd_listing_if field="…" rule="…" value="…"]…[/cd_listing_if]`, and a new **CD:
  Show If** block that wraps other blocks): content shows only when a field meets a rule.
  - Rules: is checked, is not checked, is not empty, is empty, equals, contains.
  - Besides any field, two special names work: `badge` (the listing's badge slugs, e.g. "contains
    veteran-owned") and `image` (has a main photo).
  - It uses the same rule check as field-condition badges (`CD_Badges::rule_matches()`).
- **Photos** (`[cd_listing_gallery]`) is also a new Listing Data option, following the type's
  photo settings.
- The Shortcode Builder lists Photos, Next / Previous and Features. `[cd_listing_if]` wraps other
  content, which the builder doesn't generate, so it's typed by hand or added as the block.

**Owners can delete their own listings** (`CD_Listing_Editor`, and a new Settings → **Listing
Owners** section)
- **"Owners Can Delete Listings"** is off by default. Admins can always delete.
- When it's on, My Listings and the front-end edit form get a **Delete Listing** button.
  - It asks the owner to confirm. The message says when a paid subscription will be canceled.
  - It then cancels any live Stripe subscription first. If Stripe refuses, nothing is deleted and
    the owner sees why.
  - Then it moves the listing to the **trash**, so an admin can still restore it, and emails the
    admin (`listing_deleted`, with a link to the trash).
  - The owner lands back on My Listings with "Your listing was deleted."
- **Fix:** a canceled subscription used to set its listing back to Draft, which would have pulled
  a deleted listing out of the trash when Stripe's webhook confirmed the cancel. A trashed
  listing is now left alone (`CD_Subscriptions::apply_publish_state()`).

**Admin email when an owner edits a live listing** (`CD_Notifications::listing_edited()`)
- It lists what changed (Name, Description, and each changed field, from the field history below)
  with links to the listing and its edit screen.
- It uses the Phase 50 editable email `listing_edited`, which now also offers `[#details#]`.
- Two settings control it: **"Email Me When Owners Edit"** (on by default) under Listing Owners,
  and the existing "Admin notifications" switch.
- Admins' own edits never send it.

**Field history** (`CD_Field_History`, new)
- WordPress keeps revisions of titles and text, but a listing's address and custom fields live in
  its type's details table. So each save that changes them now records the old and new value, who
  made the change, and when. The record is kept in the listing's post meta `_cd_field_history`,
  last 25 saves.
- `CD_DB::save_details()` now passes the row as it was before to its `cd_details_saved` action,
  so every save path is covered: forms, admin screen, CSV import, Google import.
- A listing's very first save isn't counted as a change. An all-blank Weekly Hours isn't counted
  as a change from empty.
- The listing's edit screen has a **Field history** box (admins only) showing each save, newest
  first, with old → new values. **Restore** puts that save's earlier values back. The restore is
  itself recorded, so it can be undone the same way.

**Settings, categories and badges export/import** (`CD_Site_Setup`, new, on Listings → Import /
Export)
- It downloads a JSON file, for setting up the next city's site like this one. The same file
  imports back in.
- **What it carries is an allow-list, both ways.** A setting not on the list is never written out
  and never read back in, so a hand-edited file can't set anything else.
  - **Included:** the plugin's general settings, sort options, archive and listing-page layout,
    SEO templates, reviews switches, email wording and format, badges with their styles and
    rules, and categories and tags with their icons, colors and schema types.
  - **Never included:**
    - API keys, Stripe keys, reCAPTCHA and Facebook credentials, and the update token.
    - The service area, the brand color and email logo, and the admin email address.
    - The terms page and the Stripe test/live mode.
    - Images, which are attachments on the old site.
- **Settings never changed** export their registered defaults, so the file describes the whole
  setup, not just what was touched.
- **Badges** travel by slug, and the built-in Featured, New and Claimed by role. A sort option
  that sorts by a badge is written as that badge's slug and turned back into the new site's own
  badge on import. After a badge import, field-condition badges are re-applied to existing
  listings.
- **Categories and tags** are matched by slug: missing ones are added, existing ones updated,
  parents kept, and nothing is deleted. Types the site doesn't have are skipped and named in the
  result.

**Redirects when an address changes** (`CD_Redirects`, new)
- **A listing's own address:** nothing was needed. WordPress already remembers old slugs for
  every post type and redirects them.
- **A type's address** (its slug, e.g. `/businesses/` becoming `/local-businesses/`): WordPress
  has no memory of this, so every listing, category and tag address of the type broke.
  - Old slugs are now kept in `cd_old_type_slugs`. A request that would 404 under one is sent,
    with a 301, to the same path under the current slug, including `-category/` and `-tag/`
    pages and the query string.
  - Reusing an old slug takes it off the list.
  - Changing a slug also schedules one more rewrite flush on the next request. The flush in the
    save request itself still had the old archive rule registered, so the old archive address
    kept serving the listings instead of redirecting. This was a pre-existing issue.

`CD_VERSION` 0.46.0 → 0.47.0. No database table changes, so `CD_DB_VERSION` stays 23.

**Verified against the WordPress 6.8.3 (SQLite) test install, over HTTP and in headless
Chromium:**
- **Photos:**
  - The grid markup was unchanged from before.
  - With Slider, 5-second autoplay and captions, Harbor Pizza's page showed one slider of 3
    photos (main photo first), no separate main image, 3 dots and the caption "Front counter".
  - Next scrolled exactly one slide, and clicking a slide opened the lightbox.
  - There was no sideways scroll at phone width.
- **Default image:** for a listing without a photo, the card data, the search results
  (`CD_Search`) and the listing page all used the type's default image. Listings with their own
  photo kept it.
- **Next / previous:** the right neighbours by date. The global post was left as it was. The
  same-category option returned nothing for a listing alone in its category.
- **Features, Show If:**
  - Features showed Veteran Owned and two tags as links. Each option narrowed the list.
  - Show If gave the right result for checked, not checked, badge contains, image, city equals
    and phone empty.
  - The Show If block rendered its inner blocks only when the rule held.
  - In the real block editor, both the Show If block (with an inner paragraph) and the Features
    option inserted and serialized without errors, and the block showed its condition.
- **Owner flow**, as a logged-in Subscriber owner in the browser:
  - My Listings and the edit form showed Delete Listing.
  - Saving an edit to a live listing emailed the admin "Changed: Name, Phone".
  - Dismissing the confirm did nothing. Accepting it trashed the listing, emailed the admin with
    the trash link, and returned to My Listings with the notice.
  - With the setting off, the owner couldn't delete (no button, `can_delete()` false), and
    couldn't delete someone else's listing with it on. An admin always could.
  - Emails were captured by a test-only `pre_wp_mail` logger.
- **Field history:** the owner's save recorded the phone change. The edit screen's box showed it,
  and Restore put the old value back and added a new entry.
- **Redirects** (pretty permalinks, slug changed through the real type form, twice):
  - `/businesses/`, `/businesses/harbor-pizza/`, `/businesses-category/food/` and
    `/businesses-tag/wifi/` all got a 301 to the new slug. The old archive now redirects too.
  - Unknown paths still 404.
  - A listing whose own slug had also changed reached its new address in two hops (ours, then
    WordPress's).
  - Setting the slug back to `businesses` removed it from the list.
- **Settings file:**
  - It downloaded as JSON, with 22 site settings, and without the planted Maps key, Stripe key,
    city, brand color, email logo or default image.
  - Sort keys were written as `badge-ref:slug:veteran-owned` and `badge-ref:builtin:featured`.
    After deleting and recreating the Veteran Owned badge (a new ID), importing the file pointed
    the sort option at the new ID.
  - A crafted file couldn't set the Maps key, add an unknown option, or add categories to a type
    the site lacks (which was skipped and named).
  - Deleted categories and badges came back, with the badge's rule, and Alamo Diner got its
    Veteran Owned badge back.
  - A file that isn't an export was refused.

`php -l` was clean on every PHP file, `node --check` on the changed script, and `npm run build`
compiled (including the new Show If block).

**Not verified:**
- Canceling a real Stripe subscription on delete (no Stripe keys here). The cancel uses the
  existing `CD_Subscriptions::cancel()`, and a failure stops the delete.
- A settings import into a genuinely separate second site. The round trip was run on the same
  install, after deleting and changing things to stand in for a fresh one.
- Real delivery of the two new emails (the standing mail gap).

## Phase 52 — Paid Plans End on the Free Package, Not Offline (done)

Asked for by the owner on 2026-09-27, after Phase 51: "an unpaid listing should stay published on
free." The free default package (Standard, Phase 39) is the lowest a listing can drop to. A
listing leaves the directory only when it's deleted.

**Before:**
- Cancelling a paid plan, a failed payment, or Stripe giving up all **unpublished** the listing
  (Draft).
- The only exception was an upgrade from free that was still waiting on its first payment.

**Now** (`CD_Subscriptions::downgrade_to_free()`):
- **A paid plan that ends moves the listing to the free package, still published.**
  - It loses the paid package's extras (its badges, Featured) and keeps everything else,
    including badges it earned another way (Claimed, admin-set, field conditions).
  - The owner gets an email, `plan_ended`, editable on Listings → Emails, with a new
    `[#package#]` tag.
- **"Cancel Subscription" is now "Switch to Free Plan", and it waits for the end of the period.**
  - It sets Stripe's `cancel_at_period_end`, so the owner keeps what they paid for.
  - My Listings says "Your paid plan ends on …, then this listing moves to the free Standard plan
    and stays listed", with a **Keep My Plan** button that takes it back (new
    `/resume-subscription` route).
  - At the end of the period, Stripe's `customer.subscription.deleted` webhook does the move.
  - The plan's end date is kept in a new `cancel_at` column on `wp_cd_subscriptions`
    (`ensure_subscription_cancel_at_column()`, `CD_DB_VERSION` 23 → 24).
- **A failed payment no longer unpublishes.** The listing stays up while Stripe retries. Its paid
  extras pause, as before. If the retries fail, the listing drops to free. Stripe then either
  cancels the subscription, or marks it `unpaid` (a Stripe account setting). For `unpaid`, the
  plugin also cancels the subscription so no more invoices go out.
- **A new listing whose first payment never went through**, which was never published, now moves
  to the free package and goes through the normal review (pending, or live when review is off),
  like a free submission. No "plan ended" email is sent, since nothing was paid.
  "Switch to Free Plan" at that stage ends it right away.
- **Deleting a paid listing** (Phase 51) still cancels immediately (`CD_Subscriptions::cancel_now()`)
  and doesn't send the "moved to free" email. A late Stripe webhook leaves a deleted listing in
  the trash. No refunds are issued, as before.
- **A type with no active free package** keeps the old rule: an ended plan unpublishes the
  listing.
- **Where the listing goes:** the site's default free package when the listing's type offers it
  and it's active, otherwise the type's first active free package
  (`CD_Subscriptions::free_package_for()`). It's always a free one, never a cheaper paid one.
- **Fix, found along the way:** newer Stripe API versions moved `current_period_end` from the
  subscription onto its items. The plugin read only the old place, so "Next billing date" would
  never show on a Stripe account created recently. Both places are read now
  (`CD_Subscriptions::period_end()`).

`CD_VERSION` 0.47.0 → 0.48.0.

**Verified against the WordPress 6.8.3 (SQLite) test install.** No real Stripe keys exist here,
so a test-only plugin answered the plugin's calls to Stripe's API. Webhooks were sent over HTTP
with a real Stripe-style signature against a test webhook secret, so the plugin's own signature
check ran.
- **Upgrade:** the database upgrade added `cancel_at`.
- **Switch to Free Plan**, in headless Chromium as the owner:
  - The confirm explained the change.
  - Stripe was asked for `cancel_at_period_end=true`, and the card showed "Your paid plan ends on
    October 17, 2026 … moves to the free Standard plan and stays listed".
  - Keep My Plan sent `false` and restored the normal card.
- **End of the period:** a signed `customer.subscription.deleted` webhook moved the listing to
  Standard, cleared its Stripe fields, kept it published, removed the paid Featured badge (kept
  Claimed) and emailed the owner.
- **Late payment:** `past_due` kept the listing published on its paid package.
- **Stripe gave up:** `unpaid` moved it to free and canceled the subscription at Stripe.
- **First payment never made:** `incomplete_expired` on a never-paid draft moved it to free and
  into review. There was no owner email, and the admin got "awaiting review".
- **No free package:** with Standard inactive, an ended plan unpublished the listing.
- **Deleting a paid listing:** with Stripe refusing, a 400 with the reason and nothing deleted.
  With Stripe accepting, an immediate cancel, the trash, and only the admin's "deleted" email.
  A late webhook for it did nothing.

`php -l` was clean and `node --check` passed on the changed script.

**Not verified:** all of this against real Stripe. In particular:
- Stripe's real `cancel_at_period_end` and end-of-period webhook timing.
- What the real Stripe API version returns.
- The retry schedule set in the Stripe Dashboard.

That's the standing Stripe gap, now including these flows.

## Phase 53 — Switching Between Paid Packages: Upgrades Now, Downgrades at Renewal (done)

Asked for by the owner on 2026-09-27: all three fixes to paid-to-paid plan changes. The owner's
rule is that an upgrade or downgrade is an increase or decrease in package price. Packages
billed at different intervals are compared by their price over a year
(`CD_Packages::yearly_cents()`), so a $360/year package is an upgrade from $25/month ($300 a
year).

**1. The price preview works on new Stripe accounts** (`CD_Stripe::preview_upcoming_invoice()`)
- Stripe replaced "retrieve upcoming invoice" with "create preview invoice" (API version
  2025-03-31), and the plugin doesn't pin an API version. So on a recently created account the
  preview would have failed, and the Confirm button would never have appeared.
- The new request is used first. The old one is tried only if the new one fails, so older
  accounts keep working.

**2. An upgrade only takes effect once it's paid**
- The price change is sent with `payment_behavior=pending_if_incomplete`. If the extra charge
  fails, Stripe keeps the subscription on its old price. The listing stays on its current paid
  plan, and the owner sees "The payment for the upgrade didn't go through, so your plan hasn't
  changed." It no longer gets the higher package unpaid and then, under Phase 52, falls all the
  way to free.
- If the bank wants the owner to confirm the charge (3D Secure), the browser is handed what it
  needs to show that step. The plan changes once it's paid.
- **The package now follows the price Stripe is actually billing.** Every subscription webhook
  maps the subscription's price back to its package (`CD_Packages::get_by_price_id()`). So an
  upgrade confirmed later, or a downgrade that starts at renewal, lands on the right package
  without any extra wiring. A price the site doesn't recognize, e.g. one replaced after a
  package's price was edited, leaves the package as it was.

**3. A downgrade waits for the end of the paid period**
- **The move:**
  - Moving to a cheaper paid package creates a Stripe subscription schedule. Its first phase is
    the current period at the current price; its second is the new price. There's no proration,
    so no credit to explain. At renewal Stripe moves the price, and the webhook moves the
    package.
  - The waiting change is kept in two new columns, `scheduled_package_id` and
    `stripe_schedule_id` (`CD_DB::ensure_subscription_columns()`, `CD_DB_VERSION` 24 → 25).
- **My Listings:**
  - It says "Moving to Basic ($10.00 / month) on October 17, 2026 … keeps its current plan"
    with a **Keep Premium** button, which releases the schedule (new `/keep-plan` route).
  - The Change plan list is grouped into "Upgrade (starts today)" and "Downgrade (starts
    October 17, 2026)". The preview says either what's charged today, or "No charge today …
    changes on [date]".
- Upgrades stay immediate, charging the difference for the rest of the period.
- **Rules:**
  - A new choice, "Switch to Free Plan", or deleting the listing replaces a waiting downgrade.
    The schedule is released first.
  - A plan can't be changed while a payment is overdue ("update your payment method first") or
    while it's set to switch to free ("Keep My Plan" first).
  - Only paid packages the listing's type offers are listed.

`CD_VERSION` 0.48.0 → 0.49.0.

**Verified against the WordPress 6.8.3 (SQLite) test install.** A test-only plugin answered
Stripe's API, and webhooks were sent with real signatures. Test packages: Premium ($25/month),
Basic ($10/month) and Pro Yearly ($360/year).
- **Upgrade:** the database upgrade added both columns.
- **In headless Chromium as the owner, on Premium:**
  - The list offered Pro Yearly under "Upgrade (starts today)" and Basic under "Downgrade (starts
    October 17, 2026)".
  - **Choosing Basic:** "No charge today …". Confirming created the schedule, with two phases,
    the current price then `price_basic`, `iterations=1`, `end_behavior=release` and no
    proration. The card showed the "Moving to Basic" notice and Keep Premium.
  - **Keep Premium:** released the schedule and restored the list.
  - **Choosing Pro Yearly:** the new preview request ran and showed "$12.40 will be charged
    today …". Confirming sent `pending_if_incomplete` and moved the listing to Pro Yearly.
- **Declined upgrade:** the owner saw the message and the package was unchanged.
- **3D Secure:** the route returned `requires_action` with the client secret and publishable key,
  and the package was unchanged.
- **Old accounts:** with the new preview request failing, the old one gave the amount.
- **At renewal:** a signed `customer.subscription.updated` carrying `price_basic` moved the
  listing to Basic, cleared the schedule and stored the next billing date.
- **Rules:**
  - Switch to Free with a downgrade waiting released the schedule, then set
    `cancel_at_period_end`.
  - Deleting released the schedule, then canceled.
  - Overdue, free-package, same-package and switching-to-free changes were refused with their
    messages.

`php -l` was clean and `node --check` passed on the changed script.

**Not verified:** all of this against real Stripe. In particular:
- The real shape of subscription schedule phases.
- Stripe.js's 3D Secure step (the page can't load Stripe.js here).
- Whether `pending_if_incomplete` behaves the same on every API version.

That's the standing Stripe gap.

## Phase 54 — Bottom Menu on Every Screen Size, With a Spacer That Always Fits (theme 1.1.0, done)

Asked for by the owner on 2026-09-27, with a screenshot of their live GeoDirectory site: a
bottom menu on every device, including desktop. On those sites the owner had to add spacers by
hand so the end of a page wasn't hidden behind the menu. This is a theme-only change. The plugin
doesn't depend on the theme and needed nothing: its photo lightbox already sits above
everything, and its sticky map pins to the top.

**Before (theme 1.0.x):**
- The Primary menu became a bottom bar on phones only (600px and narrower).
- It reserved a fixed 56px of space. That was too little if the labels grew, on iPhones with a
  home bar, or once icons were added.

**Now** (`inc/bottom-nav.php`, `js/bottom-nav.js`, the "bottom, app-style navigation" part of
`style.css`)
- **Customizer → City Directory Branding → Bottom Menu:** on every screen size (the default),
  phones only (the old behavior), or off (the normal top menu). It's stored as the theme mod
  `cd_bottom_nav`, and body classes `cd-bottom-nav-all` / `cd-bottom-nav-phones` switch the
  styles.
- **A spacer that always fits:**
  - A small script measures the bar's real height into the CSS variable
    `--cd-bottom-nav-height`, and re-measures when it changes size (a ResizeObserver, plus
    resize and load).
  - The page reserves exactly that much space at the bottom, with a 64px guess plus the iPhone
    home-bar area until the script runs.
  - `scroll-padding-bottom` uses it too, so jumping to an anchor or tabbing to a field never
    lands behind the bar.
  - When the bar isn't fixed ("phones only" on a wide screen), the variable is 0.
- **iPhone home bar:** the bar pads itself with `env(safe-area-inset-bottom)`, and the viewport
  meta now has `viewport-fit=cover` so that value is real.
- **Icons, chosen from a grid** (`inc/menu-icon-picker.php`, `js/menu-icon-picker.js`,
  `css/menu-icon-picker.css`). The owner asked to see icons wherever one can be chosen, not type
  names.
  - Every menu item has an **Icon** row (preview, **Choose icon**, **Remove icon**) in both menu
    editors, Appearance → Menus and Customizer → Menus.
  - **Choose icon** opens one shared, searchable grid of every Dashicon this WordPress ships (349
    here), read from core's `dashicons.css` so new icons appear by themselves. It highlights the
    item's current icon, and Enter in the search picks the first match.
  - The choice is written into the item's own CSS Classes box (e.g. `dashicons-list-view`), which
    both editors save natively and which the bar turns into the icon above the label. That box can
    stay hidden under Screen Options, and typing a class there by hand still works and keeps the
    preview in step.
  - Dashicons is loaded for visitors when the bar is on. Items without an icon line up with the
    ones that have one.
  - The theme has its own copy of the picker rather than using the plugin's, because the theme
    must work without the plugin. The plugin already shows its picker everywhere it takes an icon:
    directory types, categories, badges and custom fields.
- **Layout:**
  - On wide screens the items sit in a centered row (up to 140px each), not spread across the
    whole screen.
  - Labels that don't fit end in "…".
  - The current page's item is highlighted in the brand color.
- **Sub-menu pop-ups** (like the owner's Menu / Listings / Add):
  - A top-level item with sub-items opens them in a pop-up **above the bar, centered on the
    whole screen**, as the owner asked. It isn't centered over its button. It is never wider than
    the screen (8px margins) and never taller than the space above the bar: a long list scrolls
    inside the pop-up rather than running off the top.
  - A small arrow marks items that open a pop-up (up when closed, down when open).
  - Tapping the item again, tapping anywhere else, pressing Escape or opening another item closes
    it. Escape returns keyboard focus to the item, and opening one from the keyboard moves focus
    into the pop-up.
  - The item itself only opens and closes the pop-up, so it should be a Custom Link with "#" as
    its URL. Deeper levels show indented inside the same pop-up.
  - The theme's stock Underscores menu script used to cancel taps on items with sub-menus (for
    its own touch dropdowns). It now stands aside while the bottom bar is showing
    (`js/navigation.js`); without that, the pop-ups wouldn't open on touch screens.
  - "Phones only" mode on a wide screen keeps the normal top menu and its hover dropdowns.

**Verified against the WordPress 6.8.3 (SQLite) test install, in headless Chromium:**
- **Test menu:** Home, Listings, Map and Add with Dashicons classes, plus My Listings without
  one.
- **"Every screen size", desktop (1280px) and phone (390px):**
  - On a listing page (slider, next/previous at the bottom), My Listings and the home page, the
    bar was fixed.
  - The measured variable (55px) matched its height and the body's bottom padding.
  - Scrolled to the very end, the footer ended exactly where the bar began, and nothing scrolled
    sideways.
  - Screenshots checked, including the no-icon item lining up after a fix.
- **Taller bar:** injecting larger text grew the bar to 79px. The variable followed and the
  footer still ended at the bar's top edge.
- **"Phones only":** desktop had the normal top menu with no padding and the variable at 0px;
  the phone had the bar.
- **"Off":** no bar and no padding on either.
- **Bad values:** an unknown saved value fell back to "every screen size", as did no value.
- **Lightbox:** a listing photo's lightbox covered the bar.
- **Pop-ups**, with a test menu mirroring the owner's (Menu with 7 sub-items, Listings with 5,
  Add with 2, one with a deliberately long name), on 1280×800 desktop, 390×844 and 320×568
  phones (real touch taps), and a 390×360 short screen:
  - Every pop-up opened above the bar (9px gap) and was exactly centered on the screen (0px off).
  - Each stayed fully on screen, with every item clickable (checked by what's actually under the
    pointer).
  - On phones the long-named Add pop-up filled the width with 8px margins and wrapped the name.
  - On the short screen the 7-item Menu scrolled inside the pop-up.
  - Only one was open at a time, the item's `aria-expanded` followed, and the same item, a tap
    elsewhere and Escape all closed it.
  - On desktop, Enter on Listings opened it with focus on its first item, Escape closed it with
    focus back on Listings, and a sub-item click went to its page.
  - "Phones only" on desktop showed the normal hover dropdown and no pop-up.
  - Screenshots checked.
- **Icon picker**, as admin:
  - **Appearance → Menus**, with the CSS Classes box hidden:
    - Listings' row showed "List View" with its icon. The grid had 349 icons with List View
      highlighted, and searching "calendar" left 2.
    - Picking Calendar Alt updated the row and the hidden box, and saved. The site's bar then
      showed the calendar icon.
    - Remove icon on Add cleared it and saved an empty class list.
  - **Customizer → Menus:** the row appeared on the Add item, searching "plus alt" and pressing
    Enter picked it, and Publish saved `dashicons-plus-alt` on the item.
  - The icon's link was renamed "Remove icon" after a screenshot showed it next to WordPress's own
    red "Remove" (which deletes the menu item) in the narrow Customizer.

`php -l` was clean and `node --check` passed.

**Not verified:**
- A real iPhone's home-bar area (the headless browser reports it as 0).
- The theme under a real mobile browser's collapsing address bar.

## Phase 55 — Font Awesome Icons Alongside Dashicons (plugin 0.50.0, theme 1.1.0, done)

Asked for by the owner on 2026-09-27. Until now every icon (categories, badges, custom fields, the
theme's bottom menu) was a Dashicon: about 350 icons made for the WordPress admin, which WordPress
no longer adds to. GeoDirectory uses Font Awesome.

**What's new**
- **Font Awesome Free 7.3.1** (1,992 icons in Solid, Outline and Brands) is bundled, alongside
  Dashicons, which all keep working.
  - Plugin copy: `assets/vendor/font-awesome`. Theme copy: `fonts/font-awesome`.
  - Each holds `css/all.min.css`, the `.woff2` fonts, `LICENSE.txt` and `icons.json`, a compact
    list of the free icons made from the package's `metadata/icon-families.json` for the pickers.
  - Licences: icons CC BY 4.0, fonts SIL OFL 1.1, code MIT, all GPL-compatible.
- **Every icon picker offers both sets:** category, badge and custom field icons in the plugin,
  and menu items in the theme.
  - The picker has search (Font Awesome's own search words too, so "coffee" finds the mugs),
    filters (All / WordPress / Solid / Outline / Brands), and the current icon shown first.
  - The grid is built the first time a picker opens. Font Awesome's list is fetched once as JSON
    and cached by the browser, so a screen with a picker on every custom field stays quick. It
    shows 300 at a time, and search reaches the rest.
- **A directory type's own icon stays WordPress-only.** It's the icon in the WordPress admin
  sidebar, which can't show Font Awesome. That picker says so and only offers Dashicons, all of
  them.
- **One helper decides and draws** (`CD_Icons`):
  - An icon is stored as its classes: `dashicons-store`, or `fa-solid fa-mug-hot` (also
    `fa-regular`, `fa-brands`).
  - `CD_Icons::sanitize()` accepts only those two shapes, and replaces the Dashicons-only checks
    in categories, badges, custom fields and the settings import.
  - `CD_Icons::html()` draws either kind: cards, the Categories block, badges (and the badge
    editor's live preview), field icons and the features list.
- **Loaded once, and only when used:**
  - Both the plugin and the theme register Font Awesome under the same handle,
    `cd-font-awesome`. The plugin registers first, and WordPress keeps the first registration,
    so a page never loads two copies. The theme's copy is used only when the plugin isn't active.
  - The plugin loads it on visitor pages only when a category, badge or field actually uses a
    Font Awesome icon (`CD_Icons::fa_in_use()`, cached until one of them changes). The theme
    loads it only when its menu uses one.
  - Browsers then download only the font file for the styles a page shows.
- **Theme menu:** a menu item's CSS Classes can hold `fa-solid fa-bars` just like
  `dashicons-list-view`. The bar draws it above the label, and the icon classes are kept off the
  `<li>`. Choosing a new icon replaces whichever kind was there before.

**Verified against the WordPress 6.8.3 (SQLite) test install, in headless Chromium:**
- **Category picker** (Food):
  - The filters appeared, and it showed the first 300 with the note and the current icon first.
  - "coffee" found `fa-brands fa-java`, `fa-solid fa-mug-hot`, `fa-solid fa-mug-saucer` and
    `dashicons-coffee`. Brands + "facebook" found the Facebook icons.
  - Picking the hot mug previewed in the Font Awesome font and saved.
  - On the site, cards showed `<i class="cd-fa fa-solid fa-mug-hot">`, and Font Awesome's
    stylesheet loaded once. Before any Font Awesome icon was used, it didn't load at all.
- **Type picker:** no filters, WordPress icons only, and none from Font Awesome.
- **Badges and fields:** a Font Awesome flag on the Veteran Owned badge and a medal on the
  Veteran Owned field both drew on the listing page and card (screenshots checked). Only
  `fa-solid-900.woff2` was downloaded.
- **Bad values rejected:** a value with an injected attribute, and an unsupported style
  (`fa-duotone`).
- **Theme menu, with the plugin active:**
  - The picker had the same filters.
  - Menu → Solid "bars" saved `fa-solid fa-bars`. Listings went to `fa-solid fa-store`, then back
    to `dashicons-list-view`, with the Font Awesome classes removed.
  - The site's bar drew the Font Awesome bars next to two Dashicons, loading only the plugin's
    copy of Font Awesome (one stylesheet, one font). No icon classes landed on the `<li>`s.
- **Theme menu, with the plugin deactivated:** the same, loading the theme's own copy.
- **Regression:** the bottom-menu pop-up tests (12 checks) and the Android profiles still passed.

`php -l` was clean and `node --check` passed.

**Not verified:** nothing specific to this phase beyond the standing gaps (a real phone). The
admin sidebar can't show Font Awesome, which is why type icons stay WordPress-only.

## Phase 56 — The Featured Listing Block: One Image, Everyone Gets a Turn (plugin 0.51.0, done)

Asked for by the owner on 2026-09-27. It replaces the Featured Spotlight, which was a grid,
list or carousel of ordinary cards (6 by default), reshuffled on a schedule. The owner wanted
what their GeoDirectory home page shows: one large featured photo with the listing's name under
it.

**What it is now**
- **Name:** the **Featured Listing** block, `[cd_featured_listing]` (`[cd_featured_spotlight]`
  still works), plus the "City Directory: Featured Listing" Divi module and the Shortcode
  Builder's "Featured Listing".
  - The block keeps its internal name `city-directory/featured-spotlight`, so a block already
    placed on a page carries on working; only what it shows changed.
  - Its old grid, card and carousel settings are simply ignored now.
- **One listing at a time:**
  - It shows the listing's own **featured image**, the one owners upload, which the forms already
    require to be landscape and at least 1200×675 (1920×1080 recommended). The image links to
    the listing, with the **title under it**, also linked.
  - Every image is cropped from its center to the chosen shape (16:9 by default), so the block
    always looks the same, even for images that skipped the upload checks (added in wp-admin or
    imported from Google Places).
- **Who takes turns:**
  - Published listings of the ticked **types** (all when none are ticked), holding any ticked
    **badge** (Featured when none are ticked).
  - They can be narrowed by **categories chosen per type** ("Food (Businesses)", "Music
    (Events)"). A type with none of its categories ticked includes all of them.
  - Listings without their own featured image are left out, because the type's default image
    would look like a placeholder at this size.
- **The rotation** (`CD_Listing_Display::featured_pick()`):
  - It changes every 5, 10, 15 or 30 minutes; 1, 2, 3, 6 or 12 hours; daily at a set time; or
    weekly on a set day and time. All are counted on the site's own clock and timezone, e.g.
    10 minutes means on the :00, :10, :20…
  - Each cycle shows **every** qualifying listing exactly once before any repeats. Each new cycle
    is a **new random order**, including which listing starts, and never opens with the listing
    that closed the previous one. Two listings simply alternate.
  - The order comes from a repeatable shuffle of the cycle's number, so **every visitor sees the
    same listing at the same time**.
  - **It never changes while someone is on the page.** The carousel and autoplay are gone from
    this block, as the owner saw no use for them.
- **Page caching** (the owner will use it):
  - A cached page would keep showing whichever listing was current when it was cached. So the
    block records the time slot it was built in (`data-cd-slot`), and a tiny script
    (`city-directory-featured.js`) compares it with the current slot when the page opens.
  - The same slot (always the case without a cache) means **no request at all**. An old cached
    copy means one request to `/city-directory/v1/featured`, which returns the current listing,
    swapped in once.
  - That answer carries the slot in its address and may itself be cached until the slot ends (at
    most 10 minutes), so it's also cache-friendly.
  - Without JavaScript, and for search engines, the page still has a real image and link.
- **Settings:**
  - Content: types, categories per type, badges, how often it changes, and the time and day for
    daily and weekly.
  - Image: shape, maximum width, rounded corners, border, shadow, and badges on the image (e.g.
    "Featured", in the badge's own card corner).
  - Title: size and alignment.
  - The same settings list drives the block, the Divi module and the Shortcode Builder.
- **Recently Viewed** used to borrow the Spotlight's grid and card settings. It now has the
  Listings display's own, unchanged in what it shows.
- Removed: `templates/content-featured-spotlight.php`, `CD_Search::featured_spotlight_ids()` and
  `badge_rand_seed()`, and the old `reshuffle_seed()`.

**Verified against the WordPress 6.8.3 (SQLite) test install:**
- **Rotation**, with 8 featured listings with photos and 1 without:
  - The pool was the 8, and the listing without a photo was left out.
  - Over 6 cycles of 10-minute slots, every complete cycle showed all 8 exactly once, with 0
    back-to-back repeats and 5 different orders out of 5.
  - The same moment gave the same answer, and a whole slot stayed on one listing.
- **Filters:** Food only gave exactly the Food listings, Events only gave none (no featured
  events with photos), and the Veteran Owned badge gave its one listing.
- **Timing, in America/Chicago:**
  - Daily 06:00 changed between 05:59:59 and 06:00:00, not again until the next 06:00.
  - Weekly Monday 06:00 changed exactly then, not Sunday or Tuesday.
  - 10 minutes changed between 14:09:59 and 14:10:00.
- **Old settings:** saved values (`post_type`, `hourly`, `count`, `layout`) still worked.
- **In headless Chromium:**
  - **Layout and links:** the block and a customized shortcode (Food, 700px, centered large
    title, medium shadow) rendered at 16:9 with the Featured badge, the title below, and both the
    image and the title linking to the listing. Clicking the image opened it. Screenshots were
    checked at desktop and phone sizes.
  - **Fresh page:** 0 requests.
  - **Stale copy:** a page rewritten to claim an old slot made exactly 1 request, only for that
    block. It swapped in the listing the server reports as current, and made no further requests
    while the page stayed open.
  - **The route:** its `Cache-Control` was set to the seconds left in the slot.
  - **Editor:** the block is titled "CD: Featured Listing". The settings tab has types, typed
    categories, badges and Change every, with no grid or carousel settings left. The styles tab
    has Image and Title, and the preview shows the image.
  - **Shortcode Builder:** it lists Featured Listing with the new fields.
  - **Recently Viewed:** it still returned a 3-card grid.

`php -l` was clean, `node --check` passed, and `npm run build` compiled.

**Housekeeping after release:** the plugin's `package.json`/`package-lock.json` still said 0.5.0
(from Phase 5); they now match `CD_VERSION` (0.52.0), and CLAUDE.md says to keep them matched.
Only the build tool reads that number, so WordPress updates were never affected. Phase 25.1's
heading now says GitHub "Account" rather than "Organization", matching its own correction note.

**Not verified:**
- The Divi module in a real Divi.
- A real page cache: the stale copy was simulated by rewriting the page in the browser, and a
  host's cache of the `/featured` response wasn't seen.

## Phase 57 — Shortcode Builder in Both Editors, and a Divi Listing Field Module (plugin 0.52.0, done)

Asked for by the owner on 2026-09-28, to close the "classic-editor button is effectively dormant"
gap. Most of the owner's city sites will be plain WordPress (block editor); one current client
uses Divi.

**The problem.** The Shortcode Builder's "City Directory Shortcode" button sat beside "Add Media",
which WordPress only draws inside a classic editor (`wp_editor()`). Pages and posts here use the
block editor, so the button never appeared. The pop-up's hidden markup and script still loaded on
every post edit screen anyway. In Divi, the listing-page shortcodes (address, hours, one field…)
had no module, so building a listing page there meant copying each shortcode from the admin page
and pasting it into a Text module.

**What changed**
- **Block editor:** a **"City Directory Shortcode"** item in the editor's ⋮ (Options) menu, under
  Plugins. It opens the same pop-up and inserts the result as a **Shortcode block** at the
  cursor. It is plain JS against the `wp.*` globals
  (`assets/js/city-directory-shortcode-builder-editor.js`), so it needs no build step. It uses
  `wp.editor.PluginMoreMenuItem`, falling back to `wp.editPost`'s for WordPress before 6.6.
  Only post edit screens get it; the site and widget editors don't.
- **Classic editor:** the button works as before, but the pop-up and its files now load only
  when a classic editor actually drew the button (or the block editor asked for it), on any admin
  screen, not just post edit screens. A screen with no editor carries nothing. A front-end
  `wp_editor()` gets no button, since no pop-up is printed there.
- **The pop-up:** a close (×) button, Escape closes it, it focuses the shortcode picker when it
  opens and returns focus to whatever opened it when it closes.
- **The admin page:** "Copy to Clipboard" now says **"Copied!"** (or that copying failed, in
  red) for a couple of seconds. The page's help text points to the two in-editor ways in.
- **Divi: "City Directory: Listing Field" module** (`CD_Divi_Listing_Field`), the Divi version of
  the block editor's Listing Data block, for building a listing page in Divi's Theme Builder:
  - A **Show** select with all 21 pieces of listing data (title, address, hours, reviews, one
    field, all fields, photos, next/previous, features…).
  - Only the setting that belongs to the chosen piece appears: image size, the field, keys to
    leave out, linked type, same category only, which features.
  - Divi can't change one select's options when another changes, so **Field** lists every type's
    fields in one list, as "Phone (Businesses)"; a field several types share appears once.
  - On a page that isn't a listing (such as the Theme Builder template itself), visitors see
    nothing, and the builder shows a dashed placeholder naming the piece, instead of an empty
    box.
- **One renderer:** the Listing Data block's logic moved into `CD_Dynamic_Tags::render_tag()` and
  `tag_choices()`, which the block's `render.php` and the Divi module both call, so they can't
  drift apart. `CD_Divi::is_builder()` tells the builder's own previews from a visitor's page.

**Verified against the WordPress 6.8.3 (SQLite) test install:**
- **The block is unchanged:** the old and new `render.php` gave byte-identical output for 30
  cases — every piece of data plus each setting (image size, one field, excluded keys, linked
  type, same category, features source and keys), an unknown piece, and a field key containing
  quotes — on a sample listing with an address, phone and website.
- **Divi module, with a stand-in for Divi's `ET_Builder_Module`:**
  - `et_builder_ready` registered it with the other 11 modules.
  - Its fields: Show has 21 choices defaulting to Title; each other setting shows only for its
    own choice; Field listed the five Business fields as "Phone (Businesses)" and so on.
  - Its output matched `render_tag()` for 7 settings combinations (title, address, one field,
    all fields minus two, image size, next/previous in the same category, features from tags).
  - On a non-listing page it rendered nothing for a visitor and the placeholder with the builder
    on; on a listing with the builder on, it rendered the real address.
- **In headless Chromium:**
  - **Dashboard:** no pop-up markup and no builder script.
  - **Classic editor** (Pages switched to it by a test-only must-use plugin): one button, one
    pop-up. The button opened it with the shortcode picker focused; Escape closed it and put
    focus back on the button; the × closed it. Featured Image at Medium inserted
    `[cd_listing_image size="medium"]` into the editor.
  - **Block editor** (Posts): no classic button, one pop-up, and "City Directory Shortcode" under
    Plugins in the ⋮ menu. Escape closed the pop-up. One Custom Field → Businesses → Phone
    inserted a `core/shortcode` block containing `[cd_listing_field key="phone"]`.
  - **Admin page:** no pop-up markup. Copying `[cd_listing_address]` put it on the clipboard and
    showed "Copied!", which cleared after about 2.5 seconds. No page errors on any screen.
  - Screenshots of the classic pop-up, the ⋮ menu and the copied message were checked.

`php -l` was clean, `node --check` passed, and `npm run build` compiled.

**Housekeeping after release:** the plugin's `package.json`/`package-lock.json` still said 0.5.0
(from Phase 5); they now match `CD_VERSION` (0.52.0), and CLAUDE.md says to keep them matched.
Only the build tool reads that number, so WordPress updates were never affected. Phase 25.1's
heading now says GitHub "Account" rather than "Organization", matching its own correction note.

**Not verified:**
- The Divi module in a real Divi: its settings panel, the fields that show for only one choice,
  the Visual Builder placeholder, and output inside a real Theme Builder listing template.
- Whether Divi's own text editor or the block editor's Classic block shows the classic button.
  Neither was tried; the ⋮ menu item covers the block editor either way.
- Tab doesn't stay trapped inside the pop-up (it has `aria-modal`, but focus can Tab out).

## Phase 58 — Three Fixes Found Moving jchctx.org (plugin 0.53.0, done)

The three plugin gaps found on 2026-10-14 when the first real site (jchctx.org, built with Divi) was
moved onto the City Directory. Record of that move: the `waws-hub` repo's `docs/jchctx-city-directory-move.md`.

- **Scripts and styles on a detail page built from a Page.** `CD_Assets::should_load()` only looked for
  the older shortcodes, so a Page made only of per-listing tags (`[cd_listing_map]`,
  `[cd_listing_gallery]`…) loaded nothing: no map, stacked photos, no styling. A new
  `has_listing_tag()` check treats any `[cd_listing_*` tag, or any Divi module tag (`[cd_divi_*`), as
  a reason to load. The hidden `[cd_tags]` workaround on the live site can be removed.
- **A card with no address no longer shows a comma.** The two places that build a card's address line
  (`CD_Search::hydrate_row()` and `CD_Listing_Card::item_from_post()`) now join the non-empty street
  and city with ", ", so a blank street shows just the city and no address at all shows nothing.
  `show_address="no"` on the live site can be undone.
- **New `[cd_archive_title]` tag** (also in the Shortcode Builder as "Archive: Title"): the category or
  tag name on a category/tag archive, otherwise the type's plural name ("Places", "Stories"). It reads
  the archive being viewed through `CD_Listing_Display::page_context()`, which already survives the
  swap to an assigned archive Page, so one shared archive Page can title itself for every type.

**Verified:** `php -l` on all five changed files; the tag-detection pattern and the address join were
run on sample inputs in plain PHP (matches `[cd_listing_map]` and `[cd_divi_listing_gallery x]`, not
`[cd_listings]`; address cases: blank/blank, city only, street only, both). **Not verified:** none of it
has run inside WordPress, in a browser, or on jchctx.org; the dev environment was not started.

## Phase 59 — Click-to-Enlarge Photos on Page-Built Detail Pages (plugin 0.53.1, done)

Found on jchctx.org on 2026-10-15, right after 0.53.0 went live there. On a detail page built from an
assigned Page, the photo slider's arrows worked (checked in headless Chromium: one click moved the
slider exactly one photo), but clicking a photo left the site for the raw image file instead of opening
the enlarged view. Cause: `cd-gallery` (the click-to-enlarge script) loaded only when `is_singular()` was
true for a listing, and once a Page replaces the listing it is not. Fix: it now also loads when the page
holds any per-listing tag or Divi module (`has_listing_tag()`, from Phase 58).

**Verified:** `php -l`; the before-state was reproduced on the live site (arrows move, a photo click
changes the address and opens no viewer). **Not verified:** the fix itself has not run in WordPress or
on jchctx.org; check by clicking a photo on a multi-photo detail page (for example
`/places/brackenridge-cemetery/`) after updating. Idea noted, not built: a "preview with a sample
listing" for template Pages (GeoDirectory showed placeholder items on its template pages).

## Phase 60 — The Photo Viewer No Longer Covers the Page (plugin 0.53.2, done)

A regression found minutes after 0.53.1 went live on jchctx.org (2026-10-15). 0.53.1 made the click-to-enlarge
script load on Page-built detail pages. The script creates its viewer with the `hidden` attribute, but the
plugin's own `.cd-gallery-lightbox { display: flex }` overrode it, so on any theme that does not add its
own `[hidden]` rule at a later point in the page, a dark overlay with × and arrow buttons covered every
page with a gallery and blocked clicks. The bug was in the plugin before; it had only gone unnoticed
because the script rarely ran. Fix: `display: flex` now applies only to `.cd-gallery-lightbox:not([hidden])`,
so the viewer is hidden until opened on every theme. The companion theme's own `[hidden]` rule probably
hid it already, by load order; that was never tested on a real site.

**Verified:** in headless Chromium on a stand-in page with the plugin's real CSS and script. The 0.53.1
CSS reproduced the bug (overlay `display: flex` and on top at page load); the 0.53.2 CSS hides it at load, opens it with
the photo showing on a click, and hides it again on Esc. **Not verified:** on jchctx.org or any WordPress
site after the update; the prev/next buttons were not clicked in the stand-in test. Lesson: check a
fresh page load, not only the clicked state, after a change that loads new script or styles.

## Phase 61 — The Standard Pages Build Themselves (plugin 0.54.0, done)

First item of the GeoDirectory parity checklist (`docs/geodirectory-parity.md`), asked for by David on
2026-10-15: the plugin creates its standard pages itself, **with no button**, the way GeoDirectory's
installer does, and never deletes pages. Plan and the reasoning: `docs/standard-pages-plan.md`.

**Before:** the plugin created no pages. It found Add Listing, Log In and My Listings by looking for a
published page holding the shortcode, and failed quietly when there was none ("Edit listing" links
went to the home page; the My Listings link did not show).

**Now** (`CD_Standard_Pages`): on a new install and on every plugin update (whenever the saved version
differs from `CD_VERSION`, like GeoDirectory), it makes sure these pages exist, using GeoDirectory's
own names and addresses where it has them: **Add Listing** (`add-listing`), **Search page**
(`search`), **Location** (`location`), **Terms and Conditions** (`terms-and-conditions`, the same
"ENTER YOUR SITE TERMS AND CONDITIONS HERE" placeholder, **not** selected as the plugin's Terms page),
and two the plugin itself needs and GeoDirectory lacks: **My Listings** (`my-listings`) and **Log In**
(`log-in`). GeoDirectory's three template pages are not needed (the built-in templates cover them).
For each page:
1. If the page remembered in `cd_page_<name>` still exists (even in the Trash), nothing happens.
2. Otherwise a page that already does the job is **adopted** (only its ID is recorded; it is never
   edited): a published page holding the shortcode, the block or the Divi module (Add Listing, My
   Listings, Log In), or a page at the same address (Search, Location, Terms).
3. Otherwise it is created, published: as **blocks** when the block editor is in use (so the settings
   panel is there), as **shortcodes** when the Classic Editor plugin or Divi is active. Log In uses a
   Shortcode block, because there is no login block.

Departures from GeoDirectory, on purpose: a page at the right address that lacks the shortcode, block
or Divi module is **not** adopted and not duplicated; the City Directory settings page shows a
one-line note instead (information only, no button), because the plugin finds those three pages by
what they contain. And the plugin's three page finders (`find_submission_page_url()`,
`find_login_page_url()`, `find_my_listings_url()`) now also recognise block pages and Divi modules.

Like GeoDirectory, a page deleted for good comes back at the next plugin update; one in the Trash does
not. Nothing in the plugin deletes pages (no `uninstall.php`; a test checks the code).

`CD_VERSION` 0.53.2 → 0.54.0 (`CD_DB_VERSION` unchanged).

**Verified on a real, fresh WordPress 7.1.3 on SQLite (PHP 8.3), with WP-CLI and over real HTTP:**
a fresh install creates the six pages as blocks, published, recorded; all six render (200, no
errors) and the plugin's own finders return the right three; Search, Location and Log In render
**identical** HTML to their shortcode versions (Add Listing differs only in a log-in link that carries its
own page number, My Listings by one space inside a closing tag); running again changes nothing, forced
re-runs add no duplicates; a deleted page is recreated, a trashed one is not; an existing site (a
shortcode page, a block page, a Divi-module page, and a page at `/search`) has all four adopted, none
duplicated and all byte-for-byte unchanged, and the finders find them; a site shaped like jchctx.org
(pages at `add-listing`, `search`, `location`) gets exactly three pages added (My Listings, Log In,
Terms); an unrelated page at `/add-listing` is left alone and not duplicated, and the settings page
shows the note; with the Classic Editor plugin or Divi present the pages are shortcodes; deleting the
plugin leaves all six pages in place (28 scripted checks, plus the settings-page, mode and delete-the-plugin
checks). `php -l` clean. **Not verified:** how the pages look in a particular theme or Divi (no real
browser); the update path through WordPress's own plugin updater (the version check was exercised
directly); real Divi (only its constant was simulated); behaviour on MySQL (the earlier phases and
this one ran on SQLite).

## Phase 62 — Favourites: a Thumbs-Up, Kept Only in the Visitor's Browser (plugin 0.55.0, done)

Second item of the GeoDirectory parity checklist, built to David's answers of 2026-10-16: **a thumbs-up
icon alone that changes colour when picked, on by default, a Favourites page among the self-building
standard pages, a cap of 100, and a small thumbs-up over the corner of the photo.** Earlier decisions
still hold: no account, login or profile for visitors, ever; thumbs-up not a heart; no counts. Plan:
`docs/favourites-plan.md`.

- **Nothing is stored on the server.** Picks live in the visitor's own browser (`localStorage`, key
  `cd_favourites`, up to 100, oldest dropped first), the way Recently Viewed (Phase 49) works, so the
  privacy tools (Phase 50) need no change. Clearing browsing data or a private window loses them.
- `CD_Favourites` (`includes/class-cd-favourites.php`): `button_html()` prints the button **hidden**; the
  script shows it only when the browser can really save (a blocked-storage browser sees no button, and
  the Favourites page says why). `[cd_favourites]` prints an empty shell the script fills from a new
  `GET /wp-json/city-directory/v1/favourites?ids=&atts=` route, which returns the cards of published
  listings only, newest pick first, plus which IDs are still real so the browser forgets deleted or
  unpublished ones.
- **Where the button shows:** on every listing card (over the bottom-right corner of the photo, or the
  top-right of a card without one; the card's title link still covers the card, the button sits above it
  and a click does not open the listing); on the listing page next to the title (or anywhere through the
  `[cd_listing_favourite]` tag / Listing Data block / Divi Listing Field "Favourite (thumbs-up)").
- **Settings (one list, as always):** a new `favourites` display kind in `CD_Listing_Display::schema()`
  (heading, empty-list text, type, most to show, plus the layout, carousel and card settings), so the
  **Favourites block**, `[cd_favourites]`, the Shortcode Builder entry and the **Divi module** share one
  set. A new card setting **Thumbs-up (favourite) button** (`show_favourite`, default yes) is on every
  display. Site-wide switch: Listings → Settings → "Favourites" (`cd_favourites_enabled`, default on,
  included in Site Setup export/import); off means no button, no list, no shortcode output.
- **Standard page:** `Favourites` (`/favourites`, `[cd_favourites]` or its block) is created and adopted
  like the other standard pages (Phase 61): an existing page holding the shortcode, block or Divi module,
  or a page at `/favourites`, is adopted and never edited.
- The picked button turns the brand colour (`--cd-primary-color`); keyboard works; `aria-pressed` and the
  label ("Add to favourites" / "Remove from favourites") track the state; other open tabs update through
  the `storage` event.

**Verified against the real dev environment** (fresh WordPress 7.1.3 on SQLite, headless Chromium, three
listings plus a draft): the Favourites page shows the empty message on a new browser; every card has a
thumbs-up; clicking picks without opening the listing; `aria-pressed`, the class, the label and the
background colour change; Enter on the focused button picks; picks survive a reload; the Favourites page
in a second tab lists exactly the picked cards; un-picking on that page removes the card at once, the
other tab follows through the `storage` event, and the empty message returns; the listing page has its
own thumbs-up; a draft and a deleted ID drop out of the list and out of storage; with 100 stored, a new
pick keeps 100 and drops the oldest; blocked storage (a throwing `localStorage`) hides every button and
the Favourites page explains why; `show_favourite="no"` removes the buttons from one display; the site
switch off removes the buttons, the list and the shortcode output; the photo-corner button sits inside the
photo's bottom-right corner; the `[cd_listing_favourite]` tag and `render_tag( 'favourite' )` give the
button on a listing and nothing elsewhere; the block, shortcode and Shortcode Builder entries are
registered and the builder lists the new card setting; `php -l`, `node --check`, `npm run build`. The
standard-pages tests (Phase 61) still pass; the "three pages added" check on an existing site is now four.

**Not verified:** a real theme (only Twenty Twenty-Five and the companion theme's markup were seen), the
Divi module and Divi's shortcode-based Favourites page (the module is a copy of the Recently Viewed one,
never run inside Divi), a phone, MySQL, Safari or Firefox, and the block's inspector panel in the editor
(it reuses the shared `DisplayInspector`, built but not opened).

## Phase 63 — Slides on the Featured Listing Block (plugin 0.56.0, done)

Asked for by the owner on 2026-10-25, while moving We Are Goliad TX off GeoDirectory: the Featured
Listing block can show **the owner's own slides** (an image with a headline, a line of text and an optional
button over it) instead of a rotating listing, switched on or off, and replace the page-header banners a
separate slider plugin (Smart Slider) drew on that site.

- **A switch, not a new block.** Settings group **Slides** (first in the block's sidebar): `slides_mode`
  (off by default, so every existing block and shortcode renders exactly as before), `slides`,
  `slides_autoplay` (seconds, 6; 0 is off), `slides_height` (px, 420, never taller than 70% of the screen)
  and `slides_align` (left, center, right). The existing Image shape and Title settings do not apply to
  slides; maximum width, rounded corners, border and shadow do. They are in `featured_schema()`, so the
  shortcode (`[cd_featured_listing slides_mode="yes" slides="…"]`), the Divi module and the Shortcode
  Builder get them too.
- **Slides are one setting**: a list of `image` (media-library ID), `headline`, `text`, `button`, `url`,
  up to 12, stored as **URL-encoded JSON**. First attempt stored plain JSON and broke: its `]` ended the
  shortcode early and WordPress turned the quote marks into curly ones. The encoded text has only letters,
  digits and `%`; plain JSON is still accepted on input (`CD_Listing_Display::slides_decode()`,
  `sanitize_slides()`). A slide whose image is gone is skipped; a button without a link is not shown.
- **Block editor**: a Slides control with Add, Choose/Change image (media library), headline, text, button
  label and link, Move up/down and Remove. In the Divi module and Shortcode Builder the slides show as a
  plain text box holding the encoded list: slides are meant to be managed in the block editor.
- **Front end** (`render_slides()`, `assets/js/city-directory-slides.js`, styles at the end of
  `city-directory.css`): drawn by the server, so a page cache cannot show a wrong one; the script adds
  automatic change, arrows, dots and swipe, pauses while the pointer or focus is inside, and does not run
  automatically for visitors who prefer reduced motion. Text sits over a light dark overlay.
- **Wide and full width**: the block now supports the Align control; the output is wrapped in WordPress's
  alignment wrapper **only** when an alignment is chosen, so existing blocks are unchanged.

**Verified in a real WordPress** (WordPress Playground, PHP 8.3, latest WordPress, a default block theme),
with headless Chromium: a three-slide page showed 3 slides (a fourth with a missing image dropped); first
slide's headline, text and button; automatic change after 2 seconds; hovering paused it and leaving resumed it;
next, previous and dot buttons; 420 px high on desktop and phone, no script errors; slides off showed no
slider. In the block editor: the Slides panel is first, the switch reveals the other slide settings,
Add a slide adds a slide with its fields and a Choose image button, editing writes the block attribute;
saved and loaded as a visitor it drew the slider, and with Align full it was the full 1400 px wide.

**Not verified:** choosing an image through the media-library dialog by hand (the test set the image ID by
code); swipe on a real touch device; Divi module and Shortcode Builder with the new field; a theme other than
the default block theme; screen readers (labels and roles are in place, not listened to); the Google Maps
parts as before. Rounded corners apply to full-width slides too (set Rounded corners to 0 for a flat banner).

## Phase 64 — Theme: the Header on a Color Band (theme 1.2.0, done)

Asked for by the owner on 2026-10-25, moving We Are Goliad TX off GeoDirectory: copy the old site's look, which
was a navy header band with the white logo centered in it.

- **One new Customizer choice**, City Directory Branding > "Header on a color band" (`cd_header_band`, a theme
  setting, **off by default**, so every site keeps its header exactly as it is). On, the header sits on a band of the
  Primary / Brand Color (`--cd-primary-color`), the logo is centered, and the menu links and site name are white.
  With a logo set, the site name and tagline stay in the page for screen readers only, because a city logo normally
  already says them. Body class `cd-header-band`; the rules are at the end of `style.css`.
- The bottom app bar (Phase 19/theme 1.1.0) already had an "On every screen size" choice, which is the other half of
  that old look; nothing changed there.
- Theme version 1.1.0 to 1.2.0 (`style.css`, `readme.txt`). No plugin change.

**Verified in a real WordPress** (WordPress Playground, PHP 8.3, latest WordPress) with headless Chromium, the
real white Goliad logo and `#002147`: with the setting off the header has no band and no body class; saving "Header
on the brand color" through the Customizer's own API turned the band on (header `rgb(0, 33, 71)`), logo centered,
at desktop and phone widths. **Not verified:** a theme-menu header (the desktop top menu when the bottom bar is
off) on the band, Customizer clicks by hand, other logo shapes (the logo is capped at 150 px high), dark logos
(use a light one).

## Phase 65 — Theme: an Optional Front-Page Search Strip, and a Quiet Front-Page Title (theme 1.2.1, done)

Asked for by the owner on 2026-10-25, from the first look at We Are Goliad TX's new front page in this theme: the
old site's Home had no search form under the header, and showed no page title.

- **"Search strip on the front page"** (Customizer, City Directory Branding; `cd_front_search`, **on by default**, so
  existing sites keep the strip). `front-page.php` draws the hero search section only when it is on.
- **The front page's own title** is no longer drawn (`body.home.page .entry-header`, kept in the page for screen
  readers and search engines). This applies to every site on this theme; none was live on it yet.
- Theme 1.2.0 to 1.2.1 (`style.css`, `readme.txt`). No plugin change.

**Verified in a real WordPress** (WordPress Playground, PHP 8.3, latest WordPress) with headless Chromium, on a
static front page: the strip shows by default; the Customizer control exists; saving "Hide it" through the
Customizer's API removes the strip; the title stays in the page (text present) with a 1 px box in both cases.
**Not verified:** Customizer clicks by hand, a blog-style front page (the title rule needs a static page), the
rule on themes' child themes.

## Phase 66 — Redirects from a Previous Directory's Addresses, and Category Pages Without a Stray Prefix (plugin 0.57.0, done)

Found moving We Are Goliad TX off GeoDirectory (2026-10-25): its old category addresses and a few old page
addresses stopped working, and the new category pages sat under `/blog/`.

- **Category and tag pages no longer take the site's permalink prefix.** The types' own addresses already used
  `with_front => false`; the category and tag addresses did not, so on a site whose permalinks start with a fixed
  word (`/blog/%postname%/`) a category page was at `/blog/businesses-category/bakery/`. Now
  `/businesses-category/bakery/`. A site without a prefix is unchanged. Re-save Permalinks after updating.
- **GeoDirectory's category and tag addresses are translated automatically** (`CD_Redirects::geodirectory_target()`):
  `/{type}/category/{term}/` goes to `/{type}-category/{term}/`, and `/{type}/tags/{term}/` (or `/tag/`) to
  `/{type}-tag/{term}/`, with anything after the term (such as `/page/2/`) kept and the term in lower case. Only when the
  first part is one of this site's types and the address would not otherwise be found.
- **A new Settings box, Redirects** ("Old addresses", `cd_custom_redirects`): one rule per line, `/old/ => /new/`
  (a path on this site) or `/old/ => https://other.example/page`; spaces work instead of `=>`; `#` starts a comment.
  Lines that are not a pair are dropped when saved; the saved form is shown back. Matching ignores case and slashes
  and keeps the query string. It applies **only** to an address that would otherwise be a 404, so a working page is
  never taken over, and a rule that points to itself does nothing. A rule that names another website is followed
  (an administrator typed it); everything else stays inside the site (`wp_safe_redirect`).
- The old behavior stays: a changed type address still redirects its listings, categories and tags (Phase 51).
- Plugin 0.56.0 to 0.57.0. No database change.

**Verified in a real WordPress** (WordPress Playground, PHP 8.3, latest WordPress, a Bakery category and an "antiques"
tag, a listing): with permalinks `/blog/%postname%/` the category link is `/businesses-category/bakery/` (the
`/blog/` is gone); `/businesses/category/bakery/`, its `/page/2/`, the tag address and an upper-case variant each answer
301 to the new address; custom rules entered through the Settings box answer 301 (path, spaces form, a full URL,
a mixed-case request, the query string kept); a rule on a real page leaves it at 200; a rule to itself and an address
with no rule stay 404; listings, category and tag pages and the home page are unchanged. **Not verified:** a
`/blog/` site's 404 behavior inside Playground (it answers some unknown addresses with the blog home and a 200, which is why the
GeoDirectory rule also acts then; a real server returned proper 404s), the GeoDirectory tag base on a real GeoDirectory
site (`tags` is its default), and a type slug other than the default ones.

## Phase 67 — Theme: a Centered Page Width (theme 1.2.2, done)

Asked for by the owner on 2026-11-27, looking at We Are Goliad TX's front page on a desktop: every section ran
to the browser's left and right edges (the content area had no maximum width).

- Content below the header now sits in a centered column (`--cd-content-width`, 1200 px, with a 1.25 rem side
  gutter). `alignwide` blocks get 1400 px; `alignfull` blocks (the front page's featured slide) stay edge to edge.
  Applies to `.entry-content`, archive and search pages, and the footer. Change the three `:root` variables to retune.
- Theme 1.2.1 to 1.2.2 (`style.css`, `readme.txt`). No plugin change. The publish mirror is not synced yet.

**Checked:** the new rules were injected into the live front page (logged in, Under Construction still on) at
1920 px wide: sections centered with gutters, hero full width, no sideways scroll. **Not checked:** the theme is
not deployed to the site yet; single listings, archives, search and phone widths with the new rules; the footer
credit line now sits at the column's left edge instead of centered.

## Phase 68 — Polish: Carousel Arrows, Empty Sections, Footer (plugin 0.57.1, theme 1.2.3, done)

From the owner's look at We Are Goliad TX's front page (2026-11-27), after the page-width fix (Phase 67).

- **Carousel:** the arrows and dots are hidden when there is nothing to scroll (fewer cards than fit in the row; a
  one-card "Points of Interest" row showed a dead arrow). `city-directory-listings.js` `update()`.
- **"No listings found"** inside a section is now a quiet, centered, light-grey note (`.cd-no-results`). The text is unchanged.
- **Theme footer:** centered, thin top rule, consistent spacing; front-page section headings get steadier margins.
- Plugin 0.57.0 to 0.57.1, theme 1.2.2 to 1.2.3. No database change.

- **Also in theme 1.2.3:** the centered column now covers the plugin's own single-listing (`.cd-single-listing`) and
  directory archive (`.cd-archive`) pages, which sit outside `.site-main`; search-result thumbnails no longer overflow
  sideways at tablet and phone widths (`.site-main > article > .post-thumbnail` is a block).

**Checked 2026-11-27** (the new CSS/JS injected into the live site, logged in; 11 pages x 1920, 1024 and 390 px
wide: Home, Businesses archive, a business, a point of interest, Favourites, My Listings, Add Non-Profit, Terms,
Log In, a search, a 404): the content column is 1200 px centered at 1920 and gutters of 20 px at 1024 and 390; no sideways
scroll anywhere. The "blank" front-page map is not a bug: the Google map loads when it scrolls into view (a
full-page screenshot never scrolls), and it renders on the Businesses page.

**Not changed / open:** the empty Non-Profits and Recently Added Events sections still print their headings (hide or fill them: a content
decision for the site, not a theme rule). **Not checked:** the changes on a real deploy (the theme and plugin are not installed on the site yet); the logged-out view; Safari/Firefox.

## Phase 69 — Theme: Cache-Busting Version Follows the Theme; Empty-Note Style Moves to the Theme (theme 1.2.4, plugin 0.57.2, done)

Found 2026-11-27 after installing theme 1.2.3 on We Are Goliad TX: the live page still loaded `style.css?ver=1.1.0`,
because `WE_ARE_CITY_DIRECTORY_THEME_VERSION` was a hard-coded `'1.1.0'` (never bumped through 1.2.x). A visitor's
browser, and a page cache, could keep the old stylesheet after an update. The constant now reads the `Version` header of
`style.css` (`wp_get_theme( get_template() )`), so it moves with every release. Theme 1.2.3 to 1.2.4.

**Also (owner, 2026-11-27):** the grey, centered `.cd-no-results` box added in plugin 0.57.1 (Phase 68) is a look, not behavior, and
the plugin runs on sites with other themes (jchctx.org is on Divi). The rule moved from the plugin's `city-directory.css`
to the theme's `style.css`; plugin 0.57.1 to 0.57.2 (the idle-arrow hiding stays in the plugin). Install the theme 1.2.4
before or with plugin 0.57.2 on a site that runs both, or the note is briefly unstyled. No database change.

**Checked:** `php -l` clean. **Not checked:** on the live site (not installed yet); a child theme (uses `get_template()`, the parent).

## Phase 130 — The Facebook Box Now Encodes the Page Address (plugin 0.79.1, drafted on a branch, not merged, not installed)

The Facebook Posts box passed the business's Page address to Facebook without URL-encoding it, because `add_query_arg()` does not encode values. It worked on the live test because the addresses ended cleanly, but an address with characters such as `&`, `#` or a space would have been cut short. `CD_Facebook_Box::iframe_src()` now wraps the address in `rawurlencode()`.

- **File:** `includes/class-cd-facebook-box.php`.
- **Tested:** `php -l`; the generated address for the four live Facebook links and for two awkward addresses (a `/pages/Name/ID` link with an accented name, and one with `&` and `#`), each loaded in Facebook's Page Plugin in a browser.


## Phase 131 — Types With a Hyphen in Their Key Get Their Details Table (plugin 0.79.2, drafted on a branch, not merged, not installed)

A directory type's details table is named from its key. The Non-Profit type's key is `cd_non-profit`, and a hyphen is not allowed in an unquoted SQL table name, so that type's table was never created. Adding a custom field to Non-Profits failed with "Could not add the underlying database column ... error in your SQL syntax". `CD_DB::table_name()` now turns a hyphen into an underscore (`wp_cd_non_profit_details`), and a new `CD_DB::ensure_details_tables()` runs once on upgrade (`CD_DB_VERSION` 29): it creates any type's missing table and moves an old hyphen-named table across if one ever existed. Every other type is unchanged, because their keys have no hyphen.

- **Files:** `includes/class-cd-db.php`, `city-directory.php`.
- **Tested:** `php -l`; the table name for each of the five live type keys and for a made-up hyphenated one. **Not tested** inside WordPress yet: whether a Non-Profit listing can be saved, which is the first check after installing.


## Phase 132 — The Additional Images Limit Is Set on Each Package (plugin 0.80.0, drafted on a branch, not merged, not installed)

Phase 39 had moved the photo limit off the packages and onto each type's Additional Images row in the Custom Fields editor, one number for the whole type. It is back on the package, because that is where an administrator decides what a tier includes.

- **Package editor:** a new **Additional photos** box (0 to 100, default 10 for a new package). 0 means the package has no Additional Images and the row is hidden for it. It uses the package's existing `max_photos` column, which had been unused since Phase 39.
- **Custom Fields editor:** the Additional Images row stays (rename it, drag it), but its Max photos box and its package checkboxes are gone, with a note that the number is on each package.
- **Forms:** the add-listing form shows the row for the packages that have photos, and the upload box's limit and its "N of M used" text follow the chosen package (`data-cd-limits`). The admin screen's image box does the same.
- **`CD_Directory_Types::gallery_limit()`** reads the package's number. With no package (an admin-made listing, an import) it still falls back to the type's old Max photos value (10 unless it was changed).
- **One-time upgrade** (`CD_DB_VERSION` 30): each package starts with what it allows today, so nothing changes until an administrator edits a package. For every type that offers a package, the type's Max photos if the package was ticked in its Additional Images row, otherwise 0; the largest across types.
- **Offered for these types:** the package editor now has a row of boxes, one per type, saying which types can choose the package (saved through `CD_Directory_Types::set_package_offered()`, which keeps "every package" as NULL when all are offered and the exact list otherwise). A type's own Packages checklist shows the same ticks. A new package starts with every box unticked, so it is offered nowhere until a type is ticked. The default package is always offered everywhere. To give one type its own tier, create a package and tick only that type; this is the chosen alternative to GeoDirectory's separate package creator per type (a per-type model was weighed and left for later).
- **Files:** `class-cd-packages.php`, `class-cd-directory-types.php`, `class-cd-custom-fields.php`, `class-cd-listing-form.php`, `class-cd-metabox.php`, `class-cd-db.php`, `templates/admin/packages-form.php`, `templates/admin/fields-list.php`, `templates/listing-form-fields.php`, `assets/js/city-directory-listing-form.js`, `city-directory.php`.
- **Tested:** `php -l` and `node --check`; the limit logic with stand-in packages (3, 25, 0, no package, a missing package); the offered-types list logic for seven cases (all, narrowed, a stale id). **Not tested** inside WordPress: the package editor's new box, the form's row switching with the package, and the one-time upgrade. Those are the first checks after installing.


## Phase 133 — A "Who Can Add" Setting on Every Type (plugin 0.81.0, drafted on a branch, not merged, not installed)

A type's edit screen (We Are City Hub > Custom Post Types) has a new **Who can add** checkbox: "Only administrators can add listings of this type". Before this, a type was admin-only only because the site had no Add page or menu link for it (Points of Interest on Goliad); the submit handler accepted any registered type posted to it, so a signed-in, verified owner who hand-built a form could have submitted one (it would have landed as pending, or as a draft on a paid package).

- **Unticked (the default for every type, so nothing changes today):** any signed-in, verified user can add one through an add-listing page for the type. To open a type later, untick the box and add a page holding the add-listing shortcode for that type, and link it from the menu.
- **Ticked:** `CD_Directory_Types::can_add()` refuses everyone but administrators in both the add-listing shortcode (it shows "Only administrators can add X on this site.") and the submit handler (403). An owner can still edit a listing of that type they already own, and administrators add them in wp-admin.
- **Storage:** a new `admin_only_submit` column on the types table (`CD_DB_VERSION` 31, added by dbDelta).
- **Files:** `class-cd-db.php`, `class-cd-directory-types.php`, `class-cd-submission-form.php`, `templates/admin/directory-types-list.php`, `city-directory.php`.
- **Tested:** `php -l`; the permission rule with stand-ins (owner and administrator against an open type, a closed type, a type with no value and an unknown type). **Not tested** inside WordPress: the checkbox saving, the refusal message and the 403. Those are the first checks after installing.

## Phase 129 — Facebook Posts Box, a Field Chosen Per Package (plugin 0.79.0, drafted on a branch, not merged, not installed)

A listing can show a "Facebook" box with its Page's recent posts, using Facebook's free Page Plugin. Which listings get it is decided by a **"Facebook Posts" field** that you add to a type and tick for the packages that should have it, so each higher tier can have it without code. There is no Meta app, token or review.

- **The field:** a Yes/No ("checkbox") entry in the Master List, "Facebook Posts". It is not added to any type automatically. In Listings > Custom Fields you add it to the Business type (or another) and tick the packages in the field's package list, like any other field. A type or package without it never shows the box.
- **For the owner:** on the listing form, under the Facebook link, a checkbox "Facebook Posts". It is **ticked by default**: the column is created `TINYINT(1) NOT NULL DEFAULT 1`, so every listing that exists when the field is added counts as ticked, and a new listing's form starts ticked. Only a package that includes the field shows the checkbox. The owner can untick it.
- **The link:** the box uses the listing's existing Facebook field. Free listings keep the plain link only. `CD_Facebook_Box::clean_page_url()` accepts Page addresses (`facebook.com/Name`, `profile.php?id=`, `/pages/Name/ID`) and refuses groups, events, share and watch links, other sites and `javascript:`. A personal profile can't be told apart by its address, so Facebook shows its own "not available" message there.
- **Share links do not work:** a `facebook.com/share/...` link (what Facebook's Copy Link often gives) shows nothing in the Page Plugin and Facebook refuses to resolve it from a server, so the box stays hidden. The field's help text tells owners to paste the Page's own address. Found on the live site: Didi's Cookie Jar and Lost Cannon Leather Co have share links saved.
- **Click to load:** the page holds only a "Show Facebook posts" button. Nothing is requested from Facebook until the visitor clicks. Then a Facebook iframe (500 px wide at most, fits a phone) replaces the button. An "Open this business on Facebook" link is always shown.
- **The box shows when:** the listing is published, its type has the field, its package includes it (`CD_Custom_Fields::in_package()`), the value is ticked and the Facebook link is a Page address. The filter `cd_facebook_box_show` can widen or narrow that.
- **Hidden elsewhere:** the Facebook Posts value is not printed as a tile or a detail row on the listing page.
- **Setting:** Listings > Settings > Listing Owners > Facebook Posts Box Height (300 to 1000, default 600).
- **Privacy Policy:** the suggested text now says some listings show a Facebook box that loads only after a click.
- **Database:** `CD_DB_VERSION` 28 runs `CD_Field_Library::maybe_add_facebook_posts_entry()` once to put the entry in the Master List.
- **Files:** `includes/class-cd-facebook-box.php` (new), `assets/js/city-directory-facebook-box.js` (new), `assets/css/city-directory.css`, `templates/single-listing.php`, `includes/class-cd-custom-fields.php`, `includes/class-cd-field-library.php`, `includes/class-cd-db.php`, `includes/class-cd-admin-settings.php`, `includes/class-cd-privacy.php`, `city-directory.php`.
- **Tested:** `php -l` and `node --check`; the link cleaner on 12 addresses; the show rule with stand-ins for the field, packages and details (8 cases: no field, included, not included, unticked, share link, no link, all packages, draft); and the button, click and the real Page Plugin iframe in a browser on a copy of a live listing page at desktop and phone width (no request to Facebook before the click, no sideways scrolling). Not yet run inside WordPress: adding the field in the Custom Fields editor and the form's checkbox have not been seen.

## Phase 128 — The Saved Cities No Longer Flash as a Text Box on Load (plugin 0.78.3, drafted on a branch, not merged, not installed)

On Settings > Additional Accepted Cities the saved cities showed for a moment as a plain text box under the field while Google Maps was still loading, then vanished when the script turned them into chips. The server now draws the chips itself and hides the text box from the first moment, so nothing flashes.

- **With a Maps key saved:** the chips are in the page HTML and the textarea is hidden from the start. The script replaces the chips with its own interactive ones, so the page looks the same before and after.
- **If Maps never loads:** after 10 seconds the script hides the chips and shows the plain textarea again, so the cities can still be typed by hand.
- **No Maps key:** unchanged, the textarea stays visible.
- **Also:** the help text under the field no longer says "this hub's community" (it says "this community").
- **Files:** `includes/class-cd-admin-settings.php`, `assets/js/city-directory-map.js`.
- **Tested:** `php -l`, `node --check`, the field's PHP output with and without a key and with an unsafe city name (escaped), and in a browser on the live Settings page with this version's script and markup swapped in, nothing saved: the text box was never visible and 4 chips showed from the first frame; with Google Maps blocked the plain textarea came back after 10 seconds. Not run in WordPress itself.

## Phase 127 — Chosen Cities Show as Chips Inside the Search Field (plugin 0.78.2, drafted on a branch, not merged, not installed)

Settings > Additional Accepted Cities: each city you pick from the search now appears as a chip (for example "Berclair, TX ×") inside the same box as the search field, and stays there. The × on a chip removes it. Nothing changes in how the list is saved (still one "City, ST" per line in the hidden textarea).

- **Enter no longer submits the form** from the search box. Before, pressing Enter with no suggestion highlighted saved the Settings page and reloaded it, which threw away any city that had not been saved yet.
- **Styles:** the Settings page never loaded the admin stylesheet, so the old list had no styling at all. It is now enqueued there, and the chips are styled in `city-directory-admin.css`.
- **Files:** `includes/class-cd-admin-settings.php`, `assets/js/city-directory-map.js`, `assets/css/city-directory-admin.css`.
- **Tested:** `php -l`, `node --check`, and the new script, markup and styles loaded into the live Settings page in a browser without saving: two cities picked by click and by keyboard, chips shown, Enter did not reload the page, × removed a chip. The real save and the page after a reload were not tested.

## Phase 126 — The Word "Hub" Is Gone From Public Text (plugin 0.78.1, drafted on a branch, not merged, not installed)

Visitors and listing owners no longer see the site called a "hub". Each public sentence now says "site" or "website".

- **Changed:** the reviews-disabled notice; the "address isn't in a city this website covers" message on the Add Listing form and the listing editor; the line above the address on the listing form; the Delete Listing confirm text; three owner and admin emails (a paid plan ended, a listing published, a listing approved); the labels in the personal data export ("Listings", "Claims"); and the suggested privacy policy sentence.
- **Left as is on purpose:** the product name "We Are City Hub" in wp-admin (Settings, menus, Divi module names, tool labels), which only administrators and page builders see, and two admin help texts in Settings.
- **Tested:** `php -l` on every changed file, and a search of the includes and templates for any remaining public use of the word. Not run in WordPress or a browser.

## Phase 125 — Listing Stats From Google Analytics (0.78.0)

A "Listing Stats" box on a listing page: page views and visitors for the last 7, 30 and 90 days, a 30-day trend line, and where visits came from (Organic Search, Direct and so on). It is shown to the listing's owner when the listing holds the Featured badge, and to administrators on any listing. Owners see counts only.

- **Source:** the Google Analytics 4 Data API, read through a read-only Google service account (Viewer on the city's GA4 property). `CD_Listing_Stats` signs a short-lived token itself (RS256 JWT with `openssl_sign`, no Google library) and makes one `batchRunReports` call per listing, filtered to that listing's exact page path.
- **Settings:** Listings > Settings > Listing Stats (Google Analytics): the GA4 property ID, and the service account's JSON key. The key field is write-only and is never printed back; only `client_email` and `private_key` are kept, and the saved service account's email is shown so it can be added as Viewer. Each city site saves its own property and key (decision D-04: separate keys per city).
- **Speed and limits:** answers are cached for 6 hours per listing; when the cache is empty the box fills in through admin-ajax after the page has loaded, so a visitor never waits on Google. After a Google error the site waits 10 minutes before asking again. Administrators see Google's own error text; owners get a plain message.
- **Who:** `CD_Listing_Stats::can_view()`; owners need `CD_Badges::listing_has_featured_badge()`; the filter `cd_listing_stats_can_view` can widen or narrow that.
- **Off by default:** with no property ID and key saved nothing is shown and nothing is called.
- **Files:** `includes/class-cd-listing-stats.php`, `assets/js/city-directory-listing-stats.js`, a short CSS block, a line in `templates/single-listing.php`, and the settings section.
- **Not yet:** action counts (Call, Website, Directions clicks as GA4 events) are a later step. The Privacy Policy needs one sentence that owners see visit counts for their listing.
- **Tested:** the sign-in token (signature verified with the matching public key), the report request, parsing of a sample Google answer, caching, who may view, escaping and the error back-off, all outside WordPress with stubs. Not yet tested against real Google or in a browser.

## Phase 124 — Plus and Minus Buttons Back on the Maps (plugin 0.77.2, drafted on a branch, not merged, not installed)

David, 2026-12-12: no plus or minus buttons on the maps. Found on wearegoliadtx.com (the Location page): Google's newer default map controls replace the + and - buttons with one round "Map camera controls" button, with the zoom buttons hidden inside it.

- **Changed:** both map scripts now set `zoomControl: true` and `cameraControl: false`: the directory map (`city-directory-map.js`: Location page, Map block, listing pages) and the address-picking map on the listing form (`city-directory-listing-form.js`).
- **Checked:** on the live Location page, a test map built with those two options in a browser showed the + and - buttons at the bottom right (screenshot looked at); `node --check` on both scripts. **Not checked:** the finished plugin on the site; a phone (phones zoom by pinching, and Google may still hide the buttons there); the listing-form map.

## Phase 123 — The News & Updates Category Is Administrators Only by Rule, No Checkbox (plugin 0.77.1, drafted on a branch, not merged, not installed)

David, 2026-12-12: hardwire the administrators-only limit to the "We Are Goliad TX News & Updates" category instead of a checkbox on every category.

- **Changed:** removed the Administrators Only checkbox and its saved setting (Phase 122, plugin 0.77.0; it was never ticked on any category). `CD_Category_Meta::admin_only( $term )` is now true for the category whose address is the site name plus "News & Updates" (`sanitize_title( get_bloginfo( 'name' ) . ' News & Updates' )`; on We Are Goliad TX, `we-are-goliad-tx-news-updates`). Each city's own News & Updates category gets the rule with no setting. The filter `cd_admin_only_post_category_slugs` can change or add addresses.
- **Unchanged:** owners do not see that category in Create Post, a hand-built request for it is refused, administrators see every category, Uncategorized stays hidden for everyone.
- **Catch:** renaming the site or editing that category's address stops the rule matching.
- **Checked:** `php -l`; the address for "We Are Goliad TX News & Updates" worked out by hand to match the live category's address. **Not checked:** in WordPress or a browser.

## Phase 122 — Administrators-Only Post Categories, No Uncategorized on a Post (plugin 0.77.0, drafted on a branch, not merged, not installed)

David, 2026-12-12: the "We Are Goliad TX News & Updates" category should be for administrators only, a "General Post" category is needed, and Uncategorized should not be a choice on a post.

- **Added:** a checkbox **Administrators Only** on the Posts categories' add and edit screens (term meta `cd_admin_only`; `CD_Category_Meta::admin_only()`). Only the Posts type's categories show it.
- **Changed:** `CD_Listing_Updates::category_choices()` feeds the Create Post and Add Post forms and the save check: it leaves out Uncategorized (matched by slug or name, never created) and, for anyone but an administrator, any Administrators Only category. A hand-built request for either is refused ("Your post was not saved...").
- **Site data, not code (done by hand on each site after installing):** make "We Are Goliad TX News & Updates" Administrators Only and add a "General Post" category. Existing posts keep their categories.
- **Not changed:** the Uncategorized term itself still exists (WordPress and the listing forms use it as a fallback); a post made in wp-admin can still use it.
- **Checked:** `php -l`; the filter's logic on sample categories (owner and administrator). **Not checked:** in WordPress or a browser.

## Phase 121 — "Create Post" Wording and a Short Description on a Listing Page (plugin 0.76.2, drafted on a branch, not merged, not installed)

David, 2026-12-12: the box on a listing page said "Updates" with no explanation of what it does.

- **Changed:** for someone who can post (the owner, or an administrator) the section heading is **Create Post** with a short paragraph under it (`CD_Listing_Updates::intro_text()`): what it is for, that it shows on the listing's page and in the site's Posts, and, for an owner, that posts are reviewed first and the package may limit how many per week (an administrator is told theirs go live at once, with no limit). The button reads Create Post. Everyone else sees the heading **Posts** over the list, as before. When the form is shown above a list, that list sits under **Recent Posts**. Every message, the note beside the button, the Add Post notice and the error text say "post" instead of "update".
- **Not changed:** the code, classes and the `#cd-updates` link target keep their names, so existing links and styles still work.
- **Checked:** `php -l`. **Not checked:** in a browser.

## Phase 120 — Add Post Is a Short Post Form, Not the Listing Form (plugin 0.76.1, drafted on a branch, not merged, not installed)

Found 2026-12-12 by David on wearegoliadtx.com: the Add Post page (an administrator's view) showed the full listing form: a package to pick, several categories, and the address and map pin fields. A post is not a listing: it belongs to a listing (or to the whole site), has one category, and never gets its own location or map pin. Visitors who are not administrators already saw only a notice that points to their own listings (Phase 71).

- **Changed:** for an administrator, the Add Post page now shows the same short form as a listing's own "Post an update" box (Category as a single choice, Title, text), plus **Posted From**: a list of listings whose first choice is "None (site-wide post)". New `CD_Listing_Updates::render_add_post_form()`; `render_form()` takes no listing when used there. `CD_Listing_Updates::handle_submit()` lets an administrator post with no listing (parent 0); everyone else still needs their own published listing.
- **Closed off:** `CD_Submission_Form::handle_submission()` now refuses the Posts type for everyone, administrators included, so the old listing form cannot make a post with a package or an address.
- **How it differs from the form on a listing page:** the same fields and the same handler. On a listing page the listing is fixed (a hidden field), an owner's update waits for approval and counts against the package's posts per week, and only the owner or an administrator sees the form. On Add Post (administrators only) the listing is chosen or left blank, and the post is published at once with no weekly limit.
- **Not changed:** the wp-admin edit screen for a post still shows the listing "Information" box with address fields (not asked for yet; a post saved there has no pin because its address stays empty); a featured image cannot be added from the front-end post form.
- **Checked:** `php -l`. **Not checked:** in a real WordPress or a browser; a post made from the page; the wp-admin screen.

## Phase 119 — Cloudflare Turnstile Next to reCAPTCHA (plugin 0.76.0, drafted on a branch, not merged, not installed)

Found 2026-12-08 to 2026-12-11 on wearegoliadtx.com: a bot kept creating accounts (310 to 322), claims, contact messages and reports. reCAPTCHA v3 scored it 0.9 (human) even at a 0.9 threshold, and the 0.75.1 timing token did not stop it (David, 2026-12-12: draft Turnstile).

- **Added:** `CD_Turnstile` (`includes/class-cd-turnstile.php`): a Turnstile widget (`.cf-turnstile`, managed mode) printed in the claim (both forms), contact, report, registration and submission forms, and a server check against Cloudflare's siteverify (success flag and action name; single-use tokens). Cloudflare's own script renders the widget and adds the response field, so there is no JavaScript of ours. The script loads on the same pages as reCAPTCHA. New settings section **Cloudflare Turnstile** (site key, secret key) under Listings > Settings.
- **How it combines:** a form is accepted only if every configured check passes (timing token, reCAPTCHA, Turnstile). With no Turnstile keys saved, nothing changes. Either of reCAPTCHA and Turnstile works alone.
- **On purpose:** the login form has no Turnstile (the bot signs up; it does not log in). A network failure reaching Cloudflare lets the form through (same choice as reCAPTCHA); the other checks still apply.
- **Checked:** `php -l` on every plugin file; a stub test of `CD_Turnstile` (off when unconfigured, refuses a missing token, a failed check and a token for another form, passes a good one). **Not checked:** in a real WordPress or a browser; the widget in each of the six forms; the cached-page case; whether it stops the bot.
- **To turn on:** install 0.76.0, create a Turnstile widget in Cloudflare (domain wearegoliadtx.com, mode Managed), save the site and secret keys in Listings > Settings. Then David may lower the reCAPTCHA threshold to 0.5.

## Phase 118 — Timing Token on the Contact and Report Forms (plugin 0.75.1, drafted on a branch, not merged, not installed)

Found 2026-12-08 on wearegoliadtx.com: after the Phase 113 to 115 fixes, a bot kept sending contact messages and reports about one post, then creating an account and a claim, all within about a minute, with reCAPTCHA v3 passing. The contact and report forms had the nonce, reCAPTCHA and a per-address hourly limit, but not the signed timing token the claim and registration forms have.

- **Changed:** `CD_Form_Guard::form_markup()` is printed in the contact form and the report form, and `CD_Form_Guard::check()` runs in `CD_Contact::handle_submit()` and `CD_Reports::handle_submit()` before reCAPTCHA. A post with no valid token, sent under 4 seconds after the page was built, or older than 2 days is refused. The per-address hourly limits (5) are unchanged.
- **Not changed, on purpose (David, 2026-12-08):** no visible challenge (Cloudflare Turnstile was discussed and left out for now). This will not stop a bot that runs a real browser, which is what the 2026-12-08 traffic looks like; it only closes the gap between these forms and the claim form.
- **Also added (David, 2026-12-08): bulk actions on Listings → Reports.** A tick box on every row and a select-all box; a Bulk Actions menu (Mark Resolved, Dismiss, Reopen, Delete) with "Apply to Ticked"; and a "Delete All In This Tab" button (named "Delete All Reports" on the All tab, which empties the table). Delete All works on the whole tab, not only the 200 rows the screen shows, and asks for confirmation first. Handler: `CD_Reports::handle_bulk_action()` (`admin_post_cd_report_bulk`, administrators only, nonce checked).
- **Also added (David, 2026-12-08): bulk delete on Listings → Claims.** A tick box on every row and a select-all box; "Delete Ticked"; and "Delete All Unapproved Claims" (awaiting confirmation, awaiting review and rejected; approved claims are kept unless ticked by hand). Both ask for confirmation. Deleting a claim record does not change who owns a listing. Handler: `CD_Claims::handle_bulk_delete()` (`admin_post_cd_claims_bulk_delete`, administrators only, nonce checked). The bulk form sits outside the table because each row already has its own Approve and Reject forms; the tick boxes join it with the HTML `form` attribute. Checked by David in the real admin 2026-12-08: it worked.
- **Checked:** `php -l` on the changed files. **Checked by David on wearegoliadtx.com, 2026-12-08, after installing 0.75.1:** the bulk tools on the Reports and Claims screens worked. **Not checked:** the timing token with a real visitor's contact message or report; on a cached listing page (a page cached for over 2 days would carry an expired token, the same limit the claim form already has).

## Phase 117 — Theme Readme and Translation Template Say We Are City Hub (theme 1.3.11, done, not yet installed)

Follow-up to Phase 116 (David, 2026-12-08): the theme's `readme.txt` (the text on the theme's WordPress details screen) and `languages/we-are-city-directory-theme.pot` (theme name and description) still said "We Are City Directory". Updated, with a changelog entry; the older changelog lines keep their old wording as history, and so does the line about "Directory archive pages". No theme code changes. **Checked:** file contents only; not in a real WordPress.

## Phase 116 — The Product Is Called "We Are City Hub", Not "City Directory" (plugin 0.75.0, theme 1.3.10, done, not yet installed)

Asked for by the owner (2026-12-08): the project is moving away from being a directory, so what people read now says **We Are City Hub**.

- **Changed (words people read only):** the plugin name and its admin menu, the Settings page title and every "Settings → City Directory" pointer, the Divi module names ("We Are City Hub: Map" and so on), the shortcode-builder button, the privacy-policy and personal-data export text, notification emails and error messages ("this directory" became "this hub"), the theme name ("We Are City Hub Theme"), the Customizer panel ("We Are City Hub Branding") and the descriptions in both file headers. 50 plugin strings plus the headers.
- **Not changed, on purpose:** everything WordPress uses to identify things, so no site breaks and no update is missed: the plugin folder and file (`we-are-city-directory-plugin/city-directory.php`), the theme folder, the text domains (`city-directory`, `we-are-city-directory-theme`), the `CD_` classes, `cd_` post types, tables and options, the `[cd_*]` shortcodes, the `city-directory/*` blocks, the REST namespace and the three GitHub repos. **The author line in the plugin and theme headers (and the theme readme and translation template) is now "We Are Web Services"** (David, 2026-12-08), replacing "We Are City Hubs". Code comments and this README's earlier phases still say "directory" (history).
- **Not covered here:** the live site's own text (the Terms of Service page says "directory" 10 times; About Us and the Add pages once each), the hub and notes repos' docs, and the translation template (`languages/*.pot`).
- **Checked:** `php -l` clean on every changed file. **Not checked:** the screens in a real WordPress; the changed names after install.

## Phase 115 — Scripts and reCAPTCHA Load on Pages Built With the Submit Listing Block (plugin 0.74.3, done)

Found 2026-12-08 right after reCAPTCHA keys were saved on wearegoliadtx.com: the Add Listing, Add Event Listing, Add Non-Profit and Add Post pages hold the block `city-directory/submit-listing`, not the `[cd_submit_listing]` shortcode. `CD_Assets::has_shortcode()` only looked for the shortcode (and its Divi module), so those pages never loaded the reCAPTCHA script (the registration form's token stayed empty and would have been refused) or the submission form's own scripts. `has_shortcode( 'cd_submit_listing' )` now also returns true when the post holds the block. Other tags are unchanged. **Also in 0.74.3: every hidden trap field is removed** (claim, registration, contact and report forms; the `.cd-contact-hp` style too) (David, 2026-12-08): browser autofill can fill a hidden "website" field and a real visitor's submission would then silently vanish. What stays: reCAPTCHA (when keys are set) on the contact, report, claim and registration forms, the timing token and hourly limit on the claim and registration forms, and the contact and report forms' own hourly limits. **A site with no reCAPTCHA keys now has no bot check on the contact and report forms beyond the nonce and the limit.** **Checked:** `php -l`; the live pages' markup and content read. **Not checked:** a real registration on the fixed pages.

## Phase 114 — Deleting a User Also Deletes Their Claims (plugin 0.74.2, done)

Needed for the bot cleanup on wearegoliadtx.com (2026-12-08): the Claims list has no delete button, so deleting the fake accounts would have left their claim rows behind. `CD_Claims::delete_claims_of_user()` now runs on WordPress's `delete_user` and removes that user's rows from the claims table. Nothing else changes. **Checked:** `php -l` only; not run in a real WordPress before use.

## Phase 113 — Bot Guard on the Claim and Registration Forms (plugin 0.74.1, done, not yet installed)

Found on wearegoliadtx.com on 2026-12-08: from 2026-12-05, about 42 fake accounts and 26 fake listing claims (random-letter names and notes, dot-spammed Gmail addresses), speeding up each day. No claim was approved. The claim form had no reCAPTCHA, trap field or limit, and reCAPTCHA is off on a site with no keys, so the registration form was open too.

- **New `CD_Form_Guard`** (`includes/class-cd-form-guard.php`), used by the claim form and the registration form. Works with no keys: (1) ~~a trap field hidden from people (`cd_hp_website`)~~ (removed in 0.74.3, see Phase 115); (2) a signed timing token printed in the form (`cd_form_token`, signed with the site's salt): a post with no valid token, sent under 4 seconds after the page was built, or older than 2 days is refused, so a bot that posts straight to the form is stopped; (3) at most 3 new accounts or claims per visitor address per hour.
- **The claim form now also checks reCAPTCHA** (action `claim`) when the site has keys; the script now loads on every listing page.
- **Not changed:** the contact and report forms (already guarded); a logged-in member's own claim is not counted against the hourly limit; unconfirmed claims and accounts are not removed automatically.
- **Checked** (no WordPress available this session): `php -l` clean; the guard class run on its own with WordPress stubs: no token, forged token, trap filled, 1 second, 60 seconds, 3 days, the hourly limit and a second address all behaved as written. **Not checked:** the forms in a real WordPress, a real submission, page caches (a cached page keeps its token up to 2 days).

## Phase 112 — Flaticon Icon Set in Every Icon Picker (plugin 0.74.0, done, not yet installed)

Asked for by the owner (2026-12-02): use the Flaticon packs from the Drive folder `SVG Icons` as category icons, for any type's categories.

- **A new "Flaticon" set** next to WordPress, Solid, Outline and Brands in every icon picker (category, badge, custom field), with a pack filter. The Listings > Map Pins icon browser has a Font Awesome / Flaticon switch and the same pack filter. Used for categories (and anywhere else those pickers appear).
- **Not in git.** Flaticon's license forbids handing the icons out and the plugin is published to a public update repo, so no icon file is in the plugin or this repo. Packs are uploaded on each site: Listings > Map Pins > **Flaticon icons** takes Flaticon zips as downloaded (only each zip's `svg` folder is read; the zip's file name names the pack) or loose `.svg` files; a pack can be removed there (categories using it go back to the type's default icon). Files live in `wp-content/uploads/cd-flaticon/<pack>/<icon>.svg`, with `index.json` rebuilt after every change. The same import is a REST route (`POST /city-directory/v1/flaticon/import`, multipart `file`; `GET .../flaticon/packs`), administrators only.
- **Rebuilt, never copied** (`CD_Flaticon::clean_svg()`): only `path`, `circle`, `ellipse`, `rect`, `polygon`, `g` with numeric attributes and a numeric-only `transform` survive; scripts, styles, images, links, ids and event handlers are dropped, and an SVG with an entity declaration is refused. A one-color pin needs one-color art, so an icon with strokes, other colors, gradients or clipping is skipped and reported.
- **Names:** `030-trailer.svg` becomes `trailer` (leading number and hyphen removed); a pack is named from its zip (`4583171-farming`), and two packs with the same title are told apart by their number in the picker. A category stores `fi:<pack>/<icon>`.
- **Drawing:** lists and the picker draw the icon as a CSS mask (`.cd-flat`), so it takes the text color; a map pin draws the icon's shapes in black in the white circle, like Font Awesome ones. The pin glyph format gained an optional shape-markup form with the viewBox corner (`[w, h, "<path…>", left, top]`) in both `CD_Map_Pins::svg()` and `cdPins.svg()`.
- **Which packs:** the owner's Flaticon downloads were read on 2026-12-02. 19 zips carry Flaticon's *Free License (with attribution)* and need a credit; the owner decided not to credit, so those are not imported. The 32 packs with no license file (1,328 icons, 1 skipped for strokes) are. This is a licensing judgment recorded in the waws-hub notes, not something the code decides.
- **Code:** `includes/class-cd-flaticon.php` (new), `CD_Icons` (`is_flaticon()`, mask markup, picker data), `CD_Map_Pins` (`valid_name()`, `name_from_class()`, `glyph()`, `set_category_icon()`), `assets/js/city-directory-icon-picker.js`, `city-directory-map-pins-admin.js`, `city-directory-pins.js` (`glyphFromSvg()`), `templates/admin/map-pins.php`.
- **Checked** (no WordPress was available this session, so not in a real WordPress): `php -l` and `node --check` clean; the cleaner run over all 1,328 SVGs in the 32 packs: 1,327 accepted, 1 refused (strokes), hostile samples refused or stripped (script, `onload`, a colored fill, `<image>`, an entity); the zip importer run over the real zips with WordPress's file functions stubbed (1,327 icons, pack titles and the two "Travel" packs told apart); 40 random icons drawn as pins in headless Chromium look centered and correct; PHP and JavaScript pin drawings match; the category picker (a test page with the real script) shows the Flaticon set, the pack filter narrows to 67 icons for Coffee Shop, and choosing one stores `fi:4297020-coffee-shop/…` and shows the preview; the Map Pins browser fills a category box and draws its pin. **Not checked:** the upload form and delete form in a real admin, `wp_upload_dir()` on the live site, the front-end map and category lists with a Flaticon icon, PHP's `ZipArchive` on the live server (the form says to upload SVGs if it is missing), badge and custom-field screens.

## Phase 111 — Map Pins: Icon Browser and Inline Editing (plugin 0.73.0, done, not yet installed)

Asked for by the owner (2026-12-02), so the icon library can be reviewed at any time and categories' icons changed without opening each category.

- **Icon browser** (Listings > Map Pins): a search box over all 2,001 bundled Font Awesome Solid icons, drawn from their own SVG files (no webfont needed), showing the first 120 matches and narrowing as you type. Search matches the icon name and Font Awesome's own search words (for example "tooth", "cake"). It stays in view while you scroll the category tables.
- **Inline editing:** every category row has an icon box with a live pin preview. Click a box, then click an icon in the browser (or type a name); changed rows turn yellow; Save (at the end of any table) stores the changes. An emptied box goes back to the type's default icon; a name that is not one of the bundled icons is left as it was and a notice says how many.
- **Code:** `CD_Map_Pins::set_category_icon()` (shared with the bulk REST route), `all_icon_names()`, `assets/js/city-directory-map-pins-admin.js`; the Save handler also takes `cat_icon[post_type][term_id]`.
- **Checked:** in a real WordPress Playground: the browser lists 120 of 2,001; "tooth" finds `tooth` and `teeth-open`; clicking a category box then an icon fills it, marks the row changed and redraws the pin; Save stored scissors for Barber Shop and left a made-up name unsaved with the warning; no script errors. **Not checked:** the browser on the live site with its 227 categories, a phone-sized admin screen, searching words that only Font Awesome's list knows when its list fails to load (the names alone still work).

## Phase 110 — Map Pins by Category: Colored Pin, Black Icon (plugin 0.72.0, done, not yet installed)

Asked for by the owner (2026-12-02): bring over the custom pins each category had in GeoDirectory, and make "new category, new pin with an icon" a process that is repeated whenever a category is added to any type. The pin shapes and colors are the owner's four SVG files (blue businesses `#002868`, green events `#006837`, orange non-profits `#ff6700`, red points of interest); the icon is a solid black glyph in the white circle (the style of the owner's "Icons-Map-Markers" pictures).

- **Setting** (`cd_pin_style`): "classic" (default, so no site changes unless it chooses) or "icon". With "icon", every map pin is drawn as the owner's teardrop in the type's color with the category's icon.
- **Where the icon comes from:** the category's existing Icon field (stored as `fa-solid fa-NAME`). A category with no icon of its own uses its type's default icon (Business `store`, Event `calendar-days`, Non-Profit `hand-holding-heart`, Point of Interest `landmark`), so a new category never gets a broken or missing pin. A category Image still wins over everything, and a category Color replaces the type color for that category.
- **Where it is set:** Listings > Map Pins (`includes/class-cd-map-pins.php`, `templates/admin/map-pins.php`): the style, each type's color and default icon, and every category with its pin drawn and a count of categories with no icon of their own. Colors and default icons are stored in `cd_type_pins`.
- **In bulk (the repeatable process):** admin-only routes `GET /city-directory/v1/pins/categories?post_type=`, `POST /city-directory/v1/pins/category-icons` (`post_type`, `items: [{slug, icon}]`; an empty icon clears it; unknown icons or categories are skipped and reported) and `GET /city-directory/v1/pins/icons?q=` (search icon names). Process notes live in the waws-hub repo, `docs/map-pins.md`.
- **How the pin is drawn:** `assets/js/city-directory-pins.js` builds the pin as an SVG data URL in the browser; `CD_Map_Pins::svg()` draws the same pin for the admin page. The bundled Font Awesome Solid 7.3.1 SVG files (CC BY 4.0, `assets/vendor/fontawesome-solid-svg`, licence included) supply the icon shapes; only the icons in use are sent to the page (`cdSettings.pinGlyphs`).
- **Checked:** in a real WordPress Playground: the page's settings carry the style, the four type colors and icons, and only the glyphs in use; markers carry the category's icon or color as expected; the three REST routes set two icons, skipped an unknown icon and an unknown category, and reported the right per-category result; the Map Pins screen renders with its type and category tables. Syntax checks on all PHP and JavaScript. **Not checked:** the pins on a real Google map (no Maps key in the dev environment; to be checked on wearegoliadtx.com after install), the pins on a phone, the Event, Non-Profit and Point of Interest types (no categories yet).

## Phase 109 — Sky Blue Accent Lines (theme 1.3.9, done, not yet installed)

Asked for by the owner (2026-12-02): accents on the borders between sections and on the map's filter bar. Brass gold, Texas red, sky blue and sage green were tried at 4px on the live home page (browser only, nothing saved); the owner then asked to see sky blue at 1px and chose it.

- **`style.css`:** one variable, `--cd-line-accent: #4a90c8`. A 1px line along the top of each front page band (`.cd-band`), a 1px line along the bottom of the map band (`.cd-band-map`), and a 1px border on the map's white rounded filter bar (`.cd-map-filters`, so it follows the curve).
- **Checked:** the same rules injected in the browser (not saved) on the live home page: the lines show between the sections and on the filter bar; the red pins, the other map buttons and the bottom menu are unchanged. **Not checked:** on a phone, on the About Us, FAQ and Contact Us pages (they have no bands), or after install.
- **Not added (offered, not chosen):** a short bar under the section headings, the active bottom-menu tab line, a line on the listing cards, link hover color.

## Phase 108 — Map Look: a Choice of Google Map Styles (plugin 0.71.0, done, not yet installed)

Asked for by the owner (2026-12-02): can the Google map have a custom design? Four options were rendered on the live site's map and the owner chose option 2, Navy. Built as a setting so any city site can pick a look.

- **Setting** (Listings > Settings > "Map Look", `cd_map_style`): Google's default (the default, so no site changes unless it chooses), Light and Quiet, Navy (the site's colors), Midnight (dark), Heritage Paper (warm), or Custom, with a "Custom Map Style" box (`cd_map_style_custom`) for a style pasted in Google's JSON format (for example from Google's Map Styling Wizard). A Custom style that is not valid JSON falls back to Google's default.
- **How it works** (`includes/class-cd-map-styles.php`, `class-cd-assets.php`, `city-directory-map.js`, `city-directory-listing-form.js`): the maps use classic pins and no Map ID, so Google's standard `styles` option applies. The chosen style list goes to the page as `cdSettings.mapStyles`; the site maps and the pin-picker map in the listing form use it. The clustering, filters, Satellite button and pins are unchanged.
- **All looks except Google's default hide Google's own business icons** (the orange restaurant and shop icons), so the directory's pins are the only ones; Google's labels for streets, parks and places stay.
- **Not changed:** Google's own newer way of styling (a Map ID with styles made in the Google Cloud console) is not used and would need setup in the owner's Google account and a switch to newer pins.
- **Checked:** the four looks rendered on the live wearegoliadtx.com map in the browser (nothing saved) and compared; in a real WordPress Playground: the setting shows its six choices and the Custom box, saves, and the page's `cdSettings.mapStyles` has 13 rules for Navy and none for Google's default. Syntax checks on the PHP and JavaScript. **Not checked:** the new setting driving the real Google map (the dev environment has no Maps key; to be checked on wearegoliadtx.com after install), the listing form's pin-picker map, a Custom style pasted from the Styling Wizard.

## Phase 107 — No Red Border on the Bottom Menu Pop-up (theme 1.3.8, done, not yet installed)

Asked for by the owner (2026-12-01), a few hours after Phase 105 added it: remove the red border around the bottom menu's pop-up (Menu, Listings, Add). The pop-up is back to no border; the rule is gone from `style.css`. Nothing else in 1.3.7 changes.

## Phase 106 — Page Header Image Block (plugin 0.70.0, done, not yet installed)

Asked for by the owner (2026-12-01), option 2 of two offered: a block for any image they choose as a page header, with the page title over it like the About Us, FAQ and Contact Us pages, **not tied to a listing** (the Featured Listing block only ever shows a listing's own photo).

- **Block "CD: Page Header Image"** (`city-directory/page-header`, `src/blocks/page-header/`): choose any image from the Media Library; the headline over it is the page's own title unless a Headline is typed; optional line of text, button (label and link, both needed) and text position (left, center, right); image shape (wide banner 21:9 by default, panorama 2:1, 16:9, 3:2, 4:3). New blocks default to full width.
- **Same look as the Featured Listing header:** the markup and classes are that block's (`cd-featured-listing`, `cd-featured-media`, `cd-featured-overlay`...), so the dark gradient, the text slide-in and the theme's rules for a header image at the top of a page (flush under the site header, no white gap, the page's own title heading hidden) apply with no theme change. The picture is not a link, so it does not zoom on hover. The image's alt text comes from the Media Library.
- **No image chosen:** nothing shows on the page; in the editor a "Choose an image" panel shows instead.
- **Checked:** in a real WordPress Playground (plugin and theme loaded; an image in the Media Library): on a page the block shows the full-width 21:9 image, the page's title as the headline ("Header Test"), the line of text, the button, and the image's alt text; a block with no image shows nothing; in the block editor the preview shows the same with the page title (the page ID is passed to the preview) and the sidebar has Replace the image, Remove, Shape, Headline, Line of text, Button label, Button link and Text position. **Not checked:** on wearegoliadtx.com itself, the picker's upload flow for a brand-new image, a phone-sized view, the Divi builder (no Divi module for this block).
- **Not added on any page yet:** the pages that have no header image today (Web Services, Terms and Conditions, Search, Log In...) are left as they are until the owner picks images.

## Phase 105 — One Button and Form Look Everywhere; 404 and Empty Search in the Site's Look (theme 1.3.7, done, not yet installed)

From the owner's read of the public pages of We Are Goliad TX (2026-12-01): no fully rounded (pill) buttons anywhere; the Contact Us and Web Services forms should match the site's navy buttons; the 404 page and an empty search result should look like the rest of the site, not the WordPress default.

- **No pill buttons** (`style.css`): the WordPress button block (`.wp-block-button__link`, `.wp-element-button`), which defaults to fully rounded and is used on About Us and Register, and the "View all" link are now 4px, the same as the site's other buttons. **Left alone:** the round carousel arrows and dots, the map type switches' white rounded bar, and the featured block's name tag: controls and labels, not text buttons.
- **Ninja Forms** (Contact Us, Web Services): the Submit button is the primary color with white text and 4px corners (it was dark grey and square); the fields are white with a thin grey border and 3px corners (they were light grey and square).
- **404 and empty search** (`404.php`, `style.css`): the default WordPress extras (Most Used Categories, Archives drop-down, recent posts, tag cloud) are gone. The page now has a short message, the styled search box, and buttons to the home page and every directory type that has a listing page. The empty search result uses the same styled search box.
- **Pop-up border:** a 1px red border on the bottom menu's pop-up was added here and **removed again in Phase 107** (theme 1.3.8).
- **Checked:** the new rules injected in the browser only (not saved) on the live Contact Us, Web Services, About Us and Register pages: buttons rgb(0, 33, 71), white text, 4px; fields white, 1px #ccc, 3px. The 404 page and an empty search in a real WordPress Playground with this theme and the plugin: no default widgets, navy 4px Search button, buttons for Home, Businesses and Events. **Not checked:** the 404 page on the live site (it needs the theme installed), a phone-sized 404, the Ninja Forms error and success messages.
- **Not in this phase:** header images on pages without one (left without on purpose), a block for a single image with the page title over it (open question to the owner), linking Terms of Service and Privacy Policy (needs live menu and setting changes, listed for the owner's go).

## Phase 104 — The Search Box Is Always Used for Categories, Tags and Custom Post Types (plugin 0.69.2, done, not yet installed)

Asked for by the owner (2026-12-01): no threshold. Phases 102 and 103 switched a list to the search box only above 8 options; the owner wants it to be the standard.

- **Change** (`src/shared/display-controls.js` rebuilt into `build/blocks/*`, `assets/js/city-directory-shortcode-builder.js`): in the block sidebar and the Shortcode Builder, every list whose source is categories, tags or custom post types is a search box with the picks as tags (Choices.js in the Builder, `FormTokenField` in the sidebar), however few options it has. The 8-option threshold is gone.
- **Left as checkboxes on purpose:** badges (Claimed, Featured, New) and layouts: small fixed sets that do not grow with the directory.
- **Still not covered:** the Divi modules (categories, tags and custom post types are plain text boxes for comma-separated slugs; a picker there would be a custom Divi control, not built).
- **Checked:** in a real WordPress Playground with only 4 categories (under the old threshold): in the Shortcode Builder, Categories and Tags are search boxes and only badges and layouts are checkboxes, and picking Bakery gives `[cd_listings categories="bakery"]`; in the block editor sidebar, Categories and Tags are search boxes and only the badges are checkboxes. **Not checked:** the Builder's pop-up inside the block and classic editors, a phone-sized admin screen.

## Phase 103 — Shortcode Builder: Long Lists Become a Search Box With Tags (plugin 0.69.1, done, not yet installed)

Asked for by the owner (2026-12-01), as a follow-on to Phase 102: "when the tags list grows it too will need that searchable multi select... change anywhere such a multi select will be needed."

- **Already covered by Phase 102:** the block sidebar's Tags list uses the same control as Categories, so it turns into the search box by itself once it passes 8 tags.
- **Shortcode Builder** (`assets/js/city-directory-shortcode-builder.js`, `includes/class-cd-shortcode-builder.php`, `assets/css/city-directory-admin.css`): a multi-choice list with more than 8 options (the categories, tags and custom post types lists) is now a search box with the picks shown as tags with an x, using Choices.js (the picker of the Add a listing page, its files now also loaded here). Short lists stay as checkboxes. The generated shortcode is the same (`categories="a,b"`). Names are decoded, so `Arts &amp; Culture` reads as text.
- **Looked at and left alone:** the Add a listing form (it has Main and More categories as searchable pickers already and no tags field); "Show for packages" and badge lists (a handful of items); a custom field's own checkbox options (typed in by the admin); the Google Places import category list (it needs "tick all" and "tick none"); the Divi modules, whose categories, tags and custom post types settings are plain text boxes for comma-separated slugs (a proper picker there would be a custom Divi control; **not built**).
- **Checked:** in a real WordPress Playground (plugin loaded from a zip, 15 Businesses categories): the Shortcode Builder shows the Categories search box; typing "Art" lists Artist, Art Gallery and Arts & Culture; picking Arts & Culture and Bakery gives `[cd_listings categories="arts-culture,bakery"]`; the drop-down is not cut off by the box; the short lists on the same screen stay as checkboxes. **Not checked:** the Builder's pop-up inside the block editor and the classic editor, a phone-sized admin screen, a type with a long Tags list.

## Phase 102 — Block Sidebar: Long Lists Become a Search Box With Tags (plugin 0.69.0, done, not yet installed)

Asked for by the owner (2026-12-01): the Categories list in the Listings block's sidebar was a very long column of checkboxes (every category of the type), and should work like the category fields on the Add a listing page.

- **Change** (`src/shared/display-controls.js`, rebuilt into `build/blocks/*`): a multi-choice list with more than 8 options (the categories, tags and custom post types lists) is now a search box ("Type to search") with the picks shown as tags with an x, using WordPress's own `FormTokenField`. Only names from the list can be added. (Phase 104 removed the 8-option threshold: those lists are always the search box; badges and layouts stay checkboxes.) Saved values are unchanged (comma-separated slugs), so blocks already on a page keep their picks. Two terms with the same name get their slug in brackets so they can be told apart.
- **Also fixed:** category names showed as `Arts &amp; Culture`; the sidebar now decodes them to text.
- **Affects:** every block that uses the shared sidebar (Listings, Featured Listing, Map, Categories, Tags, Favourites, Recently Viewed, Search Form), so all eight built files changed.
- **Checked:** in a real WordPress Playground block editor (plugin loaded from a zip, 15 categories in the Businesses type): the sidebar shows the search box in place of the checkbox column; typing "Art" lists Art Gallery, Artist and Arts & Culture; picking Arts & Culture and Bakery stores `arts-culture,bakery` in the block; text not in the list is refused. **Not checked:** a block saved before this change reopened in the editor, the phone-sized editor, and the Divi modules (they use their own fields and were not touched).
- **To reach a site:** version 0.69.0 (no database change, `CD_DB_VERSION` unchanged); sync the plugin mirror, then update the plugin on the site.

## Phase 101 — Phone Map Switches Clear of Google's Buttons (theme 1.3.6, done, not yet installed)

Found on the live site after Phase 100 was installed (2026-11-30): on a phone the type-switch bar along the bottom of the map covered Google's street view (pegman) button.

- The bar now stops 68px short of the right edge on a phone (`right: 68px`, no max-width), so the street view and camera buttons stay free; the checkboxes wrap to two rows.
- **Checked:** the rule injected into the live page on an iPhone 13 width (nothing saved): the bar ends at x = 322 of 390 and the street view button (x = 340) and camera button are fully visible; desktop untouched (the bar sits top center, clear of Google's Map/Satellite at x = 10 to 178 and full screen at x = 1250). **Not checked:** after install, Safari, Firefox.

## Phase 100 — Front Page Map Fills Its Section With the Type Switches Inside It; Bottom Menu Dividers (theme 1.3.5, done, not yet installed; stacked on Phase 99)

Asked for by the owner on 2026-11-30.

- **Map section** (`inc/home-bands.php`, `style.css`): a front page band that is only a map block (a heading and the map) becomes the map itself: the "Locations Map" heading is left out at display time (the page's saved content is not changed), the band has no padding, no tint and no corner rounding, the map runs the full width of the page and is 520px tall (420px on a phone). It does not count in the light/gray alternation, so the band after it (Categories) is gray. Switch off with `add_filter( 'we_are_city_directory_theme_front_map_band', '__return_false' )`.
- **Type switches inside the map:** the Businesses / Non-Profits / Points of Interest / Events checkboxes (with their counts) float in a white rounded bar at the top center of the map, clear of Google's own Map/Satellite and full-screen buttons; on a phone the bar sits along the bottom, above the Google attribution. Navy checkboxes.
- **Bottom menu dividers:** a 1px white line between the buttons of the bar (`li + li`, left border), and a 1px white line between the items of an open pop-up (top border).
- **Checked:** `php -l`; `functions.php` line count compared. Throwaway WordPress with the live home page's saved markup: six bands, the map band is full width (1300 and 390 px), the heading is gone, the switches sit inside the map (237 by 37px at the top center on desktop, along the bottom on the phone), the Categories band is gray, no sideways scroll, no script errors. The divider rules injected into the live site in a headless browser (nothing saved): the bar's buttons 2 and 3 have a 1px white left border, and the five pop-up items have 1px white top borders (not the first), at 1300 and 390 px. **Not checked:** the map with real Google Maps under the switches in the live page (the test site has no key; Google's controls are at the corners), after install, Safari, Firefox.

## Phase 99 — Less White Under the Header Image on About Us, FAQ and Contact Us (theme 1.3.4, done, not yet installed)

Found by checking the live About Us page (2026-11-30), then asked for by the owner ("tighten the gap on those pages").

- **Cause:** a page that starts with the featured header image had the block's own 24px bottom margin plus a 32px spacer block after it: about 56px of white before the first heading (more on a phone).
- **Fix (theme only, no page content edited):** on a page whose first block is the featured block, the block's bottom margin is 0 and the spacer block right after it is hidden. The heading's own space is what remains.
- **Result, measured from the image's bottom edge to the first text:** About Us 76 to 20px, FAQ 96 to 40px, Contact Us 75 to 16px on a desktop; 108 to 52, 128 to 72 and 107 to 48px on an iPhone 13 width (the phone keeps a little more from stacked columns).
- **Checked:** the three live pages' saved block markup (read through the REST API) in a throwaway WordPress with the new theme: gaps as above, spacer hidden, no sideways scroll, no script errors; `functions.php` line count compared. **Not checked:** the live site after install, other pages that start with the header image, Safari, Firefox.

## Phase 98 — Featured Block: Name Over the Image, Bottom Right; No White Gap Under It (plugin 0.68.0, theme 1.3.3, done, not yet installed)

Asked for by the owner on 2026-11-30: the business name under the featured image should be subtle, over the image in the bottom right, and the white gap it leaves should go, so the first section sits flush under the featured block.

- **New setting "Title position"** on the Featured Listing block (`title_position`): **Over the image, bottom right** (the new default) or Under the image (the old layout). Over the image, the name is a small dark pill (white text, 55% black, rounded) 16px from the right and bottom edges (10px on a phone); it is taken out of the flow, so nothing is left under the image. The block's Featured badge stays top left. Every featured block, including the archive pages' header and the front page's, takes the default; a block set to "Under the image" keeps the old look.
- **Front page (theme 1.3.3):** the spacer blocks are now dropped everywhere (the bands' own padding replaces them) and the block's bottom margin is 0, so the first gray band starts exactly at the image's bottom edge.
- **Archive pages:** the header image's title moves onto the image the same way; the usual 24px before the page title and search form stays.
- **Checked:** `php -l`; throwaway WordPress with the live home page's saved markup: the gap between the image and the first band is 0px at 1300 and 390 px, the name is inside the image 16px (desktop) and 10px (phone) from the corner, no sideways scroll, no script errors; the Events archive header shows the same pill and 24px to its title. **Not checked:** the live site (its photos: a pale photo corner may need a darker pill), the block editor's new setting control, a very long business name on a phone, Safari, Firefox.

## Phase 97 — Card Title Clear of the Favourite Button; Empty Maps Open on the Town (plugin 0.67.2, done, not yet installed)

Found on the live site with a test event (2026-11-29): an event with no photo and no address.

- **Card with no photo:** its favourite button sits in the corner over the card itself, and the title ran under it. The title now keeps 44px clear on the right (`.cd-listing-card:not(:has(.cd-card-media)) h3`). Cards with a photo are unchanged.
- **Map with no pins:** an Events or Non-Profits page whose listings have no map pin opened zoomed out to the whole United States. It now opens on the middle of the site's listings (`CD_Locations::map_center()`: the average position of every listing with a public pin, across all types, kept six hours, ten minutes when there are none), at the town zoom (12). A map with its own pins is unchanged; a site with no pins anywhere still falls back to the US view. The value reaches the map script as `cdSettings.defaultCenter`.
- **Checked:** `php -l`, `node --check`; throwaway WordPress: `cdSettings.defaultCenter` on the Events page is the town's position; a no-photo event card's title wraps clear of the favourite button (padding 44px, no overlap). **Not checked:** the map itself opening on the town (the throwaway site has no Google Maps key; the live site does), a site whose listings are spread across several towns, Safari, Firefox.

## Phase 96 — The Events Calendar Gets a Navy Frame (plugin 0.67.1, theme 1.3.2, done, not yet installed; stacked on Phase 95)

Asked for by the owner on 2026-11-29 (a screenshot of the home page calendar: all white and light gray): more contrast, perhaps with the site's navy for borders.

- **Frame:** the calendar has a 2px border in the primary color (the site's navy) with 12px corners and a soft shadow.
- **Month bar:** "« Prev  November 2026  Next »" sits in a band of the primary color, in white.
- **Weekday row:** a pale tint of the primary color, navy uppercase text, a navy rule under it.
- **Cells:** grid lines are a tint of the primary color (not plain gray); the empty days are a cool pale gray; day numbers are navy; **today** is a tinted cell outlined in navy with its number in a navy round badge; events are navy chips that turn flag red on hover and carry the full name as a tooltip (`title`).
- **Theme 1.3.2:** the calendar is taken out of the theme's soft-card rule (Phase 93), which had removed its border. A site with another theme gets the same look from the plugin.
- A stray white strip under the last row (a theme's table margin) is removed.
- **Checked:** throwaway WordPress with the live home page's markup and the navy primary color: November (with today) and December (with events) at 1300 and 390 px; no sideways scroll, no script errors; `functions.php` line count compared. **Not checked:** the live site, Safari, Firefox; the phone view keeps its small truncated event chips (unchanged).

## Phase 95 — Events: Date on the Cards, Finished Events Hidden From "Upcoming", a "When" Tile (plugin 0.67.0, done, not yet installed)

Found by checking the Events pages with real event listings in a throwaway WordPress (2026-11-29), then asked for by the owner ("fix all three").

- **Date and time on event cards** (`CD_Events::card_when()`, `templates/listing-card.php`): a calendar icon and "Sat, Dec 5 · 5:00 pm" right under the name; a multi-day event reads "Dec 3 – Dec 5"; an all-day event shows just the date; a recurring event shows its **next** date with "· Repeats weekly" (or daily or monthly). A listing with no event date shows nothing. Both card builders (`CD_Listing_Card`, `CD_Search::hydrate_row`) pass `event_when`.
- **Finished events are left out of the "Upcoming" sort** (`CD_Search::query()`): an event is finished the day after its last day (for a recurring one, after its last repeat date); undated events stay, last. The other sorts (Newest, Name...) still list everything, so past events can be found. The Upcoming sort itself now judges "finished" by day, not by minute (`CD_Sorting::order_by_sql()`), so an all-day event today sorts first instead of last.
- **A "When" tile on an event's page** (`CD_Listing_Page::info_tiles_html()`): a calendar icon, the label "When" and the full text ("December 12, 2026, 8:00 am – 12:00 pm — Repeats weekly until January 30, 2027") as the first tile under the photo. The plain blue line at the top of the sidebar is gone; the `[cd_listing_event_details]` tag is unchanged.
- **Checked:** `php -l`; throwaway WordPress with eight events (one-time, weekly with an end date, multi-day, all-day today, undated, an ended weekly class, a past one): the Upcoming list shows six (soonest first, today's all-day event first, the two finished ones hidden, undated last), Newest and Name list all eight; the cards show the right dates at 1300 and 390 px; the event page shows one "When" tile and no old line; no sideways scroll, no script errors. **Not checked:** the live site (there are no events yet), the calendar block's own list, a map-only events display, a very long date line on a phone, Safari, Firefox.

## Phase 94 — Blue Bottom Menu; Blue Category Tiles (theme 1.3.1, done, not yet installed)

Asked for by the owner on 2026-11-29, after seeing the home page's Categories block in the new style: the bottom menu should be the same blue as the header with the text adjusted to match, and the category tiles should be the same blue as the buttons in the other sections.

- **Bottom menu:** the bar's background is the primary color (the header's navy), the labels are white, the current page or the open pop-up is bold with a red line on top of its button, and the pop-up lists are blue with white text and a lighter hover. (This is the "all screens" bottom-menu mode this site uses; the "phones only" mode is not restyled.)
- **Category tiles:** filled with the primary color, white names, counts and descriptions a little softer, icons white; red on hover and focus like the buttons; the solid click outline from Phase 92 stays.
- **Checked:** the new rules injected into the live pages in a headless browser (not saved): the bar and the header both compute to `rgb(0, 33, 71)`, labels white, the Listings pop-up opens blue with five white items and the current item marked with the red line, at 1300 and 390 px; the category tiles compute to navy with white text. `functions.php` and `readme.txt` line counts compared. **Not checked:** after install, the "phones only" mode, a category with its own color or image, Safari, Firefox.

## Phase 93 — Less White: Gray Bands, Soft Cards, Filled Buttons; Crisper Listing Pages (theme 1.3.0, done, not yet installed; stacked on Phase 92)

Asked for by the owner on 2026-11-29: too much white; from three previews (A Soft Warm, B Navy Bands, C Texas Sand and Red) the owner chose **A's look for the home page with gray in place of the cream, and B's look for the listing page**.

- **Home page bands** (`inc/home-bands.php`): when the front page is shown, each heading and the blocks after it, up to the next heading, are wrapped in a full-width group; every other group has the gray tint (`#e9ecef`). Spacer blocks inside a band are dropped (the band's padding replaces them). Done at display time through the `the_content` filter on the raw block markup: **the page's saved content is not changed**, so no live page edit is needed. A page that already has its own `cd-band` groups is left alone; `add_filter( 'we_are_city_directory_theme_front_bands', '__return_false' )` turns it off.
- **Cards** (listing cards, category tiles, the events calendar): white, no border, 14px corners, a soft shadow (stronger on hover). **Buttons** (`.cd-button`, "All Businesses" and the other view-all links): filled in the primary color, pill shaped, red on hover.
- **Listing pages (B):** info tiles and pills white with a thin border and small corners; Get Directions, the claim and contact buttons red with 4px corners; the claim, contact and report boxes pale blue (`#eaf0f7`).
- All of it is CSS variables at the end of `style.css` (`--cd-band-tint`, `--cd-accent`, `--cd-mist`, `--cd-card-radius`, shadows); the red is the flag red `#bf0a30`.
- **Checked:** throwaway WordPress with the live home page's saved block markup (read through the REST API): six bands, alternating tinted and plain, edge to edge at 1300 px, no sideways scroll, no script errors; a listing page and the Businesses archive checked (card border 0, 14px corners, shadow). `functions.php` and `readme.txt` line counts compared. **Not checked:** the live site (its navy primary color, the real Non-Profits block hiding when empty), a phone, the Events and Points of Interest pages, Safari, Firefox.

## Phase 92 — Category Tiles Get the Listing Cards' Click Outline (plugin 0.66.7, done, not yet installed)

Asked for by the owner on 2026-11-29 (a screenshot of the Categories block on the home page: a clicked tile had a thin dotted outline and a changed border).

- A clicked or focused category tile (`.cd-category-item a:focus`) now gets the same outline as a listing card: a solid 2px line in the primary color, 2px out. The theme's thin dotted outline and the border-color change on focus are gone for these tiles; hover still colors the border as before.
- **Thin border all round (David, 2026-11-29):** the tiles' thicker top border (3px, in the category's color, light grey by default) is gone; every edge is the same 1px light grey. A category's own color still shows on its icon and, on hover, the border.
- **Checked:** throwaway WordPress, `[cd_categories]` with four tiles: the focused tile computes to `solid 2px rgb(24, 95, 165)` with a 2px offset and keeps its light border. **Not checked:** the live site (primary color navy there), a category carousel layout, Safari, Firefox.

## Phase 91 — Room Under the Last Thing on a Page When There Is No Footer (theme 1.2.14, done, not yet installed)

Follow-up to Phase 90, offered and accepted by the owner on 2026-11-29: with the footer band gone, the last line of a page (such as "Report this listing") sat flush against the top of the fixed bottom bar.

- A page with no footer element (`body:not(:has(#colophon)) #page`) gets 2rem of padding at the bottom. The body's own padding that keeps the content clear of the bar is unchanged, so the gap is added on top of it. A page that does have a footer menu is unchanged.
- Browsers without `:has()` simply keep the old spacing.
- **Checked:** throwaway WordPress with no footer menu: the page's bottom padding is 32px (2rem), no sideways scroll at 390 px; `functions.php`, `footer.php` and `readme.txt` line counts compared. **Not checked:** the live site (with the real bottom bar), Safari, Firefox.

## Phase 90 — Footer Credit Line Removed (theme 1.2.13, done, not yet installed)

Asked for by the owner on 2026-11-29 (a screenshot of the footer: "Proudly powered by WordPress | Theme: We Are City Directory Theme by We Are City Hubs.").

- **`footer.php`:** the credit line is removed. The footer element is now drawn only when a footer menu is assigned (Appearance > Menus > Footer); a site with none (We Are Goliad TX unassigned its footer menu on 2026-11-27) has no footer band at all, so the page ends after its content, above the fixed bottom bar (which already has its own spacing).
- A site that wants the credit back would add it in a child theme or a footer menu item.
- **Checked:** `php -l`; throwaway WordPress with no footer menu (no footer, no credit) and with a footer menu (footer and menu drawn, no credit); `functions.php` and `readme.txt` line counts compared. **Not checked:** the live site (the bottom bar's spacing there), Safari, Firefox.

## Phase 89 — Visited Links Keep Their Color (theme 1.2.12, done, not yet installed)

Asked for by the owner on 2026-11-29: the purple of visited links (card titles most of all) was not liked; option 1 of the choices offered was picked: a visited link looks the same as an unvisited one.

- **Cause:** the theme's stock `a:visited { color: #800080 }` rule. Because it is more specific than the plugin's `.cd-listing-card-link { color: inherit }`, it turned every visited card title purple.
- **Fix:** the rule is removed (theme only, no plugin change). A visited link now keeps whatever color it has when unvisited: the primary color for ordinary links, the card's own text color for card titles.
- **Checked:** throwaway WordPress with the Sweetheart Boutique page opened first, then the slider: its card title shows the same dark grey as the unopened cards. `functions.php` and `readme.txt` line counts compared before committing. **Not checked:** the live site, Safari and Firefox, a site on another theme (a different theme keeps its own visited colors).

## Phase 88 — A Focused Card's Outline Is No Longer Cut Off in a Card Slider (plugin 0.66.6, done, not yet installed)

Seen by the owner on 2026-11-29 on the live home page: clicking a card in the slider showed the bolder border on the left, right and bottom but not the top.

- **Cause:** a clicked card is `:focus-within`, which draws a 2px outline with a 2px offset (4px outside the card). The slider's row scrolls sideways (`overflow-x: auto`), which also clips anything outside it vertically, and it had room only at the bottom (4px).
- **Fix:** the row has 6px of padding all round, with a matching negative margin so the cards keep their width and position, and `scroll-padding-inline: 6px` so snapping still puts the first card where it was. The outline now shows on all four sides. Other card layouts (grid, list) were not clipped and are unchanged.
- **Checked:** throwaway WordPress, 4-card slider: a focused first card shows its outline on all four sides; the card's left edge stayed 44px from the slider's edge (as before the change), scroll position 0. **Not checked:** the live site, scrolling to later cards, touch snapping.

## Phase 87 — Phone and Email Tiles Show Only Their Name, With a Copy Button; Description Before the Photos (plugin 0.66.5, done, not yet installed)

Asked for by the owner on 2026-11-29 (after checking the listing page on a phone).

- **Phone and email tiles** (like website and social links before them) show the icon and the field's name ("Phone", "Email") and no number or address. Tapping the tile opens the dialer (`tel:`) or the mail app (`mailto:`).
- **Copy button** beside each phone and email tile (`.cd-info-copy`, `city-directory-listings.js`, `initCopy()`): copies the value and shows it in the tile for 5 seconds, so it can be read or selected too; where the browser blocks copying it still shows the value and says so to screen readers (a live region, "Copied: ..."). It needs the page to be secure (https) for the clipboard; the older copy command is the fallback.
- **Hours and price range** tiles still show their values (they have nothing to open).
- **Description first:** on the listing page the description now comes before the photos. The photos (thumbnails or slider) sit under the description in the same column, beside the sidebar.
- **Checked:** `php -l`, `node --check`; throwaway WordPress with real browser clicks: the tiles read Phone, Website, Email with the right `tel:` and `mailto:` links, the copy button put the number on the clipboard and showed it, it went back to "Phone" after 5 seconds, no JS errors, no sideways scroll at 390 px; the photos followed the description. **Not checked:** the live site, a real phone's copy behavior, Safari, a screen reader.

## Phase 86 — Listing Name Over the Photo; Badge and Pills on One Row; Tiles Fit Their Text (plugin 0.66.4, done, not yet installed)

Asked for by the owner on 2026-11-29 (a screenshot of Didi's Cookie Jar).

- **The listing name is the page's h1, drawn over the photo** in the same centered white-on-dark style as the featured block's headline on About Us and Contact Us (the `cd-featured-overlay` classes, so the slide-in and the shadow match). A listing with no photo keeps its h1 in the header.
- **Under the photo, one row:** the badges (the Featured badge keeps its place) and the category pills side by side, wrapping on a narrow screen. With no badge the pills simply start the row. The rating stars, if on, join the same row.
- **Tiles are as wide as their text needs** (phone, website, email...): a wrapping row instead of equal columns, so no empty white space to the right of the text. A long email still wraps inside its tile on a narrow screen.
- **Checked:** `php -l`; throwaway WordPress, desktop 1440 (with a Featured badge and without one) and phone 390, no sideways scroll, one h1 per page. **Not checked:** the live site, a very long listing name over a small photo, a ribbon-style badge position.

## Phase 85 — No Border on Featured Cards; Card Slider Arrows Outside, Bare Chevrons (plugin 0.66.3, done, not yet installed)

Asked for by the owner on 2026-11-29, after Phase 84 was live and seen in a card slider.

- **Featured cards have no border or outline of their own** any more; the Featured badge is the only sign. (Phase 84's `--cd-featured-color` still colors the badge and the old `.cd-featured-badge` label.)
- **Card slider arrows** (a Listings block set to Carousel) sit outside the row of cards, in side gutters (44px; 30px on a phone), as a bare chevron in the primary color with no circle. They were round buttons over the cards' edges, with a typed `‹` `›` that sat off-center.
- **The chevrons are drawn with CSS** (two turned borders) on every slider arrow, so they are centered whatever the font. The listing page's photo slider keeps its round white arrows over the photo, now with the drawn chevron.
- **Checked:** `php -l` n/a (CSS only); throwaway WordPress, a 4-card carousel at 1300 and 390 px: arrows outside the cards, no circle, card border computes to the ordinary grey, badge still red. **Not checked:** the live site, autoplay or touch swipe, the photo slider's look.

## Phase 84 — Featured Badge and Featured Card Border Share One Color (plugin 0.66.2, done, not yet installed; stacked on Phase 83)

Asked for by the owner on 2026-11-29: the gold of the Featured badge and of the featured cards' border should be the red of the Texas flag on We Are Goliad TX.

- The featured card's border (and the old `.cd-featured-badge` label) was a fixed gold in the stylesheet. It now reads `--cd-featured-color`, which the plugin sets to the Featured badge's own background color (`CD_Assets::featured_color()`, from Listings > Badges > Featured). One setting changes both. A site that never changed the badge keeps the gold (`#f5a623`).
- The color itself is per site, in that site's database, not in git: on We Are Goliad TX the Featured badge is set to `#BF0A30` (the Texas flag's red) with white text.
- The rating stars keep their gold.
- **Checked:** `php -l`; throwaway WordPress with the badge set to `#BF0A30`: the card border, its 1px outline and the badge all computed to `rgb(191, 10, 48)`. **Not checked:** the live site.

## Phase 83 — Link Tiles Show Only Their Name; Address Under the Map (plugin 0.66.1, done, not yet installed)

Asked for by the owner on 2026-11-29, after Phase 82 was live.

- **Link tiles** (website, Facebook, Instagram, X, TikTok, any URL field): the icon with the field's name ("Facebook", "Website") and no address text and no small label line. The whole tile is still the link. Other tiles (phone, email, hours status, price range) are unchanged.
- **Address** is out of the tiles and sits under the map in the sidebar (`CD_Listing_Page::address_html()`): a location pin and the address, linking to directions when the listing has a map pin. A private address shows only its area line. It shows even when there is no map.
- **Checked:** `php -l`; the throwaway WordPress (desktop 1440 and phone 390, no sideways scroll). **Not checked:** the live site.

## Phase 82 — Listing Page Header: Full-Width Photo, Category Pills, Contact Tiles (plugin 0.66.0, theme 1.2.11, done, not yet installed)

Asked for by the owner on 2026-11-29 (a screenshot of The Sweetheart Boutique): the photo should run full width like the featured block, with the favourite button in its bottom-right corner and the title under it; categories should be pills, and the website, email, phone and other details should be designed, not raw links.

- **`templates/single-listing.php`:** the main photo (or the type's default image) is a full-width header, cropped 21:9 (4:3 on a phone), `CD_Listing_Page::hero_html()`. The favourite button sits in its bottom-right corner. The title, badges, stars and category pills follow, then the tiles, then the content and sidebar as before. A listing with no photo at all keeps the favourite button beside its title.
- **Categories** are rounded pills (`category_pills_html()`), each linking to its category page, in the site's primary color.
- **Tiles** (`info_tiles_html()`): address (links to directions), open/closed status, then every short field in form order (phone, email, website, Facebook, X, Instagram, TikTok, price range...) as an icon, a small label and the value. A tile with a link is clickable all over. Icons come from the field's own icon setting, else by field (social brands) or type (phone, envelope, globe). `CD_Custom_Fields::info_items()`; the same show-on-page and show-if rules as before.
- **Sidebar** now holds only the map, directions, the weekly hours table, long fields (text areas, video, images), claim, contact and report. `render_values()` takes a new `$kinds` argument (`all`, `inline`, `block`).
- **Photos:** the photo row below no longer repeats the main photo (`gallery_html( $post, false, true )`), in either photo style.
- **Theme 1.2.11:** the page itself is no longer narrowed; the photo fills the width and `.cd-listing-body` (title to the end of the page) keeps the content width. On another theme the plugin's own CSS breaks the photo out to the full browser width.
- **Checked:** in a throwaway WordPress (SQLite) with a real photo: desktop 1440 and phone 390 screenshots, no sideways scroll, favourite button 16px from the photo's bottom-right corner, listing with no photo, slider style, no PHP notices. `php -l` on every changed file; `git diff --stat` compared (no file emptied). **Not checked:** the real site, Safari/Firefox, a Divi theme, the live favourites button (hidden until the script shows it), long phone numbers or many social links.

## Phase 81 — Theme 1.2.10: Repair Release (done)

Theme 1.2.9 (Phase 79) was installed on We Are Goliad TX with `functions.php` and `readme.txt` **empty**: the edit that bumped their version was written so that it emptied each file before reading it. Every page that uses the theme's page template (Home, About Us, FAQ, Contact Us, Add Listing, Log In, search...) then stopped with a "critical error" (HTTP 500), because the theme's functions did not exist; the plugin's own pages (archives, listings) still worked. About 15:00 to 15:14 Central on 2026-11-28.

- Fixed by restoring both files from 1.2.8 and releasing **1.2.10** (a repeat of 1.2.9 would not have been offered by the updater). The update checker only looks again after about 12 hours, so 1.2.10 was installed by uploading the zip through Appearance > Themes. Not the same as the 1.2.9 changes: nothing new, only the two files back.
- **Lesson / check:** after writing a file, compare it with the version in git (`git diff --stat`) before committing; a diff showing hundreds of lines deleted from a file that should have changed by a line is the sign. Build any theme or plugin zip's `functions.php` line count into the install check.

## Phase 80 — Badges on the Featured Block; No Text Over the Archive Headers; Listings Before the Map (plugin 0.65.0, done, not yet installed)

Asked for by the owner on 2026-11-28, after Phase 78 was live: the archive headers' text over the image "takes away from those images", and the featured block's images should show the Featured badge. (Phase 79, the theme's hidden title bar, is in its own pull request.)

- **Archive headers:** the title text over the image (Phase 78) is removed; the page's own title heading under the header stays. A site can still add text with `overlay_headline` through the `cd_archive_featured_header_atts` filter.
- **Badges:** the block already had "Badges on the image" on, but drew only badges whose card setting is a corner. The Featured badge is set to show under the title on cards ("inline"), so nothing appeared. The block now also draws those in the top-left corner of the image, beside the image link rather than inside it (a badge can itself be a link). `featured_item_html()`; the hourly-rotation request uses the same code. Turning "Badges on the image" off still hides them.
- **Map and listings swapped (owner, 2026-11-28):** on the directory archive pages the listings come first and the map second (the map on the right on a wide screen, under the listings on a phone). CSS only, `.cd-archive .cd-listings-wrap > .cd-map { order: 2 }`; listings blocks placed on other pages keep their order.
- **Checked:** `php -l`. **Not checked:** in a real WordPress or browser (how the badge looks on the 21:9 image, a ribbon-style badge, the corner when text is also over the image).

## Phase 79 — No Title Bar Above the Featured Block (theme 1.2.9, done, not yet installed)

Asked for by the owner on 2026-11-28 (a screenshot of About Us showing the "About Us" title bar above the featured image): the featured block is the header, so the bar above it goes.

- Any page whose content starts with a full-width featured block has its title hidden visually (kept for screen readers and search engines, as the front page already did) and the block sits flush under the site header. Uses `:has()` in `style.css`; a browser without `:has()` support just keeps showing the title bar.
- No plugin change; the archive pages' own "Businesses" and "Events" headings under the header are unchanged.
- **Checked:** the selector against the live pages' markup only by reading it. **Not checked:** in a browser (to be checked after install).


## Phase 78 — Text Over the Archive Headers (plugin 0.64.0, done, not yet installed)

Asked for by the owner on 2026-11-28: the featured header on the directory archive pages (Phase 76) shows text over it, like the pages with the block (Phase 77).

- The text is the page's own title: the type's plural name ("Businesses", "Events"...) on an archive, the category or tag name on those pages. It is part of the settings the `cd_archive_featured_header_atts` filter receives, so a site can change it (`overlay_headline`, `overlay_text`, `overlay_button`, `overlay_url`, `overlay_align`) or drop the header. There is no per-type setting screen for it yet.
- The page title under the header stays as it was.
- **Checked:** `php -l`. **Not checked:** in a real WordPress or browser.

## Phase 77 — Text Over the Featured Block; the Separate Slides Mode Is Gone (plugin 0.63.0, done, not yet installed)

Asked for by the owner on 2026-11-28, after Phase 76 went live: the featured block must be the **only** header image on a page, and each featured block needs its own text that slides over it. The slides mode (Phase 63) was a second kind of block with its own pictures, which is not what he wants.

- **New settings on the Featured Listing block** (`[cd_featured_listing]`, the block, the Divi module and the Shortcode Builder all get them from the one list): `overlay_headline`, `overlay_text`, `overlay_button` and `overlay_url` (the button shows only with both), and `overlay_align` (left, center, right). The text slides in from the left when the page loads (a 0.7 s slide and fade; none with "reduce motion"), over a light dark gradient so it reads on any photo. `CD_Listing_Display::featured_overlay_html()`.
- The text belongs to the page, so it stays when the business changes with the hourly rotation (it is part of the settings the rotation request carries). The image still links to the business; only the button takes clicks.
- **Removed:** slides mode (`slides_mode`, `slides`, `slides_autoplay`, `slides_height`, `slides_align`), `render_slides()`, the slide sanitizing, `city-directory-slides.js` and the slide CSS. A block saved with slides on now shows the featured business instead. The editor still carries the unused slides control code in its source until the next full block build (the built file only had its hint text changed).
- **Not changed:** with no business holding the Featured badge the block draws nothing, so the text is not shown either.
- **Checked:** `php -l`; the overlay markup by calling it directly (escaping, button needs label and link, empty when unset). **Not checked:** the page in a real WordPress or in a browser.

## Phase 76 — Featured Header on Directory Archives (plugin 0.62.0, theme 1.2.8, done, not yet tested in WordPress)

Asked for by the owner on 2026-11-28: the featured business header the front page has is the benefit of the Featured package, so it should appear on more pages.

- Every directory type's archive, category and tag page (Businesses, Non-Profits, Events, Points of Interest, Posts) now starts with the same rotating featured header as the front page (21:9, large centered title, reshuffled hourly), full width, above the title and search form. `templates/archive-listing.php`; the theme gives it full width and flush spacing (`.cd-archive-featured`).
- Nothing is drawn when no listing holds the Featured badge. A site changes or drops it with the filter `cd_archive_featured_header_atts` (return the settings array, or `false`).
- **Not on** single listing pages (it would show a competitor above the owner's own listing) or on the Add, Log In and My Listings pages (forms). Decided by the owner, 2026-11-28.
- The About Us, FAQ and Contact Us pages are changed in their page content on the site, not in this code (record in the hub CHANGELOG).
- **Checked:** `php -l`. **Not checked:** the page in a real WordPress (the throwaway install was not run this session), the empty case, phone widths.

## Phase 75 — Main Category and a Searchable "More Categories" Picker (plugin 0.61.0, done)

Asked for by the owner on 2026-11-28: the Add and Edit forms listed every category (227 on We Are Goliad TX) as one long nested checklist. He wanted GeoDirectory's way: a main category that starts on Uncategorized, and a field below it where many more can be picked, each showing as a tag with an x to remove it. (The pattern is a searchable multi-select with tags, also called chips or a token field; GeoDirectory used Select2.)

- **Main category** (`cd_category_primary`): one searchable dropdown, **starting on Uncategorized**. **More categories** (`cd_category[]`): a searchable multi-select; each pick shows as a tag with an x. Children are named with their parent ("Food › Bakery"). Both are real `<select>`s, so the form still works without JavaScript; `city-directory-listing-form.js` turns them into the pickers with **Choices.js 11.2.4** (MIT, bundled in `assets/vendor/choices/` with its LICENSE, no jQuery).
- **Saving** (`CD_Listing_Form::save_categories()`): the listing gets the Main category plus the More ones (each checked against the type's categories). **Uncategorized is only a starting point:** once any real category is chosen it is dropped, and with Main left on Uncategorized the first extra (in list order) becomes the Main category; with nothing chosen the listing stays Uncategorized. The Main category is saved as post meta `_cd_primary_category`.
- **"Uncategorized" term:** each type gets one in its category list the first time its form is shown (`CD_Listing_Form::uncategorized_term_id()`), a small write on that page view.
- **Where the Main category shows:** listing cards and map markers (`CD_Category_Meta::primary_category()` uses it while it is still assigned, otherwise the first category as before). Listings saved before this have no Main category and behave as they did.
- **Applies to** the front-end Add form, the front-end Edit form and the dashboard edit screen (they share one template). CSV and Google Places imports are unchanged.
- Plugin 0.60.0 to 0.61.0. No database change.
- **0.61.1 (same day):** on We Are Goliad TX the first display of the Add form created a **second** "Uncategorized" (the site already had one under the slug `uncategorized-1`, left by GeoDirectory), because the first version looked for the slug only. It now finds an existing one by slug or by name before making one. Found on the live site right after installing 0.61.0; the extra term (id 933, no listings) is deleted by hand.

**Verified in a real WordPress** (WordPress Playground, PHP 8.3, latest WordPress, headless Chromium; 52 categories, some with parents): both pickers draw; Main starts on Uncategorized; typing filters the list; picking sets the Main; three More tags added and one removed with its x; submitting saves the right terms and Main (Bakery + Cafe + Clothing Store, Main Bakery); nothing chosen stays Uncategorized; extras only drops Uncategorized and promotes the first extra; Main + extra saves both; with JavaScript off the plain selects work and save; the dashboard edit screen and the front-end edit form show the saved Main and tags, and a dashboard Update adds an extra and keeps the Main; the card/map category is the Main. **Not verified:** the look inside the real theme and Divi sites, a phone width and touch use, a screen reader, Safari and Firefox, 227 real categories, the picker inside the Divi page builder. A WordPress core script (`user-profile.min.js`, password strength on the account form) logs a console error on the page after a submit; it is not from this change.

## Phase 74 — One Menu: the Bottom Bar Styled Like the Footer Menu (theme 1.2.7, done)

Asked for by the owner on 2026-11-28 (a screenshot): the site showed two menus, the footer menu ("Menu, Listings, Add" in 16px primary-color text, no pop-ups) and the fixed bottom bar (12px dark text, little arrows, pop-ups). He wanted the footer menu's look with the bar's behavior, as the only menu.

- **The bar's top-level labels are 16px in the primary color, with no arrows**, in a compact centered group (cells 120px, were 140px). The pop-ups, the tap height (48px) and the fixed position are unchanged.
- **The footer copy is a site setting, not theme code:** `footer.php` prints a footer menu only when a menu is assigned to the Footer location. On We Are Goliad TX that was the old "Bottom Max Mega Menu" (a leftover); it is unassigned there (Appearance > Menus), not deleted.
- Theme 1.2.6 to 1.2.7. No plugin change.

**Verified** in headless Chromium against the live site with the rules injected (not saved): desktop 1440 px and phone 390 px, bar 48px tall at the bottom edge, labels 16px `rgb(0, 33, 71)`, the Listings pop-up lists its five items, the footer menu hidden. **Not verified:** installed on the site, Safari and Firefox, the "phones only" setting (its rules were not changed).


## Phase 73 — Front Page Featured Image Flush Under the Header, and a Readable Bottom Menu (theme 1.2.6, done)

Asked for by the owner on 2026-11-28: a white space between the featured image section and the main header.

- **Cause (measured on the live site, desktop and phone):** the header ends at 182 px and the featured image began at 206 px. Two top margins stacked and collapsed through their containers: the content area's `1.5em` (24 px) and the featured block's own 24 px margin. No other element sat between them.
- **Fix (theme only):** on the front page, when the featured block is the first thing, both top margins are 0. `body.home.page .entry-content` and `.entry-content > .alignfull:first-child .cd-featured-listing`.
- **Other pages:** checked 23 pages, 3 single listings and the Businesses, Events and blog lists. None has an image directly under the header; each starts with its title (an H1 with the usual 21 px space above it), so nothing changed there.
- **Bottom menu (also 2026-11-28, "the menu doesn't seem to work"):** the bar and its pop-ups worked (fixed to the bottom, still there after scrolling, links go to their pages), but the labels were **white on the white bar**. Cause: Phase 64's header band sets `.main-navigation a` to white, and the menu sits inside the header, so it inherited it; only the current page (navy) showed, which is why the Menu pop-up listed just "Home". Fix: the bar's links are `#2c3338` (both "all sizes" and "phones only" modes) and at least 48 px tall (they were 30 px, too small to tap).
- Theme 1.2.5 to 1.2.6. No plugin change.

**Verified** in headless Chromium against the live front page with the rules injected (not saved): the gap between the header and the featured image went from 24 px to 0 at 1440 px and 390 px wide; the bottom bar shows Menu, Listings and Add in dark text, 48 px tall, the Listings pop-up lists Businesses, Non-Profits, Events, Points of Interest and Posts, a click on Businesses opens that page, and the bar's bottom edge stays at the bottom of the window after scrolling (desktop and phone). **Not verified:** the theme installed on the site, Safari and Firefox, a front page whose first block is not the featured image (the rule then does not apply).

## Phase 72 — A Heading on the Listings Block, and a Centered "View All" Link (plugin 0.60.0, theme 1.2.5, done)

Asked for by the owner on 2026-11-28, looking at We Are Goliad TX's front page: the Non-Profits and Recently Added Events sections showed a heading, "No listings found. Try widening your search radius." and an "All ..." button although the site has no non-profits or events; and the "All Businesses" style links sat at the right.

- **The Listings block, shortcode and Divi module have a new setting, Heading** (`heading`, empty by default). It is drawn inside the block, centered, so **"Hide when there are no listings" now hides the heading with the list**. Before, a heading in a separate block stayed behind. Recently Viewed and Favourites keep their own heading settings.
- **Theme 1.2.5:** the "All ..." (view all) link is centered. The plugin's own style (right-aligned) is unchanged, so a Divi site keeps its look.
- **To use it on a page:** put the title in the block's Heading, turn on Hide when there are no listings, and remove the separate heading block above it. (Done on the Goliad front page: Non-Profits and Recently Added Events.)
- Plugin 0.59.0 to 0.60.0 (no database change); theme 1.2.4 to 1.2.5.

**Verified in a real WordPress** (WordPress Playground, PHP 8.3, latest WordPress, the City Directory theme, headless Chromium): a shortcode and a block with an empty type and hide-empty on output nothing at all (no heading, no wrapper, no note); with a listing the heading shows centered and the view-all link is centered on the page (link center 640 of a 1280 window); with hide-empty off the heading and the "No listings found" note still show. **Not verified:** the block editor's own panel (the setting comes from the same list as the others and the saved attribute works), the Divi module, a phone width.

## Phase 71 — Listing Updates and Posts-Per-Week Limits (plugin 0.59.0, DB version 27, done)

Owner request, 2026-11-27 and 28: a user with a listing (a business, non-profit...) can post short updates from it, like a
Facebook page, choosing a category (news, employee spotlight, sale, new product...). The limit is on these posts, per package.

- **An update is a Posts item (`cd_post`) whose `post_parent` is the listing.** New class `CD_Listing_Updates`. The listing page
  (`templates/single-listing.php`) shows an **Updates** section: the posting form, then the listing's published updates, newest first.
- **Who can post:** logged in, verified email, and the owner of that published listing. An administrator can post on any listing,
  from the listing page or from the dashboard (Posts > Add, with a "Posted from listing" box; **None** = a site-wide post, as before).
- **Approval:** a user's update is saved as **pending** and the admin gets the existing "pending" email; an administrator's is
  published. Filter `cd_update_status` changes this.
- **Posts per week** (package screen, Listings > Packages): a number, **0 = unlimited**, counted over a rolling 7 days per user, across
  the user's listings on that package (the listing's package decides). Pending posts count; trashed ones do not; administrators are
  never limited. New column `post_limit`; DB version 26 to 27 (older tables get it from `ensure_package_columns()`).
- **The old Posts form is closed to users.** The Add Post page now says to post from a listing and lists the user's listings; a direct
  POST of type Posts through the generic submission form is refused for non-admins.
- Removed: the Phase 70 listing limit (screen field, check and message). Listings themselves are unlimited again.

**Verified in a real WordPress** (WordPress Playground, PHP 8.3, latest WordPress, headless Chromium): logged out, no form and
the published updates show; owner sees the form, posts in two categories, gets the awaiting-approval message, the post is not public;
with Posts per week = 2 the third post is refused with the limit message and only two exist; another user sees no form and a forged
POST gets 403; an administrator posts three updates live at limit 2 and sees the box on the dashboard Add screen; an approved post
appears for visitors; the packages screen saves 5 and lists "5 posts per week"; the existing-table migration adds the column;
the Add Post page shows the notice and a hand-built POST of type Posts is refused (403). A bug found in testing and fixed: pending
posts have no GMT date, so the weekly count uses `post_date`. **Not verified:** a real email (the pending notice); a listing with
a paid package; the look inside the real theme and Divi sites (only a default block theme was used); a user with several listings on
different packages; posts by a user whose listing is later removed or claimed (the post keeps its listing link and author); images
on updates (text only); editing or deleting an update from the front end (admin does it in the dashboard).

## Phase 70 — Per-Package Listing Limits (plugin 0.58.0, DB version 26, done; **replaced by Phase 71**)

> Phase 71 (plugin 0.59.0) removed this listing limit from the package screen and the submission form, after the owner said what he wanted was a limit on *posts*. The two columns stay in `wp_cd_packages`, unused.

Asked for by the owner on 2026-11-27. On We Are Goliad TX the old GeoDirectory setup used the separate User Posts Limit
plugin (one rule: Subscriber role, 4 a week) to cap what free users could add. City Directory had left per-user limits out
on purpose (`docs/geodirectory-parity.md`); the owner now wants them, set per package, when the package is created.

- **Package screen** (Listings > Packages, Add and Edit): "Listing limit per user", a number and a period (in total, per
  day, per week, per month, per year). **0 means no limit**, so nothing changes on any site until a limit is set. The
  Packages list shows "limit 3 per month per user" in Features.
- **Counting** (`CD_Packages::listing_count_for_user()`): listings that user has on that package (read from the
  subscriptions table), ignoring trashed ones; day, week, month and year are a **rolling window** (the last 24 hours, 7 days,
  and so on), not calendar periods. Administrators are never limited.
- **Enforcement**: the front-end submission form (`CD_Submission_Form`), before any listing or upload is created. A user over the
  limit is sent back with "You have reached the limit for the Standard package (3 per month). Choose another package, or try
  again later." (`cd_error=limit`).
- Two new columns on `wp_cd_packages` (`listing_limit`, `limit_period`), added by `ensure_package_columns()` and in the
  create-table SQL; `CD_DB_VERSION` 25 to 26. Plugin 0.57.2 to 0.58.0.

**Verified in a real WordPress** (WordPress Playground, PHP 8.3, latest WordPress): a fresh install creates the new columns and
sets the DB version to 26; a package with limit 2 per week reports reached after the second listing, not after the first;
another user is not affected; a listing 10 days old does not count in a weekly window; a trashed listing stops counting;
an administrator is never limited; the Add/Edit form renders both fields with the saved values selected; the Packages list shows
the limit; the "limit reached" message shows for a verified user. **Not verified:** the migration of an existing site's older
`wp_cd_packages` table (same pattern as earlier columns, not run); a real form POST through the submission handler end to end;
the other ways a listing gets a package (an owner upgrading or downgrading a listing, a claim, an admin assigning one, a CSV
import) are **not** limited, only new submissions; whether the limit should also count listings across every package.

## Planned roadmap: Phases 45–51 (agreed with the owner, 2026-09-27)

Goal: match GeoDirectory's block settings and listing features as closely as its code shows,
leaving out what doesn't fit a single-city directory. GeoDirectory 2.8.185's public source
(`AyeCode/geodirectory` on GitHub, GPLv3) was read as a **reference only**. Every feature here is
written fresh for this plugin's own structure (per-type details tables, packages, Divi modules), not
copied. Each phase gets its own write-up below when it ships.

**Phase 45 — Listings block settings and a per-type Sorting screen** — *done, see Phase 45 above (the results bar became a setting rather than its own block, and the carousel is the plugin's own rather than Swiper).*
- **A Sorting screen for each type**, replacing the four hard-coded sort choices:
  - Built-in options are date added, date updated, title, rating (only when reviews are on for the
    type), random, distance (nearest or farthest, after a "near me" search), and next event date
    for Events. Any badge can be an option ("Featured first", "Veteran Owned first"), and so can a
    sortable custom field (number, price, date).
  - You drag options into order, rename them, turn them on or off, and mark one as the default.
  - An option can have tie-breakers, e.g. "Featured first → then Newest".
  - The visitor Sort dropdown, archive and category pages, Listings blocks, Divi modules and the
    Shortcode Builder all read from this list.
  - Existing sites start with "Featured first → then Newest", which is how they behave today.
    Events default to next event date, soonest first.
- **"Boost to Top" is removed from badges**, along with the hidden featured-first rule in search.
  Badges become sort options instead.
- **Listings block, Content settings:**
  - One type per block.
  - Categories picked from a checklist (several allowed), and tags.
  - Sort, chosen from the type's list or "type default".
  - How many to show, and pagination on or off.
  - Filters: badge, with photos only, minimum rating (only when reviews are on), and specific
    listings by ID.
  - "Use the type or category of the page it's on", "Hide if empty", and a "View all" link.
- **Listings block, Style settings:**
  - Layout: List, Grid with 1–5 columns (with tablet and phone drop-offs), or Carousel.
  - Carousel options: autoplay, speed, arrows, dots, and slides visible.
  - Card options: image shape, description length, a "Read more" link, and which parts show.
  - Column and row gaps, card border and shadow.
  - "Let visitors switch view", off by default on blocks.
- **A results-bar block** for archive and search pages: the sort dropdown, layout buttons (with a
  "Hide layouts" setting) and "Showing 1–20 of 84". Pagination can go at the top, the bottom or
  both. The default layout is set per type, and a visitor's choice is still remembered in their
  browser.
- **The same settings in the Divi Listings module and the Shortcode Builder.** Existing shortcodes
  and blocks with none of the new settings render exactly as before.
- **Featured Spotlight:**
  - Its settings pick which badge(s) it shows, defaulting to Featured.
  - It gets the Style settings, including the carousel.
  - It gets a **reshuffle interval** you set: hourly, every few hours, daily at a chosen time, or
    weekly. The order stays the same for every visitor until the next reshuffle, so paid spots
    rotate fairly.
- **A GPL license line** in the plugin header.

**Phase 46 — Map block, Categories block, Tags block, map and search settings** — *done, see Phase 46 above.*
- **A standalone Map block:**
  - Pick one or more types, and visitors can switch each type on or off on the map.
  - Category filter on the map itself.
  - Height, starting zoom, sticky map, scroll-wheel zoom, clustering on or off.
  - A "Show on map" link on cards that opens that listing's marker.
- **Categories can have an icon, a color and an image**, used as their own map markers and on
  cards.
- **A Categories block** (grid or list, with icons, images and counts) and **a Tags block**.
- **Map settings:** default marker icon, map language, and loading the map only when it's
  scrolled into view.
- **Search form options:** hide the keyword box or the "near" box, custom placeholder text, a
  default search radius, and miles or kilometres.

**Phase 47 — Hours, Open now, badges, directions** — *done, see Phase 47 above.*
- **"Open now / Closed now" and today's hours** on cards and listing pages, using the site's
  timezone. An "Open now" search filter.
- **Temporarily Closed** hides the hours and shows a notice.
- **Badges get full styling:**
  - Text and/or icon (using the Phase 29 icon picker), colors, badge or pill shape, and size.
  - Shadow, and position on the card and on the listing page (corners, angled ribbons, or in a
    row under the title).
  - An optional link or tooltip, and a live preview on the badge's edit screen.
- **Built-in badges:** Featured, New and **Claimed**.
  - Claimed is added when a claim is approved and removed if the owner is taken off.
  - All three can be restyled like any other badge.
- **Three badge sources**, and each badge can be limited to some of them:
  - **package**
  - **admin** (per listing)
  - **field condition**, e.g. a "Veteran Owned" checkbox field; the rule can be is checked,
    equals, is not empty or contains.

  There's no admin approval: a field-condition badge shows as soon as the owner ticks the box, and
  goes away if they untick it. **No other automatic badges** (nothing like "added in the last 30
  days").
- **Fix:** badges added by hand are no longer wiped when the package is re-applied.
- **Badges actually show** on cards and listing pages. Today only a hard-coded "Featured" label
  does.
- **Get Directions** button and **distance from you** on cards.

**Phase 48 — Structured data and SEO** — *done, see Phase 48 above.*
- **schema.org LocalBusiness data** on listing pages: name, address, coordinates, phone, hours,
  price range and photos. Ratings are included only when reviews are on.
- **SEO title and description templates** per type and category page, e.g.
  `%%category%% in %%city%% | %%sitename%%`. They work alongside Yoast or Rank Math.

**Phase 49 — Reviews switches, recently viewed, report a listing** — *done, see Phase 49 above.*
- **Reviews and star ratings get separate on/off switches per type**, both off by default. The
  owner wants to avoid friction from bad reviews, so nothing shows unless it's switched on for a
  type.
- **A Recently Viewed block.**
- **Report this listing:** reasons, an admin "Reported" list, and an email to the admin.

**Phase 50 — Field options, conditional fields, emails, privacy** — *done, see Phase 50 above.*
- **Choose where each field shows:** card, map pop-up, or listing page only.
- **More options on each field:**
  - Placeholder text, a default value, and a custom "required" message.
  - **Admin-only fields**, protected with the same safeguard the Phase 17 Private Address checkbox
    uses.
  - An icon per field.
  - Validation (e.g. a 5-digit ZIP), and date range limits.
- **Conditional fields**, e.g. show "End time" only if "Multi-day" is checked. These combine with
  the Phase 39 fields-per-package rules.
- **Editable email text** with tags like `[#listing_title#]`, and a **Plain / Branded** setting
  (logo and brand color), defaulting to Plain.
- **Privacy export and erase** through WordPress's built-in tools.

**Phase 51 — Listing page extras and admin conveniences** — *done, see Phase 51 above (the Show If block wraps other blocks, and "delete" moves a listing to the trash so an admin can restore it).*
- **Listing page blocks:** next and previous listing links, a features list (tags or checkbox
  fields shown as icons), and show-if-field content.
- **Photo slider options:** slider or grid, autoplay, captions.
- **Owners can delete their own listings**, as a setting (admins can always delete).
  - It asks the owner to confirm, cancels any active Stripe subscription first, and emails the
    admin.
- **A default image per type** for listings without a photo.
- **An admin email when an owner edits a live listing.**
- **Import and export of categories and settings**, never including API keys, Stripe keys or the
  update token.
- **Custom-field revision history** (a small history store, since details live in per-type tables
  rather than postmeta).
- **Redirects when a listing's web address changes**, added on top of WordPress's own
  guess-the-moved-post redirect.

**Considered and left out:**
- **Favorites.** The owner doesn't want the extra user features.
- **Automatic rule-based badges** other than Claimed.
- **Listing limits per user.** There's no limit, which is what the owner wants.
- **Admin approval for field-condition badges.**
- **The OpenStreetMap fallback.** Real sites will have a Google key.
- **Review-only extras**, held until reviews are actually switched on for a type: a Recent Reviews
  block, rating star styles, and one review per user.
- **Posting while logged out**, which contradicts Phase 7.
- **GeoDirectory's setup wizard, sample data and maintenance tools.**
- **Location-based permalinks and multi-city settings** (out of scope).
- **Classifieds statuses, "Big Data" mode, an API-key REST API, Elementor/Bricks support, and a
  details-tab builder.**

## Not yet built (later phases)

**Franchise mode — explicitly ruled out, not deferred.** GeoDirectory's own Franchise add-on
(one parent "brand" listing with multiple branch/child listings, each with its own address but
sharing the parent's core info) was this project's original placeholder idea for a "later phase,"
but the owner clarified the actual product scope directly: this is a single-city,
single-website directory for locally owned/operated businesses and non-profits, not a
multi-location-brand platform — see "Product scope" at the top of this file. Left here as a
record of why it's *not* on the roadmap, not as a still-open item.

**Events RSVP/ticketing — explicitly ruled out, not deferred (owner decision, 2026-09-11).** Was
left as a genuinely open "if ever wanted" item after Phase 9's Events scoping discussion (see that
phase below); the owner has since confirmed directly this isn't wanted at all. Not on the roadmap
in any form — a "who's coming" list, ICS/calendar export, or any ticketing integration would all be
new scope decisions, not something this phase left half-built.

## Local development

Requires [Docker Desktop](https://www.docker.com/products/docker-desktop/) running and Node.js
(already installed on this machine).

`patches/@wordpress+env+*.patch` (applied automatically via `patch-package` on `npm install`)
fixes a real wp-env bug on Windows accounts whose username contains spaces (e.g. one derived from
a Microsoft account's "First Middle Last" display name) — wp-env's Docker build substitutes the raw
OS username, unquoted, into `addgroup`/`adduser` shell commands inside the container, which breaks
if that name has spaces. The patch strips anything that isn't a safe Linux-username character before
that substitution. Upstream issue not yet filed.

`.wp-env.json`'s `core` is pinned to a specific WordPress zip URL rather than `null` ("always use
latest") — on this machine, wp-env's "am I online" check does a raw DNS lookup (Node's `dns.resolve()`,
not the OS resolver) that fails due to a local VPN DNS artifact (127.0.0.1 configured as a nameserver
with nothing listening), even though normal HTTPS requests work fine. Pinning a version sidesteps that
check entirely. Bump the version number in the URL whenever you want to move to a newer WordPress
release; check the current one at https://api.wordpress.org/core/stable-check/1.0/ (the `"latest"` key).

```bash
npm install
npm start        # boots WordPress + MySQL in Docker via @wordpress/env, http://localhost:8888
npm run cli -- plugin activate we-are-city-directory-plugin
npm run cli -- theme activate we-are-city-directory-theme
```

Default wp-env admin login: `admin` / `password` at `http://localhost:8888/wp-admin`.

Then go to **Listings → Settings** and add a Google Maps API key. It needs three APIs enabled on
its Google Cloud project: **Maps JavaScript API**, **Geocoding API**, and **Places API (New)**. The
legacy "Places API" is not needed (Phase 27). Don't give the key a website (HTTP referrer)
restriction: geocoding and the Google Places import call Google from the server.

```bash
npm stop          # stop the containers, keep data
npm run destroy   # wipe the environment entirely
```

## Multi-city deployment model

This repo doubles as the site template for standing up a new city's directory — added
2026-09-10, alongside the new `themes/we-are-city-directory-theme` folder (a rebrand of
Underscores, `_s`; see that theme's own `readme.txt` for what it is). The idea, worked out with
the owner before any of it was built:

- **One WordPress install per city** (own database, own domain, own hosting) — never one shared
  multi-tenant install. This doesn't change the plugin's own single-city scope (see "Product
  scope" at the top of this file) at all; it's a *deployment* strategy for running many
  independent single-city directories off one shared codebase, not a change to what any one
  install does.
- **This repo is that shared codebase's real development home** — every commit, the full history,
  and this README/CLAUDE.md all live here, and always will (see Phase 23 below for why splitting
  the actual *code* into two separate repos didn't change this). Its top-level layout (`themes/`,
  `plugins/`) mirrors `wp-content/`'s own shape on purpose, so it can still be cloned directly into
  a site's `wp-content/` directory with no translation step if you ever want to — either at first
  install (`wp core download --skip-content` leaves `wp-content/` not yet created, so
  `git clone <repo> wp-content` just works with nothing to conflict), or adopted into an
  already-running site's existing `wp-content/` via `git init && git remote add origin <repo> &&
  git fetch && git reset --hard origin/main`. **As of Phase 23, this is no longer the recommended
  way to stand up a new city's actual live site** — that's now installing
  `we-are-city-directory-plugin`/`we-are-city-directory-theme` normally (upload the zip, or clone
  each into its own `wp-content/plugins/`\`themes/` folder), which is what lets WordPress's native
  updater find and update them; a whole-repo clone still works fine, it just won't self-update the
  way a real install does.
- ~~Updating every city means `git pull` inside that same `wp-content/` directory on each server
  — deliberately manual for now, rather than building real CI/CD, until there are enough cities
  that this becomes genuinely painful.~~ **Superseded, Phase 23.** Each city's plugin and theme
  now show a real, native "Update Available" notice in wp-admin and update with one click, the
  same as anything hosted on WordPress.org — see Phase 23 below for the full mechanism (two lean
  distribution repos, `we-are-city-directory-plugin`/`we-are-city-directory-theme`, kept in sync
  from this repo). `git pull` inside `wp-content/` still works exactly as before as a fallback —
  nothing about that path changed — but is no longer the primary way a city is expected to update.
  A schema/option change on the plugin side still needs the same backward-compatible migration
  discipline `CD_DB::maybe_upgrade()` already follows (see Architecture) regardless of which update
  path is used — neither a `git pull` nor WordPress's own plugin/theme updater touches the
  database.
- **Everything that should differ per city — logo, colors, service area, the actual listings —
  lives only in that site's own WordPress database, never in this repo.** `wp-content/uploads/`
  is git-ignored for exactly this reason (see `.gitignore` and `.wp-env.json`'s `uploads` mapping
  for the local-dev equivalent).
- ~~Not yet built: no actual mechanism yet for setting a per-city logo or color scheme.~~
  **Closed, Phase 20.** The logo half needed no new code at all — `_s`'s stock
  `add_theme_support('custom-logo')` already covers it via Customizer's native Site Identity
  panel. Color got a real, new Customizer → City Directory Branding → Primary/Brand Color
  control, driving one CSS custom property both this theme's and the plugin's own stylesheets now
  read. See Phase 20 below for the full mechanism.

## Shortcodes

- `[cd_listings]` — listings as a grid, list or carousel with an optional map. It reads
  `cd_keyword`/`cd_category`/`cd_lat`/`cd_lng`/`cd_radius`/`cd_orderby` from the query string.
  Settings (Phase 45; see `CD_Listing_Display::schema()`):
  - Content: `post_type`, `use_current`, `categories`, `tags`, `badges`, `ids`, `with_photos`,
    `min_rating`, `sort`, `count`, `pagination`, `pagination_position`, `hide_empty`, `view_all`,
    `view_all_text`
  - Results bar: `results_bar`, `results_count`, `results_sort`, `view_switch`, `switch_layouts`
  - Layout: `layout` (grid/list/carousel), `columns`, `columns_tablet`, `columns_mobile`, `gap`,
    `row_gap`
  - Carousel: `autoplay`, `autoplay_speed`, `arrows`, `dots`
  - Cards: `image_ratio`, `show_image`, `show_badges`, `show_rating`, `show_address`,
    `show_distance`, `show_excerpt`, `excerpt_length`, `read_more`, `read_more_text`,
    `card_border`, `card_shadow`
  - Map: `show_map`, `map_height`

  The older `category` and `orderby` still work.
- `[cd_search_form]` — the search form that drives the above (keyword, category, location
  autocomplete, "Use My Location", radius, sort). Settings (Phase 46): `post_type`,
  `show_keyword`, `keyword_placeholder`, `show_category`, `show_fields`, `show_near`,
  `near_placeholder`, `show_radius`, `radius`, `show_my_location`, `show_sort`, `button_text`.
- `[cd_map]` — a map of one or more types (Phase 46): `post_types`, `categories`,
  `type_toggles`, `category_filter`, `follow_search`, `limit`, `height`, `zoom`, `sticky`,
  `scrollwheel`, `cluster`.
- `[cd_categories]` — a type's categories with icons, colors and images (Phase 46): `post_type`,
  `top_level`, `hide_empty`, `orderby`, `limit`, `layout`, `columns`, `show_icon`, `show_image`,
  `show_count`, `show_description`.
- `[cd_tags]` — a type's tags (Phase 46): `post_type`, `orderby`, `limit`, `hide_empty`,
  `style` (pills/list/cloud), `show_count`.
- `[cd_submit_listing]` — front-end listing submission form.
- `[cd_login]` — a branded front-end login form (Phase 18), an alternative to `wp-login.php` for
  visitors — not a replacement; the native login screen still works unchanged.
- `[cd_featured_listing]` (Phase 56, slides added in Phase 63; `[cd_featured_spotlight]` still works) — one
  featured listing at a time, or, with `slides_mode="yes"`, your own slides (`slides`, `slides_autoplay`,
  `slides_height`, `slides_align`).
- `[cd_featured_spotlight]` (before Phase 56) — a showcase of listings holding chosen badges (Phase 19; the
  Featured badge when none are chosen), reshuffled on a schedule. Settings: `badges`, `count`,
  `post_type`, `reshuffle` (hourly/3h/6h/12h/daily/weekly), `reshuffle_time`, `reshuffle_day`,
  plus the layout, carousel and card settings above. The older `badge` still works.

Both the archive/search page and the single-listing page also work as real URLs
(`/listings/`, `/listings/{slug}/`, `/listing-category/{slug}/`) without needing the shortcodes —
those are for embedding search/submission inside an arbitrary page.

## Phase 134 — Page Featured Images Match the Listing Page Photo (theme 1.4.0, done, not yet installed)

David's request (2026-12-13): the Add Listing, Add Event Listing, Add Post, Add Point of Interest and Add Non-Profit pages should have a header image the same size as a listing page's featured image. The pages' header is the page's own Featured image; the theme drew it inside the 1200px content column at the image's own proportions, so the Add pages came out at three different heights (about 597, 616 and 800px).

- **Theme 1.4.0, `style.css`:** on pages only (`body.page`), a page's featured image now runs edge to edge (100vw), 21:9, no taller than 560px, 4:3 at 600px and under, with the image covering the box. The title above it and the content below keep the content width. Posts, listings and archives are untouched. The plugin is unchanged.
- **Tested on the live pages in a browser, with the rule injected before committing:** Add Event, Add Post and Add Point of Interest all measure 1300 x 557 at a 1300px screen and 390 x 293 at a 390px screen, the same as a listing page's photo (1300 x 557); no sideways scrolling.
- **Not changed:** About Us, Terms, FAQ, Contact, Privacy and Register open with the Featured Listing block, which is empty while no listing carries the Featured badge; that is separate.

## Phase 135 — Page Title Over the Featured Image, Heads Kept (theme 1.4.1, done, not yet installed)

David's request (2026-12-13), after theme 1.4.0: on the Add Listing and Add Non-Profit pages the people in the header photo were cut off at the top of the crop, and the page title sat in a white band above the photo. He wanted the title over the image and the gap gone.

- **Theme 1.4.1, `style.css`:** on a page with a featured image (`body.page`, `:has(> .post-thumbnail)`), the title (`.entry-header`) is taken out of the flow and laid over the photo, centred in white with the Featured block's soft darkening and text shadow, the same size as the block's headline (`clamp(1.5rem, 4vw, 2.6rem)`). The photo now starts directly under the site header, like a listing page's. The photo's crop keeps the top of the picture (`object-position: center top`) for every page featured image, so heads stay in; no per-page setting.
- **Tested on the live pages in a browser, with the rule injected before committing:** at a 1300px screen all five Add pages show the photo at y=182 (directly under the site header), 1300 x 557, with the title centred on it; at 390px the photo is 390 x 293 with the title on it; no sideways scrolling. Viewed Add Listing, Add Post and Add Event Listing (heads in, title readable) and Add Listing on a phone.
- **Not changed:** the plugin; pages without a featured image (About, Terms, FAQ, Contact, Privacy, Register) keep their plain title; the Featured Listing header block on them is empty while no listing carries the Featured badge (separate).


## Phase 136 — Facebook Auto-Post Opens With "New [Type] on [Site]!" (plugin 0.81.1, merged, mirrored and installed on wearegoliadtx.com 2026-12-15)

David's request (2026-12-15): when a new listing or post is auto-posted to the Facebook Page, open the message with a line like "New Business on We Are Goliad TX!".

- **Plugin 0.81.1, `class-cd-facebook.php`:** `build_message()` now starts the text with "New %1$s on %2$s!", where %1 is the type's singular name (`CD_Directory_Types::singular_name()`, e.g. Business, Event, Non-Profit, Point of Interest, Post) and %2 is the site's title (`get_bloginfo( 'name' )`, so each city site uses its own). The listing title, the description or excerpt (40 words) and the listing address follow, as before, each after a blank line. The same text is the photo caption or the link-post message.
- **Why "New X" and not "There's a new X":** the name starts with a capital and "a" or "an" would be wrong for some types ("a Event"), so the line avoids the article.
- **Tested:** `php -l` only. Not run inside WordPress and nothing posted to Facebook.
- **Check after install:** the site title (Settings > General) reads "We Are Goliad TX"; the next published listing shows the new first line on the Page.

- **Installed 2026-12-15, about 3:35 PM Central** (monorepo PR 124, mirror PR 56, the dashboard helper's `updateplugin`): the plugins screen reads Version 0.81.1; home, Add Listing, Add Non-Profit, Add Event Listing, My Listings, Businesses, Non-Profits, Points of Interest and Events all answer 200. **Still not seen on a real post;** it shows the next time a listing, event, non-profit, place or post is published (imported listings never post).

## Phase 137 — One Address Box, Drag the Pin to Fill the Address (plugin 0.81.2, merged, mirrored and installed on wearegoliadtx.com 2026-12-15)

David's request (2026-12-15), from a screenshot of the Add Listing form on We Are Goliad TX: the "Search for the address" box and the "Address" box were redundant (searching "North Courthouse Square" filled City, State and Zip but left Address empty), so remove the search box and let the Address box do both; and dragging the map pin to any spot should fill in the address details.

- **Address box does the search:** `listing-form-fields.php` no longer has the "Search for the address" row. The Address box carries the Places suggestion dropdown (`cd-address-autocomplete-input`) when a Maps key is set, and stays a plain box when it isn't. Choosing a suggestion fills Address, City, State, Zip and Country and places the pin, as before. **New:** a named spot with no street number (a square, a park) now puts its own name in Address instead of leaving it empty (`city-directory-map.js`, `displayName`).
- **Pin fills the address:** `city-directory-listing-form.js`. The pin is always on the map (it starts on the city's centre), can be dragged, and a click on the map moves it too. After a drag or click the spot is reverse-geocoded and Address, City, State, Zip and Country are filled (Address Line 2 is left alone). A spot with no street address clears Address and says so (`noStreet` message in `class-cd-assets.php`); the other boxes still fill.
- **Kept:** "Set Address on Map" for an address typed without picking a suggestion; the Latitude and Longitude boxes.
- **Tested:** `php -l` and `node --check` only. Not run in a browser or WordPress; reverse geocoding uses the Geocoding API the form's "Set Address on Map" button already uses.
- **Check after install:** Add Listing and an admin listing edit screen: type an address and pick a suggestion; drag the pin; click the map; a spot in a field; the "only accepts listings in" message still applies on submit.

- **Installed 2026-12-15, about 4:45 PM Central** (monorepo PR 126, mirror PR 57, the dashboard helper's `updateplugin`): plugins screen reads Version 0.81.2; home, Add Listing, Add Non-Profit, Add Event Listing, Add Point of Interest, My Listings, Businesses, Non-Profits, Points of Interest and Events all answer 200; the live Add Listing form has no search box and its Address box carries the suggestion dropdown, with "Set Address on Map" kept. **Not yet tried in a browser:** pin drag, map click, a spot with no street, and the admin edit screen.

## Phase 138 — "+ Add a New Category" on the Listing Form (plugin 0.81.3, merged, mirrored and installed on wearegoliadtx.com 2026-12-15)

David's request (2026-12-15): add new categories directly on the Add Listing pages of each custom post type.

- **Form:** under the Main category box (Add pages and the admin listing screen share the same rows), administrators see "+ Add a new category". It opens a name box, an optional parent (top-level categories only) and an Add category button. Enter in the name box adds instead of submitting the listing form.
- **Server:** `CD_Listing_Form::ajax_add_category()` (`wp_ajax_cd_add_category`, logged-in only) checks a nonce and `manage_categories`, then `wp_insert_term()` in the type's own category taxonomy (`{post_type}_category`). A category with the same name under the same parent is returned instead of a duplicate. The category has no icon or colour yet (set under Listings > Categories, as for any category).
- **Browser:** `city-directory-listing-form.js` adds the new category to both pickers (Main and More) and chooses it as the Main category; it works with the Choices pickers or the plain selects.
- **Administrators only on purpose:** owners and visitors never see the control and the server refuses them; a public form that could create categories would clutter every type (and the bot guard history on this site is why). Easy to widen later if David wants owners to add categories.
- **Tested:** `php -l`, `node --check`, and the browser script in a small test page with the real Choices library and a mocked server answer (Choices and plain selects: the category appears in both lists, becomes Main, Enter does not submit the form). **Not run inside WordPress:** the server handler has not been called for real.
- **Check after install:** on Add Listing and one other type's Add page as an administrator, add a top-level and a child category; reload and see both in the lists; check the same category appears under Listings > Categories; a logged-in non-administrator sees no control.

- **Installed 2026-12-15, about 5:05 PM Central** (monorepo PR 128, mirror PR 58). The first `updateplugin` did nothing because WordPress had not yet seen the release; the plugin row's "Check for updates" link found 0.81.3 and the second run updated it. Read back: version 0.81.3; ten public pages 200; the live Add Listing form carries the control with the parent dropdown. The server handler was called with an empty name, a bad nonce and an unknown type and refused each correctly; **no real category has been added yet.**
- **Lesson for Phase 136 and the Facebook auto-post (found 2026-12-15, 5:15 PM Central):** a Point of Interest published at 5:13 PM did not post. The saved token identified as a person (a User token), which Facebook refuses for Page posts ("A Page access token is required for this call for the new Pages experience"); the plugin only logged the error. Fixed on the site by saving the Page's own token (setting only, no code change). **Possible follow-up, not built:** show Facebook's error on the listing's edit screen instead of only logging it.

## Phase 139 — Facebook's Error Shown on the Listing's Edit Screen (plugin 0.81.4, merged and mirrored; in the plugin installed on wearegoliadtx.com 2026-12-15)

- **Why:** on 2026-12-15 the Facebook auto-post failed because the saved token was a User token. The only trace was a server log line, and the edit screen showed the same "Not yet posted to Facebook." as a listing that was simply waiting.
- **What changed:** when Facebook refuses a post, `CD_Facebook::publish_listing()` now keeps Facebook's message and the time in the listing's post meta `_cd_facebook_error` (never the token). The Listing Details box then reads "Not posted to Facebook. Facebook refused the post on [date time]: [message]. Fix this in Settings, then unpublish and publish the listing again to retry." A later successful post clears it. A listing that has not been tried keeps the plain "Not yet posted" line.
- **Files:** `includes/class-cd-facebook.php` (`ERROR_META`, `remember_error()`), `templates/admin/metabox-details.php`.
- **Wording change (David, 2026-12-15):** the Facebook post's first line is now "There is a New [Type] on [Site]!" (was "New [Type] on [Site]!" from Phase 136); the capital N stays. Same code line in `build_message()`.
- **Not run inside WordPress:** both files pass `php -l`; the failure path has not been seen on a real refused post.

## Phase 140 — Listing Title On The Facebook Image (plugin 0.81.5, merged and mirrored; in the plugin installed on wearegoliadtx.com 2026-12-15; builds on Phase 139)

- **Why:** David wanted the Facebook post to show the Featured Image with the listing title across it, darkened, like the header of a listing page.
- **What changed:** new `CD_Facebook_Image` (`includes/class-cd-facebook-image.php`). When a listing with a Featured Image is first published, the image is cropped to 1200 × 630, darkened by 28 per cent (David asked for it lighter, 2026-12-15), and the title is written across it in white with a soft shadow (Inter Bold, Latin subset, bundled in `assets/fonts/` with its SIL Open Font License). The font size steps down from 60 to 36 and the title wraps to at most three lines; past that it is cut with an ellipsis. Imagick is used when the server has it, GD otherwise. The finished JPEG is saved in the Media Library (not attached to the listing, so it never shows among the listing's own photos; post meta `_cd_facebook_image_id` and `_cd_facebook_image_hash`) and reused until the title or Featured Image changes.
- **Setting:** one site-wide checkbox, Settings > Facebook > "Title On The Image" (`cd_facebook_title_image`, on by default; David chose a whole-site switch, 2026-12-15). Off, or any drawing failure, posts the plain Featured Image as before. A listing with no Featured Image still posts as a link post.
- **Checked:** `php -l` on every changed file. The GD path was run on this machine against a test photo with four titles (normal, very long, accented characters, one very long word): all drew correctly, as one or two lines at the largest size, and the long word was cut with an ellipsis. **Not run:** the Imagick path (not installable here; the live site has Imagick 3.8.1, and any Imagick error falls back to GD), and nothing has run inside WordPress or been posted to Facebook.
- **Check after install:** unpublish and publish a Point of Interest with a Featured Image; the Facebook post should show the darkened photo with the title; then switch the setting off and confirm the plain photo.

## Phase 141 — Weekly Hours Picker (plugin 0.81.6, merged and mirrored; in the plugin installed on wearegoliadtx.com 2026-12-15)

- **Why:** David asked for a more standard selector for business hours instead of typing each day's hours.
- **What changed:** each day now shows a menu (Not set, Open, Closed, Open 24 hours) and, for Open, dropdown times in half-hour steps ("9:00 AM" to "5:00 PM") with "+ Add hours" for a second period (split days) and a remove button. A "Copy Monday's hours to Tuesday–Friday" link fills the weekdays. It is built by `assets/js/city-directory-hours.js` on top of the existing text boxes, so **the saved format is unchanged** (the same text as before, e.g. "9:00 AM - 5:00 PM, 6:00 PM - 9:00 PM", "Closed", "Open 24 hours"), and the Open now / Closed now status, the hours table, search, CSV import and export are untouched.
- **Safe with old data:** the picker reads what is already saved (same rules as `CD_Hours::parse_day()`). Opening a listing does not rewrite anything until someone changes a day. A day whose text it can't read (for example "By appointment only") stays a plain text box. A time that is not on the half hour (9:15 AM) is kept as a choice. Without JavaScript the text boxes remain.
- **Where:** the Add and Edit forms on the site and the listing editor in the admin (one script, loaded wherever `CD_Assets::enqueue_listing_form_scripts()` runs); styles in `city-directory-listing-form.css`.
- **Checked:** `node --check` and `php -l`. Run in a real browser on a test page with the plugin's markup and seven days of mixed old text (9:00 AM - 5:00 PM, 9am-5pm, a split day with an en dash, 17:00-23:30, unreadable text, Closed, blank): all read in correctly, changes wrote the expected text, copy and remove worked, no console errors, and the phone width stacks cleanly. **Not run inside WordPress**, and not tried on a real listing form.

## Phase 142 — Turnstile On Add Listing: Skipped For Administrators And Editors, Under The Submit Button For Everyone Else (plugin 0.81.7, merged and mirrored; in the plugin installed on wearegoliadtx.com 2026-12-15)

- **Why:** David saw the Cloudflare Turnstile check on Add Listing and asked whether it was needed. Administrators and editors are trusted, and the fake-account bot makes ordinary Subscriber accounts, so only those need it.
- **What changed:** `CD_Turnstile::is_exempt( $action )` is true for the `submit_listing` action when the logged-in user has `edit_others_posts` (administrators and editors). It hides the widget (`form_markup()`) and skips the server check (`verify_request()`), so the two always agree. Every other user, and every other form (sign-up, contact, report, claim), is checked as before. For everyone who is checked, the widget now sits under the Submit Listing button instead of at the top of the form (`templates/content-submission-form.php`, a little space above it in `city-directory-listing-form.css`).
- **Checked:** `php -l`. A small PHP test with stubbed WordPress functions: a visitor and a Subscriber see the widget and a submission with no token is refused; an editor or administrator sees no widget and a submission with no token is allowed; the contact form's widget shows for all three. **Not run inside WordPress**, and not seen in a browser.
- **Note:** a person who submits before the widget finishes gets "Please complete the security check and try again." (the existing message); in Managed mode the check normally completes by itself in a moment.

## Phase 143 — Address Note, Main Category Lock, "Copy To…" For Hours, And A Preview (plugin 0.82.0, merged and mirrored; in the plugin installed on wearegoliadtx.com 2026-12-15)

Four changes David asked for on 2026-12-15, in one release.

- **Address note (Option A):** the help under the map now says: pick an address from the suggestions and the map sets itself, so there is no need to click "Set Address on Map"; drag the pin or click the map for the exact spot; click the button only after typing an address without picking a suggestion (`templates/listing-form-fields.php`).
- **Main category is not offered in More categories:** the More list leaves out whichever category is chosen as Main, and a category already in More is dropped when it becomes Main (it comes back as a choice when Main changes). Before, choosing Main only removed it from More once; it could still be picked there afterwards. `initCategoryPickers()` keeps its own list of the More choices, and on every Main change clears the Choices store and rebuilds the list without the Main category (plain selects: the option is hidden and disabled). The server already ignores a duplicate. `+ Add a new category` feeds the same list.
- **Hours: "Copy to…" on every day** (replaces the one "Copy Monday to Tuesday–Friday" link): a panel for that day with a tick box for each other day and quick choices Weekdays, Weekend, All other days and None. A day holding typed text the picker could not read is listed with "(typed text will be replaced)" and is replaced only when ticked. `assets/js/city-directory-hours.js`.
- **Preview on the public Add Listing form:** a Preview button next to Submit Listing opens a pop-up showing the title, categories, featured image, description, every filled-in field with its form label, the weekly hours, the address, the gallery photos and the chosen package, read from the form as it stands (photos from the computer included). It names what is still needed before submitting, and has Keep editing and Submit Listing buttons. It is a preview of the content, not a copy of the final page's design, and says so. Nothing is sent to the server. Not on the edit form or the dashboard editor. New `assets/js/city-directory-preview.js`, loaded only on the public form.
- **Checked:** `php -l`, `node --check`. In a real browser on a test page with the plugin's markup and scripts (including Choices): the Main category left the More list and its tag in every case tried (switching Main back and forth restores and removes it correctly); Copy to… with Weekdays, Weekend, hand-picked days and All other days, replacing a typed-text day, and Cancel; the preview with an empty form (names the missing Title) and a filled one (title, category tag, photos, hours, address, package), and Submit from the preview. No console errors. **Not run inside WordPress**, and the preview has not been seen with a real listing's custom fields.

## Phase 144 — Facebook Post Waits For The Featured Image (plugin 0.82.1, merged and mirrored; in the plugin installed on wearegoliadtx.com 2026-12-15)

- **What went wrong (found 2026-12-15, 7:17 PM Central):** the Business "Blazing Grace Marketplace" was added on the public form and posted to Facebook as a plain link post showing the site's logo, not its Featured Image. The post was made inside the status change, and the public Add form (`CD_Submission_Form::handle_submission()`) inserts the listing as published first and attaches the Featured Image a moment later (`wp_insert_post()` at the status change, then `save_images()`). At that instant `has_post_thumbnail()` was false, so `publish_listing()` took the link-post fallback. The editors set the Featured Image just after the status change in the same way. This was in place before Phase 136 to 140; it only showed now because the first real post was the first that got through (the token fix, 2026-12-15).
- **What changed:** `CD_Facebook::maybe_post_on_publish()` now only checks that the listing qualifies (Facebook configured, type switched on, not imported) and queues it; `CD_Facebook::process_queue()` runs on `shutdown`, when the whole save is finished, rechecks that the listing is still published and not already posted, then calls `publish_listing()` as before. A listing's Featured Image, details and title image are therefore in place when the post is made.
- **Checked:** `php -l`. A PHP test with stubbed WordPress functions: with no photo at the status change, nothing is sent then; when the request ends with the photo attached, one photo post is sent; a listing that already has a Facebook post is skipped. **Not run inside WordPress**, and the title-image drawing (`CD_Facebook_Image::build()`) has still never run on the live site, because no post has had a Featured Image at post time until this fix.
- **Open:** the post already made for Blazing Grace Marketplace (listing 9977) stays a link post. Its stored Facebook post ID stops it posting again; to redo it, delete that post on the Page and clear the stored ID (needs David's go).

## Phase 145 — Setting A Listing Back To Published Posts It To Facebook Again (plugin 0.82.2, merged and mirrored; in the plugin installed on wearegoliadtx.com 2026-12-15)

- **Why:** David wanted to set a listing to Draft and then Publish and have it post to Facebook again, even if it had posted before (2026-12-15). Until now a stored `facebook_post_id` stopped any second post.
- **What changed:** `CD_Facebook::maybe_post_on_publish()` queues the listing as before and also marks it "repost" when the status moves to Published from Draft, Pending or similar (not from a brand-new listing) and the person doing it is logged in and can `edit_others_posts` (administrators and editors). `process_queue()` skips an already-posted listing only when it is not marked repost. A repost stores its new Facebook post ID in place of the old one (the "View post" link then points at the latest); **the earlier post stays on the Page**. The listing's Details box now says how: "To post it again, set the listing to Draft, then Publish it."
- **Not changed:** a listing is still posted once, on its first publish, and saving a published listing never reposts. Imported listings still never post. Automatic status changes, such as Stripe plan changes that move a listing to Draft and back (`CD_Subscriptions`), run with no editor logged in and never repost; neither does a regular user's action. The type's Facebook auto-post switch still applies.
- **Checked:** `php -l`. A PHP test with stubbed WordPress functions (six cases): a first publish posts; Draft or Pending to Published by an editor or administrator posts again when it already has a post; the same change by a Stripe webhook (no user) or a regular user does not. **Not run inside WordPress.**

## Phase 146 — "Post to Facebook again" Button For Administrators (plugin 0.82.3, merged and mirrored; in the plugin installed on wearegoliadtx.com 2026-12-15; replaces Phase 145's Draft-then-Publish repost)

- **Why:** David preferred a button over setting a listing to Draft and back to Published (2026-12-15).
- **Removed:** Phase 145's rule that an editor or administrator setting a listing back to Published reposts it. A listing is again posted once, on its first publish; `process_queue()` skips any listing that already has a `facebook_post_id`.
- **Added:** on a published listing's edit screen (Listing Details box, below the Facebook status line), administrators (`manage_options` only, not editors) see **Post to Facebook again** (or **Post to Facebook now** when the listing has not posted, for example after an error, or an imported one). It asks for confirmation when the listing has posted before, posts straight away through `CD_Facebook::ajax_repost()` (`wp_ajax_cd_facebook_repost`, nonce and capability checked on the server) and updates the status line with the new date and "View post" link. The earlier Facebook post stays on the Page (the plugin cannot delete it) and the listing now points at the new one. A draft listing shows "Publish the listing to post it to Facebook." Facebook's own refusal message is shown next to the button and kept on the listing as before. `publish_listing()` now returns `true` or a `WP_Error`. New `assets/js/city-directory-facebook-repost.js`, loaded in the admin for administrators only.
- **Checked:** `php -l`, `node --check`. A PHP test with stubbed WordPress functions: an administrator on a published listing posts and gets the new date and link; an editor or regular user is refused (403); a draft listing is refused (400); Facebook refusing the post returns its message (502). A browser test of the button's script with a mocked server: declining the confirmation does nothing; a refusal shows the message and leaves the status line; success updates the line and link. **Not run inside WordPress.**

## Phase 147 — The Facebook Repost Button Moves To The Publish Box (plugin 0.82.4, merged and mirrored; in the plugin installed on wearegoliadtx.com 2026-12-15)

- **Why:** David asked for the "Post to Facebook again" button (Phase 146) to sit in the Publish box, at the bottom, styled like the other buttons (2026-12-15).
- **What changed:** `CD_Facebook::render_publish_box_button()` (on `post_submitbox_start`, the same place as the Duplicate This link, above Move to Trash and Update) shows the same WordPress `button` as Preview Changes, with Facebook's message under it. Same rules as before: administrators only (`manage_options`), a published listing, a type with Facebook auto-post on; the server still checks in `ajax_repost()`. The Listing Details box keeps the status line ("Posted to Facebook on ... View post") and a one-line pointer to the button; the script updates that line after a post. No change to what the button does.
- **Checked:** `php -l`. The button's markup is the same as in Phase 146 (whose script was tested in a browser with a mocked server). **Not seen in WordPress yet.**

- **Wording change (David, 2026-12-15, in plugin 0.82.4):** the Facebook post's first line is now "There's a New [Type] on [Site]!" (was "There is a New [Type] on [Site]!"; same `build_message()` line). It applies to posts made after the install, not to posts already on the Page.

- **Fix (David, 2026-12-15, in plugin 0.82.4):** the Facebook post showed the text "&hellip;" at the end of the description (Blazing Grace Marketplace). `wp_trim_words()` adds the HTML code `&hellip;`, which Facebook prints as typed. `CD_Facebook::build_message()` now trims with a real "…" and passes the title and description through `CD_Facebook::plain()`, which strips tags and turns entities (`&hellip;`, `&amp;`, `&nbsp;`, `&#8217;`) into their characters. Facebook itself allows about 63,000 characters in a post; the cut-off is our own 40-word limit on the description, unchanged here. Checked with a stubbed-WordPress PHP test (title with `&amp;` and `&#8217;`, description with `&nbsp;`, 60 words ending in "…"); not run inside WordPress.

- **Change (David, 2026-12-15, in plugin 0.82.4):** the description on a Facebook post is now shortened to 80 words (was 40) when the listing has no excerpt. A listing with an excerpt still uses the whole excerpt.

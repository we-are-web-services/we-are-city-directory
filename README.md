# We Are City Directory

A GeoDirectory-style WordPress listing directory, built as a plugin (`plugins/city-directory`)
rather than a theme, so it works with any theme via template overrides — same pattern GeoDirectory
itself uses.

## Known gaps & follow-ups

A running list of things deliberately deferred or still unverified — add to this whenever
something ships without being fully checked out, remove an item once it's actually resolved.

- **No real browser testing has happened yet, for anything.** Every phase so far (map/search,
  reviews, paid packages) has only been verified via `curl`/`wp-cli` against the real dev
  environment — never clicked through in an actual browser. In particular the Google Maps
  integration (map rendering, marker clustering, the location autocomplete field) has never been
  exercised at all, since no Google Maps API key has been added to Settings yet.
- **Stripe's real hosted side is unverified.** The webhook activation logic, package CRUD, and
  checkout page markup are all verified — but actual payment confirmation, 3D Secure, and the
  proration math on plan changes need real Stripe test-mode keys in Settings → Stripe (Paid
  Packages), plus the webhook URL shown there added to the Stripe Dashboard.
- **`max_photos` was dropped from package features** before it was ever added — there's no
  photo-gallery feature to cap yet (the submission form only supports one image). Worth adding if a
  real photo gallery gets built later.
- **Larger roadmap items, not gaps** in what's already built: franchise mode, CSV import/export.
  See "Not yet built (later phases)" below. (Multiple directory types — Jobs, Events, etc. — moved
  out of this bullet in Phase 4: the *mechanism* now exists via Directory Types/Custom Fields; an
  actual Events type with recurring events/RSVP/ICS export is still a later phase, tracked in its
  own bullet under Phase 4 below. Claim listing moved out in Phase 6 — see that phase below.)
- **Custom Fields' "Searchable" checkbox does nothing yet.** The admin UI collects it and the
  column exists on `wp_cd_custom_fields`, but `CD_Search::query()` doesn't read it — there's no way
  yet to filter/sort search results by a custom field, only by the fixed built-in criteria
  (keyword/category/location/rating/title/date). Worth wiring up once a real multi-type site needs
  it.
- **A directory type's admin list/edit screens are the plain generic ones WordPress gives any
  CPT** — no per-type list-table columns (e.g. showing a Business's phone number as its own
  sortable column) and no read-only custom-field display baked into `edit.php`. The metabox is the
  only admin surface that's actually custom-field-aware; the built-in Posts-list-style screens
  aren't.
- **The Events-specific behavior GeoDirectory's own Events add-on has (recurring events, a
  calendar view, "upcoming vs. past" auto-filtering, ICS/Google Calendar export, RSVP) is not
  built.** Phase 4 makes an actual Events *type* trivial to create (with date/time custom fields,
  fully searchable/sortable like any other type) — but none of that bespoke event logic exists yet.
  See "Directory Types & Custom Fields" below for exactly what Phase 4 does and doesn't cover.
- **The Shortcode Builder's classic-editor button is effectively dormant on this (and most modern)
  WordPress sites.** It only appears inside a genuine `wp_editor()` instance, and the block editor
  — the default for Pages/Posts here — doesn't render one at all unless Classic Editor is active or
  a "Classic" block is added. Confirmed directly: the popup's markup renders on the edit screen,
  its opening button does not. The standalone "Shortcode Builder" admin page and the native
  Gutenberg blocks are what actually cover day-to-day use; see Phase 5 below for the full
  reasoning. Not a bug to fix so much as a realistic expectation to have about it.
- **No real Divi module or Elementor widget integration.** The Shortcode Builder/Gutenberg blocks
  help construct/insert this plugin's shortcodes, but there's no PHP class making a City Directory
  widget/module appear natively inside Elementor's or Divi's own builder canvases — that would be
  its own separate, page-builder-specific undertaking, not something this pass built.
- **`wp_die()` calls without an explicit HTTP status code, found across several earlier phases
  (`CD_Directory_Types`, `CD_Custom_Fields`, `CD_Packages`) — a real, plugin-wide pre-existing
  bug, discovered while building Phase 6.** `wp_die()` defaults to a `500` status when no
  `response` is given, which is wrong for what are actually client errors (bad input, not
  authorized, already in that state) — this exact bug class was already fixed once for
  `CD_Reviews` early on, but evidently missed everywhere else. Fixed in every `wp_die()` inside
  Phase 6's own new code (`CD_Claims`, `CD_Email_Verification`) plus the two pre-existing calls in
  `CD_Submission_Form` (a file Phase 6 was already editing), confirmed via `curl -w
  "%{http_code}"` before/after (500 → 403 for the new email-verification block, specifically). The
  remaining pre-existing instances in `CD_Directory_Types`/`CD_Custom_Fields`/`CD_Packages` were
  deliberately left alone — a dedicated sweep across those earlier phases is real, correct work,
  just out of scope for a "build the claim flow" pass. Worth doing as its own short pass later.
- **No real transactional email delivery has been verified.** Every `wp_mail()` call this plugin
  makes (account verification, claim confirmation) was verified by tracing the actual code path
  and token records in the database, end to end — never by receiving a real email, since this dev
  environment has no configured mail transport (no Postmark, no SMTP). This mirrors how Stripe was
  verified without a live account earlier in this project. Once a real mail-sending plugin
  (Postmark or similar) is configured on an actual deployment, a real send-and-receive check is
  still needed.
- **No front-end "edit my listing" page.** A claimed (or self-submitted) listing can only be
  edited via wp-admin's own metabox — this is why claim approval promotes the claimant to the
  Author role (see Phase 6 below) rather than leaving them on Subscriber, which has no post-editing
  capability at all. A real front-end edit experience remains unbuilt.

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
  would be its own separate, product-specific undertaking.
- **Gutenberg blocks** (`CD_Blocks`) — real native blocks, not just shortcodes-in-a-generic-block:
  Listings Grid + Map, Search Form, Submission Form, My Subscription Manager, and a consolidated
  "Listing Data" block (covering all ten dynamic tags via a dropdown, rather than ten near-identical
  blocks). Each has a real Inspector Controls settings sidebar and a live preview via
  `@wordpress/server-side-render`, which calls the block's own `render.php` through the standard
  `wp/v2/block-renderer` REST route — the *exact* same PHP the equivalent shortcode already calls
  (`CD_Search::render_listings()`, etc.), so the block and its shortcode can never behave
  differently. New tooling this phase: `plugins/city-directory/package.json` (a separate npm
  project, deliberately not merged into the repo-root one, since the root's is specifically for
  the *local dev environment* via wp-env, not the plugin's own build needs — a real deployment of
  this plugin is just the `plugins/city-directory` folder, independent of this repo's dev tooling)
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

## Not yet built (later phases)

An actual Events type with GeoDirectory's own Events-add-on behavior (recurring events, calendar
view, upcoming/past auto-filtering, ICS/Google Calendar export, RSVP) — Phase 4 makes creating an
Events *type* itself trivial, but none of that bespoke logic exists yet. Also: franchise mode,
CSV import/export.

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
npm run cli -- plugin activate city-directory
```

Default wp-env admin login: `admin` / `password` at `http://localhost:8888/wp-admin`.

Then go to **Listings → Settings** and add a Google Maps API key (needs the **Geocoding API** and
**Maps JavaScript API** enabled on the Google Cloud project, plus **Places API** for the search
form's location autocomplete).

```bash
npm stop          # stop the containers, keep data
npm run destroy   # wipe the environment entirely
```

## Shortcodes

- `[cd_listings]` — map + grid of listings, reads `cd_keyword`/`cd_category`/`cd_lat`/`cd_lng`/`cd_radius` from the query string.
- `[cd_search_form]` — the search form that drives the above (keyword, category, location autocomplete, "Use My Location", radius).
- `[cd_submit_listing]` — front-end listing submission form.

Both the archive/search page and the single-listing page also work as real URLs
(`/listings/`, `/listings/{slug}/`, `/listing-category/{slug}/`) without needing the shortcodes —
those are for embedding search/submission inside an arbitrary page.

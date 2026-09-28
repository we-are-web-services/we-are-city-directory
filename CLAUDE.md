# CLAUDE.md

This file provides guidance to Claude Code when working in this repository.

## What this is

A GeoDirectory-style WordPress listing directory (business/non-profit listings with map + radius
search, reviews, paid packages, events, etc.), built as a plugin — `plugins/we-are-city-directory-plugin` — not
a theme, so it works with any theme via template overrides. That's still true of the plugin
itself: nothing in `plugins/we-are-city-directory-plugin` depends on the theme described below.

**Product scope, stated directly by the owner:** single-city, single-website only — one
deployment per city. **Franchise/multi-location mode is explicitly ruled out, not deferred.**
Don't build toward multi-tenant/multi-city or chain-branch features; prefer depth for one local
directory (richer per-listing data, better local discovery/search) over breadth toward running
many directories from one install.

**This repo is also the site template for that "one deployment per city" model (added Phase
18-adjacent, 2026-09-10).** It holds both the plugin (`plugins/we-are-city-directory-plugin`) and a first-party
companion theme, `themes/we-are-city-directory-theme` — a rebrand of Underscores (`_s`), chosen
deliberately as a minimal, unstyled starting point rather than a from-scratch build or a themed
premium theme. The idea: every city gets its own separate WordPress install (own database, own
domain), so the theme/plugin code stays identical across every city while everything that should
differ per city — logo, colors, service area, the actual listings — lives only in that site's own
database, never in git. Per-city branding (logo + one primary color) is real, not a gap — see
Phase 20 in README.md. Commit messages touching either half may (not required) prefix
`theme:`/`plugin:` to keep `git log` scannable once both are changing regularly.

**Three GitHub repos, not one (as of Phase 23, 2026-09-11) — know this before assuming "the repo"
means one thing.** `we-are-web-services/we-are-city-directory` (this one) is the *only* place development
actually happens — every commit, this file, and README.md's full phase-by-phase history live here
permanently, and always will. `we-are-web-services/we-are-city-directory-plugin` and
`we-are-web-services/we-are-city-directory-theme` are separate, lean, root-level mirrors that exist purely so
each can be installed and update-checked by WordPress natively (via a vendored
`YahnisElsts/plugin-update-checker`) — this library requires a plugin/theme's main file to sit at
its watched repo's own root, which this monorepo's `themes/`/`plugins/` layout doesn't provide, so
a straight clone of *this* repo can't be what WordPress checks for updates. Never develop directly
against the two mirror repos — they're "publish" targets, synced from here (current subdirectory
contents copied over, version bumped, pushed) when a change is ready to go live, not automatically
on every commit. See README.md's "Multi-city deployment model" and Phase 23 for the full mechanism,
including exactly what could and couldn't be verified without a real GitHub access token.
All three live under the **`we-are-web-services`** GitHub account (moved from the owner's other
`tigred24` account, 2026-09-25) — every URL in code/docs should use `we-are-web-services`, never
`tigred24`. Note `we-are-web-services` is a **personal account, not an organization** (confirmed
via the GitHub API, 2026-09-25; earlier notes wrongly called it an org). A fine-grained update
token just has to be created while signed in as that account.

**Syncing a mirror** (what "publish" actually means): in a clone of the mirror, delete everything
at its root except `.git`, `README.md`, and `.gitignore` (each mirror keeps its own short copies of
those two), copy the monorepo subfolder's current contents in (`cp -a
plugins/we-are-city-directory-plugin/. <mirror>/`, same for the theme), confirm with `diff -rq` that
the two now match, confirm the `Version` header is higher than what the mirror had (otherwise no
site will be offered the update), then commit and push to the mirror's `main`.

## Source of truth

**`README.md` is the authoritative running build log** — read the relevant phase section before
touching related code, the same way you'd read a project spec. It contains, phase by phase: what
was built, why, what was explicitly deferred or ruled out, and what's been verified vs. not.

It also has a **"Known gaps & follow-ups"** section at the top — a running list of things shipped
without being fully checked out. Update it whenever you ship something unverified; when an item
gets resolved, strike it through (`~~like this~~`) with a **Closed, Phase N** note rather than
deleting it, matching the convention already used throughout.

**Parked discussions** are listed at the top of README.md, each with its own note under `docs/`
(for example, Claude working directly on live WordPress sites). When the owner brings one back up,
read its note first.

## Architecture

- Plugin root: `plugins/we-are-city-directory-plugin/`. PHP classes live in `includes/`, one per concern
  (`class-cd-*.php` → `CD_*`), loaded via explicit `require_once` in `city-directory.php`.
- Structured/searchable listing data (address, phone, hours, price range, ratings cache) lives in
  a dedicated table per type, `wp_cd_{type}_details` (e.g. `wp_cd_business_details` for the default
  Business type, `cd_business` — it was `cd_listing` / `wp_cd_listing_details` until Phase 44) — **not** postmeta. This is deliberate: indexed
  radius/distance search needs real columns, not a meta key/value join.
- Reviews reuse WordPress's native comment system (not a separate table) — comment meta
  (`cd_rating`) plus cached `rating_avg`/`rating_count` columns on that type's details table.
- Block editor source: `plugins/we-are-city-directory-plugin/src/blocks/*`, compiled via `@wordpress/scripts`
  to `build/`. `CD_Blocks` registers whatever it finds in `build/` and no-ops gracefully if the
  build hasn't been run yet — block work requires a separate `npm run build` in that subfolder.
- Every listings display (`[cd_listings]`, `[cd_featured_listing]` — the Featured Listing block, called the Featured Spotlight before Phase 56 — their blocks, Divi modules,
  the Shortcode Builder and archive pages) reads one settings list, `CD_Listing_Display::schema()`
  (Phase 45) — add a display setting there, not in one of those places. Sorting comes from each
  type's Sorting & Layout screen (`CD_Sorting`), never from hard-coded ORDER BY clauses.
- Icons (Phase 55): store an icon as its classes (`dashicons-store` or `fa-solid fa-mug-hot`), check
  it with `CD_Icons::sanitize()` and draw it with `CD_Icons::html()` — never hand-write
  `<span class="dashicons …">` for a user-chosen icon, or Font Awesome ones won't show. Pickers use
  `CD_Directory_Types::render_icon_picker()` + `CD_Icons::enqueue_picker()`. Font Awesome is
  bundled in both the plugin and the theme under the shared style handle `cd-font-awesome`, so
  only one copy ever loads.
- Bump `CD_VERSION`/`CD_DB_VERSION` in `city-directory.php`'s header when shipping a schema or
  version-relevant change — `CD_DB_VERSION` gates the table-migration path. Keep the plugin's
  `package.json`/`package-lock.json` `version` equal to `CD_VERSION` (`npm version X.Y.Z
  --no-git-tag-version` in the plugin folder); only the build tool reads it, but it shouldn't drift.

## Commands

Repo root (local WordPress environment via `@wordpress/env` / Docker):
```bash
npm install       # also runs patch-package (see Known environment quirks below)
npm start         # boots WordPress + MySQL, http://localhost:8888 (admin / password)
npm run cli -- <wp-cli args>   # run wp-cli inside the container
npm run db -- <sql>            # run a raw DB query inside the container
npm stop          # stop containers, keep data
npm run destroy   # wipe the environment entirely
```
After first boot: `npm run cli -- plugin activate we-are-city-directory-plugin` and `npm run cli -- theme
activate we-are-city-directory-theme`, then in **Listings → Settings**, add a Google Maps API key
(Maps JavaScript API + Geocoding API + Places API (New) — not the legacy Places API; see Phase 27).

Block editor source, from `plugins/we-are-city-directory-plugin/`:
```bash
npm install
npm run build     # compiles src/blocks -> build/blocks (one-shot)
npm run start     # watch mode
```

No automated test suite exists yet — every phase so far has been verified via `curl`/`wp-cli`
against the real dev environment (see Verification discipline below), plus `php -l` / `node
--check` on changed files.

## Known environment quirks

- `patches/@wordpress+env+*.patch` (applied automatically by `patch-package` on `npm install`)
  fixes a real wp-env Docker-build bug on Windows accounts whose username contains spaces —
  wp-env substitutes the raw OS username, unquoted, into `addgroup`/`adduser` shell commands.
  Upstream issue not yet filed; don't remove this patch without confirming the upstream bug is
  actually fixed.
- `.wp-env.json`'s `core` is pinned to a specific WordPress zip URL rather than `null`
  ("always latest") — wp-env's online-check does a raw DNS lookup that fails on this machine due
  to a local VPN DNS artifact, even though normal HTTPS works fine. Bump the version in the URL
  to move to a newer WordPress release; check the current stable version at
  `https://api.wordpress.org/core/stable-check/1.0/`.

## Verification discipline (real, current gaps — check README's own list before assuming these are stale)

- **Very little real browser testing has happened** — most phases were verified via
  `curl`/`wp-cli` only; Phases 27/29/30 were driven in headless Chromium (Playwright), and the owner
  confirmed the plugin's GitHub auto-update on a real site. Don't report a feature as "confirmed
  working in the browser" unless you or the owner actually did that.
- **No Google Maps API key is configured** in this dev environment, so Places Autocomplete/map
  rendering/marker clustering have never been exercised with real predictions.
- **Stripe's hosted side is unverified** — webhook logic, package CRUD, and checkout markup are
  verified by code tracing; real payment confirmation/3D Secure/proration need real Stripe
  test-mode keys.
- **None of the plugin's own emails has been received for real yet** — the owner confirmed on
  2026-09-27 that a Postmark test email arrived from a real site, so delivery works. The plugin's
  own emails (verification, claim, notifications) are still verified only by tracing the code and
  DB token records; this dev environment has no mail transport configured.

## Coding conventions observed in this codebase

- Every `wp_die()` call passes an explicit `response` status code (403 not-authorized, 404
  not-found, 400 validation/already-in-that-state) — keep this up for any new one.
- Each phase's README write-up ends with a "Verified against the real dev environment" paragraph
  stating exactly what was checked and how (not just "tested") — continue that pattern for new
  phases rather than a vague "done" note, and be explicit about what could *not* be verified (e.g.
  anything needing a real API key) rather than silently skipping it.

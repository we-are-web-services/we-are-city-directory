# Standard pages that build themselves: plan

Status: **built (Phase 61, plugin 0.54.0).** This plan was revised after David's answers (2026-10-16): emulate GeoDirectory for all three decisions (its page names and addresses, its Terms placeholder, creating missing pages on every update), blocks by default with shortcodes for Classic Editor and Divi, and keep My Listings and Log In. The README's Phase 61 is the record of what was built and tested; this file is the reasoning.

David's instruction (2026-10-15): the City Directory should create its standard pages by itself, the way GeoDirectory does on install, **with no button**; and the plugin's uninstall must **never delete pages**. This is the first item on `docs/geodirectory-parity.md`.

## What the plugin does today (checked in the code)

- It never creates pages. A new site needs each page made by hand.
- It finds three pages by looking for a **published page that contains the shortcode**, with no setting to configure: Add Listing (`[cd_submit_listing]`, `CD_Submission_Form::find_submission_page_url()`), Log In (`[cd_login]`, `CD_Login::find_login_page_url()`) and My Listings (`[cd_my_subscription]` or its block, `CD_Submission_Form::find_my_listings_url()`).
- **When a page is missing the plugin fails quietly:** the "Edit listing" links from an owner's dashboard go to the home page when there is no Add Listing page; the My Listings link is simply not shown; "Log in" falls back to WordPress's own login address.
- The search form posts to the page it sits on (`method="get"`, no action), so a Search page needs the form and the results list together.
- The plugin has no `uninstall.php`, so nothing deletes pages today. This plan keeps it that way on purpose.
- Precedent for the pattern: Phase 28 (the Events type is created automatically): created from `CD_DB::maybe_upgrade()`, **once ever** (its own flag), so an owner who deletes it on purpose does not get it back; existing sites are handled separately (`maybe_grandfather_existing_users_as_verified()` is the model).

## The pages

| Page | Slug | Content | Why |
|---|---|---|---|
| Add Listing | `add-listing` | `[cd_submit_listing]` | Owners add listings; the dashboard's "Edit" links use it |
| My Listings | `my-listings` | `[cd_my_subscription]` | The owner dashboard (listings, edit, subscription); needed whether or not there are paid packages |
| Log In | `log-in` | `[cd_login]` | The plugin's own login form, which its forms link to |
| Search | `search` | `[cd_search_form]` then `[cd_listings use_current="yes"]` | GeoDirectory's "Search page" |
| Map | `map` | `[cd_search_form]`, `[cd_map]`, then `[cd_listings show_map="no"]` | The single-city answer to GeoDirectory's "Location" page |

**Not created: Terms and Conditions.** GeoDirectory creates a public page that says "ENTER YOUR SITE TERMS AND CONDITIONS HERE", which is exactly the junk page just removed from jchctx.org. The plugin already has a "Terms & Conditions Page" setting; an owner picks a real page there. (If David wants it anyway, it would be a **draft** that is never selected automatically.)

**Not created: detail and archive pages.** The built-in single and archive templates already work with no page.

## When and how

1. **When:** from `CD_DB::maybe_upgrade()`, as Phase 28 does, on a **new install** (activation).
2. **Once ever, per page:** each page has its own flag (`cd_standard_page_<key>_seeded`). If an owner deletes a page, it does not come back.
3. **Adopt before create.** A page is created only if the site does not already have one:
   - Add Listing, Log In, My Listings: any **published page** containing the shortcode, its block (`wp:city-directory/...`) or its Divi module (`cd_divi_...`) counts. This matches how the plugin itself finds them (and also catches block and Divi pages, which its finders miss).
   - Search and Map: a shortcode check is not enough (a site's archive pages also contain the search form and map), so these are adopted **by slug**: a published page called `search` (or `map`) is left alone.
   - If the slug is taken by an unrelated page, **nothing is created** (no `-2` duplicates).
4. **Content is only the shortcodes**, status **published**, author the user who activated the plugin. Design is the owner's job afterwards.
5. **Record:** each page's ID is saved in an option (`cd_page_add_listing` and so on) for reference. The plugin's finders keep using the shortcode lookup, so nothing else changes.
6. **Uninstall:** no code ever deletes these pages. A test checks that.

## Existing sites (decision for David)

On **update** (a site that already has the plugin, such as jchctx.org), do nothing: mark every page as seeded (grandfathered) so no page is created by surprise. Reason: jchctx.org would otherwise get new public pages (My Listings, Log In and Map) it never asked for; the hub rule is that features on client sites are not changed without saying so. A missing page can be added to an existing site by Claude on request.

The alternative is to also create the missing pages on update, once. David chooses.

## What jchctx.org would get, for reference

It already has Add Listing (page 120), Search (page 121) and a Location page (page 123) built from shortcodes. It has no My Listings and no Log In page. Under the recommended rule it would get none automatically; I would add My Listings and Log In on request.

## Version, files and testing

- Plugin 0.54.0, `CD_DB_VERSION` 26. New small class `CD_Standard_Pages` (find / create / record), called from `CD_DB::maybe_upgrade()`. README: new phase, and the "Known gaps" entry closed.
- **Test on a real, fresh WordPress** (WordPress from wordpress.org on PHP 8.3 and SQLite, as earlier phases did; checked over real HTTP with `curl`, plus `php -l`):
  1. Fresh install + activation: the five pages exist with the right content and status; the plugin's own finders return them (Add Listing, Log In, My Listings).
  2. Run the upgrade again and reactivate: no duplicates.
  3. Delete one page, then upgrade: it is **not** recreated.
  4. A site that already has a page with `[cd_submit_listing]`, one using the block, one with a page slugged `search`: those are adopted and nothing is created for them.
  5. Slug taken by an unrelated page: nothing created, no duplicate.
  6. An existing site (version 25) upgrading: nothing created, flags set.
  7. Deactivate and delete the plugin: every page is still there.
- **Not verifiable without a real browser:** how the pages look in a particular theme.

## Decisions needed from David

1. **The page list and the titles/slugs above** (Add Listing, My Listings, Log In, Search, Map): yes, or changes?
2. **Terms and Conditions:** skip (recommended) or a draft page?
3. **Existing sites:** do nothing on update (recommended) or create the missing pages once?

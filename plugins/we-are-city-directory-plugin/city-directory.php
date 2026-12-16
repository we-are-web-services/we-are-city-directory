<?php
/**
 * Plugin Name: We Are City Hub
 * Description: A GeoDirectory-style location listing hub — a single-city hub: configurable listing types (custom post types) with per-type custom fields and optional Events behavior (recurring dates + calendar view), geocoded location fields restricted to a configured service area, map + radius search, front-end submission with moderation, admin metabox for structured fields, star ratings & reviews, paid listing packages via Stripe, listing-to-listing linking, CSV import/export, and bulk import from Google Places with optional AI-written descriptions.
 * Version: 0.81.6
 * Requires PHP: 8.0
 * Requires at least: 6.4
 * Author: We Are Web Services
 * Text Domain: city-directory
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CD_VERSION', '0.81.6' );
define( 'CD_DB_VERSION', '31' );
define( 'CD_PLUGIN_FILE', __FILE__ );
define( 'CD_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'CD_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// Native "Update Available" notices + one-click updates straight from GitHub, sourced from this
// plugin's own Version header on the main branch — no separate "cut a release" step needed on the
// distribution repo's own end, this just watches for the same Version bump every real change
// already makes. Points at we-are-city-directory-plugin (a lean, root-level mirror of just this
// plugin, kept in sync from the real dev repo, we-are-city-directory — see that repo's README for
// why) rather than the combined dev repo itself: this library expects a plugin's main file to sit
// at the watched repo's own root, which is only true of the mirror, not the monorepo this file is
// actually edited in. The vendored library (YahnisElsts/plugin-update-checker) is the de facto
// standard for this on custom/non-.org plugins; also used as-is (same version) in this owner's own
// gd-google-places-importer plugin, which needed none of this repo-split complexity since that
// plugin already lives alone in its own repo.
// The repo is private, so a personal access token (Settings → Automatic Updates) is required for
// the check itself to succeed — silently does nothing useful without one, same
// credentials-gate-the-feature convention as Stripe/reCAPTCHA/Facebook/Google Maps above.
require_once CD_PLUGIN_DIR . 'vendor/plugin-update-checker/load-v5p7.php';
$cd_update_checker = YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
	'https://github.com/we-are-web-services/we-are-city-directory-plugin/',
	__FILE__,
	'we-are-city-directory-plugin'
);
$cd_update_checker->setBranch( 'main' );
$cd_github_token = get_option( 'cd_github_access_token' );
if ( $cd_github_token ) {
	$cd_update_checker->setAuthentication( $cd_github_token );
}
unset( $cd_update_checker, $cd_github_token );

require_once CD_PLUGIN_DIR . 'includes/class-cd-icons.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-custom-fields.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-field-library.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-directory-types.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-db.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-geocoding.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-map-styles.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-flaticon.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-map-pins.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-locations.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-admin-settings.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-recaptcha.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-turnstile.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-listing-stats.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-facebook-box.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-form-guard.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-gallery.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-metabox.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-search.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-rest.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-submission-form.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-login.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-template-loader.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-assets.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-reviews.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-stripe.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-badges.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-badge-display.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-packages.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-subscriptions.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-checkout.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-dynamic-tags.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-custom-pages.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-shortcode-builder.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-blocks.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-email-verification.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-claims.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-notifications.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-contact.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-listing-editor.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-events.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-admin-list-columns.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-listing-links.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-listing-updates.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-listing-card.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-units.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-hours.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-category-meta.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-sorting.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-listing-display.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-widgets.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-favourites.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-seo.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-reports.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-emails.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-privacy.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-listing-page.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-field-history.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-redirects.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-site-setup.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-import-export.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-google-places-import.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-facebook-image.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-facebook.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-divi.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-images.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-listing-form.php';
require_once CD_PLUGIN_DIR . 'includes/class-cd-standard-pages.php';

register_activation_hook( __FILE__, array( 'CD_DB', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'CD_Directory_Types', 'deactivate' ) );

add_action( 'plugins_loaded', 'cd_bootstrap' );

function cd_bootstrap() {
	CD_DB::maybe_upgrade();
	CD_Icons::init();
	CD_Directory_Types::init();
	CD_Custom_Fields::init();
	CD_Field_Library::init();
	CD_Admin_Settings::init();
	CD_Flaticon::init();
	CD_Map_Pins::init();
	CD_Metabox::init();
	CD_Search::init();
	CD_REST::init();
	CD_Submission_Form::init();
	CD_Login::init();
	CD_Template_Loader::init();
	CD_Assets::init();
	CD_Reviews::init();
	CD_Badges::init();
	CD_Packages::init();
	CD_Subscriptions::init();
	CD_Checkout::init();
	CD_Dynamic_Tags::init();
	CD_Custom_Pages::init();
	CD_Shortcode_Builder::init();
	CD_Blocks::init();
	CD_Email_Verification::init();
	CD_Claims::init();
	CD_Notifications::init();
	CD_Contact::init();
	CD_Listing_Editor::init();
	CD_Listing_Form::init();
	CD_Events::init();
	CD_Admin_List_Columns::init();
	CD_Listing_Links::init();
	CD_Listing_Updates::init();
	CD_Listing_Stats::init();
	CD_Sorting::init();
	CD_Category_Meta::init();
	CD_Widgets::init();
	CD_Favourites::init();
	CD_SEO::init();
	CD_Reports::init();
	CD_Emails::init();
	CD_Privacy::init();
	CD_Listing_Page::init();
	CD_Field_History::init();
	CD_Redirects::init();
	CD_Site_Setup::init();
	CD_Import_Export::init();
	CD_Google_Places_Import::init();
	CD_Facebook::init();
	CD_Divi::init();
	CD_Standard_Pages::init();
}

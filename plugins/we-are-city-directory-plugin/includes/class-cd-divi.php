<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Native Divi Builder modules for this plugin's own general-purpose, drop-anywhere shortcodes —
 * the same "give it a real settings panel instead of a raw shortcode string" upgrade the Gutenberg
 * blocks (CD_Blocks) already got, built for the one page builder the owner actually uses (Divi,
 * not Elementor — confirmed directly rather than building both blind).
 *
 * Deliberately excludes CD_Dynamic_Tags' cd_listing_* shortcodes (CD_Blocks' own "listing-tag"
 * block's real counterpart) — those are for building a custom single-listing detail template one
 * small piece of data at a time, a different use case from "drop a whole feature on any page."
 * Divi's own equivalent would be its Theme Builder's dynamic-content system, a separate,
 * not-yet-scoped integration.
 *
 * Registered the standard, documented way (Elegant Themes' own "creating a custom module" guide):
 * hook et_builder_ready, defensively re-check ET_Builder_Module exists, then require and
 * instantiate each module class — Divi's own ET_Builder_Element constructor is what actually
 * registers the module (and its underlying shortcode) once instantiated, no separate "register"
 * call needed. A no-op with zero output when Divi isn't installed/active, same
 * dependency-gates-the-feature convention as CD_Recaptcha/CD_Stripe/CD_Geocoding.
 *
 * Each module's render() calls straight into the exact same public static render method its
 * equivalent shortcode already calls — CD_Search::render_listings(), CD_Login::render_form(),
 * etc. — so the module and its shortcode can never drift apart, same discipline CD_Blocks'
 * Gutenberg blocks already follow.
 */
class CD_Divi {

	public static function init() {
		add_action( 'et_builder_ready', array( __CLASS__, 'register_modules' ) );
	}

	public static function register_modules() {
		if ( ! class_exists( 'ET_Builder_Module' ) ) {
			return;
		}

		$dir = __DIR__ . '/divi-modules/';
		require_once $dir . 'class-cd-divi-listings.php';
		require_once $dir . 'class-cd-divi-search-form.php';
		require_once $dir . 'class-cd-divi-submit-listing.php';
		require_once $dir . 'class-cd-divi-login.php';
		require_once $dir . 'class-cd-divi-featured-spotlight.php';
		require_once $dir . 'class-cd-divi-my-subscription.php';
		require_once $dir . 'class-cd-divi-events-calendar.php';

		new CD_Divi_Listings();
		new CD_Divi_Search_Form();
		new CD_Divi_Submit_Listing();
		new CD_Divi_Login();
		new CD_Divi_Featured_Spotlight();
		new CD_Divi_My_Subscription();
		new CD_Divi_Events_Calendar();
	}

	/**
	 * Shared by every module with a Directory Type field — reuses
	 * CD_Directory_Types::select_options() (already shared by CD_Shortcode_Builder and CD_Blocks
	 * "so both offer identical choices," per that method's own docblock; this is a third
	 * consumer of the same one list) rather than querying directory types again, and adds the
	 * blank "use the plugin's own default" option every post_type field in this plugin already
	 * supports.
	 *
	 * @return array<string, string> value => label, keyed the way Divi's 'options' field expects.
	 */
	public static function post_type_field_options() {
		$options = array( '' => esc_html__( '— Default —', 'city-directory' ) );
		foreach ( CD_Directory_Types::select_options() as $option ) {
			$options[ $option['value'] ] = $option['label'];
		}
		return $options;
	}

	/**
	 * The same four sort values CD_Search::query()'s own orderby branches and the
	 * [cd_search_form] Sort dropdown already use — "Highest Rated" only offered when Reviews &
	 * Ratings is actually on, matching that dropdown's own conditional.
	 *
	 * @return array<string, string> value => label.
	 */
	public static function orderby_field_options() {
		$options = array(
			''       => esc_html__( 'Newest', 'city-directory' ),
			'title'  => esc_html__( 'Alphabetical (A-Z)', 'city-directory' ),
			'random' => esc_html__( 'Random', 'city-directory' ),
		);
		if ( CD_Reviews::enabled() ) {
			$options['rating'] = esc_html__( 'Highest Rated', 'city-directory' );
		}
		return $options;
	}
}

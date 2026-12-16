<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CD_Assets {

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue' ) );
		add_action( 'wp_head', array( __CLASS__, 'output_branding_css' ) );
	}

	/**
	 * The site's one brand color (Settings → Branding, `cd_primary_color`), or '' when unset.
	 * Stored as a plain option rather than a theme_mod so it works under any theme; the companion
	 * theme's Customizer "Primary / Brand Color" control edits this same option instead of keeping
	 * its own copy. Falls back to that theme's pre-0.23 `cd_primary_color` theme_mod, where the
	 * color used to live, so a value set there before the move isn't lost.
	 */
	public static function primary_color() {
		$color = get_option( 'cd_primary_color', '' );
		if ( ! $color ) {
			$color = get_theme_mod( 'cd_primary_color', '' );
		}
		return is_string( $color ) && preg_match( '/^#[0-9a-fA-F]{6}$/', $color ) ? $color : '';
	}

	/**
	 * Prints `:root{--cd-primary-color:…}`, the variable city-directory.css reads for buttons,
	 * active states and borders (falling back to its own #185fa5 when unset). Printed on every
	 * front-end page, not just where the plugin's stylesheet loads, so a theme's own CSS can read
	 * the same variable (the companion theme's link color does). Outputs nothing when no color is
	 * set, so an unconfigured site looks exactly as before. Re-validated here via primary_color()
	 * rather than trusting the save-time sanitizer alone.
	 */
	public static function output_branding_css() {
		$color = self::primary_color();
		if ( ! $color ) {
			return;
		}
		printf( '<style id="cd-branding-vars">:root{--cd-primary-color:%s;}</style>' . "\n", esc_html( $color ) );
	}

	/** The Featured badge's background color (a #rrggbb value), or '' when there is none to read. */
	public static function featured_color() {
		$id = (int) get_option( CD_Badges::FEATURED_OPTION, 0 );
		if ( ! $id ) {
			return '';
		}
		$bg = CD_Badge_Display::style( $id )['bg'];
		return is_string( $bg ) && preg_match( '/^#[0-9a-fA-F]{6}$/', $bg ) ? $bg : '';
	}

	public static function maybe_enqueue() {
		if ( ! self::should_load() ) {
			return;
		}

		// Dashicons for category and badge icons on cards (Phase 46).
		wp_enqueue_style( 'cd-city-directory', CD_PLUGIN_URL . 'assets/css/city-directory.css', array( 'dashicons' ), CD_VERSION );
		// The Featured badge's background color also colors a featured card's border (Phase 84), so one
		// setting (Listings > Badges > Featured) changes both.
		$featured_color = self::featured_color();
		if ( $featured_color ) {
			wp_add_inline_style( 'cd-city-directory', ':root{--cd-featured-color:' . $featured_color . ';}' );
		}
		wp_enqueue_script( 'cd-listings', CD_PLUGIN_URL . 'assets/js/city-directory-listings.js', array(), CD_VERSION, true );
		wp_localize_script(
			'cd-listings',
			'cdListingsI18n',
			/* translators: %d: slide number */
			array(
				'slide'    => __( 'Slide %d', 'city-directory' ),
				'restBase' => esc_url_raw( rest_url( 'city-directory/v1/' ) ),
				'favAdd'     => __( 'Add to favourites', 'city-directory' ),
				'favRemove'  => __( 'Remove from favourites', 'city-directory' ),
				'favBlocked' => __( 'Your browser is blocking saved favourites, so they cannot be kept here.', 'city-directory' ),
				'favCap'     => CD_Favourites::CAP,
				'copied'     => __( 'Copied', 'city-directory' ),
				'copyFailed' => __( 'Could not copy automatically; it is shown so you can select it', 'city-directory' ),
			)
		);

		// The MarkerClusterer library (Google's own official clustering package, no bundler in
		// this plugin so it's loaded straight from its CDN-hosted UMD build, same convention as
		// stripe-js below) must be loaded and executed before cd-map's cdInitMap ever runs, since
		// that function references window.markerClusterer — declared as cd-map's dependency so
		// WP prints its <script> tag first. Version pinned (unlike stripe-js, which deliberately
		// always serves latest) since this is a third-party npm-distributed library, not a vendor
		// endpoint designed to be pinned-free.
		wp_enqueue_script(
			'cd-marker-clusterer',
			'https://unpkg.com/@googlemaps/markerclusterer@2.6.2/dist/index.min.js',
			array(),
			'2.6.2',
			true
		);

		// cd-map defines window.cdInitMap, which the Maps bundle below calls once it finishes
		// loading — it must execute first, so it's declared as cd-google-maps's dependency
		// rather than the other way around (loading order here is what makes the callback safe).
		wp_enqueue_script( 'cd-pins', CD_PLUGIN_URL . 'assets/js/city-directory-pins.js', array(), CD_VERSION, true );
		wp_enqueue_script( 'cd-map', CD_PLUGIN_URL . 'assets/js/city-directory-map.js', array( 'cd-marker-clusterer', 'cd-pins' ), CD_VERSION, true );
		wp_localize_script( 'cd-map', 'cdSettings', self::map_settings() );

		self::enqueue_google_maps_script();

		if ( self::has_shortcode( 'cd_submit_listing' ) && empty( $_GET['cd_checkout'] ) ) {
			self::enqueue_listing_form_scripts( false );
		}

		if ( self::has_shortcode( 'cd_submit_listing' ) && ! empty( $_GET['cd_checkout'] ) ) {
			wp_enqueue_script( 'stripe-js', 'https://js.stripe.com/v3/', array(), null, true );
			wp_enqueue_script( 'cd-checkout', CD_PLUGIN_URL . 'assets/js/city-directory-checkout.js', array( 'stripe-js', 'cd-map' ), CD_VERSION, true );
		}

		if ( self::has_shortcode( 'cd_my_subscription' ) ) {
			wp_enqueue_script( 'stripe-js', 'https://js.stripe.com/v3/', array(), null, true );
			wp_enqueue_script( 'cd-subscription', CD_PLUGIN_URL . 'assets/js/city-directory-subscription.js', array( 'stripe-js', 'cd-map' ), CD_VERSION, true );
		}

		if ( self::has_shortcode( 'cd_submit_listing' ) && ! empty( $_GET['cd_edit'] ) ) {
			wp_enqueue_script( 'cd-listing-links', CD_PLUGIN_URL . 'assets/js/city-directory-listing-links.js', array( 'cd-map' ), CD_VERSION, true );
		}

		// The click-to-enlarge viewer. A detail page built from an assigned Page is not "singular" for
		// a listing (the Page replaced it), so also load it when the page holds per-listing tags such
		// as [cd_listing_gallery]; without it a photo click left the site for the raw image file
		// (found on jchctx.org, 2026-10-15).
		if ( is_singular( wp_list_pluck( CD_Directory_Types::all( true ), 'post_type' ) ) || self::has_listing_tag() ) {
			wp_enqueue_script( 'cd-gallery', CD_PLUGIN_URL . 'assets/js/city-directory-gallery.js', array(), CD_VERSION, true );
		}

		// cd_submit_listing covers both the submission form itself and the registration form
		// it shows in place of ("Log In or Create an Account to Submit a Listing") — both share
		// this one script. Listing pages need it too, for the "Contact This Listing" form
		// (CD_Contact). Only loaded when reCAPTCHA is actually configured, matching this
		// plugin's no-op-until-configured convention for Maps/Stripe/Facebook above.
		$needs_recaptcha = self::has_shortcode( 'cd_submit_listing' ) || self::has_shortcode( 'cd_login' )
			|| is_singular( wp_list_pluck( CD_Directory_Types::all( true ), 'post_type' ) ); // listing pages: contact, report and claim forms
		if ( CD_Recaptcha::is_configured() && $needs_recaptcha ) {
			wp_enqueue_script(
				'cd-recaptcha-api',
				add_query_arg( 'render', CD_Recaptcha::site_key(), 'https://www.google.com/recaptcha/api.js' ),
				array(),
				null,
				true
			);
			wp_enqueue_script( 'cd-recaptcha', CD_PLUGIN_URL . 'assets/js/city-directory-recaptcha.js', array( 'cd-recaptcha-api' ), CD_VERSION, true );
			wp_localize_script( 'cd-recaptcha', 'cdRecaptcha', array( 'siteKey' => CD_Recaptcha::site_key() ) );
		}

		// Cloudflare Turnstile (Phase 119): its script finds every .cf-turnstile widget and adds
		// the response field to the form itself. Same pages as reCAPTCHA, but only when Turnstile
		// has its own keys, so either check works alone.
		if ( CD_Turnstile::is_configured() && $needs_recaptcha ) {
			wp_enqueue_script( 'cd-turnstile-api', CD_Turnstile::SCRIPT_URL, array(), null, true );
		}
	}

	/** The cdSettings object city-directory-map.js reads, front end and admin alike. */
	public static function map_settings() {
		return array(
			'restUrl'            => esc_url_raw( rest_url( 'city-directory/v1/listings' ) ),
			'restBase'           => esc_url_raw( rest_url( 'city-directory/v1/' ) ),
			'restNonce'          => wp_create_nonce( 'wp_rest' ),
			'defaultRadius'      => (int) get_option( 'cd_default_search_radius_km', 25 ),
			'hasApiKey'          => (bool) CD_Geocoding::api_key(),
			'clusterColorSmall'  => get_option( 'cd_cluster_color_small', '#1a73e8' ),
			'clusterColorMedium' => get_option( 'cd_cluster_color_medium', '#f9ab00' ),
			'clusterColorLarge'  => get_option( 'cd_cluster_color_large', '#ea4335' ),
			'clusterRadius'      => (int) get_option( 'cd_cluster_radius', 60 ),
			'lazyMaps'           => (bool) CD_Admin_Settings::get( 'cd_map_lazy_load' ),
			'defaultMarker'      => esc_url_raw( (string) CD_Admin_Settings::get( 'cd_default_marker_icon' ) ),
			'defaultCenter'      => CD_Locations::map_center(),
			'mapStyles'          => CD_Map_Styles::current(),
		) + CD_Map_Pins::script_settings();
	}

	/**
	 * The add/edit listing form's own stylesheet and script (package-dependent rows, image checks
	 * and in-browser resizing, the map pin), for the front-end submission/edit forms and the admin
	 * edit screen. On the admin screen it also loads the map script and Google Maps, which the
	 * front end already loads for these pages in maybe_enqueue().
	 */
	public static function enqueue_listing_form_scripts( $admin ) {
		// Choices.js (MIT, bundled): the searchable pickers for the Main and More categories (Phase 75).
		wp_enqueue_style( 'cd-choices', CD_PLUGIN_URL . 'assets/vendor/choices/choices.min.css', array(), '11.2.4' );
		wp_enqueue_script( 'cd-choices', CD_PLUGIN_URL . 'assets/vendor/choices/choices.min.js', array(), '11.2.4', true );
		wp_enqueue_style( 'cd-listing-form', CD_PLUGIN_URL . 'assets/css/city-directory-listing-form.css', array( 'cd-choices' ), CD_VERSION );
		if ( $admin && current_user_can( 'manage_options' ) ) {
			wp_enqueue_script( 'cd-facebook-repost', CD_PLUGIN_URL . 'assets/js/city-directory-facebook-repost.js', array(), CD_VERSION, true );
			wp_localize_script(
				'cd-facebook-repost',
				'cdFacebookRepost',
				array(
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'strings' => array(
						'confirm'  => __( 'Post this listing to the Facebook Page again? The earlier post stays on the Page.', 'city-directory' ),
						'working'  => __( 'Posting…', 'city-directory' ),
						'failed'   => __( 'The post could not be made.', 'city-directory' ),
						'again'    => __( 'Post to Facebook again', 'city-directory' ),
						'postedOn' => __( 'Posted to Facebook on', 'city-directory' ),
						'view'     => __( 'View post', 'city-directory' ),
					),
				)
			);
		}
		if ( $admin ) {
			wp_enqueue_script( 'cd-pins', CD_PLUGIN_URL . 'assets/js/city-directory-pins.js', array(), CD_VERSION, true );
			wp_enqueue_script( 'cd-map', CD_PLUGIN_URL . 'assets/js/city-directory-map.js', array( 'cd-pins' ), CD_VERSION, true );
			wp_localize_script( 'cd-map', 'cdSettings', self::map_settings() );
			self::enqueue_google_maps_script();
		}
		wp_enqueue_script(
			'cd-listing-form',
			CD_PLUGIN_URL . 'assets/js/city-directory-listing-form.js',
			$admin ? array( 'jquery', 'jquery-ui-sortable', 'cd-choices' ) : array( 'cd-choices' ),
			CD_VERSION,
			true
		);
		// Weekly Hours picker: dropdown times in place of typed text (the text box stays underneath).
		wp_enqueue_script( 'cd-hours', CD_PLUGIN_URL . 'assets/js/city-directory-hours.js', array(), CD_VERSION, true );
		wp_localize_script(
			'cd-hours',
			'cdHours',
			array(
				'strings' => array(
					'notSet'     => __( 'Not set', 'city-directory' ),
					'hours'      => __( 'Open', 'city-directory' ),
					'closed'     => __( 'Closed', 'city-directory' ),
					'open24'     => __( 'Open 24 hours', 'city-directory' ),
					'addHours'   => __( '+ Add hours', 'city-directory' ),
					'to'         => __( 'to', 'city-directory' ),
					'opens'      => __( 'opens', 'city-directory' ),
					'closes'     => __( 'closes', 'city-directory' ),
					'remove'     => __( 'Remove these hours', 'city-directory' ),
					'copyTo'     => __( 'Copy to…', 'city-directory' ),
					/* translators: keep {day} exactly as it is; the script replaces it with a day name */
					'copyFrom'   => __( 'Copy {day}’s hours to:', 'city-directory' ),
					'copyDo'     => __( 'Copy', 'city-directory' ),
					'cancel'     => __( 'Cancel', 'city-directory' ),
					'weekdays'   => __( 'Weekdays', 'city-directory' ),
					'weekend'    => __( 'Weekend', 'city-directory' ),
					'allOther'   => __( 'All other days', 'city-directory' ),
					'none'       => __( 'None', 'city-directory' ),
					'typed'      => __( '(typed text will be replaced)', 'city-directory' ),
				),
			)
		);
		// Preview before submitting (the public Add Listing form only).
		if ( ! $admin ) {
			wp_enqueue_script( 'cd-preview', CD_PLUGIN_URL . 'assets/js/city-directory-preview.js', array(), CD_VERSION, true );
			wp_localize_script(
				'cd-preview',
				'cdPreview',
				array(
					'strings' => array(
						'heading'     => __( 'Preview', 'city-directory' ),
						'banner'      => __( 'This is a preview of what you have entered. Nothing has been submitted yet. The final page may be laid out a little differently.', 'city-directory' ),
						'missing'     => __( 'Still needed before you can submit:', 'city-directory' ),
						'noTitle'     => __( '(No title yet)', 'city-directory' ),
						'address'     => __( 'Address', 'city-directory' ),
						'pinSet'      => __( 'The map pin is set.', 'city-directory' ),
						'pinNotSet'   => __( 'The map pin is not set yet.', 'city-directory' ),
						'photos'      => __( 'Photos', 'city-directory' ),
						'package'     => __( 'Package:', 'city-directory' ),
						'keepEditing' => __( 'Keep editing', 'city-directory' ),
						'submit'      => __( 'Submit Listing', 'city-directory' ),
					),
				)
			);
		}
		wp_localize_script(
			'cd-listing-form',
			'cdListingForm',
			array(
				'images' => CD_Images::script_rules(),
				'categories' => array(
					'categoryName'   => __( 'Type a name for the category first.', 'city-directory' ),
					'categoryFailed' => __( 'The category could not be added.', 'city-directory' ),
					'categoryAdded'  => __( 'Added and chosen as the Main category.', 'city-directory' ),
					'categoryExists' => __( 'That category already exists. It is chosen as the Main category.', 'city-directory' ),
				),
				'map'    => array(
					'noAddress' => __( 'Enter the address above first, or drag the pin.', 'city-directory' ),
					'noStreet'  => __( 'No street address at that spot. The city, state and zip are filled in; type the street address if it has one.', 'city-directory' ),
					'notFound'  => __( 'That address couldn\'t be found on the map. Drag the pin to the right spot, or type the latitude and longitude.', 'city-directory' ),
				),
			)
		);
	}

	/**
	 * The Google Maps JS API <script> tag with the Places library — shared by the front-end
	 * (maybe_enqueue(), any page needing the map/location-autocomplete bundle) and the Settings
	 * admin page (its own city-search autocomplete for the Service Area fields), so there's
	 * exactly one place that knows the URL shape and the "only load this if a real API key is
	 * configured" gate. Assumes $dependency (default 'cd-map') is already enqueued and defines
	 * window.cdInitMap, the callback this script calls once it finishes loading.
	 */
	public static function enqueue_google_maps_script( $dependency = 'cd-map' ) {
		$api_key = CD_Geocoding::api_key();
		if ( ! $api_key ) {
			return;
		}
		$query = array(
			'key'       => $api_key,
			'libraries' => 'places',
			'loading'   => 'async',
			'callback'  => 'cdInitMap',
		);
		// Settings → Map & Search → Map Language (Phase 46); blank follows the visitor's browser.
		$language = preg_replace( '/[^A-Za-z-]/', '', (string) CD_Admin_Settings::get( 'cd_map_language' ) );
		if ( $language ) {
			$query['language'] = $language;
		}
		wp_enqueue_script(
			'cd-google-maps',
			add_query_arg( $query, 'https://maps.googleapis.com/maps/api/js' ),
			array( $dependency ),
			null,
			true
		);
	}

	protected static function should_load() {
		$post_types = wp_list_pluck( CD_Directory_Types::all( true ), 'post_type' );

		if ( $post_types ) {
			if ( is_singular( $post_types ) || is_post_type_archive( $post_types ) ) {
				return true;
			}
			foreach ( $post_types as $post_type ) {
				if ( is_tax( CD_Directory_Types::category_tax( $post_type ) ) || is_tax( CD_Directory_Types::tag_tax( $post_type ) ) ) {
					return true;
				}
			}
		}

		return self::has_shortcode( 'cd_search_form' )
			|| self::has_shortcode( 'cd_listings' )
			|| self::has_shortcode( 'cd_submit_listing' )
			|| self::has_shortcode( 'cd_my_subscription' )
			|| self::has_shortcode( 'cd_login' )
			// Both were real, pre-existing gaps here, unrelated to Divi — cd_events_calendar
			// (Phase 9) and cd_featured_spotlight (Phase 19) were never added to this check, so
			// either one embedded alone on an otherwise-plain page (not a directory-type
			// singular/archive/taxonomy page) never triggered city-directory.css to load at all,
			// rendering completely unstyled. Found while adding the Divi-tag awareness below.
			|| self::has_shortcode( 'cd_events_calendar' )
			|| self::has_shortcode( 'cd_featured_spotlight' )
			|| self::has_shortcode( 'cd_featured_listing' )
			|| self::has_shortcode( 'cd_map' )
			|| self::has_shortcode( 'cd_categories' )
			|| self::has_shortcode( 'cd_tags' )
			|| self::has_shortcode( 'cd_recently_viewed' )
			|| self::has_shortcode( 'cd_favourites' )
			|| self::has_listing_tag()
			|| self::has_plugin_block();
	}

	/**
	 * A detail page built from an assigned Page can hold only the per-listing tags
	 * ([cd_listing_map], [cd_listing_gallery]…) or Divi modules, none of which are in the check above,
	 * so the map, slider and styling never loaded there (found on jchctx.org, 2026-10-14).
	 */
	protected static function has_listing_tag() {
		global $post;
		return $post instanceof WP_Post && (bool) preg_match( '/\[(?:cd_listing_|cd_divi_)[a-z_]+/', $post->post_content );
	}

	/**
	 * A page built with this plugin's blocks stores them as block comments, not shortcodes, so
	 * has_shortcode() never saw them: a block on an otherwise-plain page rendered unstyled.
	 */
	protected static function has_plugin_block() {
		global $post;
		return $post instanceof WP_Post && false !== strpos( $post->post_content, '<!-- wp:city-directory/' );
	}

	/**
	 * Divi's own module system stores a page built with a City Directory Divi module
	 * (CD_Divi) as real shortcode syntax in post_content too, same as everything else here —
	 * just under a different tag (cd_divi_listings, not cd_listings) since a Divi module is
	 * itself registered as its own distinct WordPress shortcode. Every call site above still
	 * checks only the plain tag; this method itself also checks that tag's Divi-module
	 * equivalent, so a Divi-built page enqueues exactly the same assets a shortcode-built page
	 * would, with no call site needing to know Divi exists at all.
	 */
	const DIVI_TAG_MAP = array(
		'cd_search_form'        => 'cd_divi_search_form',
		'cd_listings'           => 'cd_divi_listings',
		'cd_submit_listing'     => 'cd_divi_submit_listing',
		'cd_my_subscription'    => 'cd_divi_my_subscription',
		'cd_login'              => 'cd_divi_login',
		'cd_events_calendar'    => 'cd_divi_events_calendar',
		'cd_featured_spotlight' => 'cd_divi_featured_spotlight',
		'cd_map'                => 'cd_divi_map',
		'cd_categories'         => 'cd_divi_categories',
		'cd_tags'               => 'cd_divi_tags',
		'cd_recently_viewed'    => 'cd_divi_recently_viewed',
		'cd_favourites'         => 'cd_divi_favourites',
	);

	protected static function has_shortcode( $tag ) {
		global $post;
		if ( ! $post instanceof WP_Post ) {
			return false;
		}
		if ( has_shortcode( $post->post_content, $tag ) ) {
			return true;
		}
		// A page built with the Submit Listing block (as on wearegoliadtx.com) has no shortcode in its
		// content, so it never got this form's scripts or reCAPTCHA (found 2026-12-08, Phase 115).
		if ( 'cd_submit_listing' === $tag && has_block( 'city-directory/submit-listing', $post ) ) {
			return true;
		}
		$divi_tag = self::DIVI_TAG_MAP[ $tag ] ?? null;
		return $divi_tag && has_shortcode( $post->post_content, $divi_tag );
	}
}

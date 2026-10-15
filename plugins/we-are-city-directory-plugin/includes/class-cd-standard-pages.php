<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The standard pages build themselves (Phase 61), the way GeoDirectory's installer does it, with
 * no button: Add Listing, Search page, Location and Terms and Conditions (GeoDirectory's own
 * names and addresses), plus My Listings and Log In, which this plugin's own forms and dashboard
 * link to and look for.
 *
 * Runs on a new install and on every plugin update (whenever the saved version differs from
 * CD_VERSION), like GeoDirectory. For each page:
 * 1. The page remembered in its option still exists (even in the Trash): nothing to do.
 * 2. Otherwise, a page that already does the job is adopted: a published page holding the
 *    shortcode, the block or the Divi module (Add Listing, My Listings, Log In); or a page at the
 *    same address (Search, Location, Terms). Adopting only records the page's ID, it never
 *    changes the page.
 * 3. Otherwise the page is created, as blocks when the block editor is in use, as shortcodes when
 *    the Classic Editor plugin or Divi is. Only the shortcodes or blocks: the design is the
 *    owner's.
 *
 * Never deletes anything: no code here, and the plugin has no uninstall routine. (GeoDirectory's
 * uninstall force-deletes the pages it created, even ones an owner has since rebuilt.)
 *
 * A page sitting at the right address but lacking the shortcode, block or Divi module is left
 * alone and never duplicated; the plugin's settings page says so (status_notes()), because the
 * plugin finds these three pages by what they contain.
 */
class CD_Standard_Pages {

	const VERSION_OPTION = 'cd_standard_pages_version';
	const LOCK_OPTION    = 'cd_standard_pages_running';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_create' ), 20 );
	}

	/**
	 * The pages. 'detect' = text whose presence in a published page's content means the page
	 * already does this job; with no 'detect', a page is adopted by its address (slug) alone.
	 * 'must_contain' pages are only adopted when they hold one of the 'detect' texts, because the
	 * plugin finds them by content.
	 *
	 * @return array<string,array>
	 */
	public static function definitions() {
		$pages = array(
			'add_listing' => array(
				'slug'         => 'add-listing',
				'title'        => __( 'Add Listing', 'city-directory' ),
				'detect'       => array( '[cd_submit_listing', 'wp:city-directory/submit-listing', 'cd_divi_submit_listing' ),
				'must_contain' => true,
				'shortcode'    => '[cd_submit_listing]',
				'blocks'       => '<!-- wp:city-directory/submit-listing /-->',
			),
			'search'      => array(
				'slug'      => 'search',
				'title'     => __( 'Search page', 'city-directory' ),
				'shortcode' => "[cd_search_form]\n\n[cd_listings use_current=\"yes\"]",
				'blocks'    => "<!-- wp:city-directory/search-form /-->\n\n<!-- wp:city-directory/listings {\"use_current\":\"yes\"} /-->",
			),
			'location'    => array(
				'slug'      => 'location',
				'title'     => __( 'Location', 'city-directory' ),
				'shortcode' => "[cd_search_form]\n\n[cd_map]\n\n[cd_listings show_map=\"no\"]",
				'blocks'    => "<!-- wp:city-directory/search-form /-->\n\n<!-- wp:city-directory/map /-->\n\n<!-- wp:city-directory/listings {\"show_map\":\"no\"} /-->",
			),
			'my_listings' => array(
				'slug'         => 'my-listings',
				'title'        => __( 'My Listings', 'city-directory' ),
				'detect'       => array( '[cd_my_subscription', 'wp:city-directory/my-subscription', 'cd_divi_my_subscription' ),
				'must_contain' => true,
				'shortcode'    => '[cd_my_subscription]',
				'blocks'       => '<!-- wp:city-directory/my-subscription /-->',
			),
			'log_in'      => array(
				'slug'         => 'log-in',
				'title'        => __( 'Log In', 'city-directory' ),
				'detect'       => array( '[cd_login', 'cd_divi_login' ),
				'must_contain' => true,
				// There is no login block, so a Shortcode block holds it.
				'shortcode'    => '[cd_login]',
				'blocks'       => "<!-- wp:shortcode -->\n[cd_login]\n<!-- /wp:shortcode -->",
			),
			'favourites'  => array(
				'slug'      => 'favourites',
				'title'     => __( 'Favourites', 'city-directory' ),
				'detect'    => array( '[cd_favourites', 'wp:city-directory/favourites', 'cd_divi_favourites' ),
				'shortcode' => '[cd_favourites]',
				'blocks'    => '<!-- wp:city-directory/favourites /-->',
			),
			'terms'       => array(
				'slug'      => 'terms-and-conditions',
				'title'     => __( 'Terms and Conditions', 'city-directory' ),
				// Like GeoDirectory's placeholder. It is NOT selected as the plugin's Terms page
				// (cd_terms_page_id is left alone), so nobody is asked to accept placeholder text.
				'shortcode' => 'ENTER YOUR SITE TERMS AND CONDITIONS HERE',
				'blocks'    => "<!-- wp:paragraph -->\n<p>ENTER YOUR SITE TERMS AND CONDITIONS HERE</p>\n<!-- /wp:paragraph -->",
			),
		);
		return apply_filters( 'cd_standard_pages', $pages );
	}

	/** Blocks when the block editor is in use; shortcodes for the Classic Editor plugin and Divi. */
	public static function use_blocks() {
		$blocks = true;
		if ( class_exists( 'Classic_Editor' ) ) {
			$blocks = false;
		}
		if ( 'Divi' === get_template() || defined( 'ET_BUILDER_VERSION' ) ) {
			$blocks = false;
		}
		// The plugin's blocks come from its build folder; without it the blocks would not exist.
		if ( ! WP_Block_Type_Registry::get_instance()->is_registered( 'city-directory/submit-listing' ) ) {
			$blocks = false;
		}
		return (bool) apply_filters( 'cd_standard_pages_use_blocks', $blocks );
	}

	public static function maybe_create() {
		if ( get_option( self::VERSION_OPTION ) === CD_VERSION ) {
			return;
		}
		// One request at a time, so two visitors arriving together cannot create the pages twice.
		if ( ! add_option( self::LOCK_OPTION, (string) time(), '', 'no' ) ) {
			if ( (int) get_option( self::LOCK_OPTION ) < time() - 300 ) {
				delete_option( self::LOCK_OPTION ); // A run that died; the next request tries again.
			}
			return;
		}
		self::create_missing();
		update_option( self::VERSION_OPTION, CD_VERSION );
		delete_option( self::LOCK_OPTION );
	}

	public static function create_missing() {
		$use_blocks = self::use_blocks();
		foreach ( self::definitions() as $key => $def ) {
			self::ensure( $key, $def, $use_blocks );
		}
	}

	/**
	 * @return int The page's ID (found, adopted or created), or 0 when none was made.
	 */
	public static function ensure( $key, array $def, $use_blocks ) {
		$option = 'cd_page_' . $key;
		$saved  = (int) get_option( $option, 0 );
		if ( $saved && get_post( $saved ) ) {
			return $saved; // Still exists (even in the Trash, so a deliberate deletion is respected).
		}

		if ( ! empty( $def['detect'] ) ) {
			$found = self::find_published_by_content( $def['detect'] );
			if ( $found ) {
				update_option( $option, $found );
				return $found;
			}
		}

		$by_slug = self::find_by_slug( $def['slug'] );
		if ( $by_slug ) {
			// A page at this address. Adopt it, unless the plugin needs the page to contain its
			// shortcode and this one does not: then leave it alone (see status_notes()).
			if ( empty( $def['must_contain'] ) ) {
				update_option( $option, $by_slug );
				return $by_slug;
			}
			return 0;
		}

		return self::create( $option, $def, $use_blocks );
	}

	protected static function create( $option, array $def, $use_blocks ) {
		$author = get_current_user_id();
		if ( ! $author ) {
			$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'orderby' => 'ID', 'fields' => 'ID' ) );
			$author = $admins ? (int) $admins[0] : 0;
		}
		$id = wp_insert_post(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'post_title'     => $def['title'],
				'post_name'      => $def['slug'],
				'post_content'   => $use_blocks ? $def['blocks'] : $def['shortcode'],
				'post_author'    => $author,
				'comment_status' => 'closed',
			),
			true
		);
		if ( is_wp_error( $id ) || ! $id ) {
			return 0;
		}
		update_option( $option, (int) $id );
		return (int) $id;
	}

	/** A published page whose content holds any of the texts, or 0. */
	public static function find_published_by_content( array $needles ) {
		global $wpdb;
		$clauses = array();
		$args    = array();
		foreach ( $needles as $needle ) {
			$clauses[] = 'post_content LIKE %s';
			$args[]    = '%' . $wpdb->esc_like( $needle ) . '%';
		}
		$sql = "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND ( " . implode( ' OR ', $clauses ) . ' ) ORDER BY ID ASC LIMIT 1';
		return (int) $wpdb->get_var( $wpdb->prepare( $sql, $args ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- placeholders are built above.
	}

	/** A page at this address in any status (the Trash included), or 0. Same lookup as GeoDirectory's. */
	public static function find_by_slug( $slug ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_name = %s AND post_type = 'page' ORDER BY ID ASC LIMIT 1", $slug ) );
	}

	/**
	 * One line per page the plugin needs to find but cannot: the page exists at the standard
	 * address and lacks the shortcode, block or Divi module. Information only, for the plugin's
	 * settings page; nothing here edits a page.
	 *
	 * @return string[]
	 */
	public static function status_notes() {
		$notes = array();
		foreach ( self::definitions() as $key => $def ) {
			if ( empty( $def['must_contain'] ) || empty( $def['detect'] ) ) {
				continue;
			}
			if ( self::find_published_by_content( $def['detect'] ) ) {
				continue;
			}
			$by_slug = self::find_by_slug( $def['slug'] );
			if ( $by_slug && get_post( $by_slug ) ) {
				$notes[ $key ] = sprintf(
					/* translators: 1: page title, 2: the shortcode */
					__( 'The page "%1$s" exists but is missing %2$s, so the plugin cannot use it.', 'city-directory' ),
					get_the_title( $by_slug ),
					$def['shortcode']
				);
			}
		}
		return $notes;
	}
}

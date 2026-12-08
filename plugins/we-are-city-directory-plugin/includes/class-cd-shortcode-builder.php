<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A visual "pick a shortcode, fill in its options, get the generated text" tool — for anyone
 * placing this plugin's shortcodes without hand-typing attribute syntax, especially Divi/
 * Elementor users who have no native block-editor equivalent to fall back on (see CD_Blocks
 * for the Gutenberg-native version of the same functionality). Three entry points share one
 * registry() so they can never drift apart:
 * - a standalone admin page (builds the shortcode text to copy/paste into a page builder);
 * - a "City Directory Shortcode" button beside "Add Media" in any classic editor (wp_editor()),
 *   which opens a pop-up and inserts into that editor;
 * - a "City Directory Shortcode" item in the block editor's ⋮ menu, which opens the same pop-up
 *   and inserts a Shortcode block (Phase 57).
 *
 * The pop-up and its script only load on a screen that has one of those editors, so a screen
 * without one carries no dead markup.
 */
class CD_Shortcode_Builder {

	const PAGE_SLUG = 'city-directory-shortcodes';

	/** Set once a classic editor or the block editor on this screen needs the pop-up. */
	protected static $modal_needed = false;

	protected static $enqueued = false;

	public static function init() {
		add_action( 'media_buttons', array( __CLASS__, 'render_button' ), 20 );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'enqueue_block_editor' ) );
		add_action( 'admin_footer', array( __CLASS__, 'render_modal' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
	}

	public static function add_menu() {
		add_submenu_page(
			CD_Directory_Types::MENU_SLUG,
			__( 'Shortcode Builder', 'city-directory' ),
			__( 'Shortcode Builder', 'city-directory' ),
			'edit_posts',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	public static function render_page() {
		include CD_PLUGIN_DIR . 'templates/admin/shortcode-builder.php';
	}

	/** The standalone page. Editor screens load the same files only once an editor asks for them. */
	public static function enqueue( $hook ) {
		if ( isset( $_GET['page'] ) && self::PAGE_SLUG === $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification -- only picks which screen this is.
			self::enqueue_assets();
		}
	}

	protected static function enqueue_assets() {
		if ( self::$enqueued ) {
			return;
		}
		self::$enqueued = true;
		wp_enqueue_style( 'cd-admin', CD_PLUGIN_URL . 'assets/css/city-directory-admin.css', array(), CD_VERSION );
		// The searchable picker (Choices.js) used for long lists, the same files as the Add a listing page.
		wp_enqueue_style( 'cd-choices', CD_PLUGIN_URL . 'assets/vendor/choices/choices.min.css', array(), '11.2.4' );
		wp_enqueue_script( 'cd-choices', CD_PLUGIN_URL . 'assets/vendor/choices/choices.min.js', array(), '11.2.4', true );
		wp_enqueue_script( 'cd-shortcode-builder', CD_PLUGIN_URL . 'assets/js/city-directory-shortcode-builder.js', array( 'cd-choices' ), CD_VERSION, true );
		wp_localize_script( 'cd-shortcode-builder', 'cdShortcodeBuilder', array(
			'registry'     => self::registry(),
			'fieldsByType' => CD_Custom_Fields::fields_by_type(),
			'sources'      => CD_Listing_Display::sources(),
			'yes'          => __( 'Yes', 'city-directory' ),
			'no'           => __( 'No', 'city-directory' ),
			'insert'       => __( 'Insert', 'city-directory' ),
			'copy'         => __( 'Copy to Clipboard', 'city-directory' ),
			'copied'       => __( 'Copied!', 'city-directory' ),
			'copyFailed'   => __( 'Couldn\'t copy — select the text and copy it yourself.', 'city-directory' ),
		) );
	}

	/**
	 * The button beside "Add Media". media_buttons only fires inside a classic editor
	 * (wp_editor()) — never in the block editor — and only admin screens print the pop-up, so a
	 * front-end wp_editor() gets no button.
	 */
	public static function render_button( $editor_id = 'content' ) {
		if ( ! is_admin() || ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		self::$modal_needed = true;
		self::enqueue_assets(); // Late enqueues still print in the admin footer.
		printf(
			'<button type="button" class="button cd-shortcode-builder-btn" data-editor-id="%s"><span class="dashicons dashicons-location-alt" style="vertical-align:text-bottom;line-height:1;"></span> %s</button>',
			esc_attr( $editor_id ),
			esc_html__( 'We Are City Hub Shortcode', 'city-directory' )
		);
	}

	/**
	 * The block editor's ⋮ menu item. Only on post edit screens, where shortcodes get written:
	 * the site and widget editors don't run the post editor that the menu item plugs into.
	 */
	public static function enqueue_block_editor() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'post' !== $screen->base || ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		self::$modal_needed = true;
		self::enqueue_assets();
		wp_enqueue_script(
			'cd-shortcode-builder-editor',
			CD_PLUGIN_URL . 'assets/js/city-directory-shortcode-builder-editor.js',
			array( 'cd-shortcode-builder', 'wp-plugins', 'wp-element', 'wp-edit-post', 'wp-data', 'wp-blocks' ),
			CD_VERSION,
			true
		);
		wp_localize_script( 'cd-shortcode-builder-editor', 'cdShortcodeBuilderEditor', array(
			'label' => __( 'We Are City Hub Shortcode', 'city-directory' ),
		) );
	}

	public static function render_modal() {
		if ( ! self::$modal_needed ) {
			return;
		}
		?>
		<div id="cd-shortcode-builder-modal" class="cd-sb-modal" hidden>
			<div class="cd-sb-modal-backdrop"></div>
			<div class="cd-sb-modal-box" role="dialog" aria-modal="true" aria-labelledby="cd-sb-modal-title">
				<button type="button" class="cd-sb-modal-close" aria-label="<?php esc_attr_e( 'Close', 'city-directory' ); ?>"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>
				<h2 id="cd-sb-modal-title"><?php esc_html_e( 'Insert a We Are City Hub Shortcode', 'city-directory' ); ?></h2>
				<div class="cd-sb-builder" data-mode="insert"></div>
			</div>
		</div>
		<?php
	}

	/**
	 * The one source of truth for every buildable shortcode and its configurable attributes —
	 * drives both the modal and the standalone page's form rendering in JS.
	 */
	public static function registry() {
		$post_types = CD_Directory_Types::select_options();
		$image_sizes = array(
			array( 'value' => 'thumbnail', 'label' => __( 'Thumbnail', 'city-directory' ) ),
			array( 'value' => 'medium', 'label' => __( 'Medium', 'city-directory' ) ),
			array( 'value' => 'large', 'label' => __( 'Large', 'city-directory' ) ),
			array( 'value' => 'full', 'label' => __( 'Full Size', 'city-directory' ) ),
		);

		return array(
			'cd_listings'         => array(
				'label'  => __( 'Listings (grid, list or carousel, with map)', 'city-directory' ),
				'fields' => self::display_fields( 'listings' ),
			),
			'cd_featured_listing' => array(
				'label'  => __( 'Featured Listing', 'city-directory' ),
				'fields' => self::display_fields( 'spotlight' ),
			),
			'cd_search_form'      => array(
				'label'  => __( 'Search Form', 'city-directory' ),
				'fields' => self::display_fields( 'search' ),
			),
			'cd_map'              => array(
				'label'  => __( 'Map', 'city-directory' ),
				'fields' => self::display_fields( 'map' ),
			),
			'cd_categories'       => array(
				'label'  => __( 'Categories', 'city-directory' ),
				'fields' => self::display_fields( 'categories' ),
			),
			'cd_recently_viewed'  => array(
				'label'  => __( 'Recently Viewed', 'city-directory' ),
				'fields' => self::display_fields( 'recent' ),
			),
			'cd_favourites'       => array(
				'label'  => __( 'Favourites (My favourites list)', 'city-directory' ),
				'fields' => self::display_fields( 'favourites' ),
			),
			'cd_tags'             => array(
				'label'  => __( 'Tags', 'city-directory' ),
				'fields' => self::display_fields( 'tags' ),
			),
			'cd_submit_listing'   => array(
				'label'  => __( 'Submission Form', 'city-directory' ),
				'fields' => array(
					array( 'key' => 'post_type', 'label' => __( 'Custom Post Type', 'city-directory' ), 'type' => 'select', 'options' => $post_types, 'optional' => true ),
				),
			),
			'cd_my_subscription'  => array( 'label' => __( 'My Subscription Manager', 'city-directory' ), 'fields' => array() ),
			'cd_archive_title'    => array( 'label' => __( 'Archive: Title', 'city-directory' ), 'fields' => array() ),
			'cd_listing_title'    => array( 'label' => __( 'Listing: Title', 'city-directory' ), 'fields' => array() ),
			'cd_listing_content'  => array( 'label' => __( 'Listing: Description', 'city-directory' ), 'fields' => array() ),
			'cd_listing_image'    => array(
				'label'  => __( 'Listing: Featured Image', 'city-directory' ),
				'fields' => array(
					array( 'key' => 'size', 'label' => __( 'Image Size', 'city-directory' ), 'type' => 'select', 'options' => $image_sizes, 'optional' => true ),
				),
			),
			'cd_listing_address'    => array( 'label' => __( 'Listing: Address', 'city-directory' ), 'fields' => array() ),
			'cd_listing_map'        => array( 'label' => __( 'Listing: Map', 'city-directory' ), 'fields' => array() ),
			'cd_listing_categories' => array( 'label' => __( 'Listing: Categories', 'city-directory' ), 'fields' => array() ),
			'cd_listing_rating'     => array( 'label' => __( 'Listing: Rating', 'city-directory' ), 'fields' => array() ),
			'cd_listing_reviews'    => array( 'label' => __( 'Listing: Reviews', 'city-directory' ), 'fields' => array() ),
			'cd_listing_claim'      => array( 'label' => __( 'Listing: Claim This Listing', 'city-directory' ), 'fields' => array() ),
			'cd_listing_contact'    => array( 'label' => __( 'Listing: Contact Form', 'city-directory' ), 'fields' => array() ),
			'cd_listing_event_details' => array( 'label' => __( 'Listing: Event Details', 'city-directory' ), 'fields' => array() ),
			'cd_listing_badges'     => array( 'label' => __( 'Listing: Badges', 'city-directory' ), 'fields' => array() ),
			'cd_listing_hours'      => array( 'label' => __( 'Listing: Hours (Open now)', 'city-directory' ), 'fields' => array() ),
			'cd_listing_directions' => array( 'label' => __( 'Listing: Get Directions', 'city-directory' ), 'fields' => array() ),
			'cd_listing_favourite'  => array( 'label' => __( 'Listing: Favourite (thumbs-up)', 'city-directory' ), 'fields' => array() ),
			'cd_listing_report'     => array( 'label' => __( 'Listing: Report This Listing', 'city-directory' ), 'fields' => array() ),
			'cd_listing_gallery'    => array( 'label' => __( 'Listing: Photos (slider or grid)', 'city-directory' ), 'fields' => array() ),
			'cd_listing_next_prev'  => array(
				'label'  => __( 'Listing: Next / Previous Listing', 'city-directory' ),
				'fields' => array(
					array( 'key' => 'same_category', 'label' => __( 'Only listings in the same category', 'city-directory' ), 'type' => 'select', 'options' => array( array( 'value' => 'yes', 'label' => __( 'Yes', 'city-directory' ) ) ), 'optional' => true ),
				),
			),
			'cd_listing_features'   => array(
				'label'  => __( 'Listing: Features (ticked boxes and tags)', 'city-directory' ),
				'fields' => array(
					array( 'key' => 'source', 'label' => __( 'Show', 'city-directory' ), 'type' => 'select', 'options' => array( array( 'value' => 'fields', 'label' => __( 'Ticked checkbox fields only', 'city-directory' ) ), array( 'value' => 'tags', 'label' => __( 'Tags only', 'city-directory' ) ) ), 'optional' => true ),
					array( 'key' => 'fields', 'label' => __( 'Only these checkbox fields (keys, comma-separated)', 'city-directory' ), 'type' => 'text', 'optional' => true ),
				),
			),
			'cd_listing_linked'     => array(
				'label'  => __( 'Listing: Linked Listings', 'city-directory' ),
				'fields' => array(
					array( 'key' => 'post_type', 'label' => __( 'Only Show This Custom Post Type', 'city-directory' ), 'type' => 'select', 'options' => $post_types, 'optional' => true ),
				),
			),
			'cd_events_calendar'    => array(
				'label'  => __( 'Events Calendar', 'city-directory' ),
				'fields' => array(
					array( 'key' => 'post_type', 'label' => __( 'Custom Post Type', 'city-directory' ), 'type' => 'select', 'options' => $post_types, 'optional' => true ),
				),
			),
			'cd_listing_field'      => array(
				'label'  => __( 'Listing: One Custom Field', 'city-directory' ),
				'fields' => array(
					array( 'key' => '_helper_post_type', 'label' => __( 'Custom Post Type (to pick a field from)', 'city-directory' ), 'type' => 'select', 'options' => $post_types, 'optional' => true, 'helper_only' => true ),
					array( 'key' => 'key', 'label' => __( 'Field', 'city-directory' ), 'type' => 'field_key', 'optional' => false ),
				),
			),
			'cd_listing_fields'     => array(
				'label'  => __( 'Listing: All Custom Fields', 'city-directory' ),
				'fields' => array(
					array( 'key' => 'exclude', 'label' => __( 'Exclude Keys (comma-separated)', 'city-directory' ), 'type' => 'text', 'optional' => true ),
				),
			),
		);
	}

	/**
	 * Builder fields for a listings display, from CD_Listing_Display::schema() — the same
	 * settings as the block and the Divi module. Blank always means "the default", so the
	 * generated shortcode only carries what was changed.
	 */
	protected static function display_fields( $kind ) {
		$groups = CD_Listing_Display::groups( $kind );
		$fields = array();
		foreach ( CD_Listing_Display::schema( $kind ) as $key => $field ) {
			$out = array(
				'key'      => $key,
				'label'    => $field['label'],
				'type'     => $field['type'],
				'group'    => $groups[ $field['group'] ] ?? '',
				'optional' => true,
			);
			if ( isset( $field['options'] ) && 'toggle' !== $field['type'] ) {
				$out['options'] = array();
				foreach ( $field['options'] as $value => $label ) {
					if ( '' !== (string) $value ) {
						$out['options'][] = array( 'value' => (string) $value, 'label' => $label );
					}
				}
			}
			if ( isset( $field['source'] ) ) {
				$out['source'] = $field['source'];
			}
			if ( ! empty( $field['help'] ) ) {
				$out['help'] = $field['help'];
			}
			$fields[] = $out;
		}
		return $fields;
	}
}

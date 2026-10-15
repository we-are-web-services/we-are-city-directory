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
 * CD_Dynamic_Tags' cd_listing_* shortcodes (one piece of the current listing's data, for building
 * a listing page in Divi's Theme Builder) share one module, Listing Field, the counterpart of the
 * block editor's Listing Data block (Phase 57).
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
		require_once $dir . 'class-cd-divi-map.php';
		require_once $dir . 'class-cd-divi-categories.php';
		require_once $dir . 'class-cd-divi-tags.php';
		require_once $dir . 'class-cd-divi-recently-viewed.php';
		require_once $dir . 'class-cd-divi-favourites.php';
		require_once $dir . 'class-cd-divi-listing-field.php';

		new CD_Divi_Listings();
		new CD_Divi_Search_Form();
		new CD_Divi_Submit_Listing();
		new CD_Divi_Login();
		new CD_Divi_Featured_Spotlight();
		new CD_Divi_My_Subscription();
		new CD_Divi_Events_Calendar();
		new CD_Divi_Map();
		new CD_Divi_Categories();
		new CD_Divi_Tags();
		new CD_Divi_Recently_Viewed();
		new CD_Divi_Favourites();
		new CD_Divi_Listing_Field();
	}

	/**
	 * True while Divi's builder is drawing a module — the Visual Builder itself, its AJAX
	 * previews, or the backend builder's preview — rather than a visitor's page.
	 */
	public static function is_builder() {
		if ( function_exists( 'et_core_is_fb_enabled' ) && et_core_is_fb_enabled() ) {
			return true;
		}
		if ( function_exists( 'is_et_pb_preview' ) && is_et_pb_preview() ) {
			return true;
		}
		$action = isset( $_POST['action'] ) ? sanitize_key( wp_unslash( $_POST['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- only tells which request this is.
		return wp_doing_ajax() && 0 === strpos( $action, 'et_fb_' );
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
	 * Every sort option across every type, for the Listings module's Sort select (Divi can't
	 * change one select's options when another changes). The ids that several types share
	 * (Featured, Newest, …) appear once. A type without the picked option uses its default.
	 *
	 * @return array<string, string> value => label.
	 */
	public static function sort_field_options() {
		$options = array( '' => esc_html__( "— Type's default —", 'city-directory' ) );
		foreach ( CD_Sorting::select_options_by_type() as $choices ) {
			foreach ( $choices as $choice ) {
				if ( ! isset( $options[ $choice['value'] ] ) ) {
					$options[ $choice['value'] ] = $choice['label'];
				}
			}
		}
		return $options;
	}

	/**
	 * Divi fields for a listings display, from CD_Listing_Display::schema() — the same settings
	 * as the block and the shortcode. Toggles become Divi's Yes/No switches; a fixed list of
	 * choices (layouts) becomes checkboxes; lists that depend on the chosen type (categories,
	 * tags) and badges are comma-separated slugs, because Divi stores checkbox choices by
	 * position and those lists change as terms are added.
	 *
	 * @param string $kind 'listings' or 'spotlight'.
	 */
	public static function display_fields( $kind ) {
		$fields = array();
		foreach ( CD_Listing_Display::schema( $kind ) as $key => $field ) {
			$divi = array(
				'label'           => esc_html( $field['label'] ),
				'option_category' => 'basic_option',
				'toggle_slug'     => 'cd_' . $field['group'],
				'tab_slug'        => in_array( $field['group'], CD_Listing_Display::STYLE_GROUPS, true ) ? 'advanced' : 'general',
			);
			if ( ! empty( $field['help'] ) ) {
				$divi['description'] = esc_html( $field['help'] );
			}
			switch ( $field['type'] ) {
				case 'toggle':
					$divi['type']    = 'yes_no_button';
					$divi['options'] = array( 'on' => esc_html__( 'Yes', 'city-directory' ), 'off' => esc_html__( 'No', 'city-directory' ) );
					$divi['default'] = 'yes' === $field['default'] ? 'on' : 'off';
					break;
				case 'select':
					$divi['type'] = 'select';
					if ( isset( $field['options'] ) ) {
						$divi['options'] = array_map( 'esc_html', $field['options'] );
					} elseif ( 'post_types' === $field['source'] ) {
						$divi['options'] = array( '' => esc_html( $field['empty'] ?? '' ) ) + array_slice( self::post_type_field_options(), 1, null, true );
					} elseif ( 'sort' === $field['source'] ) {
						$divi['options'] = self::sort_field_options();
					}
					$divi['default'] = $field['default'];
					break;
				case 'multicheck':
					if ( 'layouts' === $field['source'] ) {
						$divi['type']    = 'multiple_checkboxes';
						$divi['options'] = wp_list_pluck( CD_Listing_Display::layout_options(), 'label', 'value' );
						$divi['default'] = '';
					} else {
						$divi['type']        = 'text';
						$divi['default']     = '';
						$divi['description'] = trim( ( $divi['description'] ?? '' ) . ' ' . esc_html__( 'Comma-separated slugs.', 'city-directory' ) );
					}
					break;
				default:
					$divi['type']    = 'text';
					$divi['default'] = (string) $field['default'];
			}
			// Divi's show_if takes one value per field; conditions with several allowed values
			// are left off so the setting simply always shows.
			if ( ! empty( $field['show_if'] ) ) {
				$show_if = array();
				foreach ( $field['show_if'] as $other => $values ) {
					if ( 1 !== count( $values ) ) {
						$show_if = array();
						break;
					}
					$other_field      = CD_Listing_Display::schema( $kind )[ $other ] ?? null;
					$show_if[ $other ] = $other_field && 'toggle' === $other_field['type'] ? ( 'yes' === $values[0] ? 'on' : 'off' ) : $values[0];
				}
				if ( $show_if ) {
					$divi['show_if'] = $show_if;
				}
			}
			$fields[ $key ] = $divi;
		}
		return $fields;
	}

	/** The settings modal's toggle groups for display_fields(). */
	public static function display_toggles( $kind ) {
		$general  = array();
		$advanced = array();
		$priority = 1;
		foreach ( CD_Listing_Display::groups( $kind ) as $group => $title ) {
			$toggle = array( 'title' => esc_html( $title ), 'priority' => $priority++ );
			if ( in_array( $group, CD_Listing_Display::STYLE_GROUPS, true ) ) {
				$advanced[ 'cd_' . $group ] = $toggle;
			} else {
				$general[ 'cd_' . $group ] = $toggle;
			}
		}
		return array(
			'general'  => array( 'toggles' => $general ),
			'advanced' => array( 'toggles' => $advanced ),
		);
	}

	/**
	 * Turns a module's props back into shortcode-style settings: Divi's on/off into yes/no, its
	 * positional checkbox string into values. $attrs (the raw saved attributes) carries the
	 * settings a module saved before Phase 45 (category, orderby, badge), which are no longer
	 * fields but still count.
	 */
	public static function display_atts( $kind, array $props, array $attrs ) {
		$atts = array();
		foreach ( CD_Listing_Display::schema( $kind ) as $key => $field ) {
			if ( ! isset( $props[ $key ] ) ) {
				continue;
			}
			$value = (string) $props[ $key ];
			if ( 'toggle' === $field['type'] ) {
				$value = 'on' === $value ? 'yes' : ( 'off' === $value ? 'no' : $value );
			} elseif ( 'multicheck' === $field['type'] && 'layouts' === $field['source'] ) {
				$flags  = explode( '|', $value );
				$picked = array();
				foreach ( CD_Listing_Display::layout_options() as $i => $option ) {
					if ( 'on' === ( $flags[ $i ] ?? '' ) ) {
						$picked[] = $option['value'];
					}
				}
				$value = implode( ',', $picked );
			}
			$atts[ $key ] = $value;
		}
		foreach ( array( 'category', 'orderby', 'badge' ) as $legacy ) {
			if ( ! empty( $attrs[ $legacy ] ) ) {
				$atts[ $legacy ] = sanitize_text_field( $attrs[ $legacy ] );
			}
		}
		return $atts;
	}
}

<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Favourites (Phase 62): a thumbs-up on every card and listing page, and a "My favourites" list.
 *
 * Browser-only, like Recently Viewed (Phase 49): the visitor's picks are kept in their own browser
 * (localStorage, written by city-directory-listings.js) and nothing is stored on the server. There
 * is no account, no login and no profile, and there never will be (David, 2026-10-15). No counts
 * either, since nothing is shared between visitors.
 *
 * - button_html(): the thumbs-up button. It prints hidden; the script shows it, and fills in its
 *   picked / not-picked look, only when the browser lets it save something.
 * - [cd_favourites]: an empty shell the script fills with the picked listings' cards, fetched
 *   from the /favourites route (the same way /recent works).
 * - Switched on or off for the whole site in Settings (on by default); a display can also hide it
 *   with its own "Favourite (thumbs-up)" card setting.
 */
class CD_Favourites {

	const OPTION = 'cd_favourites_enabled';

	/** The most listings one browser keeps; the oldest pick drops off first. */
	const CAP = 100;

	public static function init() {
		add_shortcode( 'cd_favourites', array( __CLASS__, 'render' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/** On unless the owner switched it off in Settings. */
	public static function enabled() {
		return (bool) apply_filters( 'cd_favourites_enabled', 1 === (int) get_option( self::OPTION, 1 ) );
	}

	/**
	 * The thumbs-up button for one listing, or '' when favourites are switched off. Printed hidden:
	 * city-directory-listings.js unhides it only where the browser can save, and sets its label,
	 * aria-pressed and picked look from what the visitor has picked.
	 */
	public static function button_html( $post_id, $post_type = '', $extra_class = '' ) {
		$post_id = (int) $post_id;
		if ( ! $post_id || ! self::enabled() ) {
			return '';
		}
		$label = __( 'Add to favourites', 'city-directory' );
		return sprintf(
			'<button type="button" class="cd-favourite%1$s" data-cd-favourite="%2$d" data-cd-type="%3$s" aria-pressed="false" aria-label="%4$s" title="%4$s" hidden>%5$s</button>',
			$extra_class ? ' ' . esc_attr( $extra_class ) : '',
			$post_id,
			esc_attr( (string) $post_type ),
			esc_attr( $label ),
			CD_Icons::html( 'fa-solid fa-thumbs-up' ) // phpcs:ignore -- escaped in CD_Icons.
		);
	}

	/**
	 * [cd_favourites]: the listings this visitor picked. Which ones is known only to their
	 * browser, so this prints a shell and the script fills it in.
	 */
	public static function render( $atts ) {
		if ( ! self::enabled() ) {
			return '';
		}
		$s = CD_Listing_Display::normalize( (array) $atts, 'favourites' );
		return sprintf(
			'<section class="cd-favourites" data-cd-favourites="%s">%s<div data-cd-favourites-items></div><p class="cd-favourites-empty" data-cd-favourites-empty hidden>%s</p><p class="cd-favourites-note">%s</p></section>',
			esc_attr( wp_json_encode( $s ) ),
			'' !== $s['heading'] ? '<h2 class="cd-favourites-heading">' . esc_html( $s['heading'] ) . '</h2>' : '',
			esc_html( $s['empty_text'] ),
			esc_html__( 'Saved in this browser only.', 'city-directory' )
		);
	}

	public static function register_routes() {
		register_rest_route(
			'city-directory/v1',
			'/favourites',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => array( __CLASS__, 'rest_favourites' ),
				'args'                => array(
					'ids'  => array( 'type' => 'string', 'required' => true ),
					'atts' => array( 'type' => 'string' ),
				),
			)
		);
	}

	/**
	 * Cards for the given listing IDs, in that order: published listings only. Also says which IDs
	 * it found, so the browser can forget picks that were deleted or unpublished.
	 */
	public static function rest_favourites( WP_REST_Request $request ) {
		$atts  = json_decode( (string) $request->get_param( 'atts' ), true );
		$s     = CD_Listing_Display::normalize( is_array( $atts ) ? $atts : array(), 'favourites' );
		$ids   = array_slice( array_unique( array_filter( array_map( 'absint', explode( ',', (string) $request->get_param( 'ids' ) ) ) ) ), 0, self::CAP );
		$count = max( 1, min( self::CAP, (int) ( $s['count'] ?: self::CAP ) ) );
		$types = wp_list_pluck( CD_Directory_Types::all( true ), 'post_type' );
		$items = array();
		$found = array();
		foreach ( $ids as $id ) {
			$post = get_post( $id );
			if ( ! $post || 'publish' !== $post->post_status || ! in_array( $post->post_type, $types, true ) ) {
				continue;
			}
			$found[] = $id; // Still a real listing, even if this display's type setting hides it.
			if ( $s['post_type'] && $post->post_type !== $s['post_type'] ) {
				continue;
			}
			if ( count( $items ) >= $count ) {
				continue;
			}
			$item = CD_Listing_Card::item_from_post( $id );
			if ( $item ) {
				$items[] = $item;
			}
		}
		$html = '';
		if ( $items ) {
			$display = CD_Listing_Display::display_vars( $s, 'favourites' );
			ob_start();
			include CD_PLUGIN_DIR . 'templates/listing-items.php';
			$html = ob_get_clean();
		}
		$response = rest_ensure_response( array( 'html' => $html, 'ids' => $found ) );
		$response->header( 'Cache-Control', 'no-store' );
		return $response;
	}
}

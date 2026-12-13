<?php
/**
 * A "Facebook" box on a listing's page, for packages that include the "Facebook Posts" field: the business's own Facebook Page, shown with
 * Facebook's free Page Plugin. The owner does nothing except have a Facebook Page link saved on
 * the listing. No Meta app, token or review is involved, and nothing is read from Facebook by us.
 *
 * Privacy: nothing is requested from Facebook until the visitor clicks "Show Facebook posts".
 * Then a Facebook iframe is added to the page. Until then the page only holds a button.
 *
 * @package CityDirectory
 */

defined( 'ABSPATH' ) || exit;

class CD_Facebook_Box {

	const OPTION_HEIGHT = 'cd_fbbox_height';
	const FIELD_KEY     = 'facebook';
	const POSTS_KEY     = 'facebook_posts';

	/* ------------------------------------------------------------------ settings */

	public static function height() {
		$h = (int) get_option( self::OPTION_HEIGHT, 600 );
		return max( 300, min( 1000, $h ?: 600 ) );
	}

	public static function sanitize_height( $value ) {
		return max( 300, min( 1000, (int) $value ?: 600 ) );
	}

	/* ------------------------------------------------------------------ the Page link */

	/**
	 * A clean Facebook Page address from whatever the owner typed, or '' when it is not one the
	 * Page Plugin can show. Pages, profile.php?id= Pages and /pages/Name/ID links pass. Groups,
	 * events, share and watch links, and anything not on facebook.com, do not.
	 */
	public static function clean_page_url( $raw ) {
		$raw = trim( (string) $raw );
		if ( '' === $raw ) {
			return '';
		}
		if ( ! preg_match( '#^https?://#i', $raw ) ) {
			$raw = 'https://' . ltrim( $raw, '/' );
		}
		$parts = wp_parse_url( $raw );
		if ( empty( $parts['host'] ) ) {
			return '';
		}
		$host = strtolower( $parts['host'] );
		if ( ! in_array( $host, array( 'facebook.com', 'www.facebook.com', 'm.facebook.com', 'web.facebook.com', 'fb.com', 'www.fb.com' ), true ) ) {
			return '';
		}
		$path  = trim( (string) ( $parts['path'] ?? '' ), '/' );
		$first = strtolower( strtok( $path, '/' ) );
		if ( '' === $path ) {
			return '';
		}
		$blocked = array( 'groups', 'events', 'hashtag', 'marketplace', 'watch', 'stories', 'login', 'login.php', 'sharer', 'sharer.php', 'share', 'share.php', 'dialog', 'plugins', 'photo', 'photo.php', 'photos', 'permalink.php', 'story.php', 'reel', 'reels', 'gaming', 'bookmarks', 'help', 'policies', 'privacy', 'ads' );
		if ( in_array( $first, $blocked, true ) ) {
			return '';
		}
		if ( 'profile.php' === $first ) {
			parse_str( (string) ( $parts['query'] ?? '' ), $q );
			$id = preg_replace( '/\D+/', '', (string) ( $q['id'] ?? '' ) );
			return '' === $id ? '' : 'https://www.facebook.com/profile.php?id=' . $id;
		}
		return 'https://www.facebook.com/' . implode( '/', array_map( 'rawurlencode', explode( '/', $path ) ) );
	}

	/** The cleaned Page address saved on this listing, or ''. */
	public static function page_url_for( $listing_id ) {
		$details = CD_DB::get_details( (int) $listing_id );
		return self::clean_page_url( (string) ( $details[ self::FIELD_KEY ] ?? '' ) );
	}

	/* ------------------------------------------------------------------ who sees it */

	/**
	 * True when the listing's package includes the "Facebook Posts" field, the owner has not
	 * unticked it, the listing is published and its Facebook link is a Page address. The field
	 * is added to a type in the Custom Fields editor and limited to packages there, so a new tier
	 * gets the box by ticking it on the field. The filter lets a site widen or narrow that.
	 */
	public static function should_show( $listing ) {
		if ( ! $listing instanceof WP_Post || 'publish' !== $listing->post_status ) {
			return false;
		}
		if ( ! in_array( $listing->post_type, CD_Listing_Updates::parent_post_types(), true ) ) {
			return false;
		}
		$show = false;
		$field = self::posts_field( $listing->post_type );
		if ( $field ) {
			$package_id = CD_Packages::current_id_for_listing( $listing->ID );
			if ( CD_Custom_Fields::in_package( $field, $package_id ) ) {
				$details = CD_DB::get_details( $listing->ID, $listing->post_type );
				$show    = ! empty( $details[ self::POSTS_KEY ] ) && '' !== self::clean_page_url( (string) ( $details[ self::FIELD_KEY ] ?? '' ) );
			}
		}
		return (bool) apply_filters( 'cd_facebook_box_show', $show, $listing );
	}

	/** The type's "Facebook Posts" field row, or null when the type does not have it. */
	public static function posts_field( $post_type ) {
		foreach ( CD_Custom_Fields::for_type( $post_type ) as $field ) {
			if ( self::POSTS_KEY === $field['field_key'] ) {
				return $field;
			}
		}
		return null;
	}

	/* ------------------------------------------------------------------ the box */

	public static function iframe_src( $page_url ) {
		return add_query_arg(
			array(
				// add_query_arg() does not encode values, so the Page address is encoded here (Phase 130).
				'href'                  => rawurlencode( $page_url ),
				'tabs'                  => 'timeline',
				'width'                 => 500,
				'height'                => self::height(),
				'small_header'          => 'true',
				'adapt_container_width' => 'true',
				'hide_cover'            => 'false',
				'show_facepile'         => 'false',
			),
			'https://www.facebook.com/plugins/page.php'
		);
	}

	public static function render_box( $listing ) {
		if ( ! self::should_show( $listing ) ) {
			return '';
		}
		$url = self::page_url_for( $listing->ID );
		wp_enqueue_script( 'cd-facebook-box', CD_PLUGIN_URL . 'assets/js/city-directory-facebook-box.js', array(), CD_VERSION, true );
		return sprintf(
			'<section class="cd-facebook-box" id="cd-facebook-box" data-src="%1$s" data-height="%2$d"><h2>%3$s</h2><p class="cd-facebook-box__intro">%4$s</p><button type="button" class="cd-button cd-facebook-box__load">%5$s</button><p class="cd-facebook-box__note">%6$s</p><p class="cd-facebook-box__link"><a href="%7$s" target="_blank" rel="noopener noreferrer">%8$s</a></p></section>',
			esc_url( self::iframe_src( $url ) ),
			(int) self::height(),
			esc_html__( 'Facebook', 'city-directory' ),
			esc_html__( 'Recent posts from this business on Facebook.', 'city-directory' ),
			esc_html__( 'Show Facebook posts', 'city-directory' ),
			esc_html__( 'Nothing is loaded from Facebook until you click. Facebook may collect information about your visit.', 'city-directory' ),
			esc_url( $url ),
			esc_html__( 'Open this business on Facebook', 'city-directory' )
		);
	}
}

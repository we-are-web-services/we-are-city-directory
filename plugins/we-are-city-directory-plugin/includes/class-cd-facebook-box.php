<?php
/**
 * A "Facebook" box on a Featured listing's page: the business's own Facebook Page, shown with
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

	const OPTION_ENABLED = 'cd_fbbox_enabled';
	const OPTION_HEIGHT  = 'cd_fbbox_height';
	const META_OFF       = '_cd_fbbox_off';
	const FIELD_KEY      = 'facebook';
	const NONCE_FIELD    = 'cd_fbbox_present';

	public static function init() {
		add_action( 'save_post', array( __CLASS__, 'save_switch_admin' ), 20 );
	}

	/* ------------------------------------------------------------------ settings */

	public static function enabled() {
		return (bool) get_option( self::OPTION_ENABLED, 1 );
	}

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

	public static function switched_off( $listing_id ) {
		return (bool) get_post_meta( (int) $listing_id, self::META_OFF, true );
	}

	/**
	 * Featured listings (the same rule as Listing Stats), published, with a usable Page link, with
	 * the owner not having switched it off. The filter lets a site widen or narrow who gets it.
	 */
	public static function should_show( $listing ) {
		if ( ! self::enabled() || ! $listing instanceof WP_Post || 'publish' !== $listing->post_status ) {
			return false;
		}
		if ( ! in_array( $listing->post_type, CD_Listing_Updates::parent_post_types(), true ) ) {
			return false;
		}
		$show = CD_Badges::listing_has_featured_badge( $listing->ID ) && ! self::switched_off( $listing->ID ) && '' !== self::page_url_for( $listing->ID );
		return (bool) apply_filters( 'cd_facebook_box_show', $show, $listing );
	}

	/* ------------------------------------------------------------------ the box */

	public static function iframe_src( $page_url ) {
		return add_query_arg(
			array(
				'href'                  => $page_url,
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

	/* ------------------------------------------------------------------ the owner's switch */

	/** The checkbox row for the listing form (owner on the front end, admin in wp-admin). */
	public static function switch_row_html( $post_id ) {
		$off = self::switched_off( $post_id );
		return sprintf(
			'<input type="hidden" name="%1$s" value="1" /><label class="cd-choice"><input type="checkbox" name="cd_fbbox_show" value="1" %2$s /> <strong>%3$s</strong></label>',
			esc_attr( self::NONCE_FIELD ),
			checked( ! $off, true, false ),
			esc_html__( 'Show my Facebook posts on my listing page', 'city-directory' )
		);
	}

	public static function switch_help( $post_id = 0 ) {
		$help = __( 'Shown to visitors when this listing is Featured and the Facebook field above is the address of your Facebook Page, for example facebook.com/YourPageName. A "Share" link, a personal profile or a group will not work.', 'city-directory' );
		if ( $post_id ) {
			$saved = trim( (string) ( CD_DB::get_details( (int) $post_id )[ self::FIELD_KEY ] ?? '' ) );
			if ( '' !== $saved && '' === self::clean_page_url( $saved ) ) {
				$help .= ' ' . __( 'The Facebook link saved now can not be shown. Open your Page on Facebook, copy the address from the top of the browser and paste it in the Facebook field.', 'city-directory' );
			}
		}
		return $help;
	}

	/** Saves the owner's switch from the front-end editor. Call after the editor's own checks. */
	public static function save_switch( $post_id ) {
		if ( ! isset( $_POST[ self::NONCE_FIELD ] ) ) {
			return;
		}
		if ( ! empty( $_POST['cd_fbbox_show'] ) ) {
			delete_post_meta( $post_id, self::META_OFF );
		} else {
			update_post_meta( $post_id, self::META_OFF, 1 );
		}
	}

	/** The wp-admin edit screen: same switch, saved with the listing. */
	public static function save_switch_admin( $post_id ) {
		if ( ! CD_Directory_Types::is_registered( get_post_type( $post_id ) ) ) {
			return;
		}
		if ( ! isset( $_POST[ CD_Metabox::NONCE_FIELD ] ) || ! wp_verify_nonce( $_POST[ CD_Metabox::NONCE_FIELD ], CD_Metabox::NONCE_ACTION ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		self::save_switch( $post_id );
	}
}

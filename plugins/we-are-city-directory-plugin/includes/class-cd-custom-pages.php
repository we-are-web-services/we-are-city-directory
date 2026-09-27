<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lets a directory type's archive or detail page be a real WordPress Page instead of the
 * plugin's own built-in template — built with any editor/page-builder (Gutenberg, Elementor,
 * Divi...), using this plugin's shortcodes/dynamic tags wherever the admin places them.
 *
 * The mechanism is the same one WooCommerce uses to let a Page be assigned as the shop page:
 * on template_redirect (before WordPress's own template-loader.php decides which template
 * file to use), rewrite the main $wp_query to look exactly like a normal visit to that Page —
 * same URL, but every is_*() check and the whole template hierarchy behaves as if the visitor
 * navigated there directly. That's what makes this work with any page builder with no special
 * per-builder integration: builders decide their own rendering based on the queried page's id,
 * which we've set correctly, not on the actual requested URL.
 */
class CD_Custom_Pages {

	/**
	 * The archive being viewed ([post_type, category, tag]) when a custom archive page replaces
	 * it, saved before the main query is swapped to that page. Listings displays set to "use the
	 * page's own type and category" read it (CD_Listing_Display::page_context()).
	 *
	 * @var array|null
	 */
	public static $archive_context = null;

	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'maybe_swap_query' ), 5 );
	}

	public static function maybe_swap_query() {
		$post_types = wp_list_pluck( CD_Directory_Types::all( true ), 'post_type' );
		if ( ! $post_types ) {
			return;
		}

		if ( is_singular( $post_types ) ) {
			$listing = get_queried_object();
			$type    = CD_Directory_Types::get( $listing->post_type );
			if ( $type && ! empty( $type['single_page_id'] ) ) {
				self::render_as_page( $type['single_page_id'], $listing );
			}
			return;
		}

		$post_type = self::resolve_archive_post_type( $post_types );
		if ( ! $post_type ) {
			return;
		}

		$type = CD_Directory_Types::get( $post_type );
		if ( $type && ! empty( $type['archive_page_id'] ) ) {
			$term                  = is_tax() ? get_queried_object() : null;
			self::$archive_context = array(
				'post_type' => $post_type,
				'category'  => $term && CD_Directory_Types::category_tax( $post_type ) === $term->taxonomy ? $term->slug : '',
				'tag'       => $term && CD_Directory_Types::tag_tax( $post_type ) === $term->taxonomy ? $term->slug : '',
			);
			self::render_as_page( $type['archive_page_id'] );
		}
	}

	/**
	 * Same resolution logic archive-listing.php already uses to figure out which type's
	 * archive/taxonomy page is currently being viewed — kept in sync deliberately, since both
	 * places answer the same question ("which directory type is this request for?").
	 */
	protected static function resolve_archive_post_type( array $post_types ) {
		if ( is_post_type_archive( $post_types ) ) {
			$post_type = get_query_var( 'post_type' );
			return is_array( $post_type ) ? reset( $post_type ) : $post_type;
		}

		if ( is_tax() ) {
			$taxonomy  = get_queried_object()->taxonomy;
			$post_type = preg_replace( '/_(category|tag)$/', '', $taxonomy );
			return in_array( $post_type, $post_types, true ) ? $post_type : null;
		}

		return null;
	}

	protected static function render_as_page( $page_id, $real_listing = null ) {
		$page = get_post( $page_id );
		if ( ! $page || 'page' !== $page->post_type || 'publish' !== $page->post_status ) {
			return; // Chosen page missing/unpublished — silently fall back to the built-in template.
		}

		if ( $real_listing ) {
			CD_Dynamic_Tags::set_current_listing( $real_listing );
		}

		global $wp_query, $post;
		$wp_query->post                  = $page;
		$wp_query->posts                 = array( $page );
		$wp_query->queried_object        = $page;
		$wp_query->queried_object_id     = $page->ID;
		$wp_query->post_count            = 1;
		$wp_query->found_posts           = 1;
		$wp_query->max_num_pages         = 1;
		$wp_query->is_page               = true;
		$wp_query->is_singular           = true;
		$wp_query->is_single             = false;
		$wp_query->is_archive            = false;
		$wp_query->is_post_type_archive  = false;
		$wp_query->is_tax                = false;
		$wp_query->is_category           = false;
		$wp_query->is_tag                = false;
		$wp_query->is_home               = false;
		$wp_query->is_front_page         = false;
		$wp_query->is_404                = false;
		$post = $page;
		setup_postdata( $page );
	}
}

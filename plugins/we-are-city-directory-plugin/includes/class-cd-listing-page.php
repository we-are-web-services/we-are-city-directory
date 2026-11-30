<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Listing page extras (Phase 51), modelled on GeoDirectory's post-images, next/previous,
 * features-list and "show if" pieces:
 *
 * - **Photos:** each type chooses how its listing pages show photos: a grid of thumbnails (how
 *   they always looked) or a slider, with autoplay and captions. The slider reuses the Phase 45
 *   carousel, so it needs no new script.
 * - **Default image:** a picture per type for listings without one of their own, used on cards,
 *   map pop-ups and the listing page. It is never put in a listing's structured data, since it
 *   isn't a photo of that business.
 * - **Next and previous** links to the neighbouring listings of the same type (optionally the
 *   same category), by date added.
 * - **Features:** the listing's ticked checkbox fields and/or its tags, as an icon list.
 * - **Show if:** content that only shows when a field meets a rule, e.g. a "Veteran owned"
 *   paragraph only when that box is ticked ([cd_listing_if] and the Show If block).
 *
 * Per-type settings live in one option, `cd_listing_page`, keyed by post type, and are edited
 * on each type's Sorting & Layout screen.
 */
class CD_Listing_Page {

	const OPTION = 'cd_listing_page';

	/** Rules a show-if condition can use. */
	const RULES = array( 'checked', 'not_checked', 'not_empty', 'empty', 'equals', 'contains' );

	public static function init() {
		add_shortcode( 'cd_listing_gallery', array( __CLASS__, 'tag_gallery' ) );
		add_shortcode( 'cd_listing_next_prev', array( __CLASS__, 'tag_next_prev' ) );
		add_shortcode( 'cd_listing_features', array( __CLASS__, 'tag_features' ) );
		add_shortcode( 'cd_listing_if', array( __CLASS__, 'tag_if' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin' ) );
	}

	/* ------------------------------------------------------------------ *
	 * Settings
	 * ------------------------------------------------------------------ */

	public static function defaults() {
		return array(
			'gallery_style'    => 'grid',
			'gallery_autoplay' => 0,
			'gallery_captions' => 'no',
			'next_prev'        => 'no',
			'default_image_id' => 0,
		);
	}

	public static function settings( $post_type ) {
		$all   = get_option( self::OPTION, array() );
		$saved = is_array( $all ) && isset( $all[ $post_type ] ) && is_array( $all[ $post_type ] ) ? $all[ $post_type ] : array();
		return array_merge( self::defaults(), $saved );
	}

	public static function sanitize( array $raw ) {
		$image = absint( $raw['default_image_id'] ?? 0 );
		return array(
			'gallery_style'    => 'slider' === ( $raw['gallery_style'] ?? '' ) ? 'slider' : 'grid',
			'gallery_autoplay' => min( 60, absint( $raw['gallery_autoplay'] ?? 0 ) ),
			'gallery_captions' => 'yes' === ( $raw['gallery_captions'] ?? '' ) ? 'yes' : 'no',
			'next_prev'        => 'yes' === ( $raw['next_prev'] ?? '' ) ? 'yes' : 'no',
			'default_image_id' => $image && wp_attachment_is_image( $image ) ? $image : 0,
		);
	}

	public static function save_settings( $post_type, $raw ) {
		$all               = get_option( self::OPTION, array() );
		$all               = is_array( $all ) ? $all : array();
		$all[ $post_type ] = self::sanitize( is_array( $raw ) ? $raw : array() );
		update_option( self::OPTION, $all, false );
	}

	public static function enqueue_admin() {
		if ( 0 === strpos( sanitize_key( $_GET['page'] ?? '' ), CD_Sorting::PAGE_SLUG . '-' ) ) {
			wp_enqueue_media();
		}
	}

	/** The "Listing pages" part of the type's Sorting & Layout screen. */
	public static function render_settings( $post_type ) {
		$s     = self::settings( $post_type );
		$thumb = $s['default_image_id'] ? wp_get_attachment_image_url( $s['default_image_id'], 'thumbnail' ) : '';
		?>
		<h2><?php esc_html_e( 'Listing pages', 'city-directory' ); ?></h2>
		<p class="description"><?php esc_html_e( "How this type's own listing pages show photos, and the picture used for listings that have none. A custom detail page template uses its own blocks, but the Photos block follows the photo settings here.", 'city-directory' ); ?></p>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="cd_page_gallery_style"><?php esc_html_e( 'Photos', 'city-directory' ); ?></label></th>
				<td>
					<select id="cd_page_gallery_style" name="cd_page[gallery_style]">
						<option value="grid" <?php selected( $s['gallery_style'], 'grid' ); ?>><?php esc_html_e( 'Main photo, then a grid of thumbnails', 'city-directory' ); ?></option>
						<option value="slider" <?php selected( $s['gallery_style'], 'slider' ); ?>><?php esc_html_e( 'Slider (all photos, one at a time)', 'city-directory' ); ?></option>
					</select>
					<p class="description"><?php esc_html_e( 'Clicking a photo opens it full size either way.', 'city-directory' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="cd_page_gallery_autoplay"><?php esc_html_e( 'Slider autoplay', 'city-directory' ); ?></label></th>
				<td>
					<input type="number" min="0" max="60" class="small-text" id="cd_page_gallery_autoplay" name="cd_page[gallery_autoplay]" value="<?php echo esc_attr( $s['gallery_autoplay'] ); ?>" /> <?php esc_html_e( 'seconds per photo (0 = off)', 'city-directory' ); ?>
					<p class="description"><?php esc_html_e( 'Pauses while the visitor points at or touches the slider, and never runs for visitors who ask their device for reduced motion.', 'city-directory' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Captions', 'city-directory' ); ?></th>
				<td><label><input type="checkbox" name="cd_page[gallery_captions]" value="yes" <?php checked( $s['gallery_captions'], 'yes' ); ?> /> <?php esc_html_e( "Show each photo's caption (set in the Media Library) under it", 'city-directory' ); ?></label></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Next / previous', 'city-directory' ); ?></th>
				<td><label><input type="checkbox" name="cd_page[next_prev]" value="yes" <?php checked( $s['next_prev'], 'yes' ); ?> /> <?php esc_html_e( 'Show links to the next and previous listing at the bottom of each listing page', 'city-directory' ); ?></label></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Default image', 'city-directory' ); ?></th>
				<td data-cd-page-image>
					<input type="hidden" name="cd_page[default_image_id]" value="<?php echo esc_attr( $s['default_image_id'] ); ?>" />
					X
					<button type="button" class="button" data-cd-page-image-choose><?php esc_html_e( 'Choose image', 'city-directory' ); ?></button>
					<button type="button" class="button-link" data-cd-page-image-remove <?php echo $thumb ? '' : 'hidden'; ?>><?php esc_html_e( 'Remove', 'city-directory' ); ?></button>
					<p class="description"><?php esc_html_e( 'Shown on cards, map pop-ups and listing pages for listings without a main photo of their own.', 'city-directory' ); ?></p>
				</td>
			</tr>
		</table>
		<?php
	}

	/* ------------------------------------------------------------------ *
	 * Default image
	 * ------------------------------------------------------------------ */

	/** The listing's own main photo URL, else its type's default image, else ''. */
	public static function thumbnail_url( $post_id, $post_type = '', $size = 'medium' ) {
		$url = get_the_post_thumbnail_url( $post_id, $size );
		if ( $url ) {
			return $url;
		}
		$image = (int) self::settings( $post_type ?: get_post_type( $post_id ) )['default_image_id'];
		return $image ? (string) wp_get_attachment_image_url( $image, $size ) : '';
	}

	/** The main photo as an <img>, falling back to the type's default image. */
	public static function main_image_html( WP_Post $post, $size = 'large' ) {
		if ( has_post_thumbnail( $post ) ) {
			return get_the_post_thumbnail( $post, $size );
		}
		$image = (int) self::settings( $post->post_type )['default_image_id'];
		return $image ? wp_get_attachment_image( $image, $size, false, array( 'class' => 'cd-default-image', 'alt' => '' ) ) : '';
	}

	/* ------------------------------------------------------------------ *
	 * Photos
	 * ------------------------------------------------------------------ */

	/**
	 * The listing's photos in its type's chosen style. The slider starts with the main photo;
	 * the grid is just the Additional Images, since the page shows the main photo above it.
	 *
	 * @param bool $include_main Grid only: put the main photo first too (the Photos block).
	 * @param bool $leave_out_main The listing page's full-width header already shows the main photo (Phase 82).
	 */
	public static function gallery_html( WP_Post $post, $include_main = false, $leave_out_main = false ) {
		$s   = self::settings( $post->post_type );
		$ids = CD_Gallery::display_ids( $post->ID );
		if ( ! $leave_out_main && ( 'slider' === $s['gallery_style'] || $include_main ) && has_post_thumbnail( $post ) ) {
			array_unshift( $ids, (int) get_post_thumbnail_id( $post ) );
		}
		$ids = array_values( array_unique( array_filter( $ids ) ) );
		if ( ! $ids ) {
			return '';
		}
		$captions = 'yes' === $s['gallery_captions'];

		if ( 'slider' !== $s['gallery_style'] ) {
			$html = '<div class="cd-listing-gallery' . ( $captions ? ' cd-gallery-has-captions' : '' ) . '" data-cd-gallery>';
			foreach ( $ids as $id ) {
				$caption = $captions ? trim( (string) wp_get_attachment_caption( $id ) ) : '';
				$link    = '<a href="' . esc_url( wp_get_attachment_image_url( $id, 'large' ) ) . '" class="cd-gallery-item" data-cd-gallery-link>' . wp_get_attachment_image( $id, 'thumbnail' ) . '</a>';
				$html   .= $captions ? '<figure class="cd-gallery-figure">' . $link . ( '' !== $caption ? '<figcaption>' . esc_html( $caption ) . '</figcaption>' : '' ) . '</figure>' : $link;
			}
			return $html . '</div>';
		}

		$html  = '<div class="cd-listing-gallery cd-gallery-slider cd-carousel' . ( count( $ids ) > 1 ? ' cd-carousel-has-arrows' : '' ) . '" data-cd-gallery>';
		$html .= '<div class="cd-listing-grid cd-layout-carousel" style="--cd-cols:1;--cd-cols-tablet:1;--cd-cols-mobile:1" data-cd-carousel data-cd-autoplay="' . esc_attr( (string) (int) $s['gallery_autoplay'] ) . '" tabindex="0" role="region" aria-roledescription="carousel" aria-label="' . esc_attr__( 'Photos', 'city-directory' ) . '">';
		foreach ( $ids as $index => $id ) {
			$caption = $captions ? trim( (string) wp_get_attachment_caption( $id ) ) : '';
			$html   .= '<figure class="cd-gallery-slide">';
			$html   .= '<a href="' . esc_url( wp_get_attachment_image_url( $id, 'large' ) ) . '" class="cd-gallery-item" data-cd-gallery-link>' . wp_get_attachment_image( $id, 'large', false, array( 'loading' => 0 === $index ? 'eager' : 'lazy' ) ) . '</a>';
			$html   .= '' !== $caption ? '<figcaption>' . esc_html( $caption ) . '</figcaption>' : '';
			$html   .= '</figure>';
		}
		$html .= '</div>';
		if ( count( $ids ) > 1 ) {
			$html .= '<button type="button" class="cd-carousel-arrow cd-carousel-prev" data-cd-carousel-prev aria-label="' . esc_attr__( 'Previous', 'city-directory' ) . '">&#8249;</button>';
			$html .= '<button type="button" class="cd-carousel-arrow cd-carousel-next" data-cd-carousel-next aria-label="' . esc_attr__( 'Next', 'city-directory' ) . '">&#8250;</button>';
			$html .= '<div class="cd-carousel-dots" data-cd-carousel-dots></div>';
		}
		return $html . '</div>';
	}

	/* ------------------------------------------------------------------ *
	 * Listing page header (Phase 82)
	 * ------------------------------------------------------------------ */

	/**
	 * The full-width photo at the top of a listing page: the main photo (or the type's default image),
	 * cropped to the same wide shape as the featured block, with the listing's name over it and the favourite
	 * button in its bottom-right corner. Empty when the listing has no photo at all.
	 */
	public static function hero_html( WP_Post $post ) {
		$attr = array( 'class' => 'cd-listing-hero-img', 'alt' => get_the_title( $post ), 'sizes' => '100vw', 'loading' => 'eager' );
		if ( has_post_thumbnail( $post ) ) {
			$image = get_the_post_thumbnail( $post, 'full', $attr );
		} else {
			$default = (int) self::settings( $post->post_type )['default_image_id'];
			$image   = $default ? wp_get_attachment_image( $default, 'full', false, $attr ) : '';
		}
		if ( '' === $image ) {
			return '';
		}
		// The listing's name is the page's h1, drawn over the photo in the same centered white-on-dark style as
		// the featured block's headline on other pages (Phase 86).
		$title = '<div class="cd-featured-overlay cd-featured-overlay-center cd-listing-hero-title"><div class="cd-featured-overlay-inner"><h1 class="cd-featured-overlay-headline">' . esc_html( get_the_title( $post ) ) . '</h1></div></div>';
		return '<div class="alignfull cd-listing-hero"><div class="cd-listing-hero-media">'
			. $image
			. $title
			. CD_Favourites::button_html( $post->ID, $post->post_type, 'cd-favourite-hero' )
			. '</div></div>';
	}

	/** The listing's categories as rounded pills, each linking to its category page. */
	public static function category_pills_html( WP_Post $post ) {
		$terms = get_the_terms( $post, CD_Directory_Types::category_tax( $post->post_type ) );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return '';
		}
		$html = '';
		foreach ( $terms as $term ) {
			$link = get_term_link( $term );
			if ( is_wp_error( $link ) ) {
				continue;
			}
			$icon  = class_exists( 'CD_Category_Meta' ) ? CD_Icons::html( (string) CD_Category_Meta::icon( $term->term_id ), 'cd-pill-icon' ) : '';
			$html .= '<li><a class="cd-pill" href="' . esc_url( $link ) . '">' . $icon . esc_html( $term->name ) . '</a></li>';
		}
		return '' === $html ? '' : '<ul class="cd-listing-categories cd-pills" aria-label="' . esc_attr__( 'Categories', 'city-directory' ) . '">' . $html . '</ul>';
	}

	/**
	 * Open/closed status and every short field (phone, email, website, social links...) as a grid of tiles: an
	 * icon, a small label and the value. A link field (website, Facebook...) shows just its name beside the
	 * icon, not the address. A tile with a link is clickable all over. (The address sits under the map.)
	 */
	public static function info_tiles_html( WP_Post $post, array $details, array $custom_fields ) {
		$tiles = array();
		// An event's date and time come first (Phase 95), with how it repeats.
		if ( CD_Events::type_supports_events( $post->post_type ) && CD_Events::format_event_details( $details ) ) {
			$tiles[] = self::tile( 'when', 'fa-regular fa-calendar', __( 'When', 'city-directory' ), esc_html( CD_Events::format_event_details( $details ) ), false );
		}
		$status = CD_Hours::status( $details, $post->post_type );
		if ( $status ) {
			$tiles[] = self::tile( 'hours cd-info-state-' . str_replace( '_', '-', $status['state'] ), 'fa-regular fa-clock', __( 'Hours', 'city-directory' ), esc_html( $status['label'] ), false );
		}
		foreach ( CD_Custom_Fields::info_items( $custom_fields, $details ) as $item ) {
			$tiles[] = self::tile( $item['key'] . ' cd-info-type-' . $item['type'], $item['icon'], $item['label'], $item['value'], $item['link'], $item['name_only'], $item['copy'] );
		}
		return $tiles ? '<ul class="cd-listing-info">' . implode( '', $tiles ) . '</ul>' : '';
	}

	protected static function tile( $class, $icon, $label, $value_html, $has_link, $name_only = false, $copy = '' ) {
		$button = '';
		if ( '' !== $copy ) {
			/* translators: 1: what is copied (Phone, Email), 2: the value */
			$aria   = sprintf( __( 'Copy %1$s: %2$s', 'city-directory' ), $label, $copy );
			$button = '<button type="button" class="cd-info-copy" data-cd-copy="' . esc_attr( $copy ) . '" aria-label="' . esc_attr( $aria ) . '" title="' . esc_attr__( 'Show and copy', 'city-directory' ) . '">' . CD_Icons::html( 'fa-regular fa-copy' ) . '</button>';
		}
		return '<li class="cd-info-tile cd-info-' . esc_attr( $class ) . ( $has_link ? ' cd-info-linked' : '' ) . ( $name_only ? ' cd-info-name-only' : '' ) . ( $button ? ' cd-info-has-copy' : '' ) . '">'
			. '<span class="cd-info-icon">' . CD_Icons::html( $icon ) . '</span>'
			. '<span class="cd-info-body">' . ( $name_only ? '' : '<span class="cd-info-label">' . esc_html( $label ) . '</span>' ) . '<span class="cd-info-value">' . $value_html . '</span></span>'
			. $button
			. '</li>'; // phpcs:ignore -- the value is escaped by its callers.
	}

	/**
	 * The street address under the map in the sidebar (a private address shows only its area line). The
	 * address links to directions when the listing has a map pin.
	 */
	public static function address_html( array $details ) {
		if ( CD_DB::is_private_address( $details ) ) {
			$text = esc_html( (string) CD_DB::public_area_line( $details ) );
			$link = false;
		} elseif ( $details['address_line1'] ) {
			$street = trim( $details['address_line1'] . ' ' . $details['address_line2'] );
			$place  = trim( $details['city'] . ' ' . $details['region'] . ' ' . $details['postal_code'] );
			$text   = esc_html( implode( ', ', array_filter( array( $street, $place ) ) ) );
			$link   = $details['lat'] && $details['lng'];
		} else {
			return '';
		}
		if ( '' === $text ) {
			return '';
		}
		if ( $link ) {
			$text = '<a href="' . esc_url( CD_Listing_Card::directions_url( $details['lat'], $details['lng'] ) ) . '" target="_blank" rel="noopener">' . $text . '</a>';
		}
		return '<p class="cd-listing-address">' . CD_Icons::html( 'fa-solid fa-location-dot', 'cd-address-icon' ) . '<span>' . $text . '</span></p>'; // phpcs:ignore -- escaped above.
	}

	/** [cd_listing_gallery] — the main photo and Additional Images, in the type's photo style. */
	public static function tag_gallery() {
		$listing = CD_Dynamic_Tags::current_listing();
		return $listing ? self::gallery_html( $listing, true ) : '';
	}

	/* ------------------------------------------------------------------ *
	 * Next / previous
	 * ------------------------------------------------------------------ */

	public static function next_prev_html( WP_Post $listing, $same_category = false ) {
		// get_adjacent_post() reads the global post, which on a custom detail page is the page.
		global $post;
		$original = $post;
		$post     = $listing; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		$taxonomy = CD_Directory_Types::category_tax( $listing->post_type );
		$previous = get_adjacent_post( (bool) $same_category, '', true, $taxonomy );
		$next     = get_adjacent_post( (bool) $same_category, '', false, $taxonomy );
		$post     = $original; // phpcs:ignore WordPress.WP.GlobalVariablesOverride

		if ( ! $previous && ! $next ) {
			return '';
		}
		$html = '<nav class="cd-listing-next-prev" aria-label="' . esc_attr__( 'More listings', 'city-directory' ) . '">';
		if ( $previous ) {
			$html .= '<a class="cd-listing-prev" rel="prev" href="' . esc_url( get_permalink( $previous ) ) . '"><span class="cd-next-prev-label">' . esc_html__( '← Previous', 'city-directory' ) . '</span> <span class="cd-next-prev-title">' . esc_html( get_the_title( $previous ) ) . '</span></a>';
		}
		if ( $next ) {
			$html .= '<a class="cd-listing-next" rel="next" href="' . esc_url( get_permalink( $next ) ) . '"><span class="cd-next-prev-label">' . esc_html__( 'Next →', 'city-directory' ) . '</span> <span class="cd-next-prev-title">' . esc_html( get_the_title( $next ) ) . '</span></a>';
		}
		return $html . '</nav>';
	}

	/** [cd_listing_next_prev same_category="yes"] */
	public static function tag_next_prev( $atts ) {
		$listing = CD_Dynamic_Tags::current_listing();
		$atts    = shortcode_atts( array( 'same_category' => 'no' ), (array) $atts );
		return $listing ? self::next_prev_html( $listing, 'yes' === $atts['same_category'] ) : '';
	}

	/* ------------------------------------------------------------------ *
	 * Features
	 * ------------------------------------------------------------------ */

	/**
	 * The listing's ticked checkbox fields and/or tags, each with an icon: the field's own icon
	 * (Phase 50) or a tick.
	 *
	 * @param string   $source 'all', 'fields' or 'tags'.
	 * @param string[] $keys   Only these checkbox fields (empty = every checkbox field).
	 */
	public static function features_html( WP_Post $post, $source = 'all', array $keys = array() ) {
		$items = array();
		if ( 'tags' !== $source ) {
			$details = (array) CD_DB::get_details( $post->ID, $post->post_type );
			foreach ( CD_Custom_Fields::for_listing( $post->ID ) as $field ) {
				if ( 'checkbox' !== $field['field_type'] || ( $keys && ! in_array( $field['field_key'], $keys, true ) ) ) {
					continue;
				}
				$value = $details[ $field['field_key'] ] ?? '';
				if ( CD_Badges::rule_matches( array( 'rule' => 'checked', 'value' => '' ), $value ) && CD_Custom_Fields::condition_met( $field, $details ) ) {
					$items[] = array( 'icon' => CD_Custom_Fields::setting( $field, 'icon' ) ?: 'dashicons-yes', 'label' => $field['label'] );
				}
			}
		}
		if ( 'fields' !== $source ) {
			$tags = get_the_terms( $post->ID, CD_Directory_Types::tag_tax( $post->post_type ) );
			foreach ( is_array( $tags ) ? $tags : array() as $tag ) {
				$items[] = array( 'icon' => 'dashicons-yes', 'label' => $tag->name, 'url' => get_term_link( $tag ) );
			}
		}
		if ( ! $items ) {
			return '';
		}
		$html = '<ul class="cd-listing-features">';
		foreach ( $items as $item ) {
			$label = esc_html( $item['label'] );
			if ( ! empty( $item['url'] ) && ! is_wp_error( $item['url'] ) ) {
				$label = '<a href="' . esc_url( $item['url'] ) . '">' . $label . '</a>';
			}
			$html .= '<li>' . CD_Icons::html( $item['icon'] ) . ' ' . $label . '</li>';
		}
		return $html . '</ul>';
	}

	/** [cd_listing_features source="all|fields|tags" fields="key1,key2"] */
	public static function tag_features( $atts ) {
		$listing = CD_Dynamic_Tags::current_listing();
		$atts    = shortcode_atts( array( 'source' => 'all', 'fields' => '' ), (array) $atts );
		$source  = in_array( $atts['source'], array( 'all', 'fields', 'tags' ), true ) ? $atts['source'] : 'all';
		$keys    = array_filter( array_map( 'sanitize_key', explode( ',', (string) $atts['fields'] ) ) );
		return $listing ? self::features_html( $listing, $source, $keys ) : '';
	}

	/* ------------------------------------------------------------------ *
	 * Show if
	 * ------------------------------------------------------------------ */

	/**
	 * Whether a listing's field meets a rule. Besides any details column (address parts, phone,
	 * every custom field), two names are special: "badge" is the listing's badge slugs, comma
	 * separated (so "contains veteran-owned" works), and "image" is whether it has a main photo.
	 */
	public static function condition_holds( WP_Post $post, $field, $rule, $value = '' ) {
		$field = sanitize_key( (string) $field );
		$rule  = in_array( $rule, self::RULES, true ) ? $rule : 'not_empty';
		if ( '' === $field ) {
			return true;
		}
		if ( 'badge' === $field ) {
			$actual = implode( ',', wp_list_pluck( CD_Badges::for_listing( $post->ID ), 'slug' ) );
		} elseif ( 'image' === $field ) {
			$actual = has_post_thumbnail( $post ) ? '1' : '';
		} else {
			$details = (array) CD_DB::get_details( $post->ID, $post->post_type );
			$actual  = $details[ $field ] ?? '';
		}
		switch ( $rule ) {
			case 'not_checked':
				return ! CD_Badges::rule_matches( array( 'rule' => 'checked', 'value' => '' ), $actual );
			case 'empty':
				return ! CD_Badges::rule_matches( array( 'rule' => 'not_empty', 'value' => '' ), $actual );
			default:
				return CD_Badges::rule_matches( array( 'rule' => $rule, 'value' => (string) $value ), $actual );
		}
	}

	/** [cd_listing_if field="veteran_owned" rule="checked"]…[/cd_listing_if] */
	public static function tag_if( $atts, $content = '' ) {
		$listing = CD_Dynamic_Tags::current_listing();
		$atts    = shortcode_atts( array( 'field' => '', 'rule' => 'not_empty', 'value' => '' ), (array) $atts );
		if ( ! $listing || ! self::condition_holds( $listing, $atts['field'], $atts['rule'], $atts['value'] ) ) {
			return '';
		}
		return do_shortcode( (string) $content );
	}
}

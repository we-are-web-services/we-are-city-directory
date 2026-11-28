<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The settings behind every listings display (Phase 45): the [cd_listings] and
 * [cd_featured_spotlight] shortcodes, their blocks, their Divi modules, the Shortcode Builder and
 * each type's archive pages. One schema() drives all of them, so a setting added here shows up
 * in the block sidebar, the Divi settings panel and the builder at once, and they can't drift.
 *
 * Modelled on GeoDirectory's Listings block (its Content / Design groups: what to show, sort,
 * paging, layout, carousel, card look), rewritten for this plugin's own query and card.
 *
 * Every value is stored as a string (shortcode attributes are strings anyway): toggles are
 * 'yes'/'no', lists are comma-separated. A display saved before Phase 45 has none of the new
 * attributes, and renders exactly as it did: grid with the Grid/List buttons, map on top,
 * paginated.
 */
class CD_Listing_Display {

	const ARCHIVE_OPTION = 'cd_archive_display';

	/** Every kind of display schema() describes. */
	const KINDS = array( 'listings', 'spotlight', 'search', 'map', 'categories', 'tags', 'recent', 'favourites' );

	/** Visitor-selectable layouts, in button order. */
	const LAYOUTS = array( 'list', 'grid1', 'grid2', 'grid3', 'grid4', 'grid5' );

	/* ------------------------------------------------------------------ *
	 * Schema
	 * ------------------------------------------------------------------ */

	/**
	 * @param string $for 'listings' or 'spotlight'.
	 * @return array<string, array> key => definition. Definition keys: label, type (select, text,
	 *         number, toggle, multicheck), default, group, options (value => label) or source
	 *         (a named dynamic list the editor fills in), help, show_if (key => allowed values).
	 */
	public static function schema( $for = 'listings' ) {
		if ( in_array( $for, array( 'search', 'map', 'categories', 'tags' ), true ) ) {
			return self::finish_fields( self::widget_schema( $for ) );
		}
		if ( 'spotlight' === $for ) {
			return self::finish_fields( self::featured_schema() );
		}
		if ( 'recent' === $for ) {
			// Recently Viewed (Phase 49): its own content settings, then the Listings display's
			// layout, carousel and card settings (it was the Featured Spotlight's until Phase 56
			// made that block a single featured image).
			$style = array_filter( self::schema( 'listings' ), static fn( $f ) => in_array( $f['group'], array( 'layout', 'carousel', 'card' ), true ) && ! in_array( $f['key'], array( 'show_map_link' ), true ) );
			$style['layout']['options'][''] = __( 'Grid', 'city-directory' );
			return self::finish_fields(
				array(
					'heading'   => array( 'label' => __( 'Heading', 'city-directory' ), 'type' => 'text', 'default' => __( 'Recently viewed', 'city-directory' ), 'group' => 'content' ),
					'post_type' => array( 'label' => __( 'Custom post type', 'city-directory' ), 'type' => 'select', 'source' => 'post_types', 'default' => '', 'group' => 'content', 'empty' => __( 'All types', 'city-directory' ) ),
					'count'     => array( 'label' => __( 'How many', 'city-directory' ), 'type' => 'number', 'default' => '4', 'group' => 'content' ),
				) + $style
			);
		}
		if ( 'favourites' === $for ) {
			// Favourites (Phase 62): like Recently Viewed, its own content settings, then the
			// Listings display's layout, carousel and card settings.
			$style = array_filter( self::schema( 'listings' ), static fn( $f ) => in_array( $f['group'], array( 'layout', 'carousel', 'card' ), true ) && ! in_array( $f['key'], array( 'show_map_link' ), true ) );
			$style['layout']['options'][''] = __( 'Grid', 'city-directory' );
			return self::finish_fields(
				array(
					'heading'    => array( 'label' => __( 'Heading', 'city-directory' ), 'type' => 'text', 'default' => __( 'My favourites', 'city-directory' ), 'group' => 'content' ),
					'empty_text' => array( 'label' => __( 'Text when nothing is picked yet', 'city-directory' ), 'type' => 'text', 'default' => __( "You haven't picked any favourites yet. Tap the thumbs-up on a listing to keep it here.", 'city-directory' ), 'group' => 'content' ),
					'post_type'  => array( 'label' => __( 'Custom post type', 'city-directory' ), 'type' => 'select', 'source' => 'post_types', 'default' => '', 'group' => 'content', 'empty' => __( 'All types', 'city-directory' ) ),
					'count'      => array( 'label' => __( 'Most to show', 'city-directory' ), 'type' => 'number', 'default' => '100', 'group' => 'content' ),
				) + $style
			);
		}
		$yes_no  = array( 'yes' => __( 'Yes', 'city-directory' ), 'no' => __( 'No', 'city-directory' ) );
		$columns = array( '1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5' );
		$fields  = array();

		$fields['post_type'] = array(
			'label'   => __( 'Custom post type', 'city-directory' ),
			'type'    => 'select',
			'source'  => 'post_types',
			'default' => '',
			'group'   => 'content',
			'empty'   => __( 'Default type', 'city-directory' ),
		);
		$fields['use_current'] = array(
			'label'   => __( "Use the page's own type and category", 'city-directory' ),
			'type'    => 'toggle',
			'default' => 'no',
			'group'   => 'content',
			'help'    => __( "On a type's archive or category page, show that type and category instead of the ones chosen here. Useful in a custom archive page template.", 'city-directory' ),
		);
		$fields['categories'] = array(
			'label'   => __( 'Categories', 'city-directory' ),
			'type'    => 'multicheck',
			'source'  => 'categories',
			'default' => '',
			'group'   => 'content',
			'help'    => __( 'Listings in any of these. None ticked means every category.', 'city-directory' ),
		);
		$fields['tags'] = array(
			'label'   => __( 'Tags', 'city-directory' ),
			'type'    => 'multicheck',
			'source'  => 'tags',
			'default' => '',
			'group'   => 'content',
		);
		$fields['badges'] = array(
			'label'   => __( 'Only listings with these badges', 'city-directory' ),
			'type'    => 'multicheck',
			'source'  => 'badges',
			'default' => '',
			'group'   => 'content',
		);
		$fields['ids'] = array(
			'label'   => __( 'Only these listings (IDs, comma-separated)', 'city-directory' ),
			'type'    => 'text',
			'default' => '',
			'group'   => 'content',
		);
		$fields['open_now'] = array(
			'label'   => __( 'Only listings open right now', 'city-directory' ),
			'type'    => 'toggle',
			'default' => 'no',
			'group'   => 'content',
		);
		$fields['with_photos'] = array(
			'label'   => __( 'Only listings with a photo', 'city-directory' ),
			'type'    => 'toggle',
			'default' => 'no',
			'group'   => 'content',
		);
		if ( CD_Reviews::enabled() ) {
			$fields['min_rating'] = array(
				'label'   => __( 'Minimum rating', 'city-directory' ),
				'type'    => 'select',
				'options' => array( '' => __( 'Any', 'city-directory' ), '1' => '1+', '2' => '2+', '3' => '3+', '4' => '4+', '5' => '5' ),
				'default' => '',
				'group'   => 'content',
			);
		}
		$fields['sort'] = array(
			'label'   => __( 'Sort', 'city-directory' ),
			'type'    => 'select',
			'source'  => 'sort',
			'default' => '',
			'group'   => 'content',
			'empty'   => __( "Type's default", 'city-directory' ),
			'help'    => __( "Options come from the type's Sorting & Layout screen. A visitor's own choice from a search form or results bar overrides this.", 'city-directory' ),
		);
		$fields['count'] = array(
			'label'   => __( 'Listings per page', 'city-directory' ),
			'type'    => 'number',
			'default' => '',
			'group'   => 'content',
			'help'    => __( 'Blank uses the site setting.', 'city-directory' ),
		);
		$fields['pagination'] = array(
			'label'   => __( 'Page numbers', 'city-directory' ),
			'type'    => 'toggle',
			'default' => 'yes',
			'group'   => 'content',
		);
		$fields['pagination_position'] = array(
			'label'   => __( 'Page numbers position', 'city-directory' ),
			'type'    => 'select',
			'options' => array(
				'bottom' => __( 'Bottom', 'city-directory' ),
				'top'    => __( 'Top', 'city-directory' ),
				'both'   => __( 'Top and bottom', 'city-directory' ),
			),
			'default' => 'bottom',
			'group'   => 'content',
			'show_if' => array( 'pagination' => array( 'yes' ) ),
		);
		$fields['heading'] = array(
			'label'   => __( 'Heading', 'city-directory' ),
			'type'    => 'text',
			'default' => '',
			'group'   => 'content',
			'help'    => __( 'A centered title shown above the listings. With "Hide when there are no listings" on, the title is hidden too, so an empty section leaves nothing behind.', 'city-directory' ),
		);
		$fields['hide_empty'] = array(
			'label'   => __( 'Hide when there are no listings', 'city-directory' ),
			'type'    => 'toggle',
			'default' => 'no',
			'group'   => 'content',
		);
		$fields['view_all'] = array(
			'label'   => __( '"View all" link', 'city-directory' ),
			'type'    => 'toggle',
			'default' => 'no',
			'group'   => 'content',
			'help'    => __( "Links to the type's archive, or the category's page when one category is chosen.", 'city-directory' ),
		);
		$fields['view_all_text'] = array(
			'label'   => __( '"View all" text', 'city-directory' ),
			'type'    => 'text',
			'default' => __( 'View all', 'city-directory' ),
			'group'   => 'content',
			'show_if' => array( 'view_all' => array( 'yes' ) ),
		);

		$fields['results_bar'] = array(
			'label'   => __( 'Results bar', 'city-directory' ),
			'type'    => 'toggle',
			'default' => 'no',
			'group'   => 'results',
			'help'    => __( 'A bar above the listings with the result count, a sort dropdown and the layout buttons.', 'city-directory' ),
		);
		$fields['results_count'] = array(
			'label'   => __( 'Show "Showing 1–20 of 84"', 'city-directory' ),
			'type'    => 'toggle',
			'default' => 'yes',
			'group'   => 'results',
			'show_if' => array( 'results_bar' => array( 'yes' ) ),
		);
		$fields['results_sort'] = array(
			'label'   => __( 'Show the sort dropdown', 'city-directory' ),
			'type'    => 'toggle',
			'default' => 'yes',
			'group'   => 'results',
			'show_if' => array( 'results_bar' => array( 'yes' ) ),
		);
		$fields['view_switch'] = array(
			'label'   => __( 'Let visitors switch layout', 'city-directory' ),
			'type'    => 'select',
			'options' => array(
				''    => __( 'Automatic', 'city-directory' ),
				'yes' => __( 'Yes', 'city-directory' ),
				'no'  => __( 'No', 'city-directory' ),
			),
			'default' => '',
			'group'   => 'results',
			'help'    => __( 'Automatic shows the Grid/List buttons only when no layout is chosen below, as before.', 'city-directory' ),
		);
		$fields['switch_layouts'] = array(
			'label'   => __( 'Layouts visitors can pick', 'city-directory' ),
			'type'    => 'multicheck',
			'source'  => 'layouts',
			'default' => '',
			'group'   => 'results',
			'help'    => __( 'None ticked offers List and the grid chosen below.', 'city-directory' ),
		);

		// Layout and cards.
		$fields['layout'] = array(
			'label'   => __( 'Layout', 'city-directory' ),
			'type'    => 'select',
			'options' => array(
				''         => __( 'Default (grid with Grid/List buttons)', 'city-directory' ),
				'grid'     => __( 'Grid', 'city-directory' ),
				'list'     => __( 'List', 'city-directory' ),
				'carousel' => __( 'Carousel', 'city-directory' ),
			),
			'default' => '',
			'group'   => 'layout',
		);
		$fields['columns'] = array(
			'label'   => __( 'Columns', 'city-directory' ),
			'type'    => 'select',
			'options' => $columns,
			'default' => '3',
			'group'   => 'layout',
			'help'    => __( 'For the grid and the carousel (slides visible).', 'city-directory' ),
			'show_if' => array( 'layout' => array( 'grid', 'carousel' ) ),
		);
		$fields['columns_tablet'] = array(
			'label'   => __( 'Columns on tablets', 'city-directory' ),
			'type'    => 'select',
			'options' => array( '' => __( 'Automatic', 'city-directory' ) ) + array_slice( $columns, 0, 3, true ),
			'default' => '',
			'group'   => 'layout',
			'show_if' => array( 'layout' => array( 'grid', 'carousel' ) ),
		);
		$fields['columns_mobile'] = array(
			'label'   => __( 'Columns on phones', 'city-directory' ),
			'type'    => 'select',
			'options' => array( '' => __( 'Automatic', 'city-directory' ) ) + array_slice( $columns, 0, 2, true ),
			'default' => '',
			'group'   => 'layout',
			'show_if' => array( 'layout' => array( 'grid', 'carousel' ) ),
		);
		$fields['gap'] = array(
			'label'   => __( 'Space between columns (px)', 'city-directory' ),
			'type'    => 'number',
			'default' => '',
			'group'   => 'layout',
		);
		$fields['row_gap'] = array(
			'label'   => __( 'Space between rows (px)', 'city-directory' ),
			'type'    => 'number',
			'default' => '',
			'group'   => 'layout',
		);

		$fields['autoplay'] = array(
			'label'   => __( 'Autoplay', 'city-directory' ),
			'type'    => 'toggle',
			'default' => 'no',
			'group'   => 'carousel',
			'show_if' => array( 'layout' => array( 'carousel' ) ),
		);
		$fields['autoplay_speed'] = array(
			'label'   => __( 'Seconds per slide', 'city-directory' ),
			'type'    => 'number',
			'default' => '5',
			'group'   => 'carousel',
			'show_if' => array( 'layout' => array( 'carousel' ), 'autoplay' => array( 'yes' ) ),
		);
		$fields['arrows'] = array(
			'label'   => __( 'Arrows', 'city-directory' ),
			'type'    => 'toggle',
			'default' => 'yes',
			'group'   => 'carousel',
			'show_if' => array( 'layout' => array( 'carousel' ) ),
		);
		$fields['dots'] = array(
			'label'   => __( 'Dots', 'city-directory' ),
			'type'    => 'toggle',
			'default' => 'yes',
			'group'   => 'carousel',
			'show_if' => array( 'layout' => array( 'carousel' ) ),
		);

		$fields['image_ratio'] = array(
			'label'   => __( 'Image shape', 'city-directory' ),
			'type'    => 'select',
			'options' => array(
				''     => __( 'Default', 'city-directory' ),
				'1-1'  => __( 'Square (1:1)', 'city-directory' ),
				'4-3'  => '4:3',
				'3-2'  => '3:2',
				'16-9' => __( 'Wide (16:9)', 'city-directory' ),
			),
			'default' => '',
			'group'   => 'card',
		);
		$fields['show_image'] = array(
			'label'   => __( 'Image', 'city-directory' ),
			'type'    => 'toggle',
			'default' => 'yes',
			'group'   => 'card',
		);
		$fields['show_badges'] = array(
			'label'   => __( 'Badges', 'city-directory' ),
			'type'    => 'toggle',
			'default' => 'yes',
			'group'   => 'card',
		);
		if ( CD_Reviews::enabled() ) {
			$fields['show_rating'] = array(
				'label'   => __( 'Rating', 'city-directory' ),
				'type'    => 'toggle',
				'default' => 'yes',
				'group'   => 'card',
			);
		}
		$fields['show_category'] = array(
			'label'   => __( 'Category (with its icon and color)', 'city-directory' ),
			'type'    => 'toggle',
			'default' => 'no',
			'group'   => 'card',
		);
		$fields['show_hours'] = array(
			'label'   => __( 'Open now / Closed now', 'city-directory' ),
			'type'    => 'toggle',
			'default' => 'yes',
			'group'   => 'card',
		);
		$fields['show_address'] = array(
			'label'   => __( 'Address', 'city-directory' ),
			'type'    => 'toggle',
			'default' => 'yes',
			'group'   => 'card',
		);
		$fields['show_distance'] = array(
			'label'   => __( 'Distance (after a location search)', 'city-directory' ),
			'type'    => 'toggle',
			'default' => 'yes',
			'group'   => 'card',
		);
		$fields['show_favourite'] = array(
			'label'   => __( 'Thumbs-up (favourite) button', 'city-directory' ),
			'type'    => 'toggle',
			'default' => 'yes',
			'group'   => 'card',
			'help'    => __( 'Visitors pick favourites with no account; the picks stay in their own browser. Switch it off for the whole site in Settings.', 'city-directory' ),
		);
		$fields['show_directions'] = array(
			'label'   => __( '"Directions" button', 'city-directory' ),
			'type'    => 'toggle',
			'default' => 'no',
			'group'   => 'card',
			'help'    => __( 'Opens Google Maps directions. Never shown for a private address.', 'city-directory' ),
		);
		$fields['show_excerpt'] = array(
			'label'   => __( 'Description', 'city-directory' ),
			'type'    => 'toggle',
			'default' => 'no',
			'group'   => 'card',
		);
		$fields['excerpt_length'] = array(
			'label'   => __( 'Description length (words)', 'city-directory' ),
			'type'    => 'number',
			'default' => '20',
			'group'   => 'card',
			'show_if' => array( 'show_excerpt' => array( 'yes' ) ),
		);
		$fields['read_more'] = array(
			'label'   => __( '"Read more" link', 'city-directory' ),
			'type'    => 'toggle',
			'default' => 'no',
			'group'   => 'card',
		);
		$fields['read_more_text'] = array(
			'label'   => __( '"Read more" text', 'city-directory' ),
			'type'    => 'text',
			'default' => __( 'Read more', 'city-directory' ),
			'group'   => 'card',
			'show_if' => array( 'read_more' => array( 'yes' ) ),
		);
		$fields['card_border'] = array(
			'label'   => __( 'Card border', 'city-directory' ),
			'type'    => 'toggle',
			'default' => 'yes',
			'group'   => 'card',
		);
		$fields['card_shadow'] = array(
			'label'   => __( 'Card shadow', 'city-directory' ),
			'type'    => 'select',
			'options' => array(
				''       => __( 'None', 'city-directory' ),
				'small'  => __( 'Small', 'city-directory' ),
				'medium' => __( 'Medium', 'city-directory' ),
				'large'  => __( 'Large', 'city-directory' ),
			),
			'default' => '',
			'group'   => 'card',
		);

		if ( 'listings' === $for ) {
			$fields['show_map'] = array(
				'label'   => __( 'Show the map', 'city-directory' ),
				'type'    => 'toggle',
				'default' => 'yes',
				'group'   => 'map',
			);
			$fields['show_map_link'] = array(
				'label'   => __( '"Show on map" button on cards', 'city-directory' ),
				'type'    => 'toggle',
				'default' => 'no',
				'group'   => 'map',
				'show_if' => array( 'show_map' => array( 'yes' ) ),
				'help'    => __( 'Opens that listing\'s marker on the map above.', 'city-directory' ),
			);
			$fields['map_height'] = array(
				'label'   => __( 'Map height (px)', 'city-directory' ),
				'type'    => 'number',
				'default' => '',
				'group'   => 'map',
				'show_if' => array( 'show_map' => array( 'yes' ) ),
			);
		}

		return self::finish_fields( $fields );
	}

	/**
	 * The Featured Listing block (Phase 56; the Featured Spotlight before): one large featured
	 * image with the listing's title under it, changing on a schedule. See render_spotlight().
	 */
	protected static function featured_schema() {
		return array(
			'post_types'     => array(
				'label'   => __( 'Custom post types', 'city-directory' ),
				'type'    => 'multicheck',
				'source'  => 'post_types',
				'default' => '',
				'group'   => 'content',
				'help'    => __( 'None ticked means every type.', 'city-directory' ),
			),
			'categories'     => array(
				'label'   => __( 'Categories', 'city-directory' ),
				'type'    => 'multicheck',
				'source'  => 'categories_typed',
				'default' => '',
				'group'   => 'content',
				'help'    => __( 'Tick categories to narrow a type down. A type with none of its categories ticked includes all of them.', 'city-directory' ),
			),
			'badges'         => array(
				'label'   => __( 'Badges', 'city-directory' ),
				'type'    => 'multicheck',
				'source'  => 'badges',
				'default' => '',
				'group'   => 'content',
				'help'    => __( 'Listings holding any of these badges take turns. None ticked means the Featured badge. Only listings with their own featured image are shown.', 'city-directory' ),
			),
			'reshuffle'      => array(
				'label'   => __( 'Change every', 'city-directory' ),
				'type'    => 'select',
				'options' => array(
					'5m'     => __( '5 minutes', 'city-directory' ),
					'10m'    => __( '10 minutes', 'city-directory' ),
					'15m'    => __( '15 minutes', 'city-directory' ),
					'30m'    => __( '30 minutes', 'city-directory' ),
					'1h'     => __( 'Hour', 'city-directory' ),
					'2h'     => __( '2 hours', 'city-directory' ),
					'3h'     => __( '3 hours', 'city-directory' ),
					'6h'     => __( '6 hours', 'city-directory' ),
					'12h'    => __( '12 hours', 'city-directory' ),
					'daily'  => __( 'Day', 'city-directory' ),
					'weekly' => __( 'Week', 'city-directory' ),
				),
				'default' => '1h',
				'group'   => 'content',
				'help'    => __( 'Every visitor sees the same listing at the same time. Each listing gets one turn before any repeats, then a new random order starts.', 'city-directory' ),
			),
			'reshuffle_time' => array(
				'label'   => __( 'Change at (24-hour time)', 'city-directory' ),
				'type'    => 'text',
				'default' => '00:00',
				'group'   => 'content',
				'help'    => __( "In the site's timezone, e.g. 06:00.", 'city-directory' ),
				'show_if' => array( 'reshuffle' => array( 'daily', 'weekly' ) ),
			),
			'reshuffle_day'  => array(
				'label'   => __( 'Change on', 'city-directory' ),
				'type'    => 'select',
				'options' => array(
					'mon' => __( 'Monday', 'city-directory' ),
					'tue' => __( 'Tuesday', 'city-directory' ),
					'wed' => __( 'Wednesday', 'city-directory' ),
					'thu' => __( 'Thursday', 'city-directory' ),
					'fri' => __( 'Friday', 'city-directory' ),
					'sat' => __( 'Saturday', 'city-directory' ),
					'sun' => __( 'Sunday', 'city-directory' ),
				),
				'default' => 'mon',
				'group'   => 'content',
				'show_if' => array( 'reshuffle' => array( 'weekly' ) ),
			),
			'image_ratio'    => array(
				'label'   => __( 'Image shape', 'city-directory' ),
				'type'    => 'select',
				'options' => array(
					'16-9' => __( 'Wide (16:9), matches the recommended upload', 'city-directory' ),
					'21-9' => __( 'Panoramic (21:9)', 'city-directory' ),
					'2-1'  => '2:1',
					'3-2'  => '3:2',
					'4-3'  => '4:3',
				),
				'default' => '16-9',
				'group'   => 'layout',
				'help'    => __( 'Every image is cropped to this shape from its center, so the block always looks the same whatever was uploaded.', 'city-directory' ),
			),
			'max_width'      => array(
				'label'   => __( 'Maximum width (px)', 'city-directory' ),
				'type'    => 'number',
				'default' => '',
				'group'   => 'layout',
				'help'    => __( 'Blank fills the space the block is in. Narrower is centered.', 'city-directory' ),
			),
			'radius'         => array(
				'label'   => __( 'Rounded corners (px)', 'city-directory' ),
				'type'    => 'number',
				'default' => '8',
				'group'   => 'layout',
			),
			'card_border'    => array(
				'label'   => __( 'Border around the image', 'city-directory' ),
				'type'    => 'toggle',
				'default' => 'no',
				'group'   => 'layout',
			),
			'card_shadow'    => array(
				'label'   => __( 'Shadow', 'city-directory' ),
				'type'    => 'select',
				'options' => array(
					''       => __( 'None', 'city-directory' ),
					'small'  => __( 'Small', 'city-directory' ),
					'medium' => __( 'Medium', 'city-directory' ),
					'large'  => __( 'Large', 'city-directory' ),
				),
				'default' => '',
				'group'   => 'layout',
			),
			'show_badges'    => array(
				'label'   => __( 'Badges on the image', 'city-directory' ),
				'type'    => 'toggle',
				'default' => 'yes',
				'group'   => 'layout',
				'help'    => __( 'e.g. "Featured", in the corner each badge is set to use on cards.', 'city-directory' ),
			),
			'title_size'     => array(
				'label'   => __( 'Title size', 'city-directory' ),
				'type'    => 'select',
				'options' => array(
					'small'  => __( 'Small', 'city-directory' ),
					'medium' => __( 'Medium', 'city-directory' ),
					'large'  => __( 'Large', 'city-directory' ),
				),
				'default' => 'medium',
				'group'   => 'card',
			),
			'title_align'    => array(
				'label'   => __( 'Title alignment', 'city-directory' ),
				'type'    => 'select',
				'options' => array(
					'left'   => __( 'Left', 'city-directory' ),
					'center' => __( 'Center', 'city-directory' ),
					'right'  => __( 'Right', 'city-directory' ),
				),
				'default' => 'left',
				'group'   => 'card',
			),
			'slides_mode'     => array(
				'label'   => __( 'Show slides instead of a listing', 'city-directory' ),
				'type'    => 'toggle',
				'default' => 'no',
				'group'   => 'slides',
				'help'    => __( 'On: the block shows your own slides (an image with text over it) and ignores the listing settings. Off: one featured listing at a time, as before.', 'city-directory' ),
			),
			'slides'          => array(
				'label'   => __( 'Slides', 'city-directory' ),
				'type'    => 'slides',
				'default' => '',
				'group'   => 'slides',
				'help'    => __( 'Each slide: an image, a headline, a line of text and an optional button. Landscape images at least 1600 px wide look best.', 'city-directory' ),
				'show_if' => array( 'slides_mode' => array( 'yes' ) ),
			),
			'slides_autoplay' => array(
				'label'   => __( 'Change slide every (seconds)', 'city-directory' ),
				'type'    => 'number',
				'default' => '6',
				'group'   => 'slides',
				'help'    => __( '0 turns automatic changing off. Visitors can always use the arrows and dots, and it pauses when the pointer is over it.', 'city-directory' ),
				'show_if' => array( 'slides_mode' => array( 'yes' ) ),
			),
			'slides_height'   => array(
				'label'   => __( 'Height (px)', 'city-directory' ),
				'type'    => 'number',
				'default' => '420',
				'group'   => 'slides',
				'help'    => __( 'On phones the slides are never taller than 70% of the screen.', 'city-directory' ),
				'show_if' => array( 'slides_mode' => array( 'yes' ) ),
			),
			'slides_align'    => array(
				'label'   => __( 'Text position', 'city-directory' ),
				'type'    => 'select',
				'options' => array(
					'left'   => __( 'Left', 'city-directory' ),
					'center' => __( 'Center', 'city-directory' ),
					'right'  => __( 'Right', 'city-directory' ),
				),
				'default' => 'center',
				'group'   => 'slides',
				'show_if' => array( 'slides_mode' => array( 'yes' ) ),
			),
		);
	}

	protected static function finish_fields( array $fields ) {
		foreach ( $fields as $key => &$field ) {
			if ( 'toggle' === $field['type'] ) {
				$field['options'] = array( 'yes' => __( 'Yes', 'city-directory' ), 'no' => __( 'No', 'city-directory' ) );
			}
			$field['key'] = $key;
		}
		unset( $field );
		return $fields;
	}

	/**
	 * The search form, map, categories and tags displays (Phase 46): same format as the listings
	 * schema above, so the blocks, Divi modules and Shortcode Builder handle them the same way.
	 */
	protected static function widget_schema( $for ) {
		$t = static fn( $label, $default, $group = 'content', $extra = array() ) => array_merge( array( 'label' => $label, 'type' => 'toggle', 'default' => $default, 'group' => $group ), $extra );
		$post_type = array(
			'label'   => __( 'Custom post type', 'city-directory' ),
			'type'    => 'select',
			'source'  => 'post_types',
			'default' => '',
			'group'   => 'content',
			'empty'   => __( 'Default type', 'city-directory' ),
		);

		if ( 'search' === $for ) {
			return array(
				'post_type'           => $post_type,
				'show_keyword'        => $t( __( 'Keyword box', 'city-directory' ), 'yes' ),
				'keyword_placeholder' => array( 'label' => __( 'Keyword box placeholder', 'city-directory' ), 'type' => 'text', 'default' => __( 'Search listings…', 'city-directory' ), 'group' => 'content', 'show_if' => array( 'show_keyword' => array( 'yes' ) ) ),
				'show_category'       => $t( __( 'Category dropdown', 'city-directory' ), 'yes' ),
				'show_fields'         => $t( __( 'Searchable custom fields', 'city-directory' ), 'yes' ),
				'show_near'           => $t( __( 'Location ("near") box', 'city-directory' ), 'yes' ),
				'near_placeholder'    => array( 'label' => __( 'Location box placeholder', 'city-directory' ), 'type' => 'text', 'default' => __( 'City, address, or ZIP', 'city-directory' ), 'group' => 'content', 'show_if' => array( 'show_near' => array( 'yes' ) ) ),
				'show_radius'         => $t( __( 'Radius dropdown', 'city-directory' ), 'yes', 'content', array( 'show_if' => array( 'show_near' => array( 'yes' ) ) ) ),
				'radius'              => array( 'label' => __( 'Default radius', 'city-directory' ), 'type' => 'number', 'default' => '', 'group' => 'content', 'help' => __( 'Blank uses the site setting (Settings → Map & Search).', 'city-directory' ), 'show_if' => array( 'show_near' => array( 'yes' ) ) ),
				'show_my_location'    => $t( __( '"Use My Location" button', 'city-directory' ), 'yes', 'content', array( 'show_if' => array( 'show_near' => array( 'yes' ) ) ) ),
				'show_sort'           => $t( __( 'Sort dropdown', 'city-directory' ), 'yes' ),
				'show_open_now'       => $t( __( '"Open now" checkbox', 'city-directory' ), 'no', 'content', array( 'help' => __( 'Uses each listing\'s Weekly Hours.', 'city-directory' ) ) ),
				'button_text'         => array( 'label' => __( 'Button text', 'city-directory' ), 'type' => 'text', 'default' => __( 'Search', 'city-directory' ), 'group' => 'content' ),
			);
		}

		if ( 'map' === $for ) {
			return array(
				'post_types'      => array( 'label' => __( 'Custom post types', 'city-directory' ), 'type' => 'multicheck', 'source' => 'post_types', 'default' => '', 'group' => 'content', 'help' => __( 'None ticked means the default type.', 'city-directory' ) ),
				'categories'      => array( 'label' => __( 'Categories', 'city-directory' ), 'type' => 'multicheck', 'source' => 'categories_all', 'default' => '', 'group' => 'content', 'help' => __( 'None ticked means every category.', 'city-directory' ) ),
				'type_toggles'    => $t( __( 'Let visitors switch types on and off', 'city-directory' ), 'yes', 'content', array( 'help' => __( 'Shown when the map has more than one type.', 'city-directory' ) ) ),
				'category_filter' => $t( __( 'Category filter on the map', 'city-directory' ), 'no' ),
				'follow_search'   => $t( __( "Follow the page's search", 'city-directory' ), 'yes', 'content', array( 'help' => __( 'When a search form on the page has been used, show the matching listings (keyword, category, location).', 'city-directory' ) ) ),
				'limit'           => array( 'label' => __( 'Most markers', 'city-directory' ), 'type' => 'number', 'default' => '500', 'group' => 'content' ),
				'height'          => array( 'label' => __( 'Height (px)', 'city-directory' ), 'type' => 'number', 'default' => '450', 'group' => 'map' ),
				'zoom'            => array( 'label' => __( 'Starting zoom (1-20)', 'city-directory' ), 'type' => 'number', 'default' => '', 'group' => 'map', 'help' => __( 'Blank fits the map to its markers.', 'city-directory' ) ),
				'sticky'          => $t( __( 'Stick to the top while scrolling', 'city-directory' ), 'no', 'map' ),
				'scrollwheel'     => $t( __( 'Zoom with the mouse wheel', 'city-directory' ), 'yes', 'map' ),
				'cluster'         => $t( __( 'Group nearby markers', 'city-directory' ), 'yes', 'map' ),
			);
		}

		if ( 'categories' === $for ) {
			return array(
				'post_type'        => $post_type,
				'top_level'        => $t( __( 'Top-level categories only', 'city-directory' ), 'yes' ),
				'hide_empty'       => $t( __( 'Hide categories with no listings', 'city-directory' ), 'no' ),
				'orderby'          => array( 'label' => __( 'Order', 'city-directory' ), 'type' => 'select', 'options' => array( 'name' => __( 'Name', 'city-directory' ), 'count' => __( 'Most listings first', 'city-directory' ) ), 'default' => 'name', 'group' => 'content' ),
				'limit'            => array( 'label' => __( 'How many', 'city-directory' ), 'type' => 'number', 'default' => '', 'group' => 'content', 'help' => __( 'Blank shows them all.', 'city-directory' ) ),
				'layout'           => array( 'label' => __( 'Layout', 'city-directory' ), 'type' => 'select', 'options' => array( 'grid' => __( 'Grid', 'city-directory' ), 'list' => __( 'List', 'city-directory' ) ), 'default' => 'grid', 'group' => 'layout' ),
				'columns'          => array( 'label' => __( 'Columns', 'city-directory' ), 'type' => 'select', 'options' => array( '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6' ), 'default' => '4', 'group' => 'layout', 'show_if' => array( 'layout' => array( 'grid' ) ) ),
				'show_icon'        => $t( __( 'Icon', 'city-directory' ), 'yes', 'layout' ),
				'show_image'       => $t( __( 'Image', 'city-directory' ), 'no', 'layout' ),
				'show_count'       => $t( __( 'Number of listings', 'city-directory' ), 'yes', 'layout' ),
				'show_description' => $t( __( 'Description', 'city-directory' ), 'no', 'layout' ),
			);
		}

		// tags
		return array(
			'post_type'  => $post_type,
			'orderby'    => array( 'label' => __( 'Order', 'city-directory' ), 'type' => 'select', 'options' => array( 'name' => __( 'Name', 'city-directory' ), 'count' => __( 'Most listings first', 'city-directory' ) ), 'default' => 'count', 'group' => 'content' ),
			'limit'      => array( 'label' => __( 'How many', 'city-directory' ), 'type' => 'number', 'default' => '30', 'group' => 'content' ),
			'hide_empty' => $t( __( 'Hide tags with no listings', 'city-directory' ), 'yes' ),
			'style'      => array( 'label' => __( 'Style', 'city-directory' ), 'type' => 'select', 'options' => array( 'cloud' => __( 'Cloud (bigger for more listings)', 'city-directory' ), 'list' => __( 'List', 'city-directory' ), 'pills' => __( 'Pills', 'city-directory' ) ), 'default' => 'pills', 'group' => 'layout' ),
			'show_count' => $t( __( 'Number of listings', 'city-directory' ), 'no', 'layout' ),
		);
	}

	/** @return array<string, string> group => panel title, in display order. */
	public static function groups( $for = 'listings' ) {
		$groups = array(
			'content'  => __( 'Content', 'city-directory' ),
			'results'  => __( 'Results bar', 'city-directory' ),
			'layout'   => __( 'Layout', 'city-directory' ),
			'carousel' => __( 'Carousel', 'city-directory' ),
			'card'     => __( 'Cards', 'city-directory' ),
			'map'      => __( 'Map', 'city-directory' ),
		);
		if ( in_array( $for, array( 'recent', 'favourites' ), true ) ) {
			unset( $groups['results'], $groups['map'] );
		}
		if ( 'spotlight' === $for ) {
			$groups = array(
				'slides'  => __( 'Slides', 'city-directory' ),
				'content' => __( 'Content', 'city-directory' ),
				'layout'  => __( 'Image', 'city-directory' ),
				'card'    => __( 'Title', 'city-directory' ),
			);
		}
		if ( 'search' === $for ) {
			$groups = array( 'content' => __( 'Content', 'city-directory' ) );
		} elseif ( 'map' === $for ) {
			$groups = array( 'content' => __( 'Content', 'city-directory' ), 'map' => __( 'Map', 'city-directory' ) );
		} elseif ( in_array( $for, array( 'categories', 'tags' ), true ) ) {
			$groups = array( 'content' => __( 'Content', 'city-directory' ), 'layout' => __( 'Layout', 'city-directory' ) );
		}
		return $groups;
	}

	/** Groups shown on the block's Styles tab / Divi's Design tab rather than its Content tab. */
	const STYLE_GROUPS = array( 'layout', 'carousel', 'card', 'map' );

	/**
	 * Dynamic option lists for the editors: every type's categories, tags and sort options, plus
	 * badges and layouts, keyed by the schema's `source` names.
	 */
	public static function sources() {
		$categories = array();
		$tags       = array();
		foreach ( CD_Directory_Types::all( true ) as $type ) {
			$post_type                = $type['post_type'];
			$categories[ $post_type ] = self::term_options( CD_Directory_Types::category_tax( $post_type ) );
			$tags[ $post_type ]       = self::term_options( CD_Directory_Types::tag_tax( $post_type ) );
		}
		return array(
			'post_types'      => CD_Directory_Types::select_options(),
			'defaultPostType' => CD_Directory_Types::default_post_type(),
			'categories'      => $categories,
			'tags'            => $tags,
			'sort'            => CD_Sorting::select_options_by_type(),
			'categories_all'  => self::all_category_options( $categories ),
			'categories_typed' => self::typed_category_options( $categories ),
			'badges'          => self::term_options( CD_Badges::TAXONOMY ),
			'layouts'         => self::layout_options(),
		);
	}

	/** Every type's categories in one list for the multi-type map, merged by slug. */
	protected static function all_category_options( array $by_type ) {
		$out   = array();
		$types = wp_list_pluck( CD_Directory_Types::all( true ), 'name_plural', 'post_type' );
		foreach ( $by_type as $post_type => $options ) {
			foreach ( $options as $option ) {
				if ( ! isset( $out[ $option['value'] ] ) ) {
					$out[ $option['value'] ] = array( 'value' => $option['value'], 'label' => $option['label'] . ' (' . ( $types[ $post_type ] ?? $post_type ) . ')' );
				}
			}
		}
		return array_values( $out );
	}

	/**
	 * Every type's categories as "post_type__slug" values labelled "Food (Businesses)", for the
	 * Featured Listing block's per-type category choice. Double underscore because it survives
	 * sanitize_title() and never appears in a type key.
	 */
	protected static function typed_category_options( array $by_type ) {
		$out   = array();
		$types = wp_list_pluck( CD_Directory_Types::all( true ), 'name_plural', 'post_type' );
		foreach ( $by_type as $post_type => $options ) {
			foreach ( $options as $option ) {
				$out[] = array( 'value' => $post_type . '__' . $option['value'], 'label' => $option['label'] . ' (' . ( $types[ $post_type ] ?? $post_type ) . ')' );
			}
		}
		return $out;
	}

	protected static function term_options( $taxonomy ) {
		$terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false ) );
		if ( is_wp_error( $terms ) ) {
			return array();
		}
		return array_map( static fn( $term ) => array( 'value' => $term->slug, 'label' => $term->name ), $terms );
	}

	/** @return array{value:string,label:string}[] */
	public static function layout_options() {
		$out = array( array( 'value' => 'list', 'label' => __( 'List', 'city-directory' ) ) );
		for ( $n = 1; $n <= 5; $n++ ) {
			/* translators: %d: number of columns */
			$out[] = array( 'value' => 'grid' . $n, 'label' => sprintf( _n( 'Grid, %d column', 'Grid, %d columns', $n, 'city-directory' ), $n ) );
		}
		return $out;
	}

	/* ------------------------------------------------------------------ *
	 * Normalizing
	 * ------------------------------------------------------------------ */

	/**
	 * Fills defaults and cleans every value against its definition. Older attribute names still
	 * work: `category` (one slug) and `orderby` on [cd_listings], `badge` (one slug) on
	 * [cd_featured_spotlight], and the block's camelCase `postType`.
	 */
	public static function normalize( array $atts, $for = 'listings' ) {
		if ( isset( $atts['postType'] ) && empty( $atts['post_type'] ) ) {
			$atts['post_type'] = $atts['postType'];
		}
		if ( ! empty( $atts['category'] ) && empty( $atts['categories'] ) ) {
			$atts['categories'] = $atts['category'];
		}
		if ( ! empty( $atts['orderby'] ) && empty( $atts['sort'] ) ) {
			$atts['sort'] = $atts['orderby'];
		}
		if ( ! empty( $atts['badge'] ) && empty( $atts['badges'] ) ) {
			$atts['badges'] = $atts['badge'];
		}
		if ( 'spotlight' === $for ) {
			// Before Phase 56: one type, and "hourly".
			if ( ! empty( $atts['post_type'] ) && empty( $atts['post_types'] ) ) {
				$atts['post_types'] = $atts['post_type'];
			}
			if ( isset( $atts['reshuffle'] ) && 'hourly' === $atts['reshuffle'] ) {
				$atts['reshuffle'] = '1h';
			}
		}

		$out = array();
		foreach ( self::schema( $for ) as $key => $field ) {
			$value = array_key_exists( $key, $atts ) && null !== $atts[ $key ] ? $atts[ $key ] : $field['default'];
			if ( is_bool( $value ) ) {
				$value = $value ? 'yes' : 'no';
			}
			if ( is_array( $value ) ) {
				$value = implode( ',', $value );
			}
			$value = trim( (string) $value );
			switch ( $field['type'] ) {
				case 'toggle':
					$value = in_array( strtolower( $value ), array( 'yes', 'on', '1', 'true' ), true ) ? 'yes' : ( '' === $value ? $field['default'] : 'no' );
					break;
				case 'number':
					$value = '' === $value ? '' : (string) max( 0, (int) $value );
					break;
				case 'multicheck':
					$parts = array_filter( array_map( 'post_types' === $key ? 'sanitize_key' : 'sanitize_title', explode( ',', $value ) ) );
					$value = implode( ',', array_unique( $parts ) );
					break;
				case 'slides':
					$value = self::sanitize_slides( $value );
					break;
				case 'select':
					if ( isset( $field['options'] ) && ! array_key_exists( $value, $field['options'] ) ) {
						$value = $field['default'];
					} elseif ( ! isset( $field['options'] ) ) {
						$value = sanitize_key( $value );
					}
					break;
				default:
					$value = sanitize_text_field( $value );
			}
			$out[ $key ] = $value;
		}
		if ( 'listings' === $for && isset( $out['ids'] ) ) {
			$out['ids'] = implode( ',', array_filter( array_map( 'absint', explode( ',', $out['ids'] ) ) ) );
		}
		if ( 'spotlight' === $for && ! preg_match( '/^([01]?\d|2[0-3]):[0-5]\d$/', $out['reshuffle_time'] ) ) {
			$out['reshuffle_time'] = '00:00';
		}
		return $out;
	}

	protected static function list_value( $value ) {
		return array_values( array_filter( explode( ',', (string) $value ) ) );
	}

	/* ------------------------------------------------------------------ *
	 * Page context ("use the page's own type and category")
	 * ------------------------------------------------------------------ */

	/**
	 * The type and category/tag of the archive page being viewed. Read from CD_Custom_Pages
	 * first: when a type uses a custom archive page, the main query has already been swapped to
	 * that page by the time a block renders, so only the saved context still knows.
	 *
	 * @return array{post_type:string, category:string, tag:string}
	 */
	public static function page_context() {
		$context = array( 'post_type' => '', 'category' => '', 'tag' => '' );
		if ( class_exists( 'CD_Custom_Pages' ) && CD_Custom_Pages::$archive_context ) {
			return array_merge( $context, CD_Custom_Pages::$archive_context );
		}
		foreach ( CD_Directory_Types::all( true ) as $type ) {
			$post_type = $type['post_type'];
			if ( is_post_type_archive( $post_type ) || is_singular( $post_type ) ) {
				$context['post_type'] = $post_type;
				break;
			}
			if ( is_tax( CD_Directory_Types::category_tax( $post_type ) ) ) {
				$context['post_type'] = $post_type;
				$context['category']  = get_queried_object()->slug;
				break;
			}
			if ( is_tax( CD_Directory_Types::tag_tax( $post_type ) ) ) {
				$context['post_type'] = $post_type;
				$context['tag']       = get_queried_object()->slug;
				break;
			}
		}
		return $context;
	}

	/* ------------------------------------------------------------------ *
	 * Archive pages
	 * ------------------------------------------------------------------ */

	/** The archive-page subset of the schema, as set on the type's Sorting & Layout screen. */
	const ARCHIVE_KEYS = array( 'layout', 'columns', 'columns_tablet', 'columns_mobile', 'results_bar', 'results_count', 'results_sort', 'view_switch', 'switch_layouts', 'pagination_position', 'show_map', 'image_ratio', 'show_excerpt', 'excerpt_length' );

	/**
	 * The type's archive-page display. Nothing saved means before-Phase-45 behavior (default grid
	 * with the Grid/List buttons, map on top) plus the results bar.
	 */
	public static function archive_settings( $post_type ) {
		$all   = get_option( self::ARCHIVE_OPTION, array() );
		$saved = is_array( $all ) && isset( $all[ $post_type ] ) && is_array( $all[ $post_type ] ) ? $all[ $post_type ] : array( 'results_bar' => 'yes' );
		return self::normalize( $saved, 'listings' );
	}

	public static function save_archive_settings( $post_type, $raw ) {
		$clean = array();
		foreach ( self::ARCHIVE_KEYS as $key ) {
			if ( isset( $raw[ $key ] ) ) {
				$clean[ $key ] = is_array( $raw[ $key ] ) ? implode( ',', $raw[ $key ] ) : $raw[ $key ];
			} elseif ( in_array( $key, array( 'results_bar', 'results_count', 'results_sort', 'show_map', 'show_excerpt' ), true ) ) {
				$clean[ $key ] = 'no'; // An unticked checkbox sends nothing.
			} elseif ( 'switch_layouts' === $key ) {
				$clean[ $key ] = '';
			}
		}
		$normalized = self::normalize( $clean, 'listings' );
		$all        = get_option( self::ARCHIVE_OPTION, array() );
		$all        = is_array( $all ) ? $all : array();
		$all[ $post_type ] = array_intersect_key( $normalized, array_flip( self::ARCHIVE_KEYS ) );
		update_option( self::ARCHIVE_OPTION, $all, false );
	}

	/**
	 * What archive-listing.php renders: the type (and category or tag page) plus the type's saved
	 * archive display.
	 */
	public static function archive_atts( $post_type ) {
		$atts              = self::archive_settings( $post_type );
		$atts['post_type'] = $post_type;
		if ( is_tax( CD_Directory_Types::category_tax( $post_type ) ) ) {
			$atts['categories'] = get_queried_object()->slug;
		} elseif ( is_tax( CD_Directory_Types::tag_tax( $post_type ) ) ) {
			$atts['tags'] = get_queried_object()->slug;
		}
		return $atts;
	}

	/* ------------------------------------------------------------------ *
	 * Rendering: [cd_listings]
	 * ------------------------------------------------------------------ */

	public static function render_listings( $atts ) {
		$s = self::normalize( (array) $atts, 'listings' );

		$post_type  = $s['post_type'];
		$categories = self::list_value( $s['categories'] );
		$tags       = self::list_value( $s['tags'] );
		if ( 'yes' === $s['use_current'] ) {
			$context = self::page_context();
			if ( $context['post_type'] ) {
				$post_type  = $context['post_type'];
				$categories = $context['category'] ? array( $context['category'] ) : ( $post_type === $s['post_type'] ? $categories : array() );
				$tags       = $context['tag'] ? array( $context['tag'] ) : ( $post_type === $s['post_type'] ? $tags : array() );
			}
		}
		if ( ! $post_type || ! CD_Directory_Types::get( $post_type ) ) {
			$post_type = CD_Directory_Types::default_post_type();
		}

		// A search form on the page still steers every listings display, as before Phase 45: its
		// type, keyword, category, location, sort and searchable fields win over the settings.
		if ( ! empty( $_GET['cd_post_type'] ) ) {
			$post_type = sanitize_key( $_GET['cd_post_type'] );
		}
		if ( ! empty( $_GET['cd_category'] ) ) {
			$categories = array( sanitize_title( wp_unslash( $_GET['cd_category'] ) ) );
		}

		$per_page = '' !== $s['count'] ? max( 1, (int) $s['count'] ) : (int) get_option( 'cd_results_per_page', 20 );
		$paged    = 'no' === $s['pagination'] ? 1 : max( 1, (int) get_query_var( 'paged', 1 ), (int) get_query_var( 'page', 1 ) );

		$args = array(
			'post_type'   => $post_type,
			'keyword'     => sanitize_text_field( wp_unslash( $_GET['cd_keyword'] ?? '' ) ),
			'categories'  => $categories,
			'tags'        => $tags,
			'badge_ids'   => self::badge_ids( self::list_value( $s['badges'] ) ),
			'ids'         => self::list_value( $s['ids'] ),
			'with_photos' => 'yes' === $s['with_photos'],
			'open_now'    => 'yes' === $s['open_now'] || ! empty( $_GET['cd_open_now'] ),
			'min_rating'  => $s['min_rating'] ?? '',
			'lat'         => isset( $_GET['cd_lat'] ) && '' !== $_GET['cd_lat'] ? (float) $_GET['cd_lat'] : null,
			'lng'         => isset( $_GET['cd_lng'] ) && '' !== $_GET['cd_lng'] ? (float) $_GET['cd_lng'] : null,
			'radius_km'   => isset( $_GET['cd_radius'] ) && '' !== $_GET['cd_radius'] ? CD_Units::to_km( (float) $_GET['cd_radius'] ) : null,
			'sort'        => isset( $_GET['cd_orderby'] ) ? sanitize_key( wp_unslash( $_GET['cd_orderby'] ) ) : $s['sort'],
			'paged'       => $paged,
			'per_page'    => $per_page,
		);
		$args = array_filter( $args, static fn( $v ) => null !== $v && '' !== $v );
		// A badge filter naming only badges that no longer exist matches nothing, not everything.
		if ( self::list_value( $s['badges'] ) && empty( $args['badge_ids'] ) ) {
			$args['ids'] = array( 0 );
		}

		$custom_fields = array();
		foreach ( $_GET as $key => $value ) {
			if ( 0 === strpos( $key, 'cd_field_' ) ) {
				$custom_fields[ sanitize_key( substr( $key, strlen( 'cd_field_' ) ) ) ] = sanitize_text_field( wp_unslash( $value ) );
			}
		}
		if ( $custom_fields ) {
			$args['custom_fields'] = $custom_fields;
		}

		$result = CD_Search::query( $args );
		if ( empty( $result['items'] ) && 'yes' === $s['hide_empty'] ) {
			return '';
		}

		$display   = self::display_vars( $s, 'listings' );
		$post_type = $args['post_type'];
		$paging    = array(
			'current'  => $paged,
			'per_page' => $per_page,
			'total'    => (int) $result['total'],
			'pages'    => 'no' === $s['pagination'] || 'carousel' === $s['layout'] ? 1 : (int) ceil( $result['total'] / $per_page ),
		);
		$view_all_url = 'yes' === $s['view_all'] ? self::view_all_url( $post_type, $categories ) : '';
		$sort_options = CD_Sorting::usable_options( $post_type );
		$current_sort = isset( $_GET['cd_orderby'] ) ? sanitize_key( wp_unslash( $_GET['cd_orderby'] ) ) : '';

		ob_start();
		include CD_PLUGIN_DIR . 'templates/content-listings.php';
		return ob_get_clean();
	}

	/**
	 * <option> tags for a visitor Sort dropdown (search form and results bar). The type's default
	 * comes first under its own name with an empty value — "no explicit pick" — which is what lets
	 * a location search without a pick still list the nearest first (CD_Sorting::resolve_keys()).
	 */
	public static function sort_option_tags( $post_type, $current, $has_location = null ) {
		$usable = CD_Sorting::usable_options( $post_type );
		if ( false === $has_location ) {
			// After a search without a location, an option that only sorts by distance does nothing.
			$usable = array_values(
				array_filter(
					$usable,
					static function ( $option ) {
						foreach ( $option['keys'] as $key ) {
							if ( 'distance' !== $key['source'] ) {
								return true;
							}
						}
						return false;
					}
				)
			);
		}
		$config  = CD_Sorting::config( $post_type );
		$default = $config['default'];
		$first   = null;
		foreach ( $usable as $option ) {
			if ( $option['id'] === $default ) {
				$first = $option;
			}
		}
		$first = $first ?: ( $usable[0] ?? null );
		if ( $first ) {
			printf( '<option value="">%s</option>', esc_html( $first['label'] ) );
		}
		foreach ( $usable as $option ) {
			if ( $first && $option['id'] === $first['id'] ) {
				continue;
			}
			printf( '<option value="%s"%s>%s</option>', esc_attr( $option['id'] ), selected( $current, $option['id'], false ), esc_html( $option['label'] ) );
		}
	}

	/** @return int[] */
	protected static function badge_ids( array $slugs ) {
		$ids = array();
		foreach ( $slugs as $slug ) {
			$term = get_term_by( 'slug', $slug, CD_Badges::TAXONOMY );
			if ( $term ) {
				$ids[] = (int) $term->term_id;
			}
		}
		return $ids;
	}

	protected static function view_all_url( $post_type, array $categories ) {
		if ( 1 === count( $categories ) ) {
			$link = get_term_link( $categories[0], CD_Directory_Types::category_tax( $post_type ) );
			if ( ! is_wp_error( $link ) ) {
				return $link;
			}
		}
		return (string) get_post_type_archive_link( $post_type );
	}

	/**
	 * Everything the templates need to draw the layout and cards, worked out once.
	 *
	 * @return array{layout:string, legacy:bool, classes:string, style:string, buttons:array, card:array, settings:array}
	 */
	public static function display_vars( array $s, $for ) {
		$legacy  = 'listings' === $for && '' === $s['layout'];
		$layout  = '' === $s['layout'] ? 'grid' : $s['layout'];
		$columns = max( 1, min( 5, (int) $s['columns'] ) );

		$style = array();
		if ( ! $legacy ) {
			$tablet  = '' !== $s['columns_tablet'] ? (int) $s['columns_tablet'] : min( $columns, 2 );
			$mobile  = '' !== $s['columns_mobile'] ? (int) $s['columns_mobile'] : 1;
			$style[] = '--cd-cols:' . $columns;
			$style[] = '--cd-cols-tablet:' . min( $tablet, $columns );
			$style[] = '--cd-cols-mobile:' . min( $mobile, $columns );
		}
		if ( '' !== $s['gap'] ) {
			$style[] = '--cd-gap:' . (int) $s['gap'] . 'px';
		}
		if ( '' !== $s['row_gap'] ) {
			$style[] = '--cd-row-gap:' . (int) $s['row_gap'] . 'px';
		}

		$classes = array( 'cd-listing-grid' );
		if ( ! $legacy ) {
			$classes[] = 'cd-layout-' . $layout;
			if ( 'list' === $layout ) {
				$classes[] = 'cd-view-list';
			}
		}
		if ( '' !== $s['image_ratio'] ) {
			$classes[] = 'cd-ratio-' . $s['image_ratio'];
		}
		if ( 'no' === $s['card_border'] ) {
			$classes[] = 'cd-cards-borderless';
		}
		if ( '' !== $s['card_shadow'] ) {
			$classes[] = 'cd-cards-shadow-' . $s['card_shadow'];
		}

		// Layout buttons: the legacy pair (Grid/List) for a display with no layout chosen, the
		// chosen set (or List + the chosen grid) otherwise. Never on a carousel.
		$buttons = array();
		if ( 'listings' === $for && 'carousel' !== $layout ) {
			$switch = $s['view_switch'];
			if ( 'yes' === $switch || ( '' === $switch && $legacy ) ) {
				if ( $legacy && '' === $s['switch_layouts'] ) {
					$buttons = array( 'grid' => __( 'Grid', 'city-directory' ), 'list' => __( 'List', 'city-directory' ) );
				} else {
					$picked = self::list_value( $s['switch_layouts'] ) ?: array( 'list', 'grid' . ( 'list' === $layout ? 3 : $columns ) );
					foreach ( self::layout_options() as $option ) {
						if ( in_array( $option['value'], $picked, true ) ) {
							$buttons[ $option['value'] ] = 'list' === $option['value']
								? __( 'List', 'city-directory' )
								/* translators: %d: number of columns */
								: sprintf( __( 'Grid %d', 'city-directory' ), (int) substr( $option['value'], 4 ) );
						}
					}
				}
			}
		}
		$initial_view = $legacy ? 'grid' : ( 'list' === $layout ? 'list' : 'grid' . $columns );

		$card = array(
			'show_image'     => 'yes' === $s['show_image'],
			'show_badges'    => 'yes' === $s['show_badges'],
			'show_rating'    => CD_Reviews::enabled() && 'yes' === ( $s['show_rating'] ?? 'yes' ),
			'show_address'   => 'yes' === $s['show_address'],
			'show_distance'  => 'yes' === $s['show_distance'],
			'show_excerpt'   => 'yes' === $s['show_excerpt'],
			'excerpt_length' => max( 1, (int) ( $s['excerpt_length'] ?: 20 ) ),
			'read_more'      => 'yes' === $s['read_more'] ? $s['read_more_text'] : '',
			'show_category'  => 'yes' === $s['show_category'],
			'show_hours'     => 'yes' === $s['show_hours'],
			'show_favourite' => 'yes' === ( $s['show_favourite'] ?? 'yes' ),
			'show_directions' => 'yes' === $s['show_directions'],
			'show_map_link'  => 'listings' === $for && 'yes' === ( $s['show_map_link'] ?? 'no' ) && 'yes' === ( $s['show_map'] ?? 'no' ),
		);

		return array(
			'layout'       => $layout,
			'legacy'       => $legacy,
			'classes'      => implode( ' ', $classes ),
			'style'        => implode( ';', $style ),
			'buttons'      => $buttons,
			'initial_view' => $initial_view,
			'card'         => $card,
			'settings'     => $s,
			'carousel'     => 'carousel' === $layout ? array(
				'autoplay' => 'yes' === $s['autoplay'] ? max( 1, (int) ( $s['autoplay_speed'] ?: 5 ) ) : 0,
				'arrows'   => 'yes' === $s['arrows'],
				'dots'     => 'yes' === $s['dots'],
			) : null,
		);
	}

	/* ------------------------------------------------------------------ *
	 * Rendering: [cd_featured_listing] (also [cd_featured_spotlight])
	 * ------------------------------------------------------------------ */

	/**
	 * The Featured Listing block (Phase 56): one listing at a time — its featured image, linked to
	 * the listing, with its title under it — changing on the block's schedule.
	 *
	 * Rotation: time is cut into slots of the chosen length, counted from the site's own clock
	 * (e.g. every 10 minutes on the :00, :10, …). The listings that qualify (the pool) take turns:
	 * each cycle of N slots shows every one of them once, in an order shuffled from the cycle's
	 * number, so every visitor sees the same listing in the same slot and a new random order starts
	 * each cycle (never opening with the listing that just closed the previous one).
	 *
	 * Page caching: the block records the slot it was built in. js/city-directory-featured.js
	 * compares that with the current slot when the page opens and, only if they differ (an old
	 * cached copy), asks /featured for the current listing and swaps it in once. It never changes
	 * while someone is on the page.
	 */
	public static function render_spotlight( $atts ) {
		$s = self::normalize( (array) $atts, 'spotlight' );
		if ( 'yes' === $s['slides_mode'] ) {
			return self::render_slides( $s );
		}
		$pick = self::featured_pick( $s );
		if ( ! $pick ) {
			return '';
		}
		$timing = self::featured_timing( $s );

		wp_enqueue_script( 'cd-featured', CD_PLUGIN_URL . 'assets/js/city-directory-featured.js', array(), CD_VERSION, true );
		wp_localize_script( 'cd-featured', 'cdFeatured', array( 'url' => esc_url_raw( rest_url( 'city-directory/v1/featured' ) ) ) );

		$style = array();
		if ( '' !== $s['max_width'] && (int) $s['max_width'] > 0 ) {
			$style[] = 'max-width:' . (int) $s['max_width'] . 'px';
		}
		$style[] = '--cd-featured-radius:' . (int) $s['radius'] . 'px';
		$classes = array( 'cd-featured-listing', 'cd-featured-title-' . $s['title_size'], 'cd-featured-align-' . $s['title_align'] );
		if ( 'yes' === $s['card_border'] ) {
			$classes[] = 'cd-featured-bordered';
		}
		if ( '' !== $s['card_shadow'] ) {
			$classes[] = 'cd-featured-shadow-' . $s['card_shadow'];
		}

		return sprintf(
			'<div class="%1$s" style="%2$s" data-cd-featured="%3$s" data-cd-slot="%4$d" data-cd-slot-len="%5$d" data-cd-slot-shift="%6$d" data-cd-tz="%7$d">%8$s</div>',
			esc_attr( implode( ' ', $classes ) ),
			esc_attr( implode( ';', $style ) ),
			esc_attr( wp_json_encode( self::featured_atts( $s ) ) ),
			$pick['slot'],
			$timing['len'],
			$timing['shift'],
			$timing['tz'],
			self::featured_item_html( $pick['id'], $s )
		);
	}

	/** Most slides one block keeps; more would make the page heavy and the dots meaningless. */
	const MAX_SLIDES = 12;

	/**
	 * The slides setting is one JSON string (a list of image, headline, text, button label, button
	 * link), so the block, shortcode, Divi module and Shortcode Builder all carry it the same way.
	 * Cleaned here to just those five keys; whether an image still exists is checked when drawn.
	 */
	public static function sanitize_slides( $value ) {
		$list = self::slides_decode( $value );
		if ( ! $list ) {
			return '';
		}
		$out = array();
		foreach ( $list as $row ) {
			if ( ! is_array( $row ) || count( $out ) >= self::MAX_SLIDES ) {
				continue;
			}
			$slide = array(
				'image'    => absint( $row['image'] ?? 0 ),
				'headline' => sanitize_text_field( (string) ( $row['headline'] ?? '' ) ),
				'text'     => sanitize_text_field( (string) ( $row['text'] ?? '' ) ),
				'button'   => sanitize_text_field( (string) ( $row['button'] ?? '' ) ),
				'url'      => esc_url_raw( (string) ( $row['url'] ?? '' ) ),
			);
			if ( $slide['image'] ) {
				$out[] = $slide;
			}
		}
		return $out ? rawurlencode( wp_json_encode( $out ) ) : '';
	}

	/**
	 * The setting is stored URL-encoded JSON, not plain JSON: a plain list contains "]" and quote
	 * marks, which end a shortcode early and get curled by WordPress, while the encoded form only
	 * has letters, digits and "%". Plain JSON is still accepted on the way in.
	 *
	 * @return array[]
	 */
	public static function slides_decode( $value ) {
		$value = trim( (string) $value );
		if ( '' !== $value && '[' !== $value[0] ) {
			$value = rawurldecode( $value );
		}
		$list = json_decode( $value, true );
		return is_array( $list ) ? $list : array();
	}

	/**
	 * Slides mode of the Featured Listing block: the owner's own slides — an image with a headline,
	 * a line of text and an optional button over it — in place of the rotating listing. Static on
	 * the server (no schedule, so nothing for a page cache to get wrong); assets/js/
	 * city-directory-slides.js only adds the automatic change, arrows, dots and swipe.
	 */
	public static function render_slides( array $s ) {
		$slides = array();
		foreach ( self::slides_decode( $s['slides'] ) as $slide ) {
			if ( wp_attachment_is_image( $slide['image'] ) ) {
				$slides[] = $slide;
			}
		}
		if ( ! $slides ) {
			return '';
		}

		wp_enqueue_script( 'cd-slides', CD_PLUGIN_URL . 'assets/js/city-directory-slides.js', array(), CD_VERSION, true );

		$style = array();
		if ( '' !== $s['max_width'] && (int) $s['max_width'] > 0 ) {
			$style[] = 'max-width:' . (int) $s['max_width'] . 'px';
		}
		$style[]  = '--cd-featured-radius:' . (int) $s['radius'] . 'px';
		$style[]  = '--cd-slides-height:' . max( 120, (int) $s['slides_height'] ) . 'px';
		$classes  = array( 'cd-featured-listing', 'cd-slides', 'cd-slides-align-' . $s['slides_align'] );
		if ( 'yes' === $s['card_border'] ) {
			$classes[] = 'cd-featured-bordered';
		}
		if ( '' !== $s['card_shadow'] ) {
			$classes[] = 'cd-featured-shadow-' . $s['card_shadow'];
		}

		$total = count( $slides );
		$html  = '';
		$dots  = '';
		foreach ( $slides as $i => $slide ) {
			$image = wp_get_attachment_image(
				$slide['image'],
				'full',
				false,
				array(
					'class'    => 'cd-slide-img',
					'sizes'    => '100vw',
					'loading'  => 0 === $i ? 'eager' : 'lazy',
					'decoding' => 'async',
				)
			);
			$text = '';
			if ( '' !== $slide['headline'] ) {
				$text .= '<h2 class="cd-slide-headline">' . esc_html( $slide['headline'] ) . '</h2>';
			}
			if ( '' !== $slide['text'] ) {
				$text .= '<p class="cd-slide-text">' . esc_html( $slide['text'] ) . '</p>';
			}
			if ( '' !== $slide['button'] && '' !== $slide['url'] ) {
				$text .= '<a class="cd-slide-button" href="' . esc_url( $slide['url'] ) . '">' . esc_html( $slide['button'] ) . '</a>';
			}
			$html .= sprintf(
				'<div class="cd-slide%1$s" role="group" aria-roledescription="slide" aria-label="%2$s">%3$s%4$s</div>',
				0 === $i ? ' is-active' : '',
				esc_attr( sprintf( /* translators: 1: slide number, 2: slides in total */ __( '%1$d of %2$d', 'city-directory' ), $i + 1, $total ) ),
				$image,
				$text ? '<div class="cd-slide-caption">' . $text . '</div>' : ''
			);
			$dots .= '<button type="button" class="cd-slides-dot' . ( 0 === $i ? ' is-active' : '' ) . '" aria-label="' . esc_attr( sprintf( /* translators: %d: slide number */ __( 'Go to slide %d', 'city-directory' ), $i + 1 ) ) . '"></button>';
		}

		$controls = '';
		if ( $total > 1 ) {
			$controls = '<button type="button" class="cd-slides-prev" aria-label="' . esc_attr__( 'Previous slide', 'city-directory' ) . '">&#8249;</button>'
				. '<button type="button" class="cd-slides-next" aria-label="' . esc_attr__( 'Next slide', 'city-directory' ) . '">&#8250;</button>'
				. '<div class="cd-slides-dots">' . $dots . '</div>';
		}

		return sprintf(
			'<div class="%1$s" style="%2$s" data-cd-slides data-cd-autoplay="%3$d" role="region" aria-roledescription="carousel" aria-label="%4$s"><div class="cd-slides-track">%5$s</div>%6$s</div>',
			esc_attr( implode( ' ', $classes ) ),
			esc_attr( implode( ';', $style ) ),
			$total > 1 ? max( 0, (int) $s['slides_autoplay'] ) * 1000 : 0,
			esc_attr__( 'Featured slides', 'city-directory' ),
			$html,
			$controls
		);
	}

	/** Only the settings that differ from the defaults, to keep the page and the request small. */
	protected static function featured_atts( array $s ) {
		$out = array();
		foreach ( self::schema( 'spotlight' ) as $key => $field ) {
			if ( (string) $s[ $key ] !== (string) $field['default'] ) {
				$out[ $key ] = $s[ $key ];
			}
		}
		return $out;
	}

	/** The linked image and the title under it. */
	public static function featured_item_html( $post_id, array $s ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return '';
		}
		$link    = get_permalink( $post );
		$title   = get_the_title( $post );
		$badges  = 'yes' === $s['show_badges'] ? CD_Badge_Display::card_html( CD_Badges::for_listing( $post->ID ) ) : array( 'overlay' => '' );
		$image   = get_the_post_thumbnail(
			$post,
			'large',
			array(
				'class'   => 'cd-featured-img',
				'alt'     => $title,
				'sizes'   => '(max-width: 1200px) 100vw, 1200px',
				'loading' => 'eager',
			)
		);
		return '<div class="cd-featured-item" data-cd-featured-id="' . (int) $post->ID . '">'
			. '<a class="cd-featured-image cd-ratio-' . esc_attr( $s['image_ratio'] ) . '" href="' . esc_url( $link ) . '">' . $image . $badges['overlay'] . '</a>'
			. '<h3 class="cd-featured-title"><a href="' . esc_url( $link ) . '">' . esc_html( $title ) . '</a></h3>'
			. '</div>';
	}

	/**
	 * The listings that take turns, as sorted IDs: published listings of the chosen types (all
	 * types when none are ticked) holding any of the chosen badges (Featured when none are
	 * ticked), in the chosen categories where a type has some ticked, and with their own featured
	 * image — a type's default image would look like a placeholder at this size.
	 *
	 * @return int[]
	 */
	public static function featured_pool( array $s ) {
		static $cache = array();
		$key = md5( $s['post_types'] . '|' . $s['categories'] . '|' . $s['badges'] );
		if ( isset( $cache[ $key ] ) ) {
			return $cache[ $key ];
		}

		$badge_ids = $s['badges'] ? self::badge_ids( self::list_value( $s['badges'] ) ) : array_filter( array( CD_Badges::featured_badge_id() ) );
		$types     = array_values( array_filter( self::list_value( $s['post_types'] ), array( 'CD_Directory_Types', 'is_registered' ) ) );
		if ( ! $types ) {
			$types = wp_list_pluck( CD_Directory_Types::all( true ), 'post_type' );
		}
		if ( ! $badge_ids || ! $types ) {
			return $cache[ $key ] = array();
		}

		// Chosen categories, per type ("post_type__slug").
		$by_type = array();
		foreach ( self::list_value( $s['categories'] ) as $value ) {
			$parts = explode( '__', $value, 2 );
			if ( 2 === count( $parts ) ) {
				$by_type[ $parts[0] ][] = $parts[1];
			}
		}

		$ids = get_posts(
			array(
				'post_type'        => $types,
				'post_status'      => 'publish',
				'posts_per_page'   => -1,
				'fields'           => 'ids',
				'orderby'          => 'ID',
				'order'            => 'ASC',
				'no_found_rows'    => true,
				'suppress_filters' => true,
				'meta_query'       => array( array( 'key' => '_thumbnail_id', 'compare' => 'EXISTS' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
				'tax_query'        => array( array( 'taxonomy' => CD_Badges::TAXONOMY, 'field' => 'term_id', 'terms' => $badge_ids ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);

		$pool = array();
		foreach ( $ids as $id ) {
			$type = get_post_type( $id );
			if ( ! empty( $by_type[ $type ] ) && ! has_term( $by_type[ $type ], CD_Directory_Types::category_tax( $type ), $id ) ) {
				continue;
			}
			if ( get_post_thumbnail_id( $id ) ) {
				$pool[] = (int) $id;
			}
		}
		return $cache[ $key ] = $pool;
	}

	/**
	 * How the schedule cuts time into slots: slot = floor( ( now + tz − shift ) / len ), counted on
	 * the site's own clock (tz = its current UTC offset). "shift" lines daily and weekly changes
	 * up with the chosen time and day.
	 *
	 * @return array{len:int, shift:int, tz:int}
	 */
	public static function featured_timing( array $s, $now = null ) {
		$now      = null === $now ? time() : (int) $now;
		$tz       = (int) wp_timezone()->getOffset( new DateTimeImmutable( '@' . $now ) );
		$lengths  = array( '5m' => 300, '10m' => 600, '15m' => 900, '30m' => 1800, '1h' => 3600, '2h' => 7200, '3h' => 10800, '6h' => 21600, '12h' => 43200, 'daily' => DAY_IN_SECONDS, 'weekly' => WEEK_IN_SECONDS );
		$len      = $lengths[ $s['reshuffle'] ] ?? HOUR_IN_SECONDS;
		$shift    = 0;
		if ( in_array( $s['reshuffle'], array( 'daily', 'weekly' ), true ) ) {
			list( $hour, $minute ) = array_map( 'intval', explode( ':', $s['reshuffle_time'] ?: '00:00' ) );
			$shift = $hour * HOUR_IN_SECONDS + $minute * MINUTE_IN_SECONDS;
			if ( 'weekly' === $s['reshuffle'] ) {
				// Day 0 of the Unix clock (1 January 1970) was a Thursday.
				$from_thursday = array( 'thu' => 0, 'fri' => 1, 'sat' => 2, 'sun' => 3, 'mon' => 4, 'tue' => 5, 'wed' => 6 );
				$shift        += ( $from_thursday[ $s['reshuffle_day'] ] ?? 4 ) * DAY_IN_SECONDS;
			}
		}
		return array( 'len' => $len, 'shift' => $shift, 'tz' => $tz );
	}

	public static function featured_slot( array $s, $now = null ) {
		$now = null === $now ? time() : (int) $now;
		$t   = self::featured_timing( $s, $now );
		return (int) floor( ( $now + $t['tz'] - $t['shift'] ) / $t['len'] );
	}

	/**
	 * Which listing a slot shows. Each cycle of N slots is one shuffled pass through the pool; the
	 * shuffle depends only on the cycle number and the block's pool settings, so it's the same for
	 * every visitor and every server. A cycle never opens with the listing that closed the one
	 * before. Two listings simply alternate.
	 *
	 * @return array{id:int, slot:int}|null
	 */
	public static function featured_pick( array $s, $now = null ) {
		$pool = self::featured_pool( $s );
		$slot = self::featured_slot( $s, $now );
		$n    = count( $pool );
		if ( ! $n ) {
			return null;
		}
		$salt = md5( $s['post_types'] . '|' . $s['categories'] . '|' . $s['badges'] . '|' . $s['reshuffle'] );
		if ( 1 === $n ) {
			return array( 'id' => $pool[0], 'slot' => $slot );
		}
		if ( 2 === $n ) {
			return array( 'id' => $pool[ ( $slot + ( hexdec( substr( $salt, 0, 4 ) ) % 2 ) ) % 2 ], 'slot' => $slot );
		}
		$cycle = intdiv( $slot, $n ) - ( $slot < 0 && 0 !== $slot % $n ? 1 : 0 );
		$pos   = $slot - $cycle * $n;
		$order = self::featured_order( $pool, $salt, $cycle );
		$prev  = self::featured_order( $pool, $salt, $cycle - 1 );
		if ( $order[0] === $prev[ $n - 1 ] ) {
			// Don't show the same listing twice in a row across the cycle boundary.
			list( $order[0], $order[1] ) = array( $order[1], $order[0] );
		}
		return array( 'id' => $order[ $pos ], 'slot' => $slot );
	}

	/** A repeatable shuffle (Fisher–Yates driven by a hash, so it's identical on any PHP version). */
	protected static function featured_order( array $pool, $salt, $cycle ) {
		for ( $i = count( $pool ) - 1; $i > 0; $i-- ) {
			$j          = hexdec( substr( md5( $salt . ':' . $cycle . ':' . $i ), 0, 7 ) ) % ( $i + 1 );
			$tmp        = $pool[ $i ];
			$pool[ $i ] = $pool[ $j ];
			$pool[ $j ] = $tmp;
		}
		return $pool;
	}
}

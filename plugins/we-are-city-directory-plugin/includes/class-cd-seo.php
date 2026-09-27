<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Structured data and SEO templates (Phase 48), modelled on GeoDirectory's schema output and its
 * %%variable%% title/description templates.
 *
 * - **Structured data:** a schema.org JSON-LD block on every listing page — LocalBusiness (or a
 *   more specific type chosen per type or per category) for most types, Event for event types —
 *   with name, description, photos, address, coordinates, phone, website and social profiles,
 *   opening hours and price range. Ratings are included only while reviews are on. A private
 *   address gives only the town and state: no street, no coordinates.
 * - **Title and description templates:** per type, for its listing pages, its archive and its
 *   category pages. Blank leaves things to WordPress or to the site's SEO plugin. When Yoast or
 *   Rank Math is active, the templates go through their own title/description filters instead
 *   of being printed separately, so there's never a second description tag.
 */
class CD_SEO {

	const OPTION    = 'cd_seo';
	const PAGE_SLUG = 'cd-seo';

	/** @return array<string, string> Schema types offered, value => label. */
	public static function schema_types() {
		return array(
			'LocalBusiness'        => __( 'Local business (general)', 'city-directory' ),
			'Restaurant'           => __( 'Restaurant', 'city-directory' ),
			'CafeOrCoffeeShop'     => __( 'Café or coffee shop', 'city-directory' ),
			'BarOrPub'             => __( 'Bar or pub', 'city-directory' ),
			'Bakery'               => __( 'Bakery', 'city-directory' ),
			'Store'                => __( 'Store', 'city-directory' ),
			'AutomotiveBusiness'   => __( 'Automotive business', 'city-directory' ),
			'HealthAndBeautyBusiness' => __( 'Health and beauty', 'city-directory' ),
			'MedicalBusiness'      => __( 'Medical business', 'city-directory' ),
			'ProfessionalService'  => __( 'Professional service', 'city-directory' ),
			'HomeAndConstructionBusiness' => __( 'Home and construction', 'city-directory' ),
			'LodgingBusiness'      => __( 'Lodging', 'city-directory' ),
			'EntertainmentBusiness' => __( 'Entertainment', 'city-directory' ),
			'SportsActivityLocation' => __( 'Sports or fitness', 'city-directory' ),
			'FinancialService'     => __( 'Financial service', 'city-directory' ),
			'RealEstateAgent'      => __( 'Real estate agent', 'city-directory' ),
			'Organization'         => __( 'Organization / non-profit', 'city-directory' ),
			'Place'                => __( 'Place', 'city-directory' ),
			'Event'                => __( 'Event', 'city-directory' ),
		);
	}

	public static function init() {
		add_action( 'wp_head', array( __CLASS__, 'output_schema' ), 20 );
		add_action( 'wp_head', array( __CLASS__, 'output_meta_description' ), 1 );
		add_filter( 'pre_get_document_title', array( __CLASS__, 'filter_document_title' ), 20 );
		add_filter( 'wpseo_title', array( __CLASS__, 'filter_plugin_title' ), 20 );
		add_filter( 'wpseo_metadesc', array( __CLASS__, 'filter_plugin_description' ), 20 );
		add_filter( 'rank_math/frontend/title', array( __CLASS__, 'filter_plugin_title' ), 20 );
		add_filter( 'rank_math/frontend/description', array( __CLASS__, 'filter_plugin_description' ), 20 );
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ), 21 );
		add_action( 'admin_post_cd_save_seo', array( __CLASS__, 'handle_save' ) );
		add_action( 'init', array( __CLASS__, 'hook_category_fields' ), 21 );
	}

	/* ------------------------------------------------------------------ *
	 * Settings
	 * ------------------------------------------------------------------ */

	public static function defaults( $post_type ) {
		$is_event = CD_Events::type_supports_events( $post_type );
		return array(
			'schema'        => '1',
			'schema_type'   => $is_event ? 'Event' : 'LocalBusiness',
			'single_title'  => '',
			'single_desc'   => '',
			'archive_title' => '',
			'archive_desc'  => '',
			'term_title'    => '',
			'term_desc'     => '',
		);
	}

	public static function settings( $post_type ) {
		$all = get_option( self::OPTION, array() );
		$own = is_array( $all ) && isset( $all[ $post_type ] ) && is_array( $all[ $post_type ] ) ? $all[ $post_type ] : array();
		return array_merge( self::defaults( $post_type ), $own );
	}

	/** Variables usable in the templates, name => description. */
	public static function variables() {
		return array(
			'%%title%%'       => __( "The listing's name (listing pages)", 'city-directory' ),
			'%%excerpt%%'     => __( "The listing's short description (listing pages)", 'city-directory' ),
			'%%category%%'    => __( "The category's name (category pages), or the listing's first category", 'city-directory' ),
			'%%in_category%%' => __( '"in {category}", or nothing when there is none', 'city-directory' ),
			'%%city%%'        => __( "The listing's city, or the site's primary city elsewhere", 'city-directory' ),
			'%%pt_single%%'   => __( "The type's singular name, e.g. Business", 'city-directory' ),
			'%%pt_plural%%'   => __( "The type's plural name, e.g. Businesses", 'city-directory' ),
			'%%sitename%%'    => __( 'The site title', 'city-directory' ),
			'%%sitedesc%%'    => __( 'The site tagline', 'city-directory' ),
			'%%sep%%'         => __( 'A separator (–)', 'city-directory' ),
			'%%page%%'        => __( '"Page 2 of 5" on later pages, otherwise nothing', 'city-directory' ),
			'%%count%%'       => __( 'How many listings the category or archive holds', 'city-directory' ),
		);
	}

	public static function type_page_slug( $post_type ) {
		return self::PAGE_SLUG . '-' . $post_type;
	}

	public static function add_menu() {
		foreach ( CD_Directory_Types::all( true ) as $type ) {
			$post_type = $type['post_type'];
			add_submenu_page(
				'edit.php?post_type=' . $post_type,
				/* translators: %s: type plural name */
				sprintf( __( '%s SEO', 'city-directory' ), $type['name_plural'] ),
				__( 'SEO', 'city-directory' ),
				'manage_options',
				self::type_page_slug( $post_type ),
				static function () use ( $post_type ) {
					self::render_page( $post_type );
				}
			);
		}
	}

	public static function render_page( $post_type ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to change SEO settings.', 'city-directory' ), '', array( 'response' => 403 ) );
		}
		$type     = CD_Directory_Types::get( $post_type );
		$settings = self::settings( $post_type );
		include CD_PLUGIN_DIR . 'templates/admin/seo.php';
	}

	public static function handle_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to change SEO settings.', 'city-directory' ), '', array( 'response' => 403 ) );
		}
		$post_type = sanitize_key( $_POST['post_type'] ?? '' );
		if ( ! CD_Directory_Types::is_registered( $post_type ) ) {
			wp_die( esc_html__( 'Unknown custom post type.', 'city-directory' ), '', array( 'response' => 404 ) );
		}
		check_admin_referer( 'cd_save_seo_' . $post_type );
		$raw  = (array) wp_unslash( $_POST['cd_seo'] ?? array() );
		$clean = array(
			'schema'      => empty( $raw['schema'] ) ? '0' : '1',
			'schema_type' => array_key_exists( $raw['schema_type'] ?? '', self::schema_types() ) ? $raw['schema_type'] : self::defaults( $post_type )['schema_type'],
		);
		foreach ( array( 'single_title', 'single_desc', 'archive_title', 'archive_desc', 'term_title', 'term_desc' ) as $key ) {
			$clean[ $key ] = sanitize_text_field( $raw[ $key ] ?? '' );
		}
		$all               = get_option( self::OPTION, array() );
		$all               = is_array( $all ) ? $all : array();
		$all[ $post_type ] = $clean;
		update_option( self::OPTION, $all, false );
		wp_safe_redirect( add_query_arg( array( 'post_type' => $post_type, 'page' => self::type_page_slug( $post_type ), 'saved' => 1 ), admin_url( 'edit.php' ) ) );
		exit;
	}

	/** A schema type override on each category's edit screen. */
	public static function hook_category_fields() {
		foreach ( CD_Directory_Types::all( true ) as $type ) {
			$taxonomy = CD_Directory_Types::category_tax( $type['post_type'] );
			add_action( $taxonomy . '_edit_form_fields', array( __CLASS__, 'render_category_field' ) );
			add_action( 'edited_' . $taxonomy, array( __CLASS__, 'save_category_field' ) );
		}
	}

	public static function render_category_field( $term ) {
		$value = (string) get_term_meta( $term->term_id, 'cd_schema_type', true );
		?>
		<tr class="form-field">
			<th scope="row"><label for="cd_schema_type"><?php esc_html_e( 'Schema type', 'city-directory' ); ?></label></th>
			<td>
				<select id="cd_schema_type" name="cd_schema_type">
					<option value=""><?php esc_html_e( "— The type's default —", 'city-directory' ); ?></option>
					<?php foreach ( self::schema_types() as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $value, $key ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="description"><?php esc_html_e( 'What Google is told a listing in this category is, e.g. Restaurant for a Food category. A listing uses its first category that has one.', 'city-directory' ); ?></p>
				<?php wp_nonce_field( 'cd_category_schema', 'cd_category_schema_nonce' ); ?>
			</td>
		</tr>
		<?php
	}

	public static function save_category_field( $term_id ) {
		if ( ! isset( $_POST['cd_category_schema_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['cd_category_schema_nonce'] ), 'cd_category_schema' ) || ! current_user_can( 'manage_categories' ) ) {
			return;
		}
		$value = sanitize_text_field( wp_unslash( $_POST['cd_schema_type'] ?? '' ) );
		if ( $value && array_key_exists( $value, self::schema_types() ) ) {
			update_term_meta( $term_id, 'cd_schema_type', $value );
		} else {
			delete_term_meta( $term_id, 'cd_schema_type' );
		}
	}

	/* ------------------------------------------------------------------ *
	 * Structured data
	 * ------------------------------------------------------------------ */

	protected static function current_listing() {
		$post = get_queried_object();
		return $post instanceof WP_Post && CD_Directory_Types::is_registered( $post->post_type ) ? $post : null;
	}

	public static function output_schema() {
		// A custom single page (CD_Custom_Pages) swaps the queried object, but saves the real listing.
		$post = class_exists( 'CD_Dynamic_Tags' ) && is_singular() ? CD_Dynamic_Tags::current_listing() : null;
		$post = $post ?: ( is_singular() ? self::current_listing() : null );
		if ( ! $post || 'publish' !== $post->post_status ) {
			return;
		}
		$data = self::listing_schema( $post );
		if ( $data ) {
			echo "<script type=\"application/ld+json\" class=\"cd-schema\">\n" . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT ) . "\n</script>\n";
		}
	}

	/** The schema type for a listing: its first category's override, else its type's setting. */
	public static function schema_type_for( WP_Post $post ) {
		$terms = get_the_terms( $post->ID, CD_Directory_Types::category_tax( $post->post_type ) );
		if ( $terms && ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$override = (string) get_term_meta( $term->term_id, 'cd_schema_type', true );
				if ( $override && array_key_exists( $override, self::schema_types() ) ) {
					return $override;
				}
			}
		}
		return self::settings( $post->post_type )['schema_type'];
	}

	/** @return array|null The JSON-LD for one listing, or null when switched off for its type. */
	public static function listing_schema( WP_Post $post ) {
		$settings = self::settings( $post->post_type );
		if ( '1' !== (string) $settings['schema'] ) {
			return null;
		}
		$details = CD_DB::get_details( $post->ID, $post->post_type );
		$type    = self::schema_type_for( $post );
		$private = CD_DB::is_private_address( $details );

		$data = array(
			'@context' => 'https://schema.org',
			'@type'    => $type,
			'@id'      => get_permalink( $post ) . '#listing',
			'name'     => wp_strip_all_tags( get_the_title( $post ) ),
			'url'      => get_permalink( $post ),
		);
		$description = $post->post_excerpt ?: wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 50 );
		if ( $description ) {
			$data['description'] = $description;
		}

		$images = array();
		if ( has_post_thumbnail( $post ) ) {
			$images[] = get_the_post_thumbnail_url( $post, 'large' );
		}
		foreach ( array_slice( CD_Gallery::display_ids( $post->ID ), 0, 4 ) as $attachment_id ) {
			$images[] = wp_get_attachment_image_url( $attachment_id, 'large' );
		}
		if ( $images = array_values( array_filter( $images ) ) ) {
			$data['image'] = $images;
		}

		$address = array_filter(
			array(
				'@type'           => 'PostalAddress',
				'streetAddress'   => $private ? '' : trim( ( $details['address_line1'] ?? '' ) . ' ' . ( $details['address_line2'] ?? '' ) ),
				'addressLocality' => $details['city'] ?? '',
				'addressRegion'   => $details['region'] ?? '',
				'postalCode'      => $private ? '' : ( $details['postal_code'] ?? '' ),
				'addressCountry'  => $details['country'] ?? '',
			)
		);
		$has_address = count( $address ) > 1;

		if ( 'Event' === $type ) {
			if ( empty( $details['event_start'] ) ) {
				return null; // Google requires a start date for an Event.
			}
			$data['startDate']           = self::iso_date( $details['event_start'] );
			if ( ! empty( $details['event_end'] ) ) {
				$data['endDate'] = self::iso_date( $details['event_end'] );
			}
			$data['eventStatus']         = 'https://schema.org/EventScheduled';
			$data['eventAttendanceMode'] = 'https://schema.org/OfflineEventAttendanceMode';
			$location                    = array( '@type' => 'Place', 'name' => $has_address && ! $private ? ( $details['address_line1'] ?? $data['name'] ) : ( $details['city'] ?? $data['name'] ) );
			if ( $has_address ) {
				$location['address'] = $address;
			}
			$data['location'] = $location;
		} else {
			if ( $has_address ) {
				$data['address'] = $address;
			}
			if ( ! $private && isset( $details['lat'], $details['lng'] ) && null !== $details['lat'] && '' !== $details['lat'] ) {
				$data['geo'] = array(
					'@type'     => 'GeoCoordinates',
					'latitude'  => (float) $details['lat'],
					'longitude' => (float) $details['lng'],
				);
			}
			if ( ! empty( $details['phone'] ) ) {
				$data['telephone'] = $details['phone'];
			}
			if ( ! empty( $details['email'] ) && is_email( $details['email'] ) ) {
				$data['email'] = $details['email'];
			}
			if ( ! empty( $details['price_range'] ) ) {
				$data['priceRange'] = str_repeat( '$', max( 1, min( 4, (int) $details['price_range'] ) ) );
			}
			$hours = self::opening_hours( $details, $post->post_type );
			if ( $hours ) {
				$data['openingHoursSpecification'] = $hours;
			}
		}

		$same_as = array();
		foreach ( array( 'website', 'facebook', 'x', 'instagram', 'tiktok' ) as $key ) {
			// A format check only: wp_http_validate_url() also resolves the host, which is slow
			// on every page view and fails for any host this server can't look up.
			if ( ! empty( $details[ $key ] ) && filter_var( $details[ $key ], FILTER_VALIDATE_URL ) && preg_match( '#^https?://#i', $details[ $key ] ) ) {
				$same_as[] = esc_url_raw( $details[ $key ] );
			}
		}
		if ( $same_as ) {
			$data['sameAs'] = $same_as;
		}
		$logo = ! empty( $details['company_logo'] ) ? wp_get_attachment_image_url( (int) $details['company_logo'], 'medium' ) : '';
		if ( $logo && 'Event' !== $type ) {
			$data['logo'] = $logo;
		}

		if ( CD_Reviews::ratings_on( $post->post_type ) && ! empty( $details['rating_count'] ) && null !== ( $details['rating_avg'] ?? null ) && 'Event' !== $type ) {
			$data['aggregateRating'] = array(
				'@type'       => 'AggregateRating',
				'ratingValue' => round( (float) $details['rating_avg'], 1 ),
				'reviewCount' => (int) $details['rating_count'],
				'bestRating'  => 5,
				'worstRating' => 1,
			);
		}

		/** Lets a site adjust a listing's structured data. */
		return apply_filters( 'cd_listing_schema', $data, $post, $details );
	}

	protected static function iso_date( $mysql ) {
		$date = date_create_immutable( $mysql, wp_timezone() );
		return $date ? $date->format( 'c' ) : $mysql;
	}

	/** Weekly Hours as openingHoursSpecification, for the days CD_Hours can read. */
	protected static function opening_hours( array $details, $post_type ) {
		if ( CD_Hours::is_temporarily_closed( $details ) ) {
			return array();
		}
		$key = CD_Hours::hours_field_key( $post_type );
		if ( ! $key || empty( $details[ $key ] ) ) {
			return array();
		}
		$week = json_decode( (string) $details[ $key ], true );
		if ( ! is_array( $week ) ) {
			return array();
		}
		$names = array( 'mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday', 'thu' => 'Thursday', 'fri' => 'Friday', 'sat' => 'Saturday', 'sun' => 'Sunday' );
		$out   = array();
		foreach ( $names as $day => $name ) {
			$ranges = CD_Hours::parse_day( $week[ $day ] ?? '' );
			if ( ! is_array( $ranges ) ) {
				continue;
			}
			foreach ( $ranges as $range ) {
				$out[] = array(
					'@type'     => 'OpeningHoursSpecification',
					'dayOfWeek' => 'https://schema.org/' . $name,
					'opens'     => sprintf( '%02d:%02d', intdiv( $range[0], 60 ), $range[0] % 60 ),
					'closes'    => $range[1] >= 1440 && 0 === $range[0] && 1440 === $range[1] ? '23:59' : sprintf( '%02d:%02d', intdiv( $range[1] % 1440, 60 ), $range[1] % 60 ),
				);
			}
		}
		return $out;
	}

	/* ------------------------------------------------------------------ *
	 * Titles and descriptions
	 * ------------------------------------------------------------------ */

	/**
	 * What kind of directory page this is and its templates.
	 *
	 * @return array{kind:string, post_type:string, post:?WP_Post, term:?WP_Term}|null
	 */
	protected static function context() {
		if ( is_singular() ) {
			$post = class_exists( 'CD_Dynamic_Tags' ) ? CD_Dynamic_Tags::current_listing() : null;
			$post = $post ?: self::current_listing();
			return $post ? array( 'kind' => 'single', 'post_type' => $post->post_type, 'post' => $post, 'term' => null ) : null;
		}
		$archive = class_exists( 'CD_Custom_Pages' ) ? CD_Custom_Pages::$archive_context : null;
		if ( $archive ) {
			$term = null;
			if ( $archive['category'] ) {
				$term = get_term_by( 'slug', $archive['category'], CD_Directory_Types::category_tax( $archive['post_type'] ) ) ?: null;
			} elseif ( $archive['tag'] ) {
				$term = get_term_by( 'slug', $archive['tag'], CD_Directory_Types::tag_tax( $archive['post_type'] ) ) ?: null;
			}
			return array( 'kind' => $term ? 'term' : 'archive', 'post_type' => $archive['post_type'], 'post' => null, 'term' => $term );
		}
		foreach ( CD_Directory_Types::all( true ) as $type ) {
			$post_type = $type['post_type'];
			if ( is_post_type_archive( $post_type ) ) {
				return array( 'kind' => 'archive', 'post_type' => $post_type, 'post' => null, 'term' => null );
			}
			if ( is_tax( CD_Directory_Types::category_tax( $post_type ) ) || is_tax( CD_Directory_Types::tag_tax( $post_type ) ) ) {
				return array( 'kind' => 'term', 'post_type' => $post_type, 'post' => null, 'term' => get_queried_object() );
			}
		}
		return null;
	}

	protected static function template( $what ) {
		$context = self::context();
		if ( ! $context ) {
			return '';
		}
		$settings = self::settings( $context['post_type'] );
		$template = (string) ( $settings[ $context['kind'] . '_' . $what ] ?? '' );
		return '' === trim( $template ) ? '' : self::fill( $template, $context );
	}

	/** Replaces the %%variables%% in a template for a page. */
	public static function fill( $template, array $context ) {
		$type     = CD_Directory_Types::get( $context['post_type'] );
		$post     = $context['post'];
		$term     = $context['term'];
		$category = $term ? $term->name : '';
		$city     = CD_Locations::primary_city();
		$excerpt  = '';
		if ( $post ) {
			$terms    = get_the_terms( $post->ID, CD_Directory_Types::category_tax( $post->post_type ) );
			$category = $terms && ! is_wp_error( $terms ) ? $terms[0]->name : '';
			$details  = CD_DB::get_details( $post->ID, $post->post_type );
			$city     = ! empty( $details['city'] ) ? $details['city'] : $city;
			$excerpt  = $post->post_excerpt ?: wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 25, '…' );
		}
		$paged = max( 1, (int) get_query_var( 'paged' ) );
		$pages = (int) ( $GLOBALS['wp_query']->max_num_pages ?? 1 );
		$count = $term ? (int) $term->count : ( $type ? (int) ( wp_count_posts( $context['post_type'] )->publish ?? 0 ) : 0 );

		$values = array(
			'%%title%%'       => $post ? wp_strip_all_tags( get_the_title( $post ) ) : '',
			'%%excerpt%%'     => $excerpt,
			'%%category%%'    => $category,
			/* translators: %s: category name */
			'%%in_category%%' => $category ? sprintf( __( 'in %s', 'city-directory' ), $category ) : '',
			'%%city%%'        => $city,
			'%%pt_single%%'   => $type['name'] ?? '',
			'%%pt_plural%%'   => $type['name_plural'] ?? '',
			'%%sitename%%'    => get_bloginfo( 'name' ),
			'%%sitedesc%%'    => get_bloginfo( 'description' ),
			'%%sep%%'         => '–',
			/* translators: 1: current page, 2: total pages */
			'%%page%%'        => $paged > 1 ? sprintf( __( 'Page %1$d of %2$d', 'city-directory' ), $paged, max( $paged, $pages ) ) : '',
			'%%count%%'       => number_format_i18n( $count ),
		);
		$text = strtr( $template, $values );
		// Tidy what empty variables leave behind: doubled spaces and separators, loose ends.
		$text = preg_replace( '/\s+/', ' ', $text );
		$text = preg_replace( '/(\s*–\s*){2,}/', ' – ', $text );
		return trim( $text, " –|-," );
	}

	protected static function has_seo_plugin() {
		return defined( 'WPSEO_VERSION' ) || class_exists( 'RankMath' ) || defined( 'RANK_MATH_VERSION' );
	}

	public static function filter_document_title( $title ) {
		if ( self::has_seo_plugin() ) {
			return $title;
		}
		$ours = self::template( 'title' );
		return '' !== $ours ? $ours : $title;
	}

	public static function filter_plugin_title( $title ) {
		$ours = self::template( 'title' );
		return '' !== $ours ? $ours : $title;
	}

	public static function filter_plugin_description( $description ) {
		$ours = self::template( 'desc' );
		return '' !== $ours ? $ours : $description;
	}

	public static function output_meta_description() {
		if ( self::has_seo_plugin() ) {
			return;
		}
		$description = self::template( 'desc' );
		if ( '' !== $description ) {
			echo '<meta name="description" content="' . esc_attr( wp_html_excerpt( $description, 300, '…' ) ) . '" />' . "\n";
		}
	}
}

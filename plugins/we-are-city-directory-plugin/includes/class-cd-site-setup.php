<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings, categories and badges export/import (Phase 51), for setting up the next city's site
 * like the last one (one deployment per city, see CLAUDE.md). Listings themselves go through
 * the CSV import/export on the same screen.
 *
 * The file is JSON, and what it may carry is an allow-list, both ways: a setting not listed in
 * SETTINGS or PER_TYPE_SETTINGS is never written out and never read back in, so a hand-edited
 * file can't set anything else. Deliberately never included:
 * - keys and secrets: Google Maps, Stripe, reCAPTCHA, Facebook, Anthropic, the update token;
 * - what belongs to one city: the service area, the brand color and email logo, the admin email
 *   address, the terms page, the Stripe test/live mode, and images (a default image or category
 *   image is an attachment on the old site).
 *
 * Badges travel by slug (and the built-in Featured, New and Claimed by role), and sort options
 * that sort by a badge are rewritten to the badge's slug on export and back to this site's own
 * badge on import. Categories and tags are matched by slug: missing ones are created, existing
 * ones get the file's name, description, parent, icon, color and schema type. Types this site
 * doesn't have are skipped.
 */
class CD_Site_Setup {

	const FORMAT  = 'city-directory-setup';
	const VERSION = 1;

	/** Site-wide settings that are safe to copy between cities. */
	const SETTINGS = array(
		'cd_default_search_radius_km',
		'cd_results_per_page',
		'cd_require_moderation',
		'cd_claims_require_admin_review',
		'cd_contact_enabled',
		'cd_notify_admin',
		'cd_notify_owners',
		'cd_max_image_mb',
		'cd_cluster_color_small',
		'cd_cluster_color_medium',
		'cd_cluster_color_large',
		'cd_cluster_radius',
		'cd_recaptcha_threshold',
		'cd_use_ai_descriptions',
		'cd_anthropic_model',
	);

	/** Options keyed by post type, merged type by type on import. */
	const PER_TYPE_SETTINGS = array( 'cd_reviews_types', 'cd_sorting', 'cd_archive_display', 'cd_listing_page', 'cd_seo' );

	public static function init() {
		add_action( 'admin_post_cd_export_setup', array( __CLASS__, 'handle_export' ) );
		add_action( 'admin_post_cd_import_setup', array( __CLASS__, 'handle_import' ) );
	}

	/** Every site-wide setting key the file may carry: SETTINGS plus the declared extra settings. */
	public static function setting_keys() {
		return array_values( array_unique( array_merge( self::SETTINGS, array_keys( CD_Admin_Settings::extra_fields() ) ) ) );
	}

	/* ------------------------------------------------------------------ *
	 * Export
	 * ------------------------------------------------------------------ */

	public static function build_export( array $sections ) {
		$data = array(
			'format'         => self::FORMAT,
			'version'        => self::VERSION,
			'plugin_version' => CD_VERSION,
			'exported_at'    => gmdate( 'c' ),
			'from'           => home_url( '/' ),
		);
		if ( in_array( 'settings', $sections, true ) ) {
			$data['settings'] = self::export_settings();
		}
		if ( in_array( 'badges', $sections, true ) ) {
			$data['badges'] = self::export_badges();
		}
		if ( in_array( 'terms', $sections, true ) ) {
			$data['terms'] = self::export_terms();
		}
		return $data;
	}

	protected static function export_settings() {
		$out = array( 'site' => array(), 'types' => array() );
		$extra = CD_Admin_Settings::extra_fields();
		foreach ( self::setting_keys() as $key ) {
			// No default argument, so a setting never saved exports its registered default.
			$value = isset( $extra[ $key ] ) ? CD_Admin_Settings::get( $key ) : get_option( $key );
			if ( false !== $value && null !== $value && is_scalar( $value ) ) {
				$out['site'][ $key ] = $value;
			}
		}
		foreach ( self::PER_TYPE_SETTINGS as $key ) {
			$value = get_option( $key, array() );
			if ( ! is_array( $value ) || ! $value ) {
				continue;
			}
			if ( 'cd_sorting' === $key ) {
				$value = self::map_sort_badges( $value, 'export' );
			} elseif ( 'cd_listing_page' === $key ) {
				foreach ( $value as $post_type => $settings ) {
					unset( $value[ $post_type ]['default_image_id'] ); // An attachment on this site.
				}
			}
			$out['types'][ $key ] = $value;
		}
		// Email wording and format, without the logo (branding).
		$emails = CD_Emails::settings();
		unset( $emails['logo'] );
		$out['emails'] = $emails;
		return $out;
	}

	/** Which built-in role a badge plays here, if any. */
	protected static function builtin_role( $term_id ) {
		$roles = array(
			'featured' => CD_Badges::FEATURED_OPTION,
			'new'      => CD_Badges::NEW_OPTION,
			'claimed'  => CD_Badges::CLAIMED_OPTION,
		);
		foreach ( $roles as $role => $option ) {
			if ( (int) $term_id === (int) get_option( $option, 0 ) ) {
				return $role;
			}
		}
		return '';
	}

	protected static function local_builtin_id( $role ) {
		$options = array( 'featured' => CD_Badges::FEATURED_OPTION, 'new' => CD_Badges::NEW_OPTION, 'claimed' => CD_Badges::CLAIMED_OPTION );
		return isset( $options[ $role ] ) ? (int) get_option( $options[ $role ], 0 ) : 0;
	}

	protected static function export_badges() {
		$out   = array();
		$terms = get_terms( array( 'taxonomy' => CD_Badges::TAXONOMY, 'hide_empty' => false ) );
		foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
			$out[] = array(
				'slug'        => $term->slug,
				'name'        => $term->name,
				'description' => $term->description,
				'builtin'     => self::builtin_role( $term->term_id ),
				'style'       => CD_Badge_Display::style( $term->term_id ),
				'sources'     => CD_Badges::sources( $term->term_id ),
				'rule'        => CD_Badges::rule( $term->term_id ),
			);
		}
		return $out;
	}

	/** A badge's portable name: its built-in role, else its slug. */
	protected static function badge_ref( $term_id ) {
		$role = self::builtin_role( $term_id );
		if ( $role ) {
			return 'builtin:' . $role;
		}
		$term = get_term( (int) $term_id, CD_Badges::TAXONOMY );
		return $term && ! is_wp_error( $term ) ? 'slug:' . $term->slug : '';
	}

	protected static function badge_id_from_ref( $ref ) {
		if ( 0 === strpos( $ref, 'builtin:' ) ) {
			return self::local_builtin_id( substr( $ref, 8 ) );
		}
		if ( 0 === strpos( $ref, 'slug:' ) ) {
			$term = get_term_by( 'slug', substr( $ref, 5 ), CD_Badges::TAXONOMY );
			return $term ? (int) $term->term_id : 0;
		}
		return 0;
	}

	/**
	 * Sort keys that name a badge by this site's term ID ("badge:12") become "badge-ref:slug:…"
	 * on export, and back to this site's own ID on import; a key for a badge that doesn't exist
	 * here is dropped.
	 */
	protected static function map_sort_badges( array $all, $direction ) {
		foreach ( $all as $post_type => $config ) {
			if ( empty( $config['options'] ) || ! is_array( $config['options'] ) ) {
				continue;
			}
			foreach ( $config['options'] as $o => $option ) {
				$keys = array();
				foreach ( (array) ( $option['keys'] ?? array() ) as $key ) {
					$source = (string) ( $key['source'] ?? '' );
					if ( 'export' === $direction && 0 === strpos( $source, 'badge:' ) ) {
						$ref = self::badge_ref( (int) substr( $source, 6 ) );
						if ( '' === $ref ) {
							continue;
						}
						$key['source'] = 'badge-ref:' . $ref;
					} elseif ( 'import' === $direction && 0 === strpos( $source, 'badge-ref:' ) ) {
						$id = self::badge_id_from_ref( substr( $source, 10 ) );
						if ( ! $id ) {
							continue;
						}
						$key['source'] = 'badge:' . $id;
					} elseif ( 'import' === $direction && 0 === strpos( $source, 'badge:' ) ) {
						continue; // A raw ID from another site means nothing here.
					}
					$keys[] = $key;
				}
				$all[ $post_type ]['options'][ $o ]['keys'] = $keys;
			}
		}
		return $all;
	}

	protected static function export_terms() {
		$out = array();
		foreach ( CD_Directory_Types::all( false ) as $type ) {
			$post_type = $type['post_type'];
			foreach ( array( 'categories' => CD_Directory_Types::category_tax( $post_type ), 'tags' => CD_Directory_Types::tag_tax( $post_type ) ) as $group => $taxonomy ) {
				$terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false, 'orderby' => 'id' ) );
				if ( is_wp_error( $terms ) || ! $terms ) {
					continue;
				}
				$by_id = array();
				foreach ( $terms as $term ) {
					$by_id[ $term->term_id ] = $term;
				}
				foreach ( self::parents_first( $terms ) as $term ) {
					$row = array(
						'slug'        => $term->slug,
						'name'        => $term->name,
						'description' => $term->description,
						'parent'      => $term->parent && isset( $by_id[ $term->parent ] ) ? $by_id[ $term->parent ]->slug : '',
					);
					if ( 'categories' === $group ) {
						$row['icon']        = (string) get_term_meta( $term->term_id, CD_Category_Meta::ICON, true );
						$row['color']       = (string) get_term_meta( $term->term_id, CD_Category_Meta::COLOR, true );
						$row['schema_type'] = (string) get_term_meta( $term->term_id, 'cd_schema_type', true );
					}
					$out[ $post_type ][ $group ][] = $row;
				}
			}
		}
		return $out;
	}

	/** @param WP_Term[] $terms @return WP_Term[] Each parent before its children. */
	protected static function parents_first( array $terms ) {
		$sorted = array();
		$placed = array();
		$left   = $terms;
		while ( $left ) {
			$progress = false;
			foreach ( $left as $i => $term ) {
				if ( ! $term->parent || isset( $placed[ $term->parent ] ) || ! in_array( $term->parent, wp_list_pluck( $terms, 'term_id' ), true ) ) {
					$sorted[]                  = $term;
					$placed[ $term->term_id ] = true;
					unset( $left[ $i ] );
					$progress = true;
				}
			}
			if ( ! $progress ) {
				$sorted = array_merge( $sorted, $left ); // A loop in the data: keep the rest as they are.
				break;
			}
		}
		return $sorted;
	}

	public static function handle_export() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to export settings.', 'city-directory' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'cd_export_setup' );
		$sections = array_values( array_intersect( array( 'settings', 'badges', 'terms' ), array_map( 'sanitize_key', (array) ( $_POST['sections'] ?? array() ) ) ) );
		if ( ! $sections ) {
			wp_die( esc_html__( 'Choose at least one thing to export.', 'city-directory' ), '', array( 'response' => 400, 'back_link' => true ) );
		}
		$json = wp_json_encode( self::build_export( $sections ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="city-directory-setup-' . gmdate( 'Y-m-d' ) . '.json"' );
		echo $json; // phpcs:ignore WordPress.Security.EscapeOutput -- a JSON download.
		exit;
	}

	/* ------------------------------------------------------------------ *
	 * Import
	 * ------------------------------------------------------------------ */

	/**
	 * Applies an export to this site. Returns counts for the notice.
	 *
	 * @return array{settings:int, badges:int, terms:int, skipped_types:string[]}|WP_Error
	 */
	public static function apply( array $data, array $sections ) {
		if ( self::FORMAT !== ( $data['format'] ?? '' ) ) {
			return new WP_Error( 'cd_setup_format', __( "That file isn't a City Directory settings export.", 'city-directory' ) );
		}
		$result = array( 'settings' => 0, 'badges' => 0, 'terms' => 0, 'skipped_types' => array() );

		// Badges first, so sort options that name a badge can find it.
		if ( in_array( 'badges', $sections, true ) && ! empty( $data['badges'] ) && is_array( $data['badges'] ) ) {
			$result['badges'] = self::import_badges( $data['badges'] );
		}
		if ( in_array( 'settings', $sections, true ) && ! empty( $data['settings'] ) && is_array( $data['settings'] ) ) {
			$result['settings'] = self::import_settings( $data['settings'] );
		}
		if ( in_array( 'terms', $sections, true ) && ! empty( $data['terms'] ) && is_array( $data['terms'] ) ) {
			foreach ( $data['terms'] as $post_type => $groups ) {
				if ( ! CD_Directory_Types::get( (string) $post_type ) ) {
					$result['skipped_types'][] = (string) $post_type;
					continue;
				}
				$result['terms'] += self::import_terms( (string) $post_type, (array) $groups );
			}
		}
		return $result;
	}

	protected static function import_settings( array $settings ) {
		$count = 0;
		$site  = isset( $settings['site'] ) && is_array( $settings['site'] ) ? $settings['site'] : array();
		foreach ( self::setting_keys() as $key ) {
			if ( array_key_exists( $key, $site ) && is_scalar( $site[ $key ] ) ) {
				// Registered settings run their own sanitize callback inside update_option().
				update_option( $key, $site[ $key ] );
				++$count;
			}
		}
		$types = isset( $settings['types'] ) && is_array( $settings['types'] ) ? $settings['types'] : array();
		foreach ( self::PER_TYPE_SETTINGS as $key ) {
			if ( empty( $types[ $key ] ) || ! is_array( $types[ $key ] ) ) {
				continue;
			}
			$incoming = self::clean( $types[ $key ] );
			$incoming = 'cd_sorting' === $key ? self::map_sort_badges( $incoming, 'import' ) : $incoming;
			$current  = get_option( $key, array() );
			$current  = is_array( $current ) ? $current : array();
			foreach ( $incoming as $post_type => $value ) {
				$post_type = sanitize_key( (string) $post_type );
				if ( ! is_array( $value ) || ! CD_Directory_Types::get( $post_type ) ) {
					continue;
				}
				if ( 'cd_listing_page' === $key ) {
					$value['default_image_id'] = $current[ $post_type ]['default_image_id'] ?? 0; // Keep this site's own image.
					$value                     = CD_Listing_Page::sanitize( $value );
				}
				$current[ $post_type ] = $value;
			}
			update_option( $key, $current, false );
			++$count;
		}
		if ( ! empty( $settings['emails'] ) && is_array( $settings['emails'] ) ) {
			$emails    = $settings['emails'];
			$templates = array();
			foreach ( array_keys( CD_Emails::registry() ) as $email_key ) {
				$row = $emails['templates'][ $email_key ] ?? array();
				if ( is_array( $row ) && ( ! empty( $row['subject'] ) || ! empty( $row['body'] ) ) ) {
					$templates[ $email_key ] = array(
						'subject' => sanitize_text_field( (string) ( $row['subject'] ?? '' ) ),
						'body'    => sanitize_textarea_field( (string) ( $row['body'] ?? '' ) ),
					);
				}
			}
			$current = CD_Emails::settings();
			update_option(
				CD_Emails::OPTION,
				array(
					'format'    => 'branded' === ( $emails['format'] ?? '' ) ? 'branded' : 'plain',
					'logo'      => $current['logo'], // Branding stays this site's own.
					'footer'    => sanitize_textarea_field( (string) ( $emails['footer'] ?? '' ) ),
					'templates' => $templates,
				),
				false
			);
			++$count;
		}
		return $count;
	}

	/** Plain text all the way down: these options only ever hold short strings and numbers. */
	protected static function clean( $value ) {
		if ( is_array( $value ) ) {
			$out = array();
			foreach ( $value as $k => $v ) {
				$out[ is_int( $k ) ? $k : sanitize_text_field( (string) $k ) ] = self::clean( $v );
			}
			return $out;
		}
		return is_int( $value ) || is_float( $value ) ? $value : sanitize_text_field( (string) $value );
	}

	protected static function import_badges( array $badges ) {
		$count = 0;
		foreach ( $badges as $badge ) {
			if ( ! is_array( $badge ) || empty( $badge['slug'] ) || empty( $badge['name'] ) ) {
				continue;
			}
			$slug = sanitize_title( (string) $badge['slug'] );
			$id   = ! empty( $badge['builtin'] ) ? self::local_builtin_id( (string) $badge['builtin'] ) : 0;
			if ( ! $id ) {
				$term = get_term_by( 'slug', $slug, CD_Badges::TAXONOMY );
				$id   = $term ? (int) $term->term_id : 0;
			}
			$args = array( 'description' => sanitize_textarea_field( (string) ( $badge['description'] ?? '' ) ) );
			if ( $id ) {
				wp_update_term( $id, CD_Badges::TAXONOMY, $args + array( 'name' => sanitize_text_field( (string) $badge['name'] ) ) );
			} else {
				$made = wp_insert_term( sanitize_text_field( (string) $badge['name'] ), CD_Badges::TAXONOMY, $args + array( 'slug' => $slug ) );
				if ( is_wp_error( $made ) ) {
					continue;
				}
				$id = (int) $made['term_id'];
			}
			if ( ! empty( $badge['style'] ) && is_array( $badge['style'] ) ) {
				update_term_meta( $id, CD_Badge_Display::META, CD_Badge_Display::sanitize( $badge['style'] ) );
			}
			if ( (int) $id !== (int) get_option( CD_Badges::CLAIMED_OPTION, 0 ) ) {
				if ( isset( $badge['sources'] ) && is_array( $badge['sources'] ) ) {
					update_term_meta( $id, CD_Badges::SOURCES_META, array_values( array_intersect( $badge['sources'], array( 'package', 'admin', 'field' ) ) ) );
				}
				if ( isset( $badge['rule'] ) && is_array( $badge['rule'] ) ) {
					update_term_meta(
						$id,
						CD_Badges::RULE_META,
						array(
							'field' => sanitize_key( (string) ( $badge['rule']['field'] ?? '' ) ),
							'rule'  => in_array( $badge['rule']['rule'] ?? '', array( 'checked', 'not_empty', 'equals', 'contains' ), true ) ? $badge['rule']['rule'] : 'checked',
							'value' => sanitize_text_field( (string) ( $badge['rule']['value'] ?? '' ) ),
						)
					);
				}
			}
			++$count;
		}
		if ( $count ) {
			CD_Badges::sync_all_listings(); // Field-condition badges may now apply to existing listings.
		}
		return $count;
	}

	protected static function import_terms( $post_type, array $groups ) {
		$count  = 0;
		$tax    = array( 'categories' => CD_Directory_Types::category_tax( $post_type ), 'tags' => CD_Directory_Types::tag_tax( $post_type ) );
		$schema = CD_SEO::schema_types();
		foreach ( $tax as $group => $taxonomy ) {
			foreach ( (array) ( $groups[ $group ] ?? array() ) as $row ) {
				if ( ! is_array( $row ) || empty( $row['name'] ) ) {
					continue;
				}
				$slug   = sanitize_title( (string) ( $row['slug'] ?? $row['name'] ) );
				$parent = 0;
				if ( 'categories' === $group && ! empty( $row['parent'] ) ) {
					$parent_term = get_term_by( 'slug', sanitize_title( (string) $row['parent'] ), $taxonomy );
					$parent      = $parent_term ? (int) $parent_term->term_id : 0;
				}
				$args     = array(
					'description' => sanitize_textarea_field( (string) ( $row['description'] ?? '' ) ),
					'parent'      => $parent,
				);
				$existing = get_term_by( 'slug', $slug, $taxonomy );
				if ( $existing ) {
					$result = wp_update_term( $existing->term_id, $taxonomy, $args + array( 'name' => sanitize_text_field( (string) $row['name'] ) ) );
				} else {
					$result = wp_insert_term( sanitize_text_field( (string) $row['name'] ), $taxonomy, $args + array( 'slug' => $slug ) );
				}
				if ( is_wp_error( $result ) ) {
					continue;
				}
				$term_id = (int) $result['term_id'];
				if ( 'categories' === $group ) {
					$icon   = (string) ( $row['icon'] ?? '' );
					$color  = sanitize_hex_color( (string) ( $row['color'] ?? '' ) );
					$schema_type = (string) ( $row['schema_type'] ?? '' );
					self::put_meta( $term_id, CD_Category_Meta::ICON, preg_match( '/^dashicons-[a-z0-9-]+$/', $icon ) ? $icon : '' );
					self::put_meta( $term_id, CD_Category_Meta::COLOR, $color ?: '' );
					self::put_meta( $term_id, 'cd_schema_type', isset( $schema[ $schema_type ] ) ? $schema_type : '' );
				}
				++$count;
			}
		}
		return $count;
	}

	protected static function put_meta( $term_id, $key, $value ) {
		if ( '' === $value ) {
			delete_term_meta( $term_id, $key );
		} else {
			update_term_meta( $term_id, $key, $value );
		}
	}

	public static function handle_import() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to import settings.', 'city-directory' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'cd_import_setup' );
		$sections = array_values( array_intersect( array( 'settings', 'badges', 'terms' ), array_map( 'sanitize_key', (array) ( $_POST['sections'] ?? array() ) ) ) );
		$file     = $_FILES['cd_setup_file'] ?? null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( ! $sections ) {
			wp_die( esc_html__( 'Choose at least one thing to import.', 'city-directory' ), '', array( 'response' => 400, 'back_link' => true ) );
		}
		if ( ! $file || UPLOAD_ERR_OK !== (int) $file['error'] || ! is_uploaded_file( $file['tmp_name'] ) || (int) $file['size'] > 5 * MB_IN_BYTES ) {
			wp_die( esc_html__( 'Please choose the .json file a settings export downloaded (5 MB at most).', 'city-directory' ), '', array( 'response' => 400, 'back_link' => true ) );
		}
		$data = json_decode( (string) file_get_contents( $file['tmp_name'] ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! is_array( $data ) ) {
			wp_die( esc_html__( "That file isn't valid JSON.", 'city-directory' ), '', array( 'response' => 400, 'back_link' => true ) );
		}
		$result = self::apply( $data, $sections );
		if ( is_wp_error( $result ) ) {
			wp_die( esc_html( $result->get_error_message() ), '', array( 'response' => 400, 'back_link' => true ) );
		}
		set_transient( 'cd_setup_import_result_' . get_current_user_id(), $result, 10 * MINUTE_IN_SECONDS );
		wp_safe_redirect( add_query_arg( array( 'page' => CD_Import_Export::PAGE_SLUG, 'cd_setup_imported' => 1 ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/** The Settings, categories and badges part of the Import / Export screen. */
	public static function render_section() {
		$result = ! empty( $_GET['cd_setup_imported'] ) ? get_transient( 'cd_setup_import_result_' . get_current_user_id() ) : false;
		$labels = array(
			'settings' => __( 'Settings (plugin settings, sort options, archive and listing-page layout, SEO templates, reviews switches, email wording)', 'city-directory' ),
			'badges'   => __( 'Badges and their styles', 'city-directory' ),
			'terms'    => __( 'Categories and tags (with category icons, colors and schema types)', 'city-directory' ),
		);
		?>
		<hr />
		<h2 id="cd-setup"><?php esc_html_e( 'Settings, categories and badges', 'city-directory' ); ?></h2>
		<?php if ( is_array( $result ) ) : ?>
			<div class="notice notice-success"><p>
				<?php
				/* translators: 1: number of settings, 2: number of badges, 3: number of categories and tags */
				echo esc_html( sprintf( __( 'Imported %1$d settings, %2$d badges and %3$d categories and tags.', 'city-directory' ), $result['settings'], $result['badges'], $result['terms'] ) );
				if ( $result['skipped_types'] ) {
					/* translators: %s: comma-separated post type keys */
					echo ' ' . esc_html( sprintf( __( 'Skipped the categories of types this site does not have: %s.', 'city-directory' ), implode( ', ', $result['skipped_types'] ) ) );
				}
				?>
			</p></div>
		<?php endif; ?>
		<p class="description"><?php esc_html_e( "For setting up another city's site like this one. API keys, Stripe keys, the update token, the service area, the brand color and logo, and images are never included — set those on each site.", 'city-directory' ); ?></p>

		<h3><?php esc_html_e( 'Export', 'city-directory' ); ?></h3>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'cd_export_setup' ); ?>
			<input type="hidden" name="action" value="cd_export_setup" />
			<?php foreach ( $labels as $key => $label ) : ?>
				<p><label><input type="checkbox" name="sections[]" value="<?php echo esc_attr( $key ); ?>" checked /> <?php echo esc_html( $label ); ?></label></p>
			<?php endforeach; ?>
			<?php submit_button( __( 'Download settings file', 'city-directory' ), 'secondary', 'submit', false ); ?>
		</form>

		<h3><?php esc_html_e( 'Import', 'city-directory' ); ?></h3>
		<p class="description"><?php esc_html_e( 'Replaces the chosen settings with the ones in the file. Categories, tags and badges are matched by slug: missing ones are added and existing ones updated; nothing is deleted.', 'city-directory' ); ?></p>
		<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Import these settings into this site?', 'city-directory' ) ); ?>');">
			<?php wp_nonce_field( 'cd_import_setup' ); ?>
			<input type="hidden" name="action" value="cd_import_setup" />
			<p><input type="file" name="cd_setup_file" accept=".json,application/json" required /></p>
			<?php foreach ( $labels as $key => $label ) : ?>
				<p><label><input type="checkbox" name="sections[]" value="<?php echo esc_attr( $key ); ?>" checked /> <?php echo esc_html( $label ); ?></label></p>
			<?php endforeach; ?>
			<?php submit_button( __( 'Import settings file', 'city-directory' ), 'secondary', 'submit', false ); ?>
		</form>
		<?php
	}
}

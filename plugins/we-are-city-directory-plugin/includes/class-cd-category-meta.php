<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An icon, a color and an image for every type's categories (Phase 46), set on the category's
 * own add/edit screen. Used for the category's map markers (image, else a pin in its color,
 * else the site's default marker), on listing cards, and by the Categories block.
 */
class CD_Category_Meta {

	const ICON  = 'cd_icon';
	const COLOR = 'cd_color';
	const IMAGE = 'cd_image_id';

	/** Term meta: only administrators may pick this Posts category (Phase 122). */
	const ADMIN_ONLY = 'cd_admin_only';

	/** Post meta: the term id of a listing's Main category (Phase 75). */
	const PRIMARY_META = '_cd_primary_category';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'hook_taxonomies' ), 20 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	public static function hook_taxonomies() {
		foreach ( CD_Directory_Types::all( true ) as $type ) {
			$taxonomy = CD_Directory_Types::category_tax( $type['post_type'] );
			add_action( $taxonomy . '_add_form_fields', array( __CLASS__, 'render_add_fields' ) );
			add_action( $taxonomy . '_edit_form_fields', array( __CLASS__, 'render_edit_fields' ) );
			add_action( 'created_' . $taxonomy, array( __CLASS__, 'save' ) );
			add_action( 'edited_' . $taxonomy, array( __CLASS__, 'save' ) );
		}
	}

	protected static function is_category_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && in_array( $screen->base, array( 'edit-tags', 'term' ), true ) && '_category' === substr( (string) $screen->taxonomy, -9 );
	}

	public static function enqueue() {
		if ( ! self::is_category_screen() ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'cd-admin', CD_PLUGIN_URL . 'assets/css/city-directory-admin.css', array( 'dashicons' ), CD_VERSION );
		CD_Icons::enqueue_picker();
		wp_enqueue_script( 'cd-term-meta', CD_PLUGIN_URL . 'assets/js/city-directory-term-meta.js', array( 'jquery', 'wp-color-picker' ), CD_VERSION, true );
		wp_localize_script(
			'cd-term-meta',
			'cdTermMeta',
			array(
				'choose' => __( 'Choose an image', 'city-directory' ),
				'use'    => __( 'Use this image', 'city-directory' ),
			)
		);
	}

	/** True for the Posts type's category screens, the only place "Administrators Only" applies. */
	protected static function is_posts_taxonomy( $taxonomy ) {
		return CD_Directory_Types::category_tax( CD_Listing_Updates::POST_TYPE ) === $taxonomy;
	}

	/** True when only administrators may choose this category on a post. */
	public static function admin_only( $term_id ) {
		return (bool) get_term_meta( $term_id, self::ADMIN_ONLY, true );
	}

	public static function render_add_fields( $taxonomy = '' ) {
		?>
		<div class="form-field">
			<label for="cd_icon"><?php esc_html_e( 'Icon', 'city-directory' ); ?></label>
			<?php CD_Directory_Types::render_icon_picker( 'cd_icon', 'cd_icon', '' ); ?>
		</div>
		<div class="form-field">
			<label for="cd_color"><?php esc_html_e( 'Color', 'city-directory' ); ?></label>
			<input type="text" id="cd_color" name="cd_color" value="" class="cd-color-field" />
			<p><?php esc_html_e( 'Used for this category\'s map markers and its label on cards.', 'city-directory' ); ?></p>
		</div>
		<div class="form-field">
			<label><?php esc_html_e( 'Image', 'city-directory' ); ?></label>
			<?php self::image_field( 0 ); ?>
		</div>
		<?php
		if ( self::is_posts_taxonomy( $taxonomy ) ) :
			?>
			<div class="form-field">
				<label for="cd_admin_only"><input type="checkbox" id="cd_admin_only" name="cd_admin_only" value="1" /> <?php esc_html_e( 'Administrators Only', 'city-directory' ); ?></label>
				<p><?php esc_html_e( 'Only administrators can pick this category on a post. Listing owners will not see it.', 'city-directory' ); ?></p>
			</div>
			<?php
		endif;
		wp_nonce_field( 'cd_category_meta', 'cd_category_meta_nonce' );
	}

	public static function render_edit_fields( $term, $taxonomy = '' ) {
		?>
		<tr class="form-field">
			<th scope="row"><label for="cd_icon"><?php esc_html_e( 'Icon', 'city-directory' ); ?></label></th>
			<td><?php CD_Directory_Types::render_icon_picker( 'cd_icon', 'cd_icon', self::icon( $term->term_id ) ); ?></td>
		</tr>
		<tr class="form-field">
			<th scope="row"><label for="cd_color"><?php esc_html_e( 'Color', 'city-directory' ); ?></label></th>
			<td>
				<input type="text" id="cd_color" name="cd_color" value="<?php echo esc_attr( self::color( $term->term_id ) ); ?>" class="cd-color-field" />
				<p class="description"><?php esc_html_e( 'Used for this category\'s map markers and its label on cards.', 'city-directory' ); ?></p>
			</td>
		</tr>
		<tr class="form-field">
			<th scope="row"><?php esc_html_e( 'Image', 'city-directory' ); ?></th>
			<td>
				<?php self::image_field( (int) get_term_meta( $term->term_id, self::IMAGE, true ) ); ?>
				<p class="description"><?php esc_html_e( 'Shown by the Categories block, and used as the map marker when set (a small square image works best).', 'city-directory' ); ?></p>
				<?php wp_nonce_field( 'cd_category_meta', 'cd_category_meta_nonce' ); ?>
			</td>
		</tr>
		<?php if ( self::is_posts_taxonomy( $taxonomy ?: $term->taxonomy ) ) : ?>
		<tr class="form-field">
			<th scope="row"><?php esc_html_e( 'Administrators Only', 'city-directory' ); ?></th>
			<td>
				<label for="cd_admin_only"><input type="checkbox" id="cd_admin_only" name="cd_admin_only" value="1" <?php checked( self::admin_only( $term->term_id ) ); ?> /> <?php esc_html_e( 'Only administrators can pick this category on a post', 'city-directory' ); ?></label>
				<p class="description"><?php esc_html_e( 'Listing owners will not see it in their Create Post form. Posts already in it stay as they are.', 'city-directory' ); ?></p>
			</td>
		</tr>
		<?php endif; ?>
		<?php
	}

	protected static function image_field( $image_id ) {
		$url = $image_id ? wp_get_attachment_image_url( $image_id, 'thumbnail' ) : '';
		?>
		<div class="cd-term-image" data-cd-term-image>
			<input type="hidden" name="cd_image_id" value="<?php echo esc_attr( $image_id ?: '' ); ?>" />
			<img src="<?php echo esc_url( (string) $url ); ?>" alt="" <?php echo $url ? '' : 'hidden'; ?> />
			<button type="button" class="button" data-cd-term-image-choose><?php esc_html_e( 'Choose Image', 'city-directory' ); ?></button>
			<button type="button" class="button-link" data-cd-term-image-remove <?php echo $url ? '' : 'hidden'; ?>><?php esc_html_e( 'Remove', 'city-directory' ); ?></button>
		</div>
		<?php
	}

	public static function save( $term_id ) {
		if ( ! isset( $_POST['cd_category_meta_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['cd_category_meta_nonce'] ), 'cd_category_meta' ) || ! current_user_can( 'manage_categories' ) ) {
			return;
		}
		$icon  = sanitize_text_field( wp_unslash( $_POST['cd_icon'] ?? '' ) );
		$color = sanitize_hex_color( wp_unslash( $_POST['cd_color'] ?? '' ) );
		$image = absint( $_POST['cd_image_id'] ?? 0 );
		self::put( $term_id, self::ICON, CD_Icons::sanitize( $icon ) );
		self::put( $term_id, self::COLOR, $color ?: '' );
		self::put( $term_id, self::IMAGE, $image && wp_attachment_is_image( $image ) ? $image : '' );
		$term = get_term( $term_id );
		if ( $term && ! is_wp_error( $term ) && self::is_posts_taxonomy( $term->taxonomy ) ) {
			self::put( $term_id, self::ADMIN_ONLY, empty( $_POST['cd_admin_only'] ) ? '' : 1 );
		}
	}

	protected static function put( $term_id, $key, $value ) {
		if ( '' === $value ) {
			delete_term_meta( $term_id, $key );
		} else {
			update_term_meta( $term_id, $key, $value );
		}
	}

	public static function icon( $term_id ) {
		$icon = (string) get_term_meta( $term_id, self::ICON, true );
		return CD_Icons::sanitize( $icon );
	}

	public static function color( $term_id ) {
		return (string) ( sanitize_hex_color( (string) get_term_meta( $term_id, self::COLOR, true ) ) ?: '' );
	}

	public static function image_url( $term_id, $size = 'thumbnail' ) {
		$id = (int) get_term_meta( $term_id, self::IMAGE, true );
		return $id ? (string) wp_get_attachment_image_url( $id, $size ) : '';
	}

	/**
	 * The first category of a listing with its look, for cards and map markers.
	 *
	 * @return array{name:string, slug:string, url:string, icon:string, color:string, image:string}|null
	 */
	public static function primary_category( $post_id, $post_type ) {
		$terms = get_the_terms( $post_id, CD_Directory_Types::category_tax( $post_type ) );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return null;
		}
		$term  = $terms[0];
		// The Main category chosen on the listing form (Phase 75), while it is still assigned.
		$saved = (int) get_post_meta( $post_id, self::PRIMARY_META, true );
		foreach ( $terms as $candidate ) {
			if ( $saved && (int) $candidate->term_id === $saved ) {
				$term = $candidate;
				break;
			}
		}
		$link = get_term_link( $term );
		return array(
			'name'  => $term->name,
			'slug'  => $term->slug,
			'url'   => is_wp_error( $link ) ? '' : $link,
			'icon'  => self::icon( $term->term_id ),
			'color' => self::color( $term->term_id ),
			'image' => self::image_url( $term->term_id ),
		);
	}
}

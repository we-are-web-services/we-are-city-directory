<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one set of rules every listing image upload goes through: the Featured Image, Additional
 * Images, and Image Upload custom fields, on the front-end submission and edit forms and the
 * admin edit screen.
 *
 * - A size cap per file (Settings → Listing Images, default 2 MB), never above the server's own
 *   upload limit.
 * - Anything larger than 1920px on its longest side is scaled down to 1920px when it's stored.
 *   That keeps disk use predictable: a 1920px JPEG is typically 250–600 KB, versus 3–8 MB for a
 *   phone photo straight off the camera. The forms' script (city-directory-listing-form.js)
 *   also scales images down in the browser *before* uploading, so a phone photo fits under the
 *   cap instead of being refused.
 * - The Featured Image must be landscape (wider than tall) and at least 1200×675; 1920×1080
 *   (16:9) is the recommended size, since it's shown as the listing's wide hero image.
 */
class CD_Images {

	const MAX_DIMENSION      = 1920;
	const FEATURED_MIN_WIDTH  = 1200;
	const FEATURED_MIN_HEIGHT = 675;
	const DEFAULT_MAX_MB      = 2;

	/** Per-file upload cap in bytes: the setting, never above what the server accepts. */
	public static function max_bytes() {
		$mb    = (float) get_option( 'cd_max_image_mb', self::DEFAULT_MAX_MB );
		$bytes = (int) round( ( $mb > 0 ? $mb : self::DEFAULT_MAX_MB ) * MB_IN_BYTES );
		return min( $bytes, (int) wp_max_upload_size() );
	}

	public static function max_size_label() {
		return size_format( self::max_bytes() );
	}

	/** The rules the forms' script checks before uploading (the server checks them again). */
	public static function script_rules() {
		return array(
			'maxBytes'     => self::max_bytes(),
			'maxDimension' => self::MAX_DIMENSION,
			'minWidth'     => self::FEATURED_MIN_WIDTH,
			'minHeight'    => self::FEATURED_MIN_HEIGHT,
			'messages'     => array(
				/* translators: %s: a file size, e.g. "2 MB" */
				'tooBig'    => sprintf( __( 'This image is larger than %s, even after resizing. Please choose a smaller one.', 'city-directory' ), self::max_size_label() ),
				'notImage'  => __( 'Please choose an image file (JPG, PNG or WebP).', 'city-directory' ),
				'portrait'  => __( 'The featured image must be landscape (wider than it is tall). Please choose a different image or crop this one.', 'city-directory' ),
				/* translators: 1: minimum width in pixels, 2: minimum height in pixels */
				'tooSmall'  => sprintf( __( 'The featured image must be at least %1$d × %2$d pixels.', 'city-directory' ), self::FEATURED_MIN_WIDTH, self::FEATURED_MIN_HEIGHT ),
				/* translators: %d: number of images */
				'tooMany'   => __( 'You can add %d more image(s). Please choose fewer.', 'city-directory' ),
				'resizing'  => __( 'Preparing images…', 'city-directory' ),
			),
		);
	}

	/** The guidance shown under every Featured Image upload. */
	public static function featured_help() {
		return sprintf(
			/* translators: 1: recommended width, 2: recommended height, 3: minimum width, 4: minimum height, 5: file size */
			__( 'Landscape only (wider than tall). Recommended %1$d × %2$d pixels (16:9); at least %3$d × %4$d. Max %5$s. This is the large banner image at the top of the listing.', 'city-directory' ),
			1920,
			1080,
			self::FEATURED_MIN_WIDTH,
			self::FEATURED_MIN_HEIGHT,
			self::max_size_label()
		);
	}

	/**
	 * Checks one uploaded file (a single-file $_FILES entry) against the rules for its role.
	 *
	 * @param array  $file $_FILES entry: name, type, tmp_name, error, size.
	 * @param string $role 'featured', 'gallery' or 'image'.
	 * @return true|WP_Error
	 */
	public static function validate( array $file, $role ) {
		$name = sanitize_file_name( (string) ( $file['name'] ?? '' ) );
		$code = (int) ( $file['error'] ?? UPLOAD_ERR_NO_FILE );
		if ( in_array( $code, array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true ) || (int) ( $file['size'] ?? 0 ) > self::max_bytes() ) {
			/* translators: 1: file name, 2: a file size, e.g. "2 MB" */
			return new WP_Error( 'cd_image_too_big', sprintf( __( '%1$s is larger than the %2$s limit for images.', 'city-directory' ), $name, self::max_size_label() ) );
		}
		if ( UPLOAD_ERR_OK !== $code || empty( $file['tmp_name'] ) ) {
			/* translators: %s: file name */
			return new WP_Error( 'cd_image_failed', sprintf( __( '%s could not be uploaded. Please try again.', 'city-directory' ), $name ) );
		}

		$check = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'] );
		$size  = @getimagesize( $file['tmp_name'] ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- a non-image just returns false.
		if ( empty( $check['type'] ) || 0 !== strpos( $check['type'], 'image/' ) || ! $size ) {
			/* translators: %s: file name */
			return new WP_Error( 'cd_not_image', sprintf( __( '%s is not an image. Please choose a JPG, PNG or WebP file.', 'city-directory' ), $name ) );
		}

		if ( 'featured' === $role ) {
			list( $width, $height ) = self::oriented_dimensions( $file['tmp_name'], (int) $size[0], (int) $size[1] );
			if ( $width <= $height ) {
				return new WP_Error( 'cd_image_portrait', __( 'The featured image must be landscape (wider than it is tall).', 'city-directory' ) );
			}
			if ( $width < self::FEATURED_MIN_WIDTH || $height < self::FEATURED_MIN_HEIGHT ) {
				/* translators: 1: minimum width, 2: minimum height, 3: actual width, 4: actual height */
				return new WP_Error( 'cd_image_small', sprintf( __( 'The featured image must be at least %1$d × %2$d pixels (this one is %3$d × %4$d).', 'city-directory' ), self::FEATURED_MIN_WIDTH, self::FEATURED_MIN_HEIGHT, $width, $height ) );
			}
		}
		return true;
	}

	/**
	 * Width and height as the photo is meant to be seen: a phone photo is often stored sideways
	 * with an EXIF "rotate me" flag (orientations 5–8), which WordPress applies when it saves.
	 */
	protected static function oriented_dimensions( $path, $width, $height ) {
		if ( function_exists( 'exif_read_data' ) ) {
			$exif = @exif_read_data( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- PNG/WebP have no EXIF.
			if ( ! empty( $exif['Orientation'] ) && (int) $exif['Orientation'] >= 5 && (int) $exif['Orientation'] <= 8 ) {
				return array( $height, $width );
			}
		}
		return array( $width, $height );
	}

	/**
	 * Validates and stores one single-file $_FILES entry as a Media Library attachment of the
	 * listing, scaled down to MAX_DIMENSION if needed.
	 *
	 * @return int|WP_Error Attachment ID.
	 */
	public static function upload( $file_key, $post_id, $role ) {
		$valid = self::validate( (array) ( $_FILES[ $file_key ] ?? array() ), $role );
		if ( is_wp_error( $valid ) ) {
			return $valid;
		}
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';

		add_filter( 'wp_handle_upload', array( __CLASS__, 'scale_down_upload' ) );
		$attachment_id = media_handle_upload( $file_key, $post_id );
		remove_filter( 'wp_handle_upload', array( __CLASS__, 'scale_down_upload' ) );
		return $attachment_id;
	}

	/**
	 * 'wp_handle_upload' filter, added only around this class's own uploads: rewrites the stored
	 * file in place at no more than MAX_DIMENSION px, before WordPress makes its smaller copies.
	 */
	public static function scale_down_upload( $upload ) {
		if ( empty( $upload['file'] ) || ! in_array( $upload['type'] ?? '', array( 'image/jpeg', 'image/png', 'image/webp' ), true ) ) {
			return $upload;
		}
		$editor = wp_get_image_editor( $upload['file'] );
		if ( is_wp_error( $editor ) ) {
			return $upload;
		}
		if ( method_exists( $editor, 'maybe_exif_rotate' ) ) {
			$editor->maybe_exif_rotate();
		}
		$size = $editor->get_size();
		if ( max( (int) $size['width'], (int) $size['height'] ) > self::MAX_DIMENSION ) {
			$editor->resize( self::MAX_DIMENSION, self::MAX_DIMENSION, false );
			$editor->set_quality( 82 );
			$editor->save( $upload['file'], $upload['type'] );
		}
		return $upload;
	}

	/**
	 * Every image a submission or edit is about to upload, checked before anything is saved, so a
	 * rejected image never leaves a half-created listing behind: the featured image, each
	 * additional image (and how many there are against the limit), and Image Upload fields.
	 *
	 * @param int $gallery_limit Additional Images allowed for the chosen package (0 = none).
	 * @param int $gallery_kept  Additional Images the listing keeps (existing minus removed).
	 * @return true|WP_Error
	 */
	public static function validate_request( $post_type, $package_id, $gallery_limit, $gallery_kept = 0 ) {
		if ( ! empty( $_FILES['cd_featured_image']['name'] ) ) {
			$valid = self::validate( $_FILES['cd_featured_image'], 'featured' );
			if ( is_wp_error( $valid ) ) {
				return $valid;
			}
		}

		$gallery = self::files_from_multi( 'cd_gallery_images' );
		if ( $gallery ) {
			if ( $gallery_kept + count( $gallery ) > $gallery_limit ) {
				return new WP_Error(
					'cd_too_many_images',
					$gallery_limit
						/* translators: %d: maximum number of additional images */
						? sprintf( _n( 'You can have up to %d additional image.', 'You can have up to %d additional images.', $gallery_limit, 'city-directory' ), $gallery_limit )
						: __( 'Additional images aren\'t included with this package.', 'city-directory' )
				);
			}
			foreach ( $gallery as $file ) {
				$valid = self::validate( $file, 'gallery' );
				if ( is_wp_error( $valid ) ) {
					return $valid;
				}
			}
		}

		foreach ( CD_Custom_Fields::for_package( $post_type, $package_id ) as $field ) {
			$key = 'cd_field_' . $field['field_key'];
			if ( 'image' === $field['field_type'] && ! empty( $_FILES[ $key ]['name'] ) ) {
				$valid = self::validate( $_FILES[ $key ], 'image' );
				if ( is_wp_error( $valid ) ) {
					return $valid;
				}
			}
		}
		return true;
	}

	/**
	 * A multi-file input's $_FILES entry reshaped into a list of single-file entries (the shape
	 * media_handle_upload() and validate() understand), skipping empty slots.
	 */
	public static function files_from_multi( $field_name ) {
		$files = $_FILES[ $field_name ] ?? null;
		if ( empty( $files['name'] ) || ! is_array( $files['name'] ) ) {
			return array();
		}
		$out = array();
		foreach ( array_keys( $files['name'] ) as $i ) {
			if ( '' === (string) $files['name'][ $i ] ) {
				continue;
			}
			$out[] = array(
				'name'     => $files['name'][ $i ],
				'type'     => $files['type'][ $i ],
				'tmp_name' => $files['tmp_name'][ $i ],
				'error'    => $files['error'][ $i ],
				'size'     => $files['size'][ $i ],
			);
		}
		return $out;
	}
}

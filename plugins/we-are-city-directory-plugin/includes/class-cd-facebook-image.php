<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the picture used for a listing's Facebook auto-post: the listing's Featured Image,
 * cropped to Facebook's wide shape, darkened, with the listing title in white across the middle.
 * Uses Imagick when the server has it and falls back to GD. Never throws: any failure returns an
 * empty string and CD_Facebook posts the plain Featured Image instead, so a drawing problem can
 * never stop a post. The finished JPEG is kept in the Media Library and reused until the title
 * or the Featured Image changes.
 */
class CD_Facebook_Image {

	const WIDTH       = 1200;
	const HEIGHT      = 630;
	const DARKNESS    = 0.28; // How much black is laid over the photo (the title's soft shadow keeps it readable).
	const MAX_LINES   = 3;
	const SIZE_START  = 60;
	const SIZE_MIN    = 36;
	const META_HASH   = '_cd_facebook_image_hash';
	const META_ID     = '_cd_facebook_image_id';
	const ATTACH_META = '_cd_facebook_image_for';

	/**
	 * The site-wide switch (Settings > Facebook). On unless turned off.
	 */
	public static function is_enabled() {
		return (bool) get_option( 'cd_facebook_title_image', 1 );
	}

	public static function font_path() {
		return CD_PLUGIN_DIR . 'assets/fonts/Inter-Bold-latin.otf';
	}

	/**
	 * @return string Public URL of the finished picture, or '' when it could not be made.
	 */
	public static function build( WP_Post $post ) {
		$thumb_id = get_post_thumbnail_id( $post );
		if ( ! $thumb_id ) {
			return '';
		}
		$source = get_attached_file( $thumb_id );
		if ( ! $source || ! is_readable( $source ) || ! is_readable( self::font_path() ) ) {
			return '';
		}

		$title = trim( wp_specialchars_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES ) );
		$hash  = md5( $title . '|' . $thumb_id . '|' . filemtime( $source ) . '|1' );

		// Reuse the picture made last time when nothing it depends on has changed.
		$saved_id = (int) get_post_meta( $post->ID, self::META_ID, true );
		if ( $saved_id && get_post_meta( $post->ID, self::META_HASH, true ) === $hash ) {
			$url = wp_get_attachment_url( $saved_id );
			if ( $url ) {
				return $url;
			}
		}

		try {
			$bytes = self::render( $source, $title );
		} catch ( \Throwable $e ) {
			error_log( 'City Directory: Facebook title image failed for listing #' . $post->ID . ': ' . $e->getMessage() ); // phpcs:ignore -- deliberate diagnostic logging; the caller falls back to the plain Featured Image.
			return '';
		}
		if ( '' === $bytes ) {
			return '';
		}

		$uploads = wp_upload_dir();
		if ( ! empty( $uploads['error'] ) ) {
			return '';
		}
		$dir = trailingslashit( $uploads['basedir'] ) . 'city-directory-facebook';
		if ( ! wp_mkdir_p( $dir ) ) {
			return '';
		}
		$file = $dir . '/fb-' . $post->ID . '-' . substr( $hash, 0, 8 ) . '.jpg';
		if ( false === file_put_contents( $file, $bytes ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- writing a generated image into uploads.
			return '';
		}

		// Not attached to the listing on purpose, so it never appears among the listing's own photos.
		$attachment_id = wp_insert_attachment(
			array(
				'post_mime_type' => 'image/jpeg',
				/* translators: %s: a listing title */
				'post_title'     => sprintf( __( 'Facebook image: %s', 'city-directory' ), $title ),
				'post_status'    => 'inherit',
			),
			$file
		);
		if ( is_wp_error( $attachment_id ) || ! $attachment_id ) {
			return '';
		}
		update_post_meta( $attachment_id, self::ATTACH_META, $post->ID );

		// Remove the picture made for an earlier title or photo.
		if ( $saved_id && $saved_id !== (int) $attachment_id ) {
			wp_delete_attachment( $saved_id, true );
		}
		update_post_meta( $post->ID, self::META_ID, (int) $attachment_id );
		update_post_meta( $post->ID, self::META_HASH, $hash );

		return (string) wp_get_attachment_url( $attachment_id );
	}

	/**
	 * @return string JPEG bytes.
	 */
	protected static function render( $source, $title ) {
		if ( class_exists( 'Imagick' ) ) {
			try {
				$bytes = self::render_imagick( $source, $title );
				if ( '' !== $bytes ) {
					return $bytes;
				}
			} catch ( \Throwable $e ) {
				error_log( 'City Directory: Imagick title image failed, trying GD: ' . $e->getMessage() ); // phpcs:ignore -- deliberate diagnostic logging.
			}
		}
		if ( function_exists( 'imagettftext' ) && function_exists( 'imagecreatefromstring' ) ) {
			return self::render_gd( $source, $title );
		}
		return '';
	}

	/**
	 * Greedy word wrap. $measure( $text ) returns the text's width in pixels.
	 *
	 * @return array{0: string[], 1: int} Lines and the font size that fits, or the smallest size
	 *                                    with the last line shortened if nothing fits.
	 */
	protected static function fit( $title, callable $measure, $max_width ) {
		$words = preg_split( '/\s+/u', $title, -1, PREG_SPLIT_NO_EMPTY );
		if ( ! $words ) {
			return array( array(), self::SIZE_START );
		}
		for ( $size = self::SIZE_START; $size >= self::SIZE_MIN; $size -= 4 ) {
			$lines = array();
			$line  = '';
			$ok    = true;
			foreach ( $words as $word ) {
				$try = '' === $line ? $word : $line . ' ' . $word;
				if ( $measure( $try, $size ) <= $max_width ) {
					$line = $try;
					continue;
				}
				if ( '' === $line ) { // One word wider than the picture: this size cannot work.
					$ok = false;
					break;
				}
				$lines[] = $line;
				$line    = $word;
			}
			if ( ! $ok ) {
				continue;
			}
			$lines[] = $line;
			if ( count( $lines ) <= self::MAX_LINES ) {
				$widest_ok = true;
				foreach ( $lines as $l ) {
					if ( $measure( $l, $size ) > $max_width ) {
						$widest_ok = false;
					}
				}
				if ( $widest_ok ) {
					return array( $lines, $size );
				}
			}
		}
		// Nothing fits: smallest size, first lines kept, the last one cut with an ellipsis.
		$size  = self::SIZE_MIN;
		$lines = array();
		$line  = '';
		foreach ( $words as $word ) {
			$try = '' === $line ? $word : $line . ' ' . $word;
			if ( $measure( $try, $size ) <= $max_width ) {
				$line = $try;
			} else {
				$lines[] = $line;
				$line    = $word;
			}
		}
		$lines[] = $line;
		$lines   = array_slice( $lines, 0, self::MAX_LINES );
		$last    = end( $lines );
		while ( '' !== $last && $measure( $last . '…', $size ) > $max_width ) {
			$last = mb_substr( $last, 0, -1 );
		}
		$lines[ count( $lines ) - 1 ] = rtrim( $last ) . '…';
		return array( $lines, $size );
	}

	protected static function render_gd( $source, $title ) {
		$raw = file_get_contents( $source ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local uploads file.
		$src = $raw ? imagecreatefromstring( $raw ) : false;
		if ( ! $src ) {
			return '';
		}
		$sw    = imagesx( $src );
		$sh    = imagesy( $src );
		$scale = max( self::WIDTH / $sw, self::HEIGHT / $sh );
		$cw    = (int) round( self::WIDTH / $scale );
		$ch    = (int) round( self::HEIGHT / $scale );
		$sx    = (int) floor( ( $sw - $cw ) / 2 );
		$sy    = (int) floor( ( $sh - $ch ) / 2 );

		$img = imagecreatetruecolor( self::WIDTH, self::HEIGHT );
		imagecopyresampled( $img, $src, 0, 0, $sx, $sy, self::WIDTH, self::HEIGHT, $cw, $ch );
		imagedestroy( $src );

		imagealphablending( $img, true );
		$shade = imagecolorallocatealpha( $img, 0, 0, 0, (int) round( 127 * ( 1 - self::DARKNESS ) ) );
		imagefilledrectangle( $img, 0, 0, self::WIDTH, self::HEIGHT, $shade );

		$font    = self::font_path();
		$measure = function ( $text, $size ) use ( $font ) {
			$box = imagettfbbox( $size, 0, $font, $text );
			return $box ? abs( $box[2] - $box[0] ) : PHP_INT_MAX;
		};
		list( $lines, $size ) = self::fit( $title, $measure, (int) round( self::WIDTH * 0.88 ) );

		$white       = imagecolorallocate( $img, 255, 255, 255 );
		$shadow      = imagecolorallocatealpha( $img, 0, 0, 0, 80 );
		$line_height = (int) round( $size * 1.25 );
		$block       = $line_height * count( $lines );
		$y           = (int) round( ( self::HEIGHT - $block ) / 2 + $size );
		foreach ( $lines as $line ) {
			$x = (int) round( ( self::WIDTH - $measure( $line, $size ) ) / 2 );
			imagettftext( $img, $size, 0, $x + 2, $y + 3, $shadow, $font, $line );
			imagettftext( $img, $size, 0, $x, $y, $white, $font, $line );
			$y += $line_height;
		}

		ob_start();
		imagejpeg( $img, null, 88 );
		$bytes = (string) ob_get_clean();
		imagedestroy( $img );
		return $bytes;
	}

	protected static function render_imagick( $source, $title ) {
		$im = new Imagick( $source );
		$im->setImageBackgroundColor( 'black' );
		$im = $im->mergeImageLayers( Imagick::LAYERMETHOD_FLATTEN );
		$im->cropThumbnailImage( self::WIDTH, self::HEIGHT );

		$shade = new Imagick();
		$shade->newImage( self::WIDTH, self::HEIGHT, new ImagickPixel( 'rgba(0,0,0,' . self::DARKNESS . ')' ) );
		$im->compositeImage( $shade, Imagick::COMPOSITE_OVER, 0, 0 );
		$shade->clear();

		$font = self::font_path();
		$draw = new ImagickDraw();
		$draw->setFont( $font );
		$draw->setFillColor( new ImagickPixel( 'white' ) );
		$draw->setTextAntialias( true );

		$measure = function ( $text, $size ) use ( $im, $draw ) {
			$draw->setFontSize( $size );
			$m = $im->queryFontMetrics( $draw, $text );
			return (float) $m['textWidth'];
		};
		list( $lines, $size ) = self::fit( $title, $measure, (int) round( self::WIDTH * 0.88 ) );

		$draw->setFontSize( $size );
		$draw->setTextAlignment( Imagick::ALIGN_CENTER );
		$shadow_draw = clone $draw;
		$shadow_draw->setFillColor( new ImagickPixel( 'rgba(0,0,0,0.6)' ) );
		$line_height = $size * 1.25;
		$y           = ( self::HEIGHT - $line_height * count( $lines ) ) / 2 + $size;
		foreach ( $lines as $line ) {
			$im->annotateImage( $shadow_draw, self::WIDTH / 2 + 2, $y + 3, 0, $line );
			$im->annotateImage( $draw, self::WIDTH / 2, $y, 0, $line );
			$y += $line_height;
		}

		$im->setImageFormat( 'jpeg' );
		$im->setImageCompressionQuality( 88 );
		$im->stripImage();
		$bytes = (string) $im->getImageBlob();
		$im->clear();
		return $bytes;
	}
}

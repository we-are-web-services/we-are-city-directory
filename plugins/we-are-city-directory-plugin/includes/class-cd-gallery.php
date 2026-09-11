<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A real multi-photo gallery per listing, beyond the one featured image every listing already
 * has (WordPress's own _thumbnail_id) — capped by the listing's package (CD_Packages.max_photos,
 * 0 meaning no gallery at all beyond the featured image, unlike max_categories' own "0 =
 * unlimited" convention). Deliberately postmeta (_cd_gallery_ids, an array of attachment IDs),
 * not a new wp_cd_listing_details column — matching the existing precedent that the featured
 * photo itself is already _thumbnail_id postmeta, not a structured/searchable column.
 *
 * Shared by the front-end submission form, the front-end "edit my listing" form, and the admin
 * metabox — none of them duplicate this upload/storage logic themselves.
 */
class CD_Gallery {

	const META_KEY = '_cd_gallery_ids';

	/**
	 * @return int[] Attachment IDs, in display order.
	 */
	public static function get_ids( $post_id ) {
		$ids = get_post_meta( $post_id, self::META_KEY, true );
		return is_array( $ids ) ? array_map( 'absint', $ids ) : array();
	}

	/**
	 * The real gallery limit for an existing listing right now — its current package's
	 * max_photos, or 0 if it has no package/subscription on file at all. Only meaningful once a
	 * listing already has a real subscription row (CD_Subscriptions) — the front-end submission
	 * form, where no subscription exists yet at upload time, passes the just-chosen package's
	 * max_photos into handle_upload() directly instead of calling this.
	 */
	public static function max_photos_for_listing( $listing_id ) {
		$package = CD_Subscriptions::get_package_for_listing( $listing_id );
		return $package ? (int) $package['max_photos'] : 0;
	}

	/**
	 * Uploads every file in a multi-file $_FILES[$field_name] input, appending each to the
	 * listing's existing gallery — capped at $max_photos total (existing + newly uploaded),
	 * silently stopping once the cap is reached rather than erroring, matching this plugin's
	 * existing best-effort convention for optional extras (e.g. CSV import's featured-image-URL
	 * column: a limit or a bad file doesn't fail the whole submission). A plain loop, not
	 * all-or-nothing — one bad file among several shouldn't lose the others.
	 *
	 * media_handle_upload() only understands the single-file $_FILES[$key] shape, not a
	 * multi-file input's nested arrays — each iteration temporarily reshapes one file into that
	 * single-file shape under a scratch key, the standard technique for reusing it in a loop.
	 */
	public static function handle_upload( $post_id, $field_name, $max_photos ) {
		if ( $max_photos <= 0 || empty( $_FILES[ $field_name ]['name'] ) || ! is_array( $_FILES[ $field_name ]['name'] ) ) {
			return;
		}

		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';

		$gallery_ids = self::get_ids( $post_id );
		$files       = $_FILES[ $field_name ];
		$count       = count( $files['name'] );
		$single_key  = $field_name . '_single';

		for ( $i = 0; $i < $count; $i++ ) {
			if ( empty( $files['name'][ $i ] ) ) {
				continue;
			}
			if ( count( $gallery_ids ) >= $max_photos ) {
				break;
			}

			$_FILES[ $single_key ] = array(
				'name'     => $files['name'][ $i ],
				'type'     => $files['type'][ $i ],
				'tmp_name' => $files['tmp_name'][ $i ],
				'error'    => $files['error'][ $i ],
				'size'     => $files['size'][ $i ],
			);

			$attachment_id = media_handle_upload( $single_key, $post_id );
			if ( ! is_wp_error( $attachment_id ) ) {
				$gallery_ids[] = $attachment_id;
			}
		}

		unset( $_FILES[ $single_key ] );
		update_post_meta( $post_id, self::META_KEY, $gallery_ids );
	}

	/**
	 * Removes one photo from a listing's gallery — detaches the attachment ID from the meta
	 * array only, doesn't delete the real Media Library attachment itself, so a photo removed
	 * from one listing's gallery isn't destroyed if it's still referenced/useful elsewhere.
	 */
	public static function remove_id( $post_id, $attachment_id ) {
		$gallery_ids = array_values( array_diff( self::get_ids( $post_id ), array( (int) $attachment_id ) ) );
		update_post_meta( $post_id, self::META_KEY, $gallery_ids );
	}
}

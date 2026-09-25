<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A listing's Additional Images, beyond its one Featured Image (WordPress's own _thumbnail_id).
 * Stored as postmeta (_cd_gallery_ids, attachment IDs in display order), not a details-table
 * column, matching the featured image itself.
 *
 * How many a listing may have is set on the type's Additional Images field (Custom Fields
 * editor → Max photos), and that field can be shown for some packages only
 * (CD_Directory_Types::gallery_limit()). Until Phase 39 the limit lived on each package.
 *
 * Shared by the front-end submission form, the front-end edit form and the admin edit screen.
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
	 * The images a listing's page shows: none when its package doesn't include Additional
	 * Images, and never more than the current limit (after a move to a smaller one, the rest stay
	 * stored, just not shown).
	 *
	 * @return int[]
	 */
	public static function display_ids( $post_id ) {
		return array_slice( self::get_ids( $post_id ), 0, self::limit_for_listing( $post_id ) );
	}

	/**
	 * The Additional Images limit for an existing listing right now: its type's Max photos, or 0
	 * when its current package doesn't include Additional Images. Pass $package_id to ask about a
	 * package being chosen instead of the one on file.
	 */
	public static function limit_for_listing( $listing_id, $package_id = null ) {
		if ( null === $package_id ) {
			$package_id = CD_Packages::current_id_for_listing( $listing_id );
		}
		return CD_Directory_Types::gallery_limit( get_post_type( $listing_id ), (int) $package_id );
	}

	/**
	 * Uploads every file in a multi-file $_FILES[$field_name] input, appending each to the
	 * listing's gallery, up to $max_photos in total. Forms check the rules and the count first
	 * (CD_Images::validate_request()), so this only stops early as a backstop; one file that still
	 * fails doesn't lose the others.
	 *
	 * @return string[] Error messages for any file that wasn't stored.
	 */
	public static function handle_upload( $post_id, $field_name, $max_photos ) {
		$files = CD_Images::files_from_multi( $field_name );
		if ( $max_photos <= 0 || ! $files ) {
			return array();
		}

		$gallery_ids = self::get_ids( $post_id );
		$single_key  = $field_name . '_single';
		$errors      = array();

		foreach ( $files as $file ) {
			if ( count( $gallery_ids ) >= $max_photos ) {
				break;
			}
			$_FILES[ $single_key ] = $file;
			$attachment_id         = CD_Images::upload( $single_key, $post_id, 'gallery' );
			if ( is_wp_error( $attachment_id ) ) {
				$errors[] = $attachment_id->get_error_message();
			} else {
				$gallery_ids[] = $attachment_id;
			}
		}

		unset( $_FILES[ $single_key ] );
		update_post_meta( $post_id, self::META_KEY, $gallery_ids );
		return $errors;
	}

	/**
	 * Puts the gallery in the order given (the admin screen's drag-to-reorder). IDs not already in
	 * the gallery are ignored, and any left out keep their place at the end.
	 */
	public static function reorder( $post_id, array $ordered_ids ) {
		$current = self::get_ids( $post_id );
		$ordered = array_values( array_intersect( array_map( 'absint', $ordered_ids ), $current ) );
		$ordered = array_merge( $ordered, array_values( array_diff( $current, $ordered ) ) );
		update_post_meta( $post_id, self::META_KEY, $ordered );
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

<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Field revision history (Phase 51). WordPress keeps revisions of a post's title and content,
 * but a listing's address and custom fields live in its type's details table, which WordPress
 * knows nothing about. So each save that changes any of them records what changed (old and new
 * value, who, when) in the listing's own post meta, `_cd_field_history`, newest last, keeping the
 * last MAX_ENTRIES saves.
 *
 * The listing's edit screen shows the history in a "Field history" box, and any entry can be put
 * back ("Restore these values"), which is itself recorded, so a restore can be undone the same
 * way.
 */
class CD_Field_History {

	const META_KEY    = '_cd_field_history';
	const MAX_ENTRIES = 25;
	const MAX_LENGTH  = 1000;

	/** Columns tracked besides the type's own custom fields. */
	const CORE_KEYS = array( 'address_line1', 'address_line2', 'city', 'region', 'postal_code', 'country', 'private_address', 'event_start', 'event_end', 'event_recurrence', 'event_recurrence_until' );

	/** @var array|null The entry the latest save in this request recorded, if any. */
	protected static $last_entry = null;

	public static function init() {
		add_action( 'cd_details_saved', array( __CLASS__, 'record' ), 10, 3 );
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_metabox' ) );
		add_action( 'admin_post_cd_restore_field_history', array( __CLASS__, 'handle_restore' ) );
	}

	/** Field key => label for everything the history tracks on this type. */
	public static function labels( $post_type ) {
		$labels = array(
			'address_line1'   => __( 'Address line 1', 'city-directory' ),
			'address_line2'   => __( 'Address line 2', 'city-directory' ),
			'city'            => __( 'City', 'city-directory' ),
			'region'          => __( 'State / region', 'city-directory' ),
			'postal_code'     => __( 'Postal code', 'city-directory' ),
			'country'         => __( 'Country', 'city-directory' ),
			'private_address' => __( 'Private address', 'city-directory' ),
		);
		if ( CD_Events::type_supports_events( $post_type ) ) {
			$labels += array(
				'event_start'            => __( 'Event start', 'city-directory' ),
				'event_end'              => __( 'Event end', 'city-directory' ),
				'event_recurrence'       => __( 'Event repeats', 'city-directory' ),
				'event_recurrence_until' => __( 'Event repeats until', 'city-directory' ),
			);
		}
		foreach ( CD_Custom_Fields::for_type( $post_type, false ) as $field ) {
			if ( CD_Custom_Fields::has_value( $field['field_type'] ) ) {
				$labels[ $field['field_key'] ] = $field['label'];
			}
		}
		return $labels;
	}

	protected static function normalize( $value ) {
		if ( null === $value ) {
			return '';
		}
		if ( is_string( $value ) && '' !== $value && in_array( $value[0], array( '{', '[' ), true ) ) {
			$decoded = json_decode( $value, true );
			$value   = is_array( $decoded ) ? $decoded : $value;
		}
		// An all-blank structured value (e.g. Weekly Hours with no day filled in) counts as empty.
		if ( is_array( $value ) ) {
			$value = array_filter( $value, static fn( $v ) => '' !== $v && null !== $v && array() !== $v ) ? wp_json_encode( $value ) : '';
		}
		$value = (string) $value;
		return mb_substr( $value, 0, self::MAX_LENGTH );
	}

	/**
	 * After any save (form, admin screen, import, restore): compares the row before and after
	 * and stores what differs. A listing's very first save is its starting point, not a change.
	 */
	public static function record( $listing_id, $post_type, $before = null ) {
		self::$last_entry = null;
		if ( ! is_array( $before ) || empty( $before['listing_id'] ) ) {
			return;
		}
		$after   = (array) CD_DB::get_details( $listing_id, $post_type );
		$changes = array();
		foreach ( array_keys( self::labels( $post_type ) ) as $key ) {
			if ( ! array_key_exists( $key, $after ) ) {
				continue;
			}
			$old = self::normalize( $before[ $key ] ?? '' );
			$new = self::normalize( $after[ $key ] );
			if ( $old !== $new ) {
				$changes[ $key ] = array( 'old' => $old, 'new' => $new );
			}
		}
		if ( ! $changes ) {
			return;
		}
		$entry   = array(
			'time'    => current_time( 'mysql' ),
			'user'    => get_current_user_id(),
			'changes' => $changes,
		);
		$history = self::get( $listing_id );
		$history[] = $entry;
		update_post_meta( $listing_id, self::META_KEY, array_slice( $history, -self::MAX_ENTRIES ) );
		self::$last_entry = $entry;
	}

	/** @return array[] Oldest first. */
	public static function get( $listing_id ) {
		$history = get_post_meta( $listing_id, self::META_KEY, true );
		return is_array( $history ) ? array_values( $history ) : array();
	}

	/**
	 * Labels of the fields the latest save in this request changed (for the "owner edited a live
	 * listing" email). Call right after CD_DB::save_details().
	 *
	 * @return string[]
	 */
	public static function last_changed_labels( $post_type ) {
		if ( ! self::$last_entry ) {
			return array();
		}
		$labels = self::labels( $post_type );
		return array_values( array_map( static fn( $key ) => $labels[ $key ] ?? $key, array_keys( self::$last_entry['changes'] ) ) );
	}

	/* ------------------------------------------------------------------ *
	 * Edit screen
	 * ------------------------------------------------------------------ */

	public static function add_metabox( $post_type ) {
		if ( ! CD_Directory_Types::is_registered( $post_type ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		add_meta_box( 'cd-field-history', __( 'Field history', 'city-directory' ), array( __CLASS__, 'render_metabox' ), $post_type, 'normal', 'low' );
	}

	/** How a stored value reads in the history: a checkbox as Yes/No, anything else as text. */
	protected static function display( $value, $key, array $fields ) {
		if ( '' === $value ) {
			return '—';
		}
		if ( ( isset( $fields[ $key ] ) && 'checkbox' === $fields[ $key ]['field_type'] ) || 'private_address' === $key ) {
			return '0' === $value ? __( 'No', 'city-directory' ) : __( 'Yes', 'city-directory' );
		}
		return mb_strimwidth( $value, 0, 120, '…' );
	}

	public static function render_metabox( WP_Post $post ) {
		$history = array_reverse( self::get( $post->ID ), true );
		if ( ! $history ) {
			echo '<p class="description">' . esc_html__( 'No changes to the address or custom fields have been saved yet. Each later save that changes them is listed here, and can be put back.', 'city-directory' ) . '</p>';
			return;
		}
		$labels = self::labels( $post->post_type );
		$fields = array();
		foreach ( CD_Custom_Fields::for_type( $post->post_type, false ) as $field ) {
			$fields[ $field['field_key'] ] = $field;
		}
		echo '<p class="description">' . esc_html__( 'The latest saves that changed the address or custom fields, newest first. "Restore" puts that save\'s earlier values back (and is itself recorded here).', 'city-directory' ) . '</p>';
		echo '<table class="widefat striped cd-field-history"><thead><tr><th>' . esc_html__( 'When', 'city-directory' ) . '</th><th>' . esc_html__( 'Who', 'city-directory' ) . '</th><th>' . esc_html__( 'Changes', 'city-directory' ) . '</th><th></th></tr></thead><tbody>';
		foreach ( $history as $index => $entry ) {
			$user = $entry['user'] ? get_userdata( (int) $entry['user'] ) : null;
			echo '<tr><td>' . esc_html( mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $entry['time'] ) ) . '</td>';
			echo '<td>' . esc_html( $user ? $user->display_name : __( 'System or import', 'city-directory' ) ) . '</td><td><ul class="cd-field-history-changes">';
			foreach ( $entry['changes'] as $key => $change ) {
				printf(
					'<li><strong>%s:</strong> <del>%s</del> → <ins>%s</ins></li>',
					esc_html( $labels[ $key ] ?? $key ),
					esc_html( self::display( $change['old'], $key, $fields ) ),
					esc_html( self::display( $change['new'], $key, $fields ) )
				);
			}
			$url = wp_nonce_url( admin_url( 'admin-post.php?action=cd_restore_field_history&post=' . $post->ID . '&entry=' . $index ), 'cd_restore_field_history_' . $post->ID );
			echo '</ul></td><td><a class="button button-small" href="' . esc_url( $url ) . '" onclick="return confirm(\'' . esc_js( __( 'Put back the values from before this save? Unsaved changes on this screen will be lost.', 'city-directory' ) ) . '\');">' . esc_html__( 'Restore', 'city-directory' ) . '</a></td></tr>';
		}
		echo '</tbody></table>';
	}

	public static function handle_restore() {
		$post_id = absint( $_GET['post'] ?? 0 );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to restore field values.', 'city-directory' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'cd_restore_field_history_' . $post_id );
		$post    = get_post( $post_id );
		$history = $post ? self::get( $post_id ) : array();
		$index   = absint( $_GET['entry'] ?? -1 );
		if ( ! $post || ! CD_Directory_Types::is_registered( $post->post_type ) || ! isset( $history[ $index ] ) ) {
			wp_die( esc_html__( 'That history entry was not found.', 'city-directory' ), '', array( 'response' => 404 ) );
		}
		// save_details() expects the whole set of fields, so start from what's stored now.
		$fields = (array) CD_DB::get_details( $post_id, $post->post_type );
		foreach ( $history[ $index ]['changes'] as $key => $change ) {
			$fields[ $key ] = '' === $change['old'] ? null : $change['old'];
		}
		CD_DB::save_details( $post_id, $post->post_type, $fields );
		wp_safe_redirect( add_query_arg( array( 'post' => $post_id, 'action' => 'edit', 'cd_restored' => 1 ), admin_url( 'post.php' ) ) );
		exit;
	}
}

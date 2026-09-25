<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var array $event_details */
$event_details = $event_details ?? array();
?>
<div class="cd-event-fields">
	<?php CD_Listing_Form::section_heading( __( 'Event Details', 'city-directory' ) ); ?>

	<?php CD_Listing_Form::open_row( __( 'Start Date', 'city-directory' ), array( 'for' => 'cd_event_start_date', 'required' => true ) ); ?>
		<input type="date" id="cd_event_start_date" name="cd_event_start_date" value="<?php echo esc_attr( CD_Events::split_date( $event_details['event_start'] ?? '' ) ); ?>" required />
	<?php CD_Listing_Form::close_row(); ?>

	<?php CD_Listing_Form::open_row( __( 'Start Time', 'city-directory' ), array( 'for' => 'cd_event_start_time' ) ); ?>
		<input type="time" id="cd_event_start_time" name="cd_event_start_time" value="<?php echo esc_attr( CD_Events::split_time( $event_details['event_start'] ?? '' ) ); ?>" />
	<?php CD_Listing_Form::close_row( __( 'Optional — leave blank for an all-day event.', 'city-directory' ) ); ?>

	<?php CD_Listing_Form::open_row( __( 'End Date', 'city-directory' ), array( 'for' => 'cd_event_end_date' ) ); ?>
		<input type="date" id="cd_event_end_date" name="cd_event_end_date" value="<?php echo esc_attr( CD_Events::split_date( $event_details['event_end'] ?? '' ) ); ?>" />
	<?php CD_Listing_Form::close_row( __( 'Optional.', 'city-directory' ) ); ?>

	<?php CD_Listing_Form::open_row( __( 'End Time', 'city-directory' ), array( 'for' => 'cd_event_end_time' ) ); ?>
		<input type="time" id="cd_event_end_time" name="cd_event_end_time" value="<?php echo esc_attr( CD_Events::split_time( $event_details['event_end'] ?? '' ) ); ?>" />
	<?php CD_Listing_Form::close_row( __( 'Optional.', 'city-directory' ) ); ?>

	<?php CD_Listing_Form::open_row( __( 'Repeats', 'city-directory' ), array( 'for' => 'cd_event_recurrence' ) ); ?>
		<select id="cd_event_recurrence" name="cd_event_recurrence">
			<option value="none" <?php selected( $event_details['event_recurrence'] ?? 'none', 'none' ); ?>><?php esc_html_e( 'Does not repeat', 'city-directory' ); ?></option>
			<option value="daily" <?php selected( $event_details['event_recurrence'] ?? '', 'daily' ); ?>><?php esc_html_e( 'Daily', 'city-directory' ); ?></option>
			<option value="weekly" <?php selected( $event_details['event_recurrence'] ?? '', 'weekly' ); ?>><?php esc_html_e( 'Weekly', 'city-directory' ); ?></option>
			<option value="monthly" <?php selected( $event_details['event_recurrence'] ?? '', 'monthly' ); ?>><?php esc_html_e( 'Monthly', 'city-directory' ); ?></option>
		</select>
	<?php CD_Listing_Form::close_row(); ?>

	<?php CD_Listing_Form::open_row( __( 'Repeat Until', 'city-directory' ), array( 'for' => 'cd_event_recurrence_until' ) ); ?>
		<input type="date" id="cd_event_recurrence_until" name="cd_event_recurrence_until" value="<?php echo esc_attr( $event_details['event_recurrence_until'] ?? '' ); ?>" />
	<?php CD_Listing_Form::close_row( __( 'Only used if the event repeats.', 'city-directory' ) ); ?>
</div>

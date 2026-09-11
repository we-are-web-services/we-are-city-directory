<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var array $event_details */
$event_details = $event_details ?? array();
?>
<fieldset class="cd-event-fields">
	<legend><?php esc_html_e( 'Event Details', 'city-directory' ); ?></legend>

	<label for="cd_event_start_date"><?php esc_html_e( 'Start Date', 'city-directory' ); ?></label>
	<input type="date" id="cd_event_start_date" name="cd_event_start_date" value="<?php echo esc_attr( CD_Events::split_date( $event_details['event_start'] ?? '' ) ); ?>" required />

	<label for="cd_event_start_time"><?php esc_html_e( 'Start Time (optional — leave blank for an all-day event)', 'city-directory' ); ?></label>
	<input type="time" id="cd_event_start_time" name="cd_event_start_time" value="<?php echo esc_attr( CD_Events::split_time( $event_details['event_start'] ?? '' ) ); ?>" />

	<label for="cd_event_end_date"><?php esc_html_e( 'End Date (optional)', 'city-directory' ); ?></label>
	<input type="date" id="cd_event_end_date" name="cd_event_end_date" value="<?php echo esc_attr( CD_Events::split_date( $event_details['event_end'] ?? '' ) ); ?>" />

	<label for="cd_event_end_time"><?php esc_html_e( 'End Time (optional)', 'city-directory' ); ?></label>
	<input type="time" id="cd_event_end_time" name="cd_event_end_time" value="<?php echo esc_attr( CD_Events::split_time( $event_details['event_end'] ?? '' ) ); ?>" />

	<label for="cd_event_recurrence"><?php esc_html_e( 'Repeats', 'city-directory' ); ?></label>
	<select id="cd_event_recurrence" name="cd_event_recurrence">
		<option value="none" <?php selected( $event_details['event_recurrence'] ?? 'none', 'none' ); ?>><?php esc_html_e( 'Does not repeat', 'city-directory' ); ?></option>
		<option value="daily" <?php selected( $event_details['event_recurrence'] ?? '', 'daily' ); ?>><?php esc_html_e( 'Daily', 'city-directory' ); ?></option>
		<option value="weekly" <?php selected( $event_details['event_recurrence'] ?? '', 'weekly' ); ?>><?php esc_html_e( 'Weekly', 'city-directory' ); ?></option>
		<option value="monthly" <?php selected( $event_details['event_recurrence'] ?? '', 'monthly' ); ?>><?php esc_html_e( 'Monthly', 'city-directory' ); ?></option>
	</select>

	<label for="cd_event_recurrence_until"><?php esc_html_e( 'Repeat Until (only used if repeating)', 'city-directory' ); ?></label>
	<input type="date" id="cd_event_recurrence_until" name="cd_event_recurrence_until" value="<?php echo esc_attr( $event_details['event_recurrence_until'] ?? '' ); ?>" />
</fieldset>

<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var string $post_type */
/** @var int $year */
/** @var int $month */
/** @var string $prev */
/** @var string $next */
/** @var string $month_label */
/** @var array $events */
/** @var int $first_weekday */
/** @var int $days_in_month */
/** @var string $today */

$day_labels = array(
	__( 'Sun', 'city-directory' ),
	__( 'Mon', 'city-directory' ),
	__( 'Tue', 'city-directory' ),
	__( 'Wed', 'city-directory' ),
	__( 'Thu', 'city-directory' ),
	__( 'Fri', 'city-directory' ),
	__( 'Sat', 'city-directory' ),
);
?>
<div class="cd-events-calendar">
	<div class="cd-calendar-nav">
		<a class="cd-calendar-prev" href="<?php echo esc_url( add_query_arg( array( 'cd_post_type' => $post_type, 'cd_month' => $prev ) ) ); ?>">&laquo; <?php esc_html_e( 'Prev', 'city-directory' ); ?></a>
		<h3 class="cd-calendar-title"><?php echo esc_html( $month_label ); ?></h3>
		<a class="cd-calendar-next" href="<?php echo esc_url( add_query_arg( array( 'cd_post_type' => $post_type, 'cd_month' => $next ) ) ); ?>"><?php esc_html_e( 'Next', 'city-directory' ); ?> &raquo;</a>
	</div>

	<table class="cd-calendar-grid">
		<thead>
			<tr>
				<?php foreach ( $day_labels as $label ) : ?>
					<th><?php echo esc_html( $label ); ?></th>
				<?php endforeach; ?>
			</tr>
		</thead>
		<tbody>
			<?php
			$day = 1;
			while ( $day <= $days_in_month ) :
				?>
				<tr>
					<?php
					for ( $col = 0; $col < 7; $col++ ) :
						if ( $day > $days_in_month || ( 1 === $day && $col < $first_weekday ) ) :
							?>
							<td class="cd-calendar-empty"></td>
							<?php
						else :
							$date_str    = sprintf( '%04d-%02d-%02d', $year, $month, $day );
							$day_events  = $events[ $date_str ] ?? array();
							$is_today    = $date_str === $today;
							?>
							<td class="cd-calendar-day<?php echo $is_today ? ' cd-calendar-today' : ''; ?>">
								<div class="cd-calendar-day-number"><?php echo esc_html( $day ); ?></div>
								<?php foreach ( $day_events as $event ) : ?>
									<a class="cd-calendar-event" href="<?php echo esc_url( $event['permalink'] ); ?>" title="<?php echo esc_attr( $event['title'] ); ?>"><?php echo esc_html( $event['title'] ); ?></a>
								<?php endforeach; ?>
							</td>
							<?php
							$day++;
						endif;
					endfor;
					?>
				</tr>
			<?php endwhile; ?>
		</tbody>
	</table>
</div>

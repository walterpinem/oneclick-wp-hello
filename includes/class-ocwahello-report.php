<?php
/**
 * The click report on the Analytics tab: figures, a line over time, and who, where and when.
 *
 * The drawing is an SVG made here, without a chart library. admin-report.js only adds
 * the tooltip, which reads the table under "Show the numbers".
 *
 * @package    OneClick_WP_Hello
 * @author     Walter Pinem
 * @link       https://walterpinem.com
 * @copyright  Copyright (c) 2019–2026, Walter Pinem
 * @license    https://www.gnu.org/licenses/gpl-3.0.html GNU General Public License v3.0
 * @since      1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class OCWAHELLO_Report
 */
class OCWAHELLO_Report {

	/** Periods to choose from, in days. Whole weeks, so that weekends are compared with weekends. */
	const PERIODS = array( 7, 28, 91 );

	/** How many pages are listed. */
	const PAGES = 5;

	/**
	 * The settings screen, which prints the cards.
	 *
	 * @var OCWAHELLO_Admin
	 */
	private $admin;

	/**
	 * Constructor.
	 *
	 * @param OCWAHELLO_Admin $admin The settings screen, for its cards and links.
	 */
	public function __construct( OCWAHELLO_Admin $admin ) {
		$this->admin = $admin;
	}

	// -----------------------------------------------------------------------
	// Numbers
	// -----------------------------------------------------------------------

	/**
	 * The clicks of the last days, today included, and of as many days before.
	 *
	 * @param  int $days Length of the period.
	 * @return array{
	 *     now: array<string,int|null>, before: int[], types: array<string,int>, agents: array<string,int>,
	 *     posts: array<int,int>, hours: array<int,array<int,int>>, since: string
	 * } "now" is per day, null for days before counting began. "before" is empty when counting began later than that.
	 *   "hours" is per weekday (0 is Sunday) and slot of two hours.
	 */
	public static function get( $days ) {
		$today = current_datetime()->setTime( 12, 0 );
		$list  = array();
		for ( $i = 2 * $days - 1; $i >= 0; $i-- ) {
			$list[ $today->modify( "-$i days" )->format( 'Y-m-d' ) ] = 0;
		}
		$dates = array_keys( $list );
		$from  = $dates[ $days ];
		$to    = end( $dates );
		// Not after today, which can happen when the time zone of the site changes.
		$since = min( (string) get_option( OCWAHELLO_Analytics::SINCE_KEY, $to ), $to );
		$from  = max( $from, $since );
		$hours = array();

		foreach ( OCWAHELLO_Analytics::sums( array( 'click_date', 'click_hour' ), $dates[0], $to ) as $row ) {
			$list[ $row['click_date'] ] += (int) $row['total'];
			if ( $row['click_date'] >= $from ) {
				$weekday                    = (int) gmdate( 'w', strtotime( $row['click_date'] . ' 12:00 UTC' ) );
				$slot                       = intdiv( (int) $row['click_hour'], 2 );
				$hours[ $weekday ][ $slot ] = ( $hours[ $weekday ][ $slot ] ?? 0 ) + (int) $row['total'];
			}
		}
		$now = array_slice( $list, $days );
		foreach ( $now as $day => $count ) {
			$now[ $day ] = $day < $since ? null : $count;
		}

		$types  = array();
		$agents = array();
		foreach ( OCWAHELLO_Analytics::sums( array( 'type', 'agent' ), $from, $to ) as $row ) {
			$types[ $row['type'] ]   = ( $types[ $row['type'] ] ?? 0 ) + (int) $row['total'];
			$agents[ $row['agent'] ] = ( $agents[ $row['agent'] ] ?? 0 ) + (int) $row['total'];
		}
		$posts = array_map( 'intval', array_column( OCWAHELLO_Analytics::sums( array( 'post_id' ), $from, $to ), 'total', 'post_id' ) );
		arsort( $agents );
		arsort( $posts );

		return array(
			'now'    => $now,
			'before' => $since > $dates[0] ? array() : array_values( array_slice( $list, 0, $days ) ),
			'types'  => $types,
			'agents' => $agents,
			'posts'  => $posts,
			'hours'  => $hours,
			'since'  => $since,
		);
	}

	// -----------------------------------------------------------------------
	// Screen
	// -----------------------------------------------------------------------

	/**
	 * Print the report.
	 *
	 * @param array<string,string> $types Kinds of buttons: key => label.
	 */
	public function render( array $types ) {
		$stats = OCWAHELLO_Analytics::get_stats();
		$all   = $stats['contact'] + array_sum( array_intersect_key( $stats, $types ) );
		$link  = ' <a href="' . $this->admin->tab_url( 'analytics', 'settings' ) . '">' . esc_html__( 'Open the settings', 'oneclick-whatsapp-hello' ) . '</a>';
		$on    = 'yes' === OCWAHELLO_Settings::get_instance()->get( 'analytics_enable' );

		if ( ! $on && ! $all ) {
			$this->admin->card_open( 'chart-area', __( 'Clicks', 'oneclick-whatsapp-hello' ) );
			$this->placeholder(
				__( 'Clicks are not counted yet', 'oneclick-whatsapp-hello' ),
				__( 'See which buttons, agents and pages bring you chats, and at what time.', 'oneclick-whatsapp-hello' ),
				'<a class="owh-button-primary" href="' . $this->admin->tab_url( 'analytics', 'settings' ) . '">' . esc_html__( 'Switch on counting', 'oneclick-whatsapp-hello' ) . '</a>'
			);
			$this->admin->card_close();
			return;
		}
		if ( ! $on ) {
			$this->admin->info( __( 'Counting is off, so new clicks are missing here.', 'oneclick-whatsapp-hello' ) . $link );
		}
		if ( ! get_option( OCWAHELLO_Analytics::SINCE_KEY ) ) {
			if ( $on ) {
				$this->admin->info( __( 'The report needs a table in the database, and it could not be made. Ask your host whether the database user may create tables. Until then clicks count in the total only.', 'oneclick-whatsapp-hello' ) );
			}
			$this->admin->card_open( 'chart-area', __( 'Clicks', 'oneclick-whatsapp-hello' ) );
			echo '<div class="owh-stats">';
			$this->stat( __( 'All time', 'oneclick-whatsapp-hello' ), number_format_i18n( $all ), __( 'since counting began', 'oneclick-whatsapp-hello' ) );
			echo '</div>';
			$this->admin->card_close();
			return;
		}

		$days = isset( $_GET['days'] ) ? absint( $_GET['days'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$days = in_array( $days, self::PERIODS, true ) ? $days : 28;
		$data = self::get( $days );

		echo '<div class="owh-report">';
		$this->render_bar( $days, $data );
		$this->admin->card_open( 'chart-area', __( 'Clicks', 'oneclick-whatsapp-hello' ) );
		$this->render_stats( $data, $all );
		$total = array_sum( $data['now'] );
		if ( $total ) {
			$this->render_chart( $days, $data );
		} else {
			$from = key( $data['now'] );
			$this->placeholder(
				$all ? __( 'No clicks in this period', 'oneclick-whatsapp-hello' ) : __( 'No clicks yet', 'oneclick-whatsapp-hello' ),
				! $all ? __( 'Click a WhatsApp button on your site, then reload this page.', 'oneclick-whatsapp-hello' )
					/* translators: %s: date */
					: ( $data['since'] > $from ? sprintf( __( 'Clicks from before %s have no date, so they are only in the total.', 'oneclick-whatsapp-hello' ), self::day( $data['since'], get_option( 'date_format' ) ) ) : '' )
			);
		}
		$this->admin->card_close();
		if ( $total ) {
			echo '<div class="owh-report__grid">';
			$this->render_lists( $data, $types, $total );
			$this->render_times( $data['hours'] );
			echo '</div>';
		}
		echo '</div>';
	}

	/**
	 * Print the dates and the choice of period.
	 *
	 * @param int   $days Length of the period.
	 * @param array $data See get().
	 */
	private function render_bar( $days, $data ) {
		$dates = array_keys( $data['now'] );
		if ( $data['before'] ) {
			/* translators: 1: first day, 2: last day, 3: number of days */
			$text = _n( '<strong>%1$s to %2$s</strong>, compared with the %3$s day before', '<strong>%1$s to %2$s</strong>, compared with the %3$s days before', $days, 'oneclick-whatsapp-hello' );
			$last = number_format_i18n( $days );
		} else {
			/* translators: 1: first day, 2: last day, 3: date */
			$text = __( '<strong>%1$s to %2$s</strong>. Counted per day since %3$s.', 'oneclick-whatsapp-hello' );
			$last = self::day( $data['since'], get_option( 'date_format' ) );
		}
		echo '<div class="owh-report__bar"><p class="owh-report__range">' . wp_kses( sprintf( $text, self::day( $dates[0], get_option( 'date_format' ) ), self::day( end( $dates ), get_option( 'date_format' ) ), $last ), array( 'strong' => array() ) ) . '</p>';
		echo '<nav class="owh-report__periods" aria-label="' . esc_attr__( 'Period', 'oneclick-whatsapp-hello' ) . '">';
		foreach ( self::PERIODS as $period ) {
			/* translators: %s: number of days */
			$label = 91 === $period ? __( '3 months', 'oneclick-whatsapp-hello' ) : sprintf( _n( '%s day', '%s days', $period, 'oneclick-whatsapp-hello' ), number_format_i18n( $period ) );
			echo '<a class="owh-report__period" href="' . $this->admin->tab_url( 'analytics', 'report' ) . '&#038;days=' . (int) $period . '"' . ( $days === $period ? ' aria-current="page"' : '' ) . '>' . esc_html( $label ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- tab_url() escapes
		}
		echo '</nav></div>';
	}

	/**
	 * Print the four figures.
	 *
	 * @param array $data See get().
	 * @param int   $all  All clicks ever counted.
	 */
	private function render_stats( $data, $all ) {
		$total   = array_sum( $data['now'] );
		$counted = array_filter( $data['now'], 'is_int' );
		$best    = max( $counted );
		$note    = '';
		$icon    = '';
		$each    = '';
		if ( $data['before'] ) {
			$before = array_sum( $data['before'] );
			$change = $before ? (int) round( ( $total - $before ) / $before * 100 ) : 0;
			/* translators: %s: number, of the period before */
			$each = sprintf( __( '%s before', 'oneclick-whatsapp-hello' ), number_format_i18n( $before / count( $data['before'] ), 1 ) );
			if ( ! $before ) {
				/* translators: %s: number, of the period before */
				$note = sprintf( __( '%s before', 'oneclick-whatsapp-hello' ), number_format_i18n( 0 ) );
			} elseif ( ! $change ) {
				/* translators: %s: number of clicks */
				$note = sprintf( __( 'About as many as before (%s)', 'oneclick-whatsapp-hello' ), number_format_i18n( $before ) );
			} else {
				$icon = $change > 0 ? 'up' : 'down';
				/* translators: 1: percentage, 2: number of clicks */
				$note = sprintf( $change > 0 ? __( '%1$s%% more than before (%2$s)', 'oneclick-whatsapp-hello' ) : __( '%1$s%% fewer than before (%2$s)', 'oneclick-whatsapp-hello' ), number_format_i18n( abs( $change ) ), number_format_i18n( $before ) );
			}
		}
		echo '<div class="owh-stats">';
		$this->stat( __( 'Clicks', 'oneclick-whatsapp-hello' ), number_format_i18n( $total ), $note, $icon );
		$this->stat( __( 'Per day', 'oneclick-whatsapp-hello' ), number_format_i18n( $total / count( $counted ), 1 ), $each );
		$this->stat( __( 'Best day', 'oneclick-whatsapp-hello' ), $best ? self::day( array_search( $best, $counted, true ) ) : '-', $best ? self::clicks( $best ) : '' );
		$this->stat( __( 'All time', 'oneclick-whatsapp-hello' ), number_format_i18n( $all ), __( 'since counting began', 'oneclick-whatsapp-hello' ) );
		echo '</div>';
	}

	/**
	 * Print one figure.
	 *
	 * @param string $label What it is.
	 * @param string $value The figure.
	 * @param string $note  Small text below.
	 * @param string $icon  "up", "down" or empty.
	 */
	private function stat( $label, $value, $note = '', $icon = '' ) {
		echo '<div class="owh-stat"><span class="owh-stat__label">' . esc_html( $label ) . '</span><span class="owh-stat__value">' . esc_html( $value ) . '</span>';
		if ( '' !== $note ) {
			echo '<span class="owh-stat__note">' . ( $icon ? '<span class="dashicons dashicons-arrow-' . esc_attr( $icon ) . '-alt owh-stat__' . esc_attr( $icon ) . '" aria-hidden="true"></span> ' : '' ) . esc_html( $note ) . '</span>';
		}
		echo '</div>';
	}

	/**
	 * Print what stands in place of the chart when there is nothing to draw.
	 *
	 * @param string $title Heading.
	 * @param string $text  One sentence, or empty.
	 * @param string $link  Optional button, escaped.
	 */
	private function placeholder( $title, $text, $link = '' ) {
		echo '<div class="owh-report__none"><span class="dashicons dashicons-chart-area" aria-hidden="true"></span><strong>' . esc_html( $title ) . '</strong>' . ( $text ? '<span>' . esc_html( $text ) . '</span>' : '' ) . $link . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Print the chart and the table with its numbers. A point is a day, or a week when the period is
	 * three months: day by day, the dips of thirteen weekends would hide where the line goes.
	 *
	 * @param int   $days Length of the period.
	 * @param array $data See get().
	 */
	private function render_chart( $days, $data ) {
		$weekly = $days > 28;
		$labels = array_map( array( __CLASS__, 'day' ), array_keys( $data['now'] ) );
		$names  = $labels;
		$now    = array_values( $data['now'] );
		$before = $data['before'];
		if ( $weekly ) {
			$labels = array();
			$names  = array_map(
				static function ( $week ) use ( &$labels ) {
					$labels[] = $week[0];
					/* translators: 1: first day, 2: last day */
					return sprintf( __( '%1$s to %2$s', 'oneclick-whatsapp-hello' ), $week[0], $week[6] );
				},
				array_chunk( $names, 7 )
			);
			$now    = array_map(
				static function ( $week ) {
					return is_int( $week[6] ) ? array_sum( $week ) : null;
				},
				array_chunk( $now, 7 )
			);
			$before = array_map( 'array_sum', array_chunk( $before, 7 ) );
		}
		$points = count( $now );
		$now    = array_filter( $now, 'is_int' ); // Keeps the place of each point.
		$most   = max( array_merge( $now, $before ) );
		$best   = array_search( max( $now ), $now, true );
		$title  = $weekly ? __( 'Clicks per week', 'oneclick-whatsapp-hello' ) : __( 'Clicks per day', 'oneclick-whatsapp-hello' );
		/* translators: %s: number of days */
		$old = sprintf( _n( 'The %s day before', 'The %s days before', $days, 'oneclick-whatsapp-hello' ), number_format_i18n( $days ) );

		// Steps of 1, 2 or 5, 10, 20 or 50 and so on, at most five lines.
		for ( $size = 1, $step = 1; $most / $step > 4; $size *= 10 ) {
			foreach ( array( 1, 2, 5 ) as $digit ) {
				$step = $digit * $size;
				if ( $most / $step <= 4 ) {
					break;
				}
			}
		}
		$top  = $step * max( 3, (int) ceil( $most / $step ) );
		$x    = static function ( $point ) use ( $points ) {
			return self::number( $point / ( $points - 1 ) * 100 );
		};
		$y    = static function ( $count ) use ( $top ) {
			return self::number( 100 - $count / $top * 100 );
		};
		$line = static function ( $counts ) use ( $x, $y ) {
			$pairs = array();
			foreach ( $counts as $point => $count ) {
				$pairs[] = $x( $point ) . ',' . $y( $count );
			}
			return implode( ' ', $pairs );
		};

		echo '<div class="owh-chart__head"><h3>' . esc_html( $title ) . '</h3>';
		if ( $before ) {
			echo '<ul class="owh-legend"><li><span class="owh-legend__key"></span>' . esc_html__( 'This period', 'oneclick-whatsapp-hello' ) . '</li><li><span class="owh-legend__key owh-legend__key--before"></span>' . esc_html( $old ) . '</li></ul>';
		}
		echo '</div>';
		// The drawing stretches to any width. Texts and dots are HTML on top of it, so they keep their size.
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- $x(), $y() and $line() return numbers
		echo '<div class="owh-chart" style="--owh-axis:' . (int) mb_strlen( number_format_i18n( $top ) ) . 'ch"><div class="owh-chart__plot" role="img" aria-label="' . esc_attr( $title . '. ' . __( 'The table below has the numbers.', 'oneclick-whatsapp-hello' ) ) . '">';
		echo '<svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">';
		for ( $tick = 0; $tick <= $top; $tick += $step ) {
			echo '<line class="owh-chart__grid' . ( $tick ? '' : ' owh-chart__grid--base' ) . '" x1="0" x2="100" y1="' . $y( $tick ) . '" y2="' . $y( $tick ) . '"/>';
		}
		echo '<polygon class="owh-chart__area" points="' . $x( key( $now ) ) . ',100 ' . $line( $now ) . ' 100,100"/>';
		if ( $before ) {
			echo '<polyline class="owh-chart__line owh-chart__line--before" points="' . $line( $before ) . '"/>';
		}
		echo '<polyline class="owh-chart__line" points="' . $line( $now ) . '"/></svg>';
		for ( $tick = 0; $tick <= $top; $tick += $step ) {
			echo '<b class="owh-chart__y" style="top:' . $y( $tick ) . '%">' . esc_html( number_format_i18n( $tick ) ) . '</b>';
		}
		// Seven dates, from the last point back.
		for ( $point = $points - 1; $point >= 0; $point -= intdiv( $points, 6 ) ) {
			echo '<span class="owh-chart__x" style="left:' . $x( $point ) . '%">' . esc_html( $labels[ $point ] ) . '</span>';
		}
		echo '<i class="owh-chart__dot" style="left:' . $x( $best ) . '%;top:' . $y( $now[ $best ] ) . '%"></i><b class="owh-chart__peak" style="left:' . $x( $best ) . '%;top:' . $y( $now[ $best ] ) . '%">' . esc_html( number_format_i18n( $now[ $best ] ) ) . '</b></div></div>';

		echo '<details class="owh-report__numbers"><summary>' . esc_html__( 'Show the numbers', 'oneclick-whatsapp-hello' ) . '</summary><div class="owh-report__scroll" tabindex="0" role="region" aria-label="' . esc_attr( $title ) . '">';
		echo '<table class="widefat striped owh-counts"><thead><tr><th scope="col">' . ( $weekly ? esc_html__( 'Week', 'oneclick-whatsapp-hello' ) : esc_html__( 'Day', 'oneclick-whatsapp-hello' ) ) . '</th><th scope="col">' . esc_html__( 'Clicks', 'oneclick-whatsapp-hello' ) . '</th>' . ( $before ? '<th scope="col">' . esc_html( $old ) . '</th>' : '' ) . '</tr></thead><tbody>';
		foreach ( $now as $point => $count ) {
			// The tooltip takes its texts from here.
			echo '<tr data-x="' . $x( $point ) . '" data-clicks="' . esc_attr( self::clicks( $count ) ) . '"' . ( $before ? ' data-before="' . esc_attr( $old . ': ' . number_format_i18n( $before[ $point ] ) ) . '"' : '' ) . '><th scope="row">' . esc_html( $names[ $point ] ) . '</th><td>' . esc_html( number_format_i18n( $count ) ) . '</td>' . ( $before ? '<td>' . esc_html( number_format_i18n( $before[ $point ] ) ) . '</td>' : '' ) . '</tr>';
		}
		echo '</tbody></table></div></details>';
		// phpcs:enable
	}

	/**
	 * Print the cards By button, By agent and Top pages.
	 *
	 * @param array                $data  See get().
	 * @param array<string,string> $types Kinds of buttons: key => label.
	 * @param int                  $total Clicks in the period, more than 0.
	 */
	private function render_lists( $data, $types, $total ) {
		foreach ( array_diff_key( $data['types'], $types ) as $type => $count ) { // Saved buttons with clicks.
			$button             = OCWAHELLO_Buttons::get( (int) substr( $type, 10 ) );
			$types['shortcode'] = __( 'Other shortcode buttons', 'oneclick-whatsapp-hello' );
			/* translators: %d: number of the button */
			$types[ $type ] = $button ? OCWAHELLO_Buttons::label( $button ) : sprintf( __( 'Deleted button (%d)', 'oneclick-whatsapp-hello' ), substr( $type, 10 ) );
		}
		$rows = array();
		foreach ( $types as $type => $label ) {
			$rows[] = array( esc_html( $label ), $data['types'][ $type ] ?? 0 );
		}
		usort(
			$rows,
			static function ( $a, $b ) {
				return $b[1] - $a[1];
			}
		);
		$this->bars( 'format-chat', __( 'By button', 'oneclick-whatsapp-hello' ), $rows, $total );

		$rows = array();
		foreach ( $data['agents'] as $name => $count ) {
			if ( '' !== $name ) {
				$rows[] = array( esc_html( $name ), $count );
			}
		}
		if ( $rows ) {
			if ( isset( $data['agents'][''] ) ) {
				$rows[] = array( esc_html__( 'No agent', 'oneclick-whatsapp-hello' ), $data['agents'][''] );
			}
			$this->bars( 'groups', __( 'By agent', 'oneclick-whatsapp-hello' ), $rows, $total );
		}

		$rows = array();
		foreach ( array_slice( $data['posts'], 0, self::PAGES, true ) as $id => $count ) {
			$post = $id ? get_post( $id ) : null;
			if ( $post ) {
				$name = wp_strip_all_tags( get_the_title( $post ) );
				$name = '<a href="' . esc_url( get_permalink( $post ) ) . '">' . esc_html( '' !== $name ? $name : __( '(no title)', 'oneclick-whatsapp-hello' ) ) . '</a>';
			} else {
				/* translators: %d: ID of a post or page */
				$name = $id ? esc_html( sprintf( __( 'Deleted page (%d)', 'oneclick-whatsapp-hello' ), $id ) ) : esc_html__( 'Other pages, such as archives and search', 'oneclick-whatsapp-hello' );
			}
			$rows[] = array( $name, $count );
		}
		$this->bars( 'admin-page', __( 'Top pages', 'oneclick-whatsapp-hello' ), $rows, $total );
	}

	/**
	 * Print a card with a bar for each row.
	 *
	 * @param string                       $icon  Dashicon name without "dashicons-".
	 * @param string                       $title Heading.
	 * @param array<int,array{string,int}> $rows  Escaped name and clicks.
	 * @param int                          $total 100 percent.
	 */
	private function bars( $icon, $title, $rows, $total ) {
		$most = max( array_merge( array( 1 ), array_column( $rows, 1 ) ) ); // Someone may reset the counts while this runs.
		$this->admin->card_open( $icon, $title );
		echo '<ul class="owh-bars">';
		foreach ( $rows as list( $name, $count ) ) {
			$share = (int) round( $count / $total * 100 );
			/* translators: %s: share of the clicks, a whole number or "<1" */
			$share = sprintf( __( '%s%%', 'oneclick-whatsapp-hello' ), $count && ! $share ? '<1' : number_format_i18n( $share ) );
			echo '<li><span class="owh-bars__name">' . $name . '</span><span class="owh-bars__n">' . esc_html( number_format_i18n( $count ) ) . '</span><span class="owh-bars__share">' . esc_html( $share ) . '</span><span class="owh-bars__track" aria-hidden="true"><i style="width:' . self::number( $count / $most * 100 ) . '%"></i></span></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</ul>';
		$this->admin->card_close();
	}

	/**
	 * Print the card Busiest times.
	 *
	 * @param array<int,array<int,int>> $hours Clicks per weekday and slot of two hours, at least one.
	 */
	private function render_times( $hours ) {
		global $wp_locale;
		$format = get_option( 'time_format' );
		$time   = static function ( $slot, $format ) {
			return wp_date( $format, $slot * 2 * HOUR_IN_SECONDS, new DateTimeZone( 'UTC' ) );
		};
		$most   = max( array_map( 'max', $hours ) );

		$this->admin->card_open( 'clock', __( 'Busiest times', 'oneclick-whatsapp-hello' ) );
		echo '<table class="owh-heat"><thead><tr><td></td>';
		$short = false === stripos( $format, 'a' ) ? 'H' : 'ga';
		for ( $slot = 0; $slot < 12; $slot++ ) {
			echo '<th scope="col">' . esc_html( $time( $slot, $short ) ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		$busiest = '';
		for ( $i = 0; $i < 7; $i++ ) {
			$weekday = ( (int) get_option( 'start_of_week' ) + $i ) % 7;
			$name    = $wp_locale->get_weekday( $weekday );
			echo '<tr><th scope="row">' . esc_html( $wp_locale->get_weekday_abbrev( $name ) ) . '</th>';
			for ( $slot = 0; $slot < 12; $slot++ ) {
				$count = $hours[ $weekday ][ $slot ] ?? 0;
				/* translators: 1: weekday, 2: start time, 3: end time */
				$when = sprintf( __( '%1$s, %2$s to %3$s', 'oneclick-whatsapp-hello' ), $name, $time( $slot, $format ), $time( $slot + 1, $format ) );
				if ( ! $busiest && $most === $count ) {
					$busiest = $when;
				}
				echo '<td class="owh-heat__level-' . (int) ceil( $count / $most * 5 ) . '" title="' . esc_attr( $when . ': ' . self::clicks( $count ) ) . '"><span class="screen-reader-text">' . esc_html( number_format_i18n( $count ) ) . '</span></td>';
			}
			echo '</tr>';
		}
		echo '</tbody></table><div class="owh-heat__foot"><p>' . sprintf( /* translators: %s: weekday and times */ esc_html__( 'Most clicks: %s', 'oneclick-whatsapp-hello' ), '<strong>' . esc_html( $busiest ) . '</strong>' ) . '</p><span class="owh-heat__scale" aria-hidden="true">' . esc_html_x( 'Fewer', 'clicks, at the light end of a color scale', 'oneclick-whatsapp-hello' );
		for ( $level = 0; $level <= 5; $level++ ) {
			echo '<i class="owh-heat__level-' . (int) $level . '"></i>';
		}
		echo esc_html_x( 'More', 'clicks, at the dark end of a color scale', 'oneclick-whatsapp-hello' ) . '</span></div>';
		$this->admin->card_close();
	}

	// -----------------------------------------------------------------------
	// Texts
	// -----------------------------------------------------------------------

	/**
	 * A number of clicks in words.
	 *
	 * @param  int $count Number.
	 * @return string
	 */
	private static function clicks( $count ) {
		/* translators: %s: number of clicks */
		return sprintf( _n( '%s click', '%s clicks', $count, 'oneclick-whatsapp-hello' ), number_format_i18n( $count ) );
	}

	/**
	 * A day in the language of the site.
	 *
	 * @param  string $day    As Y-m-d.
	 * @param  string $format Date format. By default a short one.
	 * @return string
	 */
	private static function day( $day, $format = '' ) {
		if ( ! $format ) {
			/* translators: short date in a chart, see https://www.php.net/manual/datetime.format.php */
			$format = __( 'M j', 'oneclick-whatsapp-hello' );
		}
		return wp_date( $format, strtotime( $day . ' 12:00 UTC' ), new DateTimeZone( 'UTC' ) );
	}

	/**
	 * A number for CSS and SVG: always with a point, whatever the locale of PHP.
	 *
	 * @param  float $number Number.
	 * @return string
	 */
	private static function number( $number ) {
		return number_format( $number, 2, '.', '' );
	}
}

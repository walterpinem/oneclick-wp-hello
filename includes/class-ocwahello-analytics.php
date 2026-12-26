<?php
/**
 * Click analytics for OneClick WP Hello.
 *
 * Counts button clicks via a lightweight REST API endpoint.  Optionally
 * fires GA4 and Facebook Pixel events (handled client-side in
 * ocwahello-analytics.js).  OCWAHELLO_Report draws the counts.
 *
 * Storage:
 *   {prefix}ocwahello_clicks — clicks per day, hour, kind of button, agent and page
 *   ocwahello_clicks_since   — the day the table was made; not there: no table
 *   ocwahello_stats          — totals without a date: from before the table, or while there is none
 *
 * REST endpoint:
 *   POST /wp-json/ocwahello/v1/track
 *   Body: { type: 'shortcode'|'floating'|'agent'|'share', agent: string (optional), post: int (optional) }
 *   Auth: public (no nonce — compatible with page caching)
 *
 * @package    OneClick_WP_Hello
 * @author     Walter Pinem
 * @link       https://walterpinem.me
 * @copyright  Copyright (c) 2019–2026, Walter Pinem
 * @license    https://www.gnu.org/licenses/gpl-3.0.html GNU General Public License v3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class OCWAHELLO_Analytics
 */
class OCWAHELLO_Analytics {

	/** WordPress option key for click stats. */
	const STATS_KEY = 'ocwahello_stats';

	/** Option key for the day on which counting per day began. */
	const SINCE_KEY = 'ocwahello_clicks_since';

	/** @var OCWAHELLO_Settings */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param OCWAHELLO_Settings $settings Settings instance.
	 */
	public function __construct( OCWAHELLO_Settings $settings ) {
		$this->settings = $settings;

		add_action( 'rest_api_init', array( $this, 'register_rest_route' ) );
		add_action( 'wp_dashboard_setup', array( $this, 'register_dashboard_widget' ) );
		add_action( 'admin_init', array( $this, 'maybe_install' ) );
		add_filter( 'wpmu_drop_tables', array( $this, 'drop_with_site' ) );
	}

	// -----------------------------------------------------------------------
	// Table
	// -----------------------------------------------------------------------

	/**
	 * Name of the table on this site.
	 *
	 * @return string
	 */
	private static function table() {
		return $GLOBALS['wpdb']->prefix . 'ocwahello_clicks';
	}

	/**
	 * Whether the table is there.
	 *
	 * @return bool
	 */
	private static function table_exists() {
		global $wpdb;
		return (bool) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( self::table() ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/** Make the table on the first admin page after counting is switched on, never while a visitor waits. */
	public function maybe_install() {
		if ( 'yes' !== $this->settings->get( 'analytics_enable' ) || get_option( self::SINCE_KEY ) || wp_doing_ajax() ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$suppress = $wpdb->suppress_errors(); // The report says it when there is no table.
		// shortcut: rows are kept for good, move old ones into the totals once a site reports a large table.
		dbDelta(
			'CREATE TABLE ' . self::table() . " (
  click_date date NOT NULL,
  click_hour tinyint(3) unsigned NOT NULL,
  type varchar(20) NOT NULL,
  agent varchar(100) NOT NULL,
  post_id bigint(20) unsigned NOT NULL,
  clicks int(10) unsigned NOT NULL,
  PRIMARY KEY  (click_date,click_hour,type,agent,post_id)
) {$wpdb->get_charset_collate()};"
		);
		if ( self::table_exists() ) {
			// Rows from earlier are there when only the option got lost.
			$first = $wpdb->get_var( $wpdb->prepare( 'SELECT MIN(click_date) FROM %i', self::table() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			update_option( self::SINCE_KEY, $first ? $first : current_datetime()->format( 'Y-m-d' ) );
		}
		$wpdb->suppress_errors( $suppress );
	}

	/**
	 * On a network, the table goes with its site.
	 *
	 * @param  string[] $tables Tables to drop.
	 * @return string[]
	 */
	public function drop_with_site( $tables ) {
		$tables[] = self::table();
		return $tables;
	}

	/**
	 * Add one click to the table.
	 *
	 * @param  string $type    Kind of button. A saved button has its number behind it: shortcode-3.
	 * @param  string $agent   Name of the agent, or empty.
	 * @param  int    $post_id The post or page with the button, or 0.
	 * @return bool Whether it was counted.
	 */
	private static function store( $type, $agent, $post_id ) {
		if ( ! get_option( self::SINCE_KEY ) ) {
			return false;
		}
		global $wpdb;
		$now      = current_datetime();
		$suppress = $wpdb->suppress_errors();
		// One statement, so that two clicks at the same moment both count.
		$done = $wpdb->query(
			$wpdb->prepare( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				'INSERT INTO %i (click_date, click_hour, type, agent, post_id, clicks) VALUES (%s, %d, %s, %s, %d, 1) ON DUPLICATE KEY UPDATE clicks = clicks + 1',
				self::table(),
				$now->format( 'Y-m-d' ),
				$now->format( 'G' ),
				$type,
				mb_substr( $agent, 0, 100 ),
				$post_id
			)
		);
		if ( false === $done && ! self::table_exists() ) {
			delete_option( self::SINCE_KEY ); // Lost, for example in a move to another host. The next admin page makes it again.
		}
		$wpdb->suppress_errors( $suppress );
		return false !== $done;
	}

	/**
	 * Add up the clicks of a period.
	 *
	 * @param  string[] $columns Columns of the table to group by.
	 * @param  string   $from    First day, as Y-m-d.
	 * @param  string   $to      Last day.
	 * @return array<int,array<string,string>> Rows with the columns and "total".
	 */
	public static function sums( array $columns, $from = '1000-01-01', $to = '9999-12-31' ) {
		if ( ! get_option( self::SINCE_KEY ) ) {
			return array();
		}
		global $wpdb;
		$list = implode( ', ', $columns );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- column names from this plugin's own code
		return (array) $wpdb->get_results( $wpdb->prepare( "SELECT $list, SUM(clicks) AS total FROM %i WHERE click_date BETWEEN %s AND %s GROUP BY $list", self::table(), $from, $to ), ARRAY_A );
	}

	// -----------------------------------------------------------------------
	// REST endpoint
	// -----------------------------------------------------------------------

	/** Register the tracking REST route. */
	public function register_rest_route() {
		register_rest_route(
			'ocwahello/v1',
			'/track',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'handle_track' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'type'   => array(
						'required'          => true,
						'sanitize_callback' => 'sanitize_key',
						'validate_callback' => static function ( $v ) {
							return in_array( $v, array( 'shortcode', 'floating', 'agent', 'share' ), true );
						},
					),
					'agent'  => array(
						'required'          => false,
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'post'   => array(
						'required'          => false,
						'default'           => 0,
						'sanitize_callback' => 'absint',
					),
					'button' => array(
						'required'          => false,
						'default'           => 0,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);
	}

	/**
	 * Handle a tracking request.
	 *
	 * @param  WP_REST_Request $request REST request object.
	 * @return WP_REST_Response
	 */
	public function handle_track( WP_REST_Request $request ) {
		if ( 'yes' !== $this->settings->get( 'analytics_enable' ) ) {
			return new WP_REST_Response( array( 'ok' => false ), 200 );
		}

		// Rate limit: max 30 tracking calls per IP per hour to prevent click inflation.
		$ip     = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$ip_key = 'ocwahello_rl_' . wp_hash( $ip ); // With the site's own salt, so that the address can't be looked up.
		$count  = (int) get_transient( $ip_key );
		if ( $count >= 30 ) {
			return new WP_REST_Response(
				array(
					'ok'    => false,
					'error' => 'rate_limited',
				),
				429
			);
		}
		set_transient( $ip_key, $count + 1, HOUR_IN_SECONDS );

		$type  = $request->get_param( 'type' );
		$agent = (string) $request->get_param( 'agent' );
		$post  = $request->get_param( 'post' );
		$saved = 'shortcode' === $type ? OCWAHELLO_Buttons::get( $request->get_param( 'button' ) ) : null;

		// Only names and pages that exist, so that nobody can fill the counts with made-up ones.
		if ( 'share' === $type || ! in_array( $agent, array_column( OCWAHELLO_Agents::get_all(), 'name' ), true ) ) {
			$agent = '';
		}
		if ( ! $post || ! is_post_publicly_viewable( $post ) ) {
			$post = 0;
		}

		if ( ! self::store( $saved ? 'shortcode-' . $saved['id'] : $type, $agent, $post ) ) {
			$stats = self::undated();
			++$stats[ $type ];
			if ( $saved ) {
				$stats['buttons'][ $saved['id'] ] = ( $stats['buttons'][ $saved['id'] ] ?? 0 ) + 1;
			}
			if ( '' !== $agent ) {
				$stats['agents'][ $agent ] = ( $stats['agents'][ $agent ] ?? 0 ) + 1;
			}
			update_option( self::STATS_KEY, $stats );
		}

		return new WP_REST_Response( array( 'ok' => true ), 200 );
	}

	// -----------------------------------------------------------------------
	// Stats helpers
	// -----------------------------------------------------------------------

	/**
	 * Totals without a date: from before the table, or counted while there is none.
	 *
	 * @return array{ shortcode: int, floating: int, agent: int, share: int, agents: array<string,int>, buttons: array<int,int>, contact: int }
	 */
	private static function undated() {
		$stats = get_option( self::STATS_KEY, array() );
		return wp_parse_args(
			is_array( $stats ) ? $stats : array(),
			array(
				'shortcode' => 0,
				'floating'  => 0,
				'agent'     => 0,
				'share'     => 0,
				'agents'    => array(),
				'buttons'   => array(),
				// Legacy key — kept so pre-upgrade counts are not lost.
				'contact'   => 0,
			)
		);
	}

	/**
	 * All clicks ever counted, per kind of button, per agent and per saved button. The saved ones are in "shortcode" too.
	 *
	 * @return array{ shortcode: int, floating: int, agent: int, share: int, agents: array<string,int>, buttons: array<int,int>, contact: int }
	 */
	public static function get_stats() {
		$stats = self::undated();
		foreach ( self::sums( array( 'type', 'agent' ) ) as $row ) {
			list( $type, $button ) = explode( '-', $row['type'] . '-' );
			$stats[ $type ]       += (int) $row['total'];
			if ( $button ) {
				$stats['buttons'][ $button ] = ( $stats['buttons'][ $button ] ?? 0 ) + (int) $row['total'];
			}
			if ( '' !== $row['agent'] ) {
				$stats['agents'][ $row['agent'] ] = ( $stats['agents'][ $row['agent'] ] ?? 0 ) + (int) $row['total'];
			}
		}
		return $stats;
	}

	/** Reset all stats. */
	public static function reset_stats() {
		delete_option( self::STATS_KEY );
		if ( get_option( self::SINCE_KEY ) ) {
			global $wpdb;
			$wpdb->query( $wpdb->prepare( 'DELETE FROM %i', self::table() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			update_option( self::SINCE_KEY, current_datetime()->format( 'Y-m-d' ) );
		}
	}

	/** Delete stats on uninstall. */
	public static function delete_all() {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', self::table() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		delete_option( self::STATS_KEY );
		delete_option( self::SINCE_KEY );
	}

	// -----------------------------------------------------------------------
	// Dashboard widget
	// -----------------------------------------------------------------------

	/** Register the dashboard widget. */
	public function register_dashboard_widget() {
		if ( 'yes' !== $this->settings->get( 'analytics_dashboard_widget' ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		wp_add_dashboard_widget(
			'ocwahello_stats_widget',
			esc_html__( 'OneClick WP Hello: clicks', 'oneclick-whatsapp-hello' ),
			array( $this, 'render_dashboard_widget' )
		);
	}

	/** Render the dashboard widget content. */
	public function render_dashboard_widget() {
		$stats = self::get_stats();
		$rows  = array(
			esc_html__( 'Shortcode button', 'oneclick-whatsapp-hello' ) => $stats['shortcode'],
			esc_html__( 'Floating button', 'oneclick-whatsapp-hello' ) => $stats['floating'],
			esc_html__( 'Agent popup', 'oneclick-whatsapp-hello' ) => $stats['agent'],
			esc_html__( 'Share button', 'oneclick-whatsapp-hello' ) => $stats['share'],
		);
		?>
		<table style="width:100%;border-collapse:collapse">
			<?php foreach ( $rows as $label => $count ) : ?>
			<tr>
				<td style="padding:5px 0;font-weight:600"><?php echo $label; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- already escaped above ?></td>
				<td style="padding:5px 0;text-align:end;font-size:18px;font-weight:700"><?php echo esc_html( number_format_i18n( $count ) ); ?></td>
			</tr>
			<?php endforeach; ?>

			<?php if ( $stats['contact'] > 0 ) : ?>
			<tr>
				<td style="padding:5px 0;font-weight:600;color:#646970"><?php esc_html_e( 'Clicks from before version 1.0.0', 'oneclick-whatsapp-hello' ); ?></td>
				<td style="padding:5px 0;text-align:end;color:#646970"><?php echo esc_html( number_format_i18n( $stats['contact'] ) ); ?></td>
			</tr>
			<?php endif; ?>

			<?php if ( ! empty( $stats['agents'] ) ) : ?>
			<tr><td colspan="2"><hr style="margin:8px 0"></td></tr>
			<tr><td colspan="2" style="font-weight:600;padding-bottom:4px"><?php esc_html_e( 'Per-agent clicks', 'oneclick-whatsapp-hello' ); ?></td></tr>
				<?php foreach ( $stats['agents'] as $name => $count ) : ?>
			<tr>
				<td style="padding:3px 0;padding-inline-start:12px"><?php echo esc_html( $name ); ?></td>
				<td style="padding:3px 0;text-align:end;font-weight:600"><?php echo esc_html( number_format_i18n( $count ) ); ?></td>
			</tr>
			<?php endforeach; ?>
			<?php endif; ?>
		</table>
		<p style="margin-top:12px">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=whatsapp-hello&tab=analytics' ) ); ?>">
				<?php esc_html_e( 'Open the click report', 'oneclick-whatsapp-hello' ); ?>
			</a>
		</p>
		<?php
	}
}

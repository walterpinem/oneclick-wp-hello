<?php
/**
 * Click analytics for OneClick WP Hello.
 *
 * Tracks button clicks via a lightweight REST API endpoint and stores
 * counts in wp_options.  Optionally fires GA4 and Facebook Pixel events
 * (handled client-side in ocwahello-analytics.js).
 *
 * Storage:
 *   ocwahello_stats  — array { contact: int, share: int, agents: array<string,int> }
 *
 * REST endpoint:
 *   POST /wp-json/ocwahello/v1/track
 *   Body: { type: 'contact'|'share', agent: string (optional) }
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

	/** @var OCWAHELLO_Settings */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param OCWAHELLO_Settings $settings Settings instance.
	 */
	public function __construct( OCWAHELLO_Settings $settings ) {
		$this->settings = $settings;

		add_action( 'rest_api_init',      array( $this, 'register_rest_route' ) );
		add_action( 'wp_dashboard_setup', array( $this, 'register_dashboard_widget' ) );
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
					'type'  => array(
						'required'          => true,
						'sanitize_callback' => 'sanitize_key',
						'validate_callback' => static function ( $v ) {
							return in_array( $v, array( 'shortcode', 'floating', 'agent', 'share' ), true );
						},
					),
					'agent' => array(
						'required'          => false,
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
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
		$ip      = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$ip_key  = 'ocwahello_rl_' . wp_hash( $ip ); // With the site's own salt, so that the address can't be looked up.
		$count   = (int) get_transient( $ip_key );
		if ( $count >= 30 ) {
			return new WP_REST_Response( array( 'ok' => false, 'error' => 'rate_limited' ), 429 );
		}
		set_transient( $ip_key, $count + 1, HOUR_IN_SECONDS );

		$type  = $request->get_param( 'type' );
		$agent = $request->get_param( 'agent' );

		$stats = $this->get_stats();

		if ( in_array( $type, array( 'shortcode', 'floating', 'agent' ), true ) ) {
			$stats[ $type ] = ( $stats[ $type ] ?? 0 ) + 1;
			// Track per-agent breakdown for floating (single-agent) and agent popup clicks.
			if ( '' !== (string) $agent && in_array( $agent, array_column( OCWAHELLO_Agents::get_all(), 'name' ), true ) ) {
				$stats['agents'][ $agent ] = ( $stats['agents'][ $agent ] ?? 0 ) + 1;
			}
		} elseif ( 'share' === $type ) {
			$stats['share'] = ( $stats['share'] ?? 0 ) + 1;
		}

		update_option( self::STATS_KEY, $stats );

		return new WP_REST_Response( array( 'ok' => true ), 200 );
	}

	// -----------------------------------------------------------------------
	// Stats helpers
	// -----------------------------------------------------------------------

	/**
	 * Return the current stats array, initialising defaults if needed.
	 *
	 * @return array{ contact: int, share: int, agents: array<string,int> }
	 */
	public static function get_stats() {
		$stats = get_option( self::STATS_KEY, array() );
		return wp_parse_args(
			is_array( $stats ) ? $stats : array(),
			array(
				'shortcode' => 0,
				'floating'  => 0,
				'agent'     => 0,
				'share'     => 0,
				'agents'    => array(),
				// Legacy key — kept so pre-upgrade counts are not lost.
				'contact'   => 0,
			)
		);
	}

	/** Reset all stats. */
	public static function reset_stats() {
		update_option(
			self::STATS_KEY,
			array(
				'shortcode' => 0,
				'floating'  => 0,
				'agent'     => 0,
				'share'     => 0,
				'agents'    => array(),
			)
		);
	}

	/** Delete stats on uninstall. */
	public static function delete_all() {
		delete_option( self::STATS_KEY );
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
			esc_html__( 'Shortcode button',   'oneclick-whatsapp-hello' ) => $stats['shortcode'],
			esc_html__( 'Floating button',    'oneclick-whatsapp-hello' ) => $stats['floating'],
			esc_html__( 'Agent popup',        'oneclick-whatsapp-hello' ) => $stats['agent'],
			esc_html__( 'Share button',       'oneclick-whatsapp-hello' ) => $stats['share'],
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
				<?php esc_html_e( 'View full stats & reset', 'oneclick-whatsapp-hello' ); ?>
			</a>
		</p>
		<?php
	}
}

<?php
/**
 * Agents manager for OneClick WP Hello.
 *
 * Stores multiple WhatsApp contact profiles (agents) as a single
 * serialised array under the option key `ocwahello_agents`.
 *
 * Each agent can be assigned an optional shift schedule (days + open/close
 * time).  Agents without a shift are always available.  When shift
 * scheduling is enabled globally, the floating button popup auto-filters
 * to show only agents whose shift is currently active.  If no agents are
 * on shift the offline behaviour configured in the Availability section applies.
 *
 * When only one active agent is on shift the popup is skipped and the
 * button links directly to that agent's WhatsApp (handled client-side by
 * ocwahello-availability.js).
 *
 * Agent data structure (per agent):
 *   id           int     Number for the shortcode's agent=""; stays with the agent
 *   name         string  Display name
 *   role         string  Role/title label
 *   phone        string  Digits-only phone with country code
 *   message      string  Custom pre-filled message (overrides global)
 *   avatar       int     Attachment ID of the agent avatar (0 = none)
 *   active       string  'yes' or '' — allows disabling without deleting
 *   shift_enable string  'yes' = use shift hours; '' = always available
 *   shift_days   array   e.g. ['mon','tue','wed','thu','fri']
 *   shift_open   string  HH:MM  e.g. '09:00'
 *   shift_close  string  HH:MM  e.g. '17:00'
 *
 * @package    OneClick_WP_Hello
 * @author     Walter Pinem
 * @link       https://walterpinem.com
 * @copyright  Copyright (c) 2019–2026, Walter Pinem
 * @license    https://www.gnu.org/licenses/gpl-3.0.html GNU General Public License v3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class OCWAHELLO_Agents
 */
class OCWAHELLO_Agents {

	/** WordPress option key for the agents array. */
	const OPTION_KEY = 'ocwahello_agents';

	/** Valid short day keys. */
	const VALID_DAYS = array( 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun' );

	/**
	 * Settings instance.
	 *
	 * @var OCWAHELLO_Settings
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param OCWAHELLO_Settings $settings Settings instance.
	 */
	public function __construct( OCWAHELLO_Settings $settings ) {
		$this->settings = $settings;
	}

	// -----------------------------------------------------------------------
	// Data access
	// -----------------------------------------------------------------------

	/**
	 * Return all saved agents (active and inactive).
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function get_all() {
		$agents = get_option( self::OPTION_KEY, array() );
		return self::with_ids( is_array( $agents ) ? $agents : array() );
	}

	/**
	 * Give each agent without a number the next one. Those from 1.0.0 get 1, 2, 3 in their order, as in their shortcodes.
	 *
	 * A shortcut: the number of a removed last agent is given out again; keep a counter if that turns out to matter.
	 *
	 * @param  array<int,array<string,mixed>> $agents Agents.
	 * @param  int                            $last   Highest number in use so far.
	 * @return array<int,array<string,mixed>>
	 */
	private static function with_ids( array $agents, $last = 0 ) {
		$last = max( $last, 0, ...array_map( 'absint', array_column( $agents, 'id' ) ) );
		$used = array();
		foreach ( $agents as $i => $agent ) {
			$id = absint( $agent['id'] ?? 0 );
			if ( ! $id || in_array( $id, $used, true ) ) {
				$id = ++$last;
			}
			$used[]             = $id;
			$agents[ $i ]['id'] = $id;
		}
		return $agents;
	}

	/**
	 * Return the agents a visitor can reach: active, with a number of their own or else the main number.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function get_active() {
		return array_values(
			array_filter(
				array_map( array( __CLASS__, 'with_number' ), self::get_all() ),
				static function ( $agent ) {
					return 'yes' === ( $agent['active'] ?? '' ) && '' !== $agent['phone'];
				}
			)
		);
	}

	/**
	 * Give an agent without a number the main one.
	 *
	 * @param  array<string,mixed> $agent Agent.
	 * @return array<string,mixed>
	 */
	private static function with_number( $agent ) {
		if ( empty( $agent['phone'] ) ) {
			$agent['phone'] = ocwahello_sanitize_phone_number( OCWAHELLO_Settings::get_instance()->get( 'whatsapp_number' ) ); // Version 0.x kept it as typed.
		}
		return $agent;
	}

	/**
	 * Active agents to choose from in the contact block.
	 *
	 * @return array<int,array{value:string,label:string}> Value: the number for the shortcode's agent="".
	 */
	public static function get_choices() {
		$choices = array();
		foreach ( self::get_all() as $agent ) {
			if ( 'yes' === ( $agent['active'] ?? '' ) ) {
				$name      = implode( ', ', array_filter( array( $agent['name'] ?? '', $agent['role'] ?? '' ) ) );
				$choices[] = array(
					'value' => (string) $agent['id'],
					'label' => '' !== $name ? $name : (string) $agent['id'],
				);
			}
		}
		return $choices;
	}

	/**
	 * What to call an agent: the name, or else the WhatsApp number, with the plus sign in front in Arabic and Hebrew too.
	 *
	 * @param  array<string,mixed> $agent Agent.
	 * @return string Empty without both.
	 */
	public static function name( array $agent ) {
		if ( ! empty( $agent['name'] ) ) {
			return $agent['name'];
		}
		return empty( $agent['phone'] ) ? '' : "\u{200E}+" . $agent['phone'];
	}

	/**
	 * Return the active agent with this number (as used in the shortcode), or null.
	 *
	 * @param  int $id Number of the agent.
	 * @return array<string,mixed>|null
	 */
	public static function get_by_id( $id ) {
		foreach ( self::get_all() as $agent ) {
			if ( $agent['id'] === $id && 'yes' === ( $agent['active'] ?? '' ) ) {
				return self::with_number( $agent );
			}
		}
		return null;
	}

	/**
	 * Save the full agents array.
	 *
	 * @param array<int,array<string,mixed>> $agents Agents.
	 * @param int                            $last   Highest number in use before this save, so that a new agent doesn't get the number of one just removed.
	 */
	public static function save_all( array $agents, $last = 0 ) {
		update_option( self::OPTION_KEY, self::with_ids( $agents, $last ) );
	}

	/**
	 * Sanitize a single agent row submitted from the admin form.
	 *
	 * @param  array $raw Raw $_POST agent data.
	 * @return array<string,mixed> Sanitized agent array.
	 */
	public static function sanitize_agent( array $raw ) {
		return array(
			'id'           => absint( $raw['id'] ?? 0 ),
			'name'         => sanitize_text_field( $raw['name'] ?? '' ),
			'role'         => sanitize_text_field( $raw['role'] ?? '' ),
			'phone'        => ocwahello_sanitize_phone_number( is_scalar( $raw['phone'] ?? '' ) ? $raw['phone'] ?? '' : '' ),
			'message'      => ocwahello_sanitize_message( $raw['message'] ?? '' ),
			'avatar'       => absint( $raw['avatar'] ?? 0 ),
			'active'       => ( isset( $raw['active'] ) && 'yes' === $raw['active'] ) ? 'yes' : '',
			'shift_enable' => ( isset( $raw['shift_enable'] ) && 'yes' === $raw['shift_enable'] ) ? 'yes' : '',
			'shift_days'   => self::sanitize_shift_days( $raw['shift_days'] ?? array() ),
			'shift_open'   => self::sanitize_time( $raw['shift_open'] ?? '09:00', '09:00' ),
			'shift_close'  => self::sanitize_time( $raw['shift_close'] ?? '17:00', '17:00' ),
		);
	}

	/**
	 * Sanitize an array of shift day keys.
	 *
	 * @param  mixed $raw Raw input (should be array of strings).
	 * @return array<string>
	 */
	public static function sanitize_shift_days( $raw ) {
		if ( ! is_array( $raw ) ) {
			return array();
		}
		$valid = self::VALID_DAYS;
		return array_values(
			array_filter(
				array_map( 'sanitize_key', $raw ),
				static function ( $d ) use ( $valid ) {
					return in_array( $d, $valid, true );
				}
			)
		);
	}

	/**
	 * Sanitize a time string (HH:MM, 24-hour).
	 *
	 * @param  mixed  $value    Raw input.
	 * @param  string $fallback Fallback value when input is invalid.
	 * @return string
	 */
	public static function sanitize_time( $value, $fallback = '09:00' ) {
		$value = (string) $value;
		return preg_match( '/^([01]\d|2[0-3]):([0-5]\d)$/', $value ) ? $value : $fallback;
	}

	/**
	 * Delete all agents. Called on uninstall.
	 */
	public static function delete_all() {
		delete_option( self::OPTION_KEY );
	}

	// -----------------------------------------------------------------------
	// JS config
	// -----------------------------------------------------------------------

	/**
	 * Return per-agent shift configuration for the frontend JS.
	 * Called by OCWAHELLO_Availability::get_schedule_for_js().
	 *
	 * @return array<int,array>
	 */
	public static function get_agents_for_js() {
		$agents = self::get_active();
		$result = array();
		foreach ( $agents as $i => $agent ) {
			$result[] = array(
				'index'       => $i,
				'shiftEnable' => 'yes' === ( $agent['shift_enable'] ?? '' ),
				'shiftDays'   => $agent['shift_days'] ?? array(),
				'shiftOpen'   => $agent['shift_open'] ?? '09:00',
				'shiftClose'  => $agent['shift_close'] ?? '17:00',
			);
		}
		return $result;
	}

	// -----------------------------------------------------------------------
	// Frontend rendering
	// -----------------------------------------------------------------------

	/**
	 * Render the floating button area in multi-agent popup mode.
	 *
	 * All active agents are rendered into the popup HTML.  The JS
	 * (ocwahello-availability.js) then hides any agents whose shift
	 * is not currently active at runtime.
	 *
	 * Each <li> carries data-agent-index (0-based) so the JS can filter.
	 * When only one agent remains, the button opens that agent's link.
	 *
	 * @param OCWAHELLO_Settings $settings Settings instance.
	 * @param string             $position 'left' or 'right'.
	 * @param string             $target   '_blank' or '_self'.
	 */
	public static function render_floating_popup( OCWAHELLO_Settings $settings, $position, $target ) {
		$active_agents = self::get_active();

		if ( empty( $active_agents ) ) {
			return;
		}
		foreach ( $active_agents as $i => $agent ) {
			$active_agents[ $i ]['message'] = ! empty( $agent['message'] ) ? $agent['message'] : $settings->get( 'floating_message' );
		}

		$position_css     = ( 'left' === $position ) ? 'left:20px;' : 'right:20px;';
		$popup_side_class = ( 'left' === $position ) ? 'ocwahello-popup--left' : 'ocwahello-popup--right';

		// Style templates.
		$btn_style       = ocwahello_sanitize_floating_btn_style( $settings->get( 'floating_button_style', 'circle' ) );
		$btn_label       = ocwahello_pill_text();
		$btn_extra_class = ( 'circle' !== $btn_style ) ? ' floating_button--' . $btn_style : '';

		// Tooltip — disabled for pill style (label text serves the same purpose).
		$tooltip_enabled = $settings->get( 'floating_tooltip_enable' );
		$tooltip_text    = $settings->get( 'floating_tooltip' );
		$show_tooltip    = ( 'yes' === $tooltip_enabled && '' !== $tooltip_text && 'pill' !== $btn_style );
		?>
		<div class="ocwahello-floating-wrap" id="ocwahello-agents-wrap">

			<?php /* Floating trigger button */ ?>
			<button type="button"
					class="floating_button<?php echo esc_attr( $btn_extra_class ); ?> ocwahello-agents-trigger"
					aria-label="<?php echo esc_attr( 'pill' === $btn_style && '' !== $btn_label ? $btn_label : __( 'Chat on WhatsApp', 'oneclick-whatsapp-hello' ) ); ?>"
					aria-expanded="false"
					aria-controls="ocwahello-agents-popup"
					style="<?php echo esc_attr( $position_css ); ?>">
				<?php echo ocwahello_svg_whatsapp_float(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?>
				<?php if ( 'pill' === $btn_style && '' !== $btn_label ) : ?>
					<span class="ocwahello-float-label"><?php echo esc_html( $btn_label ); ?></span>
				<?php endif; ?>
			</button>

			<?php /* Optional tooltip */ ?>
			<?php if ( $show_tooltip ) : ?>
				<?php OCWAHELLO_Frontend::render_tooltip( $tooltip_text, $position ); ?>
			<?php endif; ?>

			<?php self::render_list( $active_agents, 'ocwahello-agents-popup', $popup_side_class, $target, $position_css ); ?>

		</div>
		<?php
	}

	/**
	 * Render the list to pick an agent from. Its button stands right before it.
	 *
	 * @param array<int,array<string,mixed>> $agents  Place among the active agents => agent, with the message to use.
	 * @param string                         $id      Id of the list.
	 * @param string                         $classes Class for its place on the page.
	 * @param string                         $target  '_blank' or '_self'.
	 * @param string                         $style   Optional inline styles.
	 */
	public static function render_list( array $agents, $id, $classes, $target, $style = '' ) {
		$settings    = OCWAHELLO_Settings::get_instance();
		$target_attr = ocwahello_target_attr( $target );
		$look        = ocwahello_sanitize_popup_style( $settings->get( 'popup_style', 'classic' ) );
		if ( 'classic' !== $look ) {
			$classes .= ' ocwahello-popup--style-' . $look;
		}
		?>
			<div class="ocwahello-agents-popup <?php echo esc_attr( $classes ); ?>"
				id="<?php echo esc_attr( $id ); ?>"
				role="dialog"
				aria-label="<?php esc_attr_e( 'Select a contact', 'oneclick-whatsapp-hello' ); ?>"
				aria-hidden="true"
				style="<?php echo esc_attr( $style ); ?>">

				<div class="ocwahello-popup-header">
					<span><?php esc_html_e( 'Chat with us', 'oneclick-whatsapp-hello' ); ?></span>
					<button type="button" class="ocwahello-popup-close" aria-label="<?php esc_attr_e( 'Close', 'oneclick-whatsapp-hello' ); ?>">
						&times;
					</button>
				</div>

				<ul class="ocwahello-agents-list" role="list">
					<?php
					foreach ( $agents as $i => $agent ) :
						$name = self::name( $agent );
						?>
						<li class="ocwahello-agent-item"
							role="listitem"
							data-agent-index="<?php echo esc_attr( $i ); ?>">
							<a class="ocwahello-agent-link"
								<?php echo OCWAHELLO_Frontend::link_attrs( $agent['phone'], $agent['message'], 'yes' === $settings->get( 'variables_enable' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?>
								<?php echo $target_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text. ?>
								data-ocwahello-agent="<?php echo esc_attr( $agent['name'] ); ?>"
								aria-label="<?php echo esc_attr( sprintf( /* translators: %s: agent name */ __( 'Chat with %s', 'oneclick-whatsapp-hello' ), implode( ', ', array_filter( array( $name, $agent['role'] ?? '' ) ) ) ) ); ?>">
								<div class="ocwahello-agent-avatar" aria-hidden="true">
									<?php
									$avatar_id  = absint( $agent['avatar'] ?? 0 );
									$avatar_url = $avatar_id ? wp_get_attachment_image_url( $avatar_id, array( 48, 48 ) ) : '';
									if ( $avatar_url ) {
										echo '<img src="' . esc_url( $avatar_url ) . '" alt="" width="48" height="48" style="width:100%;height:100%;object-fit:cover;border-radius:50%;display:block">';
									} else {
										echo ocwahello_svg_whatsapp( 'ocwahello-agent-avatar-icon', '22px' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup.
									}
									?>
								</div>
								<div class="ocwahello-agent-info">
									<span class="ocwahello-agent-name"><?php echo esc_html( $name ); ?></span>
									<?php if ( ! empty( $agent['role'] ) ) : ?>
										<span class="ocwahello-agent-role"><?php echo esc_html( $agent['role'] ); ?></span>
									<?php endif; ?>
								</div>
								<div class="ocwahello-agent-arrow" aria-hidden="true">&#8250;</div>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php
	}
}

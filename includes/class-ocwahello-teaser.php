<?php
/**
 * Chat Teaser / CTA Popup Bubble for OneClick WP Hello.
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
 * Class OCWAHELLO_Teaser
 */
class OCWAHELLO_Teaser {

	/** @var OCWAHELLO_Settings */
	private $settings;

	public function __construct( OCWAHELLO_Settings $settings ) {
		$this->settings = $settings;
		add_action( 'wp_footer', array( $this, 'render' ), 5 );
	}

	/**
	 * Render the teaser bubble HTML + inline config script.
	 * The teaser always starts hidden — JS handles all show/hide logic.
	 * Logged-in users bypass the cookie check but still respect the trigger.
	 */
	public function render() {
		if ( 'yes' !== $this->settings->get( 'floating_button' ) ) {
			return;
		}
		if ( 'yes' !== $this->settings->get( 'teaser_enable' ) ) {
			return;
		}

		$message     = $this->settings->get( 'teaser_message' );
		$position    = $this->settings->get( 'floating_button_position', 'right' );
		$typing      = 'yes' === $this->settings->get( 'teaser_typing', '' );
		$trigger     = $this->settings->get( 'teaser_trigger', 'time' );
		$delay       = absint( $this->settings->get( 'teaser_delay', 5 ) );
		$cookie_days = absint( $this->settings->get( 'teaser_cookie_days', 1 ) );
		$mobile      = 'yes' === $this->settings->get( 'teaser_mobile', 'yes' );
		$is_logged_in = is_user_logged_in();

		$side_class = ( 'left' === $position ) ? 'ocwahello-teaser--left' : 'ocwahello-teaser--right';
		$side_css   = ( 'left' === $position ) ? 'left:20px;' : 'right:20px;';
		?>
		<div class="ocwahello-teaser-wrap <?php echo esc_attr( $side_class ); ?>"
		     id="ocwahello-teaser"
		     style="<?php echo esc_attr( $side_css ); ?>"
		     aria-live="polite"
		     aria-atomic="true"
		     hidden>

			<button type="button"
			        class="ocwahello-teaser-close"
			        aria-label="<?php esc_attr_e( 'Dismiss', 'oneclick-whatsapp-hello' ); ?>">
				&times;
			</button>

			<?php if ( $typing ) : ?>
			<div class="ocwahello-teaser-typing" id="ocwahello-teaser-typing" aria-hidden="true" style="display:none">
				<span></span><span></span><span></span>
			</div>
			<?php endif; ?>

			<p class="ocwahello-teaser-message" id="ocwahello-teaser-message" style="display:none">
				<?php echo esc_html( $message ); ?>
			</p>
		</div>
		<?php
		// Config is output via wp_add_inline_script('ocwahello-teaser', ..., 'before')
		// in whatsapp-hello.php, so it is guaranteed to be defined before the
		// JS IIFE runs. No inline script needed here.
	}
}

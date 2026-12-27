<?php
/**
 * Chat Teaser / CTA Popup Bubble for OneClick WP Hello.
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
 * Class OCWAHELLO_Teaser
 */
class OCWAHELLO_Teaser {

	/**
	 * Settings instance.
	 *
	 * @var OCWAHELLO_Settings
	 */
	private $settings;

	/**
	 * Visibility engine instance.
	 *
	 * @var OCWAHELLO_Visibility
	 */
	private $visibility;

	/**
	 * Constructor.
	 *
	 * @param OCWAHELLO_Settings   $settings   Settings instance.
	 * @param OCWAHELLO_Visibility $visibility Display rules.
	 */
	public function __construct( OCWAHELLO_Settings $settings, OCWAHELLO_Visibility $visibility ) {
		$this->settings   = $settings;
		$this->visibility = $visibility;
		add_action( 'wp_footer', array( $this, 'render' ), 5 );
	}

	/**
	 * Render the teaser bubble HTML + inline config script.
	 * The teaser always starts hidden — JS handles all show/hide logic.
	 * Logged-in users bypass the cookie check but still respect the trigger.
	 */
	public function render() {
		$message = $this->settings->get( 'teaser_message' );
		if ( 'yes' !== $this->settings->get( 'teaser_enable' ) || '' === $message || ! $this->visibility->should_show_floating() ) {
			return;
		}

		$position = $this->settings->get( 'floating_button_position', 'right' );
		$typing   = 'yes' === $this->settings->get( 'teaser_typing', '' );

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

			<button type="button" class="ocwahello-teaser-message" id="ocwahello-teaser-message" style="display:none"><?php echo esc_html( $message ); ?></button>
		</div>
		<?php
		// The settings for the script are printed in wp_head by whatsapp-hello.php.
	}
}

<?php
/**
 * Utility functions for OneClick WP Hello.
 *
 * Contains:
 *  - ocwahello_url()                    Dynamic tracked URL builder
 *  - ocwahello_admin_footer_text()      Custom admin footer on plugin pages
 *  - ocwahello_donate_button()          Donate button HTML helper
 *  - ocwahello_donate_button_shortcode() [ocwahello-donate] shortcode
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
 * Return the HTML target attribute string for a link.
 *
 * @param  string $target Setting value — '_blank' adds rel="noopener noreferrer".
 * @return string         Attribute string (with leading space) or empty string.
 */
function ocwahello_target_attr( $target ) {
	if ( '_blank' === $target ) {
		return ' target="_blank" rel="noopener noreferrer"';
	}
	return '';
}

/**
 * What a screen reader adds to a link in the admin screens that opens a new tab.
 *
 * @return string
 */
function ocwahello_new_tab_note() {
	return '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'oneclick-whatsapp-hello' ) . '</span>';
}

// ---------------------------------------------------------------------------
// Dynamic tracked URL builder
// ---------------------------------------------------------------------------

if ( ! function_exists( 'ocwahello_url' ) ) {
	/**
	 * Build a tracked URL by appending contextual query parameters.
	 *
	 * Appends plugin_name, plugin_version, php_version, wp_version,
	 * user_language, and current admin screen to any base URL so that
	 * support pages, documentation links, and personal site links carry
	 * useful context.
	 *
	 * @param  string $base_url The destination URL.
	 * @return string           Fully escaped URL with tracking parameters.
	 */
	function ocwahello_url( $base_url ) {
		$base_url = esc_url_raw( $base_url );

		$php_version    = phpversion();
		$wp_version     = get_bloginfo( 'version' );
		$plugin_name    = defined( 'OCWAHELLO_PLUGIN_NAME' ) ? sanitize_title( OCWAHELLO_PLUGIN_NAME ) : 'oneclick-wp-hello';
		$plugin_version = defined( 'OCWAHELLO_VERSION' ) ? OCWAHELLO_VERSION : '';

		// Resolve user language with graceful fallback.
		if ( function_exists( 'get_user_locale' ) ) {
			$user_language = get_user_locale();
		} elseif ( function_exists( 'determine_locale' ) ) {
			$user_language = determine_locale();
		} else {
			$user_language = get_locale();
		}

		// Build screen context string.
		$screen = 'frontend';
		if ( is_admin() ) {
			// phpcs:disable WordPress.Security.NonceVerification.Recommended
			$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
			$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
			// phpcs:enable WordPress.Security.NonceVerification.Recommended
			if ( $page ) {
				$screen = $page . ( $tab ? '-' . $tab : '' );
			}
		}

		$params = array(
			'plugin_name'    => $plugin_name,
			'plugin_version' => $plugin_version,
			'php_version'    => $php_version,
			'wp_version'     => $wp_version,
			'user_language'  => $user_language,
			'screen'         => $screen,
		);

		/**
		 * Allow other code to modify the URL parameters.
		 *
		 * @param array  $params   Parameters before URL build.
		 * @param string $base_url Original base URL.
		 */
		$params = apply_filters( 'ocwahello_url_params', $params, $base_url );

		return esc_url( add_query_arg( $params, $base_url ) );
	}
}

// ---------------------------------------------------------------------------
// Admin footer text
// ---------------------------------------------------------------------------

/**
 * Replace the admin footer text on this plugin's pages with a review prompt.
 *
 * @param  string $footer_text Original footer text.
 * @return string              Modified footer text on plugin pages, original elsewhere.
 */
function ocwahello_admin_footer_text( $footer_text ) {
	if ( ! is_admin() ) {
		return $footer_text;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

	if ( 'whatsapp-hello' !== $page ) {
		return $footer_text;
	}

	$review_url = ocwahello_url( 'https://wordpress.org/support/plugin/oneclick-whatsapp-hello/reviews/?rate=5#new-post' );

	$footer_text = sprintf(
		/* translators: 1: plugin name, 2: 5-star review link */
		esc_html__( 'Enjoyed %1$s? Please leave a %2$s rating. I really appreciate your support!', 'oneclick-whatsapp-hello' ),
		'<strong>OneClick WP Hello</strong>',
		'<a href="' . esc_url( $review_url ) . '" target="_blank" rel="noopener noreferrer">'
			. '<span class="screen-reader-text">' . esc_html__( '5 stars', 'oneclick-whatsapp-hello' ) . '</span>'
			. '&#9733;&#9733;&#9733;&#9733;&#9733;'
		. '</a>'
	);

	return '<span class="ocwahello-footer-thankyou">' . $footer_text . '</span>';
}
add_filter( 'admin_footer_text', 'ocwahello_admin_footer_text' );

// ---------------------------------------------------------------------------
// Donate button
// ---------------------------------------------------------------------------

/**
 * Return the donate button HTML.
 * Used both by the [ocwahello-donate] shortcode and directly in admin tab footers.
 *
 * @return string HTML output.
 */
function ocwahello_donate_button() {
	ob_start();
	?>
	<div class="ocwahello-donate-container">
		<p>
			<?php esc_html_e( 'To keep this plugin free, I spent cups of coffee building it. If you find it helpful, you can buy me one more.', 'oneclick-whatsapp-hello' ); ?>
		</p>
		<a class="ocwahello-donate-button owh-button-secondary wp-element-button" href="<?php echo esc_url( 'https://www.paypal.me/WalterPinem' ); ?>" target="_blank" rel="noopener noreferrer">
			&#9749; <?php esc_html_e( 'Buy Me a Coffee', 'oneclick-whatsapp-hello' ); ?>
		</a>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * [ocwahello-donate] shortcode — renders the donate button anywhere on the site.
 *
 * @return string HTML output.
 */
function ocwahello_donate_button_shortcode() {
	return ocwahello_donate_button();
}
add_shortcode( 'ocwahello-donate', 'ocwahello_donate_button_shortcode' );

/**
 * Render the "Created with ❤️ and ☕…" credit line shared by Welcome and
 * Support tabs. Wraps the author URL with ocwahello_url() so it carries the
 * standard tracking parameters.
 */
function ocwahello_render_credit_line() {
	$author_url = function_exists( 'ocwahello_url' )
		? ocwahello_url( 'https://walterpinem.com' )
		: esc_url( 'https://walterpinem.com' );

	$message = sprintf(
		/* translators: %s: link to the author's website */
		__( 'Created with ❤️ and ☕ in Jakarta, Indonesia by %s', 'oneclick-whatsapp-hello' ),
		'<a href="' . esc_url( $author_url ) . '" target="_blank" rel="noopener"><strong>Walter Pinem</strong></a>'
	);
	?>
	<p style="text-align:center;">
		<?php
		echo wp_kses(
			$message,
			array(
				'a'      => array(
					'href'   => array(),
					'target' => array(),
					'rel'    => array(),
				),
				'strong' => array(),
			)
		);
		?>
	</p>
	<?php
}

/**
 * The text in the pill of the floating button. As long as the owner keeps the default, it is in the language of the site.
 *
 * @return string
 */
function ocwahello_pill_text() {
	$text = OCWAHELLO_Settings::get_instance()->get( 'floating_button_label' );
	return OCWAHELLO_Settings::DEFAULTS['floating_button_label'] === $text ? __( 'Chat with us', 'oneclick-whatsapp-hello' ) : $text;
}

/**
 * Stop unless the user may change the settings. The nonce tells that a form comes from this site; this, who sent it.
 */
function ocwahello_check_access() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'oneclick-whatsapp-hello' ), '', array( 'response' => 403 ) );
	}
}

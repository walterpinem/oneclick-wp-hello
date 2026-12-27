<?php
/**
 * Display rules / visibility engine for OneClick WP Hello.
 *
 * Determines whether the floating button (and future elements) should
 * be shown on the current page, based on:
 *
 *  - Global display mode: everywhere / include list / exclude list
 *  - Post type whitelist/blacklist
 *  - Specific post/page ID include or exclude list
 *  - Homepage toggle
 *  - Archive page toggle
 *  - Per-post/page meta box override (force show / force hide)
 *
 * Usage:
 *   $vis = new OCWAHELLO_Visibility( $settings );
 *   if ( $vis->should_show_floating() ) { ... }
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
 * Class OCWAHELLO_Visibility
 */
class OCWAHELLO_Visibility {

	/** Meta key for per-post override. */
	const META_KEY = '_ocwahello_floating_override';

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

		// Register meta box on post/page edit screens.
		add_action( 'add_meta_boxes', array( $this, 'register_meta_box' ) );
		add_action( 'save_post', array( $this, 'save_meta_box' ), 10, 2 );
	}

	// -----------------------------------------------------------------------
	// Public API
	// -----------------------------------------------------------------------

	/**
	 * Should the floating button be shown on the current page? The teaser follows the same answer.
	 *
	 * @return bool
	 */
	public function should_show_floating() {
		if ( 'yes' !== $this->settings->get( 'floating_button' ) ) {
			return false;
		}
		if ( '' === ocwahello_sanitize_phone_number( $this->settings->get( 'whatsapp_number' ) ) && ! OCWAHELLO_Agents::get_active() ) {
			return false;
		}

		// Per-post choice takes priority over the display rules.
		$override = $this->get_post_override();
		return '' !== $override ? 'show' === $override : $this->evaluate_display_rules();
	}

	// -----------------------------------------------------------------------
	// Display rules evaluation
	// -----------------------------------------------------------------------

	/**
	 * Evaluate the global display rules for the current request.
	 *
	 * @return bool
	 */
	private function evaluate_display_rules() {
		// These two switches mean the same in every mode: on shows, off hides.
		if ( is_front_page() || is_home() ) {
			return 'yes' === $this->settings->get( 'display_on_homepage' );
		}
		if ( is_archive() || is_search() ) {
			return 'yes' === $this->settings->get( 'display_on_archives' );
		}

		$mode = $this->settings->get( 'display_mode' );
		if ( 'include' === $mode ) {
			return $this->is_chosen();
		}
		return 'exclude' !== $mode || ! $this->is_chosen();
	}

	/**
	 * Is the current post or page among the chosen IDs or types? Choosing nothing chooses all of them.
	 *
	 * @return bool
	 */
	private function is_chosen() {
		if ( ! is_singular() ) {
			return false;
		}
		$id    = get_queried_object_id();
		$ids   = $this->get_id_list( 'display_specific_ids' );
		$types = (array) $this->settings->get( 'display_post_types' );
		if ( ! $ids && ! $types ) {
			return true;
		}
		return in_array( $id, $ids, true ) || in_array( get_post_type( $id ), $types, true );
	}

	/**
	 * Parse a comma/newline-separated list of post IDs from a setting.
	 *
	 * @param  string $key Setting key.
	 * @return int[]       Array of integer post IDs.
	 */
	private function get_id_list( $key ) {
		$raw = $this->settings->get( $key, '' );
		if ( '' === $raw ) {
			return array();
		}
		$parts = preg_split( '/[\s,]+/', $raw, -1, PREG_SPLIT_NO_EMPTY );
		return array_map( 'absint', $parts );
	}

	// -----------------------------------------------------------------------
	// Per-post meta box
	// -----------------------------------------------------------------------

	/**
	 * ID of the post or page the visitor is on. The page of posts and the shop page count too.
	 *
	 * @return int 0 on other lists.
	 */
	public static function current_post_id() {
		if ( function_exists( 'is_shop' ) && is_shop() ) {
			return max( 0, wc_get_page_id( 'shop' ) );
		}
		return is_singular() || is_home() ? get_queried_object_id() : 0;
	}

	/**
	 * Return the per-post floating button override for the current post.
	 *
	 * @return string 'show', 'hide', or '' (use global setting).
	 */
	private function get_post_override() {
		$id    = self::current_post_id();
		$value = $id ? get_post_meta( $id, self::META_KEY, true ) : '';
		if ( in_array( $value, array( 'show', 'hide' ), true ) ) {
			return $value;
		}
		return '';
	}

	/**
	 * Register the meta box on all public post type edit screens.
	 */
	public function register_meta_box() {
		$post_types = get_post_types( array( 'public' => true ) );
		foreach ( $post_types as $pt ) {
			add_meta_box(
				'ocwahello-visibility',
				esc_html__( 'OneClick WP Hello', 'oneclick-whatsapp-hello' ),
				array( $this, 'render_meta_box' ),
				$pt,
				'side',
				'default'
			);
		}
	}

	/**
	 * Render the meta box HTML.
	 *
	 * @param WP_Post $post Current post object.
	 */
	public function render_meta_box( $post ) {
		wp_nonce_field( 'ocwahello_visibility_meta', 'ocwahello_visibility_nonce' );
		$current = get_post_meta( $post->ID, self::META_KEY, true );
		if ( ! in_array( $current, array( 'show', 'hide' ), true ) ) {
			$current = '';
		}
		$options = array(
			''     => __( 'Use global setting', 'oneclick-whatsapp-hello' ),
			'show' => __( 'Always show floating button', 'oneclick-whatsapp-hello' ),
			'hide' => __( 'Always hide floating button', 'oneclick-whatsapp-hello' ),
		);
		echo '<p style="margin-top:0"><label for="' . esc_attr( self::META_KEY ) . '"><strong>' . esc_html__( 'Floating Button Override', 'oneclick-whatsapp-hello' ) . '</strong></label></p>';
		echo '<select name="' . esc_attr( self::META_KEY ) . '" id="' . esc_attr( self::META_KEY ) . '" style="width:100%">';
		foreach ( $options as $val => $label ) {
			printf(
				'<option value="%s"%s>%s</option>',
				esc_attr( $val ),
				selected( $current, $val, false ),
				esc_html( $label )
			);
		}
		echo '</select>';
		echo '<p class="description" style="margin-top:6px;font-size:11px">' . esc_html__( 'Override the global display rules for this post/page only.', 'oneclick-whatsapp-hello' ) . '</p>';
	}

	/**
	 * Save the meta box value on post save.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 */
	public function save_meta_box( $post_id, $post ) {
		// Verify nonce.
		if ( ! isset( $_POST['ocwahello_visibility_nonce'] ) ||
			! wp_verify_nonce( sanitize_key( $_POST['ocwahello_visibility_nonce'] ), 'ocwahello_visibility_meta' ) ) {
			return;
		}

		// Skip autosaves and revisions.
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}

		// Capability check.
		$post_type_obj = get_post_type_object( $post->post_type );
		if ( ! $post_type_obj || ! current_user_can( $post_type_obj->cap->edit_post, $post_id ) ) {
			return;
		}

		if ( ! isset( $_POST[ self::META_KEY ] ) ) {
			return;
		}

		$value = sanitize_key( $_POST[ self::META_KEY ] );
		if ( in_array( $value, array( 'show', 'hide' ), true ) ) {
			update_post_meta( $post_id, self::META_KEY, $value );
		} else {
			delete_post_meta( $post_id, self::META_KEY );
		}
	}
}

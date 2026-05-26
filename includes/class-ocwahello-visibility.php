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
 * @link       https://walterpinem.me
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

	/** @var OCWAHELLO_Settings */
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
		add_action( 'save_post',      array( $this, 'save_meta_box' ), 10, 2 );
	}

	// -----------------------------------------------------------------------
	// Public API
	// -----------------------------------------------------------------------

	/**
	 * Should the floating button be shown on the current page?
	 *
	 * @return bool
	 */
	public function should_show_floating() {
		// 1. Per-post meta override takes highest priority.
		$override = $this->get_post_override();
		if ( 'show' === $override ) {
			return true;
		}
		if ( 'hide' === $override ) {
			return false;
		}

		// 2. Evaluate global display rules.
		return $this->evaluate_display_rules();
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
		$mode = $this->settings->get( 'display_mode' ); // 'everywhere', 'include', 'exclude'

		// 'everywhere' — show on all pages (default, preserves legacy behaviour).
		if ( '' === $mode || 'everywhere' === $mode ) {
			return true;
		}

		$show = $this->matches_rules();

		if ( 'include' === $mode ) {
			return $show;
		}

		if ( 'exclude' === $mode ) {
			return ! $show;
		}

		return true;
	}

	/**
	 * Check whether the current page matches any of the configured rules.
	 *
	 * @return bool
	 */
	private function matches_rules() {
		// Homepage.
		if ( is_front_page() || is_home() ) {
			return 'yes' === $this->settings->get( 'display_on_homepage' );
		}

		// Archive pages.
		if ( is_archive() || is_search() ) {
			return 'yes' === $this->settings->get( 'display_on_archives' );
		}

		// Singular content.
		if ( is_singular() ) {
			$post_id = get_the_ID();

			// Specific ID list check.
			$id_list = $this->get_id_list( 'display_specific_ids' );
			if ( ! empty( $id_list ) && in_array( $post_id, $id_list, true ) ) {
				return true;
			}

			// Post type check.
			$allowed_types = $this->settings->get( 'display_post_types' );
			if ( is_array( $allowed_types ) && ! empty( $allowed_types ) ) {
				return in_array( get_post_type(), $allowed_types, true );
			}

			return true;
		}

		return false;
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
	 * Return the per-post floating button override for the current post.
	 *
	 * @return string 'show', 'hide', or '' (use global setting).
	 */
	private function get_post_override() {
		if ( ! is_singular() ) {
			return '';
		}
		$post_id = get_the_ID();
		if ( ! $post_id ) {
			return '';
		}
		$value = get_post_meta( $post_id, self::META_KEY, true );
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
			''     => esc_html__( 'Use global setting', 'oneclick-whatsapp-hello' ),
			'show' => esc_html__( 'Always show floating button', 'oneclick-whatsapp-hello' ),
			'hide' => esc_html__( 'Always hide floating button', 'oneclick-whatsapp-hello' ),
		);
		echo '<p style="margin-top:0"><strong>' . esc_html__( 'Floating Button Override', 'oneclick-whatsapp-hello' ) . '</strong></p>';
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

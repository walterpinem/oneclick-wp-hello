<?php
/**
 * Saved buttons, made in the Shortcode Builder.
 *
 * Each one has a number that stays the same, for [wa-hello button="3"] and the contact block.
 *
 * @package    OneClick_WP_Hello
 * @subpackage OneClick_WP_Hello/includes
 * @since      1.1.0
 * @author     Walter Pinem
 * @link       https://walterpinem.com
 * @copyright  Copyright (c) 2019–2026, Walter Pinem
 * @license    https://www.gnu.org/licenses/gpl-3.0.html GNU General Public License v3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class OCWAHELLO_Buttons
 */
class OCWAHELLO_Buttons {

	/** Option with "last", the highest number ever given out, and "items", number => button. */
	const OPTION_KEY = 'ocwahello_buttons';

	/**
	 * Every field of a button. Those with a setting start with its value in a new button.
	 *
	 * @return array<string,mixed>
	 */
	public static function blank() {
		$settings = OCWAHELLO_Settings::get_instance();
		$text     = $settings->get( 'shortcode_text_button' );
		return array(
			'id'            => 0,
			'name'          => '',
			'text'          => $text ? $text : __( 'Chat on WhatsApp', 'oneclick-whatsapp-hello' ),
			'message'       => '',   // Empty: the message of the agent, or else the default one.
			'who'           => 'main', // The others are "number" and "agents".
			'phone'         => '',
			'agents'        => array(),
			'icon'          => $settings->get( 'sc_icon' ), // The icon is its own, whatever the look.
			'icon_image'    => $settings->get( 'sc_icon_image' ),
			'icon_position' => $settings->get( 'sc_icon_position' ),
			'icon_size'     => 0,    // As on the Appearance tab, or with a look of its own: goes with the size.
			'align'         => '',   // Empty: as in the settings. Or left, center, right or full.
			'look'          => '',   // Empty: as on the Appearance tab. "own": the next six.
			'bg_color'      => $settings->get( 'sc_bg_color' ),
			'text_color'    => $settings->get( 'sc_text_color' ),
			'hover_color'   => $settings->get( 'sc_hover_color' ),
			'size'          => $settings->get( 'sc_size' ),
			'border_radius' => $settings->get( 'sc_border_radius' ),
			'shadow'        => $settings->get( 'sc_shadow' ),
			'target'        => $settings->get( 'shortcode_target' ),
			'consent'       => 'yes', // Only when the privacy notice is on.
			'offline'       => 'show', // When nobody is there. The others are "message" and "hide".
		);
	}

	/**
	 * All saved buttons.
	 *
	 * @return array<int,array<string,mixed>> Number => button.
	 */
	public static function get_all() {
		$blank = self::blank();
		$list  = array();
		foreach ( get_option( self::OPTION_KEY, array() )['items'] ?? array() as $id => $button ) {
			// Before there was a choice, "icon" was a switch: empty for off.
			$button['icon'] = $button['icon'] ? $button['icon'] : 'no';
			$list[ $id ]    = array_merge( $blank, array( 'icon_position' => 'before' ), $button, array( 'id' => $id ) );
		}
		return $list;
	}

	/**
	 * One saved button.
	 *
	 * @param  int $id Number of the button.
	 * @return array<string,mixed>|null
	 */
	public static function get( $id ) {
		return self::get_all()[ $id ] ?? null;
	}

	/**
	 * Save a button. One without a number gets the next one, which is never that of a deleted button.
	 *
	 * @param  array<string,mixed> $button Clean button.
	 * @return int Its number.
	 */
	public static function save( array $button ) {
		$list        = self::get_all();
		$id          = $button['id'] ? $button['id'] : self::last() + 1;
		$list[ $id ] = $button;
		self::store( $list );
		return $id;
	}

	/**
	 * Delete a button.
	 *
	 * @param int $id Number of the button.
	 */
	public static function delete( $id ) {
		self::store( array_diff_key( self::get_all(), array( $id => 1 ) ) );
	}

	/**
	 * Put these buttons in place of the saved ones.
	 *
	 * @param array<int,array<string,mixed>> $buttons Clean buttons, in any order.
	 */
	public static function replace( array $buttons ) {
		self::store( array_column( $buttons, null, 'id' ) );
	}

	/** Highest number ever given out. */
	private static function last() {
		return (int) ( get_option( self::OPTION_KEY, array() )['last'] ?? 0 );
	}

	/**
	 * Write the option.
	 *
	 * @param array<int,array<string,mixed>> $buttons Number => button.
	 */
	private static function store( array $buttons ) {
		unset( $buttons[0] );
		update_option(
			self::OPTION_KEY,
			array(
				'last'  => max( self::last(), 0, ...array_keys( $buttons ) ),
				'items' => $buttons,
			)
		);
	}

	/** Delete all buttons and the count of numbers. Called on uninstall. */
	public static function delete_all() {
		delete_option( self::OPTION_KEY );
	}

	/**
	 * Clean a button from the form or from a file.
	 *
	 * @param  array<string,mixed> $raw Fields, unslashed.
	 * @return array<string,mixed>
	 */
	public static function sanitize( array $raw ) {
		$raw         = array_filter(
			$raw,
			static function ( $value, $key ) {
				return is_scalar( $value ) || 'agents' === $key;
			},
			ARRAY_FILTER_USE_BOTH
		);
		$one_of      = static function ( $key, array $values ) use ( $raw ) {
			$value = $raw[ $key ] ?? '';
			return in_array( $value, $values, true ) ? $value : $values[0];
		};
		$button      = array(
			'id'      => min( absint( $raw['id'] ?? 0 ), 999999999 ), // "shortcode-" and the number must fit in the column for clicks.
			'name'    => sanitize_text_field( $raw['name'] ?? '' ),
			'text'    => sanitize_text_field( $raw['text'] ?? '' ),
			'message' => ocwahello_sanitize_message( $raw['message'] ?? '' ),
			'who'     => $one_of( 'who', array( 'main', 'number', 'agents' ) ),
			'phone'   => ocwahello_sanitize_phone_number( (string) ( $raw['phone'] ?? '' ) ),
			'agents'  => array_values( array_unique( array_filter( array_map( 'absint', (array) ( $raw['agents'] ?? array() ) ) ) ) ),
			'align'   => $one_of( 'align', array( '', 'left', 'center', 'right', 'full' ) ),
			'look'    => $one_of( 'look', array( '', 'own' ) ),
			'target'  => ocwahello_sanitize_target( $raw['target'] ?? '' ),
			'consent' => ocwahello_sanitize_checkbox( $raw['consent'] ?? '' ),
			'offline' => $one_of( 'offline', array( 'show', 'message', 'hide' ) ),
		);
		$raw['icon'] = empty( $raw['icon'] ) ? 'no' : $raw['icon']; // Empty: the switch it was before, off.
		foreach ( array( 'icon', 'icon_image', 'icon_position', 'icon_size', 'bg_color', 'text_color', 'hover_color', 'size', 'border_radius', 'shadow' ) as $key ) {
			$button[ $key ] = ocwahello_sanitize_setting( 'sc_' . $key, $raw[ $key ] ?? '' );
		}
		return $button;
	}

	/**
	 * What to call a button in lists: its name, or else its text.
	 *
	 * @param  array<string,mixed> $button Button.
	 * @return string
	 */
	public static function label( array $button ) {
		if ( '' !== $button['name'] ) {
			return $button['name'];
		}
		/* translators: %d: number of the button */
		return '' !== $button['text'] ? $button['text'] : sprintf( __( 'Button %d', 'oneclick-whatsapp-hello' ), $button['id'] );
	}

	/**
	 * Saved buttons to choose from in the contact block.
	 *
	 * @return array<int,array{value:string,label:string}>
	 */
	public static function get_choices() {
		return array_values(
			array_map(
				static function ( $button ) {
					return array(
						'value' => (string) $button['id'],
						'label' => self::label( $button ),
					);
				},
				self::get_all()
			)
		);
	}

	/**
	 * The chosen agents that a visitor can reach.
	 *
	 * @param  array<string,mixed> $button Button.
	 * @return array<int,array<string,mixed>> Place among the active agents, as the opening hours script knows them => agent.
	 */
	public static function people( array $button ) {
		return 'agents' !== $button['who'] ? array() : array_filter(
			OCWAHELLO_Agents::get_active(),
			static function ( $agent ) use ( $button ) {
				return in_array( $agent['id'], $button['agents'], true );
			}
		);
	}

	/**
	 * Whether any saved button has a list of agents.
	 *
	 * @return bool
	 */
	public static function have_list() {
		foreach ( self::get_all() as $button ) {
			if ( count( self::people( $button ) ) > 1 ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * The icon of a button.
	 *
	 * @param  array<string,mixed> $button Button, or blank() for one that is not saved.
	 * @return string
	 */
	public static function icon( array $button ) {
		$settings = OCWAHELLO_Settings::get_instance();
		$own      = 'own' === $button['look'];
		$default  = $own ? 0 : $settings->get( 'sc_icon_size' );
		return OCWAHELLO_Appearance::button_icon(
			$own ? $button['size'] : $settings->get( 'sc_size' ),
			$button['icon_size'] ? $button['icon_size'] : $default,
			$button['icon'],
			$button['icon_image']
		);
	}

	/**
	 * The button as attributes of the shortcode, so that a shortcode can still change a part of it.
	 *
	 * @param  array<string,mixed> $button Button.
	 * @return array<string,string>
	 */
	public static function atts( array $button ) {
		return array(
			'agent'   => '',
			'phone'   => 'number' === $button['who'] ? $button['phone'] : '',
			'text'    => $button['text'],
			'message' => $button['message'],
			'icon'    => $button['icon'],
			'target'  => $button['target'] ? $button['target'] : '_self',
			'align'   => $button['align'],
		);
	}
}

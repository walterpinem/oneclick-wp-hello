/**
 * WhatsApp Contact Button — Block Editor Script
 *
 * Registers the block in the editor with a live preview placeholder.
 * The actual rendering is handled server-side via render.php.
 *
 * @package OneClick_WP_Hello
 * @since   1.0.0
 */

( function ( blocks, element, blockEditor, components, i18n ) {
	'use strict';

	var el          = element.createElement;
	var __          = i18n.__;
	var useBlockProps = blockEditor.useBlockProps;
	var InspectorControls = blockEditor.InspectorControls;
	var PanelBody   = components.PanelBody;
	var TextControl = components.TextControl;

	blocks.registerBlockType( 'oneclick-wp-hello/wa-hello-contact', {

		edit: function ( props ) {
			var blockProps = useBlockProps( {
				className: 'ocwahello-block-preview',
			} );
			var agent = props.attributes.agent;

			return el(
				'div',
				blockProps,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Button Settings', 'oneclick-whatsapp-hello' ), initialOpen: true },
						el( TextControl, {
							label: __( 'Agent Number (optional)', 'oneclick-whatsapp-hello' ),
							help:  __( 'Enter a 1-based agent number to target a specific agent, e.g. 2. Leave blank to use global settings.', 'oneclick-whatsapp-hello' ),
							value: agent,
							onChange: function ( val ) {
								props.setAttributes( { agent: val } );
							},
						} )
					)
				),
				el(
					'div',
					{ className: 'ocwahello-block-placeholder' },
					el( 'span', { className: 'ocwahello-block-icon', 'aria-hidden': 'true' }, '💬' ),
					el( 'span', null, __( 'WhatsApp Contact Button', 'oneclick-whatsapp-hello' ) ),
					agent
						? el( 'span', { className: 'ocwahello-block-meta' }, __( 'Agent:', 'oneclick-whatsapp-hello' ) + ' ' + agent )
						: null
				)
			);
		},

		// No save — server-side rendered.
		save: function () {
			return null;
		},
	} );

} )(
	window.wp.blocks,
	window.wp.element,
	window.wp.blockEditor,
	window.wp.components,
	window.wp.i18n
);

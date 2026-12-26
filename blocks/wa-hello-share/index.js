/**
 * WhatsApp Share Button: the block in the editor.
 *
 * The button itself is made by render.php, in the editor too.
 *
 * @param {Object} wp
 * @package OneClick_WP_Hello
 * @since   1.0.0
 */
( function ( wp ) {
	'use strict';

	const el = wp.element.createElement;
	const __ = wp.i18n.__;
	const editor = wp.blockEditor;
	const ui = wp.components;
	const Render = wp.serverSideRender.ServerSideRender || wp.serverSideRender;

	wp.blocks.registerBlockType( 'oneclick-wp-hello/wa-hello-share', {
		edit( props ) {
			const a = props.attributes;

			return el(
				'div',
				editor.useBlockProps(),
				el(
					editor.BlockControls,
					{ group: 'block' },
					el( editor.AlignmentControl, {
						value: a.align,
						onChange( value ) {
							props.setAttributes( { align: value || '' } );
						},
					} )
				),
				el(
					editor.InspectorControls,
					null,
					el(
						ui.PanelBody,
						{ title: __( 'Button', 'oneclick-whatsapp-hello' ) },
						el( ui.TextControl, {
							label: __(
								'Button text',
								'oneclick-whatsapp-hello'
							),
							help: __(
								'Leave empty to use the text from the settings.',
								'oneclick-whatsapp-hello'
							),
							value: a.text,
							onChange( value ) {
								props.setAttributes( { text: value } );
							},
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
						} ),
						el( ui.TextareaControl, {
							label: __( 'Message', 'oneclick-whatsapp-hello' ),
							help:
								__(
									'Leave empty to use the message from the settings.',
									'oneclick-whatsapp-hello'
								) +
								' ' +
								__(
									'Variables such as {page_title} work here too.',
									'oneclick-whatsapp-hello'
								),
							value: a.template,
							onChange( value ) {
								props.setAttributes( { template: value } );
							},
							__nextHasNoMarginBottom: true,
						} )
					)
				),
				el( Render, { block: props.name, attributes: a } )
			);
		},
	} );
} )( window.wp );

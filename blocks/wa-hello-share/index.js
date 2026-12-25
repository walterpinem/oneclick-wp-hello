/**
 * WhatsApp Share Button: the block in the editor.
 *
 * The button itself is made by render.php, in the editor too.
 *
 * @package OneClick_WP_Hello
 * @since   1.0.0
 */
( function ( wp ) {
	'use strict';

	var el     = wp.element.createElement;
	var __     = wp.i18n.__;
	var editor = wp.blockEditor;
	var ui     = wp.components;
	var Render = wp.serverSideRender.ServerSideRender || wp.serverSideRender;

	wp.blocks.registerBlockType( 'oneclick-wp-hello/wa-hello-share', {
		edit: function ( props ) {
			var a = props.attributes;

			return el( 'div', editor.useBlockProps(),
				el( editor.BlockControls, { group: 'block' },
					el( editor.AlignmentControl, {
						value: a.align,
						onChange: function ( value ) { props.setAttributes( { align: value || '' } ); },
					} )
				),
				el( editor.InspectorControls, null,
					el( ui.PanelBody, { title: __( 'Button', 'oneclick-whatsapp-hello' ) },
						el( ui.TextControl, {
							label: __( 'Button text', 'oneclick-whatsapp-hello' ),
							help: __( 'Leave empty to use the text from the settings.', 'oneclick-whatsapp-hello' ),
							value: a.text,
							onChange: function ( value ) { props.setAttributes( { text: value } ); },
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
						} ),
						el( ui.TextareaControl, {
							label: __( 'Message', 'oneclick-whatsapp-hello' ),
							help: __( 'Leave empty to use the message from the settings.', 'oneclick-whatsapp-hello' ) + ' ' + __( 'Variables such as {page_title} work here too.', 'oneclick-whatsapp-hello' ),
							value: a.template,
							onChange: function ( value ) { props.setAttributes( { template: value } ); },
							__nextHasNoMarginBottom: true,
						} )
					)
				),
				el( Render, { block: props.name, attributes: a } )
			);
		},
	} );
} )( window.wp );

/**
 * WhatsApp Share Button — Block Editor Script
 *
 * @package OneClick_WP_Hello
 * @since   1.0.0
 */

( function ( blocks, element, blockEditor, components, i18n ) {
	'use strict';

	var el            = element.createElement;
	var __            = i18n.__;
	var useBlockProps = blockEditor.useBlockProps;
	var InspectorControls = blockEditor.InspectorControls;
	var PanelBody     = components.PanelBody;
	var TextControl   = components.TextControl;

	blocks.registerBlockType( 'oneclick-wp-hello/wa-hello-share', {

		edit: function ( props ) {
			var blockProps = useBlockProps( { className: 'ocwahello-block-preview' } );
			var text       = props.attributes.text;
			var template   = props.attributes.template;

			return el(
				'div',
				blockProps,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Share Button Settings', 'oneclick-whatsapp-hello' ), initialOpen: true },
						el( TextControl, {
							label:    __( 'Button Label (optional)', 'oneclick-whatsapp-hello' ),
							help:     __( 'Leave blank to use the global label.', 'oneclick-whatsapp-hello' ),
							value:    text,
							onChange: function ( val ) { props.setAttributes( { text: val } ); },
						} ),
						el( TextControl, {
							label:    __( 'Message Template (optional)', 'oneclick-whatsapp-hello' ),
							help:     __( 'Supports {page_title} and {page_url}. Leave blank to use the global template.', 'oneclick-whatsapp-hello' ),
							value:    template,
							onChange: function ( val ) { props.setAttributes( { template: val } ); },
						} )
					)
				),
				el(
					'div',
					{ className: 'ocwahello-block-placeholder' },
					el( 'span', { className: 'ocwahello-block-icon', 'aria-hidden': 'true' }, '📤' ),
					el( 'span', null, text || __( 'WhatsApp Share Button', 'oneclick-whatsapp-hello' ) )
				)
			);
		},

		save: function () { return null; },
	} );

} )(
	window.wp.blocks,
	window.wp.element,
	window.wp.blockEditor,
	window.wp.components,
	window.wp.i18n
);

/**
 * WhatsApp Contact Button: the block in the editor.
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
	const saved = ( window.ocwahelloBlocks || {} ).buttons || [];
	const agents = ( window.ocwahelloBlocks || {} ).agents || [];
	const Render = wp.serverSideRender.ServerSideRender || wp.serverSideRender;

	wp.blocks.registerBlockType( 'oneclick-wp-hello/wa-hello-contact', {
		edit( props ) {
			const a = props.attributes;

			function field( type, name, label, help, more ) {
				return el(
					type,
					Object.assign(
						{
							key: name,
							label,
							help,
							value: a[ name ],
							onChange( value ) {
								const change = {};
								change[ name ] = value;
								props.setAttributes( change );
							},
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
						},
						more
					)
				);
			}

			const buttons = [
				{
					value: '',
					label: __(
						'None, set it up here',
						'oneclick-whatsapp-hello'
					),
				},
			].concat( saved );
			if (
				a.button &&
				! saved.some( function ( button ) {
					return button.value === a.button;
				} )
			) {
				buttons.push( { value: a.button, label: a.button } ); // Deleted since.
			}
			const choices = [
				{
					value: '',
					label: __(
						'None, use a number',
						'oneclick-whatsapp-hello'
					),
				},
			].concat( agents );
			if (
				a.agent &&
				! agents.some( function ( agent ) {
					return agent.value === a.agent;
				} )
			) {
				choices.push( { value: a.agent, label: a.agent } ); // Switched off or removed since.
			}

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
						buttons.length > 1 &&
							field(
								ui.SelectControl,
								'button',
								__( 'Saved button', 'oneclick-whatsapp-hello' ),
								a.button
									? __(
											'Change it in WP Hello, under Buttons, Shortcode Builder.',
											'oneclick-whatsapp-hello'
									  )
									: '',
								{
									options: buttons,
									// The rest would change parts of the saved button.
									onChange( value ) {
										props.setAttributes( {
											button: value,
											agent: '',
											phone: '',
											text: '',
											message: '',
										} );
									},
								}
							),
						! a.button &&
							choices.length > 1 &&
							field(
								ui.SelectControl,
								'agent',
								__( 'Agent', 'oneclick-whatsapp-hello' ),
								'',
								{ options: choices }
							),
						! a.button &&
							! a.agent &&
							field(
								ui.TextControl,
								'phone',
								__(
									'WhatsApp number',
									'oneclick-whatsapp-hello'
								),
								__(
									'With the country code. Leave empty to use the number from the settings.',
									'oneclick-whatsapp-hello'
								)
							),
						! a.button &&
							field(
								ui.TextControl,
								'text',
								__( 'Button text', 'oneclick-whatsapp-hello' ),
								a.agent
									? __(
											'Leave empty to show only the icon.',
											'oneclick-whatsapp-hello'
									  )
									: __(
											'Leave empty to use the text from the settings.',
											'oneclick-whatsapp-hello'
									  )
							),
						! a.button &&
							field(
								ui.TextareaControl,
								'message',
								__( 'Message', 'oneclick-whatsapp-hello' ),
								__(
									'Leave empty to use the message from the settings.',
									'oneclick-whatsapp-hello'
								) +
									( ( window.ocwahelloBlocks || {} ).variables
										? ' ' +
										  __(
												'Variables such as {page_title} work here too.',
												'oneclick-whatsapp-hello'
										  )
										: '' ),
								{ __next40pxDefaultSize: undefined }
							)
					)
				),
				el( Render, { block: props.name, attributes: a } )
			);
		},
	} );
} )( window.wp );

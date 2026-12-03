/* eslint-env browser */
/**
 * Register Related Posts block in the editor (required for WP 7+).
 */
( function ( wp, settings ) {
	if (
		! wp ||
		! wp.blocks ||
		! wp.element ||
		! wp.blockEditor ||
		! wp.components ||
		! wp.serverSideRender
	) {
		return;
	}

	settings = settings || window.rhdRelatedPostsEditor || {};
	var strings = settings.strings || {};
	var taxonomyOptions = settings.taxonomies || [];
	var imageSizeOptions = settings.imageSizes || [];
	var blockName = settings.blockName || 'rhd/related-posts';

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useMemo = wp.element.useMemo;
	var registerBlockType = wp.blocks.registerBlockType;
	var unregisterBlockType = wp.blocks.unregisterBlockType;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;
	var TextControl = wp.components.TextControl;
	var CheckboxControl = wp.components.CheckboxControl;
	var ToggleControl = wp.components.ToggleControl;
	var BoxControl =
		wp.components.BoxControl ||
		wp.components.__experimentalBoxControl;
	var ServerSideRender = wp.serverSideRender.default || wp.serverSideRender;
	var useSetting = wp.blockEditor.useSetting;

	var BLOCK_SUPPORTS = {
		html: false,
		align: [ 'wide', 'full' ],
		color: {
			text: true,
			background: true,
			link: true,
			heading: true,
			gradients: true,
			__experimentalDefaultControls: {
				background: true,
				text: true,
				link: true,
				heading: true,
			},
		},
		typography: {
			fontSize: true,
			lineHeight: true,
			fontStyle: true,
			fontWeight: true,
			letterSpacing: true,
			textDecoration: true,
			textTransform: true,
			writingMode: true,
			textAlign: true,
			__experimentalFontFamily: true,
			__experimentalDefaultControls: {
				fontSize: true,
				lineHeight: true,
				fontWeight: true,
			},
		},
		spacing: {
			margin: true,
			padding: true,
			blockGap: true,
			__experimentalDefaultControls: {
				margin: true,
				padding: true,
				blockGap: true,
			},
		},
		border: {
			color: true,
			radius: true,
			style: true,
			width: true,
			__experimentalDefaultControls: {
				color: true,
				radius: true,
				width: true,
			},
		},
	};

	var BLOCK_SELECTORS = {
		root: '.wp-block-rhd-related-posts',
		color: {
			text: '.wp-block-rhd-related-posts',
			background: '.wp-block-rhd-related-posts',
			link: '.wp-block-rhd-related-posts .related-link, .wp-block-rhd-related-posts .related-post__thumbnail-link',
			heading: '.wp-block-rhd-related-posts .rhd-related-posts-title',
		},
		typography: {
			root: '.wp-block-rhd-related-posts',
			heading: '.wp-block-rhd-related-posts .rhd-related-posts-title',
		},
		spacing: {
			margin: '.wp-block-rhd-related-posts',
			padding: '.wp-block-rhd-related-posts',
			blockGap: '.wp-block-rhd-related-posts .rhd-related-posts',
		},
		border: '.wp-block-rhd-related-posts',
	};

	var BLOCK_STYLES = [
		{ name: 'compact', label: 'Compact spacing', isDefault: false },
		{ name: 'spacious', label: 'Spacious spacing', isDefault: false },
	];

	var sanitizeBlockAttributes = wp.blocks.sanitizeBlockAttributes;

	var ORDERBY_OPTIONS = [
		{ label: 'Random', value: 'rand' },
		{ label: 'Post Title', value: 'title' },
		{ label: 'Post Date', value: 'date' },
		{ label: 'Post ID', value: 'ID' },
		{ label: 'None', value: 'none' },
	];

	var HEADING_LEVEL_OPTIONS = [
		{ label: 'H2', value: '2' },
		{ label: 'H3', value: '3' },
		{ label: 'H4', value: '4' },
		{ label: 'H5', value: '5' },
		{ label: 'H6', value: '6' },
	];

	var TITLE_ALIGN_OPTIONS = [
		{ label: strings.alignDefault || 'Default', value: '' },
		{ label: 'Left', value: 'left' },
		{ label: 'Center', value: 'center' },
	];

	var COLUMN_OPTIONS = [
		{ label: strings.alignDefault || 'Auto', value: '0' },
		{ label: '1', value: '1' },
		{ label: '2', value: '2' },
		{ label: '3', value: '3' },
		{ label: '4', value: '4' },
	];

	/**
	 * Whitelist attributes for ServerSideRender REST validation.
	 *
	 * @param {object} attributes Block attributes.
	 * @returns {object}
	 */
	function renderAttributes( attributes ) {
		var showThumbnails =
			attributes.showThumbnails !== undefined
				? !! attributes.showThumbnails
				: true;

		var out = {
			taxonomies: Array.isArray( attributes.taxonomies )
				? attributes.taxonomies.slice()
				: [ 'post_tag' ],
			orderby: attributes.orderby || 'rand',
			lookback:
				typeof attributes.lookback === 'number'
					? attributes.lookback
					: parseInt( attributes.lookback, 10 ) || 0,
			count:
				typeof attributes.count === 'number'
					? attributes.count
					: parseInt( attributes.count, 10 ) || 4,
			imageSize: attributes.imageSize || 'thumbnail',
			text: attributes.text || '',
			showThumbnails: showThumbnails,
			showHeading:
				attributes.showHeading !== undefined
					? !! attributes.showHeading
					: true,
			headingLevel:
				typeof attributes.headingLevel === 'number'
					? attributes.headingLevel
					: parseInt( attributes.headingLevel, 10 ) || 4,
			showDate: !! attributes.showDate,
			columns:
				typeof attributes.columns === 'number'
					? attributes.columns
					: parseInt( attributes.columns, 10 ) || 0,
			listDividers:
				attributes.listDividers !== undefined
					? !! attributes.listDividers
					: true,
			titleAlign: attributes.titleAlign || '',
		};

		if ( attributes.align ) {
			out.align = attributes.align;
		}

		return out;
	}

	/**
	 * Toggle taxonomy slug in the taxonomies attribute array.
	 *
	 * @param {string[]} current Selected slugs.
	 * @param {string} slug Taxonomy slug.
	 * @param {boolean} checked Whether checked.
	 * @returns {string[]}
	 */
	function toggleTaxonomy( current, slug, checked ) {
		var next = Array.isArray( current ) ? current.slice() : [];
		var index = next.indexOf( slug );

		if ( checked && index === -1 ) {
			next.push( slug );
		} else if ( ! checked && index !== -1 ) {
			next.splice( index, 1 );
		}

		if ( next.length === 0 ) {
			next = [ 'post_tag' ];
		}

		return next;
	}

	/**
	 * BoxControl can persist unitless numbers; spacing CSS needs units.
	 *
	 * @param {object|undefined} box Spacing sides.
	 * @returns {object|undefined}
	 */
	function normalizeSpacingBox( box ) {
		if ( ! box || typeof box !== 'object' ) {
			return box;
		}

		var out = {};
		Object.keys( box ).forEach( function ( side ) {
			var value = box[ side ];
			if ( value === undefined || value === null || value === '' ) {
				return;
			}
			if ( typeof value === 'number' ) {
				out[ side ] = String( value ) + 'px';
				return;
			}
			if (
				typeof value === 'string' &&
				/^\d+(\.\d+)?$/.test( value.trim() )
			) {
				out[ side ] = value.trim() + 'px';
				return;
			}
			out[ side ] = String( value );
		} );

		return Object.keys( out ).length ? out : undefined;
	}

	/**
	 * @param {object} props Block edit props.
	 * @returns {object}
	 */
	function Edit( props ) {
		var blockProps = useBlockProps();
		var attributes = props.attributes;
		var setAttributes = props.setAttributes;
		var context = props.context || {};
		var spacingUnits = useSetting( 'spacing.units' ) || [
			'px',
			'em',
			'rem',
			'%',
			'vw',
			'vh',
		];

		var showThumbnails =
			attributes.showThumbnails !== undefined
				? attributes.showThumbnails
				: true;

		var postType = context.postType || '';
		var ssrAttributes = useMemo(
			function () {
				if ( typeof sanitizeBlockAttributes === 'function' ) {
					return sanitizeBlockAttributes( blockName, attributes );
				}
				return renderAttributes( attributes );
			},
			[ attributes ]
		);

		var urlQueryArgs = useMemo(
			function () {
				var args = {};
				if ( context.postId ) {
					args.post_id = context.postId;
				}
				return args;
			},
			[ context.postId ]
		);

		var taxonomyControls = taxonomyOptions.map( function ( tax ) {
			var disabled =
				postType &&
				tax.objectTypes &&
				tax.objectTypes.indexOf( postType ) === -1;
			var checked =
				Array.isArray( attributes.taxonomies ) &&
				attributes.taxonomies.indexOf( tax.slug ) !== -1;

			return el( CheckboxControl, {
				key: tax.slug,
				label: tax.name,
				checked: checked,
				disabled: disabled,
				help: disabled ? strings.taxonomyDisabled : '',
				onChange: function ( isChecked ) {
					setAttributes( {
						taxonomies: toggleTaxonomy(
							attributes.taxonomies,
							tax.slug,
							isChecked
						),
					} );
				},
			} );
		} );

		var imageSelectOptions = imageSizeOptions.map( function ( item ) {
			return {
				label: item.label,
				value: item.slug,
			};
		} );

		return el(
			Fragment,
			null,
			el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: strings.panelFormat || 'Format & layout', initialOpen: true },
					el( ToggleControl, {
						label: strings.showThumbnails || 'Show thumbnails',
						help: strings.showThumbnailsHelp || '',
						checked: showThumbnails,
						onChange: function ( value ) {
							setAttributes( { showThumbnails: value } );
						},
					} ),
					el( ToggleControl, {
						label: strings.showHeading || 'Show heading',
						checked:
							attributes.showHeading !== undefined
								? attributes.showHeading
								: true,
						onChange: function ( value ) {
							setAttributes( { showHeading: value } );
						},
					} ),
					( attributes.showHeading === undefined ||
						attributes.showHeading ) &&
						el(
							Fragment,
							{ key: 'heading-level-help' },
							el( SelectControl, {
								label: strings.headingLevel || 'Heading level',
								value:
									typeof attributes.headingLevel === 'number'
										? attributes.headingLevel
										: 4,
								options: HEADING_LEVEL_OPTIONS,
								onChange: function ( value ) {
									setAttributes( {
										headingLevel: parseInt( value, 10 ) || 4,
									} );
								},
							} ),
							el(
								'p',
								{
									className: 'components-base-control__help',
								},
								strings.headingStyleHelp ||
									'In the block Styles sidebar, use Colors and Typography → Heading to style the section title.'
							)
						),
					BoxControl &&
						el( BoxControl, {
							label: strings.itemPadding || 'List item padding',
							help:
								strings.itemPaddingHelp ||
								'Padding inside each related post card or list row.',
							units: spacingUnits,
							values:
								attributes.style &&
								attributes.style.spacing &&
								attributes.style.spacing.item &&
								attributes.style.spacing.item.padding
									? attributes.style.spacing.item.padding
									: undefined,
							onChange: function ( nextValue ) {
								var style = Object.assign(
									{},
									attributes.style || {}
								);
								var spacing = Object.assign(
									{},
									style.spacing || {}
								);
								var padding = normalizeSpacingBox( nextValue );
								if ( ! padding ) {
									delete spacing.item;
								} else {
									spacing.item = { padding: padding };
								}
								style.spacing = spacing;
								setAttributes( { style: style } );
							},
						} ),
					el( SelectControl, {
						label: strings.titleAlign || 'Title alignment',
						value: attributes.titleAlign || '',
						options: TITLE_ALIGN_OPTIONS,
						onChange: function ( value ) {
							setAttributes( { titleAlign: value } );
						},
					} ),
					! showThumbnails &&
						el( ToggleControl, {
							label: strings.listDividers || 'Dividers between items',
							checked:
								attributes.listDividers !== undefined
									? attributes.listDividers
									: true,
							onChange: function ( value ) {
								setAttributes( { listDividers: value } );
							},
						} ),
					! showThumbnails &&
						el( ToggleControl, {
							label: strings.showDate || 'Show post date',
							checked: !! attributes.showDate,
							onChange: function ( value ) {
								setAttributes( { showDate: value } );
							},
						} ),
					showThumbnails &&
						el( SelectControl, {
							label: strings.columns || 'Columns (thumbnails)',
							value:
								typeof attributes.columns === 'number'
									? attributes.columns
									: 0,
							options: COLUMN_OPTIONS,
							onChange: function ( value ) {
								setAttributes( {
									columns: parseInt( value, 10 ) || 0,
								} );
							},
						} ),
					showThumbnails &&
						el( SelectControl, {
							label: strings.imageSize || 'Image size',
							value: attributes.imageSize || 'thumbnail',
							options: imageSelectOptions,
							onChange: function ( value ) {
								setAttributes( { imageSize: value } );
							},
						} )
				),
				el(
					PanelBody,
					{
						title: strings.panelTitle || 'Related Posts',
						initialOpen: false,
					},
					el(
						'fieldset',
						{
							className: 'rhd-related-posts__taxonomies',
							'aria-labelledby': 'rhd-related-taxonomies-legend',
						},
						el(
							'p',
							{
								id: 'rhd-related-taxonomies-legend',
								className: 'rhd-related-posts__taxonomies-label',
							},
							strings.taxonomiesLabel || 'Match by taxonomies'
						),
						el(
							'p',
							{ className: 'components-base-control__help' },
							strings.taxonomiesHelp || ''
						),
						taxonomyControls
					),
					el( SelectControl, {
						label: strings.orderby || 'Order by',
						value: attributes.orderby || 'rand',
						options: ORDERBY_OPTIONS,
						onChange: function ( value ) {
							setAttributes( { orderby: value } );
						},
					} ),
					el( TextControl, {
						label: strings.lookback || 'Lookback (days)',
						type: 'number',
						min: 0,
						value:
							typeof attributes.lookback === 'number'
								? String( attributes.lookback )
								: '0',
						onChange: function ( value ) {
							setAttributes( {
								lookback: parseInt( value, 10 ) || 0,
							} );
						},
					} ),
					el( TextControl, {
						label: strings.count || 'Number of posts',
						type: 'number',
						min: 1,
						value:
							typeof attributes.count === 'number'
								? String( attributes.count )
								: '4',
						onChange: function ( value ) {
							var parsed = parseInt( value, 10 ) || 1;
							setAttributes( { count: Math.max( 1, parsed ) } );
						},
					} ),
					el( TextControl, {
						label: strings.heading || 'Heading text',
						value: attributes.text || '',
						onChange: function ( value ) {
							setAttributes( { text: value } );
						},
					} )
				)
			),
			el(
				'div',
				blockProps,
				el( ServerSideRender, {
					block: blockName,
					attributes: ssrAttributes,
					urlQueryArgs: urlQueryArgs,
					skipBlockSupportAttributes: false,
					EmptyResponsePlaceholder: function () {
						return el(
							'p',
							{ className: 'rhd-related-posts__empty-preview' },
							strings.previewUnavailable ||
								'Preview could not be loaded. Save and reload the editor, or check block settings.'
						);
					},
				} )
			)
		);
	}

	if ( wp.blocks.getBlockType( blockName ) ) {
		unregisterBlockType( blockName );
	}

	registerBlockType( blockName, {
		apiVersion: 3,
		title: 'Related Posts',
		category: 'widgets',
		icon: 'excerpt-view',
		description:
			'Displays posts related to the current post by shared taxonomy terms.',
		supports: BLOCK_SUPPORTS,
		selectors: BLOCK_SELECTORS,
		styles: BLOCK_STYLES,
		usesContext: [ 'postId', 'postType' ],
		attributes: {
			align: { type: 'string' },
			taxonomies: {
				type: 'array',
				default: [ 'post_tag' ],
			},
			orderby: { type: 'string', default: 'rand' },
			lookback: { type: 'integer', default: 0 },
			count: { type: 'integer', default: 4 },
			imageSize: { type: 'string', default: 'thumbnail' },
			text: { type: 'string', default: 'You may also like...' },
			showThumbnails: { type: 'boolean', default: true },
			showHeading: { type: 'boolean', default: true },
			headingLevel: { type: 'integer', default: 4 },
			showDate: { type: 'boolean', default: false },
			columns: { type: 'integer', default: 0 },
			listDividers: { type: 'boolean', default: true },
			titleAlign: { type: 'string', default: '' },
		},
		edit: Edit,
		save: function () {
			return null;
		},
	} );
} )( window.wp, window.rhdRelatedPostsEditor );
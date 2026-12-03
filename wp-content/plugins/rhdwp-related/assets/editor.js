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
	var ServerSideRender = wp.serverSideRender.default || wp.serverSideRender;

	var ORDERBY_OPTIONS = [
		{ label: 'Random', value: 'rand' },
		{ label: 'Post Title', value: 'title' },
		{ label: 'Post Date', value: 'date' },
		{ label: 'Post ID', value: 'ID' },
		{ label: 'None', value: 'none' },
	];

	/**
	 * Whitelist attributes for ServerSideRender REST validation.
	 *
	 * @param {object} attributes Block attributes.
	 * @returns {object}
	 */
	function renderAttributes( attributes ) {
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
	 * @param {object} props Block edit props.
	 * @returns {object}
	 */
	function Edit( props ) {
		var blockProps = useBlockProps();
		var attributes = props.attributes;
		var setAttributes = props.setAttributes;
		var context = props.context || {};

		var postType = context.postType || '';
		var ssrAttributes = useMemo(
			function () {
				return renderAttributes( attributes );
			},
			[
				attributes.align,
				attributes.taxonomies,
				attributes.orderby,
				attributes.lookback,
				attributes.count,
				attributes.imageSize,
				attributes.text,
			]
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
					{ title: strings.panelTitle || 'Related Posts', initialOpen: true },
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
					} ),
					el( SelectControl, {
						label: strings.imageSize || 'Image size',
						value: attributes.imageSize || 'thumbnail',
						options: imageSelectOptions,
						onChange: function ( value ) {
							setAttributes( { imageSize: value } );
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
					EmptyResponsePlaceholder: function () {
						return el(
							'p',
							{ className: 'rhd-related-posts__empty-preview' },
							context.postId
								? strings.emptyPreviewEditor ||
										'No related posts found for the current preview post.'
								: strings.emptyPreview ||
										'Related posts appear when this template is previewed with a post.'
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
		supports: {
			html: false,
			align: [ 'wide', 'full' ],
		},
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
		},
		edit: Edit,
		save: function () {
			return null;
		},
	} );
} )( window.wp, window.rhdRelatedPostsEditor );
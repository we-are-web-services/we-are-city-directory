import { registerBlockType } from '@wordpress/blocks';
import { InspectorControls } from '@wordpress/block-editor';
import { PanelBody, SelectControl, TextControl } from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';
import metadata from './block.json';

const postTypeOptions = [
	{ label: 'Site default', value: '' },
	...( ( window.cdBlocksData && window.cdBlocksData.postTypes ) || [] ),
];

// Same four values CD_Search::query()'s own orderby branches and the [cd_search_form] Sort
// dropdown already use — "Highest Rated" only offered when Reviews & Ratings is actually on,
// matching that dropdown's own conditional (CD_Reviews::enabled(), threaded through via
// window.cdBlocksData.reviewsEnabled so this editor-side list doesn't drift from it).
const orderbyOptions = [
	{ label: 'Newest', value: '' },
	{ label: 'Alphabetical (A-Z)', value: 'title' },
	{ label: 'Random', value: 'random' },
	...( ( window.cdBlocksData && window.cdBlocksData.reviewsEnabled )
		? [ { label: 'Highest Rated', value: 'rating' } ]
		: [] ),
];

registerBlockType( metadata.name, {
	edit: ( { attributes, setAttributes } ) => {
		const { postType, category, orderby } = attributes;
		return (
			<>
				<InspectorControls>
					<PanelBody title="Settings">
						<SelectControl
							label="Custom Post Type"
							value={ postType }
							options={ postTypeOptions }
							onChange={ ( value ) => setAttributes( { postType: value } ) }
						/>
						<TextControl
							label="Category Slug (optional)"
							value={ category }
							onChange={ ( value ) => setAttributes( { category: value } ) }
						/>
						<SelectControl
							label="Default Sort Order"
							help="A visitor's own choice from a paired Search Form always overrides this."
							value={ orderby }
							options={ orderbyOptions }
							onChange={ ( value ) => setAttributes( { orderby: value } ) }
						/>
					</PanelBody>
				</InspectorControls>
				<ServerSideRender block={ metadata.name } attributes={ attributes } />
			</>
		);
	},
	save: () => null,
} );

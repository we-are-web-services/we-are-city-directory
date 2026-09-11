import { registerBlockType } from '@wordpress/blocks';
import { InspectorControls } from '@wordpress/block-editor';
import { PanelBody, SelectControl, TextControl } from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';
import metadata from './block.json';

const postTypeOptions = [
	{ label: 'Site default', value: '' },
	...( ( window.cdBlocksData && window.cdBlocksData.postTypes ) || [] ),
];

registerBlockType( metadata.name, {
	edit: ( { attributes, setAttributes } ) => {
		const { postType, category } = attributes;
		return (
			<>
				<InspectorControls>
					<PanelBody title="Settings">
						<SelectControl
							label="Directory Type"
							value={ postType }
							options={ postTypeOptions }
							onChange={ ( value ) => setAttributes( { postType: value } ) }
						/>
						<TextControl
							label="Category Slug (optional)"
							value={ category }
							onChange={ ( value ) => setAttributes( { category: value } ) }
						/>
					</PanelBody>
				</InspectorControls>
				<ServerSideRender block={ metadata.name } attributes={ attributes } />
			</>
		);
	},
	save: () => null,
} );

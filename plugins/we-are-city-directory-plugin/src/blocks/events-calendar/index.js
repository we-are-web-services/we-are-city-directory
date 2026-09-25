import { registerBlockType } from '@wordpress/blocks';
import { InspectorControls } from '@wordpress/block-editor';
import { PanelBody, SelectControl } from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';
import metadata from './block.json';

const postTypeOptions = [
	{ label: 'First events-enabled type', value: '' },
	...( ( window.cdBlocksData && window.cdBlocksData.postTypes ) || [] ),
];

registerBlockType( metadata.name, {
	edit: ( { attributes, setAttributes } ) => {
		const { postType } = attributes;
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
					</PanelBody>
				</InspectorControls>
				<ServerSideRender block={ metadata.name } attributes={ attributes } />
			</>
		);
	},
	save: () => null,
} );

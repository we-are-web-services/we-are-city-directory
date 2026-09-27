import { registerBlockType } from '@wordpress/blocks';
import { useBlockProps } from '@wordpress/block-editor';
import ServerSideRender from '@wordpress/server-side-render';
import metadata from './block.json';
import { DisplayInspector } from '../../shared/display-controls';

// Attributes come from the server (CD_Listing_Display::schema( 'categories' )).
registerBlockType( metadata.name, {
	edit: ( { attributes, setAttributes } ) => (
		<div { ...useBlockProps() }>
			<DisplayInspector kind="categories" attributes={ attributes } setAttributes={ setAttributes } />
			<ServerSideRender block={ metadata.name } attributes={ attributes } />
		</div>
	),
	save: () => null,
} );

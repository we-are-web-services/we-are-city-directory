import { registerBlockType } from '@wordpress/blocks';
import { useBlockProps } from '@wordpress/block-editor';
import metadata from './block.json';
import { DisplayInspector } from '../../shared/display-controls';

// Attributes come from the server (CD_Listing_Display::schema( 'recent' )). There's no live
// preview: what shows depends on each visitor's own history.
registerBlockType( metadata.name, {
	edit: ( { attributes, setAttributes } ) => (
		<div { ...useBlockProps( { className: 'cd-block-placeholder' } ) }>
			<DisplayInspector kind="recent" attributes={ attributes } setAttributes={ setAttributes } />
			<p><strong>{ attributes.heading || 'Recently viewed' }</strong></p>
			<p>Shows the listings each visitor viewed most recently. It stays hidden until they have viewed some.</p>
		</div>
	),
	save: () => null,
} );

import { registerBlockType } from '@wordpress/blocks';
import { useBlockProps } from '@wordpress/block-editor';
import metadata from './block.json';
import { DisplayInspector } from '../../shared/display-controls';

// Attributes come from the server (CD_Listing_Display::schema( 'favourites' )). There's no live
// preview: what shows depends on each visitor's own picks.
registerBlockType( metadata.name, {
	edit: ( { attributes, setAttributes } ) => (
		<div { ...useBlockProps( { className: 'cd-block-placeholder' } ) }>
			<DisplayInspector kind="favourites" attributes={ attributes } setAttributes={ setAttributes } />
			<p><strong>{ attributes.heading || 'My favourites' }</strong></p>
			<p>Shows the listings each visitor picked with the thumbs-up. Their picks stay in their own browser.</p>
		</div>
	),
	save: () => null,
} );

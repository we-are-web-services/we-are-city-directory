import { registerBlockType } from '@wordpress/blocks';
import { useBlockProps } from '@wordpress/block-editor';
import ServerSideRender from '@wordpress/server-side-render';
import metadata from './block.json';
import { DisplayInspector } from '../../shared/display-controls';

registerBlockType( metadata.name, {
	edit: ( { attributes, setAttributes } ) => (
		<div { ...useBlockProps() }>
			<DisplayInspector kind="spotlight" attributes={ attributes } setAttributes={ setAttributes } />
			<ServerSideRender
				block={ metadata.name }
				attributes={ attributes }
				EmptyResponsePlaceholder={ () => (
					<p className="description">Nothing shows on the page yet. With slides off: no listing with its own featured image holds the chosen badges in the chosen types and categories. With slides on: add a slide and choose its image.</p>
				) }
			/>
		</div>
	),
	save: () => null,
} );

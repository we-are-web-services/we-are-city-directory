import { registerBlockType } from '@wordpress/blocks';
import { InspectorControls, MediaUpload, MediaUploadCheck, useBlockProps } from '@wordpress/block-editor';
import { Button, PanelBody, Placeholder, SelectControl, TextControl } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import ServerSideRender from '@wordpress/server-side-render';
import metadata from './block.json';

const POSITIONS = [
	{ label: 'Left', value: 'left' },
	{ label: 'Center', value: 'center' },
	{ label: 'Right', value: 'right' },
];

const RATIOS = [
	{ label: 'Wide banner (21:9)', value: '21-9' },
	{ label: 'Panorama (2:1)', value: '2-1' },
	{ label: 'Widescreen (16:9)', value: '16-9' },
	{ label: 'Photo (3:2)', value: '3-2' },
	{ label: 'Photo (4:3)', value: '4-3' },
];

function ImagePicker( { imageId, onSelect, children } ) {
	return (
		<MediaUploadCheck>
			<MediaUpload
				allowedTypes={ [ 'image' ] }
				value={ imageId || undefined }
				onSelect={ ( media ) => onSelect( media.id ) }
				render={ ( { open } ) => children( open ) }
			/>
		</MediaUploadCheck>
	);
}

registerBlockType( metadata.name, {
	edit: ( { attributes, setAttributes } ) => {
		const { imageId, headline, text, buttonLabel, buttonUrl, textPosition, imageRatio } = attributes;
		const postId = useSelect( ( select ) => select( 'core/editor' ).getCurrentPostId(), [] );

		return (
			<div { ...useBlockProps() }>
				<InspectorControls>
					<PanelBody title="Image">
						<ImagePicker imageId={ imageId } onSelect={ ( id ) => setAttributes( { imageId: id } ) }>
							{ ( open ) => (
								<Button variant="secondary" onClick={ open }>
									{ imageId ? 'Replace the image' : 'Choose an image' }
								</Button>
							) }
						</ImagePicker>
						{ imageId ? (
							<Button variant="link" isDestructive onClick={ () => setAttributes( { imageId: 0 } ) } style={ { marginLeft: 12 } }>
								Remove
							</Button>
						) : null }
						<SelectControl
							__nextHasNoMarginBottom
							label="Shape"
							value={ imageRatio }
							options={ RATIOS }
							onChange={ ( value ) => setAttributes( { imageRatio: value } ) }
						/>
					</PanelBody>
					<PanelBody title="Text over the image">
						<TextControl
							__nextHasNoMarginBottom
							label="Headline"
							help="Leave blank to show the page's title."
							value={ headline }
							onChange={ ( value ) => setAttributes( { headline: value } ) }
						/>
						<TextControl
							__nextHasNoMarginBottom
							label="Line of text"
							value={ text }
							onChange={ ( value ) => setAttributes( { text: value } ) }
						/>
						<TextControl
							__nextHasNoMarginBottom
							label="Button label"
							help="The button shows only when it has both a label and a link."
							value={ buttonLabel }
							onChange={ ( value ) => setAttributes( { buttonLabel: value } ) }
						/>
						<TextControl
							__nextHasNoMarginBottom
							label="Button link"
							value={ buttonUrl }
							onChange={ ( value ) => setAttributes( { buttonUrl: value } ) }
						/>
						<SelectControl
							__nextHasNoMarginBottom
							label="Text position"
							value={ textPosition }
							options={ POSITIONS }
							onChange={ ( value ) => setAttributes( { textPosition: value } ) }
						/>
					</PanelBody>
				</InspectorControls>
				{ imageId ? (
					<ServerSideRender block={ metadata.name } attributes={ attributes } urlQueryArgs={ { post_id: postId } } />
				) : (
					<Placeholder icon="format-image" label="Page Header Image" instructions="Choose any image from the Media Library. The page's title shows over it, like the Featured Listing header.">
						<ImagePicker imageId={ imageId } onSelect={ ( id ) => setAttributes( { imageId: id } ) }>
							{ ( open ) => (
								<Button variant="primary" onClick={ open }>
									Choose an image
								</Button>
							) }
						</ImagePicker>
					</Placeholder>
				) }
			</div>
		);
	},
	save: () => null,
} );

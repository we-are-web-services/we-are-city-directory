import { registerBlockType } from '@wordpress/blocks';
import { InspectorControls } from '@wordpress/block-editor';
import { PanelBody, SelectControl, TextControl, ToggleControl, Notice } from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';
import metadata from './block.json';

const tagOptions = [
	{ label: 'Title', value: 'title' },
	{ label: 'Description', value: 'content' },
	{ label: 'Featured Image', value: 'image' },
	{ label: 'Address', value: 'address' },
	{ label: 'Map', value: 'map' },
	{ label: 'Categories', value: 'categories' },
	{ label: 'Rating', value: 'rating' },
	{ label: 'Reviews', value: 'reviews' },
	{ label: 'One Custom Field', value: 'field' },
	{ label: 'All Custom Fields', value: 'fields' },
	{ label: 'Claim This Listing', value: 'claim' },
	{ label: 'Contact Form', value: 'contact' },
	{ label: 'Event Details', value: 'event_details' },
	{ label: 'Linked Listings', value: 'linked' },
	{ label: 'Badges', value: 'badges' },
	{ label: 'Hours (Open now)', value: 'hours' },
	{ label: 'Get Directions', value: 'directions' },
	{ label: 'Report This Listing', value: 'report' },
	{ label: 'Favourite (thumbs-up)', value: 'favourite' },
	{ label: 'Photos (slider or grid)', value: 'gallery' },
	{ label: 'Next / Previous Listing', value: 'next_prev' },
	{ label: 'Features (ticked boxes and tags)', value: 'features' },
];

const imageSizeOptions = [
	{ label: 'Thumbnail', value: 'thumbnail' },
	{ label: 'Medium', value: 'medium' },
	{ label: 'Large', value: 'large' },
	{ label: 'Full Size', value: 'full' },
];

const postTypeOptions = [
	{ label: '— Choose —', value: '' },
	...( ( window.cdBlocksData && window.cdBlocksData.postTypes ) || [] ),
];

function fieldKeyOptions( postType ) {
	const fields = ( window.cdBlocksData && window.cdBlocksData.fieldsByType && window.cdBlocksData.fieldsByType[ postType ] ) || [];
	return [ { label: '— Choose —', value: '' }, ...fields.map( ( f ) => ( { label: f.label, value: f.key } ) ) ];
}

registerBlockType( metadata.name, {
	edit: ( { attributes, setAttributes } ) => {
		const { tag, size, helperPostType, fieldKey, exclude, linkedPostType, sameCategory, featuresSource, featuresFields } = attributes;
		return (
			<>
				<InspectorControls>
					<PanelBody title="Settings">
						<SelectControl
							label="Show"
							value={ tag }
							options={ tagOptions }
							onChange={ ( value ) => setAttributes( { tag: value } ) }
						/>
						{ 'image' === tag && (
							<SelectControl
								label="Image Size"
								value={ size }
								options={ imageSizeOptions }
								onChange={ ( value ) => setAttributes( { size: value } ) }
							/>
						) }
						{ 'field' === tag && (
							<>
								<SelectControl
									label="Custom Post Type (to pick a field from)"
									value={ helperPostType }
									options={ postTypeOptions }
									onChange={ ( value ) => setAttributes( { helperPostType: value, fieldKey: '' } ) }
								/>
								<SelectControl
									label="Field"
									value={ fieldKey }
									options={ fieldKeyOptions( helperPostType ) }
									onChange={ ( value ) => setAttributes( { fieldKey: value } ) }
								/>
							</>
						) }
						{ 'fields' === tag && (
							<TextControl
								label="Exclude Keys (comma-separated, optional)"
								value={ exclude }
								onChange={ ( value ) => setAttributes( { exclude: value } ) }
							/>
						) }
						{ 'next_prev' === tag && (
							<ToggleControl
								label="Only listings in the same category"
								checked={ !! sameCategory }
								onChange={ ( value ) => setAttributes( { sameCategory: value } ) }
							/>
						) }
						{ 'features' === tag && (
							<>
								<SelectControl
									label="Show"
									value={ featuresSource }
									options={ [
										{ label: 'Ticked checkbox fields and tags', value: 'all' },
										{ label: 'Ticked checkbox fields only', value: 'fields' },
										{ label: 'Tags only', value: 'tags' },
									] }
									onChange={ ( value ) => setAttributes( { featuresSource: value } ) }
								/>
								<TextControl
									label="Only these checkbox fields (keys, comma-separated, optional)"
									value={ featuresFields }
									onChange={ ( value ) => setAttributes( { featuresFields: value } ) }
								/>
							</>
						) }
						{ 'linked' === tag && (
							<SelectControl
								label="Only Show This Custom Post Type"
								value={ linkedPostType }
								options={ postTypeOptions }
								onChange={ ( value ) => setAttributes( { linkedPostType: value } ) }
							/>
						) }
					</PanelBody>
				</InspectorControls>
				<Notice status="info" isDismissible={ false }>
					Preview only shows real data when this page is actually being viewed as a
					listing's detail page — it will render blank here since you're editing the
					template itself.
				</Notice>
				<ServerSideRender block={ metadata.name } attributes={ attributes } />
			</>
		);
	},
	save: () => null,
} );

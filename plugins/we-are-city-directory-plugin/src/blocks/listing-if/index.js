import { registerBlockType } from '@wordpress/blocks';
import { InspectorControls, InnerBlocks, useBlockProps } from '@wordpress/block-editor';
import { PanelBody, SelectControl, TextControl, Notice } from '@wordpress/components';
import metadata from './block.json';

const postTypeOptions = [
	{ label: '— Choose —', value: '' },
	...( ( window.cdBlocksData && window.cdBlocksData.postTypes ) || [] ),
];

function fieldOptions( postType ) {
	const fields = ( window.cdBlocksData && window.cdBlocksData.fieldsByType && window.cdBlocksData.fieldsByType[ postType ] ) || [];
	return [
		{ label: '— Choose —', value: '' },
		{ label: 'Badges (slugs)', value: 'badge' },
		{ label: 'Has a main photo', value: 'image' },
		{ label: 'Address line 1', value: 'address_line1' },
		{ label: 'City', value: 'city' },
		...fields.map( ( f ) => ( { label: f.label, value: f.key } ) ),
	];
}

const ruleOptions = [
	{ label: 'is checked', value: 'checked' },
	{ label: 'is not checked', value: 'not_checked' },
	{ label: 'is not empty', value: 'not_empty' },
	{ label: 'is empty', value: 'empty' },
	{ label: 'equals', value: 'equals' },
	{ label: 'contains', value: 'contains' },
];

registerBlockType( metadata.name, {
	edit: ( { attributes, setAttributes } ) => {
		const { helperPostType, field, rule, value } = attributes;
		const blockProps = useBlockProps( { className: 'cd-listing-if-editor' } );
		const ruleLabel = ( ruleOptions.find( ( r ) => r.value === rule ) || ruleOptions[ 0 ] ).label;
		return (
			<>
				<InspectorControls>
					<PanelBody title="Condition">
						<SelectControl
							label="Custom Post Type (to pick a field from)"
							value={ helperPostType }
							options={ postTypeOptions }
							onChange={ ( v ) => setAttributes( { helperPostType: v } ) }
						/>
						<SelectControl
							label="Field"
							value={ field }
							options={ fieldOptions( helperPostType ) }
							onChange={ ( v ) => setAttributes( { field: v } ) }
						/>
						<TextControl
							label="…or type a field key"
							value={ field }
							onChange={ ( v ) => setAttributes( { field: v } ) }
						/>
						<SelectControl
							label="Rule"
							value={ rule }
							options={ ruleOptions }
							onChange={ ( v ) => setAttributes( { rule: v } ) }
						/>
						{ ( 'equals' === rule || 'contains' === rule ) && (
							<TextControl label="Value" value={ value } onChange={ ( v ) => setAttributes( { value: v } ) } />
						) }
					</PanelBody>
				</InspectorControls>
				<div { ...blockProps }>
					<Notice status="info" isDismissible={ false }>
						{ field
							? `Shown only when "${ field }" ${ ruleLabel }${ 'equals' === rule || 'contains' === rule ? ` "${ value }"` : '' }.`
							: 'Choose a field in the block settings. Until then the content always shows.' }
					</Notice>
					<InnerBlocks />
				</div>
			</>
		);
	},
	save: () => <InnerBlocks.Content />,
} );

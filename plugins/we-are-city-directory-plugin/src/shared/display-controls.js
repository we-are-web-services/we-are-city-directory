/**
 * Sidebar controls for the Listings and Featured Listing blocks, built from the same settings
 * list the shortcodes, Divi modules and Shortcode Builder use (CD_Listing_Display::schema(),
 * passed in as window.cdBlocksData.listingDisplay). Content groups go on the block's Settings
 * tab, layout/card/map groups on its Styles tab, like GeoDirectory's Content/Design split.
 */
import { InspectorControls } from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	TextControl,
	ToggleControl,
	CheckboxControl,
	BaseControl,
} from '@wordpress/components';

const data = ( window.cdBlocksData && window.cdBlocksData.listingDisplay ) || {
	schema: {},
	groups: {},
	styleGroups: [],
	sources: {},
};

export function schemaFor( kind ) {
	return data.schema[ kind ] || [];
}

/** Block attributes are stored only when changed; read everything through the defaults. */
function valuesWithDefaults( fields, attributes ) {
	const values = {};
	fields.forEach( ( field ) => {
		const v = attributes[ field.key ];
		values[ field.key ] = v === undefined || v === null ? field.default : v;
	} );
	return values;
}

function effectivePostType( values, attributes ) {
	return values.post_type || attributes.postType || data.sources.defaultPostType || '';
}

function optionsFor( field, postType ) {
	if ( field.options ) {
		return Object.keys( field.options ).map( ( value ) => ( { value, label: field.options[ value ] } ) );
	}
	const sources = data.sources;
	switch ( field.source ) {
		case 'post_types':
			return [ { value: '', label: field.empty || '' }, ...( sources.post_types || [] ) ];
		case 'sort':
			return [ { value: '', label: field.empty || '' }, ...( ( sources.sort || {} )[ postType ] || [] ) ];
		case 'categories':
			return ( sources.categories || {} )[ postType ] || [];
		case 'categories_all':
			return sources.categories_all || [];
		case 'categories_typed':
			return sources.categories_typed || [];
		case 'tags':
			return ( sources.tags || {} )[ postType ] || [];
		case 'badges':
			return sources.badges || [];
		case 'layouts':
			return sources.layouts || [];
		default:
			return [];
	}
}

function isShown( field, values ) {
	if ( ! field.show_if ) {
		return true;
	}
	return Object.keys( field.show_if ).every( ( key ) => field.show_if[ key ].indexOf( values[ key ] ) !== -1 );
}

function Control( { field, value, postType, onChange } ) {
	const help = field.help || undefined;
	switch ( field.type ) {
		case 'toggle':
			return (
				<ToggleControl
					__nextHasNoMarginBottom
					label={ field.label }
					help={ help }
					checked={ 'yes' === value }
					onChange={ ( checked ) => onChange( checked ? 'yes' : 'no' ) }
				/>
			);
		case 'select':
			return (
				<SelectControl
					__nextHasNoMarginBottom
					label={ field.label }
					help={ help }
					value={ value }
					options={ optionsFor( field, postType ) }
					onChange={ onChange }
				/>
			);
		case 'multicheck': {
			const options = optionsFor( field, postType ).filter( ( o ) => o.value !== '' );
			const picked = String( value || '' ).split( ',' ).filter( Boolean );
			return (
				<BaseControl __nextHasNoMarginBottom label={ field.label } help={ help }>
					{ options.length === 0 && <p className="description">—</p> }
					{ options.map( ( option ) => (
						<CheckboxControl
							__nextHasNoMarginBottom
							key={ option.value }
							label={ option.label }
							checked={ picked.indexOf( option.value ) !== -1 }
							onChange={ ( checked ) => {
								const next = checked
									? [ ...picked, option.value ]
									: picked.filter( ( v ) => v !== option.value );
								onChange( next.join( ',' ) );
							} }
						/>
					) ) }
				</BaseControl>
			);
		}
		case 'number':
			return (
				<TextControl
					__nextHasNoMarginBottom
					label={ field.label }
					help={ help }
					type="number"
					min={ 0 }
					value={ value }
					onChange={ onChange }
				/>
			);
		default:
			return (
				<TextControl
					__nextHasNoMarginBottom
					label={ field.label }
					help={ help }
					value={ value }
					onChange={ onChange }
				/>
			);
	}
}

function Panels( { kind, groups, attributes, setAttributes } ) {
	const fields = schemaFor( kind );
	const values = valuesWithDefaults( fields, attributes );
	const postType = effectivePostType( values, attributes );

	return groups.map( ( group ) => {
		const groupFields = fields.filter( ( f ) => f.group === group && isShown( f, values ) );
		if ( ! groupFields.length ) {
			return null;
		}
		return (
			<PanelBody key={ group } title={ data.groups[ kind ][ group ] } initialOpen={ group === 'content' || group === 'layout' }>
				{ groupFields.map( ( field ) => (
					<div className="cd-block-control" key={ field.key } style={ { marginBottom: '16px' } }>
						<Control
							field={ field }
							value={ values[ field.key ] }
							postType={ postType }
							onChange={ ( v ) => {
								const next = { [ field.key ]: v };
								// Picking a type in the new control retires the old postType attribute.
								if ( 'post_type' === field.key && attributes.postType ) {
									next.postType = '';
								}
								setAttributes( next );
							} }
						/>
					</div>
				) ) }
			</PanelBody>
		);
	} );
}

export function DisplayInspector( { kind, attributes, setAttributes } ) {
	const allGroups = Object.keys( data.groups[ kind ] || {} );
	const styleGroups = data.styleGroups || [];
	const contentGroups = allGroups.filter( ( g ) => styleGroups.indexOf( g ) === -1 );
	const designGroups = allGroups.filter( ( g ) => styleGroups.indexOf( g ) !== -1 );
	return (
		<>
			<InspectorControls>
				<Panels kind={ kind } groups={ contentGroups } attributes={ attributes } setAttributes={ setAttributes } />
			</InspectorControls>
			<InspectorControls group="styles">
				<Panels kind={ kind } groups={ designGroups } attributes={ attributes } setAttributes={ setAttributes } />
			</InspectorControls>
		</>
	);
}

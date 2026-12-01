/**
 * Sidebar controls for the Listings and Featured Listing blocks, built from the same settings
 * list the shortcodes, Divi modules and Shortcode Builder use (CD_Listing_Display::schema(),
 * passed in as window.cdBlocksData.listingDisplay). Content groups go on the block's Settings
 * tab, layout/card/map groups on its Styles tab, like GeoDirectory's Content/Design split.
 */
import { InspectorControls, MediaUpload, MediaUploadCheck } from '@wordpress/block-editor';
import { useSelect } from '@wordpress/data';
import {
	Button,
	PanelBody,
	SelectControl,
	TextControl,
	ToggleControl,
	CheckboxControl,
	BaseControl,
	FormTokenField,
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

/** Term names arrive HTML-encoded ("Arts &amp; Culture"); show them as text. */
function decodeLabel( text ) {
	const box = document.createElement( 'textarea' );
	box.innerHTML = String( text );
	return box.value;
}

// Lists of categories, tags and custom post types are always a search box with the picks shown as
// tags, like the category fields on the Add a listing page, however short they are today. Small
// fixed sets (badges, layouts) stay as checkboxes.
const SEARCH_SOURCES = [ 'categories', 'categories_all', 'categories_typed', 'tags', 'post_types' ];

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

const MAX_SLIDES = 12;

// Stored URL-encoded (see CD_Listing_Display::slides_decode()), so it survives inside a shortcode.
function parseSlides( value ) {
	try {
		let text = String( value || '' ).trim();
		if ( text && text[ 0 ] !== '[' ) {
			text = decodeURIComponent( text );
		}
		const list = JSON.parse( text || '[]' );
		return Array.isArray( list ) ? list : [];
	} catch ( e ) {
		return [];
	}
}

/** One slide's image thumbnail, from the media library. */
function SlideThumb( { id } ) {
	const media = useSelect( ( select ) => ( id ? select( 'core' ).getMedia( id ) : null ), [ id ] );
	const url = media && media.media_details && media.media_details.sizes && media.media_details.sizes.thumbnail
		? media.media_details.sizes.thumbnail.source_url
		: media && media.source_url;
	return url ? <img src={ url } alt="" style={ { width: '100%', height: '90px', objectFit: 'cover', borderRadius: '4px' } } /> : null;
}

/**
 * The Slides control: the list is kept as one URL-encoded JSON string (the same format the shortcode takes),
 * so the block, shortcode, Divi module and Shortcode Builder all share one setting.
 */
function SlidesControl( { field, value, onChange } ) {
	const slides = parseSlides( value );
	const save = ( list ) => onChange( list.length ? encodeURIComponent( JSON.stringify( list ) ) : '' );
	const update = ( index, patch ) => save( slides.map( ( s, i ) => ( i === index ? { ...s, ...patch } : s ) ) );
	const move = ( index, by ) => {
		const to = index + by;
		if ( to < 0 || to >= slides.length ) {
			return;
		}
		const list = [ ...slides ];
		[ list[ index ], list[ to ] ] = [ list[ to ], list[ index ] ];
		save( list );
	};

	return (
		<BaseControl __nextHasNoMarginBottom label={ field.label } help={ field.help || undefined }>
			{ slides.map( ( slide, index ) => (
				<div key={ index } style={ { border: '1px solid #ddd', borderRadius: '4px', padding: '10px', marginBottom: '12px' } }>
					<strong>{ `Slide ${ index + 1 }` }</strong>
					<SlideThumb id={ slide.image } />
					<MediaUploadCheck>
						<MediaUpload
							allowedTypes={ [ 'image' ] }
							value={ slide.image }
							onSelect={ ( media ) => update( index, { image: media.id } ) }
							render={ ( { open } ) => (
								<Button variant="secondary" onClick={ open } style={ { margin: '6px 0' } }>
									{ slide.image ? 'Change image' : 'Choose image' }
								</Button>
							) }
						/>
					</MediaUploadCheck>
					<TextControl __nextHasNoMarginBottom label="Headline" value={ slide.headline || '' } onChange={ ( v ) => update( index, { headline: v } ) } />
					<TextControl __nextHasNoMarginBottom label="Text" value={ slide.text || '' } onChange={ ( v ) => update( index, { text: v } ) } />
					<TextControl __nextHasNoMarginBottom label="Button label (optional)" value={ slide.button || '' } onChange={ ( v ) => update( index, { button: v } ) } />
					<TextControl __nextHasNoMarginBottom label="Button link (optional)" type="url" value={ slide.url || '' } onChange={ ( v ) => update( index, { url: v } ) } />
					<div style={ { display: 'flex', gap: '6px', marginTop: '8px' } }>
						<Button variant="tertiary" disabled={ index === 0 } onClick={ () => move( index, -1 ) }>Move up</Button>
						<Button variant="tertiary" disabled={ index === slides.length - 1 } onClick={ () => move( index, 1 ) }>Move down</Button>
						<Button variant="tertiary" isDestructive onClick={ () => save( slides.filter( ( s, i ) => i !== index ) ) }>Remove</Button>
					</div>
				</div>
			) ) }
			{ slides.length < MAX_SLIDES && (
				<Button variant="primary" onClick={ () => save( [ ...slides, { image: 0, headline: '', text: '', button: '', url: '' } ] ) }>
					Add a slide
				</Button>
			) }
		</BaseControl>
	);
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
			const options = optionsFor( field, postType )
				.filter( ( o ) => o.value !== '' )
				.map( ( o ) => ( { value: o.value, label: decodeLabel( o.label ) } ) );
			const picked = String( value || '' ).split( ',' ).filter( Boolean );
			if ( SEARCH_SOURCES.indexOf( field.source ) !== -1 ) {
				// Two terms can share a name (for example "Other"); the picker needs unique names.
				const seen = {};
				options.forEach( ( o ) => {
					seen[ o.label ] = ( seen[ o.label ] || 0 ) + 1;
				} );
				const named = options.map( ( o ) => ( {
					value: o.value,
					name: seen[ o.label ] > 1 ? o.label + ' (' + o.value + ')' : o.label,
				} ) );
				const nameFor = {};
				const valueFor = {};
				named.forEach( ( o ) => {
					nameFor[ o.value ] = o.name;
					valueFor[ o.name ] = o.value;
				} );
				const tokens = picked.filter( ( v ) => nameFor[ v ] ).map( ( v ) => nameFor[ v ] );
				return (
					<FormTokenField
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ field.label }
						value={ tokens }
						suggestions={ named.map( ( o ) => o.name ) }
						onChange={ ( next ) => onChange( next.map( ( n ) => valueFor[ typeof n === 'string' ? n : n.value ] ).filter( Boolean ).join( ',' ) ) }
						__experimentalValidateInput={ ( input ) => !! valueFor[ input ] }
						__experimentalExpandOnFocus
						__experimentalShowHowTo={ false }
						placeholder="Type to search"
						tokenizeOnBlur
					/>
				);
			}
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
		case 'slides':
			return <SlidesControl field={ field } value={ value } onChange={ onChange } />;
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

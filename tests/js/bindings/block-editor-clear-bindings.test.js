/**
 * Clearing the field in the "All attributes" mode of the "Connect to a field" panel.
 */
import { fireEvent, render, screen } from '@testing-library/react';
import { addFilter } from '@wordpress/hooks';

const mockUpdateBlockBindings = jest.fn();

jest.mock( '@wordpress/hooks', () => ( { addFilter: jest.fn() } ) );
jest.mock( '@wordpress/compose', () => ( {
	createHigherOrderComponent: ( callback ) => callback,
} ) );
jest.mock( '@wordpress/block-editor', () => ( {
	InspectorControls: ( { children } ) => <div>{ children }</div>,
	useBlockBindingsUtils: () => ( {
		updateBlockBindings: mockUpdateBlockBindings,
		removeAllBlockBindings: jest.fn(),
	} ),
} ) );
jest.mock( '@wordpress/components', () => ( {
	ComboboxControl: ( { label, options, onChange } ) => (
		<div>
			<select
				aria-label={ label }
				onChange={ ( event ) => onChange( event.target.value ) }
			>
				<option value="">Select a field</option>
				{ options.map( ( option ) => (
					<option key={ option.value } value={ option.value }>
						{ option.label }
					</option>
				) ) }
			</select>
			<button onClick={ () => onChange( null ) }>Reset</button>
		</div>
	),
	__experimentalToolsPanel: ( { children } ) => <div>{ children }</div>,
	__experimentalToolsPanelItem: ( { children } ) => <div>{ children }</div>,
} ) );
jest.mock( '../../../assets/src/js/bindings/hooks', () => ( {
	useSiteEditorContext: () => ( {
		isSiteEditor: false,
		templatePostType: null,
	} ),
	useSiteEditorFields: () => ( { fields: {}, isLoading: false } ),
	usePostEditorFields: () => ( {
		hero: { label: 'Hero', type: 'image' },
	} ),
	useBoundFields: ( attributes ) => ( {
		boundFields: Object.fromEntries(
			Object.entries( attributes?.metadata?.bindings ?? {} ).map(
				( [ attribute, binding ] ) => [ attribute, binding.args.key ]
			)
		),
		setBoundFields: jest.fn(),
	} ),
} ) );

require( '../../../assets/src/js/bindings/block-editor' );
const withControls = addFilter.mock.calls[ 0 ][ 2 ];
const BlockEdit = () => <div>Block content</div>;
const EnhancedBlock = withControls( BlockEdit );

const HERO = { source: 'acf/field', args: { key: 'hero' } };

/**
 * Renders an Image block with the given bindings.
 *
 * @param {Object} bindings The block's current bindings.
 */
const renderImage = ( bindings ) => {
	const attributes = bindings ? { metadata: { bindings } } : {};
	render( <EnhancedBlock name="core/image" attributes={ attributes } /> );
};

describe( 'Image block field in All attributes mode', () => {
	beforeEach( () => {
		mockUpdateBlockBindings.mockClear();
	} );

	it( 'binds all four attributes to the selected field', () => {
		renderImage();
		fireEvent.change( screen.getByRole( 'combobox' ), {
			target: { value: 'hero' },
		} );

		expect( mockUpdateBlockBindings ).toHaveBeenCalledWith( {
			id: HERO,
			url: HERO,
			title: HERO,
			alt: HERO,
		} );
	} );

	it( 'removes all four bindings when they are all bound', () => {
		renderImage( { id: HERO, url: HERO, title: HERO, alt: HERO } );
		fireEvent.click( screen.getByRole( 'button', { name: 'Reset' } ) );

		expect( mockUpdateBlockBindings.mock.calls[ 0 ][ 0 ] ).toStrictEqual( {
			id: undefined,
			url: undefined,
			title: undefined,
			alt: undefined,
		} );
	} );

	it( 'only removes the bound attributes when some are not bound', () => {
		renderImage( { id: HERO, url: HERO } );
		fireEvent.click( screen.getByRole( 'button', { name: 'Reset' } ) );

		// Checks the keys, as toHaveBeenCalledWith() treats a key set to
		// undefined the same as a missing key.
		expect( mockUpdateBlockBindings ).toHaveBeenCalledTimes( 1 );
		expect( mockUpdateBlockBindings.mock.calls[ 0 ][ 0 ] ).toStrictEqual( {
			id: undefined,
			url: undefined,
		} );
	} );
} );

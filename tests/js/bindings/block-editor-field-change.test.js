/**
 * Selecting a field in the "Connect to a field" panel.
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
		<select
			aria-label={ label }
			onChange={ ( event ) => onChange( event.target.value ) }
		>
			{ options.map( ( option ) => (
				<option key={ option.value } value={ option.value }>
					{ option.label }
				</option>
			) ) }
		</select>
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
		subtitle: { label: 'Subtitle', type: 'text' },
	} ),
	useBoundFields: () => ( { boundFields: {}, setBoundFields: jest.fn() } ),
} ) );

require( '../../../assets/src/js/bindings/block-editor' );
const withControls = addFilter.mock.calls[ 0 ][ 2 ];
const BlockEdit = () => <div>Block content</div>;
const EnhancedBlock = withControls( BlockEdit );

const BOUND_TO_SUBTITLE = {
	metadata: {
		bindings: {
			content: { source: 'acf/field', args: { key: 'subtitle' } },
		},
	},
};

/**
 * Renders a paragraph block and changes its field selection.
 *
 * @param {string} value      The selected field name.
 * @param {Object} attributes The block attributes.
 */
const selectField = ( value, attributes = {} ) => {
	render( <EnhancedBlock name="core/paragraph" attributes={ attributes } /> );
	fireEvent.change( screen.getByRole( 'combobox' ), {
		target: { value },
	} );
};

describe( 'Field selection', () => {
	beforeEach( () => {
		mockUpdateBlockBindings.mockClear();
	} );

	it( 'binds the selected field', () => {
		selectField( 'subtitle' );

		expect( mockUpdateBlockBindings ).toHaveBeenCalledWith( {
			content: { source: 'acf/field', args: { key: 'subtitle' } },
		} );
	} );

	it( 'does not send an empty binding for an attribute that is not bound', () => {
		selectField( '' );

		expect( mockUpdateBlockBindings ).not.toHaveBeenCalled();
	} );

	it( 'removes the binding when a bound attribute is cleared', () => {
		selectField( '', BOUND_TO_SUBTITLE );

		expect( mockUpdateBlockBindings ).toHaveBeenCalledWith( {
			content: undefined,
		} );
	} );
} );

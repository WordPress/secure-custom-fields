/**
 * Unit tests for flexible content field type
 */

describe( 'Flexible Content Field', () => {
	let fieldDefinition;
	let RenamePopup;

	beforeEach( () => {
		RenamePopup = jest.fn();
		global.acf = {
			__: ( string ) => string,
			Field: {
				extend: jest.fn( ( definition ) => {
					fieldDefinition = definition;
					return definition;
				} ),
			},
			Model: jest.fn(),
			models: {
				TooltipConfirm: { extend: jest.fn() },
				PopupConfirm: { extend: () => RenamePopup },
			},
			registerFieldType: jest.fn(),
			registerConditionForFieldType: jest.fn(),
			strEscape: ( string ) => string,
			strUnescape: ( string ) => string.replace( '&amp;', '&' ),
			escHtml: ( string ) => string,
		};

		jest.isolateModules( () => {
			require( '../../../assets/src/js/pro/_acf-field-flexible-content.js' );
		} );
	} );

	afterEach( () => {
		delete global.acf;
	} );

	it( 'should show a new layout name as text', () => {
		const name = '<a class="thickbox" title="x">About</a>';
		const title = { html: jest.fn(), text: jest.fn() };
		const layout = {
			attr: jest.fn(),
			find: ( selector ) =>
				selector === '.acf-fc-layout-title:first'
					? title
					: { val: jest.fn() },
		};

		fieldDefinition.renameLayout.call(
			{ $input: () => ( { trigger: jest.fn() } ) },
			layout,
			name
		);

		expect( title.text ).toHaveBeenCalledWith( name );
		expect( title.html ).not.toHaveBeenCalled();
	} );

	it( 'should unescape the current name in the rename dialog', () => {
		const layout = {
			find: () => ( { val: () => 'Q&amp;A', first: jest.fn() } ),
		};

		fieldDefinition.onClickRenameLayout( {}, layout );

		expect( RenamePopup ).toHaveBeenCalledWith(
			expect.objectContaining( { currentName: 'Q&A' } )
		);
	} );
} );

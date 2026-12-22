/**
 * Unit tests for tab field type
 */

describe( 'Tab Field', () => {
	let fieldDefinition;
	let tabsDefinition;
	let mockJQuery;

	beforeEach( () => {
		fieldDefinition = null;
		tabsDefinition = null;

		// Minimal jQuery stub: records the HTML strings handed to $().
		mockJQuery = jest.fn( () => ( {} ) );
		mockJQuery.extend = Object.assign;
		global.jQuery = mockJQuery;
		global.$ = mockJQuery;

		// Capture the Field and the first Model (Tabs) definitions.
		global.acf = {
			Field: {
				extend: jest.fn( ( definition ) => {
					fieldDefinition = definition;
					return definition;
				} ),
			},
			Model: jest.fn( function () {} ),
			registerFieldType: jest.fn(),
			strEscape: ( string ) =>
				( '' + string ).replace( /[&<>"']/g, ( chr ) => {
					return {
						'&': '&amp;',
						'<': '&lt;',
						'>': '&gt;',
						'"': '&quot;',
						"'": '&#39;',
					}[ chr ];
				} ),
		};
		global.acf.escAttr = global.acf.strEscape;
		global.acf.Model.extend = jest.fn( ( definition ) => {
			if ( ! tabsDefinition ) {
				tabsDefinition = definition;
			}
			return definition;
		} );

		// Load the tab field module
		jest.isolateModules( () => {
			require( '../../../assets/src/js/_acf-field-tab.js' );
		} );
	} );

	afterEach( () => {
		delete global.acf;
		delete global.jQuery;
		delete global.$;
		jest.resetModules();
	} );

	describe( 'Field Definition', () => {
		it( 'should have type "tab"', () => {
			expect( fieldDefinition.type ).toBe( 'tab' );
		} );
	} );

	describe( 'Tabs.setup()', () => {
		let mockTabs;
		let mockBefore;

		beforeEach( () => {
			mockBefore = {
				is: jest.fn( () => false ),
				before: jest.fn(),
				parent: jest.fn( () => ( {
					hasClass: jest.fn( () => false ),
					addClass: jest.fn(),
				} ) ),
			};
			mockTabs = {
				data: {},
				get( name ) {
					return this.data[ name ];
				},
				set: jest.fn(),
			};
		} );

		it( 'should build the wrap class from the placement setting', () => {
			tabsDefinition.setup.call( mockTabs, {
				placement: 'left',
				before: mockBefore,
			} );

			expect( mockJQuery ).toHaveBeenCalledWith(
				'<div class="acf-tab-wrap -left"><ul class="acf-hl acf-tab-group"></ul></div>'
			);
			expect( mockBefore.before ).toHaveBeenCalled();
		} );

		it( 'should escape the placement setting when building the wrap', () => {
			tabsDefinition.setup.call( mockTabs, {
				placement: '"><script>alert(1)</script>',
				before: mockBefore,
			} );

			const html = mockJQuery.mock.calls[ 0 ][ 0 ];

			expect( html ).not.toContain( '<script' );
			expect( html ).toContain(
				'acf-tab-wrap -&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;"'
			);
		} );
	} );

	describe( 'tabsManager', () => {
		it( 'should start tabs on refresh', () => {
			const manager = global.acf.Model.mock.calls
				.map( ( [ definition ] ) => definition )
				.find( ( definition ) => definition?.findTabs );
			const tabs = { get: () => false, initializeTabs: jest.fn() };
			manager.getTabs = () => [ tabs ];

			manager[ manager.actions.refresh ]();

			expect( tabs.initializeTabs ).toHaveBeenCalled();
		} );
	} );
} );

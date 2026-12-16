/**
 * Unit tests for the repeater field's paginated row loading.
 */

describe( 'Repeater Field pagination', () => {
	let fieldDefinition;
	let originalJQuery;
	let ajaxOptions;
	let field;

	beforeEach( () => {
		originalJQuery = global.jQuery;
		ajaxOptions = null;

		const jqXHR = {
			done: jest.fn( () => jqXHR ),
			fail: jest.fn( () => jqXHR ),
			always: jest.fn( () => jqXHR ),
		};
		const jQueryMock = jest.fn();
		jQueryMock.ajax = jest.fn( ( options ) => {
			ajaxOptions = options;
			return jqXHR;
		} );
		global.jQuery = jQueryMock;

		global.acf = {
			Field: {
				extend: jest.fn( ( definition ) => {
					fieldDefinition = definition;
					return definition;
				} ),
			},
			Model: jest.fn(),
			registerFieldType: jest.fn(),
			registerConditionForFieldType: jest.fn(),
			get: jest.fn( ( name ) =>
				'ajaxurl' === name ? '/wp-admin/admin-ajax.php' : undefined
			),
			prepareForAjax: ( data ) => data,
		};

		jest.isolateModules( () => {
			require( '../../../assets/src/js/pro/_acf-field-repeater.js' );
		} );

		field = {
			...fieldDefinition,
			get: jest.fn(),
		};
	} );

	afterEach( () => {
		global.jQuery = originalJQuery;
		delete global.acf;
		document.body.innerHTML = '';
	} );

	it( 'requests rows from the localized ajaxurl', () => {
		field.ajaxLoadPage();

		expect( ajaxOptions.url ).toBe( '/wp-admin/admin-ajax.php' );
		expect( ajaxOptions.data.action ).toBe( 'acf/ajax/query_repeater' );
	} );

	it( 'ignores an element with id="ajaxurl" in the page content', () => {
		document.body.innerHTML =
			'<a id="ajaxurl" href="https://example.org/x.js?callback=?"></a>';

		field.ajaxLoadPage();

		expect( ajaxOptions.url ).toBe( '/wp-admin/admin-ajax.php' );
	} );
} );

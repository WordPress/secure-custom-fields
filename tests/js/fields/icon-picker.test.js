/**
 * Unit tests for the Icon Picker field's icon list markup.
 */

describe( 'Icon Picker Field renderIconHTML', () => {
	let fieldDefinition;
	let originalJQuery;
	let originalAcf;

	const escape = ( string ) =>
		String( string ).replace(
			/[&<>"']/g,
			( chr ) =>
				( {
					'&': '&amp;',
					'<': '&lt;',
					'>': '&gt;',
					'"': '&quot;',
					"'": '&#39;',
				} )[ chr ]
		);

	const createField = () => ( {
		...fieldDefinition,
		get: jest.fn( () => 'acf[field_icon]' ),
	} );

	beforeEach( () => {
		originalJQuery = global.jQuery;
		originalAcf = global.acf;
		global.jQuery = jest.fn();

		global.acf = {
			Field: {
				extend: jest.fn( ( definition ) => {
					fieldDefinition = definition;
					return definition;
				} ),
			},
			registerFieldType: jest.fn(),
			strEscape: escape,
		};

		jest.isolateModules( () => {
			require( '../../../assets/src/js/_acf-field-icon-picker.js' );
		} );
	} );

	afterEach( () => {
		global.jQuery = originalJQuery;
		global.acf = originalAcf;
	} );

	it( 'renders an icon with the tab name as a class', () => {
		const html = createField().renderIconHTML( 'dashicons', {
			key: 'dashicons-admin-post',
			label: 'Post',
		} );

		expect( html ).toContain(
			'class="dashicons dashicons-admin-post acf-icon-picker-list-icon"'
		);
	} );

	it( 'escapes the tab name read from the page', () => {
		const html = createField().renderIconHTML(
			'"><img src=x onerror=alert(1)>',
			{ key: 'icon', label: 'Icon', url: 'https://example.com/icon.svg' }
		);

		expect( html ).not.toContain( '<img' );
		expect( html ).toContain(
			'class="&quot;&gt;&lt;img src=x onerror=alert(1)&gt; icon'
		);
	} );
} );

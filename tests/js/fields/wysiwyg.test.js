/**
 * Unit tests for the WYSIWYG field's editor initialization.
 */

describe( 'WYSIWYG Field initializeEditor', () => {
	let fieldDefinition;
	let originalJQuery;
	let originalAcf;

	const createField = (
		textareaId,
		{ rendered = true, wraps = 1, ownWrap = true } = {}
	) => {
		const $el = {};
		const textarea = {
			attr: jest.fn( ( name ) =>
				'id' === name ? textareaId : undefined
			),
			data: jest.fn( function ( value ) {
				return undefined === value ? {} : this;
			} ),
			val: jest.fn( function ( value ) {
				return undefined === value ? 'content' : this;
			} ),
		};
		const control = {
			length: wraps,
			hasClass: jest.fn( () => false ),
			is: jest.fn(
				( selector ) => rendered && '[scf-editor]' === selector
			),
			closest: jest.fn( () => ( {
				is: ( field ) => ownWrap && field === $el,
			} ) ),
		};

		return {
			...fieldDefinition,
			$el,
			$control: jest.fn( () => control ),
			$input: jest.fn( () => textarea ),
			get: jest.fn(),
			set: jest.fn(),
			getMode: jest.fn( () => 'visual' ),
		};
	};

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
			uniqueId: jest.fn( () => 'acf-editor-2' ),
			rename: jest.fn(),
			tinymce: { initialize: jest.fn() },
		};

		jest.isolateModules( () => {
			require( '../../../assets/src/js/_acf-field-wysiwyg.js' );
		} );
	} );

	afterEach( () => {
		global.jQuery = originalJQuery;
		global.acf = originalAcf;
	} );

	it( 'renames and initializes an editor with a plain textarea id', () => {
		createField( 'acf-editor-1' ).initializeEditor();

		expect( global.acf.rename ).toHaveBeenCalledWith(
			expect.objectContaining( {
				search: 'acf-editor-1',
				replace: 'acf-editor-2',
				destructive: true,
			} )
		);
		expect( global.acf.tinymce.initialize ).toHaveBeenCalledWith(
			'acf-editor-2',
			expect.any( Object )
		);
	} );

	it( 'skips a textarea id that could alter the field markup', () => {
		[ '"', "'", 'x y', '<', '=', '', undefined ].forEach( ( id ) => {
			createField( id ).initializeEditor();
		} );

		expect( global.acf.rename ).not.toHaveBeenCalled();
		expect( global.acf.tinymce.initialize ).not.toHaveBeenCalled();
	} );

	it( 'skips an editor the server did not render', () => {
		createField( 'reviewbox', { rendered: false } ).initializeEditor();

		expect( global.acf.rename ).not.toHaveBeenCalled();
		expect( global.acf.tinymce.initialize ).not.toHaveBeenCalled();
	} );

	it( 'skips a field that holds more than one editor', () => {
		createField( 'reviewbox', { wraps: 2 } ).initializeEditor();

		expect( global.acf.rename ).not.toHaveBeenCalled();
		expect( global.acf.tinymce.initialize ).not.toHaveBeenCalled();
	} );

	it( "skips another field's editor", () => {
		createField( 'reviewbox', { ownWrap: false } ).initializeEditor();

		expect( global.acf.rename ).not.toHaveBeenCalled();
		expect( global.acf.tinymce.initialize ).not.toHaveBeenCalled();
	} );
} );

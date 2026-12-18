( function ( $, undefined ) {
	var Field = acf.Field.extend( {
		type: 'wysiwyg',

		wait: 'load',

		events: {
			'mousedown .acf-editor-wrap.delay': 'onMousedown',
			unmountField: 'disableEditor',
			remountField: 'enableEditor',
			removeField: 'disableEditor',
		},

		$control: function () {
			return this.$( '.acf-editor-wrap' );
		},

		$input: function () {
			return this.$( 'textarea' );
		},

		setValue: function ( val ) {
			acf.val( this.$input(), val );

			if ( this.getMode() === 'visual' ) {
				const id = this.get( 'id' );
				const editor = window.tinymce && tinymce.get( id );
				if ( editor && ! editor.isHidden() ) {
					editor.setContent( val || '' );
				}
			}
		},

		getMode: function () {
			return this.$control().hasClass( 'tmce-active' )
				? 'visual'
				: 'text';
		},

		initialize: function () {
			// initializeEditor if no delay
			if ( ! this.$control().hasClass( 'delay' ) ) {
				this.initializeEditor();
			}
		},

		initializeEditor: function () {
			// vars
			var $wrap = this.$control();
			var $textarea = this.$input();
			var args = {
				tinymce: true,
				quicktags: true,
				toolbar: this.get( 'toolbar' ),
				mode: this.getMode(),
				field: this,
			};

			// Only start the editor SCF rendered for this field. Markup in values and posts can imitate a field, but kses strips this attribute.
			// A field left open can also hold a real editor further down the page, so the editor must be the field's only one, and its own.
			if (
				$wrap.length !== 1 ||
				! $wrap.is( '[scf-editor]' ) ||
				! $wrap.closest( '.acf-field' ).is( this.$el )
			) {
				return;
			}

			// generate new id
			var oldId = $textarea.attr( 'id' );

			// The id comes from the page, and destructive mode string-replaces it across the field's HTML, so only rename plain ids.
			if ( typeof oldId !== 'string' || ! /^[\w-]+$/.test( oldId ) ) {
				return;
			}

			var newId = acf.uniqueId( 'acf-editor-' );

			// Backup textarea data.
			var inputData = $textarea.data();
			var inputVal = $textarea.val();

			// rename
			acf.rename( {
				target: $wrap,
				search: oldId,
				replace: newId,
				destructive: true,
			} );

			// update id
			this.set( 'id', newId, true );

			// apply data to new textarea (acf.rename creates a new textarea element due to destructive mode)
			// fixes bug where conditional logic "disabled" is lost during "screen_check"
			this.$input().data( inputData ).val( inputVal );

			// initialize
			acf.tinymce.initialize( newId, args );
		},

		onMousedown: function ( e ) {
			// prevent default
			e.preventDefault();

			// remove delay class
			var $wrap = this.$control();
			$wrap.removeClass( 'delay' );
			$wrap.find( '.acf-editor-toolbar' ).remove();

			// initialize
			this.initializeEditor();
		},

		enableEditor: function () {
			if ( this.getMode() == 'visual' ) {
				acf.tinymce.enable( this.get( 'id' ) );
			}
		},

		disableEditor: function () {
			acf.tinymce.destroy( this.get( 'id' ) );
		},
	} );

	acf.registerFieldType( Field );
} )( jQuery );

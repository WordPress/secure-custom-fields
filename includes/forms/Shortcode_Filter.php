<?php
/**
 * Turns submitted shortcodes into plain text.
 *
 * @package wordpress/secure-custom-fields
 */

namespace SCF\Forms;

/**
 * Turns the shortcodes in a submitted text into plain text and its blocks into HTML, except the ones the saved text
 * already had.
 *
 * What the saved text had is compared piece by piece: block delimiters, HTML tags and whole shortcodes. A piece is
 * kept only if it is the same as a saved one, and no more times than it was saved.
 *
 * @internal
 * @since SCF 6.9.14.1
 */
final class Shortcode_Filter {

	/**
	 * The character added after a bracket. It is invisible, and shortcode names can't start with it.
	 */
	private const WORD_JOINER = "\u{2060}";

	/**
	 * A bracket as a character, an HTML entity or a JSON escape.
	 */
	private const BRACKET = '(?:\[|&#0*91(?!\d);?+|&#x0*5b(?![\da-f]);?+|&(?:lsqb|lbrack);|\\\\u005b)';

	/**
	 * Starts the placeholders that stand for a piece of text. Random, so that a text can't contain one.
	 *
	 * @var string
	 */
	private $prefix;

	/**
	 * The pieces of text that placeholders stand for. Equal pieces share a placeholder.
	 *
	 * @var string[]
	 */
	private $pieces = array();

	/**
	 * Sets the placeholder prefix.
	 */
	public function __construct() {
		$this->prefix = 'scf' . bin2hex( random_bytes( 16 ) );
	}

	/**
	 * Turns the shortcodes in a text into plain text that looks the same.
	 *
	 * @param string $text  The submitted text, unslashed.
	 * @param string $saved The text it replaces, unslashed and with the same HTML filters applied.
	 * @return string
	 */
	public function filter( string $text, string $saved = '' ): string {
		if ( '' === $saved ) {
			return $this->filter_pieces( $text, '' );
		}

		$filtered = $this->filter_pieces( $text, $saved );

		// Saved pieces in another order could make up a shortcode or a block the saved text didn't have.
		$available = array_count_values( $this->get_running_pieces( $saved ) );
		foreach ( $this->get_running_pieces( $filtered ) as $piece ) {
			if ( ! $this->take( $available, $piece ) ) {
				return $this->filter_pieces( $text, '' );
			}
		}

		return $filtered;
	}

	/**
	 * Returns the shortcodes and block delimiters in a text.
	 *
	 * @param string $text The text.
	 * @return string[]
	 */
	private function get_running_pieces( string $text ): array {
		$text = $this->mask_delimiters( $text );

		return array_merge( $this->get_running_shortcodes( $text ), $this->find_masked( 'delimiter', $text ) );
	}

	/**
	 * Filters every piece of a text that the saved text doesn't have.
	 *
	 * @param string $text  The submitted text.
	 * @param string $saved The saved text.
	 * @return string
	 */
	private function filter_pieces( string $text, string $saved ): string {
		$text      = $this->mask_tags( $this->mask_delimiters( $text ) );
		$saved     = $this->mask_tags( $this->mask_delimiters( $saved ) );
		$outside   = $saved;
		$available = array_count_values( $this->get_saved_shortcodes( $saved, $outside ) );

		if ( $available ) {
			$text = preg_replace_callback(
				'/' . get_shortcode_regex() . '/',
				function ( $matches ) use ( &$available ) {
					return $this->take( $available, $this->normalize_paragraphs( $matches[0] ) ) ? $this->mask( 'shortcode', $matches[0] ) : $matches[0];
				},
				$text
			) ?? $text;
		}

		$text = $this->disable_in_html( $text );

		// The tags and delimiters inside a saved shortcode are only kept with it, as it may hide what they show.
		foreach ( array( 'tag', 'delimiter' ) as $type ) {
			$saved_pieces = array_count_values( $this->find_masked( $type, $outside ) );
			$text         = $this->unmask( $type, $text, $saved_pieces );
			$outside      = $this->unmask( $type, $outside );
		}

		$text = $this->unmask( 'shortcode', $text );

		return $this->unmask( 'delimiter', $this->unmask( 'tag', $text ) );
	}

	/**
	 * Uses up one of the available copies of a piece of text.
	 *
	 * @param array  $available How many copies are left of each piece.
	 * @param string $piece     The piece.
	 * @return boolean Whether there was one left.
	 */
	private function take( array &$available, string $piece ): bool {
		if ( empty( $available[ $piece ] ) ) {
			return false;
		}

		--$available[ $piece ];

		return true;
	}

	/**
	 * Returns a placeholder for a piece of text.
	 *
	 * @param string $type  The type of piece: `delimiter`, `tag` or `shortcode`.
	 * @param string $piece The piece.
	 * @param string $outer The placeholder of the block it is in. The same piece in another block is a different one.
	 * @return string
	 */
	private function mask( string $type, string $piece, string $outer = '' ): string {
		$placeholder                  = $this->prefix . $type . hash( 'sha256', $outer . $piece ) . 'z';
		$this->pieces[ $placeholder ] = $piece;

		return $placeholder;
	}

	/**
	 * Returns the placeholders of a type in a text.
	 *
	 * @param string $type The type of piece.
	 * @param string $text The text.
	 * @return string[]
	 */
	private function find_masked( string $type, string $text ): array {
		preg_match_all( "/{$this->prefix}{$type}[0-9a-f]{64}z/", $text, $matches );

		return $matches[0];
	}

	/**
	 * Puts back the pieces of a type.
	 *
	 * @param string     $type      The type of piece.
	 * @param string     $text      The text.
	 * @param array|null $available How many copies of each placeholder's piece are kept as they are, the rest being
	 *                              filtered. Null to keep all.
	 * @return string
	 */
	private function unmask( string $type, string $text, ?array $available = null ): string {
		return (string) preg_replace_callback(
			"/{$this->prefix}{$type}[0-9a-f]{64}z/",
			function ( $matches ) use ( &$available ) {
				$piece = $this->pieces[ $matches[0] ];
				if ( null === $available || $this->take( $available, $matches[0] ) ) {
					return $piece;
				}

				// Only blocks use these attributes.
				return $this->disable_in_html( (string) preg_replace( '/(?<![\w-])data-wp-/i', 'data-no-wp-', $piece ) );
			},
			$text
		);
	}

	/**
	 * Replaces the delimiters of the blocks in a text with placeholders.
	 *
	 * @param string $text The text.
	 * @return string
	 */
	private function mask_delimiters( string $text ): string {
		if ( false === strpos( $text, '<!--' ) ) {
			return $text;
		}

		$masked = '';
		$this->serialize_masked( parse_blocks( $text ), $masked );

		return $masked;
	}

	/**
	 * Serializes blocks as serialize_blocks() does, with placeholders for their delimiters.
	 *
	 * @param array  $blocks The parsed blocks.
	 * @param string $text   The text to add them to. Returning it instead would copy it once per level.
	 * @param string $outer  The placeholder of the block they are in.
	 */
	private function serialize_masked( array $blocks, string &$text, string $outer = '' ): void {
		foreach ( $blocks as $block ) {
			$opening = '';
			$closing = '';
			if ( null !== $block['blockName'] ) {
				$attributes = is_array( $block['attrs'] ) ? $block['attrs'] : array();
				$is_empty   = ! $block['innerBlocks'] && '' === implode( '', $block['innerContent'] );
				$serialized = get_comment_delimited_block_content( $block['blockName'], $attributes, $is_empty ? '' : $this->prefix );
				$delimiters = explode( $this->prefix, $serialized );
				$opening    = $this->mask( 'delimiter', $delimiters[0], $outer );
				$closing    = isset( $delimiters[1] ) ? $this->mask( 'delimiter', $delimiters[1], $opening ) : '';
			}

			$text .= $opening;
			$index = 0;
			foreach ( $block['innerContent'] as $chunk ) {
				if ( is_string( $chunk ) ) {
					$text .= $chunk;
				} else {
					$this->serialize_masked( array( $block['innerBlocks'][ $index++ ] ), $text, $opening );
				}
			}
			$text .= $closing;
		}
	}

	/**
	 * Replaces the HTML tags and comments in a text with placeholders.
	 *
	 * @param string $text The text.
	 * @return string
	 */
	private function mask_tags( string $text ): string {
		$parts = wp_html_split( $text );
		foreach ( $parts as &$part ) {
			if ( '' !== $part && '<' === $part[0] && preg_match( '/' . self::BRACKET . '|data-wp-/i', $part ) ) {
				$part = $this->mask( 'tag', $part );
			}
		}

		return implode( '', $parts );
	}

	/**
	 * Returns the shortcodes in the saved text, including the ones escaped with double brackets.
	 *
	 * @param string      $saved   The saved text, with placeholders for its delimiters and tags.
	 * @param string|null $outside Set to the saved text without the shortcodes that WordPress would run.
	 * @return string[]
	 */
	private function get_saved_shortcodes( string $saved, ?string &$outside = null ): array {
		$shortcodes = $this->get_running_shortcodes( $saved, $outside );

		if ( false !== strpos( $saved, '[[' ) && ! empty( $GLOBALS['shortcode_tags'] ) ) {
			preg_match_all( '/' . get_shortcode_regex() . '/', $saved, $matches, PREG_SET_ORDER );
			foreach ( $matches as $match ) {
				if ( '[' === $match[1] && ']' === $match[6] ) {
					$shortcodes[] = $this->normalize_paragraphs( $match[0] );
				}
			}
		}

		return $shortcodes;
	}

	/**
	 * Returns the shortcodes that WordPress would run in a text, without running them.
	 *
	 * @param string      $text    The text.
	 * @param string|null $outside Set to the text without those shortcodes.
	 * @return string[]
	 */
	private function get_running_shortcodes( string $text, ?string &$outside = null ): array {
		$shortcodes = array();
		$record     = function ( $output, $tag, $attr, $matches ) use ( &$shortcodes ) {
			$shortcodes[] = $this->normalize_paragraphs( $matches[0] );
			return '';
		};

		add_filter( 'pre_do_shortcode_tag', $record, PHP_INT_MAX, 4 );
		$outside = do_shortcode( $text );
		remove_filter( 'pre_do_shortcode_tag', $record, PHP_INT_MAX );

		return $shortcodes;
	}

	/**
	 * Makes paragraph tags and line breaks the same, as the visual editor replaces one with the other.
	 *
	 * @param string $text The text.
	 * @return string
	 */
	private function normalize_paragraphs( string $text ): string {
		// The lookbehind starts a match only where the spaces start, so a long run of them is read once.
		return (string) preg_replace( '/(?<![ \t])(?:[ \t]*(?:<\/?p>|\r?\n))+[ \t]*/', "\n", $text );
	}

	/**
	 * Disables the shortcodes and blocks in text or HTML.
	 *
	 * Escaping the bracket as an entity wouldn't last: do_shortcode() and the visual editor turn it back into a
	 * bracket. Every bracket is changed because a shortcode can be registered after the text is saved.
	 *
	 * @param string $html The text.
	 * @return string
	 */
	private function disable_in_html( string $html ): string {
		// Links keep working with the bracket URL-encoded.
		$html = (string) preg_replace_callback(
			'/\s(?:href|src)=(?:"[^"]*+"|\'[^\']*+\')/i',
			static function ( $matches ) {
				return preg_replace( '/' . self::BRACKET . '/i', '%5B', $matches[0] );
			},
			$html
		);

		// Without the space it is an ordinary comment.
		$html = (string) preg_replace( '/<!--[^\x21-\x7e]+(?=\/?wp:)/', '<!--', $html );

		// Brackets that already have a word joiner, and the ones in `[]`, don't need one.
		return (string) preg_replace( '/' . self::BRACKET . '(?!\]|' . self::WORD_JOINER . ')/i', '$0' . self::WORD_JOINER, $html );
	}
}

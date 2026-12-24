<?php
/**
 * Parsed HTML page handed to rules.
 *
 * @package A11yBaseline
 */

namespace A11yBaseline;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Page {

	/** @var \DOMDocument */
	public $document;

	/** @var \DOMXPath */
	public $xpath;

	/** @var string */
	public $path;

	public function __construct( string $html, string $path ) {
		$this->path     = $path;
		$this->document = new \DOMDocument();

		$previous = libxml_use_internal_errors( true );
		// The XML declaration forces UTF-8 decoding; libxml's HTML parser defaults to ISO-8859-1.
		$this->document->loadHTML( '<?xml encoding="UTF-8">' . $html, LIBXML_NONET | LIBXML_COMPACT );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );

		$this->xpath = new \DOMXPath( $this->document );
	}

	/**
	 * @return \DOMElement[]
	 */
	public function query( string $expression, ?\DOMNode $context = null ): array {
		$nodes = $this->xpath->query( $expression, $context );
		$out   = array();
		if ( false !== $nodes ) {
			foreach ( $nodes as $node ) {
				if ( $node instanceof \DOMElement ) {
					$out[] = $node;
				}
			}
		}
		return $out;
	}

	/**
	 * Opening tag of an element, with only identifying attributes, for stable fingerprints.
	 *
	 * Values WordPress changes without the content changing are left out: the ?ver= asset
	 * version and generated class names that carry a number (wp-container-…-is-layout-3).
	 */
	public static function snippet( \DOMElement $el ): string {
		$keep  = array( 'id', 'class', 'name', 'type', 'href', 'src', 'for', 'role' );
		$parts = array( $el->tagName );
		foreach ( $keep as $attr ) {
			if ( ! $el->hasAttribute( $attr ) ) {
				continue;
			}
			$value = self::stableValue( $attr, $el->getAttribute( $attr ) );
			if ( 'class' === $attr && '' === $value ) {
				continue;
			}
			$parts[] = $attr . '="' . htmlspecialchars( mb_substr( $value, 0, 120 ), ENT_QUOTES, 'UTF-8' ) . '"';
		}
		return '<' . implode( ' ', $parts ) . '>';
	}

	private static function stableValue( string $attr, string $value ): string {
		if ( 'class' === $attr ) {
			$tokens = preg_split( '/\s+/', trim( $value ) );
			$stable = array_filter(
				(array) $tokens,
				static function ( $token ): bool {
					return '' !== $token && 0 === preg_match( '/\d/', $token );
				}
			);
			return implode( ' ', $stable );
		}
		if ( 'href' === $attr || 'src' === $attr ) {
			return self::withoutVersionQuery( $value );
		}
		return $value;
	}

	private static function withoutVersionQuery( string $url ): string {
		$fragment = '';
		$hash     = strpos( $url, '#' );
		if ( false !== $hash ) {
			$fragment = substr( $url, $hash );
			$url      = substr( $url, 0, $hash );
		}
		$question = strpos( $url, '?' );
		if ( false === $question ) {
			return $url . $fragment;
		}
		$params = array_filter(
			explode( '&', substr( $url, $question + 1 ) ),
			static function ( string $pair ): bool {
				return '' !== $pair && 'ver' !== strtolower( (string) strtok( $pair, '=' ) );
			}
		);
		$base   = substr( $url, 0, $question );
		return ( array() === $params ? $base : $base . '?' . implode( '&', $params ) ) . $fragment;
	}

	/**
	 * Accessible name approximation: aria-label, aria-labelledby, text, image alt, title.
	 */
	public function accessibleName( \DOMElement $el ): string {
		$label = trim( $el->getAttribute( 'aria-label' ) );
		if ( '' !== $label ) {
			return $label;
		}
		$label = $this->labelledByText( $el );
		if ( '' !== $label ) {
			return $label;
		}
		$text = trim( (string) preg_replace( '/\s+/u', ' ', $this->visibleText( $el ) ) );
		if ( '' !== $text ) {
			return $text;
		}
		return trim( $el->getAttribute( 'title' ) );
	}

	/**
	 * Text of the elements an aria-labelledby attribute points to.
	 */
	public function labelledByText( \DOMElement $el ): string {
		$ids = preg_split( '/\s+/', trim( $el->getAttribute( 'aria-labelledby' ) ) );
		foreach ( (array) $ids as $id ) {
			if ( '' === $id ) {
				continue;
			}
			$ref = $this->document->getElementById( $id );
			if ( null === $ref ) {
				foreach ( $this->query( '//*[@id=' . self::xpathLiteral( $id ) . ']' ) as $match ) {
					$ref = $match;
					break;
				}
			}
			if ( null !== $ref && '' !== trim( $ref->textContent ) ) {
				return trim( $ref->textContent );
			}
		}
		return '';
	}

	/**
	 * Hidden from everyone, so it gives no name: hidden attribute or inline display:none.
	 */
	public static function isHiddenFromAll( \DOMElement $el ): bool {
		return $el->hasAttribute( 'hidden' )
			|| 1 === preg_match( '/(^|;)\s*display\s*:\s*none/i', $el->getAttribute( 'style' ) );
	}

	private function visibleText( \DOMNode $node ): string {
		$out = '';
		foreach ( $node->childNodes as $child ) {
			if ( $child instanceof \DOMText ) {
				$out .= $child->data;
			} elseif ( $child instanceof \DOMElement ) {
				if ( 'true' === $child->getAttribute( 'aria-hidden' ) || self::isHiddenFromAll( $child ) ) {
					continue;
				}
				if ( 'img' === $child->tagName ) {
					$out .= ' ' . $child->getAttribute( 'alt' ) . ' ';
					continue;
				}
				$label = trim( $child->getAttribute( 'aria-label' ) );
				$out  .= '' !== $label ? ' ' . $label . ' ' : $this->visibleText( $child );
			}
		}
		return $out;
	}

	public static function xpathLiteral( string $value ): string {
		if ( false === strpos( $value, "'" ) ) {
			return "'" . $value . "'";
		}
		if ( false === strpos( $value, '"' ) ) {
			return '"' . $value . '"';
		}
		return "concat('" . str_replace( "'", "',\"'\",'", $value ) . "')";
	}
}

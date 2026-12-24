<?php
/**
 * WCAG 1.3.1 / 4.1.2: form fields need a label.
 *
 * @package A11yBaseline
 */

namespace A11yBaseline\Rules;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use A11yBaseline\Page;

final class FormLabel extends AbstractRule {

	const UNLABELLED_TYPES = array( 'hidden', 'submit', 'reset', 'button', 'image' );

	public function id(): string {
		return 'form-label';
	}

	public function check( Page $page ): array {
		$issues = array();
		foreach ( $page->query( '//input | //select | //textarea' ) as $field ) {
			if ( 'input' === $field->tagName && in_array( strtolower( $field->getAttribute( 'type' ) ), self::UNLABELLED_TYPES, true ) ) {
				continue;
			}
			if ( self::isHidden( $field ) || $this->hasLabel( $page, $field ) ) {
				continue;
			}
			$issues[] = $this->issue( $page, $field, 'Form field has no label. Add a <label>, aria-label or aria-labelledby.' );
		}
		return $issues;
	}

	private function hasLabel( Page $page, \DOMElement $field ): bool {
		if ( '' !== trim( $field->getAttribute( 'aria-label' ) ) || '' !== trim( $field->getAttribute( 'title' ) ) ) {
			return true;
		}
		if ( '' !== trim( $field->getAttribute( 'aria-labelledby' ) ) && '' !== $page->accessibleName( $field ) ) {
			return true;
		}
		$id = $field->getAttribute( 'id' );
		if ( '' !== $id ) {
			foreach ( $page->query( '//label[@for=' . Page::xpathLiteral( $id ) . ']' ) as $label ) {
				if ( '' !== trim( $label->textContent ) ) {
					return true;
				}
			}
		}
		foreach ( $page->query( 'ancestor::label', $field ) as $label ) {
			if ( '' !== trim( $label->textContent ) ) {
				return true;
			}
		}
		return false;
	}
}

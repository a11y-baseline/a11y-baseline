<?php
/**
 * WCAG 4.1.2: an id that a label or ARIA attribute refers to must be unique,
 * otherwise assistive technology may pick the wrong element.
 *
 * Plain duplicate ids are not reported: WCAG 2.2 removed 4.1.1 Parsing and axe-core
 * deprecated its duplicate-id rule in favour of duplicate-id-aria.
 *
 * @package A11yBaseline
 */

namespace A11yBaseline\Rules;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use A11yBaseline\Page;

final class DuplicateId extends AbstractRule {

	const REFERENCE_ATTRIBUTES = array(
		'aria-activedescendant',
		'aria-controls',
		'aria-describedby',
		'aria-details',
		'aria-errormessage',
		'aria-flowto',
		'aria-labelledby',
		'aria-owns',
	);

	public function id(): string {
		return 'duplicate-id';
	}

	public function check( Page $page ): array {
		$referenced = $this->referencedIds( $page );
		$issues     = array();
		$seen       = array();
		foreach ( $page->query( '//*[@id]' ) as $el ) {
			$id = $el->getAttribute( 'id' );
			if ( '' === $id || ! isset( $referenced[ $id ] ) ) {
				continue;
			}
			if ( isset( $seen[ $id ] ) ) {
				$issues[] = $this->issue( $page, $el, sprintf( 'Duplicate id "%s" is referenced by a label or ARIA attribute.', $id ) );
			}
			$seen[ $id ] = true;
		}
		return $issues;
	}

	/**
	 * @return array<string,true>
	 */
	private function referencedIds( Page $page ): array {
		$ids = array();
		foreach ( $page->query( '//label[@for]' ) as $label ) {
			$ids[ $label->getAttribute( 'for' ) ] = true;
		}
		foreach ( self::REFERENCE_ATTRIBUTES as $attr ) {
			foreach ( $page->query( '//*[@' . $attr . ']' ) as $el ) {
				foreach ( (array) preg_split( '/\s+/', trim( $el->getAttribute( $attr ) ) ) as $id ) {
					if ( '' !== $id ) {
						$ids[ $id ] = true;
					}
				}
			}
		}
		return $ids;
	}
}

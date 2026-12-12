<?php
/**
 * WCAG 4.1.1 (and label/ARIA references): id values must be unique.
 *
 * @package A11yBaseline
 */

namespace A11yBaseline\Rules;

use A11yBaseline\Page;

final class DuplicateId extends AbstractRule {

	public function id(): string {
		return 'duplicate-id';
	}

	public function check( Page $page ): array {
		$issues = array();
		$seen   = array();
		foreach ( $page->query( '//*[@id]' ) as $el ) {
			$id = $el->getAttribute( 'id' );
			if ( '' === $id ) {
				continue;
			}
			if ( isset( $seen[ $id ] ) ) {
				$issues[] = $this->issue( $page, $el, sprintf( 'Duplicate id "%s".', $id ) );
			}
			$seen[ $id ] = true;
		}
		return $issues;
	}
}

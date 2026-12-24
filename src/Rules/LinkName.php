<?php
/**
 * WCAG 2.4.4 / 4.1.2: links need an accessible name.
 *
 * @package A11yBaseline
 */

namespace A11yBaseline\Rules;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use A11yBaseline\Page;

final class LinkName extends AbstractRule {

	public function id(): string {
		return 'link-name';
	}

	public function check( Page $page ): array {
		$issues = array();
		foreach ( $page->query( '//a[@href]' ) as $a ) {
			if ( self::isHidden( $a ) || '' !== $page->accessibleName( $a ) ) {
				continue;
			}
			$issues[] = $this->issue( $page, $a, 'Link has no accessible name. Add link text or an aria-label.' );
		}
		return $issues;
	}
}

<?php
/**
 * Best practice (axe-core heading-order, not a WCAG failure): heading levels should not
 * skip (e.g. h2 followed by h4). Skip it with --skip=heading-order.
 *
 * @package A11yBaseline
 */

namespace A11yBaseline\Rules;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use A11yBaseline\Page;

final class HeadingOrder extends AbstractRule {

	public function id(): string {
		return 'heading-order';
	}

	public function check( Page $page ): array {
		$issues   = array();
		$previous = 0;
		foreach ( $page->query( '//h1 | //h2 | //h3 | //h4 | //h5 | //h6' ) as $heading ) {
			$level = (int) substr( $heading->tagName, 1 );
			if ( $previous > 0 && $level > $previous + 1 ) {
				$issues[] = $this->issue(
					$page,
					$heading,
					sprintf( 'Heading level jumps from h%d to h%d.', $previous, $level )
				);
			}
			$previous = $level;
		}
		return $issues;
	}
}

<?php
/**
 * WCAG 4.1.2: iframes need a title.
 *
 * @package A11yBaseline
 */

namespace A11yBaseline\Rules;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use A11yBaseline\Page;

final class FrameTitle extends AbstractRule {

	public function id(): string {
		return 'frame-title';
	}

	public function check( Page $page ): array {
		$issues = array();
		foreach ( $page->query( '//iframe' ) as $frame ) {
			if ( self::isHidden( $frame ) ) {
				continue;
			}
			if ( '' === trim( $frame->getAttribute( 'title' ) ) && '' === trim( $frame->getAttribute( 'aria-label' ) ) && '' === $page->labelledByText( $frame ) ) {
				$issues[] = $this->issue( $page, $frame, 'Iframe has no title attribute.' );
			}
		}
		return $issues;
	}
}

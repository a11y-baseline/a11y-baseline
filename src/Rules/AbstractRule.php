<?php
/**
 * @package A11yBaseline
 */

namespace A11yBaseline\Rules;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use A11yBaseline\Issue;
use A11yBaseline\Page;

abstract class AbstractRule implements Rule {

	protected function issue( Page $page, \DOMElement $el, string $message ): Issue {
		return new Issue( $this->id(), $page->path, Page::snippet( $el ), $message );
	}

	protected static function isHidden( \DOMElement $el ): bool {
		return 'true' === $el->getAttribute( 'aria-hidden' )
			|| in_array( $el->getAttribute( 'role' ), array( 'presentation', 'none' ), true );
	}
}

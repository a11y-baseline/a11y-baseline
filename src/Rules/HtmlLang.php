<?php
/**
 * WCAG 3.1.1: the page language must be set.
 *
 * @package A11yBaseline
 */

namespace A11yBaseline\Rules;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use A11yBaseline\Page;

final class HtmlLang extends AbstractRule {

	public function id(): string {
		return 'html-lang';
	}

	public function check( Page $page ): array {
		foreach ( $page->query( '/html' ) as $html ) {
			if ( '' === trim( $html->getAttribute( 'lang' ) ) ) {
				return array( $this->issue( $page, $html, 'The <html> element has no lang attribute.' ) );
			}
		}
		return array();
	}
}

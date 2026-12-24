<?php
/**
 * WCAG 4.1.2: buttons need an accessible name.
 *
 * @package A11yBaseline
 */

namespace A11yBaseline\Rules;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use A11yBaseline\Page;

final class ButtonName extends AbstractRule {

	public function id(): string {
		return 'button-name';
	}

	public function check( Page $page ): array {
		$issues  = array();
		$message = 'Button has no accessible name. Add text, a value or an aria-label.';
		foreach ( $page->query( '//button | //*[@role="button"]' ) as $button ) {
			if ( 'true' !== $button->getAttribute( 'aria-hidden' ) && '' === $page->accessibleName( $button ) ) {
				$issues[] = $this->issue( $page, $button, $message );
			}
		}
		// Submit and reset inputs get a default name from the browser, so only type="button" is checked.
		foreach ( $page->query( '//input[translate(@type,"BUTON","buton")="button"]' ) as $input ) {
			if ( '' === trim( $input->getAttribute( 'value' ) ) && '' === $page->accessibleName( $input ) ) {
				$issues[] = $this->issue( $page, $input, $message );
			}
		}
		return $issues;
	}
}

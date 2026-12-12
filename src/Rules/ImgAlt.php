<?php
/**
 * WCAG 1.1.1: images need an alt attribute (empty alt marks decorative images).
 *
 * @package A11yBaseline
 */

namespace A11yBaseline\Rules;

use A11yBaseline\Page;

final class ImgAlt extends AbstractRule {

	public function id(): string {
		return 'img-alt';
	}

	public function check( Page $page ): array {
		$issues = array();
		foreach ( $page->query( '//img[not(@alt)]' ) as $img ) {
			if ( self::isHidden( $img ) || '' !== trim( $img->getAttribute( 'aria-label' ) ) ) {
				continue;
			}
			$issues[] = $this->issue( $page, $img, 'Image has no alt attribute. Add alt text, or alt="" if it is decorative.' );
		}
		return $issues;
	}
}

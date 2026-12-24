<?php
/**
 * WCAG 1.1.1: images and image buttons need an alt attribute (empty alt marks decorative
 * images), unless aria-label or aria-labelledby names them (axe image-alt, input-image-alt).
 *
 * @package A11yBaseline
 */

namespace A11yBaseline\Rules;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use A11yBaseline\Page;

final class ImgAlt extends AbstractRule {

	public function id(): string {
		return 'img-alt';
	}

	public function check( Page $page ): array {
		$issues = array();
		$query  = '//img[not(@alt)] | //input[translate(@type,"IMAGE","image")="image"][not(@alt)]';
		foreach ( $page->query( $query ) as $img ) {
			if ( self::isHidden( $img ) || '' !== trim( $img->getAttribute( 'aria-label' ) ) || '' !== $page->labelledByText( $img ) ) {
				continue;
			}
			$issues[] = 'input' === $img->tagName
				? $this->issue( $page, $img, 'Image button has no alt attribute. Add alt text that says what the button does.' )
				: $this->issue( $page, $img, 'Image has no alt attribute. Add alt text, or alt="" if it is decorative.' );
		}
		return $issues;
	}
}

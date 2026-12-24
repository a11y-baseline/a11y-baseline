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

interface Rule {

	public function id(): string;

	/**
	 * @return Issue[]
	 */
	public function check( Page $page ): array;
}

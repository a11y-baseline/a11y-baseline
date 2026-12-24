<?php
/**
 * @package A11yBaseline
 */

namespace A11yBaseline;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class RunResult {

	/** @var Issue[] */
	public $issues = array();

	/** @var array<string,string> URL => reason it could not be scanned. */
	public $errors = array();

	/** @var int Number of pages successfully scanned. */
	public $scanned = 0;
}

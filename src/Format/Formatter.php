<?php
/**
 * Contract for additional `wp a11y scan --format=<id>` output formats.
 *
 * Register an implementation with the `a11y_baseline_formatters` filter.
 *
 * @package A11yBaseline
 * @since   0.2.0
 */

namespace A11yBaseline\Format;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

interface Formatter {

	/**
	 * Value of --format that selects this formatter: lowercase letters, digits and hyphens.
	 */
	public function id(): string;

	/**
	 * Renders the scan result. The CLI writes the returned string to standard output.
	 */
	public function format( ScanReport $report ): string;
}

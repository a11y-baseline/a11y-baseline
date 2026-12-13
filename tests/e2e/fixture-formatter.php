<?php
/**
 * Must-use plugin for the end-to-end test: registers a formatter the way a third-party plugin would.
 *
 * @package A11yBaseline
 */

add_filter(
	'a11y_baseline_formatters',
	static function ( array $formatters ): array {
		$formatters[] = new class() implements A11yBaseline\Format\Formatter {
			public function id(): string {
				return 'e2e';
			}
			public function format( A11yBaseline\Format\ScanReport $report ): string {
				return sprintf( "E2E new=%d known=%d pages=%d\n", count( $report->newIssues ), $report->knownCount(), $report->pagesScanned );
			}
		};
		return $formatters;
	}
);

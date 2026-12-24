<?php
/**
 * Everything a Formatter needs about one scan.
 *
 * @package A11yBaseline
 * @since   0.2.0
 */

namespace A11yBaseline\Format;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use A11yBaseline\Issue;
use A11yBaseline\RunResult;

final class ScanReport {

	/** @var Issue[] Issues not covered by the baseline (all issues when no baseline is used). */
	public $newIssues;

	/** @var Issue[] Every issue found, new and known. */
	public $allIssues;

	/** @var int Pages that were fetched and checked. */
	public $pagesScanned;

	/** @var array<string,string> URL => reason it could not be scanned. */
	public $errors;

	/**
	 * @param Issue[]              $new_issues
	 * @param Issue[]              $all_issues
	 * @param int                  $pages_scanned
	 * @param array<string,string> $errors
	 */
	public function __construct( array $new_issues, array $all_issues, int $pages_scanned, array $errors ) {
		$this->newIssues    = $new_issues;
		$this->allIssues    = $all_issues;
		$this->pagesScanned = $pages_scanned;
		$this->errors       = $errors;
	}

	/**
	 * @param Issue[] $new_issues
	 */
	public static function fromRun( RunResult $run, array $new_issues ): self {
		return new self( $new_issues, $run->issues, $run->scanned, $run->errors );
	}

	/**
	 * Issues that the baseline already lists.
	 */
	public function knownCount(): int {
		return count( $this->allIssues ) - count( $this->newIssues );
	}
}

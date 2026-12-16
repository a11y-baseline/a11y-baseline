<?php
/**
 * The result of the last scan run from the admin screen, as stored in an option.
 *
 * @package A11yBaseline
 * @since   0.3.0
 */

namespace A11yBaseline\Admin;

use A11yBaseline\Baseline;
use A11yBaseline\Report;
use A11yBaseline\RunResult;

final class LastScan {

	/** @var int Unix time of the scan. */
	public $time;

	/** @var int Pages that were fetched and checked. */
	public $scanned;

	/** @var int Issues the saved baseline already lists. */
	public $known;

	/** @var array<string,string> URL => reason it could not be scanned. */
	public $errors;

	/** @var array<int,array{rule:string,path:string,snippet:string,message:string}> Issues not in the baseline. */
	public $newIssues;

	/** @var string Baseline JSON with every issue of this scan, saved when the user accepts it. */
	public $baselineJson;

	/**
	 * @param array<string,string>                                                 $errors
	 * @param array<int,array{rule:string,path:string,snippet:string,message:string}> $new_issues
	 */
	public function __construct( int $time, int $scanned, int $known, array $errors, array $new_issues, string $baseline_json ) {
		$this->time         = $time;
		$this->scanned      = $scanned;
		$this->known        = $known;
		$this->errors       = $errors;
		$this->newIssues    = $new_issues;
		$this->baselineJson = $baseline_json;
	}

	public static function fromRun( RunResult $run, ?Baseline $baseline, int $time ): self {
		$new = null === $baseline ? $run->issues : $baseline->newIssues( $run->issues );
		return new self(
			$time,
			$run->scanned,
			count( $run->issues ) - count( $new ),
			$run->errors,
			Report::rows( $new ),
			Baseline::fromIssues( $run->issues )->toJson()
		);
	}

	public function newCount(): int {
		return count( $this->newIssues );
	}

	public function knownCount(): int {
		return $this->known;
	}

	/**
	 * @return array<string,mixed>
	 */
	public function toArray(): array {
		return array(
			'time'     => $this->time,
			'scanned'  => $this->scanned,
			'known'    => $this->known,
			'errors'   => $this->errors,
			'new'      => $this->newIssues,
			'baseline' => $this->baselineJson,
		);
	}

	/**
	 * Rebuilds a scan from a stored option. Returns null when there is none or it is not in the expected shape.
	 *
	 * @param mixed $data Option value.
	 */
	public static function fromArray( $data ): ?self {
		if ( ! is_array( $data ) ) {
			return null;
		}
		foreach ( array( 'time', 'scanned', 'known', 'errors', 'new', 'baseline' ) as $key ) {
			if ( ! array_key_exists( $key, $data ) ) {
				return null;
			}
		}
		if ( ! is_array( $data['errors'] ) || ! is_array( $data['new'] ) || ! is_string( $data['baseline'] ) ) {
			return null;
		}

		$errors = array();
		foreach ( $data['errors'] as $url => $reason ) {
			$errors[ (string) $url ] = (string) $reason;
		}

		$rows = array();
		foreach ( $data['new'] as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$rows[] = array(
				'rule'    => (string) ( $row['rule'] ?? '' ),
				'path'    => (string) ( $row['path'] ?? '' ),
				'snippet' => (string) ( $row['snippet'] ?? '' ),
				'message' => (string) ( $row['message'] ?? '' ),
			);
		}

		return new self( (int) $data['time'], (int) $data['scanned'], (int) $data['known'], $errors, $rows, $data['baseline'] );
	}
}

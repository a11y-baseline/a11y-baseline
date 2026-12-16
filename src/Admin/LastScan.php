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

	/** @var array<int,array{rule:string,path:string,url:string,snippet:string,message:string}> Issues not in the baseline. */
	public $newIssues;

	/** @var string Baseline JSON with every issue of this scan, saved when the user accepts it. */
	public $baselineJson;

	/** @var string[] Paths of the pages that were fetched and checked. */
	public $pages;

	/** @var array<string,string> Fingerprint => page path of every issue of this scan. */
	public $issuePaths;

	/**
	 * @param array<string,string>                                                 $errors
	 * @param array<int,array{rule:string,path:string,url:string,snippet:string,message:string}> $new_issues
	 * @param string[]                                                             $pages
	 * @param array<string,string>                                                 $issue_paths
	 */
	public function __construct( int $time, int $scanned, int $known, array $errors, array $new_issues, string $baseline_json, array $pages = array(), array $issue_paths = array() ) {
		$this->time         = $time;
		$this->scanned      = $scanned;
		$this->known        = $known;
		$this->errors       = $errors;
		$this->newIssues    = $new_issues;
		$this->baselineJson = $baseline_json;
		$this->pages        = $pages;
		$this->issuePaths   = $issue_paths;
	}

	/**
	 * @param string[]             $pages Paths of the pages that were fetched and checked.
	 * @param array<string,string> $urls  Path => full URL of each scanned page, for links to the page.
	 */
	public static function fromRun( RunResult $run, ?Baseline $baseline, int $time, array $pages = array(), array $urls = array() ): self {
		$new   = null === $baseline ? $run->issues : $baseline->newIssues( $run->issues );
		$paths = array();
		foreach ( $run->issues as $issue ) {
			$paths[ $issue->fingerprint() ] = $issue->path;
		}
		ksort( $paths );
		return new self(
			$time,
			$run->scanned,
			count( $run->issues ) - count( $new ),
			$run->errors,
			self::rowsWithUrls( Report::rows( $new ), $urls ),
			Baseline::fromIssues( $run->issues )->toJson(),
			array_values( array_unique( $pages ) ),
			$paths
		);
	}

	/**
	 * Adds the full URL of the page to each issue row. Issue paths include a subdirectory install's path,
	 * so the URL cannot be rebuilt reliably with home_url( $path ).
	 *
	 * @param array<int,array{rule:string,path:string,snippet:string,message:string}> $rows
	 * @param array<string,string>                                                 $urls Path => full URL.
	 * @return array<int,array{rule:string,path:string,url:string,snippet:string,message:string}>
	 */
	private static function rowsWithUrls( array $rows, array $urls ): array {
		$out = array();
		foreach ( $rows as $row ) {
			$out[] = array(
				'rule'    => $row['rule'],
				'path'    => $row['path'],
				'url'     => $urls[ $row['path'] ] ?? '',
				'snippet' => $row['snippet'],
				'message' => $row['message'],
			);
		}
		return $out;
	}

	/**
	 * The baseline to save when this scan is accepted: every issue of this scan, plus the saved issues
	 * of pages this scan did not check (fewer pages, or a page that could not be loaded).
	 * A saved issue of a page this scan checked is dropped: it was fixed.
	 * A saved issue whose page is not known (saved by 0.3.0) is kept.
	 *
	 * @param array<string,string> $saved_paths Fingerprint => page path of the saved issues.
	 * @return array{0:Baseline,1:array<string,string>} The baseline and the page path of each of its issues.
	 * @throws \InvalidArgumentException When the stored scan has no valid baseline JSON.
	 */
	public function acceptedBaseline( ?Baseline $saved, array $saved_paths ): array {
		$counts = Baseline::fromJson( $this->baselineJson )->counts();
		$paths  = $this->issuePaths;
		if ( null !== $saved ) {
			$checked = array_flip( $this->pages );
			foreach ( $saved->counts() as $fp => $count ) {
				if ( isset( $counts[ $fp ] ) ) {
					continue;
				}
				$path = $saved_paths[ $fp ] ?? null;
				if ( null !== $path && isset( $checked[ $path ] ) ) {
					continue;
				}
				$counts[ $fp ] = $count;
				if ( null !== $path ) {
					$paths[ $fp ] = $path;
				}
			}
		}
		ksort( $counts );
		ksort( $paths );
		return array( new Baseline( $counts ), $paths );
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
			'pages'    => $this->pages,
			'paths'    => $this->issuePaths,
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
				'url'     => (string) ( $row['url'] ?? '' ),
				'snippet' => (string) ( $row['snippet'] ?? '' ),
				'message' => (string) ( $row['message'] ?? '' ),
			);
		}

		// Scans stored by 0.3.0 have no pages or paths.
		$pages = array();
		if ( isset( $data['pages'] ) && is_array( $data['pages'] ) ) {
			foreach ( $data['pages'] as $page ) {
				if ( is_string( $page ) ) {
					$pages[] = $page;
				}
			}
		}
		$paths = isset( $data['paths'] ) ? self::stringMap( $data['paths'] ) : array();

		return new self( (int) $data['time'], (int) $data['scanned'], (int) $data['known'], $errors, $rows, $data['baseline'], $pages, $paths );
	}

	/**
	 * Keeps only string keys with string values, as stored for fingerprint => path maps.
	 *
	 * @param mixed $data Stored value.
	 * @return array<string,string>
	 */
	public static function stringMap( $data ): array {
		if ( ! is_array( $data ) ) {
			return array();
		}
		$map = array();
		foreach ( $data as $key => $value ) {
			if ( is_string( $key ) && is_string( $value ) ) {
				$map[ $key ] = $value;
			}
		}
		return $map;
	}
}

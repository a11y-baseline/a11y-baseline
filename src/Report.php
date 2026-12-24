<?php
/**
 * Output helpers shared by the CLI command.
 *
 * @package A11yBaseline
 */

namespace A11yBaseline;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Report {

	/** No new issues. */
	const EXIT_OK = 0;

	/** New issues compared with the baseline. */
	const EXIT_NEW_ISSUES = 1;

	/** The scan could not run or scanned nothing, so the result cannot be trusted. */
	const EXIT_ERROR = 2;

	/**
	 * @param Issue[] $issues
	 * @return array<int,array{rule:string,path:string,snippet:string,message:string}>
	 */
	public static function rows( array $issues ): array {
		return array_map(
			static function ( Issue $issue ): array {
				return $issue->toArray();
			},
			$issues
		);
	}

	/**
	 * @param Issue[] $issues
	 * @return array<string,int>
	 */
	public static function countByRule( array $issues ): array {
		$counts = array();
		foreach ( $issues as $issue ) {
			$counts[ $issue->rule ] = ( $counts[ $issue->rule ] ?? 0 ) + 1;
		}
		ksort( $counts );
		return $counts;
	}

	/**
	 * @param Issue[] $new_issues
	 * @param int     $pages_scanned Pages that were fetched and checked.
	 */
	public static function exitCode( array $new_issues, int $pages_scanned ): int {
		if ( 0 === $pages_scanned ) {
			return self::EXIT_ERROR;
		}
		return array() === $new_issues ? self::EXIT_OK : self::EXIT_NEW_ISSUES;
	}
}

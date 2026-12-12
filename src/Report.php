<?php
/**
 * Output helpers shared by the CLI command.
 *
 * @package A11yBaseline
 */

namespace A11yBaseline;

final class Report {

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
	 */
	public static function exitCode( array $new_issues ): int {
		return array() === $new_issues ? 0 : 1;
	}
}

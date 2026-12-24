<?php
/**
 * Set of known issues. Only issues beyond the baseline are reported as new.
 *
 * @package A11yBaseline
 */

namespace A11yBaseline;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Baseline {

	const VERSION = 1;

	/** @var array<string,int> Fingerprint => number of known occurrences. */
	private $counts;

	/**
	 * @param array<string,int> $counts
	 */
	public function __construct( array $counts ) {
		$this->counts = $counts;
	}

	/**
	 * @param Issue[] $issues
	 */
	public static function fromIssues( array $issues ): self {
		$counts = array();
		foreach ( $issues as $issue ) {
			$fp            = $issue->fingerprint();
			$counts[ $fp ] = ( $counts[ $fp ] ?? 0 ) + 1;
		}
		ksort( $counts );
		return new self( $counts );
	}

	/**
	 * @throws \InvalidArgumentException When the JSON is malformed or the version is unsupported.
	 */
	public static function fromJson( string $json ): self {
		$data = json_decode( $json, true );
		if ( ! is_array( $data ) || ! isset( $data['version'], $data['issues'] ) || ! is_array( $data['issues'] ) ) {
			throw new \InvalidArgumentException( 'Baseline file is not valid A11y Baseline JSON.' );
		}
		if ( self::VERSION !== (int) $data['version'] ) {
			throw new \InvalidArgumentException( sprintf( 'Unsupported baseline version %d.', (int) $data['version'] ) );
		}
		$counts = array();
		foreach ( $data['issues'] as $fp => $count ) {
			$counts[ (string) $fp ] = max( 0, (int) $count );
		}
		return new self( $counts );
	}

	/**
	 * @return array<string,int> Fingerprint => number of known occurrences.
	 */
	public function counts(): array {
		return $this->counts;
	}

	public function toJson(): string {
		// The core has no WordPress dependency, so wp_json_encode() is not available here.
		return (string) json_encode( // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode
			array(
				'version' => self::VERSION,
				'issues'  => (object) $this->counts,
			),
			JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
		) . "\n";
	}

	/**
	 * Issues not covered by the baseline. A known issue that now occurs more often counts as new.
	 *
	 * @param Issue[] $issues
	 * @return Issue[]
	 */
	public function newIssues( array $issues ): array {
		$remaining = $this->counts;
		$new       = array();
		foreach ( $issues as $issue ) {
			$fp = $issue->fingerprint();
			if ( ( $remaining[ $fp ] ?? 0 ) > 0 ) {
				--$remaining[ $fp ];
				continue;
			}
			$new[] = $issue;
		}
		return $new;
	}
}

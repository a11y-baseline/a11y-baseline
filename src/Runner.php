<?php
/**
 * Fetches URLs and scans each HTML response.
 *
 * @package A11yBaseline
 */

namespace A11yBaseline;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Runner {

	/** @var Fetcher */
	private $fetcher;

	/** @var Scanner */
	private $scanner;

	public function __construct( Fetcher $fetcher, ?Scanner $scanner = null ) {
		$this->fetcher = $fetcher;
		$this->scanner = $scanner ?? new Scanner();
	}

	/**
	 * @param string[]                         $urls
	 * @param callable(string,int,int):void|null $on_progress Called before each URL with (url, index, total).
	 */
	public function run( array $urls, ?callable $on_progress = null ): RunResult {
		$urls   = array_values( array_unique( $urls ) );
		$result = new RunResult();
		$total  = count( $urls );

		foreach ( $urls as $i => $url ) {
			if ( null !== $on_progress ) {
				$on_progress( $url, $i + 1, $total );
			}
			$response = $this->fetcher->fetch( $url );
			if ( '' !== $response->error ) {
				$result->errors[ $url ] = $response->error;
				continue;
			}
			if ( $response->status < 200 || $response->status >= 300 ) {
				$result->errors[ $url ] = 'HTTP ' . $response->status;
				continue;
			}
			if ( ! $response->isHtml() ) {
				$result->errors[ $url ] = 'Not HTML (' . $response->contentType . ')';
				continue;
			}
			foreach ( $this->scanner->scan( $response->body, self::pathOf( $url ) ) as $issue ) {
				$result->issues[] = $issue;
			}
			++$result->scanned;
		}

		return $result;
	}

	/**
	 * Host-independent path so a baseline made locally also matches in CI.
	 */
	public static function pathOf( string $url ): string {
		// WordPress-free core; parse_url() is consistent on the supported PHP versions (7.4+).
		$parts = parse_url( $url ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url
		$path  = isset( $parts['path'] ) && '' !== $parts['path'] ? $parts['path'] : '/';
		if ( isset( $parts['query'] ) && '' !== $parts['query'] ) {
			$path .= '?' . $parts['query'];
		}
		return $path;
	}
}

<?php
/**
 * WP-CLI command: wp a11y scan
 *
 * @package A11yBaseline
 */

namespace A11yBaseline\Cli;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use A11yBaseline\Baseline;
use A11yBaseline\Format\FormatterRegistry;
use A11yBaseline\Format\ReportTargets;
use A11yBaseline\Format\ScanReport;
use A11yBaseline\Report;
use A11yBaseline\Runner;
use A11yBaseline\Scanner;
use A11yBaseline\WordPress\UrlCollector;
use A11yBaseline\WordPress\WpFetcher;
use WP_CLI;
use WP_CLI\Utils;

final class ScanCommand {

	/**
	 * Scans pages for accessibility issues and reports only issues that are not in the baseline.
	 *
	 * ## OPTIONS
	 *
	 * [--page=<url>]
	 * : Scan only these URLs (comma-separated). Not `--url`: that is a WP-CLI global parameter.
	 *
	 * [--post_type=<types>]
	 * : Comma-separated post types to scan.
	 * ---
	 * default: page,post
	 * ---
	 *
	 * [--limit=<number>]
	 * : Maximum number of pages, including the home page.
	 * ---
	 * default: 50
	 * ---
	 *
	 * [--skip=<rules>]
	 * : Comma-separated rule ids to leave out, e.g. heading-order (a best practice, not a WCAG requirement).
	 *
	 * [--baseline=<file>]
	 * : Baseline JSON file. Issues listed in it are ignored.
	 *
	 * [--update-baseline]
	 * : Write all current issues to the baseline file and exit 0.
	 *
	 * [--format=<format>]
	 * : Output format: table, json, count, or a format added by another plugin through the `a11y_baseline_formatters` filter.
	 * ---
	 * default: table
	 * ---
	 *
	 * [--report=<targets>]
	 * : Also write reports to files from the same scan, as comma-separated <format>:<file> pairs, e.g. json:issues.json. Any format except table and count.
	 *
	 * [--insecure]
	 * : Skip TLS certificate checks (for local sites with self-signed certificates).
	 *
	 * ## EXIT STATUS
	 *
	 * 0 = no new issues, 1 = new issues, 2 = error or no page could be scanned.
	 *
	 * ## EXAMPLES
	 *
	 *     # Scan the home page and the 50 most recently modified pages and posts.
	 *     $ wp a11y scan
	 *
	 *     # Scan two pages only.
	 *     $ wp a11y scan --page=https://example.test/,https://example.test/contact/
	 *
	 *     # Record today's issues, then fail CI only on new ones.
	 *     $ wp a11y scan --baseline=a11y-baseline.json --update-baseline
	 *     $ wp a11y scan --baseline=a11y-baseline.json
	 *
	 * @when after_wp_load
	 *
	 * @param string[]             $args       Positional arguments (unused).
	 * @param array<string,string> $assoc_args Associative arguments.
	 */
	public function __invoke( array $args, array $assoc_args ): void {
		$format        = Utils\get_flag_value( $assoc_args, 'format', 'table' );
		$baseline_file = Utils\get_flag_value( $assoc_args, 'baseline', '' );
		$update        = (bool) Utils\get_flag_value( $assoc_args, 'update-baseline', false );

		$formats = $this->formatters();
		if ( ! $formats->has( $format ) ) {
			WP_CLI::error( sprintf( 'Unknown format "%s". Available formats: %s.', $format, implode( ', ', $formats->ids() ) ), Report::EXIT_ERROR );
		}

		try {
			$targets = ReportTargets::parse( (string) Utils\get_flag_value( $assoc_args, 'report', '' ), $formats );
		} catch ( \InvalidArgumentException $e ) {
			WP_CLI::error( $e->getMessage(), Report::EXIT_ERROR );
		}

		if ( $update && '' === $baseline_file ) {
			WP_CLI::error( '--update-baseline needs --baseline=<file>.', Report::EXIT_ERROR );
		}

		$urls = $this->urls( $assoc_args );

		$skip = array_filter( array_map( 'trim', explode( ',', (string) Utils\get_flag_value( $assoc_args, 'skip', '' ) ) ) );
		try {
			$scanner = new Scanner( Scanner::defaultRules( $skip ) );
		} catch ( \InvalidArgumentException $e ) {
			WP_CLI::error( $e->getMessage(), Report::EXIT_ERROR );
		}

		$runner = new Runner( new WpFetcher( ! Utils\get_flag_value( $assoc_args, 'insecure', false ) ), $scanner );
		$result = $runner->run(
			$urls,
			static function ( string $url, int $i, int $total ) use ( $format ): void {
				if ( 'table' === $format ) {
					WP_CLI::log( sprintf( '[%d/%d] %s', $i, $total, $url ) );
				}
			}
		);

		foreach ( $result->errors as $url => $reason ) {
			WP_CLI::warning( sprintf( 'Skipped %s: %s', $url, $reason ) );
		}

		if ( 0 === $result->scanned ) {
			WP_CLI::error( 'No page could be scanned. Check that the site URL is reachable from this machine.', Report::EXIT_ERROR );
		}

		if ( $update ) {
			$this->writeBaseline( $baseline_file, Baseline::fromIssues( $result->issues )->toJson() );
			WP_CLI::success( sprintf( 'Baseline written to %s with %d issue(s) from %d page(s).', $baseline_file, count( $result->issues ), $result->scanned ) );
			return;
		}

		$new = '' === $baseline_file ? $result->issues : $this->loadBaseline( $baseline_file )->newIssues( $result->issues );

		$report = ScanReport::fromRun( $result, $new );
		foreach ( $targets as $target_format => $file ) {
			$this->writeFile( $file, $this->render( $formats, $target_format, $report ) );
		}

		$formatter = $formats->get( $format );
		if ( null !== $formatter ) {
			WP_CLI::line( rtrim( $formatter->format( $report ), "\n" ) );
		} else {
			$this->output( $new, $format );
		}

		if ( 'table' === $format ) {
			$known = count( $result->issues ) - count( $new );
			$line  = sprintf( '%d new issue(s), %d known, %d page(s) scanned.', count( $new ), $known, $result->scanned );
			if ( array() === $new ) {
				WP_CLI::success( $line );
			} else {
				WP_CLI::log( $line );
			}
		}

		WP_CLI::halt( Report::exitCode( $new, $result->scanned ) );
	}

	/**
	 * Built-in formats plus those added with the `a11y_baseline_formatters` filter.
	 */
	private function formatters(): FormatterRegistry {
		/**
		 * Filters the extra output formats for `wp a11y scan --format=<id>`.
		 *
		 * @since 0.2.0
		 *
		 * @param \A11yBaseline\Format\Formatter[] $formatters Formatters to add. Built-in formats (table, json, count) cannot be replaced.
		 */
		$registry = new FormatterRegistry( (array) apply_filters( 'a11y_baseline_formatters', array() ) );
		foreach ( $registry->rejected() as $reason ) {
			WP_CLI::warning( $reason );
		}
		return $registry;
	}

	/**
	 * @param array<string,string> $assoc_args
	 * @return string[]
	 */
	private function urls( array $assoc_args ): array {
		$url = (string) Utils\get_flag_value( $assoc_args, 'page', '' );
		if ( '' !== $url ) {
			return array_values( array_filter( array_map( 'trim', explode( ',', $url ) ) ) );
		}
		$types = array_filter( array_map( 'trim', explode( ',', (string) Utils\get_flag_value( $assoc_args, 'post_type', 'page,post' ) ) ) );
		$limit = (int) Utils\get_flag_value( $assoc_args, 'limit', 50 );
		if ( $limit < 1 ) {
			WP_CLI::error( '--limit must be at least 1.', Report::EXIT_ERROR );
		}
		return ( new UrlCollector() )->collect( $types, $limit );
	}

	private function loadBaseline( string $file ): Baseline {
		if ( ! is_readable( $file ) ) {
			WP_CLI::error( sprintf( 'Cannot read baseline file %s. Create it with --update-baseline.', $file ), Report::EXIT_ERROR );
		}
		try {
			return Baseline::fromJson( (string) file_get_contents( $file ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file chosen by the CLI user.
		} catch ( \InvalidArgumentException $e ) {
			WP_CLI::error( $e->getMessage(), Report::EXIT_ERROR );
		}
	}

	private function writeBaseline( string $file, string $json ): void {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Local file chosen by the CLI user.
		if ( false === file_put_contents( $file, $json ) ) {
			WP_CLI::error( sprintf( 'Cannot write baseline file %s.', $file ), Report::EXIT_ERROR );
		}
	}

	/**
	 * Report text for a --report target: json (as printed by --format=json) or a registered formatter.
	 */
	private function render( FormatterRegistry $formats, string $format, ScanReport $report ): string {
		$formatter = $formats->get( $format );
		if ( null !== $formatter ) {
			return $formatter->format( $report );
		}
		return (string) wp_json_encode( Report::rows( $report->newIssues ) ) . "\n";
	}

	private function writeFile( string $file, string $contents ): void {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Local file chosen by the CLI user.
		if ( false === file_put_contents( $file, $contents ) ) {
			WP_CLI::error( sprintf( 'Cannot write report file %s.', $file ), Report::EXIT_ERROR );
		}
	}

	/**
	 * @param \A11yBaseline\Issue[] $issues
	 */
	private function output( array $issues, string $format ): void {
		if ( 'count' === $format ) {
			WP_CLI::line( (string) count( $issues ) );
			return;
		}
		Utils\format_items( $format, Report::rows( $issues ), array( 'rule', 'path', 'snippet', 'message' ) );
	}
}

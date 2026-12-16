<?php
/**
 * Tools > Accessibility Scan: run a scan from wp-admin, see new issues and keep a baseline.
 *
 * @package A11yBaseline
 * @since   0.3.0
 */

namespace A11yBaseline\Admin;

use A11yBaseline\Baseline;
use A11yBaseline\Runner;
use A11yBaseline\Scanner;
use A11yBaseline\WordPress\UrlCollector;
use A11yBaseline\WordPress\WpFetcher;

final class ScanPage {

	const SLUG = 'a11y-baseline';

	const CAPABILITY = 'manage_options';

	/** Option with the saved baseline JSON. */
	const OPTION_BASELINE = 'a11y_baseline_baseline';

	/** Option with the last LastScan as an array. */
	const OPTION_LAST_SCAN = 'a11y_baseline_last_scan';

	/** Option with the page path of each issue in the saved baseline, so a later save keeps issues of pages it did not check. */
	const OPTION_BASELINE_PATHS = 'a11y_baseline_baseline_paths';

	/** Option with the number of pages to scan. */
	const OPTION_LIMIT = 'a11y_baseline_limit';

	const DEFAULT_LIMIT = 10;

	/** Most pages one admin request scans; larger sites use `wp a11y scan`. */
	const MAX_LIMIT = 50;

	/** @var string Hook suffix of the admin page, set when the menu is added. */
	private $hook = '';

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'addMenu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'admin_post_a11y_baseline_scan', array( $this, 'handleScan' ) );
		add_action( 'admin_post_a11y_baseline_accept', array( $this, 'handleAccept' ) );
		add_action( 'admin_post_a11y_baseline_reset', array( $this, 'handleReset' ) );
		add_action( 'admin_post_a11y_baseline_download', array( $this, 'handleDownload' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( A11Y_BASELINE_FILE ), array( $this, 'actionLinks' ) );
	}

	public function addMenu(): void {
		$hook       = add_management_page(
			__( 'Accessibility Scan', 'a11y-baseline' ),
			__( 'Accessibility Scan', 'a11y-baseline' ),
			self::CAPABILITY,
			self::SLUG,
			array( $this, 'render' )
		);
		$this->hook = is_string( $hook ) ? $hook : '';
	}

	/**
	 * Asks for confirmation before the baseline and results are deleted. Only on this plugin's page.
	 *
	 * @param string $hook_suffix Current admin page.
	 */
	public function enqueue( $hook_suffix ): void {
		if ( '' === $this->hook || $hook_suffix !== $this->hook ) {
			return;
		}
		$handle = 'a11y-baseline-admin';
		wp_register_script( $handle, false, array(), A11Y_BASELINE_VERSION, true );
		wp_enqueue_script( $handle );
		wp_add_inline_script(
			$handle,
			sprintf(
				'document.addEventListener("submit",function(e){if(e.target.classList.contains("a11y-baseline-reset")&&!window.confirm(%s)){e.preventDefault();}});',
				wp_json_encode( __( 'Delete the saved baseline and the last scan results? This cannot be undone.', 'a11y-baseline' ) )
			)
		);
	}

	/**
	 * @param string[] $links
	 * @return string[]
	 */
	public function actionLinks( array $links ): array {
		array_unshift(
			$links,
			sprintf( '<a href="%s">%s</a>', esc_url( self::pageUrl() ), esc_html__( 'Scan', 'a11y-baseline' ) )
		);
		return $links;
	}

	/**
	 * @param array<string,string> $args Extra query arguments.
	 */
	public static function pageUrl( array $args = array() ): string {
		return add_query_arg( array_merge( array( 'page' => self::SLUG ), $args ), admin_url( 'tools.php' ) );
	}

	/**
	 * Link to the page of an issue row. Scans stored by 0.3.0 have no URL: the site's scheme and host
	 * plus the stored path, which already includes a subdirectory install's path.
	 *
	 * @param array{path:string,url:string} $row Issue row.
	 */
	public static function pageLink( array $row ): string {
		if ( '' !== $row['url'] ) {
			return $row['url'];
		}
		$home = wp_parse_url( home_url() );
		if ( ! is_array( $home ) || ! isset( $home['scheme'], $home['host'] ) ) {
			return home_url( $row['path'] );
		}
		$port = isset( $home['port'] ) ? ':' . $home['port'] : '';
		return $home['scheme'] . '://' . $home['host'] . $port . '/' . ltrim( $row['path'], '/' );
	}

	public static function limit(): int {
		$limit = (int) get_option( self::OPTION_LIMIT, self::DEFAULT_LIMIT );
		return min( self::MAX_LIMIT, max( 1, $limit ) );
	}

	public static function savedBaseline(): ?Baseline {
		$json = get_option( self::OPTION_BASELINE, '' );
		if ( ! is_string( $json ) || '' === $json ) {
			return null;
		}
		try {
			return Baseline::fromJson( $json );
		} catch ( \InvalidArgumentException $e ) {
			return null;
		}
	}

	public static function lastScan(): ?LastScan {
		return LastScan::fromArray( get_option( self::OPTION_LAST_SCAN, false ) );
	}

	/**
	 * Scans the home page and the most recently modified pages and posts, compares with the saved baseline and stores the result.
	 */
	public function runScan( int $limit, bool $skip_heading_order ): LastScan {
		$limit = min( self::MAX_LIMIT, max( 1, $limit ) );
		update_option( self::OPTION_LIMIT, $limit, false );

		$urls   = ( new UrlCollector() )->collect( array( 'page', 'post' ), $limit );
		$runner = new Runner( new WpFetcher(), new Scanner( Scanner::defaultRules( $skip_heading_order ? array( 'heading-order' ) : array() ) ) );
		$run    = $runner->run( $urls );
		$pages  = array();
		$links  = array();
		foreach ( $urls as $url ) {
			$path           = Runner::pathOf( $url );
			$links[ $path ] = $url;
			if ( ! isset( $run->errors[ $url ] ) ) {
				$pages[] = $path;
			}
		}
		$scan = LastScan::fromRun( $run, self::savedBaseline(), time(), $pages, $links );

		update_option( self::OPTION_LAST_SCAN, $scan->toArray(), false );
		return $scan;
	}

	/**
	 * Saves every issue of the last scan in the baseline, keeping saved issues of pages the scan did not check.
	 * Returns false when there is no scan to accept.
	 */
	public function acceptLastScan(): bool {
		$scan = self::lastScan();
		if ( null === $scan || 0 === $scan->scanned ) {
			return false;
		}
		try {
			list( $baseline, $paths ) = $scan->acceptedBaseline( self::savedBaseline(), LastScan::stringMap( get_option( self::OPTION_BASELINE_PATHS, array() ) ) );
		} catch ( \InvalidArgumentException $e ) {
			return false;
		}
		update_option( self::OPTION_BASELINE, $baseline->toJson(), false );
		update_option( self::OPTION_BASELINE_PATHS, $paths, false );
		$scan->known    += $scan->newCount();
		$scan->newIssues = array();
		update_option( self::OPTION_LAST_SCAN, $scan->toArray(), false );
		return true;
	}

	public function handleScan(): void {
		$this->authorize( 'a11y_baseline_scan' );
		// Fetching each page takes a moment; give larger scans the time they need where the host allows it.
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 30 + 20 * self::MAX_LIMIT ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- Long-running scan started by an administrator.
		}
		$limit = isset( $_POST['limit'] ) ? absint( wp_unslash( $_POST['limit'] ) ) : self::DEFAULT_LIMIT; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked in authorize().
		$skip  = ! empty( $_POST['skip_heading_order'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked in authorize().
		$this->runScan( $limit, $skip );
		$this->back( 'scanned' );
	}

	public function handleAccept(): void {
		$this->authorize( 'a11y_baseline_accept' );
		$this->back( $this->acceptLastScan() ? 'accepted' : 'nothing' );
	}

	public function handleReset(): void {
		$this->authorize( 'a11y_baseline_reset' );
		delete_option( self::OPTION_BASELINE );
		delete_option( self::OPTION_BASELINE_PATHS );
		delete_option( self::OPTION_LAST_SCAN );
		$this->back( 'reset' );
	}

	public function handleDownload(): void {
		$this->authorize( 'a11y_baseline_download' );
		$json = get_option( self::OPTION_BASELINE, '' );
		if ( ! is_string( $json ) || '' === $json ) {
			$this->back( 'nothing' );
		}
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="a11y-baseline.json"' );
		echo $json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON file download, not HTML.
		exit;
	}

	private function authorize( string $action ): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'a11y-baseline' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $action );
	}

	private function back( string $done ): void {
		wp_safe_redirect( self::pageUrl( array( 'a11y-done' => $done ) ) );
		exit;
	}

	public function render(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}
		$scan     = self::lastScan();
		$baseline = self::savedBaseline();
		$done     = isset( $_GET['a11y-done'] ) ? sanitize_key( wp_unslash( $_GET['a11y-done'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks which notice to show.
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Accessibility Scan', 'a11y-baseline' ); ?></h1>
			<?php $this->renderNotice( $done ); ?>

			<p><?php esc_html_e( 'Checks the HTML of your home page and your most recently changed pages and posts for common accessibility problems. Save the current issues as a baseline to see only new problems on the next scan.', 'a11y-baseline' ); ?></p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="a11y_baseline_scan">
				<?php wp_nonce_field( 'a11y_baseline_scan' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="a11y-baseline-limit"><?php esc_html_e( 'Pages to scan', 'a11y-baseline' ); ?></label></th>
						<td>
							<input type="number" id="a11y-baseline-limit" name="limit" min="1" max="<?php echo esc_attr( (string) self::MAX_LIMIT ); ?>" value="<?php echo esc_attr( (string) self::limit() ); ?>" class="small-text" aria-describedby="a11y-baseline-limit-help">
							<p class="description" id="a11y-baseline-limit-help">
								<?php
								/* translators: %d: maximum number of pages. */
								echo esc_html( sprintf( __( 'Including the home page. Up to %d.', 'a11y-baseline' ), self::MAX_LIMIT ) );
								?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Options', 'a11y-baseline' ); ?></th>
						<td>
							<label><input type="checkbox" name="skip_heading_order" value="1"> <?php esc_html_e( 'Skip the heading order check (a best practice, not a WCAG requirement)', 'a11y-baseline' ); ?></label>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Run scan', 'a11y-baseline' ), 'primary', 'submit', false ); ?>
			</form>

			<?php
			if ( null !== $scan ) {
				$this->renderResult( $scan, null !== $baseline );
			}
			$this->renderBaseline( null !== $baseline );
			?>
		</div>
		<?php
	}

	private function renderNotice( string $done ): void {
		$messages = array(
			'scanned'  => __( 'Scan finished.', 'a11y-baseline' ),
			'accepted' => __( 'Baseline saved. These issues will not be reported as new again.', 'a11y-baseline' ),
			'reset'    => __( 'Baseline and scan results deleted.', 'a11y-baseline' ),
			'nothing'  => __( 'There is nothing to save yet. Run a scan first.', 'a11y-baseline' ),
		);
		if ( ! isset( $messages[ $done ] ) ) {
			return;
		}
		$type = 'nothing' === $done ? 'warning' : 'success';
		printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $type ), esc_html( $messages[ $done ] ) );
	}

	private function renderResult( LastScan $scan, bool $has_baseline ): void {
		?>
		<h2><?php esc_html_e( 'Last scan', 'a11y-baseline' ); ?></h2>
		<p>
			<?php
			echo esc_html(
				sprintf(
					/* translators: 1: number of new issues, 2: number of known issues, 3: number of pages, 4: date and time. */
					__( '%1$d new issue(s), %2$d known, %3$d page(s) scanned on %4$s.', 'a11y-baseline' ),
					$scan->newCount(),
					$scan->knownCount(),
					$scan->scanned,
					wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $scan->time )
				)
			);
			?>
		</p>

		<?php if ( array() !== $scan->errors ) : ?>
			<div class="notice notice-warning inline">
				<p><?php esc_html_e( 'Some pages could not be scanned:', 'a11y-baseline' ); ?></p>
				<ul>
					<?php foreach ( $scan->errors as $url => $reason ) : ?>
						<li><code><?php echo esc_html( $url ); ?></code>: <?php echo esc_html( $reason ); ?></li>
					<?php endforeach; ?>
				</ul>
				<?php if ( 0 === $scan->scanned ) : ?>
					<p><?php esc_html_e( 'Your server could not load its own pages. Some hosts block these requests; ask your host, or run the scan with WP-CLI.', 'a11y-baseline' ); ?></p>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<?php if ( array() === $scan->newIssues ) : ?>
			<?php if ( $scan->scanned > 0 ) : ?>
				<p><strong><?php echo esc_html( $has_baseline ? __( 'No new issues since the baseline.', 'a11y-baseline' ) : __( 'No issues found.', 'a11y-baseline' ) ); ?></strong></p>
			<?php endif; ?>
		<?php else : ?>
			<table class="widefat striped">
				<caption class="screen-reader-text"><?php esc_html_e( 'New accessibility issues', 'a11y-baseline' ); ?></caption>
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Check', 'a11y-baseline' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Page', 'a11y-baseline' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Element', 'a11y-baseline' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Problem', 'a11y-baseline' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $scan->newIssues as $row ) : ?>
						<tr>
							<td><code><?php echo esc_html( $row['rule'] ); ?></code></td>
							<td><a href="<?php echo esc_url( self::pageLink( $row ) ); ?>"><?php echo esc_html( $row['path'] ); ?></a></td>
							<td><code><?php echo esc_html( $row['snippet'] ); ?></code></td>
							<td><?php echo esc_html( $row['message'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="a11y_baseline_accept">
				<?php wp_nonce_field( 'a11y_baseline_accept' ); ?>
				<p>
					<?php submit_button( __( 'Save these issues as the baseline', 'a11y-baseline' ), 'secondary', 'submit', false ); ?>
				</p>
				<p class="description"><?php esc_html_e( 'Use this when you know about these issues and want the next scans to show only new ones. Issues saved earlier for pages this scan did not check are kept.', 'a11y-baseline' ); ?></p>
			</form>
		<?php endif; ?>
		<?php
	}

	private function renderBaseline( bool $has_baseline ): void {
		?>
		<h2><?php esc_html_e( 'Baseline', 'a11y-baseline' ); ?></h2>
		<?php if ( ! $has_baseline ) : ?>
			<p><?php esc_html_e( 'No baseline saved. Every issue a scan finds is shown as new.', 'a11y-baseline' ); ?></p>
			<?php return; ?>
		<?php endif; ?>
		<p>
			<?php
			echo wp_kses(
				__( 'A baseline is saved. Download it to use the same baseline in CI with <code>wp a11y scan --baseline=a11y-baseline.json</code>.', 'a11y-baseline' ),
				array( 'code' => array() )
			);
			?>
		</p>
		<p>
			<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=a11y_baseline_download' ), 'a11y_baseline_download' ) ); ?>"><?php esc_html_e( 'Download baseline JSON', 'a11y-baseline' ); ?></a>
		</p>
		<form class="a11y-baseline-reset" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="a11y_baseline_reset">
			<?php wp_nonce_field( 'a11y_baseline_reset' ); ?>
			<?php submit_button( __( 'Delete baseline and results', 'a11y-baseline' ), 'delete', 'submit', false ); ?>
		</form>
		<?php
	}
}

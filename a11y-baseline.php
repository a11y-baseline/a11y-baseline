<?php
/**
 * Plugin Name:       A11y Baseline
 * Plugin URI:        https://github.com/a11y-baseline/a11y-baseline
 * Description:       Accessibility checks in wp-admin (Tools > Accessibility Scan), WP-CLI and CI. Record existing issues in a baseline and see only new ones.
 * Version:           0.3.1
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            edevsh
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       a11y-baseline
 *
 * @package A11yBaseline
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'A11Y_BASELINE_VERSION', '0.3.1' );
define( 'A11Y_BASELINE_FILE', __FILE__ );

spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'A11yBaseline\\';
		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}
		$file = __DIR__ . '/src/' . str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) ) . '.php';
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

if ( is_admin() ) {
	( new A11yBaseline\Admin\ScanPage() )->register();
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command( 'a11y scan', A11yBaseline\Cli\ScanCommand::class );
}

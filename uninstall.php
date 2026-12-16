<?php
/**
 * Removes the options saved by the admin screen.
 *
 * @package A11yBaseline
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'a11y_baseline_baseline' );
delete_option( 'a11y_baseline_baseline_paths' );
delete_option( 'a11y_baseline_last_scan' );
delete_option( 'a11y_baseline_limit' );

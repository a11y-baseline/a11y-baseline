<?php
// The plugin files stop when ABSPATH is not defined, so define it for the unit tests that run without WordPress.
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', dirname( __DIR__ ) . '/' );
}
require dirname( __DIR__ ) . '/vendor/autoload.php';

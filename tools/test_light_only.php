<?php
/**
 * Checks that the theme is light only (owner decision, 6 November 2026; 0.10.47): no stylesheet, PHP file, script
 * or static error page carries a dark colour scheme. Run: php tools/test_light_only.php
 *
 * @package tbe-child
 */

// Run from the command line only: on a web server this file does nothing.
if ( 'cli' !== PHP_SAPI ) {
	exit;
}

$tbe_root  = dirname( __DIR__ );
$tbe_fails = 0;
$tbe_files = array_merge(
	glob( $tbe_root . '/assets/css/*.css' ),
	glob( $tbe_root . '/assets/js/*.js' ),
	glob( $tbe_root . '/inc/*.php' ),
	glob( $tbe_root . '/errors/*.html' ),
	glob( $tbe_root . '/parts/*.html' ),
	glob( $tbe_root . '/templates/*.html' ),
	array( $tbe_root . '/functions.php', $tbe_root . '/theme.json' )
);
$tbe_rules = array(
	'a prefers-color-scheme: dark query' => '/prefers-color-scheme\s*:\s*dark/i',
	'color-scheme naming dark'           => '/color-scheme\s*:[^;}"\']*\bdark\b/i',
	'a dark-mode class or attribute'     => '/(?:is-dark|dark-mode|data-theme\s*=\s*["\']dark)/i',
);

foreach ( $tbe_files as $tbe_file ) {
	$tbe_text = (string) file_get_contents( $tbe_file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	foreach ( $tbe_rules as $tbe_what => $tbe_re ) {
		if ( preg_match( $tbe_re, $tbe_text ) ) {
			echo 'FAIL ' . substr( $tbe_file, strlen( $tbe_root ) + 1 ) . ' has ' . $tbe_what . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
			++$tbe_fails;
		}
	}
}
echo 'ok   ' . count( $tbe_files ) . " files checked for dark rules\n"; // phpcs:ignore WordPress.Security.EscapeOutput

if ( $tbe_fails ) {
	echo $tbe_fails . " failed\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	exit( 1 );
}
echo "all passed\n";

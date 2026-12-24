<?php
/**
 * Checks the security headers of inc/hardening.php (0.10.38). Run: php tools/test_security_headers.php
 *
 * @package tbe-child
 */

// Run from the command line only: on a web server this file does nothing.
if ( 'cli' !== PHP_SAPI ) {
	exit;
}

define( 'ABSPATH', __DIR__ . '/' );
define( 'TBE_DIR', dirname( __DIR__ ) );
$GLOBALS['tbe_ssl'] = false;
function add_filter() {}
function add_action() {}
function apply_filters( $tag, $value ) {
	return $value; }
function is_ssl() {
	return $GLOBALS['tbe_ssl']; }
foreach ( array( 'get_option', 'is_admin', 'wp_doing_ajax', 'home_url', 'is_user_logged_in' ) as $stub ) {
	if ( ! function_exists( $stub ) ) {
		eval( "function {$stub}() { return ''; }" ); // phpcs:ignore Squiz.PHP.Eval -- test stubs only.
	}
}
require TBE_DIR . '/inc/hardening.php';

$fail = 0;
function check( bool $ok, string $what ): void {
	global $fail;
	if ( ! $ok ) {
		++$fail;
		echo "FAIL: $what\n";
	}
}

$h = tbe_security_headers();
check( 'nosniff' === ( $h['X-Content-Type-Options'] ?? '' ), 'nosniff' );
check( 'SAMEORIGIN' === ( $h['X-Frame-Options'] ?? '' ), 'frame options' );
check( isset( $h['Referrer-Policy'] ), 'referrer policy' );
check( isset( $h['Permissions-Policy'] ), 'permissions policy' );
check( isset( $h['Content-Security-Policy-Report-Only'] ) && ! isset( $h['Content-Security-Policy'] ), 'CSP is report-only' );
check( str_contains( $h['Content-Security-Policy-Report-Only'] ?? '', "frame-ancestors 'self'" ), 'CSP frame-ancestors' );
check( ! isset( $h['Strict-Transport-Security'] ), 'no HSTS over http' );
$GLOBALS['tbe_ssl'] = true;
check( isset( tbe_security_headers()['Strict-Transport-Security'] ), 'HSTS over https' );

echo $fail ? "$fail failed\n" : "all passed\n";
exit( $fail ? 1 : 0 );

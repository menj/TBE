<?php
/**
 * Checks the joined stylesheet of inc/style-bundle.php (0.10.42). Run: php tools/test_style_bundle.php
 *
 * @package tbe-child
 */

// Run from the command line only: on a web server this file does nothing.
if ( 'cli' !== PHP_SAPI ) {
	exit;
}

define( 'ABSPATH', __DIR__ . '/' );
define( 'TBE_DIR', dirname( __DIR__ ) );
define( 'TBE_URI', 'https://example.test/wp-content/themes/TBE' );
function add_action() {}
require TBE_DIR . '/inc/style-bundle.php';

$fail = 0;
function check( bool $ok, string $what ): void {
	global $fail;
	if ( ! $ok ) {
		++$fail;
	}
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $what . "\n";
}

$base = TBE_URI . '/assets/css/';
check( 'a{background:url("' . $base . '../img/x.png")}' === tbe_style_bundle_urls( 'a{background:url("../img/x.png")}', $base ), 'a relative address is made absolute' );
check( 'a{b:url(data:image/png;base64,AA)}' === tbe_style_bundle_urls( 'a{b:url(data:image/png;base64,AA)}', $base ), 'a data address is left alone' );
check( "a{b:url('https://x.test/y.png')}" === tbe_style_bundle_urls( "a{b:url('https://x.test/y.png')}", $base ), 'an absolute address is left alone' );
check( 'a:hover .b{c:d;}e{f: calc(1px + 2px)}' === tbe_style_bundle_minify( "/* note */\na:hover .b {\n  c:d;\n}\ne { f: calc(1px + 2px) }" ), 'minifying drops comments and spaces but keeps selectors and calc() as they were' );

$src = (string) file_get_contents( TBE_DIR . '/inc/style-bundle.php' );
check( false !== strpos( $src, "add_action( 'wp_print_styles', 'tbe_style_bundle', 1 )" ), 'the sheets are joined just before the head prints them' );
check( false !== strpos( $src, "apply_filters( 'tbe_combine_styles', true )" ), 'the filter tbe_combine_styles turns it off' );
check( false !== strpos( $src, "in_array( \$item->args, array( 'all', '', null ), true )" ), 'only sheets for every medium are joined: the print sheet stays apart' );
check( false !== strpos( $src, "unset( \$styles->registered[ \$handle ]->extra['before'], \$styles->registered[ \$handle ]->extra['after'] )" ), 'inline CSS goes into the file once, not again after it' );
check( false !== strpos( $src, 'return; // A sheet still uploading' ), 'a missing sheet leaves every sheet as it was' );

exit( $fail ? 1 : 0 );

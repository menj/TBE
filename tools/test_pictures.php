<?php
/**
 * Checks the pictures on pages: inc/pictures.php and data/pictures.json (0.10.67). Run: php tools/test_pictures.php
 *
 * @package tbe-child
 */

// Run from the command line only: on a web server this file does nothing.
if ( 'cli' !== PHP_SAPI ) {
	exit;
}

define( 'ABSPATH', __DIR__ . '/' );
define( 'TBE_DIR', dirname( __DIR__ ) );
define( 'TBE_URI', 'https://example.test/theme' );
function esc_html( $s ) {
	return htmlspecialchars( (string) $s, ENT_QUOTES );
}
function esc_attr( $s ) {
	return esc_html( $s );
}
function esc_url( $s ) {
	return (string) $s;
}
function esc_html__( $s ) {
	return $s;
}
function wp_strip_all_tags( $s ) {
	return trim( strip_tags( (string) $s ) );
}
require TBE_DIR . '/inc/pictures.php';

$failed = 0;
$check  = static function ( string $what, bool $ok ) use ( &$failed ) {
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $what . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Command-line output.
	$failed += $ok ? 0 : 1;
};

$listed = (array) json_decode( (string) file_get_contents( TBE_DIR . '/data/pictures.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local file.
$views  = '';
foreach ( (array) glob( TBE_DIR . '/inc/*.php' ) as $file ) {
	$views .= file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local file.
}
$check( 'every picture in the list has its file and its licence', array_keys( $listed ) === array_keys( tbe_pictures() ) );
foreach ( $listed as $id => $p ) {
	$size = @getimagesize( TBE_DIR . '/' . ( $p['src'] ?? '' ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- A missing file fails the check.
	$check( $id . ': has its size, and is at most 1200 pixels and 500 KB', $size && array( $size[0], $size[1] ) === array( $p['width'], $p['height'] ) && max( $size[0], $size[1] ) <= 1200 && filesize( TBE_DIR . '/' . $p['src'] ) < 500000 );
	$check( $id . ': its licence allows its use', (bool) preg_match( '/^(Public domain|CC0|CC BY(-SA)? \d)/', $p['license'] ?? '' ) );
	$check( $id . ': has a caption, alt text and its page at Commons', '' !== $p['caption'] && '' !== $p['alt'] && $p['caption'] !== $p['alt'] && str_starts_with( $p['page'] ?? '', 'https://commons.wikimedia.org/' ) );
	$check( $id . ': a page shows it', str_contains( $views, "tbe_picture( '" . $id . "' )" ) );
	$html = tbe_picture( $id );
	$check( $id . ': prints its caption and its credit', str_contains( $html, esc_html( $p['caption'] ) ) && str_contains( $html, 'from <a href="' . ( $p['page'] ?? '?' ) . '"' ) );
}
$check( 'a picture that is not there prints nothing', '' === tbe_picture( 'nothing' ) );

echo $failed ? "\n$failed failed\n" : "\nAll picture checks pass\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Command-line output.
exit( $failed ? 1 : 0 );

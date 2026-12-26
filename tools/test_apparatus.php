<?php
/**
 * Self-test for the type and the apparatus (0.10.84). Run: php tools/test_apparatus.php
 *
 * The text face is in the theme with every weight the stylesheets ask for; a note's way back quotes the
 * words before its number; a run of verses with commentary opens and closes one pair of half brackets;
 * and the apparatus stylesheet and script are loaded.
 *
 * @package tbe-child
 */

// Run from the command line only: on a web server this file does nothing.
if ( 'cli' !== PHP_SAPI ) {
	exit;
}

define( 'ABSPATH', __DIR__ . '/' );

function add_action( $hook, $cb, $p = 10, $a = 1 ) {}
function add_filter( $hook, $cb, $p = 10, $a = 1 ) {}
function wp_strip_all_tags( $text ) {
	return strip_tags( $text ); }

$root = dirname( __DIR__ );
require $root . '/inc/inline-notes.php';

$failed = 0;
function check( bool $ok, string $what ): void {
	global $failed;
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $what . "\n";
	$failed += $ok ? 0 : 1;
}

foreach ( array( 'Regular', 'Italic', 'SemiBold', 'SemiBoldItalic' ) as $face ) {
	$file = $root . '/assets/fonts/EBGaramond-' . $face . '.woff2';
	check( is_file( $file ) && 'wOF2' === file_get_contents( $file, false, null, 0, 4 ), 'EB Garamond ' . $face . ' is in the theme as WOFF2' );
}
check( is_file( $root . '/assets/fonts/LICENSE-EB-GARAMOND.txt' ), 'its licence is beside it' );

$quote = fn( string $before ): string => tbe_notes_quote( $before, '((', '))' );
check( 'was long past' === $quote( '<p>the burial was <em>long</em> past,' ), 'the way back quotes the last three words, without tags or punctuation' );
check( 'the next one' === $quote( '<p>First paragraph.</p><p>Then ((an earlier note)) the next one' ), 'it keeps to its own paragraph and leaves earlier notes out' );
check( '' === $quote( '<p>' ), 'a note that opens a paragraph quotes nothing' );

$reader = (string) file_get_contents( $root . '/inc/reader.php' );
check( str_contains( $reader, "! isset( \$covered[ \$n - 1 ] ) ? ' tbe-note-open'" ) && str_contains( $reader, "! isset( \$covered[ \$n + 1 ] ) ? ' tbe-note-close'" ), 'a run of verses with commentary is marked where it opens and closes' );
$enqueue = (string) file_get_contents( $root . '/inc/enqueue.php' );
check( str_contains( $enqueue, 'assets/css/apparatus.css' ) && str_contains( $enqueue, 'assets/js/apparatus.js' ), 'the apparatus stylesheet and script are loaded' );

echo $failed ? "$failed failed\n" : "all passed\n";
exit( $failed ? 1 : 0 );

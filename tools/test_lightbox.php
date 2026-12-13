<?php
/**
 * Checks the lightbox of inc/lightbox.php (0.10.46). Run: php tools/test_lightbox.php
 *
 * @package tbe-child
 */

// Run from the command line only: on a web server this file does nothing.
if ( 'cli' !== PHP_SAPI ) {
	exit;
}

define( 'ABSPATH', __DIR__ . '/' );
define( 'TBE_DIR', dirname( __DIR__ ) );
function add_filter() {}
function add_action() {}
function apply_filters( $tag, $value ) {
	return $value;
}
function esc_attr( $s ) {
	return htmlspecialchars( (string) $s, ENT_QUOTES );
}
function esc_url( $s ) {
	return (string) $s;
}
function wp_strip_all_tags( $s ) {
	return trim( strip_tags( (string) $s ) );
}
function wp_get_attachment_image_url( $id ) {
	return 'https://example.test/wp-content/uploads/photo-' . $id . '.jpg';
}
function __( $s ) {
	return $s;
}
function is_admin() {
	return false;
}
function is_feed() {
	return false;
}
function in_the_loop() {
	return true;
}
function is_main_query() {
	return true;
}
function get_the_ID() {
	return 7;
}
require TBE_DIR . '/inc/lightbox.php';

$fail = 0;
function check( bool $ok, string $what ): void {
	global $fail;
	if ( ! $ok ) {
		++$fail;
	}
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $what . "\n";
}

check( ! tbe_lightbox_used(), 'nothing loads on a page without pictures' );
$out = tbe_lightbox_content( '<figure class="wp-block-image"><img class="wp-image-12" src="https://example.test/wp-content/uploads/photo-12-300x200.jpg" alt="A scroll"><figcaption>The Isaiah scroll</figcaption></figure>' );
check( false !== strpos( $out, '<a href="https://example.test/wp-content/uploads/photo-12.jpg" data-lightbox="post-7" data-title="The Isaiah scroll"><img' ), 'an image with no link opens its full size, captioned by its figure caption' );
check( tbe_lightbox_used(), 'and the page then loads the lightbox' );
$out = tbe_lightbox_content( '<p><a href="/x/big.png"><img src="/x/small.png" alt="Codex page"></a></p>' );
check( false !== strpos( $out, '<a href="/x/big.png" data-lightbox="post-7" data-title="Codex page">' ), 'a link to an image file opens in the lightbox, captioned by the alt text' );
$out = tbe_lightbox_content( '<a href="https://example.test/about/"><img src="/x/small.png" alt=""></a>' );
check( false === strpos( $out, 'data-lightbox' ), 'an image linked to a page keeps its link' );
$in = '<a href="/x/big.png" data-lightbox="mine"><img src="/x/small.png" alt=""></a>';
check( $in === tbe_lightbox_content( $in ), 'a link that already has data-lightbox is left alone' );
check( false !== strpos( tbe_lightbox_attrs( 'set', 'A "quoted" title' ), 'data-title="A &quot;quoted&quot; title"' ), 'captions are escaped' );
$opts = tbe_lightbox_options();
check( true === $opts['sanitizeTitle'] && true === $opts['wrapAround'], 'captions are plain text and the set wraps around' );

$src = (string) file_get_contents( TBE_DIR . '/inc/manuscripts.php' ) . (string) file_get_contents( TBE_DIR . '/inc/which-bible.php' );
check( 3 === substr_count( $src, 'tbe_lightbox_attrs(' ), 'the manuscript gallery, the page scans and the Which Bible? graphic open in the lightbox' );
check( false !== strpos( $src, 'Open the book at this page (PDF)' ), 'a page scan keeps its link to the book' );
foreach ( array( 'css/lightbox.min.css', 'js/lightbox.min.js', 'images/close.png', 'images/next.png', 'images/prev.png', 'images/loading.gif', 'LICENSE.txt' ) as $f ) {
	check( is_readable( TBE_DIR . '/assets/vendor/lightbox2/' . $f ), 'Lightbox2 file ' . $f );
}
exit( $fail ? 1 : 0 );

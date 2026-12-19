<?php
/**
 * Checks the text setting, inline notes, link previews and the private login address (0.10.52).
 * Run: php tools/test_built_in_tools.php
 *
 * @package tbe-child
 */

// Run from the command line only: on a web server this file does nothing.
if ( 'cli' !== PHP_SAPI ) {
	exit;
}

define( 'ABSPATH', __DIR__ . '/' );
define( 'TBE_DIR', dirname( __DIR__ ) );
define( 'OBJECT', 'OBJECT' );
$GLOBALS['opts'] = array();
$GLOBALS['set']  = array( 'login_slug' => '' );
function add_filter() {}
function add_action() {}
function apply_filters( $tag, $value ) {
	return $value;
}
function esc_attr( $s ) {
	return htmlspecialchars( (string) $s, ENT_QUOTES );
}
function esc_html( $s ) {
	return htmlspecialchars( (string) $s, ENT_QUOTES );
}
function esc_url( $s ) {
	return (string) $s;
}
function esc_attr__( $s ) {
	return $s;
}
function __( $s ) {
	return $s;
}
function wp_strip_all_tags( $s ) {
	return trim( strip_tags( (string) $s ) );
}
function wp_html_excerpt( $s, $n, $more = '' ) {
	return mb_strlen( $s ) > $n ? mb_substr( $s, 0, $n ) . $more : $s;
}
function wp_kses_post( $s ) {
	return (string) $s;
}
function get_permalink() {
	return 'https://example.test/entry/';
}
function get_option( $k, $d = false ) {
	return $GLOBALS['opts'][ $k ] ?? $d;
}
function tbe_setting( $k ) {
	return $GLOBALS['set'][ $k ] ?? null;
}
function sanitize_title( $s ) {
	return strtolower( trim( (string) preg_replace( '/[^a-z0-9]+/i', '-', (string) $s ), '-' ) );
}
function get_page_by_path( $slug ) {
	return 'about' === $slug ? (object) array() : null;
}
function is_multisite() {
	return false;
}
function wp_doing_cron() {
	return false;
}
function wp_doing_ajax() {
	return false;
}
// phpcs:ignore Generic.Files.OneObjectStructurePerFile.MultipleFound -- A stand-in for the WordPress class.
class WP {
	public $public_query_vars  = array( 'p', 'page_id', 'name', 's' );
	public $private_query_vars = array( 'post_type' );
}

require TBE_DIR . '/inc/text-setting.php';
require TBE_DIR . '/inc/inline-notes.php';
require TBE_DIR . '/inc/link-previews.php';
require TBE_DIR . '/inc/login-address.php';

$failed = 0;
function check( bool $ok, string $what ): void {
	global $failed;
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $what . "\n";
	$failed += $ok ? 0 : 1;
}

// Text setting.
check( '.a, :is(.b, .c), [data-x="1,2"]' === tbe_text_clean_selectors( ".a, :is(.b, .c),\n [data-x=\"1,2\"] { color:red; }" ), 'selectors keep their inner commas and lose braces and semicolons' );
check( "<p>God\u{202F}—\u{202F}and man</p>" === tbe_text_dashes( '<p>God — and man</p>' ), 'thin no-break spaces around a dash' );
check( '<a title="a — b">x</a>' === tbe_text_dashes( '<a title="a — b">x</a>' ), 'attributes are left alone' );
check( '<p>And so it was in the end of&nbsp;it.</p>' === tbe_text_widows( '<p>And so it was in the end of it.</p>' ), 'a short last word keeps to the line before' );
check( '<p>Nothing changes for longer words.</p>' === tbe_text_widows( '<p>Nothing changes for longer words.</p>' ), 'a long last word is left' );
$css = (string) file_get_contents( TBE_DIR . '/assets/css/text-setting.css' );
check( str_contains( $css, '.is-style-scripture' ) && str_contains( $css, ':lang(grc)' ) && str_contains( $css, ':lang(he)' ), 'scripture and the original languages are never justified' );

// Inline notes.
$opts           = array(
	'style'   => 'decimal',
	'combine' => true,
	'tips'    => true,
	'full'    => false,
);
list( $t, $l ) = tbe_notes_build( '<p>One ((First note.)) two ((Second.)) three ((First note.)) four ((ref:2))</p>', 7, $opts );
check( 4 === substr_count( $t, 'class="tbe-noteref"' ) && ! str_contains( $t, '((' ), 'every marker becomes a number' );
check( 2 === substr_count( $l, '<li ' ), 'identical notes and ref: share one number' );
check( str_contains( $t, 'href="#tbe-note-7-1"' ) && str_contains( $l, 'id="tbe-note-7-1"' ) && str_contains( $l, '#tbe-noteref-7-3' ), 'numbers and notes link both ways' );
check( str_contains( $t, 'data-tbe-note="First note."' ), 'the hover note carries the text' );
list( $t2 ) = tbe_notes_build( '<p>Code <script>var a="((x))";</script> stays</p>', 7, $opts );
check( str_contains( $t2, 'var a="((x))"' ), 'scripts are never read' );
list( , $l3 ) = tbe_notes_build( '<!--startnum=5--><p>A ((n))</p>', 7, $opts );
check( str_contains( $l3, 'start="5"' ) && str_contains( $l3, 'tbe-note-7-5' ), 'startnum sets the first number' );
check( 'iv' === tbe_notes_label( 4, 'lower-roman', 9 ) && 'AB' === tbe_notes_label( 28, 'upper-alpha', 30 ) && '††' === tbe_notes_label( 8, 'symbol', 9 ) && '03' === tbe_notes_label( 3, 'decimal-leading-zero', 9 ), 'numbering styles' );
check( array( '((', '))' ) === tbe_notes_markers(), 'double brackets by default' );

// Link previews.
check( tbe_previews_found( '<a href="https://en.wikipedia.org/wiki/Codex_Sinaiticus">x</a>' ) && tbe_previews_found( '<a href="https://de.m.wikipedia.org/wiki/X">x</a>' ), 'Wikipedia links are found' );
check( tbe_previews_found( '<span data-wp-title="Septuagint">LXX</span>' ), 'a word marked for a preview is found' );
check( ! tbe_previews_found( '<a href="https://example.org/wiki/X">x</a>' ), 'other wikis are not' );
$js = (string) file_get_contents( TBE_DIR . '/assets/vendor/link-preview/preview.min.js' );
check( ! str_contains( $js, 'prefers-color-scheme: dark' ) && file_exists( TBE_DIR . '/assets/vendor/link-preview/LICENSE.txt' ), 'light only, licence kept' );

// Login address.
check( 'enter-here' === tbe_login_slug_clean( ' /Enter Here/ ' ), 'a typed address is cleaned' );
check( '' === tbe_login_slug_clean( 'wp-admin' ) && '' === tbe_login_slug_clean( 'login' ) && '' === tbe_login_slug_clean( 'name' ) && '' === tbe_login_slug_clean( 'abc' ), 'reserved, query and too-short words are refused' );
check( '' === tbe_login_slug_clean( 'about' ), 'a word a page already uses is refused' );
check( '' === tbe_login_slug(), 'empty does nothing' );
$GLOBALS['set']['login_slug'] = 'enter-here';
check( 'enter-here' === tbe_login_slug(), 'a saved address is used' );

// Names: no product names in the new files.
foreach ( array( 'inc/text-setting.php', 'inc/inline-notes.php', 'inc/link-previews.php', 'inc/login-address.php', 'assets/css/text-setting.css', 'assets/css/inline-notes.css' ) as $file ) {
	$src = (string) file_get_contents( TBE_DIR . '/' . $file );
	check( ! preg_match( '/Auto Justify|Footnotes Made Easy|WPS Hide|Wikipedia Preview|wikipediapreview_|ajc_|fme_|whl_redirect/i', $src ), $file . ' carries no product names' );
}

echo $failed ? "$failed failed\n" : "all passed\n";
exit( $failed ? 1 : 0 );

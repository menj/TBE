<?php
/**
 * Self-test for the reader's notebook (0.12.0: inc/notebook.php, assets/js/notebook.js).
 * Run: php tools/test_notebook.php
 *
 * The notebook is kept in the reader's browser, so most of its promises are about the script: it must send nothing,
 * print no text as HTML and keep only addresses on this site. The test holds the script to that, checks that its words
 * and those of inc/notebook.php agree, what the Save button takes as the name of a page, that the pages render, that
 * the setting switches everything off, and the wiring. Exit code 0 on success.
 *
 * @package tbe-child
 */

// Run from the command line only: on a web server this file does nothing.
if ( 'cli' !== PHP_SAPI ) {
	exit;
}

define( 'ABSPATH', __DIR__ . '/' );
define( 'TBE_DIR', dirname( __DIR__ ) );
function __( $s ) {
	return $s; }
function esc_html__( $s ) {
	return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_attr__( $s ) {
	return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_url( $s ) {
	return (string) $s; }
function wp_kses_post( $s ) {
	return (string) $s; }
function home_url( $p = '' ) {
	return 'https://thebible.exposed' . $p; }
function admin_url( $p = '' ) {
	return 'https://thebible.exposed/wp-admin/' . $p; }
$editor = false;
function current_user_can() {
	return $GLOBALS['editor']; }
function is_singular() {
	return $GLOBALS['single']; }
function is_front_page() {
	return false; }
function get_the_title() {
	return 'An article'; }
$filters = array();
function add_filter( $hook, $call ) {
	$GLOBALS['filters'][ $hook ] = $call; }
function add_action() {}
$request = null;
$single  = false;
$switch  = 1;
function tbe_request() {
	return $GLOBALS['request']; }
function tbe_setting() {
	return $GLOBALS['switch']; }
class TBE_Bible {
	public static function label( string $slug, int $chapter ): string {
		return ucfirst( $slug ) . ' ' . $chapter;
	}
}
require TBE_DIR . '/inc/notebook.php';

$failures = 0;
function check( bool $ok, string $what ): void {
	global $failures;
	if ( ! $ok ) {
		++$failures;
		echo "FAIL  $what\n";
	}
}
$read = static fn( string $f ): string => (string) file_get_contents( TBE_DIR . '/' . $f );
$js   = $read( 'assets/js/notebook.js' );

// The promises.
check( ! preg_match( '/\bfetch\s*\(|XMLHttpRequest|sendBeacon|WebSocket|EventSource|document\.cookie|\bimport\s*\(/', $js ), 'the script sends nothing and sets no cookie' );
check( ! preg_match( '/innerHTML|outerHTML|insertAdjacentHTML|document\.write|\beval\b|new Function/', $js ), 'the script prints no text as HTML' );
check( 1 === substr_count( $js, 'localStorage.setItem' ) && str_contains( $js, "KEY = 'tbe-notebook'" ), 'it keeps one thing in the browser' );
check( str_contains( $js, 'url.origin !== window.location.origin' ) && 2 === substr_count( $js, 'cleanPath( ' ) - 1, 'every address goes through cleanPath()' );
check( str_contains( $js, 'data.items.length > LIMIT.items' ), 'a change that does not fit is refused, not cut' );
check( str_contains( $js, 'size > LIMIT.bytes' ), 'a link cannot unpack into something huge' );

// The words.
$words = tbe_notebook_strings();
preg_match_all( '/\bt\.([a-zA-Z]+)\b/', $js, $used );
check( array() === array_diff( array_unique( $used[1] ), array_keys( $words ) ), 'every word the script asks for exists: ' . implode( ' ', array_diff( array_unique( $used[1] ), array_keys( $words ) ) ) );
check( array() === array_diff( array_keys( $words ), $used[1] ), 'no word is left over: ' . implode( ' ', array_diff( array_keys( $words ), $used[1] ) ) );
$all = implode( ' ', $words ) . tbe_view_notebook() . tbe_view_notebook_shared();
check( ! str_contains( $all, '—' ) && ! preg_match( "/\\b\w+n['’]t\\b/u", $all ), 'the prose rules' );

// What the Save button saves.
check( null === tbe_notebook_here(), 'nothing on an archive' );
$single = true;
check( 'An article' === tbe_notebook_here(), 'an article by its title' );
$john = array(
	'book'    => array(
		'slug' => 'john',
		'name' => 'John',
	),
	'chapter' => 3,
);
foreach ( array(
	'chapter'         => 'John 3',
	'interlinear'     => 'John 3, interlinear',
	'lxx-chapter'     => 'John 3, Septuagint',
	'hub-topic'       => '',
	'notebook'        => null,
	'notebook-shared' => null,
	'search'          => null,
	'missing'         => null,
) as $view => $name ) {
	$request = $john + array( 'view' => $view );
	check( tbe_notebook_here() === $name, "$view is saved as " . var_export( $name, true ) );
}

// The pages.
check( str_contains( tbe_view_notebook(), 'data-tbe-notebook' ) && str_contains( tbe_view_notebook(), '<noscript>' ) && ! str_contains( tbe_view_notebook(), 'wp-admin' ), 'the notebook page' );
$editor = true;
check( str_contains( tbe_view_notebook(), 'post_type=tbe_annotation' ), 'an editor is told where the other notes are' );
check( str_contains( tbe_view_notebook_shared(), 'has not checked them' ) && str_contains( tbe_view_notebook_shared(), 'data-tbe-shared-title' ), 'a shared list says who made it' );

// The setting.
$footer = str_replace( 'href="/', 'href="https://thebible.exposed/', $read( 'parts/footer.html' ) ); // As inc/site-links.php leaves it.
$drop   = $filters['render_block_core/html'];
check( str_contains( $drop( $footer ), '/notebook/"' ), 'the footer leads to the notebook' );
$switch = 0;
check( ! tbe_notebook_on() && ! str_contains( $drop( $footer ), '/notebook/' ) && substr_count( $drop( $footer ), '<li>' ) === substr_count( $footer, '<li>' ) - 1, 'and does not when it is off' );

// The wiring.
foreach ( array(
	'functions.php'          => "'plans', 'notebook'",
	'inc/routes.php'         => "array( 'notebook', 'notebook-shared' ), true ) && tbe_notebook_on()",
	'inc/reader.php'         => "case 'notebook-shared':",
	'inc/seo.php'            => "'graph-node', 'notebook', 'notebook-shared' ), true )",
	'inc/schema.php'         => "array( 'notebook', 'notebook-shared' )",
	'inc/settings.php'       => "\$flag( 'notebook' )",
	'inc/site-map.php'       => 'if ( tbe_notebook_on() )',
	'inc/site-links.php'     => "'notebook'",
	'data/site/content.json' => '{home}/notebook/',
) as $file => $needle ) {
	check( str_contains( $read( $file ), $needle ), "$file is wired" );
}
check( ! str_contains( $read( 'inc/sitemaps.php' ), 'notebook' ) && 1 === substr_count( $read( 'inc/site-map.php' ), 'tbe_notebook_url()' ), 'the notebook is not in the XML site map' );

echo $failures ? "$failures failure(s)\n" : "ok: the reader's notebook\n";
exit( $failures ? 1 : 0 );

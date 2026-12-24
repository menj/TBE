<?php
/**
 * Self-test for the Septuagint (inc/septuagint.php, data/lxx/). Run:
 * php tools/test_lxx.php
 *
 * WordPress is stubbed. The test checks that the 52 books of Brenton's Septuagint are read in the Greek order with
 * the Greek and English of each verse; that well-known verses carry their Greek (Isaiah 7:14 παρθένος, Greek Psalm
 * 22 "The Lord tends me as a shepherd"); that 1 Kingdoms 17 marks the Alexandrinus verses as having no Greek; that
 * each ESV chapter of the Old Testament finds its Greek chapter, renumbered for the Psalms, Jeremiah, Joel,
 * Malachi, Ezra and Nehemiah, and that a New Testament chapter finds none; that the index, book and chapter pages
 * render with the language switch and the credit; and that the routes, reader, Sources page, structured data and
 * theme file list name the module. Exit code 0 on success.
 *
 * @package tbe-child
 */

// Run from the command line only: on a web server this file does nothing.
if ( 'cli' !== PHP_SAPI ) {
	exit;
}

define( 'ABSPATH', __DIR__ . '/' );
define( 'TBE_URI', 'https://example.test/theme' );
function wp_strip_all_tags( $s ) {
	return trim( strip_tags( (string) $s ) );
}
define( 'TBE_DIR', dirname( __DIR__ ) );
function __( $s ) {
	return $s; }
function esc_html__( $s ) {
	return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_attr__( $s ) {
	return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_html( $s ) {
	return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_attr( $s ) {
	return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_url( $s ) {
	return (string) $s; }
function wp_kses_post( $s ) {
	return (string) $s; }
function _n( $one, $many, $n ) {
	return 1 === (int) $n ? $one : $many; }
function home_url( $p = '' ) {
	return 'https://thebible.exposed' . $p; }
function tbe_setting( $key ) {
	return 'verse_numbers' === $key ? true : 'verse'; }
final class TBE_Bible { // phpcs:ignore
	public static function url( ?string $slug = null, ?int $chapter = null ): string {
		return home_url( '/bible/' . ( $slug ? $slug . '/' . ( $chapter ? $chapter . '/' : '' ) : '' ) );
	}
}
require_once dirname( __DIR__ ) . '/inc/pictures.php';
require __DIR__ . '/../inc/canon.php';
require __DIR__ . '/../inc/further.php';
require __DIR__ . '/../inc/reader.php';
require __DIR__ . '/../inc/septuagint.php';

$fail = 0;
function check( $ok, $label ) {
	global $fail;
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $label . "\n";
	$fail += $ok ? 0 : 1;
}
function lxx_verse( string $slug, int $c, int $v ): array {
	foreach ( TBE_Septuagint::verses( TBE_Septuagint::book( $slug ), $c ) as $verse ) {
		if ( $v === (int) $verse['n'] ) {
			return $verse;
		}
	}
	return array();
}

$books = TBE_Septuagint::books();
check( 52 === count( $books ) && 'genesis' === array_key_first( $books ) && 'bel-and-the-dragon' === array_key_last( $books ), 'the 52 books, Genesis to Bel and the Dragon, in the Greek order' );
check( array( 'law', 'history', 'poetry', 'prophets' ) === array_column( TBE_Septuagint::index()['sections'], 'id' ), 'four sections: Law, Histories, Poetic Books, Prophets' );
check( 151 === (int) $books['psalms']['chapters'] && 23 === (int) $books['2-esdras']['chapters'] && 4 === (int) $books['joel']['chapters'] && 3 === (int) $books['malachi']['chapters'], 'Greek chapter counts: Psalms 151, 2 Esdras 23, Joel 4, Malachi 3' );
check( '1 Kingdoms (1 Samuel)' === $books['1-kingdoms']['name'] && in_array( '1 Kings (the Latin Vulgate and the Douay-Rheims)', $books['1-kingdoms']['also_called'], true ), '1 Kingdoms says it is 1 Samuel, and lists its other names' );
check( str_contains( (string) ( lxx_verse( 'isaiah', 7, 14 )['o'] ?? '' ), 'παρθένος' ) && str_contains( lxx_verse( 'isaiah', 7, 14 )['t'], 'virgin' ), 'Isaiah 7:14 in Greek and English' );
check( str_contains( lxx_verse( 'psalms', 22, 1 )['t'], 'The Lord tends me as a shepherd' ) && str_contains( (string) lxx_verse( 'psalms', 22, 1 )['o'], 'Κύριος ποιμαίνει με' ), 'Greek Psalm 22 is the Hebrew 23' );
check( ! isset( lxx_verse( '1-kingdoms', 17, 12 )['o'] ) && isset( lxx_verse( '1-kingdoms', 17, 32 )['o'] ), '1 Kingdoms 17:12 (Alexandrinus) has no Greek, 17:32 has' );
check( ! str_contains( lxx_verse( 'esther', 1, 1 )['t'], '[ ' ), 'Esther: the brackets round the Greek additions are tidy' );

$all_greek = 0;
$verses    = 0;
foreach ( $books as $slug => $meta ) {
	$book = TBE_Septuagint::book( $slug );
	for ( $c = 1; $c <= (int) $meta['chapters']; $c++ ) {
		foreach ( TBE_Septuagint::verses( $book, $c ) as $verse ) {
			++$verses;
			$all_greek += isset( $verse['o'] ) && '' !== $verse['o'] ? 1 : 0;
		}
	}
}
check( $verses > 28000 && $verses - $all_greek === 20, "every verse has its English, and all but the 20 Alexandrinus verses their Greek ($verses verses)" );

check( array( 'psalms', 22 ) === TBE_Septuagint::for_esv( 'psalms', 23 ) && array( 'psalms', 9 ) === TBE_Septuagint::for_esv( 'psalms', 10 ) && array( 'psalms', 150 ) === TBE_Septuagint::for_esv( 'psalms', 150 ), 'ESV Psalm 23 is Greek 22, 10 is 9, 150 is 150' );
check( array( 'jeremiah', 26 ) === TBE_Septuagint::for_esv( 'jeremiah', 46 ) && array( 'jeremiah', 33 ) === TBE_Septuagint::for_esv( 'jeremiah', 26 ) && array( 'jeremiah', 52 ) === TBE_Septuagint::for_esv( 'jeremiah', 52 ), 'Jeremiah: Hebrew 46 is Greek 26, 26 is 33, 52 is 52' );
check( array( 'joel', 4 ) === TBE_Septuagint::for_esv( 'joel', 3 ) && array( 'malachi', 3 ) === TBE_Septuagint::for_esv( 'malachi', 4 ), 'ESV Joel 3 is Greek 4, Malachi 4 is Greek 3' );
check( array( '2-esdras', 1 ) === TBE_Septuagint::for_esv( 'ezra', 1 ) && array( '2-esdras', 23 ) === TBE_Septuagint::for_esv( 'nehemiah', 13 ), 'Ezra and Nehemiah are 2 Esdras 1 to 23' );
check( array( '3-kingdoms', 8 ) === TBE_Septuagint::for_esv( '1-kings', 8 ) && array( 'song-of-songs', 2 ) === TBE_Septuagint::for_esv( 'song-of-solomon', 2 ) && null === TBE_Septuagint::for_esv( 'john', 1 ), '1 Kings is 3 Kingdoms, the Song of Solomon the Song of Songs; John has no Greek Old Testament chapter' );
check( str_contains( tbe_lxx_chapter_link( 'psalms', 23 ), '/septuagint/psalms/22/' ) && str_contains( tbe_lxx_chapter_link( 'psalms', 23 ), 'numbered differently' ) && str_contains( tbe_lxx_chapter_link( 'genesis', 1 ), 'Read this chapter' ) && '' === tbe_lxx_chapter_link( 'romans', 1 ), 'an ESV chapter links to its Greek chapter, and says when the number differs' );

$index = tbe_view_lxx_index();
check( 52 === substr_count( $index, 'href="https://thebible.exposed/septuagint/' ) - substr_count( $index, 'href="https://thebible.exposed/septuagint/"' ) && str_contains( $index, 'The Histories' ) && str_contains( $index, 'Βασιλειῶν Αʹ' ), 'the index lists every book in its section, with its Greek title' );
$book = tbe_view_lxx_book( TBE_Septuagint::book( 'psalms' ) );
check( 151 === substr_count( $book, '<li><a href="https://thebible.exposed/septuagint/psalms/' ) && str_contains( $book, 'Also called' ), 'Psalms: 151 chapter links and its names' );
$page = tbe_view_lxx_chapter( TBE_Septuagint::book( 'genesis' ), 1 );
check( 31 === substr_count( $page, 'class="tbe-verse' ) && 31 === substr_count( $page, 'class="tbe-orig" lang="grc"' ) && str_contains( $page, 'data-tbe-view-set="grc"' ) && str_contains( $page, 'data-tbe-view-store="tbe-lxx-view"' ) && ! str_contains( $page, 'data-tbe-toggle-notes' ) && str_contains( $page, 'Brenton' ), 'Genesis 1: 31 verses in English and Greek, the language switch, no notes buttons, the credit' );
check( str_contains( tbe_view_lxx_chapter( TBE_Septuagint::book( 'deuteronomy' ), 34 ), '/septuagint/joshua/1/' ) && str_contains( tbe_view_lxx_chapter( TBE_Septuagint::book( 'genesis' ), 1 ), 'rel="next" href="https://thebible.exposed/septuagint/genesis/2/"' ), 'the pager crosses from one book to the next' );

$routes    = (string) file_get_contents( TBE_DIR . '/inc/routes.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
$reader    = (string) file_get_contents( TBE_DIR . '/inc/reader.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
$schema    = (string) file_get_contents( TBE_DIR . '/inc/schema.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
$functions = (string) file_get_contents( TBE_DIR . '/functions.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
$js        = (string) file_get_contents( TBE_DIR . '/assets/js/reader.js' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
check( str_contains( $routes, "'^septuagint/([a-z0-9-]+)/([0-9]+)/?$'" ) && str_contains( $routes, "'lxx-chapter'" ), 'the routes answer at /septuagint/' );
check( str_contains( $reader, 'tbe_view_lxx_chapter(' ) && str_contains( $reader, 'tbe_lxx_chapter_link( $slug, $chapter )' ) && str_contains( $reader, 'id=grcbrent' ), 'the reader shows the views, links each ESV chapter and credits Brenton on the Sources page' );
check( str_contains( $schema, "'lxx-chapter'" ) && str_contains( $functions, "'septuagint'" ) && str_contains( $js, 'data-tbe-view-store' ), 'structured data, the theme file list and the language switch know the Septuagint' );

echo $fail ? "\n$fail failed\n" : "\nall passed\n";
exit( $fail ? 1 : 0 );

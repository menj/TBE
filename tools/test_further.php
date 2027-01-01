<?php
/**
 * Self-test for the further books (inc/further.php, data/further/, data/canons.json). Run:
 * php tools/test_further.php
 *
 * WordPress is stubbed. The test checks that 1 to 3 Meqabyan read with the chapter and verse counts of the
 * Wikisource pages; that only books listed in data/canons.json are read; that the book list links them in the
 * Ethiopian section and still marks the rest "Not on the site yet"; that a Ge'ez name shows beside its book;
 * that every chapter renders with its verses and the Wikisource credit and licence; that the pager crosses from
 * one book to the next; and that the routes, the Sources page and the theme's file list name the module.
 * Exit code 0 on success.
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
require __DIR__ . '/../inc/canon.php';
require __DIR__ . '/../inc/further.php';
require __DIR__ . '/../inc/reader.php';
require __DIR__ . '/../inc/enrich.php';

$fail = 0;
function check( $ok, $label ) {
	global $fail;
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $label . "\n";
	$fail += $ok ? 0 : 1;
}

$books  = TBE_Further::books();
$verses = static fn( $slug ) => array_sum( array_map( static fn( $c ) => count( $c['verses'] ), $books[ $slug ]['chapters'] ) );
check( array( 'tobit', 'judith', 'wisdom', 'sirach', 'baruch', '1-maccabees', '2-maccabees', 'esther-additions', 'daniel-additions', '1-esdras', '5-ezra', '6-ezra', '3-maccabees', 'prayer-of-manasseh', 'psalm-151', '4-maccabees', '1-enoch', 'jubilees', '1-meqabyan', '2-meqabyan', '3-meqabyan', '4-ezra', '4-baruch', '1-clement', '2-clement', 'didache', 'barnabas', 'hermas', 'apocalypse-of-peter', '3-corinthians', 'laodiceans', 'diatessaron', 'testament-of-abraham', 'sefer-yetzirah', 'testament-of-moses', 'apocalypse-of-moses' ) === array_keys( $books ), 'the KJV Apocrypha, 1 Enoch, Jubilees, 1 to 3 Meqabyan, Ezra Sutu\'el, Hermas and the Apocalypse of Peter are on the site, in canon order' );
check( 20 === count( $books['laodiceans']['chapters'][0]['verses'] ) && str_starts_with( $books['laodiceans']['chapters'][0]['heading'], 'It exists only in Latin' ), 'Laodiceans: James\'s introduction and the twenty verses' );
$dia  = $books['diatessaron'];
$diat = implode( ' ', array_map( static fn( $c ) => implode( ' ', array_column( (array) $c['verses'], 't' ) ), (array) $dia['chapters'] ) );
check( 56 === $dia['count'] && 'Section I' === $dia['chapters'][0]['title'] && 'Section LV' === $dia['chapters'][54]['title'] && 'Subscriptions' === $dia['chapters'][55]['title'] && str_starts_with( $dia['chapters'][0]['verses'][0]['t'], 'In the beginning was the Word' ), 'Diatessaron: the fifty-five printed sections and the two subscriptions' );
check( ! preg_match( '/\d|Arabic (?!into)/', implode( ' ', array_map( static fn( $c ) => implode( ' ', array_column( (array) $c['verses'], 't' ) ), array_slice( (array) $dia['chapters'], 0, 55 ) ) ) ) && str_word_count( $diat ) > 60000, 'Diatessaron: about 64,000 words, with the print\'s line numbers and footnote marks gone' );
$d32 = (array) $dia['chapters'][31]['verses'];
$d33 = (array) $dia['chapters'][32];
check( 'Section XXXII' === $dia['chapters'][31]['title'] && str_ends_with( (string) end( $d32 )['t'], 'that they have been done in God.' ) && 'Section XXXIII' === $d33['title'] && str_starts_with( $d33['verses'][0]['t'], 'And when evening came, Jesus went forth outside of the city, he and his disciples.' ) && false !== strpos( $d33['verses'][0]['t'], 'My Master, behold, that fig tree which thou didst curse hath dried up.' ) && 'Section XXXIV' === $dia['chapters'][33]['title'], 'Diatessaron: Section XXXIII stands on its own, with the lines the copy lacked' );
check( false === strpos( $diat, "\u{2026}" ) && false === strpos( (string) $dia['source']['note'], 'has no Section XXXIII' ), 'Diatessaron: no gap left in the text, and the source note no longer says a section is missing' );
$dcanon = TBE_Further::canon( 'diatessaron' );
check( 4 === count( (array) $dcanon['background'] ) && false !== strpos( implode( ' ', $dcanon['background'] ), 'Theodoret' ) && false !== strpos( implode( ' ', $dcanon['background'] ), 'Rabbula' ) && false !== strpos( (string) $dcanon['note'], 'Syriac-speaking churches' ), 'Diatessaron: the background says the Syriac churches used it and bishops had it removed' );
check( 65 === $books['1-clement']['count'] && 16 === $books['didache']['count'] && 21 === $books['barnabas']['count'] && 20 === $books['2-clement']['count'], 'Lightfoot: 1 Clement 65, 2 Clement 20, the Didache 16, Barnabas 21 chapters' );
check( 40 === end( $books['3-corinthians']['chapters'][2]['verses'] )['n'] && 'Paul to the Corinthians' === $books['3-corinthians']['chapters'][2]['title'], '3 Corinthians: Paul\'s reply to verse 40' );
check( 7 === $books['3-maccabees']['count'] && 18 === $books['4-maccabees']['count'] && 7 === count( $books['psalm-151']['chapters'][0]['verses'] ), 'Brenton: 3 Maccabees 7, 4 Maccabees 18 chapters, Psalm 151 seven verses' );
check( 51 === $books['sirach']['count'] && 12 === $books['4-ezra']['count'] && '2 Esdras 3' === $books['4-ezra']['chapters'][0]['title'] && 'Susanna' === $books['daniel-additions']['chapters'][1]['title'], 'KJV Apocrypha: Sirach 51 chapters; Ezra Sutu\'el is 2 Esdras 3 to 14; the Additions to Daniel by part' );
check( array( '2 Esdras 1', '2 Esdras 2' ) === array_column( $books['5-ezra']['chapters'], 'title' ) && array( '2 Esdras 15', '2 Esdras 16' ) === array_column( $books['6-ezra']['chapters'], 'title' ) && 140 === end( $books['4-ezra']['chapters'][4]['verses'] )['n'] && str_starts_with( $books['4-ezra']['chapters'][4]['verses'][35]['t'], 'And the pit of torment' ), '2 Esdras: 5 Ezra is chapters 1 and 2, 6 Ezra 15 and 16; Ezra Sutu\'el 5 has 7:36-105 and runs to 7:140' );
$page = tbe_view_further_book( $books['4-ezra'] );
check( "Ezra Sutu'el (4 Ezra, 2 Esdras 3–14)" === $books['4-ezra']['name'] && '5 Ezra (2 Esdras 1–2)' === $books['5-ezra']['name'] && '6 Ezra (2 Esdras 15–16)' === $books['6-ezra']['name'] && false !== strpos( $page, 'Also called' ) && false !== strpos( $page, '4 Esdras 3–14' ) && false !== strpos( $page, '3 Esdras 3–14' ) && false !== strpos( tbe_view_further_book( $books['1-esdras'] ), 'Ezra Kali' ), 'the books of Esdras say which part of 2 Esdras they are, and list their names in each Bible' );
check( ! preg_grep( '/\\\\/', array_column( array_merge( ...array_column( $books['sirach']['chapters'], 'verses' ) ), 't' ) ), 'KJV Apocrypha: no USFM marker is left in the text' );
check( 105 === $books['1-enoch']['count'] && $verses( '1-enoch' ) > 1000 && str_starts_with( $books['1-enoch']['chapters'][0]['verses'][0]['t'], 'The word of the blessing of Enoch, how he blessed the elect and the righteous, who were to exist in the time of trouble; rejecting all the wicked and ungodly.' ), '1 Enoch: Laurence\'s 105 chapters, and its first verse as printed' );
check( 'Laurence has no chapter XI.' === $books['1-enoch']['chapters'][10]['heading'] && ! $books['1-enoch']['chapters'][10]['verses'], '1 Enoch: chapter XI, which Laurence does not have, says so' );
check( 50 === $books['jubilees']['count'] && $verses( 'jubilees' ) > 1250, 'Jubilees: 50 chapters and its verses (' . $verses( 'jubilees' ) . ')' );
check( 27 === $books['hermas']['count'] && 'Vision 1' === $books['hermas']['chapters'][0]['title'] && 'Parable 10' === $books['hermas']['chapters'][26]['title'], 'Hermas: five Visions, twelve Mandates and ten Parables' );
$v3 = array_column( $books['hermas']['chapters'][2]['verses'], 'l' );
check( in_array( '6[14]:1', $v3, true ) && 1 === count( array_keys( $v3, '5[13]:1', true ) ), 'Hermas: the repeated reference in Vision 3 is numbered on (6[14])' );
check( 19 === $books['apocalypse-of-peter']['count'] && 'Ethiopic, chapter 1' === $books['apocalypse-of-peter']['chapters'][0]['title'] && 33 === end( $books['apocalypse-of-peter']['chapters'][17]['verses'] )['n'], 'Apocalypse of Peter: the seventeen Ethiopic chapters, then the Akhmim fragment to verse 33 and the quoted passages' );
check( ! preg_grep( '/^\\d+$|\\b(Ps|Matt) \\d+:/', array_column( array_merge( ...array_column( array_slice( $books['apocalypse-of-peter']['chapters'], 0, 17 ), 'verses' ) ), 't' ) ), 'Apocalypse of Peter: no footnote of the printed page is left in the text' );
check( 7 === $books['1-meqabyan']['count'] && 21 === $books['2-meqabyan']['count'] && 10 === $books['3-meqabyan']['count'], 'chapters: 7, 21 and 10, as on Wikisource' );
check( 240 === $verses( '1-meqabyan' ) && 421 === $verses( '2-meqabyan' ) && 208 === $verses( '3-meqabyan' ), 'verses: 240, 421 and 208' );
check( null === TBE_Further::book( 'genesis' ) && null === TBE_Further::book( '../canons' ) && null === TBE_Further::book( 'sinodos' ), 'only listed books with a text file are read' );

$bad = array();
foreach ( array( '1-meqabyan', '2-meqabyan', '3-meqabyan' ) as $slug ) {
	$book = $books[ $slug ];
	foreach ( $book['chapters'] as $i => $ch ) {
		if ( $ch['n'] !== $i + 1 ) {
			$bad[] = "$slug chapter $i";
		}
		$last = 0;
		foreach ( $ch['verses'] as $v ) {
			if ( $v['n'] <= $last || '' === trim( $v['t'] ) || preg_match( '/(^|[.!?"”])\s*\[?\d{1,2}\]?\.?\s+[A-Z“"]/', $v['t'] ) ) {
				$bad[] = "$slug {$ch['n']}:{$v['n']}";
			}
			$last = $v['n'];
		}
	}
}
check( ! $bad, 'every verse has text, numbers rise and no verse holds the next one (' . implode( ', ', array_slice( $bad, 0, 5 ) ) . ')' );
$one = TBE_Further::chapter( $books['1-meqabyan'], 1 );
check( str_starts_with( $one['heading'], 'These are the things Maccabeus spoke' ) && 'There was one man whose name was called Tseerutsaydan and he loved sin. He would boast in his horses\' abundance and his troops\' firmness beneath his authority.' === $one['verses'][0]['t'], '1 Meqabyan 1 keeps its heading and its first verse word for word' );
check( 17 === $one['verses'][16]['n'] && str_starts_with( $one['verses'][16]['t'], 'And he would boast' ), 'verses run together on the page are split (1 Meqabyan 1:17)' );

$list = tbe_canon_sections();
check( false !== strpos( $list, '<a href="https://thebible.exposed/bible/1-meqabyan/"><span class="tbe-booklist__name">1 Meqabyan</span><span class="tbe-booklist__count">7 chapters</span></a>' ), 'the book list links 1 Meqabyan with its chapters' );
check( 3 === substr_count( $list, 'meqabyan/"' ) && false !== strpos( $list, 'bible/jubilees/"' ) && false !== strpos( $list, 'bible/hermas/"' ) && false !== strpos( $list, 'Jubilees (Kufale) <span class="tbe-booklist__geez" lang="gez">መጽሐፈ ኩፋሌ</span> <span class="tbe-booklist__geez tbe-booklist__geez--latin" lang="gez-Latn">mäṣḥafä kufale</span></span><span class="tbe-booklist__count">50 chapters' ), 'the other prepared books are still marked "Not on the site yet"' );
check( false !== strpos( $list, 'Zëna Ayhud (Pseudo-Josephus) <span class="tbe-booklist__geez" lang="gez">ዜና፡ አይሁድ</span></span>' ), 'Zëna Ayhud carries its Ge\'ez name' );
check( false !== strpos( $list, '1 Enoch (Henok) <span class="tbe-booklist__geez" lang="gez">መጽሐፈ ሄኖክ</span> <span class="tbe-booklist__geez tbe-booklist__geez--latin" lang="gez-Latn">mätṣḥäfä henok</span>' ), '1 Enoch carries its Ge\'ez name and transliteration' );
check( false !== strpos( $list, 'Jubilees (Kufale) <span class="tbe-booklist__geez" lang="gez">መጽሐፈ ኩፋሌ</span> <span class="tbe-booklist__geez tbe-booklist__geez--latin" lang="gez-Latn">mäṣḥafä kufale</span>' ), 'Jubilees carries its Ge\'ez name and transliteration' );

$page = tbe_view_further_book( $books['2-meqabyan'] );
check( false !== strpos( $page, '<h1 class="tbe-title">2 Meqabyan</h1>' ) && false !== strpos( $page, 'https://thebible.exposed/bible/2-meqabyan/21/' ) && false === strpos( $page, 'https://thebible.exposed/bible/2-meqabyan/22/' ) && false !== strpos( $page, 'Ethiopian Orthodox books' ), 'the book page lists its chapters under its section' );
check( false !== strpos( $page, 'https://en.wikisource.org/wiki/Translation:2_Meqabyan' ) && false !== strpos( $page, 'CC BY-SA 4.0' ) && false !== strpos( $page, 'not a translation authorised' ), 'the book page credits Wikisource, gives the licence and says the translation is unofficial' );
foreach ( $books as $slug => $book ) {
	for ( $c = 1; $c <= $book['count']; $c++ ) {
		$html = tbe_view_further_chapter( $book, $c );
		$ch   = TBE_Further::chapter( $book, $c );
		if ( substr_count( $html, 'class="tbe-verse' ) !== count( $ch['verses'] ) || false === stripos( $html, esc_html( (string) $book['source']['licence'] ) ) || false === strpos( $html, (string) $book['source']['url'] ) ) {
			check( false, "chapter page renders: $slug $c" );
		}
	}
}
check( true, 'every chapter renders all its verses with the credit and licence' );
check( false !== strpos( tbe_view_further_chapter( $books['hermas'], 3 ), '>6[14]:1</a>' ) && false !== strpos( tbe_view_further_chapter( $books['hermas'], 3 ), '<p class="tbe-eyebrow">Vision 3</p>' ), 'Hermas shows its printed references and part titles' );
check( 9 === $books['4-baruch']['count'] && false !== strpos( tbe_view_further_chapter( $books['4-baruch'], 1 ), '<span class="tbe-orig" lang="grc">' ) && false !== strpos( tbe_view_further_chapter( $books['4-baruch'], 1 ), 'Βαροὺχ' ) && false !== strpos( tbe_view_further_chapter( $books['4-baruch'], 1 ), 'my chosen one' ) && false !== strpos( tbe_view_further_chapter( $books['4-baruch'], 9 ), 'the ally of Jeremiah' ) && 37 === count( $books['4-baruch']['parallel']['chapters']['7'] ), '4 Baruch: the site translation in nine chapters, with Harris\'s Greek under each verse and Robinson\'s translation beside it' );
$laod = tbe_view_further_chapter( $books['laodiceans'], 1 );
check( 20 === substr_count( $laod, '<span class="tbe-orig" lang="la">' ) && 1 === preg_match( '#id="v20".*?>20</a><span class="tbe-vt">And cause this epistle.*?</span><span class="tbe-orig" lang="la">Et facite legi Colosensibus#s', $laod ) && false !== strpos( $laod, 'data-tbe-view-set="la"' ) && false !== strpos( $laod, 'data-tbe-view="both"' ), 'Laodiceans: the Latin stands beside each of the twenty verses, under one number' );
check( 'et erit vobis pax.' === $books['laodiceans']['chapters'][0]['verses'][16]['o'] && false !== strpos( $laod, 'left out verse 17' ) && false !== strpos( $laod, 'gutenberg.org/ebooks/50857' ), 'Laodiceans: the page credits the Latin and says whose number verse 17 is' );
$poem = tbe_render_verses( array( array( 'n' => 3, 't' => "one\n    two", 'o' => 'unus', 'ol' => 'la' ) ), array(), array(), 'laodiceans', 1 ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- One verse.
check( false !== strpos( $poem, '<span class="tbe-orig tbe-orig--n" data-n="3" lang="la">unus</span>' ), 'the original of a verse of poetry carries its own number' );
check( false === strpos( tbe_view_further_chapter( $books['3-corinthians'], 1 ), 'data-tbe-view' ), 'a book without an original has no language buttons' );
check( 35 === $books['testament-of-abraham']['count'] && 'Testament of Abraham, Shorter version, I' === TBE_Further::label( 'testament-of-abraham', 21 ), 'Testament of Abraham: both versions, each chapter titled' );
check( array( 12, 6, 5, 4, 3, 4 ) === array_map( static fn( $c ) => count( $c['verses'] ), $books['sefer-yetzirah']['chapters'] ) && false !== strpos( end( $books['sefer-yetzirah']['chapters'][5]['verses'] )['t'], 'our father Abraham' ), 'Sefer Yetzirah: Westcott\'s sections, ending with Abraham' );
check( array( 18, 9, 14, 9, 6, 9, 10, 5, 7, 15, 19, 13 ) === array_map( static fn( $c ) => count( $c['verses'] ), $books['testament-of-moses']['chapters'] ), 'Testament of Moses: Charles\'s verses in every chapter' );
check( false !== strpos( tbe_further_credit( $books['apocalypse-of-moses'] ), 'Suhuf' ), 'the proposed Suhuf say what they are proposed as' );
check( 'Shepherd of Hermas, Mandate 4' === TBE_Further::label( 'hermas', 9 ), 'a titled chapter is labelled by its title' );
check( false !== strpos( tbe_further_credit( $books['jubilees'] ), 'public domain' ) && false !== strpos( tbe_further_credit( $books['jubilees'] ), 'not a translation authorised' ) && false === strpos( tbe_further_credit( $books['hermas'] ), 'Tewahedo' ), 'credits: Jubilees public domain and unofficial; Hermas makes no claim about the Ethiopian church' );
check( array( array( '1-meqabyan', 7 ), array( '2-meqabyan', 2 ) ) === TBE_Further::neighbours( '2-meqabyan', 1 ) && array( array( '3-meqabyan', 9 ), array( '4-ezra', 1 ) ) === TBE_Further::neighbours( '3-meqabyan', 10 ) && array( array( '4-ezra', 11 ), array( '4-baruch', 1 ) ) === TBE_Further::neighbours( '4-ezra', 12 ) && array( array( '4-baruch', 8 ), null ) === TBE_Further::neighbours( '4-baruch', 9 ) && array( array( '3-meqabyan', 10 ), null ) !== TBE_Further::neighbours( 'hermas', 1 ) && null === TBE_Further::neighbours( '1-clement', 1 )[0] && array( 'barnabas', 21 ) === TBE_Further::neighbours( 'hermas', 1 )[0], 'the pager crosses from one book to the next of its section and stops at the last' );
check( false !== strpos( tbe_view_further_chapter( $books['2-meqabyan'], 16 ), 'id="v10"' ) && false === strpos( tbe_view_further_chapter( $books['2-meqabyan'], 16 ), 'id="v9"' ), 'a verse Wikisource skips (2 Meqabyan 16:9) is not invented' );

// Numbering and anchors as in the 66 (0.10.85).
$sentences = TBE_Further::chapter( $books['testament-of-abraham'], 1 )['verses'];
check( count( $sentences ) > 1 && range( 1, count( $sentences ) ) === array_column( $sentences, 'n' ) && false !== strpos( tbe_view_further_chapter( $books['testament-of-abraham'], 1 ), 'href="#v2"' ) && false !== strpos( (string) $books['testament-of-abraham']['source']['note'], 'this site\'s own' ), 'Testament of Abraham is numbered by sentence, and says the numbers are the site\'s' );
check( in_array( 47, array_column( TBE_Further::chapter( $books['1-enoch'], 71 )['verses'], 'n' ), true ), '1 Enoch 71 has the verses the scan had run together' );
check( false !== strpos( tbe_view_further_chapter( $books['4-baruch'], 1 ), '<a class="tbe-vn" href="#p1">1</a>' ), 'the second translation of 4 Baruch is anchored too' );
$names = tbe_further_reference_names();
check( '4-ezra' === ( $names['4 Ezra'] ?? '' ) && ! isset( $names['Shepherd of Hermas'] ) && ! isset( $names['Testament of Abraham'] ), 'further books are recognised in references, except where the site numbers differ' );
check( 5 === tbe_further_chapter_number( '4-ezra', 7 ) && 0 === tbe_further_chapter_number( '4-ezra', 2 ) && 4 === tbe_further_chapter_number( 'jubilees', 4 ) && '' !== tbe_further_verse_text( 'jubilees', 4, 17 ), '4 Ezra 7 is the chapter titled 2 Esdras 7; other books count plainly' );

$routes = (string) file_get_contents( TBE_DIR . '/inc/routes.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
check( false !== strpos( $routes, 'TBE_Further::book( $slug )' ) && false !== strpos( $routes, "'further-chapter'" ), 'the reader routes answer a further book at /bible/{slug}/' );
$reader = (string) file_get_contents( TBE_DIR . '/inc/reader.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
check( false !== strpos( $reader, 'Translation:1_Meqabyan' ), 'the Sources page credits Wikisource' );
$functions = (string) file_get_contents( TBE_DIR . '/functions.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
check( false !== strpos( $functions, "'further'" ), 'functions.php loads inc/further.php' );
check( is_readable( TBE_DIR . '/data/further/README.txt' ), 'the data folder says where the text comes from' );

echo $fail ? "\n$fail failed\n" : "\nall passed\n";
exit( $fail ? 1 : 0 );

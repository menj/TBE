<?php
/**
 * Self-test for the translations, the verse pages and the passage comparison (0.10.67: inc/translations.php,
 * inc/passages.php, inc/compare.php, inc/passage-cite.php, inc/passage-page.php, data/en/).
 * Run: php tools/test_passages.php
 *
 * WordPress is stubbed; the texts are the bundled ones. The test checks that every translation has every chapter and
 * verse of the ESV but for a known few, with no markers left in; that references and addresses are read and
 * written the same way, are held to the verses there are and refuse the rest; the citations; that a card is never
 * offered for the ESV; that every example compares; and the wiring. Exit code 0 on success.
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
function _n( $one, $many, $n ) {
	return 1 === (int) $n ? $one : $many; }
function esc_html__( $s ) {
	return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_attr__( $s ) {
	return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_html( $s ) {
	return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8', false ); }
function esc_attr( $s ) {
	return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_url( $s ) {
	return (string) $s; }
function wp_kses( $s ) {
	return (string) $s; }
function wp_unslash( $s ) {
	return $s; }
function sanitize_text_field( $s ) {
	return trim( strip_tags( (string) $s ) ); }
function home_url( $p = '' ) {
	return 'https://thebible.exposed' . $p; }
function number_format_i18n( $n ) {
	return number_format( $n ); }
function add_query_arg( $a, $b, $c = '' ) {
	return is_array( $a ) ? $b . '?' . implode( '&', array_map( static fn( $k, $v ) => "$k=$v", array_keys( $a ), $a ) ) : "$c?$a=$b"; }
function add_filter() {}
function add_action() {}
function sanitize_key( $s ) {
	return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $s ) ); }
function tbe_setting( $k ) {
	return 'copyright' === $k ? 'ESV notice. All rights reserved.' : ''; }
function tbe_copyright_html() {
	return '<p>ESV notice.</p>'; }
function tbe_breadcrumb() {
	return ''; }
function add_shortcode() {}
function apply_filters( $hook, $value ) {
	return $value; }
function wp_strip_all_tags( $s ) {
	return strip_tags( (string) $s ); }
function get_bloginfo() {
	return 'The Bible Exposed'; }
function tbe_commentary_for_chapter() {
	return array(); }
function tbe_linkify_references( $html ) {
	return $html; }
foreach ( array( 'bible', 'septuagint', 'interlinear', 'dss', 'samaritan', 'manuscripts', 'text-comparisons', 'witnesses', 'gospels', 'gospel-tools', 'hubs', 'theology', 'filters', 'grammar', 'concordance', 'encyclopedia', 'graph', 'translations', 'passages', 'compare', 'passage-cite', 'passage-page', 'evidence', 'difficulties', 'prophecies', 'lost-books', 'history', 'lexicon' ) as $tbe_file ) {
	require TBE_DIR . '/inc/' . $tbe_file . '.php';
}

$failures = 0;
function check( bool $ok, string $what ): void {
	global $failures;
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $what . "\n";
	$failures += $ok ? 0 : 1;
}

// The texts.
$missing = array();
$dirty   = array();
$count   = array();
foreach ( TBE_Bible::books() as $slug => $book ) {
	for ( $c = 1; $c <= $book['chapters']; $c++ ) {
		$esv = TBE_Translations::chapter( 'esv', $slug, $c );
		foreach ( array( 'kjv', 'asv', 'web', 'bsb', 'rv', 'ylt', 'dby', 'wbt', 'bbe' ) as $id ) {
			$own          = TBE_Translations::chapter( $id, $slug, $c );
			$count[ $id ] = ( $count[ $id ] ?? 0 ) + count( $own );
			foreach ( array_diff_key( $esv, $own ) as $v => $unused ) {
				$missing[] = "$id $slug $c:$v";
			}
			foreach ( $own as $v => $text ) {
				if ( '' === $text || preg_match( '/[\\\\|{}<>¶]|strong=/u', $text ) ) {
					$dirty[] = "$id $slug $c:$v";
				}
			}
		}
	}
}
check( ! $missing, 'every verse of the ESV is in the nine translations ' . implode( ', ', array_slice( $missing, 0, 5 ) ) );
check( ! $dirty, 'no verse is empty or has a marker left in it ' . implode( ', ', array_slice( $dirty, 0, 5 ) ) );
check( array( 'kjv' => 31102, 'asv' => 31086, 'web' => 31098, 'bsb' => 31086, 'rv' => 31086, 'ylt' => 31102, 'dby' => 31099, 'wbt' => 31102, 'bbe' => 31102 ) === $count, 'the translations have ' . implode( ', ', $count ) . ' verses' ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing
check( 'In the beginning God created the heaven and the earth.' === TBE_Translations::chapter( 'kjv', 'genesis', 1 )[1] && 'Jehovah is my shepherd; I shall not want.' === TBE_Translations::chapter( 'asv', 'psalms', 23 )[1], 'known verses read as printed' );
check( ! isset( TBE_Translations::chapter( 'web', 'romans', 14 )[24] ) && str_contains( TBE_Translations::chapter( 'web', 'romans', 16 )[27], 'only wise God' ), 'Romans 16:25-27 stands under its usual numbers in the World English Bible' );
$nine = array( 'esv', 'kjv', 'asv', 'web', 'bsb', 'rv', 'ylt', 'dby', 'wbt', 'bbe' );
check( array_merge( $nine, array( 'jps' ) ) === TBE_Translations::having( 'genesis' ) && $nine === TBE_Translations::having( 'john' ), 'the Jewish translation is offered where the site has it, and all the others everywhere' );
check( array( 'esv', 'kjv', 'asv', 'web', 'jps' ) === TBE_Translations::shown( 'genesis' ) && array( 'esv', 'kjv', 'asv', 'web' ) === TBE_Translations::shown( 'john' ), 'a passage opens in the same five translations as before; the new ones are a tick away' );
check( 'The LORD is my shepherd; I shall not want.' === TBE_Translations::chapter( 'bsb', 'psalms', 23 )[1] && str_starts_with( TBE_Translations::chapter( 'ylt', 'john', 3 )[16], 'for God did so love the world' ) && str_starts_with( TBE_Translations::chapter( 'bbe', 'john', 3 )[16], 'For God had such love for the world' ) && str_starts_with( TBE_Translations::chapter( 'rv', 'john', 3 )[16], 'For God so loved the world' ), 'known verses read as printed in the new translations' );
check( array( 'kjv', 'web' ) === TBE_Translations::asked( array( 't' => 'web,kjv,<x>' ), array( 'esv' ) ) && array( 'asv' ) === TBE_Translations::asked( array( 't' => array( 'asv', array( 'kjv' ) ) ), array() ) && array( 'esv' ) === TBE_Translations::asked( array( 't' => 'zzz' ), array( 'esv' ) ), 'the choice of translations is held to those there are' );

// References and addresses.
foreach ( array(
	'John 3:16'       => array( 'John 3:16', '/bible/john/3/16/' ),
	'1 cor 13:4-7'    => array( '1 Corinthians 13:4–7', '/bible/1-corinthians/13/4-7/' ),
	'Mark 1:40-2:12'  => array( 'Mark 1:40–2:12', '/bible/mark/1/40-2.12/' ),
	'Mark 1:40–2:12'  => array( 'Mark 1:40–2:12', '/bible/mark/1/40-2.12/' ),
	'Mark 1:40-1:42'  => array( 'Mark 1:40–42', '/bible/mark/1/40-42/' ),
	'Psalm 14'        => array( 'Psalms 14:1–7', '/bible/psalms/14/1-7/' ),
	'Isaiah 2-3'      => array( 'Isaiah 2:1–3:26', '/bible/isaiah/2/1-3.26/' ),
	'Jude 5-9'        => array( 'Jude 1:5–9', '/bible/jude/1/5-9/' ),
	'3 John 5'        => array( '3 John 1:5', '/bible/3-john/1/5/' ),
	'Genesis 1:1-999' => array( 'Genesis 1:1–31', '/bible/genesis/1/1-31/' ),
	'Genesis 1-50'    => array( 'Genesis 1:1–8:16', '/bible/genesis/1/1-8.16/' ),
) as $typed => [ $label, $path ] ) {
	$p = TBE_Passage::parse( $typed );
	$q = $p ? TBE_Passage::from_address( $p['book'], $p['c1'], TBE_Passage::range( $p ) ) : null;
	check( $p && $label === TBE_Passage::label( $p ) && 'https://thebible.exposed' . $path === TBE_Passage::url( $p ) && $p === $q, "$typed is $path and back, not " . ( $p ? TBE_Passage::label( $p ) : 'read' ) );
}
check( 200 === TBE_Passage::size( TBE_Passage::parse( 'Genesis 1-50' ) ) && 176 === TBE_Passage::size( TBE_Passage::parse( 'Psalm 119' ) ), 'a passage has 200 verses at most, and Psalm 119 fits' );
foreach ( array( 'John 3:99', 'John 99', 'John 3:16-2:1', 'Mark 1:5-99:1', 'foo 1:1', '', 'Mark 1:0' ) as $typed ) {
	$p = TBE_Passage::parse( $typed );
	check( null === $p || 'Mark 1:0' === $typed, "\"$typed\" is not read as a passage" );
}
foreach ( array( '0', '18-16', '99', '1-', '1-2.99.1', '5-1.3' ) as $range ) {
	check( null === TBE_Passage::from_address( 'john', 3, $range ), "/bible/john/3/$range/ is no page" );
}
$verse = static fn( string $r ): array => TBE_Passage::parse( $r );
check( 'John 4:1' === TBE_Passage::label( TBE_Passage::step( $verse( 'John 3:36' ), 1 ) ) && 'John 2:25' === TBE_Passage::label( TBE_Passage::step( $verse( 'John 3:1-5' ), -1 ) ) && null === TBE_Passage::step( $verse( 'John 1:1' ), -1 ) && null === TBE_Passage::step( $verse( 'John 21:25' ), 1 ), 'the next and the last verse cross chapters and stop at the ends of a book' );
check( TBE_Passage::overlap( $verse( 'Mark 1:40-2:12' ), $verse( 'Mark 2:12' ) ) && ! TBE_Passage::overlap( $verse( 'Mark 1:40-2:12' ), $verse( 'Mark 2:13' ) ) && ! TBE_Passage::overlap( $verse( 'Mark 1:1' ), $verse( 'Luke 1:1' ) ), 'passages that share a verse are told from those that do not' );

// The pages.
$acts = tbe_passage_rows( $verse( 'Acts 8:36-38' ), array( 'esv', 'kjv' ) );
check( 1 === substr_count( $acts, 'has no such verse' ) && str_contains( $acts, 'If thou believest with all thine heart' ), 'Acts 8:37 is in the KJV and missing from the ESV' );
$page = tbe_view_passage( $verse( 'John 3:16' ), array() );
check( str_contains( $page, 'G2889' ) && str_contains( $page, 'saviourism' ) && 4 === substr_count( $page, 'tbe-passage__cell' ), 'a verse page has its translations, its Greek and its studies' );
check( str_contains( $page, 'data-tbe-card' ) && ! str_contains( $page, 'option value="esv"' ) && ! str_contains( tbe_view_passage( $verse( 'Psalm 119' ), array() ), 'data-tbe-card' ), 'a card is never offered for the ESV, nor for a long passage' );
check( str_contains( tbe_view_passage( $verse( 'Acts 8:37' ), array() ), '/manuscripts/' ) || (bool) array_filter( TBE_Manuscripts::passages(), static fn( $m ) => 'acts' === $m['book'] ), 'a verse the manuscripts dispute links to them' );
$xss = tbe_view_compare( array( 'p' => 'John 3:16; "><script>alert(1)</script>' ) );
check( ! str_contains( $xss, '<script' ) && str_contains( $xss, 'Not shown' ), 'what cannot be read is named, and escaped' );
check( 4 === count( tbe_compare_passages( 'John 1:1; John 1:2; John 1:3; John 1:4; John 1:5' )[0] ), 'four passages at most' );
foreach ( tbe_compare_examples() as $refs => $what ) {
	[ $found, $lost ] = tbe_compare_passages( $refs );
	check( count( $found ) === substr_count( $refs, ';' ) + 1 && ! $lost && strlen( $refs ) <= 120, "example: $what" );
}
check( str_contains( TBE_Translations::chapter( 'kjv', '2-chronicles', 36 )[9], 'eight years old' ) && str_contains( TBE_Translations::chapter( 'kjv', '2-kings', 24 )[8], 'eighteen years old' ), 'the example of Jehoiachin shows a difference in the KJV' );
check( 'https://thebible.exposed/compare/?p=Psalm+14;Psalm+53&t=kjv,web' === tbe_compare_url( 'Psalm 14; Psalm 53', array( 'kjv', 'web' ) ), 'the address of a comparison is short and plain' );

// Citations.
$cite = array_column( tbe_passage_citations( $verse( '1 Kings 1:40-2:3' ), 'kjv' ), 2 );
check( '1 Kgs 1:40–2:3 (KJV)' === $cite[0] && '1 Kings 1:40–2:3 (KJV)' === $cite[1] && '(<em>King James Version</em>, 1 Kings 1.40–2.3)' === $cite[2] && '(<em>King James Version</em>, 1769, 1 Kings 1:40–2:3)' === $cite[4], 'SBL, Chicago, MLA and APA each have their own form' );
$short = array();
foreach ( array_keys( TBE_Bible::books() ) as $slug ) {
	foreach ( array( 'sbl', 'chicago', 'mla' ) as $style ) {
		$name = tbe_cite_book( $slug, $style );
		if ( isset( $short[ $style ][ $name ] ) || ( 'sbl' === $style && str_contains( $name, '.' ) ) || ( TBE_Bible::parse_reference( $name . ' 1:1' )['book'] ?? $slug ) !== $slug ) {
			$short['bad'][] = $name;
		}
		$short[ $style ][ $name ] = true;
	}
}
check( empty( $short['bad'] ) && 66 === count( $short['sbl'] ), 'every book has its own abbreviation in each style ' . implode( ', ', $short['bad'] ?? array() ) );
check( str_starts_with( tbe_passage_reference_file( $verse( 'John 3:16' ), 'kjv', 'bib' ), '@misc{john-3-16-kjv,' ) && str_contains( tbe_passage_reference_file( $verse( 'John 3:16' ), 'kjv', 'ris' ), "PY  - 1769\r\n" ), 'the BibTeX and RIS files' );

// The wiring.
$read = static fn( string $f ): string => (string) file_get_contents( TBE_DIR . '/' . $f ); // phpcs:ignore WordPress.WP.AlternativeFunctions
check( str_contains( $read( 'inc/routes.php' ), 'tbe_view=passage&tbe_book' ) && str_contains( $read( 'inc/routes.php' ), "'^compare/?$'" ), 'the addresses are registered' );
check( str_contains( $read( 'inc/seo.php' ), "'passage' === \$request['view'] ? TBE_Bible::url(" ), 'a verse page points search engines to its chapter' );
check( str_contains( $read( 'inc/enqueue.php' ), 'assets/css/passage.css' ) && str_contains( $read( 'inc/enqueue.php' ), 'assets/js/passage.js' ) && str_contains( $read( 'inc/reader.php' ), 'tbe_passage_chapter_form(' ) && str_contains( $read( 'inc/reader.php' ), 'World English Bible Updated' ), 'styles, script, the form on chapters and the credit are in place' );
check( ! preg_match( '/#[0-9a-f]{3,8}\b/i', $read( 'assets/css/passage.css' ) . preg_replace( '/\'#/', '', $read( 'assets/js/passage.js' ) ) ), 'colours come from the scheme' );

echo $failures ? "$failures failed\n" : "all passed\n";
exit( $failures ? 1 : 0 );

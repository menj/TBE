<?php
/**
 * Self-test for the tools of the Gospel parallels (0.10.70: inc/gospel-tools.php, data/gospels/narratives.json).
 * Run: php tools/test_gospel_tools.php
 *
 * WordPress is stubbed; the texts are the bundled ones. The test checks every quotation of the two comparisons
 * against the ESV, the alignment of the Greek (its runs are the same words in both, in order, and never overlap),
 * the translations, the files, that every page renders, and the wiring. Exit code 0 on success.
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
function wp_kses_post( $s ) {
	return (string) $s; }
function wp_unslash( $s ) {
	return stripslashes( (string) $s ); }
function sanitize_key( $s ) {
	return preg_replace( '/[^a-z0-9_-]/', '', strtolower( (string) $s ) ); }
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
foreach ( array( 'bible', 'septuagint', 'interlinear', 'dss', 'samaritan', 'manuscripts', 'text-comparisons', 'witnesses', 'gospels', 'gospel-tools', 'hubs', 'theology', 'filters', 'translations', 'passages', 'compare', 'passage-page', 'evidence', 'pictures', 'difficulties', 'prophecies', 'lost-books', 'history', 'questions', 'lexicon', 'encyclopedia', 'search' ) as $file ) {
	require TBE_DIR . '/inc/' . $file . '.php';
}
function tbe_copyright_html(): string {
	return '<p>ESV text. Used by permission.</p>'; }

$failures = 0;
function check( bool $ok, string $what ): void {
	global $failures;
	if ( ! $ok ) {
		++$failures;
		echo "FAIL  $what\n";
	}
}
$read = static fn( string $f ): string => (string) file_get_contents( TBE_DIR . '/' . $f );
$rule = static function ( string $file ) use ( $read ): void {
	$raw = $read( $file );
	check( ! str_contains( $raw, '—' ), "$file: no em dash" );
	check( ! preg_match( "/\\b(?:don|doesn|didn|isn|wasn|can|won|couldn|wouldn|aren|weren|hasn|haven)['’]t\\b|\\b(?:it|that|there)['’]s\\b/iu", $raw ), "$file: no contraction" );
	check( ! preg_match( '/Mohd|Elfie|Juferi|\bMENJ\b|\bIA\b/', $raw ), "$file: no name of the owner" );
};

// The comparisons.
$rule( 'data/gospels/narratives.json' );
$plain = static fn( string $s ): string => mb_strtolower( trim( (string) preg_replace( '/\s+/u', ' ', str_replace( array( '’', '‘', '“', '”', '"', "'" ), '', $s ) ) ) );
$all   = TBE_Gospel_Tools::narratives();
$count = 0;
check( array( 'crucifixion', 'resurrection' ) === array_keys( $all ), 'the two comparisons read' );
foreach ( $all as $id => $n ) {
	check( mb_strlen( $n['summary'] ) <= 158 && mb_strlen( $n['title'] ) <= 42 && null === TBE_Gospels::passage( $id ), "$id: lengths, and no passage has its address" );
	check( ! array_filter( $n['sources'], static fn( $s ) => null === TBE_Hubs::source( $s ) ) && $n['harmonies'] && $n['critics'], "$id: sources, harmonies and critical responses" );
	check( count( $n['points'] ) === count( array_unique( array_column( $n['points'], 'id' ) ) ), "$id: point ids are unique" );
	foreach ( $n['points'] as $point ) {
		$cells = count( $point['cells'] );
		check( isset( TBE_Gospel_Tools::kinds()[ $point['kind'] ] ) && ( 'one' === $point['kind'] ) === ( 1 === $cells ) && ! array_diff( array_keys( $point['cells'] ), $n['books'] ), "$id: {$point['id']}: kind and columns" );
		check( '' === $point['see'] || null !== TBE_Difficulties::get( $point['see'] ), "$id: {$point['id']}: the difficulty it links to" );
		foreach ( $point['cells'] as $book => $cell ) {
			$p    = TBE_Bible::parse_reference( TBE_Gospels::name( (string) $book ) . ' ' . $cell['ref'] );
			$text = '';
			foreach ( $p ? TBE_Bible::chapter( $p['book'], $p['chapter'] ) : array() as $v ) {
				$text .= $v['n'] >= $p['vstart'] && $v['n'] <= $p['vend'] ? $v['t'] . ' ' : '';
			}
			check( '' !== $text, "$id: {$point['id']}: $book {$cell['ref']}" );
			preg_match_all( '/“([^”]+)”/u', $cell['text'], $m );
			foreach ( $m[1] as $q ) {
				++$count;
				check( str_contains( $plain( $text ), rtrim( $plain( $q ), '.!,?' ) ), "$id: \"$q\" is in $book {$cell['ref']}" );
			}
		}
	}
	$view = tbe_view_narrative( $n );
	preg_match_all( '/ id="([^"]+)"/', $view, $m );
	check( 1 === substr_count( $view, '<h1' ) && count( $m[1] ) === count( array_unique( $m[1] ) ) && substr_count( $view, 'class="tbe-gospels__point"' ) === count( $n['points'] ), "$id: renders" );
	$csv = TBE_Gospel_Tools::file( $n, 'esv', 'csv' );
	check( str_contains( $csv, '"point","account","reference","text","note"' ) && substr_count( $csv, "\r\n" ) === 2 + array_sum( array_map( static fn( $x ) => count( $x['cells'] ), $n['points'] ) ), "$id: the spreadsheet has a row for each account of each point" );
}
check( $count > 60, "$count quotations were checked" );

check( array( 'crucifixion' ) === array_keys( TBE_Gospel_Tools::for_chapter( 'mark', 15 ) ) && isset( TBE_Gospel_Tools::for_chapter( '1-corinthians', 15 )['resurrection'] ) && ! TBE_Gospel_Tools::for_chapter( 'mark', 1 ), 'a chapter finds the comparisons that read it' );
check( str_contains( tbe_hub_chapter_note( 'mark', 15 ), '/parallels/crucifixion/' ), 'the chapter note links to them' );

// The Greek in line.
$passages = TBE_Gospels::passages();
$lined    = 0;
$slowest  = 0;
foreach ( $passages as $id => $p ) {
	$greek = array();
	foreach ( TBE_Gospels::books_of( $p ) as $book ) {
		$greek[ $book ] = TBE_Gospel_Tools::greek( $p, $book );
		check( ! preg_match( '/[¶\[\]<>]/u', implode( '', array_column( $greek[ $book ], 'w' ) ) . implode( '', array_column( $greek[ $book ], 'g' ) ) ), "$id: the Greek of $book has no printers’ marks" );
		check( count( $greek[ $book ] ) === (int) ( $p['words'][ $book ] ?? 0 ), "$id: the Greek of $book has the words the table counts" );
	}
	foreach ( TBE_Gospel_Tools::pairs( $p ) as $pair ) {
		[ $x, $y ] = explode( '-', $pair );
		$start     = hrtime( true );
		$runs      = TBE_Gospel_Tools::align( $greek[ $x ], $greek[ $y ] );
		$slowest   = max( $slowest, ( hrtime( true ) - $start ) / 1e6 );
		$end       = array( 0, 0 );
		$in        = 0;
		foreach ( $runs as [ $i, $j, $n ] ) {
			$ok  = $i >= $end[0] && $j >= $end[1] && array_column( array_slice( $greek[ $x ], $i, $n ), 'l' ) === array_column( array_slice( $greek[ $y ], $j, $n ), 'l' );
			$end = array( $i + $n, $j + $n );
			$in += $n;
			if ( ! $ok ) {
				check( false, "$id: $pair: the runs are the same words, in order" );
			}
		}
		check( $in <= $p['shared'][ $pair ], "$id: $pair: no more words in line than in common" );
		++$lined;
	}
}
check( $lined > 200 && $slowest < 250, "$lined pairs were set in line, the slowest in " . round( $slowest ) . ' ms' );
$words = static fn( string $text ): array => array_map( static fn( $l ) => array( 'l' => $l ), explode( ' ', $text ) );
check( array( array( 0, 1, 3 ), array( 4, 4, 1 ) ) === TBE_Gospel_Tools::align( $words( 'α β γ x δ' ), $words( 'z α β γ δ' ) ), 'the longest run comes first, then what is left on either side' );
check( array() === TBE_Gospel_Tools::align( array(), $words( 'α' ) ), 'an empty text has no run' );

$and = array_values( array_filter( TBE_Gospel_Tools::greek( $passages['254-the-rich-young-man'], 'mark' ), static fn( $w ) => 'And' === $w['g'] ) )[0];
check( array() === TBE_Gospel_Tools::align( array( $and ), array( $and ) ), 'a small word alone does not count, in the spelling of the texts' );

// The page and its choices.
$young = $passages['254-the-rich-young-man'];
$page  = tbe_view_gospel_passage( $young );
check( str_contains( $page, 'id="greek"' ) && str_contains( $page, 'export=csv' ) && str_contains( $page, '?t=kjv' ) && ! str_contains( $page, 't=jps' ), 'a passage offers its translations, its files and the Greek in line' );
$kjv = tbe_view_gospel_passage(
	$young,
	array(
		't' => 'kjv',
		'g' => 'mark-luke',
	)
);
check( str_contains( $kjv, 'Why callest thou me good?' ) && str_contains( $kjv, 'Scripture is the KJV.' ) && str_contains( $kjv, '<th scope="col">Mark</th><th scope="col">Luke</th>' ), 'the translation and the pair can be chosen' );
check(
	tbe_view_gospel_passage(
		$young,
		array(
			't' => 'zz',
			'g' => array( 'x' ),
		)
	) === $page,
	'a choice that does not exist is ignored'
);
check( 'spec' !== TBE_Gospel_Tools::pair( $young, array( 'g' => 'spec' ) ) && '' === TBE_Gospel_Tools::pair( $passages['335-the-death-of-judas'], array() ), 'a passage in one Gospel has no pair' );
$csv = TBE_Gospel_Tools::file( $young, 'kjv', 'csv' );
check( str_starts_with( $csv, "\xEF\xBB\xBF" ) && str_contains( $csv, '"Mark","10:17","KJV"' ) && str_contains( $csv, 'Public domain.' ), 'the spreadsheet names the Gospel, the verse, the translation and its rights' );
check( str_contains( TBE_Gospel_Tools::file( $young, 'esv', 'txt' ), 'Used by permission.' ), 'a file with the ESV carries its notice' );
check( str_contains( tbe_view_gospels(), '/parallels/resurrection/' ), 'the index links to the comparisons' );

// The wiring.
check( str_contains( $read( 'functions.php' ), "'gospel-tools'" ) && str_contains( $read( 'inc/routes.php' ), 'TBE_Gospel_Tools::narrative(' ) && str_contains( $read( 'inc/reader.php' ), 'tbe_view_narrative(' ), 'the loader, the routes and the reader know the pages' );
check( str_contains( $read( 'inc/site-map.php' ), 'TBE_Gospel_Tools::narratives()' ) && str_contains( $read( 'inc/seo.php' ), "case 'narrative':" ), 'the sitemap and the descriptions know them' );
check( ! preg_match( '/#[0-9a-f]{3,8}\b/i', $read( 'assets/css/gospels.css' ) ), 'colours come from the scheme' );

echo $failures ? "\n$failures failed\n" : "ok  $count quotations, $lined pairs in line, slowest " . round( $slowest ) . " ms\n";
exit( $failures ? 1 : 0 );

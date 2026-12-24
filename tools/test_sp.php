<?php
/**
 * Self-test for the Samaritan Pentateuch comparison (data/sp/, inc/dss.php) and the Samaritan view (inc/samaritan.php). Run: php tools/test_sp.php
 *
 * WordPress is stubbed. The test checks that every chapter of Genesis to Deuteronomy has its comparison, that a
 * scroll still wins where one is compared (Isaiah), that known Samaritan readings are found (the longer Genesis
 * 1:14; Deuteronomy 27:4 has Gerizim where the Masoretic text has Ebal), and that the notes speak of the
 * Samaritan text, not a scroll. Exit code 0 on success.
 *
 * @package tbe-child
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}
define( 'ABSPATH', __DIR__ . '/' );
define( 'TBE_DIR', dirname( __DIR__ ) );
function __( $s ) {
	return $s; }
function esc_html__( $s ) {
	return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_html( $s ) {
	return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function wp_strip_all_tags( $s ) {
	return trim( strip_tags( (string) $s ) ); }
function esc_url( $s ) {
	return (string) $s; }
function wp_kses_post( $s ) {
	return (string) $s; }
function _n( $one, $many, $n ) {
	return 1 === (int) $n ? $one : $many; }
function home_url( $p = '' ) {
	return 'https://thebible.exposed' . $p; }
define( 'TBE_VERSION', 'test' );
require __DIR__ . '/../inc/bible.php';
require __DIR__ . '/../inc/interlinear.php';
require __DIR__ . '/../inc/dss.php';
require __DIR__ . '/../inc/samaritan.php';

$fail = 0;
function check( $ok, $label ) {
	global $fail;
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $label . "\n";
	$fail += $ok ? 0 : 1;
}

$counts  = array(
	'genesis'     => 50,
	'exodus'      => 40,
	'leviticus'   => 27,
	'numbers'     => 36,
	'deuteronomy' => 34,
);
$missing = array();
foreach ( $counts as $book => $n ) {
	for ( $c = 1; $c <= $n; $c++ ) {
		if ( ! tbe_dss_is_sp( tbe_dss_chapter( $book, $c ) ) ) {
			$missing[] = "$book $c";
		}
	}
}
check( ! $missing, 'every chapter of the Pentateuch has its Samaritan comparison (' . implode( ', ', array_slice( $missing, 0, 3 ) ) . ')' );
check( 'dss' === ( tbe_dss_chapter( 'isaiah', 1 )['source'] ?? '' ) && null === tbe_dss_chapter( 'joshua', 1 ), 'Isaiah keeps its scroll; books outside both have none' );
$gen = tbe_dss_chapter( 'genesis', 1 );
check( 'Samaritan Pentateuch' === $gen['scroll'] && in_array( 'להאיר על הארצ ולהבדיל', array_column( $gen['v']['14'] ?? array(), 'ds' ), true ), 'Genesis 1:14: the Samaritan text adds "to give light upon the earth"' );
$deut = tbe_dss_chapter( 'deuteronomy', 27 );
check( (bool) array_filter( $deut['v']['4'] ?? array(), static fn( $v ) => false !== strpos( (string) $v['ds'], 'גריזימ' ) || false !== strpos( (string) $v['ds'], 'גרזימ' ) ), 'Deuteronomy 27:4: Gerizim where the Masoretic text has Ebal' );
$words = array( array( 'בְּרֵאשִׁית' ), array( 'בָּרָא' ) );
$show  = tbe_dss_verse(
	array(
		array(
			'k'  => 'm',
			't'  => 'r',
			'mt' => array( 1, 2 ),
			'ds' => 'ברא',
			'r'  => 0,
			'u'  => 0,
		),
	),
	$words,
	'Samaritan Pentateuch',
	true
);
check( false !== strpos( $show['notes'], 'The Samaritan text reads' ) && false === strpos( $show['notes'], 'scroll' ) && 0 === strpos( $show['words'][1]['tip'], 'Samaritan Pentateuch: ' ), 'the notes speak of the Samaritan text' );

// Verse numbers: the dataset counts as Hebrew Bibles do. Where English ones differ, most words must still agree (0.10.66).
$renumbered = array( 'genesis 32', 'exodus 8', 'exodus 22', 'leviticus 6', 'numbers 17', 'numbers 30', 'deuteronomy 13', 'deuteronomy 23', 'deuteronomy 29' );
foreach ( $renumbered as $name ) {
	[ $book, $c ] = explode( ' ', $name );
	$all          = 0;
	$changed      = 0;
	$data         = tbe_dss_chapter( $book, (int) $c );
	foreach ( TBE_Interlinear::chapter( $book, (int) $c )['v'] as $v => $line ) {
		$all += count( tbe_dss_parts( $line ) );
		foreach ( $data['v'][ $v ] ?? array() as $d ) {
			$changed += 'm' === $d['k'] ? $d['mt'][1] - $d['mt'][0] : 0;
		}
	}
	check( $changed < $all / 4, "$name: compared with the right verses ($changed of $all words differ in meaning)" );
}

// The view: every verse of the ESV has a cell, and the Hebrew is rebuilt whole.
$cells = 0;
$holes = array();
foreach ( $counts as $book => $n ) {
	for ( $c = 1; $c <= $n; $c++ ) {
		$column = tbe_sp_column( $book, $c );
		$cells += count( $column );
		foreach ( TBE_Bible::chapter( $book, $c ) as $verse ) {
			if ( ! isset( $column[ $verse['n'] ] ) || '<span class="tbe-sp"></span>' === $column[ $verse['n'] ] ) {
				$holes[] = "$book $c:{$verse['n']}";
			}
		}
	}
}
check( ! $holes && $cells > 5800, "every verse has its Samaritan cell ($cells) " . implode( ', ', array_slice( $holes, 0, 3 ) ) );
$run = static fn( string $book, int $c, int $v ): string => implode( ' ', array_column( tbe_sp_verse( TBE_Interlinear::chapter( $book, $c )['v'][ $v ], tbe_dss_chapter( $book, $c )['v'][ $v ] ?? array() ), 't' ) );
check( 'והיה בעברכם את הירדן תקימו את האבנים האלה אשר אנכי מצוה אתכם היום בהרגריזים ושדת אתם בשיד' === $run( 'deuteronomy', 27, 4 ), 'Deuteronomy 27:4 whole, with final letters' );
check( str_starts_with( $run( 'genesis', 32, 1 ), 'ויעקב הלך לדרכו' ), 'Genesis 32:1 is the verse English Bibles call so' );
check( str_starts_with( $run( 'numbers', 26, 1 ), 'ויהי אחר המגפה' ) && str_contains( $run( 'numbers', 26, 1 ), 'אלעזר' ), 'Numbers 26:1 has its first words, 25:19 in Hebrew Bibles' );
$gerizim = tbe_sp_column( 'deuteronomy', 27 )[4];
check( str_contains( $gerizim, '<mark class="tbe-sp__mark">בהרגריזים</mark>' ) && str_contains( $gerizim, 'Ebal' ), 'the difference is marked and the Masoretic words have their gloss' );
check( str_contains( tbe_sp_column( 'exodus', 30 )[1], '/bible/exodus/26/#v35' ) && 100 < str_word_count( $run( 'exodus', 26, 35 ), 0, implode( '', array_map( 'chr', range( 128, 255 ) ) ) ), 'the altar of incense stands after Exodus 26:35' );
check( str_contains( tbe_sp_column( 'deuteronomy', 34 )[2], 'does not have this verse' ), 'a verse the Samaritan text lacks says so' );
check( array() === tbe_sp_column( 'isaiah', 1 ) && array() === tbe_sp_column( 'joshua', 1 ), 'no Samaritan view outside the Pentateuch' );

echo $fail ? "\n$fail failed\n" : "\nall passed\n";
exit( $fail ? 1 : 0 );

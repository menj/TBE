<?php
/**
 * Self-test for the Biblical Difficulties database and the comparisons of the ancient texts of the Old Testament
 * (0.10.69: inc/difficulties.php, inc/text-comparisons.php, data/difficulties/, data/manuscripts/readings.json and
 * old-testament.json). Run: php tools/test_difficulties.php
 *
 * WordPress is stubbed; the texts are the bundled ones. The test checks that every quotation is in the passage it
 * stands under, word for word, that each entry gives both harmonies and critical responses, that kinds, sources,
 * variants and related entries resolve, that the Hebrew, Samaritan and Greek readings are in the bundled texts,
 * the prose rules and lengths, the filters, that every page renders, and the wiring. Exit code 0 on success.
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
foreach ( array( 'bible', 'septuagint', 'interlinear', 'dss', 'samaritan', 'manuscripts', 'text-comparisons', 'witnesses', 'gospels', 'gospel-tools', 'hubs', 'theology', 'filters', 'translations', 'passages', 'passage-page', 'evidence', 'difficulties', 'prophecies', 'lost-books', 'history', 'questions', 'lexicon', 'encyclopedia', 'search' ) as $file ) {
	require TBE_DIR . '/inc/' . $file . '.php';
}

$failures = 0;
function check( bool $ok, string $what ): void {
	global $failures;
	if ( ! $ok ) {
		++$failures;
		echo "FAIL  $what\n";
	}
}
$plain  = static fn( string $s ): string => mb_strtolower( trim( (string) preg_replace( '/\s+/u', ' ', str_replace( array( '’', '‘', '“', '”', '"', "'" ), '', strip_tags( $s ) ) ) ) );
$esv    = static function ( string $ref ) use ( $plain ): string {
	$p    = TBE_Bible::parse_reference( $ref );
	$text = '';
	foreach ( $p && $p['vstart'] ? TBE_Bible::chapter( $p['book'], $p['chapter'] ) ?: array() : array() as $v ) {
		if ( $v['n'] >= $p['vstart'] && $v['n'] <= $p['vend'] ) {
			$text .= $v['t'] . ' ';
		}
	}
	return $plain( $text );
};
$quotes = static function ( string $text ) use ( $plain ): array {
	preg_match_all( '/“([^”]+)”/u', $text, $m );
	return array_map( static fn( $q ) => rtrim( $plain( $q ), '.!,?' ), $m[1] );
};
$read   = static fn( string $f ): string => (string) file_get_contents( TBE_DIR . '/' . $f );
// The rules of the site's prose, for the three data files.
foreach ( array( 'difficulties/difficulties.json', 'manuscripts/old-testament.json', 'manuscripts/readings.json' ) as $file ) {
	$raw = $read( 'data/' . $file );
	check( ! str_contains( $raw, '—' ), "$file: no em dash" );
	check( ! preg_match( "/\\b(?:don|doesn|didn|isn|wasn|can|won|couldn|wouldn|aren|weren|hasn|haven)['’]t\\b|\\b(?:it|that|there)['’]s\\b/iu", $raw ), "$file: no contraction" );
	check( ! preg_match( '/Mohd|Elfie|Juferi|\bMENJ\b|\bIA\b/', $raw ), "$file: no name of the owner" );
}

// The difficulties.
$all    = TBE_Difficulties::all();
$labels = tbe_hub_labels();
$titles = array();
$quoted = 0;
// Quoted, and not the ESV of a passage of the entry: words of other versions, renderings of the Greek or Hebrew, and John 1:29.
$other = array( 'lamb of god', 'before', 'did not hear', 'in the passage about abiathar', 'did i not make myself known to them', 'father', 'first', 'known', 'chariots', 'had formed', 'formed', 'oregim', 'lahmi the brother of', 'bethlehemite', 'and was carried up into heaven', 'the son of barachiah', 'mount', 'site', 'fathered' );
check( count( $all ) >= 45 && count( $all ) === substr_count( $read( 'data/difficulties/difficulties.json' ), '"question"' ), 'every difficulty has an id of its own (' . count( $all ) . ')' );
check( null === TBE_Difficulties::get( 'none' ), 'no other name is a difficulty' );
foreach ( $all as $id => $d ) {
	$titles[] = $d['title'];
	check( (bool) preg_match( '/^[a-z0-9-]+$/', $id ) && mb_strlen( $d['summary'] ) <= 158 && mb_strlen( $d['title'] ) <= 42, "$id: address and lengths" );
	check( count( $d['passages'] ) >= 2 && $d['harmonies'] && $d['critics'] && '' !== $d['question'], "$id: passages, harmonies and critical responses" );
	check( $d['kinds'] && ! array_diff( $d['kinds'], array_keys( TBE_Difficulties::kinds() ) ), "$id: kinds" );
	check( isset( $labels['confidence'][ $d['assessment']['confidence'] ], $labels['reception'][ $d['assessment']['reception'] ] ), "$id: labels" );
	check( count( $d['passages'] ) === count( array_unique( TBE_Difficulties::refs( $d ) ) ), "$id: a passage stands once" );
	$every = '';
	foreach ( $d['passages'] as $row ) {
		$text   = $esv( $row['ref'] );
		$every .= $text . ' ';
		check( '' !== $text && '' !== $row['note'], "$id: {$row['ref']}" );
	}
	$rest = implode( ' ', array_merge( array_column( $d['harmonies'], 'text' ), array_column( $d['critics'], 'text' ), array_column( $d['variants'], 'note' ), array( $d['assessment']['text'], $d['summary'] ) ) );
	foreach ( $d['passages'] as $row ) {
		foreach ( $quotes( $row['note'] ) as $q ) {
			++$quoted;
			check( str_contains( $esv( $row['ref'] ), $q ) || in_array( $q, $other, true ), "$id: \"$q\" is in {$row['ref']}" );
		}
	}
	foreach ( $quotes( $rest ) as $q ) {
		check( str_contains( $every, $q ) || in_array( $q, $other, true ), "$id: \"$q\" is in one of its passages" );
	}
	foreach ( $d['variants'] as $variant ) {
		check( TBE_Manuscripts::has_page( $variant['passage'] ) && null !== TBE_Bible::parse_reference( $variant['ref'] ), "$id: variant {$variant['ref']}" );
	}
	foreach ( $d['related'] as $other_id ) {
		check( $other_id !== $id && null !== TBE_Difficulties::get( $other_id ), "$id: related $other_id" );
	}
	foreach ( $d['sources'] as $source ) {
		check( null !== TBE_Hubs::source( $source ), "$id: source $source" );
	}
	$view = tbe_view_difficulty( $d );
	check( 1 === substr_count( $view, '<h1' ) && substr_count( $view, 'tbe-hub__passage' ) === count( $d['passages'] ), "$id: renders every passage" );
	preg_match_all( '/ id="([^"]+)"/', $view, $m );
	check( count( $m[1] ) === count( array_unique( $m[1] ) ), "$id: ids are unique" );
	check( str_contains( tbe_difficulty_summary( $d ), TBE_Difficulties::url( $id ) ), "$id: the summary carries its address" );
}
check( count( $titles ) === count( array_unique( $titles ) ) && $quoted > 100, "titles are unique and $quoted quotations were checked" );
foreach ( array_keys( TBE_Difficulties::kinds() ) as $kind ) {
	$found = TBE_Difficulties::filter( tbe_difficulties_query( array( 'kind' => $kind ) ) );
	check( count( $found ) >= 10 && ! array_filter( $found, static fn( $d ) => ! in_array( $kind, $d['kinds'], true ) ), "the filter finds the $kind ones (" . count( $found ) . ')' );
}
check( array( 'the-death-of-judas' ) === array_keys( TBE_Difficulties::filter( tbe_difficulties_query( array( 'q' => 'hanged field' ) ) ) ), 'words find an entry' );
check( isset( TBE_Difficulties::for_chapter( 'acts', 7 )['seventy-or-seventy-five'], TBE_Difficulties::filter( tbe_difficulties_query( array( 'book' => 'acts' ) ) )['the-death-of-judas'] ), 'a chapter and a book find their entries' );
check( count( $all ) === count( TBE_Difficulties::filter( tbe_difficulties_query( array( 'kind' => 'nonsense' ) ) ) ), 'an unknown filter value is ignored' );
$index = tbe_view_difficulties( array() );
check( substr_count( $index, 'class="tbe-evidence__card"' ) === count( $all ) && 1 === substr_count( $index, '<h1' ), 'the index lists each entry once' );
check( str_contains( tbe_view_difficulties( array( 'q' => 'zzzz' ) ), 'No difficulty matches' ), 'an empty result says so' );
check( str_contains( tbe_difficulties_search_items( array( 'quirinius' ) ), '/difficulties/the-census-of-quirinius/' ) && '' === tbe_difficulties_search_items( array() ), 'the search finds a difficulty' );

// The readings of the New Testament.
$readings = json_decode( $read( 'data/manuscripts/readings.json' ), true )['readings'];
check( count( $readings ) >= 16, 'the readings read' );
foreach ( $readings as $id => $r ) {
	$passage = TBE_Manuscripts::passage( $id );
	check( null !== $passage && 'words' === $passage['kind'] && mb_strlen( $r['title'] ) <= 42, "$id: has a table" );
	check( ! array_filter( $r['sources'], static fn( $s ) => null === TBE_Hubs::source( $s ) ), "$id: sources" );
	$view = $passage ? tbe_view_manuscript_passage( $passage ) : '';
	check( str_contains( $view, 'Which reading is older?' ) && str_contains( $view, esc_html( $r['reading'] ) ) && ! str_contains( $view, 'print these words in brackets' ), "$id: the page names the reading and gives the reasons" );
}
$state = static fn( string $id, string $ms ): string => (string) ( TBE_Manuscripts::passage( $id )['mss'][ $ms ]['s'] ?? '' );
check( 'p' === $state( 'john-1-18', 'P66' ) && 'p' === $state( 'john-1-18', 'P75' ) && 'p' === $state( 'john-1-18', '03' ) && 'a' === $state( 'john-1-18', '02' ), 'John 1:18: the papyri and Vaticanus have God, Alexandrinus has Son' );
check( ! array_filter( TBE_Manuscripts::passage( 'matthew-27-16-17' )['mss'], static fn( $m ) => 'a' !== $m['s'] ), 'Matthew 27:16-17: no early copy has Jesus Barabbas' );
check( 'p' === $state( 'acts-20-28', '01' ) && 'a' === $state( 'acts-20-28', '02' ), 'Acts 20:28: a word divided at the end of a line is read whole' );
check( str_contains( tbe_view_manuscript_passage( TBE_Manuscripts::passage( 'john-1-18' ) ), '/evidence/no-one-has-seen-god/' ), 'a variant links to the studies that read its verse' );

// The comparisons of the Old Testament's texts, against the texts the theme carries.
$letters = static fn( string $s ): string => (string) preg_replace( '/[^א-ת]/u', '', strtr( $s, array_combine( array( 'ך', 'ם', 'ן', 'ף', 'ץ' ), array( 'כ', 'מ', 'נ', 'פ', 'צ' ) ) ) );
$json    = static fn( string $f ): array => is_readable( TBE_DIR . '/' . $f ) ? json_decode( (string) file_get_contents( TBE_DIR . '/' . $f ), true ) : array();
$names   = TBE_Comparisons::witnesses();
$proved  = 0;
check( count( TBE_Comparisons::all() ) >= 18 && null !== TBE_Comparisons::get( 'deuteronomy-32-8' ) && null !== TBE_Comparisons::get( 'psalm-22-16' ), 'the comparisons read, with Deuteronomy 32:8 and Psalm 22:16' );
foreach ( TBE_Comparisons::all() as $id => $c ) {
	$p = TBE_Bible::parse_reference( $c['ref'] );
	check( $p && '' !== $esv( $c['ref'] ) && mb_strlen( $c['summary'] ) <= 158 && mb_strlen( $c['title'] ) <= 42 && count( $c['readings'] ) >= 2, "$id: verse, lengths and readings" );
	check( ! array_filter( $c['sources'], static fn( $s ) => null === TBE_Hubs::source( $s ) ), "$id: sources" );
	$verses = $json( "data/interlinear/{$p['book']}/{$p['chapter']}.json" )['v'];
	$hebrew = $letters( implode( '', array_column( $verses[ (string) $p['vstart'] ] ?? $verses[ $p['vstart'] - 1 ], 0 ) ) );
	$sp     = $letters( implode( ' ', array_column( $json( "data/sp/{$p['book']}/{$p['chapter']}.json" )['v'][ (string) $p['vstart'] ] ?? array(), 'ds' ) ) );
	$scroll = $letters( implode( '', array_column( $json( "data/dss/{$p['book']}/{$p['chapter']}.json" )['v'][ (string) $p['vstart'] ] ?? array(), 'ds' ) ) );
	$lxx    = TBE_Septuagint::for_esv( $p['book'], $p['chapter'] );
	$greek  = $lxx ? wp_json( $json( "data/lxx/{$lxx[0]}.json" )['chapters'][ $lxx[1] - 1 ] ) : '';
	foreach ( $c['readings'] as $r ) {
		$who = array_column( $r['witnesses'], 'w' );
		check( $who && ! array_diff( $who, array_keys( $names ) ), "$id: witnesses" );
		if ( 'he' === $r['lang'] && in_array( 'mt', $who, true ) ) {
			++$proved;
			check( str_contains( $hebrew, $letters( $r['original'] ) ), "$id: {$r['original']} is in the Hebrew text" );
		} elseif ( 'he' === $r['lang'] && in_array( 'sp', $who, true ) && 'genesis-4-8' !== $id ) {
			++$proved;
			check( str_contains( $sp, $letters( $r['original'] ) ), "$id: {$r['original']} is in the Samaritan text" );
		}
		if ( 'grc' === $r['lang'] && in_array( 'lxx', $who, true ) ) {
			++$proved;
			check( str_contains( $greek, $r['original'] ), "$id: {$r['original']} is in the Greek text" );
		}
		if ( 'isaiah-53-11' === $id && array( 'dss' ) === $who ) {
			check( str_contains( $scroll, 'אור' ), "$id: the scroll has the word light" );
		}
	}
	$view = tbe_view_comparison( $c );
	check( 1 === substr_count( $view, '<h1' ) && str_contains( $view, 'tbe-compared__table' ) && str_contains( $view, 'Which reading is older?' ), "$id: renders" );
	preg_match_all( '/ id="([^"]+)"/', $view, $m );
	check( count( $m[1] ) === count( array_unique( $m[1] ) ), "$id: ids are unique" );
}
check( $proved >= 25, "$proved readings were found in the texts the theme carries" );
function wp_json( array $data ): string {
	return (string) json_encode( $data, JSON_UNESCAPED_UNICODE ); // phpcs:ignore WordPress.WP.AlternativeFunctions
}
// The years from Adam to the flood, as Genesis 5:3 gives them.
$years = array(
	1656 => array( 130, 105, 90, 70, 65, 162, 65, 187, 182, 500, 100 ),
	1307 => array( 130, 105, 90, 70, 65, 62, 65, 67, 53, 500, 100 ),
	2242 => array( 230, 205, 190, 170, 165, 162, 165, 167, 188, 500, 100 ),
);
foreach ( $years as $sum => $each ) {
	check( array_sum( $each ) === $sum && str_contains( implode( ' ', TBE_Comparisons::get( 'genesis-5-3' )['paras'] ), number_format( $sum ) ), "the years to the flood: $sum" );
}

// The wiring.
$routes = $read( 'inc/routes.php' );
check( str_contains( $routes, "'^difficulties/?$'" ) && str_contains( $routes, "'^difficulties/([a-z0-9-]+)/?$'" ), 'the routes answer the database and its pages' );
check( strpos( $routes, "'^manuscripts/hebrew/([a-z0-9-]+)/?$'" ) < strpos( $routes, "'^manuscripts/([a-z0-9-]+)/?$'" ), 'the comparisons are matched before the passages' );
check( str_contains( $read( 'functions.php' ), "'difficulties'" ) && str_contains( $read( 'functions.php' ), "'text-comparisons'" ), 'the loader has both files' );
check( str_contains( $read( 'inc/enqueue.php' ), 'assets/css/difficulties.css' ) && ! preg_match( '/#[0-9a-f]{3,8}\b/i', $read( 'assets/css/difficulties.css' ) ), 'the styles load and take their colours from the scheme' );
check( str_contains( $read( 'parts/footer.html' ), '/difficulties/' ) && str_contains( $read( 'templates/front-page.html' ), '/difficulties/' ) && str_contains( $read( 'inc/site-links.php' ), "'difficulties'" ), 'the footer and the home page link to it' );

echo $failures ? "\n$failures failed\n" : 'ok  ' . count( $all ) . ' difficulties, ' . count( $readings ) . ' readings, ' . count( TBE_Comparisons::all() ) . " comparisons\n";
exit( $failures ? 1 : 0 );

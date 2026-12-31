<?php
/**
 * Self-test for the reading plans (0.12.0: inc/plans.php, data/plans/plans.json).
 * Run: php tools/test_plans.php
 *
 * WordPress is stubbed; the texts are the bundled ones. The test checks that every passage is in the bundled ESV, that
 * every study a plan points to exists, the prose rules and lengths, that quoted words are in the passages, that the
 * pages render with and without the notebook, the search, and the wiring. Exit code 0 on success.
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
function wp_kses_post( $s ) {
	return (string) $s; }
function home_url( $p = '' ) {
	return 'https://thebible.exposed' . $p; }
function add_filter() {}
function add_action() {}
function add_shortcode() {}
function apply_filters( $hook, $value ) {
	return $value; }
$notebook = true;
function tbe_notebook_on() {
	return $GLOBALS['notebook']; }
function tbe_notebook_url() {
	return home_url( '/notebook/' ); }
foreach ( array( 'bible', 'septuagint', 'samaritan', 'manuscripts', 'gospels', 'hubs', 'theology', 'passages', 'evidence', 'difficulties', 'search', 'plans' ) as $file ) {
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
$raw = (string) file_get_contents( TBE_DIR . '/data/plans/plans.json' );
check( ! str_contains( $raw, '—' ), 'no em dash' );
check( ! preg_match( "/\\b(?:don|doesn|didn|isn|wasn|can|won|couldn|wouldn|aren|weren|hasn|haven)['’]t\\b|\\b(?:it|that|there)['’]s\\b/iu", $raw ), 'no contraction' );
check( ! preg_match( '/Mohd|Elfie|Juferi|\bMENJ\b|\bIA\b/', $raw ), 'no name of the owner' );
check( 'pending' === json_decode( $raw, true )['review'], 'the texts wait for the owner to read them' );

/** The bundled words of a passage: whole chapters where no verse is named. */
$esv = static function ( string $ref ): string {
	$p    = TBE_Bible::parse_reference( $ref );
	$text = '';
	foreach ( $p ? TBE_Bible::chapter( $p['book'], $p['chapter'] ) ?: array() : array() as $v ) {
		if ( ! $p['vstart'] || ( $v['n'] >= $p['vstart'] && $v['n'] <= $p['vend'] ) ) {
			$text .= $v['t'] . ' ';
		}
	}
	return mb_strtolower( strip_tags( $text ) );
};

$plans = TBE_Plans::all();
$count = 0;
check( count( $plans ) === substr_count( $raw, '"question"' ) && count( $plans ) >= 10, 'every plan has an id of its own (' . count( $plans ) . ')' );
foreach ( $plans as $id => $plan ) {
	check( (bool) preg_match( '/^[a-z][a-z-]+$/', $id ) && 'constructor' !== $id && mb_strlen( $plan['title'] ) <= 45, "$id: address and title" );
	check( mb_strlen( $plan['summary'] ) >= 60 && mb_strlen( $plan['summary'] ) <= 158 && str_ends_with( $plan['question'], '?' ), "$id: summary and question" );
	check( count( $plan['readings'] ) >= 5 && count( $plan['readings'] ) <= 12 && count( $plan['readings'] ) === count( array_unique( array_column( $plan['readings'], 'title' ) ) ), "$id: a short list, each with its own title" );
	foreach ( $plan['readings'] as $reading ) {
		++$count;
		$every = '';
		foreach ( $reading['refs'] as $ref ) {
			$text   = $esv( $ref );
			$every .= $text;
			check( '' !== $text, "$id: $ref is in the bundled Bible" );
		}
		preg_match_all( '/“([^”]+)”/u', $reading['look'], $m );
		foreach ( $m[1] as $quote ) {
			check( str_contains( $every, mb_strtolower( $quote ) ), "$id: \"$quote\" is in its passage" );
		}
		check( mb_strlen( $reading['look'] ) >= 20 && mb_strlen( $reading['look'] ) <= 200, "$id: {$reading['title']}: one thing to look for" );
		check( ! isset( $reading['study'] ) || null !== tbe_plan_study( $reading['study'] ), "$id: study " . ( $reading['study'] ?? '' ) );
	}
	foreach ( $plan['studies'] as $path ) {
		check( null !== tbe_plan_study( $path ), "$id: study $path" );
	}

	$html = tbe_view_plan( $plan );
	check( substr_count( $html, 'data-tbe-done="' ) === count( $plan['readings'] ) && str_contains( $html, 'data-tbe-plan="' . $id . '"' ), "$id: a box for every reading" );
	check( substr_count( $html, 'class="tbe-plan__done" hidden' ) === count( $plan['readings'] ), "$id: the boxes wait for the script" );
	check( ! preg_match( '/<a href="">|href="https:\/\/thebible\.exposed\/bible\/\/"/', $html ), "$id: no empty link" );
}
check( null === tbe_plan_study( 'christology/no-such-study' ) && null === tbe_plan_study( '' ) && null === TBE_Plans::get( 'no-such-plan' ), 'what does not exist is not linked' );
check( $count >= 80, "$count readings" );

$list = tbe_view_plans();
foreach ( array_keys( $plans ) as $id ) {
	check( str_contains( $list, 'href="' . TBE_Plans::url( $id ) . '"' ) && str_contains( $list, 'data-tbe-plan-count="' . $id . '"' ), "$id is in the list" );
}
$notebook = false;
check( ! str_contains( tbe_view_plans(), '/notebook/' ) && ! str_contains( tbe_view_plan( $plans['one-god'] ), 'data-tbe-done' ), 'without the notebook there is nothing to tick' );
check( str_contains( tbe_plan_search_items( array( 'Hagar' ) ), 'abraham-and-his-sons' ) && '' === tbe_plan_search_items( array() ), 'the search finds a plan' );

// The wiring.
foreach ( array(
	'functions.php'             => "'plans', 'notebook'",
	'inc/routes.php'            => "'^reading-plans/([a-z-]+)/?$'",
	'inc/reader.php'            => "case 'plan':",
	'inc/seo.php'               => "'plans'              =>",
	'inc/seo.php '              => "\$request['plan']['summary']",
	'inc/schema.php'            => "array( 'plans', 'plan' )",
	'inc/enqueue.php'           => "array( 'plans', 'plan' )",
	'inc/site-map.php'          => 'TBE_Plans::url( (string) $id )',
	'inc/site-links.php'        => "'reading-plans'",
	'inc/hubs.php'              => 'tbe_plan_search_items( $terms )',
	'inc/featured.php'          => "'plan'               => 'plans'",
	'templates/front-page.html' => 'href="/reading-plans/"',
	'parts/footer.html'         => 'href="/reading-plans/"',
) as $file => $needle ) {
	check( str_contains( (string) file_get_contents( TBE_DIR . '/' . trim( $file ) ), $needle ), "$file is wired" );
}

echo $failures ? "$failures failure(s)\n" : 'ok: ' . count( $plans ) . " reading plans, $count readings\n";
exit( $failures ? 1 : 0 );

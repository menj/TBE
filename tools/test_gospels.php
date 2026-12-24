<?php
/**
 * Self-test for the Gospel parallels (0.10.49: inc/gospels.php, data/gospels/). Run: php tools/test_gospels.php
 *
 * WordPress is stubbed; the Bible text is the bundled ESV. The test checks the table against the ESV (every
 * reference inside its chapter), the counts of shared Greek words on a known passage, every quotation in the
 * notes against the ESV word for word, the house rules of the notes' prose, that the index and every passage page
 * render with their columns and credit, the chapter note, and that the routes, reader, Sources page, site map,
 * sitemap, SEO, schema and styles name the section. Exit code 0 on success.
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
function _n( $one, $many, $n ) {
	return 1 === (int) $n ? $one : $many; }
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
function add_action() {}
function sanitize_key( $s ) {
	return preg_replace( '/[^a-z0-9_-]/', '', strtolower( (string) $s ) ); }
function add_query_arg( $args, $url ) {
	return $url . '?' . http_build_query( $args ); }
function home_url( $p = '' ) {
	return 'https://thebible.exposed' . $p; }
final class TBE_Bible { // phpcs:ignore
	public static function book( string $slug ): ?array {
		$names = array(
			'matthew'  => 'Matthew',
			'mark'     => 'Mark',
			'luke'     => 'Luke',
			'john'     => 'John',
			'1-samuel' => '1 Samuel',
		);
		return isset( $names[ $slug ] ) ? array(
			'slug' => $slug,
			'name' => $names[ $slug ],
		) : null;
	}
	public static function chapter( string $slug, int $chapter ): ?array {
		$file = TBE_DIR . "/data/esv/$slug/$chapter.json";
		return is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true )['verses'] : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	public static function jps(): array {
		return array(); }
	public static function url( ?string $slug = null, ?int $chapter = null, ?int $verse = null ): string {
		return home_url( '/bible/' . ( $slug ? $slug . '/' . ( $chapter ? $chapter . '/' . ( $verse ? '#v' . $verse : '' ) : '' ) : '' ) );
	}
	public static function label( string $slug, int $chapter, int $vstart = 0, int $vend = 0 ): string {
		$b = self::book( $slug );
		return ( $b ? $b['name'] : $slug ) . ' ' . $chapter . ( $vstart ? ':' . $vstart . ( $vend > $vstart ? '–' . $vend : '' ) : '' );
	}
}
require_once dirname( __DIR__ ) . '/inc/pictures.php';
require __DIR__ . '/../inc/manuscripts.php';
require __DIR__ . '/../inc/text-comparisons.php';
require __DIR__ . '/../inc/witnesses.php';
require __DIR__ . '/../inc/translations.php';
require __DIR__ . '/../inc/compare.php';
require __DIR__ . '/../inc/gospels.php';
require __DIR__ . '/../inc/gospel-tools.php';

$fail = 0;
function check( $ok, $label ) {
	global $fail;
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $label . "\n";
	$fail += $ok ? 0 : 1;
}

// The table.
$all = TBE_Gospels::passages();
check( 366 === count( $all ) && 18 === count( TBE_Gospels::sections() ), 'the table holds 366 passages in 18 sections (' . count( $all ) . ')' );
check( count( $all ) === count( (array) TBE_Gospels::data()['passages'] ), 'every passage id is unique' );
$bad = array();
foreach ( $all as $id => $p ) {
	if ( ! preg_match( '/^\d+-[a-z0-9-]+$/', (string) $id ) || ! isset( TBE_Gospels::sections()[ (int) $p['section'] ] ) || ! $p['refs'] ) {
		$bad[] = $id;
	}
	foreach ( $p['refs'] as $book => $r ) {
		foreach ( (array) $r['ranges'] as [ $c1, $v1, $c2, $v2 ] ) {
			$first = TBE_Bible::chapter( $book, $c1 );
			$last  = TBE_Bible::chapter( $book, $c2 );
			if ( ! $first || ! $last || $v2 > max( array_column( $last, 'n' ) ) || $v1 < 1 || array( $c2, $v2 ) < array( $c1, $v1 ) ) {
				$bad[] = "$id $book";
			}
		}
	}
}
check( ! $bad, 'every passage has a section and every reference lies inside its ESV chapter' . ( $bad ? ': ' . implode( ', ', array_slice( $bad, 0, 5 ) ) : '' ) );
$paralytic = $all['43-the-healing-of-the-paralytic'] ?? array();
check( 202 === ( $paralytic['words']['mark'] ?? 0 ) && 99 === ( $paralytic['shared']['matthew-mark'] ?? 0 ) && 137 === ( $paralytic['shared']['mark-luke'] ?? 0 ), 'the paralytic: Mark has 202 Greek words, Matthew shares 99 of them, Luke 137' );
check( array( '92-the-healing-of-the-paralytic' ) === ( $paralytic['also'] ?? null ), 'a passage the table lists twice points to its other place' );
check( 'Mark 11:11; 11:15–17' === TBE_Gospels::label( $all['271-jesus-in-jerusalem-cleansing-the-temple-return-to-bethany'], 'mark' ) && '6:6b–13' === TBE_Gospels::ref( $all['142-commissioning-the-twelve'], 'mark' ), 'references read as a reader writes them' );

// The notes.
$notes = (array) json_decode( (string) file_get_contents( TBE_DIR . '/data/gospels/notes.json' ), true )['notes']; // phpcs:ignore WordPress.WP.AlternativeFunctions
check( count( $notes ) >= 15, 'the notes read (' . count( $notes ) . ')' );
$keys = array_map( array( 'TBE_Gospels', 'key' ), $all );
foreach ( $notes as $i => $note ) {
	foreach ( (array) $note['passages'] as $key ) {
		check( in_array( $key, $keys, true ), "note $i is filed under a passage of the table: $key" );
	}
	foreach ( (array) $note['quotes'] as $q ) {
		preg_match( '/^([a-z0-9-]+) (\d+):(\d+)$/', (string) $q['ref'], $m );
		$verse = $m ? array_values( array_filter( (array) TBE_Bible::chapter( $m[1], (int) $m[2] ), static fn( $v ) => (int) $v['n'] === (int) $m[3] ) ) : array();
		if ( ! $verse || false === strpos( (string) $verse[0]['t'], (string) $q['text'] ) ) {
			check( false, 'quotation is the ESV word for word: ' . $q['ref'] . ' “' . $q['text'] . '”' );
		}
	}
	$prose = $note['head'] . ' ' . $note['text'];
	if ( preg_match( '/n[’\']t\b|[’\'](?:re|ve|ll|d)\b|—|\b(?:Islam|Muslim|Qur|Quran|Allah)/u', $prose, $hit ) ) {
		check( false, "note $i keeps the house rules (no contraction, em dash or Islamic claim): " . $hit[0] );
	}
}
check( true, 'every quotation in the notes is the bundled ESV word for word, and the prose keeps the house rules' );
$rich = $all['254-the-rich-young-man'];
check( 1 === count( TBE_Gospels::notes( $rich ) ) && count( TBE_Gospels::notes( $all['95-jairus-daughter-and-the-woman-with-a-hemorrhage'] ) ) === count( TBE_Gospels::notes( $all['138-jairus-daughter-and-the-woman-with-a-hemorrhage'] ) ), 'a note shows on every place the table lists its passage' );

// The pages.
$index = tbe_view_gospels();
check( false !== strpos( $index, '<h1 class="tbe-title">Gospel parallels</h1>' ) && substr_count( $index, 'https://thebible.exposed/parallels/' ) >= 366, 'the index lists every passage' );
check( 18 === substr_count( $index, 'id="section-' ) && false !== strpos( $index, 'STEPBible' ) && false !== strpos( $index, 'How the shared words are counted' ), 'the index has its sections, the credit and the method' );
check( substr_count( $index, 'tbe-gospels__flag' ) >= 15, 'the index marks the passages where the Gospels disagree' );
foreach ( $all as $id => $p ) {
	$html = tbe_view_gospel_passage( $p );
	if ( false === strpos( $html, '<h1 class="tbe-title">' . esc_html( $p['title'] ) . '</h1>' ) || count( TBE_Gospels::books_of( $p ) ) !== substr_count( $html, '<section class="tbe-gospels__col ' ) || false === strpos( $html, 'STEPBible' ) ) {
		check( false, 'passage page renders: ' . $id );
	}
	if ( TBE_Gospels::notes( $p ) && false === strpos( $html, 'Where the Gospels differ' ) ) {
		check( false, 'passage page shows its notes: ' . $id );
	}
}
check( true, 'every passage page renders with its title, one column per Gospel and the credit' );
$page = tbe_view_gospel_passage( $rich );
check( false !== strpos( $page, 'No one is good except God alone.' ) && false !== strpos( $page, 'Why do you ask me about what is good?' ) && false !== strpos( $page, 'Matthew changes the question' ), 'the rich young man: Mark’s and Matthew’s words side by side, with the note' );
check( false !== strpos( $page, '<th scope="row">Matthew and Mark</th><td>88</td><td>69% of Matthew’s 127, 77% of Mark’s 114</td>' ), 'the shared words table gives each pair its count and shares' );
check( false !== strpos( tbe_view_gospel_passage( $all['361-the-short-ending-of-mark'] ), '/manuscripts/mark-16-9-20/' ), 'the shorter ending of Mark points to the manuscripts' );
$tomb = tbe_view_gospel_passage( $all['352-the-women-at-the-tomb'] );
check( false === strpos( $tomb, '[[' ) && false !== strpos( $tomb, 'they said nothing to anyone' ), 'the ESV’s section marks are taken out of the text' );
$first = tbe_view_gospel_passage( reset( $all ) );
check( false === strpos( $first, 'rel="prev"' ) && false !== strpos( $first, 'rel="next"' ), 'the first passage has a next link and no previous one' );
check( false !== strpos( tbe_gospels_chapter_note( 'mark', 10 ), 'The Rich Young Man' ) && '' === tbe_gospels_chapter_note( 'acts', 1 ), 'the chapter note lists the passages of a Gospel chapter, and only of a Gospel' );

// The wiring.
$read = static fn( $f ) => (string) file_get_contents( TBE_DIR . '/' . $f ); // phpcs:ignore WordPress.WP.AlternativeFunctions
check( false !== strpos( $read( 'inc/routes.php' ), "'^parallels/?$'" ) && false !== strpos( $read( 'inc/routes.php' ), "'^parallels/([a-z0-9-]+)/?$'" ), 'the routes answer /parallels/ and each passage' );
check( false !== strpos( $read( 'inc/routes.php' ), "tbe_seo_clip( (string) \$request['passage']['title'], 38 )" ), 'a passage title keeps 38 characters, so with " | The Bible Exposed" it stays under 60' );
check( false !== strpos( $read( 'inc/reader.php' ), 'tbe_view_gospel_passage(' ) && false !== strpos( $read( 'inc/reader.php' ), 'tbe_gospels_chapter_note(' ) && false !== strpos( $read( 'inc/reader.php' ), "esc_html__( 'Gospel parallels', 'tbe-child' ) . '</h2>" ), 'the reader shows the pages and the chapter note, and the Sources page has the section' );
$named = array_filter( array( 'inc/gospels.php', 'inc/reader.php', 'data/gospels/parallels.json', 'data/gospels/notes.json', 'tools/build_parallels.py', 'readme.txt', 'README.md', 'SSOT.md', 'CHANGELOG.md', 'UPGRADING.md' ), static fn( $f ) => false !== stripos( $read( $f ), 'gospel' . 'parallels' ) );
check( ! $named, 'the source of the tables is named nowhere (owner decision, 18 December 2026)' . ( $named ? ': ' . implode( ', ', $named ) : '' ) );
check( false !== strpos( $read( 'functions.php' ), "'gospels'" ), 'functions.php loads inc/gospels.php' );
check( false !== strpos( $read( 'inc/site-map.php' ), 'TBE_Gospels::passages()' ) && false !== strpos( $read( 'inc/site-map.php' ), "TBE_Gospels::url(), __( 'Gospel parallels'" ), 'the sitemap lists every passage and the site map links the section' );
check( false !== strpos( $read( 'inc/seo.php' ), "case 'gospel':" ) && false !== strpos( $read( 'inc/schema.php' ), "'gospel' === \$request['view']" ), 'the SEO description and the structured data know the pages' );
check( false !== strpos( $read( 'inc/enqueue.php' ), 'assets/css/gospels.css' ) && is_readable( TBE_DIR . '/assets/css/gospels.css' ), 'the pages load their own stylesheet' );
check( ! preg_match( '/n[’\']t\b|—/u', $read( 'inc/gospels.php' ) ), 'the page text keeps the house rules' );

echo $fail ? "\n$fail failed\n" : "\nall passed\n";
exit( $fail ? 1 : 0 );

<?php
/**
 * Checks the featured pictures: inc/featured.php and data/featured.json (0.10.76). Run: php tools/test_featured.php
 *
 * @package tbe-child
 */

// Run from the command line only: on a web server this file does nothing.
if ( 'cli' !== PHP_SAPI ) {
	exit;
}

define( 'ABSPATH', __DIR__ . '/' );
define( 'TBE_DIR', dirname( __DIR__ ) );
define( 'TBE_URI', 'https://example.test/theme' );
function esc_html( $s ) {
	return htmlspecialchars( (string) $s, ENT_QUOTES );
}
function esc_attr( $s ) {
	return esc_html( $s );
}
function esc_url( $s ) {
	return (string) $s;
}
function esc_html__( $s ) {
	return $s;
}
function wp_strip_all_tags( $s ) {
	return trim( strip_tags( (string) $s ) );
}
function add_action() {}
function add_filter() {}
function home_url( $p = '' ) {
	return 'https://example.test' . $p;
}
function untrailingslashit( $s ) {
	return rtrim( $s, '/' );
}
function tbe_setting( $key ) {
	return $GLOBALS['on'];
}
/** The books, from the theme's own list. */
class TBE_Bible {
	public static function book( $slug ) {
		foreach ( (array) json_decode( (string) file_get_contents( TBE_DIR . '/data/books.json' ), true ) as $book ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local file.
			if ( $book['slug'] === $slug ) {
				return $book;
			}
		}
		return null;
	}
}
$GLOBALS['on'] = 1;
require TBE_DIR . '/inc/featured.php';

$failed = 0;
$check  = static function ( string $what, bool $ok ) use ( &$failed ) {
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $what . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Command-line output.
	$failed += $ok ? 0 : 1;
};

$listed  = (array) json_decode( (string) file_get_contents( TBE_DIR . '/data/featured.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local file.
$museums = array(
	'The Metropolitan Museum of Art' => 'https://www.metmuseum.org/',
	'The Cleveland Museum of Art'    => 'https://clevelandart.org/',
);
$check( 'every picture in the list has its file', $listed && array_keys( $listed ) === array_keys( tbe_featured_pictures() ) );
$weight = 0;
foreach ( $listed as $id => $p ) {
	$base  = TBE_DIR . '/assets/img/featured/' . $id;
	$sizes = array();
	foreach ( array( '.jpg', '-800.webp', '-480.webp' ) as $end ) {
		$size    = is_file( $base . $end ) ? getimagesize( $base . $end ) : array( 0, 0 );
		$sizes[] = $size[0] . 'x' . $size[1];
		$weight += is_file( $base . $end ) ? filesize( $base . $end ) : 0;
	}
	$check( $id . ': three files, each at its size, the largest under 400 KB', array( '1200x630', '800x420', '480x252' ) === $sizes && filesize( $base . '.jpg' ) < 400000 );
	$check( $id . ': free to use, and credited to its museum', 'CC0' === $p['license'] && isset( $museums[ $p['museum'] ] ) && str_starts_with( $p['page'], $museums[ $p['museum'] ] ) );
	$check( $id . ': a caption and its own alt text, plainly worded', strlen( $p['caption'] ) > 20 && strlen( $p['alt'] ) > 20 && $p['caption'] !== $p['alt'] && ! preg_match( "/—|'/u", $p['caption'] . $p['alt'] ) && str_ends_with( $p['alt'], '.' ) );
	$html = tbe_featured_figure( $id );
	$check( $id . ': prints its caption, alt text and credit', str_contains( $html, esc_html( $p['caption'] ) ) && str_contains( $html, 'alt="' . esc_attr( $p['alt'] ) . '"' ) && str_contains( $html, 'from <a href="' . $p['page'] . '"' ) );
}
$check( 'all of them together are under 12 MB', $weight < 12000000 );
$check( 'no file without an entry', count( (array) glob( TBE_DIR . '/assets/img/featured/*' ) ) === 3 * count( $listed ) );
$check( 'a picture that is not there prints nothing', '' === tbe_featured_figure( 'nothing' ) );

foreach ( array(
	'genesis'       => 'law',
	'deuteronomy'   => 'law',
	'joshua'        => 'history',
	'esther'        => 'history',
	'job'           => 'poetry',
	'song-of-songs' => 'poetry',
	'isaiah'        => 'prophets',
	'malachi'       => 'prophets',
	'matthew'       => 'gospel-books',
	'acts'          => 'gospel-books',
	'romans'        => 'letters',
	'revelation'    => 'letters',
	'nothing'       => '',
) as $slug => $id ) {
	if ( '' === $id || TBE_Bible::book( $slug ) ) {
		$check( $slug . ': takes ' . ( '' !== $id ? $id : 'no picture' ), tbe_featured_book( $slug ) === $id );
	}
}

// Every view that carries a banner has a picture, and the reading pages carry none.
$sections = array( 'books', 'interlinear-index', 'lexicon', 'manuscripts', 'difficulties', 'prophecies', 'lost-books', 'councils', 'creeds', 'movements', 'doctrine', 'fathers', 'authors', 'canon', 'second-temple', 'gospels', 'words', 'evidence', 'questions', 'credits', 'which-bible', 'theology', 'concordance', 'word-frequency', 'encyclopedia', 'lxx', 'compare', 'index' );
foreach ( $sections as $section ) {
	[ $id, $how ] = tbe_featured_for( array( 'view' => $section ) );
	$check( $section . ': a banner', isset( $listed[ $id ] ) && 'full' === $how );
}
foreach ( array( 'difficulty', 'prophecy', 'council', 'father', 'author', 'movement', 'evidence-page', 'words-page', 'theology-section', 'further-book', 'manuscripts-hebrew', 'lxx-book', 'witness', 'comparison', 'narrative', 'gospel' ) as $inside ) {
	[ $id, $how ] = tbe_featured_for( array( 'view' => $inside ) );
	$check( $inside . ': a slim banner', isset( $listed[ $id ] ) && 'slim' === $how );
}
foreach ( (array) glob( TBE_DIR . '/data/hubs/*.json' ) as $file ) {
	$hub = (array) json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local file.
	if ( isset( $hub['academic'] ) ) {
		$check( basename( $file, '.json' ) . ': the hub has a picture', isset( $listed[ basename( $file, '.json' ) ] ) );
	}
}
foreach ( array( 'manuscript', 'interlinear', 'lexicon-entry', 'encyclopedia-entry', 'lxx-chapter', 'further-chapter' ) as $reading ) {
	[ $id, $how ] = tbe_featured_for( array( 'view' => $reading ) );
	$check( $reading . ': no banner, but a picture for a shared link', isset( $listed[ $id ] ) && 'share' === $how );
}
foreach ( array( 'missing', 'search', 'sitemap' ) as $bare ) {
	$check( $bare . ': no picture', ! isset( $listed[ tbe_featured_for( array( 'view' => $bare ) )[0] ] ) );
}

// The tiles of the home page.
$home  = (string) file_get_contents( TBE_DIR . '/templates/front-page.html' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local file.
$tiles = tbe_featured_tiles( $home );
$check( 'every section tile of the home page has its picture', substr_count( $tiles, 'class="tbe-tile__img"' ) === preg_match_all( '#class="tbe-tile" href="(?!/bible/[a-z]+/\d)#', $home ) );
$check( 'the tiles keep their words', wp_strip_all_tags( $tiles ) === wp_strip_all_tags( $home ) );
$GLOBALS['on'] = 0;
$check( 'the switch takes the pictures away', tbe_featured_tiles( $home ) === $home && '' === tbe_featured_banner() && null === tbe_featured_share() );

echo $failed ? "\n$failed failed\n" : "\nAll featured picture checks pass\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Command-line output.
exit( $failed ? 1 : 0 );

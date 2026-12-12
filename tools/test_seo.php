<?php
/**
 * Self-test for inc/seo.php (0.10.39): titles, descriptions, canonicals, robots and sharing tags on the theme's
 * pages and on WordPress's own, with no SEO plugin and with Rank Math in charge. WordPress is stubbed.
 * Run: php tools/test_seo.php. Exit code 0 on success.
 *
 * @package tbe-child
 */

// Run from the command line only: on a web server this file does nothing.
if ( 'cli' !== PHP_SAPI ) {
	exit;
}

define( 'ABSPATH', __DIR__ . '/' );
define( 'TBE_DIR', dirname( __DIR__ ) );

$GLOBALS['ctx']     = array();
$GLOBALS['filters'] = array();
$GLOBALS['request'] = null;
$GLOBALS['wp']      = (object) array( 'request' => '' );

function __( $s ) {
	return $s; }
function _n( $one, $many, $n ) {
	return 1 === (int) $n ? $one : $many; }
function esc_attr( $s ) {
	return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_url( $s ) {
	return (string) $s; }
function wp_strip_all_tags( $s ) {
	return trim( strip_tags( (string) $s ) ); }
function home_url( $p = '' ) {
	return 'https://thebible.exposed' . $p; }
function user_trailingslashit( $p ) {
	return '/' . trim( $p, '/' ) . '/'; }
function get_bloginfo( $k ) {
	return array(
		'name'        => 'The Bible Exposed',
		'description' => 'Every book, every word.',
		'language'    => 'en-GB',
	)[ $k ] ?? ''; }
function add_filter( $hook, $cb, $prio = 10 ) {
	$GLOBALS['filters'][ $hook ][] = $cb; }
function add_action( $hook, $cb, $prio = 10 ) {
	add_filter( $hook, $cb, $prio ); }
function remove_action() {}
function apply_filters( $hook, $value ) {
	foreach ( $GLOBALS['filters'][ $hook ] ?? array() as $cb ) {
		$value = $cb( $value );
	}
	return $value;
}
function run_filter( $hook, $value ) {
	return apply_filters( $hook, $value ); }
foreach ( array( 'is_404', 'is_search', 'is_front_page', 'is_singular', 'is_page', 'is_category', 'is_tag', 'is_tax', 'is_post_type_archive', 'is_home', 'is_date', 'is_author', 'is_feed' ) as $tag ) {
	eval( "function {$tag}() { return ! empty( \$GLOBALS['ctx']['{$tag}'] ); }" ); // phpcs:ignore Squiz.PHP.Eval -- test stubs only.
}
function get_query_var( $k ) {
	return $GLOBALS['ctx'][ 'qv_' . $k ] ?? ''; }
function get_queried_object() {
	return $GLOBALS['ctx']['object'] ?? null; }
function wp_get_canonical_url() {
	return $GLOBALS['ctx']['canonical'] ?? ''; }
function get_post_time() {
	return '2026-01-01T00:00:00+00:00'; }
function get_post_modified_time() {
	return '2026-02-01T00:00:00+00:00'; }
function get_option( $k ) {
	return 0; }
function get_post() {
	return null; }
function strip_shortcodes( $s ) {
	return $s; }
function excerpt_remove_blocks( $s ) {
	return preg_replace( '/<!--.*?-->/s', '', $s ); }
function wp_get_document_title() {
	return 'WordPress title'; }
function tbe_setting( $k ) {
	return 'tagline' === $k ? 'Read the Bible with its history, languages and manuscripts.' : ''; }
function tbe_request() {
	return $GLOBALS['request']; }
class WP_Post { public $post_excerpt = ''; public $post_content = ''; } // phpcs:ignore
class WP_Term { public $name = ''; } // phpcs:ignore
final class TBE_Bible { // phpcs:ignore
	public static function label( $slug, $ch ) {
		return 'Genesis ' . $ch; }
	public static function chapter( $slug, $ch ) {
		return array(
			array(
				'n' => 1,
				't' => 'In the beginning, God created the heavens and the earth.',
			),
			array(
				'n' => 2,
				't' => 'The earth was without form and void, and darkness was over the face of the deep. And the Spirit of God was hovering over the face of the waters.',
			),
		);
	}
}
// The routes module's title filter, as inc/routes.php adds it.
add_filter(
	'document_title_parts',
	static function ( $parts ) {
		if ( $GLOBALS['request'] ) {
			$parts['title'] = 'search' === $GLOBALS['request']['view'] ? 'Search: x' : 'Genesis 1';
		}
		return $parts;
	}
);
require TBE_DIR . '/inc/seo.php';

$fail = 0;
function check( $ok, $label ) {
	global $fail;
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $label . "\n";
	$fail += $ok ? 0 : 1;
}
function head(): string {
	ob_start();
	tbe_seo_head();
	return (string) ob_get_clean();
}

// A chapter, with no SEO plugin.
$GLOBALS['request'] = array(
	'view'    => 'chapter',
	'book'    => array(
		'slug'      => 'genesis',
		'testament' => 'OT',
	),
	'chapter' => 1,
);
$GLOBALS['wp']      = (object) array( 'request' => 'bible/genesis/1' );
$m                  = tbe_seo_meta( true );
check( 'Genesis 1 | The Bible Exposed' === $m['title'], 'a chapter is titled "Genesis 1 | The Bible Exposed"' );
check( str_starts_with( $m['description'], 'Genesis 1: In the beginning, God created' ) && mb_strlen( $m['description'] ) <= TBE_SEO_DESCRIPTION_LENGTH, 'its description is the passage and its opening words, at most 155 characters (' . mb_strlen( $m['description'] ) . ')' );
check( 'https://thebible.exposed/bible/genesis/1/' === $m['canonical'] && ! $m['noindex'] && 'article' === $m['type'], 'its canonical is its own address, and it is indexed' );
$h = head();
check( str_contains( $h, '<meta name="description" content="Genesis 1: In the beginning' ) && str_contains( $h, '<link rel="canonical" href="https://thebible.exposed/bible/genesis/1/">' ) && str_contains( $h, '<meta property="og:title" content="Genesis 1 | The Bible Exposed">' ) && str_contains( $h, '<meta property="og:url"' ) && str_contains( $h, 'twitter:description' ), 'with no SEO plugin the theme writes the description, canonical, Open Graph and Twitter tags' );
$parts = run_filter( 'document_title_parts', array( 'title' => '' ) );
check( 'The Bible Exposed' === ( $parts['site'] ?? '' ) && '|' === run_filter( 'document_title_separator', '-' ), 'the document title carries the site name after "|"' );

// The theme's search page: noindex, follow, no canonical.
$GLOBALS['request'] = array(
	'view' => 'search',
	'q'    => 'x',
);
$m                  = tbe_seo_meta( true );
$robots             = run_filter( 'wp_robots', array( 'max-image-preview' => 'large' ) );
check( $m['noindex'] && ! empty( $robots['noindex'] ) && ! empty( $robots['follow'] ) && ! str_contains( head(), 'rel="canonical"' ), 'search results are noindex, follow, with no canonical' );

// A post on WordPress's side.
$GLOBALS['request'] = null;
$post               = new WP_Post();
$post->post_content = '<!-- wp:paragraph --><p>The flood story appears twice in Genesis, woven together.</p><!-- /wp:paragraph -->';
$GLOBALS['ctx']     = array(
	'is_singular' => true,
	'object'      => $post,
	'canonical'   => 'https://thebible.exposed/commentary/flood/',
);
$m                  = tbe_seo_meta( true );
check( 'The flood story appears twice in Genesis, woven together.' === $m['description'] && 'https://thebible.exposed/commentary/flood/' === $m['canonical'] && '' !== $m['published'], 'a post: its text as the description, its permalink as canonical, its dates' );
$post->post_excerpt = 'A hand-written summary.';
check( 'A hand-written summary.' === tbe_seo_meta( true )['description'], 'a written excerpt wins over the text' );

// The front page, a date list, a 404.
$GLOBALS['ctx'] = array( 'is_front_page' => true );
check( 'Read the Bible with its history, languages and manuscripts.' === tbe_seo_meta( true )['description'] && 'https://thebible.exposed/' === tbe_seo_meta( true )['canonical'], 'the front page: the tagline and the home address' );
$GLOBALS['ctx'] = array( 'is_date' => true );
check( tbe_seo_meta( true )['noindex'], 'date lists are noindex' );
$GLOBALS['ctx'] = array( 'is_404' => true );
check( tbe_seo_meta( true )['noindex'] && '' === tbe_seo_meta( true )['canonical'], 'a missing page is noindex with no canonical' );

// Rank Math in charge.
define( 'RANK_MATH_VERSION', '1.0' );
check( '' === head(), 'with Rank Math active the theme writes no tags of its own' );
$GLOBALS['ctx']     = array(
	'is_singular' => true,
	'object'      => $post,
	'canonical'   => 'https://thebible.exposed/commentary/flood/',
);
$post->post_excerpt = '';
tbe_seo_meta( true );
check( 'Written in Rank Math' === run_filter( 'rank_math/frontend/description', 'Written in Rank Math' ), 'on a post Rank Math\'s description is kept' );
check( 'The flood story appears twice in Genesis, woven together.' === run_filter( 'rank_math/frontend/description', '' ), 'an empty Rank Math description is filled with the theme\'s' );
check( 'Flood | RM' === run_filter( 'rank_math/frontend/title', 'Flood | RM' ) && 'https://x/rm/' === run_filter( 'rank_math/frontend/canonical', 'https://x/rm/' ), 'Rank Math\'s title and canonical are kept on a post' );
$GLOBALS['ctx']     = array(
	'is_home'       => true,
	'is_front_page' => true,
);
$GLOBALS['request'] = array(
	'view'    => 'chapter',
	'book'    => array(
		'slug'      => 'genesis',
		'testament' => 'OT',
	),
	'chapter' => 1,
);
tbe_seo_meta( true );
check( 'Genesis 1 | The Bible Exposed' === run_filter( 'rank_math/frontend/title', 'The Bible Exposed - Home' ) && str_starts_with( run_filter( 'rank_math/frontend/description', 'Home page text' ), 'Genesis 1:' ) && 'https://thebible.exposed/bible/genesis/1/' === run_filter( 'rank_math/frontend/canonical', 'https://thebible.exposed/' ), 'on a chapter, which Rank Math takes for the home page, the theme\'s title, description and canonical replace its own' );
check( 'https://thebible.exposed/bible/genesis/1/' === run_filter( 'rank_math/opengraph/facebook/og_url', 'https://thebible.exposed/' ) && 'article' === run_filter( 'rank_math/opengraph/facebook/og_type', 'website' ), 'and so do its sharing address and type' );
$rm = run_filter( 'rank_math/frontend/robots', array( 'index' => 'noindex' ) );
check( 'index' === $rm['index'], 'a chapter is indexed even if Rank Math\'s home page settings say otherwise' );
$GLOBALS['request'] = array(
	'view' => 'search',
	'q'    => 'x',
);
tbe_seo_meta( true );
$rm = run_filter( 'rank_math/frontend/robots', array( 'index' => 'index' ) );
check( 'noindex' === $rm['index'] && 'follow' === $rm['follow'] && '' === run_filter( 'rank_math/frontend/canonical', 'https://thebible.exposed/' ), 'the theme\'s search page is noindex, follow, with no canonical, under Rank Math too' );

check( array() === run_filter( 'rank_math/json_ld', array( 'WebPage' => 'home' ) ), 'on the theme\'s pages Rank Math\'s structured data, which would describe the home page, is left out' );
$GLOBALS['request'] = null;
$GLOBALS['ctx']     = array(
	'is_singular' => true,
	'object'      => $post,
);
tbe_seo_meta( true );
check( array( 'Article' => 1 ) === run_filter( 'rank_math/json_ld', array( 'Article' => 1 ) ), 'on a post it is kept' );

// Clipping.
$long = str_repeat( 'word ', 80 );
check( mb_strlen( tbe_seo_clip( $long ) ) <= TBE_SEO_DESCRIPTION_LENGTH && str_ends_with( tbe_seo_clip( $long ), 'word…' ), 'long text is cut at a word, with an ellipsis' );

echo $fail ? "$fail failed\n" : "all passed\n";
exit( $fail ? 1 : 0 );

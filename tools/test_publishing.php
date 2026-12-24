<?php
/**
 * Self-test for article citations and closing marks. Run with php tools/test_publishing.php.
 *
 * @package tbe-child
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

define( 'ABSPATH', __DIR__ . '/' );
define( 'TBE_DIR', dirname( __DIR__ ) );
function add_action() {}
function add_filter() {}
function __( $text ) {
	return $text; }
function esc_html( $s ) {
	return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_url( $url ) {
	return esc_html( $url ); }
function esc_url_raw( $url ) {
	return $url; }
function wp_parse_url( $url, $part ) {
	return parse_url( $url, $part ); }
function sanitize_text_field( $text ) {
	return trim( strip_tags( $text ) ); }
function sanitize_key( $text ) {
	return preg_replace( '/[^a-z0-9_-]/', '', strtolower( $text ) ); }
function wp_parse_id_list( $v ) {
	return array_unique( array_map( 'intval', is_array( $v ) ? $v : explode( ',', $v ) ) ); }
function get_post_types() {
	$types = array();
	foreach ( array( 'post', 'page', 'tbe_commentary', 'tbe_term' ) as $name ) {
		$types[ $name ] = (object) array( 'labels' => (object) array( 'name' => $name ) );
	}
	return $types;
}
function wp_strip_all_tags( $html ) {
	return strip_tags( $html ); }
function wp_html_split( $html ) {
	return preg_split( '/(<[^>]+>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE ); }
function get_option( $key, $default = false ) {
	return $GLOBALS['opts'][ $key ] ?? $default; }
function apply_filters( $tag, $value ) {
	return $value; }
function wp_unslash( $v ) {
	return $v; }
class WP_HTML_Tag_Processor {
	public function __construct( private string $part ) {}
	public function next_tag() {
		return true; }
	public function get_attribute( $key ) {
		return preg_match( '/\s' . $key . '="([^"]*)"/', $this->part, $m ) ? $m[1] : null;
	}
}

foreach ( array( 'publishing-compat', 'publishing-settings', 'citations', 'citation-stats', 'closing-marks', 'publishing' ) as $file ) {
	require TBE_DIR . '/inc/' . $file . '.php';
}
function check( bool $pass, string $label ): void {
	echo ( $pass ? 'ok   ' : 'FAIL ' ) . $label . "\n";
	if ( ! $pass ) {
		exit( 1 );
	}
}

$settings = tbe_publishing_options( 'citations' );
check( ! $settings['enable_analytics'] && $settings['require_consent_for_analytics'], 'counts are opt-in' );
check( 21 === count( $settings['enabled_formats'] ) && 6 === count( $settings['enabled_export_formats'] ), 'all formats are available' );
check( array( 'post', 'tbe_commentary' ) === $settings['post_types'], 'automatic placement defaults to articles' );
check( $settings['auto_display'] && ! tbe_publishing_options( 'closing' )['enabled'], 'citation boxes start on, closing marks start off' );
check( ! str_contains( (string) file_get_contents( dirname( __DIR__ ) . '/inc/publishing.php' ), 'is_singular() ) {' ), 'the stylesheet loads only where used' );
check(
	array( 'mla' ) === tbe_citation_formats(
		array(
			'formats'         => 'mla,ieee,bad,mla',
			'exclude_formats' => 'ieee',
		),
		$settings
	),
	'per-box selection and exclusions'
);
check( array( 'apa' ) === tbe_citation_formats( array( 'formats' => 'unknown' ), $settings ), 'unknown format has a fallback' );
check( 'A et al.' === tbe_citation_names( array( 'A', 'B', 'C' ), 2 ), 'author threshold' );
check( 'Doe & Lim' === tbe_citation_names( array( 'Jane Doe', 'Ali Lim' ), 3, true ), 'inline names' );
$data = array(
	'authors'       => array( 'A & B' ),
	'site'          => 'Test',
	'title'         => 'A | B <test>',
	'language'      => 'en',
	'url'           => 'https://example.test/article/',
	'issued'        => '2026-12-18',
	'published'     => '18 Dec 2026',
	'modified'      => '19 Dec 2026',
	'date'          => '20 Dec 2026',
	'dateLong'      => '20 December 2026',
	'publishedLong' => '18 December 2026',
);
foreach ( tbe_citation_labels() as $key => $name ) {
	$formatted = tbe_citation_format( $data, $key, 3 );
	check( isset( tbe_citation_templates( true )[ $key ], tbe_citation_templates()[ $key ] ) && str_contains( $formatted, '&lt;test&gt;' ) && str_contains( $formatted, $data['url'] ) && ! preg_match( '/\{[a-z_]+\}/', $formatted ), $name . ' uses escaped, complete data' );
}
$wiki = tbe_citation_format( $data, 'wikipedia', 3 );
check( str_contains( $wiki, 'A {{!}} B' ) && str_contains( $wiki, '|date=18 December 2026' ) && str_ends_with( $wiki, '|language=en}}' ), 'Wikipedia uses plain markup' );
$opts = array(
	'citepress_setting' => array(
		'post_types'      => array( 'page' ),
		'show_toggle'     => 'no',
		'enabled_formats' => array( 'mla' ),
	),
	'endmark_settings'  => array(
		'where'  => 'both',
		'symbol' => '❧',
	),
);
check( ! tbe_publishing_options( 'citations' )['show_toggle'] && array( 'mla' ) === tbe_publishing_options( 'citations' )['enabled_formats'], 'previous citation choices' );
check( array( 'post', 'page' ) === tbe_publishing_options( 'closing' )['post_types'], 'older post type choice' );
$opts['tbe_closing'] = array( 'symbol' => '◆' );
check( '◆' === tbe_publishing_options( 'closing' )['symbol'], 'theme choices take priority' );
$mark = tbe_publishing_clean(
	'closing',
	array(
		'image_size_px'      => 900,
		'margin_left'        => '5px;color:red',
		'placement_selector' => 'div a',
		'type'               => 'image',
		'image_url'          => 'https://example.test/x.svg?1',
	)
);
check( 32 === $mark['image_size_px'] && '0.25em' === $mark['margin_left'] && '' === $mark['placement_selector'] && '' === tbe_closing_image( $mark ), 'safe marker limits and SVG opt-in' );
$mark['allow_svg'] = true;
check( $mark['image_url'] === tbe_closing_image( $mark ), 'trusted SVG allowed' );
$html = '<p>Body</p><details><p>FAQ</p></details><blockquote><p>Quote</p></blockquote><section itemtype="https://schema.org/Question"><p>Question</p></section><ol class="wp-block-footnotes"><li><p>Footnote</p></li></ol>';
check( str_replace( 'Body', 'Body∎', $html ) === tbe_closing_insert( $html, '∎', 'last_paragraph', '' ), 'skip FAQ, quotes, schema and notes' );
check( str_replace( '<ol', '∎<ol', $html ) === tbe_closing_insert( $html, '∎', 'before_footnotes', '' ), 'before footnotes' );
check( $html . '∎' === tbe_closing_insert( $html, '∎', 'after_footnotes', '' ), 'after footnotes' );
check( '<p>One</p>∎<p class="a b">Two</p>' === tbe_closing_insert( '<p>One</p><p class="a b">Two</p>', '∎', 'selector', '.b' ), 'exact class match' );
check( $html . '∎' === tbe_closing_insert( $html, '∎', 'selector', '#missing' ), 'missing selector falls back safely' );
check( ! tbe_citation_consent(), 'no consent by default' );
$_COOKIE['cmplz_statistics'] = 'allow';
check( tbe_citation_consent(), 'consent recognised' );
check( 'tbe/citation' === tbe_publishing_blocks()['citations'] && 'tbe/closing-mark' === tbe_publishing_blocks()['closing'], 'theme block names' );

<?php
/** The second audit's additions (0.11.0): Web Vitals, the menu's current section and marked search results. */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

define( 'ABSPATH', __DIR__ . '/' );
define( 'TBE_DIR', dirname( __DIR__ ) );
function __( $s ) {
	return $s;
}
function add_action() {}
function add_filter() {}
function register_block_type() {}
function esc_html( $s ) {
	return htmlspecialchars( (string) $s, ENT_QUOTES );
}
function number_format_i18n( $n, $d = 0 ) {
	return number_format( (float) $n, $d );
}
require TBE_DIR . '/inc/vitals.php';
require TBE_DIR . '/inc/blocks.php';

$failed = 0;
function check( $ok, $what ) {
	global $failed;
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $what . "\n";
	$failed += $ok ? 0 : 1;
}

$row = tbe_vitals_clean( array( 'name' => 'LCP', 'value' => 2400.6, 'element' => 'main>img.hero<script>' ) );
check( 'LCP' === $row['metric'] && 2401.0 === $row['value'] && 'main>img.heroscript>' === $row['element'], 'a measure is rounded and its selector keeps no markup' );
check( null === tbe_vitals_clean( array( 'name' => 'XYZ', 'value' => 1 ) ) && null === tbe_vitals_clean( array( 'name' => 'LCP', 'value' => -1 ) )
	&& null === tbe_vitals_clean( array( 'name' => 'CLS', 'value' => 1000 ) ) && null === tbe_vitals_clean( 'LCP' ) && null === tbe_vitals_clean( array( 'name' => array(), 'value' => 1 ) ), 'anything else is refused' );
check( 3.0 === tbe_vitals_p75( array( 4, 1, 3, 2 ) ) && 0.0 === tbe_vitals_p75( array() ), 'the figure three in four are within' );
check( str_contains( tbe_vitals_show( 'LCP', 2000 ), 'good' ) && str_contains( tbe_vitals_show( 'INP', 900 ), 'poor' ), 'each figure carries its verdict' );
$sum = tbe_vitals_summary( array( (object) array( 'metric' => 'LCP', 'value' => 5000, 'page' => 'chapter', 'device' => 'phone', 'element' => 'h1' ) ) );
check( isset( $sum['pages']['chapter · phone'] ) && 1 === $sum['faults']['LCP']['h1'], 'the report groups by page and device and names the element at fault' );

$code = (string) file_get_contents( TBE_DIR . '/inc/vitals.php' );
check( ! str_contains( $code, 'REMOTE_ADDR' ) && ! str_contains( $code, 'HTTP_USER_AGENT' ) && ! str_contains( $code, '$_COOKIE' ), 'no address, browser name or cookie is read' );
check( is_readable( TBE_DIR . '/assets/js/lib/LICENSE-WEB-VITALS.txt' ) && is_readable( TBE_DIR . '/assets/js/lib/LICENSE-PRISM.txt' ), 'both libraries ship their licences' );

check( tbe_nav_is_current( '/bible/', '/bible/john/3/' ) && ! tbe_nav_is_current( '/bible/', '/bible/john/3/interlinear/' ), 'a chapter is under The Books, its interlinear is not' );
check( tbe_nav_is_current( '/bible/interlinear/', '/bible/john/3/interlinear/' ) && tbe_nav_is_current( '/theological-studies/', '/christology/' ), 'interlinear and studies are found' );
check( ! tbe_nav_is_current( '/commentary/', '/' ) && ! tbe_nav_is_current( '/glossary/', '/atlas/' ), 'other pages mark nothing' );

check( '<a href="/moses">Life of <mark>Moses</mark> &amp; more</a>' === tbe_search_mark( '<a href="/moses">Life of Moses &amp; more</a>', 'moses' ), 'search words are marked in text, never in an address' );
check( 'amp &amp;' === tbe_search_mark( 'amp &amp;', 'zz' ), 'no match leaves the text alone' );

echo $failed ? "\n$failed checks failed.\n" : "\nAll refinement checks passed.\n";
exit( $failed ? 1 : 0 );

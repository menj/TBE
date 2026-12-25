<?php
/**
 * Checks that the Torah opens in the Samaritan Hebrew alone and keeps the Samaritan text beside the ESV as an
 * option (owner decision, 20 December 2026; 0.10.81). Run: php tools/test_samaritan_default.php
 *
 * Source checks only: the view is chosen in tbe_view_chapter(), offered by tbe_parallel_toolbar() and styled in
 * reader.css. The Samaritan column itself is tested with the Samaritan comparison.
 *
 * @package tbe-child
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}
$root = dirname( __DIR__ );
$fail = 0;
function check( $ok, $label ) {
	global $fail;
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $label . "\n";
	$fail += $ok ? 0 : 1;
}
$reader = (string) file_get_contents( $root . '/inc/reader.php' );
$css    = (string) file_get_contents( $root . '/assets/css/reader.css' );
check( false !== strpos( $reader, "\$view  = \$sp ? 'spo' : 'esv';" ), 'a chapter with a Samaritan column opens in the Samaritan view alone; the others open in the ESV' );
check( false !== strpos( $reader, 'data-tbe-view-store="tbe-view-torah"' ), 'the reader\'s choice is kept under its own key, so an earlier ESV choice does not hide the default' );
check( false !== strpos( $reader, "'spo'  => __( 'Samaritan · Hebrew'" ) && false !== strpos( $reader, "'sp'   => __( 'Samaritan beside ESV'" ), 'the toolbar offers Samaritan · Hebrew and Samaritan beside ESV' );
check( false !== strpos( $reader, "unset( \$views['spo'], \$views['sp'] )" ), 'outside the Torah the Samaritan buttons are not offered' );
check( false !== strpos( $css, '[data-tbe-view="spo"] .tbe-vt' ) && false !== strpos( $css, '[data-tbe-view="spo"] .tbe-sp { display: block' ), 'the stylesheet hides the ESV and shows the Samaritan column in the Samaritan view' );
echo $fail ? "\n$fail failed\n" : "\nall passed\n";
exit( $fail ? 1 : 0 );

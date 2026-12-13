<?php
/**
 * Checks data/site/content.json, the pages and posts the 0.10.43 update step drafts. Run: php tools/test_site_content.php
 *
 * @package tbe-child
 */

// Run from the command line only: on a web server this file does nothing.
if ( 'cli' !== PHP_SAPI ) {
	exit;
}

$fail = 0;
function check( bool $ok, string $what ): void {
	global $fail;
	if ( ! $ok ) {
		++$fail;
	}
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $what . "\n";
}

$dir    = dirname( __DIR__ );
$data   = json_decode( (string) file_get_contents( $dir . '/data/site/content.json' ), true );
$routes = (string) file_get_contents( $dir . '/inc/routes.php' );
check( is_array( $data ) && $data['pages'] && $data['posts'], 'the file decodes and has pages and posts' );
$keys = array();
$bad  = array();
foreach ( array_merge( $data['pages'], $data['posts'] ) as $item ) {
	$keys[] = $item['key'];
	preg_match_all( '#href="\{home\}(/[^"]*)"#', $item['content'], $m );
	foreach ( $m[1] as $path ) {
		$first = explode( '/', trim( $path, '/' ) )[0];
		$page  = in_array( $first, array_column( $data['pages'], 'slug' ), true );
		if ( ! $page && ! in_array( $first, array( 'commentary', 'glossary' ), true ) && false === strpos( $routes, "'^" . $first ) ) {
			$bad[] = $path;
		}
	}
	check( substr_count( $item['content'], '<!-- wp:' ) === substr_count( $item['content'], '<!-- /wp:' ), $item['title'] . ': its blocks open and close' );
}
check( count( $keys ) === count( array_unique( $keys ) ), 'every item has its own key' );
check( ! $bad, 'every link goes to a page of the site' . ( $bad ? ': ' . implode( ', ', $bad ) : '' ) );
check( 1 === count( array_filter( $data['pages'], static fn( $p ) => ! empty( $p['privacy'] ) ) ), 'one page is the privacy policy' );

$step = (string) file_get_contents( $dir . '/inc/update-steps.php' );
check( false !== strpos( $step, "'post_status'  => 'draft'" ), 'everything is made as a draft' );
check( false !== strpos( $step, 'get_page_by_path( $slug, OBJECT, $type )' ) && false !== strpos( $step, "in_array( \$key, \$made, true )" ), 'nothing that exists is changed, and nothing deleted is made again' );
check( false !== strpos( $step, "'0.10.43' => array( 'site_content' )" ), 'the step runs on the upgrade to 0.10.43' );
exit( $fail ? 1 : 0 );

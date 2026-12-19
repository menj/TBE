<?php
/**
 * Checks the tags of the commentary packs and the site update posts (0.10.53): every entry has three to six,
 * all lower case, none repeated. Run: php tools/test_tags.php
 *
 * @package tbe-child
 */

// Run from the command line only: on a web server this file does nothing.
if ( 'cli' !== PHP_SAPI ) {
	exit;
}

define( 'ABSPATH', __DIR__ . '/' );
define( 'TBE_DIR', dirname( __DIR__ ) );
function add_filter() {}
function add_action() {}
function wp_strip_all_tags( $s ) {
	return trim( strip_tags( (string) $s ) );
}
require TBE_DIR . '/inc/starter-commentary.php';

$failed = 0;
function check( bool $ok, string $what ): void {
	global $failed;
	if ( ! $ok ) {
		echo 'FAIL ' . $what . "\n";
		++$failed;
	}
}

check( array( 'nature of god', 'moses' ) === tbe_tags_clean( array( 'Nature of God', ' moses ', 'nature of god', '' ) ), 'tags are lower-cased, trimmed and not repeated' );
check( 6 === count( tbe_tags_clean( range( 1, 9 ) ) ), 'six at most' );
check( array( 'who wrote the torah' ) === tbe_pack_tags( array( 'themes' => array( 'Who wrote the Torah' ) ) ), 'an entry without tags falls back to its themes' );

$entries = 0;
foreach ( glob( TBE_DIR . '/data/commentary/*.json' ) as $file ) {
	$pack = json_decode( (string) file_get_contents( $file ), true );
	foreach ( $pack['entries'] as $entry ) {
		++$entries;
		$tags = (array) ( $entry['tags'] ?? array() );
		$name = basename( $file ) . ' ' . $entry['key'];
		check( count( $tags ) >= 3 && count( $tags ) <= 6, $name . ' has three to six tags' );
		check( $tags === tbe_tags_clean( $tags ), $name . ' tags are lower case and not repeated' );
	}
}
$site = json_decode( (string) file_get_contents( TBE_DIR . '/data/site/content.json' ), true );
foreach ( $site['posts'] as $post ) {
	$tags = (array) ( $post['tags'] ?? array() );
	check( count( $tags ) >= 3 && count( $tags ) <= 6 && $tags === tbe_tags_clean( $tags ), 'site post ' . $post['key'] . ' tags' );
}

echo $failed ? "$failed failed\n" : "ok   $entries commentary entries and " . count( $site['posts'] ) . " site posts tagged\nall passed\n";
exit( $failed ? 1 : 0 );

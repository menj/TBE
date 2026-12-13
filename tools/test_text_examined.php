<?php
/**
 * Checks the starter commentary pack data/commentary/text-examined.json (0.10.44). Run: php tools/test_text_examined.php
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

$dir  = dirname( __DIR__ );
$pack = json_decode( (string) file_get_contents( $dir . '/data/commentary/text-examined.json' ), true );
check( is_array( $pack ) && 'text-examined' === $pack['id'] && ! empty( $pack['manual'] ), 'the pack decodes and is imported by hand, never automatically' );
$keys  = array_column( $pack['entries'], 'key' );
$other = array();
foreach ( glob( $dir . '/data/commentary/*.json' ) as $file ) {
	if ( 'text-examined.json' !== basename( $file ) ) {
		$other = array_merge( $other, array_column( json_decode( (string) file_get_contents( $file ), true )['entries'], 'passage' ) );
	}
}
check( count( $keys ) === count( array_unique( $keys ) ), count( $keys ) . ' entries, each with its own key' );
check( ! array_intersect( array_column( $pack['entries'], 'passage' ), $other ), 'no entry repeats a passage another pack already discusses' );

$slugs = array(
	'1 Samuel'      => '1-samuel',
	'1 Kings'     => '1-kings',
	'2 Chronicles' => '2-chronicles',
	'2 Corinthians' => '2-corinthians',
	'Psalm'       => 'psalms',
);
$bad = array();
foreach ( $pack['entries'] as $e ) {
	preg_match_all( '#<blockquote[^>]*><p>(.*?)</p><cite>(.*?) (\d+):(\d+)(?:-(\d+))?</cite>#s', $e['content'], $m, PREG_SET_ORDER );
	foreach ( $m as $q ) {
		$book = $slugs[ $q[2] ] ?? strtolower( $q[2] );
		$data = json_decode( (string) file_get_contents( "$dir/data/esv/$book/{$q[3]}.json" ), true );
		$text = array();
		foreach ( $data['verses'] as $v ) {
			if ( $v['n'] >= (int) $q[4] && $v['n'] <= (int) ( ( $q[5] ?? "" ) ?: $q[4] ) ) {
				$text[] = $v['t'];
			}
		}
		if ( html_entity_decode( $q[1] ) !== preg_replace( '/\s+/', ' ', trim( implode( ' ', $text ) ) ) ) {
			$bad[] = $q[2] . ' ' . $q[3] . ':' . $q[4];
		}
	}
	if ( ! $m ) {
		$bad[] = $e['key'] . ' (no quotation)';
	}
}
check( ! $bad, 'every quotation is the ESV text of the verses it cites' . ( $bad ? ': ' . implode( ', ', $bad ) : '' ) );
$all = (string) file_get_contents( $dir . '/data/commentary/text-examined.json' );
check( ! preg_match( '/Qur|Muhammad|Islam|Ibn |al-[A-Z]/u', $all ), 'nothing Islamic: no Muslim source, name or scripture is cited' );
exit( $fail ? 1 : 0 );

<?php
declare( strict_types = 1 );
/**
 * Runs every self-test in tools/ (test_*.php) under PHPUnit, one test case per script, each in its own PHP
 * process because each script stubs WordPress in its own way. A script passes when it exits 0.
 *
 * Run: vendor/bin/phpunit (see phpunit.xml.dist). New checks can be written as ordinary PHPUnit tests in this
 * folder; the scripts keep working on their own with php tools/test_x.php.
 *
 * @package tbe-child
 */

// Run from the command line only: on a web server this file does nothing.
if ( 'cli' !== PHP_SAPI ) {
	exit;
}

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** One PHPUnit case per tools/test_*.php script. */
final class ThemeScriptsTest extends TestCase {

	/** @return array<string,array{string}> */
	public static function scripts(): array {
		$out = array();
		foreach ( glob( dirname( __DIR__ ) . '/test_*.php' ) as $file ) {
			$out[ basename( $file, '.php' ) ] = array( $file );
		}
		return $out;
	}

	#[DataProvider( 'scripts' )]
	public function test_script_passes( string $file ): void {
		$cmd = escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( $file ) . ' 2>&1';
		exec( $cmd, $lines, $code );
		$this->assertSame( 0, $code, basename( $file ) . " failed:\n" . implode( "\n", array_slice( $lines, -30 ) ) );
	}
}

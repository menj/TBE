<?php
/**
 * No page shows the owner's name or an account's name (owner decision, 24 December 2026); the structured data
 * may still name the owner. Run: php tools/test_author_hidden.php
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
$name = 'Nieshaem';
$hard = (string) file_get_contents( $dir . '/inc/hardening.php' );
$cite = (string) file_get_contents( $dir . '/inc/citations.php' );

// The name lives in the structured data only.
$found = array();
foreach ( array_merge( glob( $dir . '/inc/*.php' ), glob( $dir . '/templates/*.html' ), glob( $dir . '/parts/*.html' ), glob( $dir . '/patterns/*.php' ), glob( $dir . '/assets/js/*.js' ), glob( $dir . '/assets/css/*.css' ), glob( $dir . '/data/*/*.json' ), glob( $dir . '/data/*.json' ) ) as $file ) {
	if ( str_contains( (string) file_get_contents( $file ), $name ) && 'schema-nodes.php' !== basename( $file ) ) {
		$found[] = basename( $file );
	}
}
check( ! $found, 'the owner\'s name appears only in the structured data (inc/schema-nodes.php)' . ( $found ? ': also in ' . implode( ', ', $found ) : '' ) );

// Nothing prints an account's name.
$printed = array();
foreach ( glob( $dir . '/inc/*.php' ) as $file ) {
	if ( preg_match( '/display_name|get_the_author\(|the_author\(\)|get_coauthors|wp:post-author/', (string) file_get_contents( $file ) ) ) {
		$printed[] = basename( $file );
	}
}
check( ! $printed, 'no module prints an account\'s name' . ( $printed ? ': ' . implode( ', ', $printed ) : '' ) );
foreach ( array_merge( glob( $dir . '/templates/*.html' ), glob( $dir . '/parts/*.html' ), glob( $dir . '/patterns/*.php' ) ) as $file ) {
	check( ! preg_match( '/wp:post-author|wp:comment-author-name/', (string) file_get_contents( $file ) ), basename( $file ) . ' places no author block' );
}
check( str_contains( (string) file_get_contents( $dir . '/patterns/hidden-written-by.php' ), 'Slug: twentytwentyfive/hidden-written-by' ), 'the parent theme\'s "Written by" line is replaced' );

// Citations name the site.
check( str_contains( $cite, "return array( '' !== \$guest ? \$guest : tbe_site_author_name() );" ) && ! str_contains( $cite, "tbe_ld_author_node()['name']" ), 'citations name the site, or a guest author' );

// The guards.
check( str_contains( $hard, "add_filter( 'render_block', 'tbe_hide_author_blocks', 10, 2 );" ), 'author blocks render nothing on the site' );
foreach ( array( "'core/post-author'", "'core/post-author-name'", "'core/post-author-biography'" ) as $block ) {
	check( str_contains( $hard, $block ), 'hidden: ' . $block );
}
check( str_contains( $hard, 'if ( is_author() ) {' ) && str_contains( $hard, "add_action( 'template_redirect', 'tbe_block_author_archive', 2 );" ), 'author archives go to the home page' );
check( str_contains( $hard, "is_feed() ? tbe_site_author_name() : \$name" ), 'feeds name the site' );
check( str_contains( $hard, "\$data['author_name'] = tbe_site_author_name();" ), 'embeds name the site' );

exit( $fail ? 1 : 0 );

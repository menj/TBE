<?php
/**
 * One stylesheet in place of many (0.10.41). The theme's sheets (base, reader, scripture, components, polish,
 * mobile-first and the ones a page adds between them) each cost a request that holds up the first paint. Just
 * before the head prints its styles, the longest run of theme sheets at the head of WordPress's own print order
 * is joined, with the inline CSS each carries, in the same order, into one file in uploads/tbe-css/, named by a
 * hash of its contents. The handles stay registered with no address, so what depends on them still loads after
 * them, and the cascade is the one the separate sheets gave. A file that cannot be written leaves the sheets as
 * they were. The print sheet stays apart. Filter tbe_combine_styles: false turns this off.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

/** The folder and address the joined sheets go to, or null when uploads cannot be used. */
function tbe_style_bundle_dir(): ?array {
	$up = wp_upload_dir( null, false );
	if ( ! empty( $up['error'] ) || empty( $up['basedir'] ) ) {
		return null;
	}
	return array( $up['basedir'] . '/tbe-css', set_url_scheme( $up['baseurl'] . '/tbe-css' ) );
}

/**
 * The handles to join: from WordPress's print order, the first run of sheets served from the theme folder for
 * every medium, broken by the first sheet that is not.
 *
 * @param WP_Styles $styles The styles.
 * @return string[]
 */
function tbe_style_bundle_handles( WP_Styles $styles ): array {
	$saved = array( $styles->to_do, $styles->done, $styles->groups );
	$styles->all_deps( $styles->queue );
	$order = $styles->to_do;
	list( $styles->to_do, $styles->done, $styles->groups ) = $saved;

	$run = array();
	foreach ( $order as $handle ) {
		$item  = $styles->registered[ $handle ] ?? null;
		$local = $item && is_string( $item->src ) && 0 === strpos( $item->src, TBE_URI . '/' ) && in_array( $item->args, array( 'all', '', null ), true ) && ! $styles->get_data( $handle, 'conditional' );
		if ( $local ) {
			$run[] = $handle;
		} elseif ( $run ) {
			break;
		} elseif ( $item && $item->src ) {
			continue; // The parent theme's sheet and the like, before the theme's own.
		}
	}
	return count( $run ) > 1 ? $run : array();
}

/**
 * A stylesheet's text with its relative url()s made absolute, since the joined file lives elsewhere.
 *
 * @param string $css Text.
 * @param string $base Address of the folder the sheet came from, with a trailing slash.
 */
function tbe_style_bundle_urls( string $css, string $base ): string {
	return (string) preg_replace_callback(
		'#url\(\s*([\'"]?)(?!data:|https?:|/|\#)([^\'")]+)\1\s*\)#i',
		static fn( $m ) => 'url(' . $m[1] . $base . $m[2] . $m[1] . ')',
		$css
	);
}

/**
 * Comments out and runs of white space down to one, which keeps every rule as it was.
 *
 * @param string $css Text.
 */
function tbe_style_bundle_minify( string $css ): string {
	$css = (string) preg_replace( '#/\*.*?\*/#s', '', $css );
	$css = (string) preg_replace( '#\s+#', ' ', $css );
	return trim( (string) preg_replace( '#\s*([{};])\s*#', '$1', $css ) );
}

/** Join the sheets and point WordPress at the joined file. Runs on wp_print_styles, on the public pages only. */
function tbe_style_bundle(): void {
	if ( is_admin() || ! apply_filters( 'tbe_combine_styles', true ) ) {
		return;
	}
	$styles  = wp_styles();
	$handles = tbe_style_bundle_handles( $styles );
	$dir     = $handles ? tbe_style_bundle_dir() : null;
	if ( ! $dir ) {
		return;
	}
	$css = '';
	foreach ( $handles as $handle ) {
		$src  = (string) strtok( $styles->registered[ $handle ]->src, '?' );
		$rel  = substr( $src, strlen( TBE_URI ) + 1 );
		$text = is_readable( TBE_DIR . '/' . $rel ) ? (string) file_get_contents( TBE_DIR . '/' . $rel ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local file.
		if ( '' === $text ) {
			return; // A sheet still uploading: leave them all as they were.
		}
		$before = (array) $styles->get_data( $handle, 'before' );
		$after  = (array) $styles->get_data( $handle, 'after' );
		$css   .= implode( "\n", $before ) . "\n" . tbe_style_bundle_urls( $text, dirname( $src ) . '/' ) . "\n" . implode( "\n", $after ) . "\n";
	}
	$css  = tbe_style_bundle_minify( $css );
	$hash = hash( tbe_asset_hash_algo(), $css );
	$file = $dir[0] . '/' . $hash . '.css';
	if ( ! is_file( $file ) && ! tbe_style_bundle_write( $dir[0], $file, $css ) ) {
		return;
	}

	$first = $handles[0];
	$deps  = array_values( array_diff( $styles->registered[ $first ]->deps, $handles ) );
	$styles->add( 'tbe-styles', $dir[1] . '/' . $hash . '.css', $deps, null );
	foreach ( $handles as $handle ) {
		$styles->registered[ $handle ]->src = false;
		unset( $styles->registered[ $handle ]->extra['before'], $styles->registered[ $handle ]->extra['after'] );
	}
	$styles->registered[ $first ]->deps[] = 'tbe-styles';
}
add_action( 'wp_print_styles', 'tbe_style_bundle', 1 );

/**
 * Write a joined file, with the folder's .htaccess on first use; older files go after a day, so a page cached
 * with the previous address still finds its sheet.
 *
 * @param string $dir  Folder.
 * @param string $file File.
 * @param string $css  Text.
 */
function tbe_style_bundle_write( string $dir, string $file, string $css ): bool {
	if ( ! wp_mkdir_p( $dir ) ) {
		return false;
	}
	if ( ! is_file( $dir . '/.htaccess' ) ) {
		@file_put_contents( $dir . '/.htaccess', "<IfModule mod_headers.c>\n\tHeader set Cache-Control \"public, max-age=31536000, immutable\"\n</IfModule>\n<IfModule mod_deflate.c>\n\tAddOutputFilterByType DEFLATE text/css\n</IfModule>\n" ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	}
	$tmp = $file . '.' . wp_generate_password( 6, false ) . '.tmp';
	if ( false === @file_put_contents( $tmp, $css ) || ! @rename( $tmp, $file ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents, WordPress.WP.AlternativeFunctions.rename_rename
		wp_delete_file( $tmp );
		return false;
	}
	foreach ( (array) glob( $dir . '/*.css' ) as $old ) {
		if ( $old !== $file && filemtime( $old ) < time() - DAY_IN_SECONDS ) {
			wp_delete_file( $old );
		}
	}
	return true;
}

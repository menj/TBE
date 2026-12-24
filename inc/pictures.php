<?php
/**
 * One picture on a page that has something to show: a page of a codex, a scroll, a printed Bible (0.10.67).
 *
 * data/pictures.json lists them, each with its file, its size, its caption, its alt text and its credit. The
 * files in assets/img/pages/ and the credits are written by tools/build_pictures.py. A page prints its picture
 * with tbe_picture( $id ), and a picture that is not there prints nothing.
 *
 * @package tbe-child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every picture that has been fetched, by id.
 *
 * @return array<string,array<string,mixed>>
 */
function tbe_pictures(): array {
	static $pictures = null;
	if ( null === $pictures ) {
		$path     = TBE_DIR . '/data/pictures.json';
		$pictures = is_readable( $path ) ? (array) json_decode( (string) file_get_contents( $path ), true ) : array(); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A file of the theme.
		$pictures = array_filter( $pictures, static fn( $p ) => ! empty( $p['src'] ) && ! empty( $p['license'] ) && is_file( TBE_DIR . '/' . $p['src'] ) );
	}
	return $pictures;
}

/**
 * A picture with its caption and its credit, or nothing.
 *
 * @param string $id The picture's id in data/pictures.json.
 */
function tbe_picture( string $id ): string {
	$p = tbe_pictures()[ $id ] ?? null;
	if ( ! $p ) {
		return '';
	}
	$by     = trim( (string) ( $p['author'] ?? '' ) );
	$credit = esc_html( '' !== $by ? $by . '. ' : '' ) . sprintf(
		/* translators: 1: licence, 2: link to the image's page at its source */
		esc_html__( '%1$s, from %2$s.', 'tbe-child' ),
		esc_html( (string) $p['license'] ),
		'<a href="' . esc_url( (string) $p['page'] ) . '" rel="noopener">Wikimedia Commons</a>'
	);
	$src  = TBE_URI . '/' . $p['src'];
	$lbox = function_exists( 'tbe_lightbox_attrs' ) ? tbe_lightbox_attrs( 'page', trim( $p['caption'] . ' ' . wp_strip_all_tags( $credit ) ) ) : '';
	$size = ' width="' . (int) $p['width'] . '" height="' . (int) $p['height'] . '"';
	return '<figure class="tbe-picture"><a href="' . esc_url( '' !== $lbox ? $src : (string) $p['page'] ) . '"' . ( '' !== $lbox ? $lbox : ' rel="noopener"' ) . '>'
		. '<img src="' . esc_url( $src ) . '"' . $size . ' loading="lazy" decoding="async" alt="' . esc_attr( (string) $p['alt'] ) . '"></a>'
		. '<figcaption>' . esc_html( (string) $p['caption'] ) . ' <span class="tbe-muted">' . $credit . '</span></figcaption></figure>';
}

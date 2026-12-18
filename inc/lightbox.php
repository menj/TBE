<?php
/**
 * Lightbox (0.10.46): pictures open enlarged over the page, with a caption, arrows between the pictures of a
 * set and the keyboard (Escape, the arrow keys), using Lightbox2 by Lokesh Dhakar (MIT, assets/vendor/lightbox2).
 *
 * A picture takes part when its link has data-lightbox. The theme adds it to: images in posts, pages, commentary
 * and glossary terms that link to an image file, or are not linked at all (they get a link to the full size);
 * the manuscript gallery and page scans; the Which Bible? graphic. The script and its stylesheet load only on a
 * page that has such a picture: the theme's views and the content are built before the head is printed, and
 * tbe_lightbox_used() records that one was. Filter tbe_lightbox (false turns it off); tbe_lightbox_options.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

/** Whether the lightbox is on. */
function tbe_lightbox_enabled(): bool {
	return (bool) apply_filters( 'tbe_lightbox', true );
}

/**
 * Note that the page has a lightbox picture, or ask whether it has.
 *
 * @param bool $mark True to note it.
 */
function tbe_lightbox_used( bool $mark = false ): bool {
	static $used = false;
	if ( $mark ) {
		$used = true;
	}
	return $used;
}

/**
 * The attributes that put a link in the lightbox: its set and its caption.
 *
 * @param string $set   Pictures with the same set can be stepped through.
 * @param string $title Caption, plain text.
 */
function tbe_lightbox_attrs( string $set, string $title = '' ): string {
	if ( ! tbe_lightbox_enabled() ) {
		return '';
	}
	tbe_lightbox_used( true );
	return ' data-lightbox="' . esc_attr( $set ) . '"' . ( '' !== $title ? ' data-title="' . esc_attr( $title ) . '"' : '' );
}

/** Whether an address is an image file. */
function tbe_lightbox_is_image( string $url ): bool {
	return (bool) preg_match( '#\.(?:jpe?g|png|gif|webp|avif|svg)(?:[?\#].*)?$#i', $url );
}

/**
 * Images in the main text of a post, page, commentary note or glossary term: a link to an image file gets
 * data-lightbox, and an image with no link gets a link to its full size. Linked to anything else, an image is
 * left alone. Each picture's caption is its figure caption, or its alt text.
 *
 * @param string $html The rendered text.
 */
function tbe_lightbox_content( $html ) {
	$html = (string) $html;
	if ( ! tbe_lightbox_enabled() || is_admin() || is_feed() || false === stripos( $html, '<img' ) || ! in_the_loop() || ! is_main_query() ) {
		return $html;
	}
	$set = 'post-' . get_the_ID();
	// One figure, or one bare image, at a time.
	return (string) preg_replace_callback(
		'#<figure\b[^>]*>.*?</figure>|<a\b[^>]*>\s*<img\b[^>]*>\s*</a>|<img\b[^>]*>#is',
		static function ( $m ) use ( $set ) {
			$part = $m[0];
			if ( str_contains( $part, 'data-tbe-ornament' ) || false !== stripos( $part, 'data-lightbox' ) || false === stripos( $part, '<img' ) ) {
				return $part;
			}
			$caption = preg_match( '#<figcaption\b[^>]*>(.*?)</figcaption>#is', $part, $c ) ? trim( wp_strip_all_tags( $c[1] ) ) : '';
			if ( '' === $caption && preg_match( '#<img\b[^>]*\balt="([^"]*)"#i', $part, $a ) ) {
				$caption = html_entity_decode( $a[1], ENT_QUOTES );
			}
			if ( preg_match( '#<a\b([^>]*)>\s*(<img\b[^>]*>)\s*</a>#is', $part, $l ) ) {
				if ( ! preg_match( '#\bhref="([^"]+)"#i', $l[1], $h ) || ! tbe_lightbox_is_image( html_entity_decode( $h[1] ) ) ) {
					return $part;
				}
				return str_replace( $l[0], '<a' . $l[1] . tbe_lightbox_attrs( $set, $caption ) . '>' . $l[2] . '</a>', $part );
			}
			if ( ! preg_match( '#<img\b[^>]*>#i', $part, $i ) ) {
				return $part;
			}
			$full = preg_match( '#\bwp-image-(\d+)\b#', $i[0], $id ) ? (string) wp_get_attachment_image_url( (int) $id[1], 'full' ) : '';
			if ( '' === $full && preg_match( '#\bsrc="([^"]+)"#i', $i[0], $s ) ) {
				$full = html_entity_decode( $s[1] );
			}
			if ( '' === $full || ! tbe_lightbox_is_image( $full ) ) {
				return $part;
			}
			return str_replace( $i[0], '<a href="' . esc_url( $full ) . '"' . tbe_lightbox_attrs( $set, $caption ) . '>' . $i[0] . '</a>', $part );
		},
		$html
	);
}
add_filter( 'the_content', 'tbe_lightbox_content', 30 );

/** The options: wrap around the set, plain-text captions, the label in the site's language. */
function tbe_lightbox_options(): array {
	return (array) apply_filters(
		'tbe_lightbox_options',
		array(
			'albumLabel'        => __( 'Picture %1 of %2', 'tbe-child' ),
			'wrapAround'        => true,
			'sanitizeTitle'     => true,
			'fadeDuration'      => 200,
			'imageFadeDuration' => 200,
			'resizeDuration'    => 250,
		)
	);
}

/** Load the lightbox on a page that has a picture for it. */
add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ! tbe_lightbox_enabled() || ! tbe_lightbox_used() ) {
			return;
		}
		tbe_enqueue_theme_style( 'tbe-lightbox', 'assets/vendor/lightbox2/css/lightbox.min.css', array( 'tbe-base' ) );
		tbe_enqueue_theme_script(
			'tbe-lightbox',
			'assets/vendor/lightbox2/js/lightbox.min.js',
			array( 'jquery' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_add_inline_script( 'tbe-lightbox', 'window.lightbox&&window.lightbox.option(' . wp_json_encode( tbe_lightbox_options() ) . ');' );
		wp_add_inline_style( 'tbe-lightbox', ':root{--lb-overlay-opacity:.88;--lb-image-border-color:var(--tbe-paper,#fff);--lb-container-bg:var(--tbe-paper,#fff);--lb-caption-link-color:var(--tbe-accent,#4ae)}.lb-data .lb-caption{font-family:var(--tbe-ui,inherit);line-height:1.4}' );
	},
	20
);

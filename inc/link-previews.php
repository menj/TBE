<?php
/**
 * Link previews: a reader who hovers over or taps a link to a Wikipedia article sees a short preview of it, with
 * the article's picture, its opening lines and a link to read on. The preview is fetched from Wikipedia when it
 * opens, in the language of the link, and shows Wikipedia's credit, which its licence requires.
 *
 * A word can have a preview without a link: <span data-wp-title="Codex Sinaiticus">the codex</span>, with
 * data-wp-lang="de" for another language. Only the entry's text is read; the Bible reader is left alone.
 *
 * The script is assets/vendor/link-preview/preview.min.js (MIT, LICENSE.txt beside it), loaded only on an
 * entry that has such a link, with the site's light colours. Appearance, TBE, Link previews: link_previews (on).
 * Filter: tbe_link_previews (false turns it off).
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

/** Whether this text has something to preview. */
function tbe_previews_found( string $html ): bool {
	return (bool) preg_match( '#href=["\']https?://[a-z-]+\.(?:m\.)?wikipedia\.org/wiki/|data-wp-title=#i', $html );
}

add_filter(
	'the_content',
	static function ( $content ) {
		$html = (string) $content;
		$on   = ! empty( tbe_setting( 'link_previews' ) ) && is_singular() && ! is_feed() && ! ( function_exists( 'tbe_request' ) && tbe_request() );
		if ( apply_filters( 'tbe_link_previews', $on ) && tbe_previews_found( $html ) ) {
			$GLOBALS['tbe_previews_used'] = true;
		}
		return $html;
	},
	99
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( empty( $GLOBALS['tbe_previews_used'] ) ) {
			return;
		}
		tbe_enqueue_theme_style( 'tbe-link-preview', 'assets/vendor/link-preview/preview.css', array() );
		tbe_enqueue_theme_style( 'tbe-link-preview-link', 'assets/vendor/link-preview/link.css', array( 'tbe-link-preview' ) );
		wp_add_inline_style( 'tbe-link-preview-link', '.wikipediapreview,.wp-popup-arrow{--wikipediapreview-primary-background-color:var(--tbe-paper);--wikipediapreview-primary-color:var(--tbe-ink);--wikipediapreview-cta-color:var(--tbe-accent)}' );
		tbe_enqueue_theme_script(
			'tbe-link-preview',
			'assets/vendor/link-preview/preview.min.js',
			array(),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_add_inline_script(
			'tbe-link-preview',
			'(function(){var r=document.querySelector(".wp-block-post-content")||document.body;if(window.wikipediaPreview){window.wikipediaPreview.init({root:r,detectLinks:true,prefersColorScheme:"light"});}})();'
		);
	},
	20
);

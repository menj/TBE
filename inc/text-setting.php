<?php
/**
 * Text setting for posts, pages and commentary entries: justified paragraphs and list items with optional
 * hyphenation, a switch that keeps narrow screens ragged, selectors to leave alone, and two refinements of the
 * text itself: no single short word alone on a paragraph's last line, and thin no-break spaces around dashes.
 *
 * The rules live in assets/css/text-setting.css, switched by body classes (tbe-justify, tbe-justify-hyphens,
 * tbe-justify-wide); only the selectors an editor adds are printed inline. Scripture, the original languages,
 * captions, notes, tables, citations and right-to-left text are never justified. The Bible reader is left alone.
 *
 * Appearance, TBE, Text: justify (on), justify_hyphens (on), justify_narrow (off: ragged below 768 pixels),
 * justify_exclude, text_widows (off), text_dashes (off). Filter: tbe_text_setting (false turns it all off).
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

/** Whether this request is an entry the text setting applies to. */
function tbe_text_applies(): bool {
	$on = is_singular() && ! is_admin() && ! is_feed() && ! ( function_exists( 'tbe_request' ) && tbe_request() );
	return (bool) apply_filters( 'tbe_text_setting', $on );
}

/** Whether the text of this request is justified. */
function tbe_text_justified(): bool {
	return tbe_text_applies() && ! empty( tbe_setting( 'justify' ) );
}

/** A selector list split at its top-level commas, so a comma inside :is( ) or [ ] stays with its selector. */
function tbe_text_split( string $list ): array {
	$parts = array();
	$depth = 0;
	$cur   = '';
	foreach ( str_split( $list ) as $ch ) {
		if ( '(' === $ch || '[' === $ch ) {
			++$depth;
		} elseif ( ( ')' === $ch || ']' === $ch ) && $depth > 0 ) {
			--$depth;
		}
		if ( ',' === $ch && 0 === $depth ) {
			$parts[] = $cur;
			$cur     = '';
			continue;
		}
		$cur .= $ch;
	}
	$parts[] = $cur;
	return array_values( array_filter( array_map( 'trim', $parts ), 'strlen' ) );
}

/** Selectors typed by an editor: one line, only the characters a selector needs, no braces or semicolons. */
function tbe_text_clean_selectors( string $value ): string {
	$value = (string) preg_replace( '/[{;].*$/s', '', $value );
	$value = trim( (string) preg_replace( '/\s+/', ' ', $value ) );
	$value = (string) preg_replace( '/[^a-zA-Z0-9.#\-_\s,:\[\]=()"\'>+~*]/', '', $value );
	return implode( ', ', tbe_text_split( $value ) );
}

add_filter(
	'body_class',
	static function ( $classes ) {
		if ( tbe_text_justified() ) {
			$classes[] = 'tbe-justify';
			if ( ! empty( tbe_setting( 'justify_hyphens' ) ) ) {
				$classes[] = 'tbe-justify-hyphens';
			}
			if ( empty( tbe_setting( 'justify_narrow' ) ) ) {
				$classes[] = 'tbe-justify-wide';
			}
		}
		return $classes;
	}
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ! tbe_text_justified() ) {
			return;
		}
		tbe_enqueue_theme_style( 'tbe-text-setting', 'assets/css/text-setting.css', array( 'tbe-base' ) );
		$sel = tbe_text_clean_selectors( (string) tbe_setting( 'justify_exclude' ) );
		if ( '' !== $sel ) {
			$list = implode( ', ', array_map( static fn( $s ) => $s . ', ' . $s . ' p, ' . $s . ' li', tbe_text_split( $sel ) ) );
			wp_add_inline_style( 'tbe-text-setting', $list . '{text-align:start !important;-webkit-hyphens:manual !important;hyphens:manual !important}' );
		}
	},
	20
);

/** Apply a change to the text between tags only, never to tags, attributes, scripts, styles or code. */
function tbe_text_nodes( string $html, callable $change ): string {
	$parts = preg_split( '#(<(?:script|style|pre|code|textarea)\b.*?</(?:script|style|pre|code|textarea)>|<[^>]*>)#is', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	if ( false === $parts ) {
		return $html;
	}
	foreach ( $parts as $i => $part ) {
		if ( '' !== $part && '<' !== $part[0] ) {
			$parts[ $i ] = $change( $part );
		}
	}
	return implode( '', $parts );
}

/** Thin no-break spaces around em and en dashes, replacing any space already there. */
function tbe_text_dashes( string $html ): string {
	return tbe_text_nodes(
		$html,
		static fn( $text ) => (string) preg_replace( '/\s*(\x{2014}|\x{2013}|&mdash;|&ndash;|&#8212;|&#8211;|&#x2014;|&#x2013;)\s*/u', "\u{202F}$1\u{202F}", $text )
	);
}

/** A no-break space before a paragraph's last word when that word is three letters or fewer. */
function tbe_text_widows( string $html ): string {
	return (string) preg_replace_callback(
		'#<p(\s[^>]*)?>(.*?)</p>#si',
		static function ( $m ) {
			$visible = rtrim( wp_strip_all_tags( $m[2] ) );
			$space   = strrpos( $visible, ' ' );
			if ( false === $space || mb_strlen( substr( $visible, $space + 1 ) ) > 3 ) {
				return $m[0];
			}
			$inner = preg_replace( '/[ \t\n\r]+([^\s<>]+(?:<\/[a-z][a-z0-9]*>)*\s*)$/iu', '&nbsp;$1', $m[2], 1 );
			return '<p' . $m[1] . '>' . $inner . '</p>';
		},
		$html
	);
}

add_filter(
	'the_content',
	static function ( $content ) {
		$html = (string) $content;
		if ( '' === $html || ! tbe_text_applies() || ! in_the_loop() ) {
			return $html;
		}
		if ( ! empty( tbe_setting( 'text_dashes' ) ) ) {
			$html = tbe_text_dashes( $html );
		}
		if ( ! empty( tbe_setting( 'text_widows' ) ) ) {
			$html = tbe_text_widows( $html );
		}
		return $html;
	},
	25
);

/** The Text tab. */
function tbe_render_text_tab( array $s ): void {
	tbe_field_check( 'justify', __( 'Justify the text of posts, pages and commentary entries', 'tbe-child' ), $s['justify'] );
	tbe_field_check( 'justify_hyphens', __( 'Hyphenate long words, so justified lines keep even spacing', 'tbe-child' ), $s['justify_hyphens'] );
	tbe_field_check( 'justify_narrow', __( 'Justify on phones too (narrower than 768 pixels)', 'tbe-child' ), $s['justify_narrow'] );
	tbe_field_text( 'justify_exclude', __( 'Leave these alone', 'tbe-child' ), $s['justify_exclude'], __( 'Optional CSS selectors, separated by commas, for example .my-poem, #intro. Scripture, the original languages, captions, notes, tables and citations are never justified.', 'tbe-child' ), 'large-text' );
	tbe_field_check( 'text_widows', __( 'Keep a short last word (three letters or fewer) on the line before it', 'tbe-child' ), $s['text_widows'] );
	tbe_field_check( 'text_dashes', __( 'Set thin spaces around dashes that cannot break', 'tbe-child' ), $s['text_dashes'] );
	echo '<p class="description">' . esc_html__( 'The Bible reader keeps its own setting.', 'tbe-child' ) . '</p>';
}

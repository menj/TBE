<?php
/**
 * Closing marks for the theme's article bodies and notes.
 * Adapted from MENJ's typographic markers (GPL-3.0-or-later) on 18 December 2026.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

function tbe_closing_hidden( int $id ): bool {
	return metadata_exists( 'post', $id, '_tbe_hide_mark' ) ? (bool) get_post_meta( $id, '_tbe_hide_mark', true ) : tbe_previous_mark_disabled( $id );
}

function tbe_closing_meta(): void {
	foreach ( tbe_publishing_options( 'closing' )['post_types'] as $type ) {
		register_post_meta(
			$type,
			'_tbe_hide_mark',
			array(
				'type'              => 'boolean',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'rest_sanitize_boolean',
				'auth_callback'     => static fn( $allowed, $key, $id ) => current_user_can( 'edit_post', $id ),
			)
		);
	}
	add_action(
		'add_meta_boxes',
		static function () {
			foreach ( tbe_publishing_options( 'closing' )['post_types'] as $type ) {
				add_meta_box(
					'tbe-closing',
					__( 'Closing mark', 'tbe-child' ),
					static function ( WP_Post $post ) {
						wp_nonce_field( 'tbe_mark_' . $post->ID, 'tbe_mark_nonce' );
						echo '<label><input type="checkbox" name="tbe_hide_mark" value="1" ' . checked( tbe_closing_hidden( $post->ID ), true, false ) . '> ' . esc_html__( 'Hide the closing mark on this entry', 'tbe-child' ) . '</label>';
					},
					$type,
					'side'
				);
			}
		}
	);
	add_action(
		'save_post',
		static function ( int $id ) {
			if ( ! isset( $_POST['tbe_mark_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['tbe_mark_nonce'] ) ), 'tbe_mark_' . $id ) || ! current_user_can( 'edit_post', $id ) || wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) ) {
				return;
			}
			update_post_meta( $id, '_tbe_hide_mark', empty( $_POST['tbe_hide_mark'] ) ? 0 : 1 );
		}
	);
}

function tbe_closing_image( array $settings ): string {
	if ( 'image' !== $settings['type'] || '' === $settings['image_url'] ) {
		return '';
	}
	$path = (string) wp_parse_url( $settings['image_url'], PHP_URL_PATH );
	return ! $settings['allow_svg'] && preg_match( '/\.svgz?$/i', $path ) ? '' : $settings['image_url'];
}

function tbe_closing_mark(): string {
	$id = (int) get_the_ID();
	$s  = tbe_publishing_options( 'closing' );
	if ( ! $id || tbe_closing_hidden( $id ) || is_feed() || post_password_required( $id ) || ( $s['disable_on_amp'] && ( ( function_exists( 'amp_is_request' ) && amp_is_request() ) || ( ! function_exists( 'amp_is_request' ) && function_exists( 'is_amp_endpoint' ) && is_amp_endpoint() ) ) ) ) {
		return '';
	}
	$image                              = tbe_closing_image( $s );
	$inner                              = $image ? sprintf( '<img data-tbe-ornament src="%s" alt="" width="%d" height="%d" loading="lazy" decoding="async">', esc_url( $image ), $s['image_size_px'], $s['image_size_px'] ) : esc_html( $s['symbol'] );
	$GLOBALS['tbe_closing_used'][ $id ] = true;
	$class                              = 'tbe-closing-mark' . ( $s['hide_on_mobile'] ? ' tbe-closing-mark--wide' : '' );
	return '<span class="' . esc_attr( $class ) . '" data-tbe-publishing="mark" aria-hidden="true">' . $inner . '</span>';
}

/**
 * Keep the original HTML byte for byte. Track closed paragraphs outside protected containers.
 * Only start tags with attributes need the WordPress attribute parser.
 */
function tbe_closing_insert( string $html, string $mark, string $mode, string $selector ): string {
	if ( 'append' === $mode ) {
		return $html . $mark;
	}
	$offset    = 0;
	$protected = array();
	$paragraph = null;
	$last      = null;
	$notes     = null;
	$match     = null;
	$unsafe    = array( 'blockquote', 'pre', 'code', 'script', 'style', 'textarea', 'table', 'ul', 'ol', 'figure', 'details', 'nav', 'aside', 'form', 'footer', 'header', 'template', 'svg' );
	$skip      = array( 'wp-block-footnotes', 'footnotes', 'tbe-sources', 'tbe-next', 'tbe-answer', 'tbe-passage', 'tbe-citation', 'tbe-bibliography', 'is-style-scripture', 'is-style-faq', 'wp-block-yoast-faq-block', 'rank-math-list', 'schema-faq' );
	foreach ( wp_html_split( $html ) as $part ) {
		$pos     = $offset;
		$offset += strlen( $part );
		if ( ! preg_match( '~^<(/?)([a-z][a-z0-9-]*)\b~i', $part, $m ) ) {
			continue;
		}
		$tag = strtolower( $m[2] );
		if ( $protected ) {
			if ( end( $protected ) === $tag ) {
				if ( $m[1] ) {
					array_pop( $protected );
				} else {
					$protected[] = $tag;
				}
			}
			continue;
		}
		if ( $m[1] ) {
			if ( 'p' === $tag && null !== $paragraph ) {
				$text = wp_strip_all_tags( substr( $html, $paragraph, $pos - $paragraph ) );
				if ( null === $notes && trim( str_replace( array( '&nbsp;', "\u{00A0}" ), '', $text ) ) !== '' ) {
					$last = $pos;
				}
				$paragraph = null;
			}
			continue;
		}
		$classes = array();
		$id      = '';
		$schema  = false;
		if ( str_contains( $part, '=' ) ) {
			$processor = new WP_HTML_Tag_Processor( $part );
			if ( $processor->next_tag() ) {
				$classes = preg_split( '/\s+/', (string) $processor->get_attribute( 'class' ) );
				$id      = (string) $processor->get_attribute( 'id' );
				$schema  = null !== $processor->get_attribute( 'itemtype' ) || null !== $processor->get_attribute( 'itemprop' );
			}
		}
		if ( null === $notes && ( array_intersect( $classes, array( 'wp-block-footnotes', 'footnotes', 'tbe-bibliography', 'tbe-sources' ) ) || 'footnotes' === $id ) ) {
			$notes = $pos;
		}
		if ( null === $match && '' !== $selector && ( '#' === $selector[0] ? substr( $selector, 1 ) === $id : in_array( substr( $selector, 1 ), $classes, true ) ) ) {
			$match = $pos;
		}
		if ( in_array( $tag, array( 'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'param', 'source', 'track', 'wbr' ), true ) ) {
			continue;
		}
		if ( $schema || in_array( $tag, $unsafe, true ) || array_intersect( $classes, $skip ) ) {
			$protected[] = $tag;
		} elseif ( 'p' === $tag ) {
			$paragraph = $offset;
		}
	}
	$at = match ( $mode ) {
		'selector' => $match,
		'before_footnotes' => $notes ?? $last,
		'after_footnotes' => null,
		default => $last ?? $notes,
	};
	return null === $at ? $html . $mark : substr_replace( $html, $mark, $at, 0 );
}

function tbe_closing_auto( $content ): string {
	$html = (string) $content;
	if ( ! tbe_toc_is_main() || tbe_request() || str_contains( $html, 'data-tbe-publishing="mark"' ) ) {
		return $html;
	}
	$s  = tbe_publishing_options( 'closing' );
	$id = (int) get_the_ID();
	if ( ! $s['enabled'] || ! in_array( get_post_type(), $s['post_types'], true ) || in_array( $id, $s['exclude_post_ids'], true ) || ( $s['exclude_categories'] && has_category( $s['exclude_categories'], $id ) ) || ( $s['exclude_tags'] && has_tag( $s['exclude_tags'], $id ) ) ) {
		return $html;
	}
	if ( $s['min_word_count'] && preg_match_all( '/[\p{L}\p{N}][\p{L}\p{M}\p{N}’\x27-]*/u', wp_strip_all_tags( $html ) ) < $s['min_word_count'] ) {
		return $html;
	}
	$mark = tbe_closing_mark();
	if ( '' === $mark ) {
		return $html;
	}
	if ( 'after_footnotes' === $s['placement_mode'] && is_singular( 'tbe_commentary' ) && ! empty( $GLOBALS['tbe_article_footnotes'] ) && tbe_article_template_has_sources() ) {
		$GLOBALS['tbe_mark_after_notes'][ $id ] = $mark;
		return $html;
	}
	return tbe_closing_insert( $html, $mark, $s['placement_mode'], $s['placement_selector'] );
}

function tbe_closing_after_notes( int $id ): string {
	$mark = $GLOBALS['tbe_mark_after_notes'][ $id ] ?? '';
	unset( $GLOBALS['tbe_mark_after_notes'][ $id ] );
	return $mark;
}

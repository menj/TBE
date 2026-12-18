<?php
/**
 * Citations for articles, commentary and individual references.
 * Citation templates by MENJ (GPL-2.0-or-later), adapted for TBE on 18 December 2026.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

function tbe_citation_labels(): array {
	return array(
		'apa'       => 'APA',
		'mla'       => 'MLA',
		'ieee'      => 'IEEE',
		'harvard'   => 'Harvard',
		'chicago'   => 'Chicago',
		'vancouver' => 'Vancouver',
		'ama'       => 'AMA',
		'asa'       => 'ASA',
		'turabian'  => 'Turabian',
		'wikipedia' => 'Wikipedia',
		'acs'       => 'ACS',
		'aip'       => 'AIP',
		'nlm'       => 'NLM',
		'aaa'       => 'AAA',
		'apsa'      => 'APSA',
		'oscola'    => 'OSCOLA',
		'nature'    => 'Nature',
		'acm'       => 'ACM',
		'bluebook'  => 'Bluebook',
		'iso690'    => 'ISO 690',
	);
}

function tbe_citation_exports(): array {
	return array(
		'bibtex'      => 'BibTeX',
		'ris'         => 'RIS',
		'endnote'     => 'EndNote',
		'csl-json'    => 'CSL-JSON',
		'cff'         => 'CFF',
		'dublin-core' => 'Dublin Core',
	);
}

function tbe_citation_templates( bool $inline = false ): array {
	if ( $inline ) {
		return array(
			'apa'       => '({author}, {publication_year})',
			'mla'       => '({author}{page})',
			'chicago'   => '({author} {publication_year}{page})',
			'harvard'   => '({author} {publication_year})',
			'vancouver' => '({ref_number})',
			'ieee'      => '[{ref_number}]',
			'ama'       => '({ref_number})',
			'asa'       => '({author} {publication_year})',
			'turabian'  => '({author} {publication_year}{page})',
			'wikipedia' => '({author} {publication_year})',
			'acs'       => '({ref_number})',
			'aip'       => '{ref_number}',
			'nlm'       => '({ref_number})',
			'aaa'       => '({author} {publication_year})',
			'apsa'      => '({author} {publication_year})',
			'oscola'    => '(n {ref_number})',
			'nature'    => '{ref_number}',
			'acm'       => '[{ref_number}]',
			'bluebook'  => '({author} {publication_year})',
			'iso690'    => '({author}, {publication_year})',
		);
	}
	return array(
		'apa'       => '{author}. ({publication_date}). {title}. <em>{sitename}</em>. {permalink}',
		'mla'       => '{author}. "{title}." <em>{sitename}</em>, {publication_date}, {permalink}',
		'chicago'   => '{author}. "{title}." <em>{sitename}</em>. Last modified {modified}. {permalink}',
		'harvard'   => '{author}. ({publication_date}). {title}. <em>{sitename}</em>. Available at: {permalink} (Accessed: {date})',
		'vancouver' => '{author}. {title}. <em>{sitename}</em>. {publication_date}; [cited {date}]. Available from: {permalink}',
		'ieee'      => '{author}, "{title}," <em>{sitename}</em>, {publication_date}. [Online]. Available: {permalink}. [Accessed: {date}]',
		'ama'       => '{author}. {title}. <em>{sitename}</em>. Published {publication_date}. Accessed {date}. {permalink}',
		'asa'       => '{author}. {publication_date}. "{title}." <em>{sitename}</em>. Retrieved {date} ({permalink})',
		'turabian'  => '{author}. "{title}." <em>{sitename}</em>. {publication_date}. {permalink}',
		'wikipedia' => '{{cite web |url={permalink_url} |title={title} |website={sitename} |author={author} |date={publication_date_dmy} |access-date={date_dmy} |language={language}}}',
		'acs'       => '{author}. {title}. <em>{sitename}</em> [Online] {publication_date}. {permalink} (accessed {date}).',
		'aip'       => '{author}, "{title}," <em>{sitename}</em> {publication_year}. [Online]. Available: {permalink}',
		'nlm'       => '{author}. {title}. <em>{sitename}</em> [Internet]. {publication_date} [cited {date}]. Available from: {permalink}',
		'aaa'       => '{author} {publication_date} {title}. <em>{sitename}</em>, electronic document, {permalink}, accessed {date}.',
		'apsa'      => '{author}. {publication_date}. "{title}." <em>{sitename}</em>. {permalink} (accessed {date}).',
		'oscola'    => '{author}, \'{title}\' (<em>{sitename}</em>, {publication_date}) &lt;{permalink}&gt; accessed {date}',
		'nature'    => '{author}. {title}. <em>{sitename}</em> {permalink} ({publication_year}).',
		'acm'       => '{author}. {publication_date}. {title}. <em>{sitename}</em>. Retrieved {date} from {permalink}',
		'bluebook'  => '{author}, <em>{title}</em>, {sitename} ({publication_date}), {permalink}.',
		'iso690'    => '{author}. {title}. <em>{sitename}</em> [online]. {publication_date} [viewed {date}]. Available from: {permalink}',
	);
}

/** Keep the commentary attribution in step with the theme's author node. */
function tbe_citation_authors( WP_Post $post, string $custom = '' ): array {
	if ( '' !== $custom ) {
		return array( $custom );
	}
	if ( 'tbe_commentary' === $post->post_type ) {
		return array( tbe_ld_author_node()['name'] );
	}
	$guest = sanitize_text_field( (string) get_post_meta( $post->ID, 'guest-author', true ) );
	if ( '' !== $guest ) {
		return array( $guest );
	}
	if ( function_exists( 'get_coauthors' ) ) {
		$authors = array_filter( array_map( 'sanitize_text_field', wp_list_pluck( (array) get_coauthors( $post->ID ), 'display_name' ) ) );
		if ( $authors ) {
			return array_values( $authors );
		}
	}
	return array( sanitize_text_field( (string) get_the_author_meta( 'display_name', $post->post_author ) ) ?: tbe_ld_author_node()['name'] );
}

function tbe_citation_names( array $authors, int $limit, bool $short = false ): string {
	if ( $short ) {
		$authors = array_map( static fn( $name ) => preg_replace( '/^.*\s/u', '', trim( $name ) ), $authors );
	}
	if ( count( $authors ) > $limit ) {
		return $authors[0] . ' et al.';
	}
	$last = array_pop( $authors );
	return $authors ? implode( ', ', $authors ) . ' & ' . $last : (string) $last;
}

/** Plain text for portable files. Escape only at the point of use. */
function tbe_citation_data( WP_Post $post, string $custom = '' ): array {
	$plain = static fn( $s ) => html_entity_decode( wp_strip_all_tags( (string) $s, true ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	return array(
		'id'            => $post->ID,
		'authors'       => tbe_citation_authors( $post, $custom ),
		'title'         => $plain( get_the_title( $post ) ),
		'site'          => $plain( get_bloginfo( 'name' ) ),
		'url'           => get_permalink( $post ),
		'language'      => substr( get_locale(), 0, 2 ),
		'issued'        => get_the_date( 'Y-m-d', $post ),
		'published'     => get_the_date( '', $post ),
		'publishedLong' => get_the_date( 'j F Y', $post ),
		'modified'      => get_the_modified_date( '', $post ),
		'date'          => wp_date( get_option( 'date_format' ) ),
		'dateLong'      => wp_date( 'j F Y' ),
	);
}

function tbe_citation_tokens( array $data, int $limit ): array {
	return array(
		'{author}'               => tbe_citation_names( $data['authors'], $limit ),
		'{sitename}'             => $data['site'],
		'{title}'                => $data['title'],
		'{language}'             => $data['language'],
		'{permalink_url}'        => $data['url'],
		'{publication_year}'     => substr( $data['issued'], 0, 4 ),
		'{publication_date}'     => $data['published'],
		'{publication_date_dmy}' => $data['publishedLong'],
		'{modified}'             => $data['modified'],
		'{date}'                 => $data['date'],
		'{date_dmy}'             => $data['dateLong'],
	);
}

function tbe_citation_format( array $data, string $style, int $limit ): string {
	$templates = tbe_citation_templates();
	$template  = $templates[ $style ] ?? $templates['apa'];
	$tokens    = tbe_citation_tokens( $data, $limit );
	if ( 'wikipedia' === $style ) {
		$tokens = array_map( static fn( $s ) => str_replace( '|', '{{!}}', $s ), $tokens );
	}
	$tokens                = array_map( 'esc_html', $tokens );
	$tokens['{permalink}'] = '<a href="' . esc_url( $data['url'] ) . '">' . esc_html( $data['url'] ) . '</a>';
	return strtr( $template, $tokens );
}

function tbe_citation_formats( array $atts, array $options ): array {
	$split   = static fn( $s ) => array_map( 'trim', explode( ',', (string) $s ) );
	$formats = empty( $atts['formats'] ) ? $options['enabled_formats'] : array_intersect( $split( $atts['formats'] ), array_keys( tbe_citation_labels() ) );
	$formats = array_diff( $formats, $split( $atts['exclude_formats'] ?? '' ) );
	return array_values( array_unique( $formats ) ) ?: array( 'apa' );
}

/** Limit the reference list to this rendering of this post, including notes embedded in the reader. */
function tbe_citation_reset( $content ) {
	$id = get_the_ID();
	if ( $id ) {
		unset( $GLOBALS['tbe_references'][ $id ] );
	}
	return $content;
}

function tbe_citation_reference( WP_Post $post, array $data ): array {
	$aliases = tbe_publishing_aliases( 'citations' );
	foreach ( array( 'cite_bibliography', 'tbe_bibliography', $aliases['list'] ) as $tag ) {
		if ( has_shortcode( $post->post_content, $tag ) ) {
			$refs = $GLOBALS['tbe_references'][ $post->ID ] ?? array();
			$key  = implode( '|', $data['authors'] );
			if ( ! isset( $refs[ $key ] ) ) {
				$refs[ $key ] = array(
					'data'    => $data,
					'number'  => count( $refs ) + 1,
					'anchor'  => wp_unique_id( 'tbe-ref-item-' ),
					'markers' => array(),
				);
			}
			$id                                     = wp_unique_id( 'tbe-ref-link-' );
			$refs[ $key ]['markers'][]              = $id;
			$GLOBALS['tbe_references'][ $post->ID ] = $refs;
			return array( $refs[ $key ]['number'], $refs[ $key ]['anchor'], $id );
		}
	}
	return array( 0, '', '' );
}

function tbe_bibliography( $atts = array() ): string {
	$items = $GLOBALS['tbe_references'][ get_the_ID() ] ?? array();
	if ( ! $items ) {
		return '';
	}
	$options = tbe_publishing_options( 'citations' );
	$attrs   = shortcode_atts(
		array(
			'style'       => '',
			'heading'     => __( 'References', 'tbe-child' ),
			'heading_tag' => 'h3',
			'numbered'    => 'true',
			'link_back'   => 'true',
		),
		$atts
	);
	$style   = isset( tbe_citation_labels()[ $attrs['style'] ] ) ? $attrs['style'] : $options['enabled_formats'][0];
	$heading = in_array( $attrs['heading_tag'], array( 'h2', 'h3', 'h4', 'h5', 'h6' ), true ) ? $attrs['heading_tag'] : 'h3';
	$list    = wp_validate_boolean( $attrs['numbered'] ) ? 'ol' : 'ul';
	$html    = '<section class="tbe-bibliography" data-tbe-publishing="references" role="doc-endnotes">';
	if ( '' !== $attrs['heading'] ) {
		$html .= '<' . $heading . ' data-no-toc>' . esc_html( $attrs['heading'] ) . '</' . $heading . '>';
	}
	$html .= '<' . $list . '>';
	foreach ( $items as $item ) {
		$html .= '<li id="' . esc_attr( $item['anchor'] ) . '">' . tbe_citation_format( $item['data'], $style, $options['et_al_threshold'] );
		if ( wp_validate_boolean( $attrs['link_back'] ) ) {
			foreach ( $item['markers'] as $i => $marker ) {
				/* translators: %d: position among the citations of this reference. */
				$label = sprintf( __( 'Return to citation %d', 'tbe-child' ), $i + 1 );
				$html .= ' <a role="doc-backlink" aria-label="' . esc_attr( $label ) . '" href="#' . esc_attr( $marker ) . '">↩' . ( count( $item['markers'] ) > 1 ? ( $i + 1 ) : '' ) . '</a>';
			}
		}
		$html .= '</li>';
	}
	unset( $GLOBALS['tbe_references'][ get_the_ID() ] );
	return $html . '</' . $list . '></section>';
}

function tbe_citation( $atts = array() ): string {
	$post    = get_post();
	$options = tbe_publishing_options( 'citations' );
	if ( ! $post || in_array( $post->ID, $options['excluded_posts'], true ) || post_password_required( $post ) ) {
		return '';
	}
	$attrs   = shortcode_atts(
		array(
			'style'           => 'apa',
			'mode'            => 'box',
			'show_copy'       => 'true',
			'show_export'     => 'true',
			'show_toggle'     => 'true',
			'custom_author'   => '',
			'formats'         => '',
			'exclude_formats' => '',
			'page'            => '',
			'link'            => 'true',
		),
		$atts
	);
	$formats = tbe_citation_formats( $attrs, $options );
	$style   = in_array( $attrs['style'], $formats, true ) ? $attrs['style'] : $formats[0];
	$data    = tbe_citation_data( $post, sanitize_text_field( $attrs['custom_author'] ) );
	$limit   = $options['et_al_threshold'];
	if ( 'bibliography' === $attrs['mode'] || is_feed() ) {
		return '<span class="tbe-citation-text" data-tbe-publishing="text">' . tbe_citation_format( $data, $style, $limit ) . '</span>';
	}
	list( $number, $anchor, $marker ) = tbe_citation_reference( $post, $data );
	if ( 'inline' === $attrs['mode'] || $number ) {
		$template = 'inline' === $attrs['mode'] ? tbe_citation_templates( true )[ $style ] : '[{ref_number}]';
		if ( ! $number && str_contains( $template, '{ref_number}' ) ) {
			$template = '({author}, {publication_year})';
		}
		$value = strtr(
			$template,
			array(
				'{author}'           => tbe_citation_names( $data['authors'], $limit, true ),
				'{publication_year}' => substr( $data['issued'], 0, 4 ),
				'{page}'             => '' !== $attrs['page'] ? ', p. ' . sanitize_text_field( $attrs['page'] ) : '',
				'{ref_number}'       => (string) $number,
			)
		);
		$text  = esc_html( $value );
		if ( wp_validate_boolean( $attrs['link'] ) ) {
			$text = '<a href="' . esc_url( $number ? '#' . $anchor : $data['url'] ) . '"' . ( $number ? ' role="doc-noteref"' : '' ) . '>' . $text . '</a>';
		}
		$tag = 'inline' === $attrs['mode'] ? 'span' : 'sup';
		return '<' . $tag . ' class="tbe-citation-text" data-tbe-publishing="inline"' . ( $number ? ' id="' . esc_attr( $marker ) . '"' : '' ) . '>' . $text . '</' . $tag . '>';
	}
	return tbe_citation_box( $data, $style, $formats, $options, $attrs );
}

/** A usable server-rendered citation even when scripting is off. */
function tbe_citation_box( array $data, string $style, array $formats, array $options, array $attrs ): string {
	$GLOBALS['tbe_citation_box_used'] = true;
	$data['tokens']                   = tbe_citation_tokens( $data, $options['et_al_threshold'] );
	$labels                           = tbe_citation_labels();
	$picker                           = $options['format_display_mode'];
	$toggle                           = $options['show_toggle'] && wp_validate_boolean( $attrs['show_toggle'] );
	$tag                              = $toggle ? 'details' : 'section';
	$title                            = $toggle ? 'summary' : 'strong';
	$id                               = wp_unique_id( 'tbe-citation-' );
	$class                            = 'tbe-citation tbe-citation--' . $options['box_style'] . ( $options['sharp_corners'] ? ' is-square' : '' );
	$html                             = '<' . $tag . ' class="' . esc_attr( $class ) . '" data-tbe-publishing="box" data-record="' . esc_attr( wp_json_encode( $data, JSON_HEX_AMP | JSON_HEX_TAG ) ) . '" data-selected="' . esc_attr( $style ) . '">';
	$html                            .= '<' . $title . ' class="tbe-citation__title">' . esc_html__( 'Cite this article', 'tbe-child' ) . '</' . $title . '>';
	$html                            .= '<div class="tbe-citation__body">';
	$label                            = esc_attr__( 'Citation format', 'tbe-child' );
	if ( count( $formats ) > 1 ) {
		if ( 'dropdown' === $picker ) {
			$html .= '<select hidden data-picker aria-label="' . $label . '">';
			foreach ( $formats as $key ) {
				$html .= '<option value="' . esc_attr( $key ) . '" ' . selected( $style, $key, false ) . '>' . esc_html( $labels[ $key ] ) . '</option>';
			}
			$html .= '</select>';
		} else {
			$tabs  = 'tabs' === $picker;
			$html .= '<div hidden class="tbe-citation__formats" role="' . ( $tabs ? 'tablist' : 'group' ) . '" aria-label="' . $label . '">';
			foreach ( $formats as $key ) {
				$active = $style === $key ? 'true' : 'false';
				$state  = $tabs ? 'role="tab" aria-selected="' . $active . '" tabindex="' . ( $style === $key ? '0' : '-1' ) . '" aria-controls="' . esc_attr( $id ) . '"' : 'aria-pressed="' . $active . '"';
				$html  .= '<button type="button" data-format="' . esc_attr( $key ) . '" ' . $state . '>' . esc_html( $labels[ $key ] ) . '</button>';
			}
			$html .= '</div>';
		}
	}
	$html .= '<div class="tbe-citation__text" id="' . esc_attr( $id ) . '" aria-live="polite"' . ( 'tabs' === $picker && count( $formats ) > 1 ? ' role="tabpanel" tabindex="0"' : '' ) . '>';
	$html .= '<span data-style="' . esc_attr( $style ) . '">' . tbe_citation_format( $data, $style, $options['et_al_threshold'] ) . '</span>';
	$html .= '</div><div hidden class="tbe-citation__actions">';
	if ( wp_validate_boolean( $attrs['show_copy'] ) ) {
		$html .= '<button type="button" data-copy>' . esc_html__( 'Copy citation', 'tbe-child' ) . '</button>';
	}
	if ( wp_validate_boolean( $attrs['show_export'] ) && $options['enabled_export_formats'] ) {
		$exports = tbe_citation_exports();
		$html   .= '<select data-export aria-label="' . esc_attr__( 'Download citation', 'tbe-child' ) . '"><option value="">' . esc_html__( 'Download as…', 'tbe-child' ) . '</option>';
		foreach ( $options['enabled_export_formats'] as $key ) {
			$html .= '<option value="' . esc_attr( $key ) . '">' . esc_html( $exports[ $key ] ) . '</option>';
		}
		$html .= '</select>';
	}
	$html .= '<span role="status" data-copied="' . esc_attr__( 'Copied', 'tbe-child' ) . '" data-failed="' . esc_attr__( 'Select the citation and copy it manually.', 'tbe-child' ) . '"></span></div></div>';
	return $html . '</' . $tag . '>';
}

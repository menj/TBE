<?php
/**
 * Article publishing tools. Keep editorial controls out of the Bible reader and the excerpts.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

/** One attribute definition for both PHP and the block editor. */
function tbe_publishing_attributes( string $tab ): array {
	$defaults = 'closing' === $tab ? array( 'useGlobalSettings' => true ) : array(
		'citationStyle'  => 'apa',
		'mode'           => 'box',
		'showExport'     => true,
		'showToggle'     => true,
		'showCopy'       => true,
		'showLink'       => true,
		'customAuthor'   => '',
		'formats'        => '',
		'excludeFormats' => '',
		'page'           => '',
	);
	return array_map(
		static fn( $value ) => array(
			'type'    => is_bool( $value ) ? 'boolean' : 'string',
			'default' => $value,
		),
		$defaults
	);
}

function tbe_citation_block( array $attrs ): string {
	return tbe_citation(
		array(
			'style'           => $attrs['citationStyle'],
			'mode'            => $attrs['mode'],
			'show_export'     => $attrs['showExport'],
			'show_toggle'     => $attrs['showToggle'],
			'show_copy'       => $attrs['showCopy'],
			'link'            => $attrs['showLink'],
			'custom_author'   => $attrs['customAuthor'],
			'formats'         => $attrs['formats'],
			'exclude_formats' => $attrs['excludeFormats'],
			'page'            => $attrs['page'],
		)
	);
}

function tbe_publishing_blocks(): array {
	return array(
		'citations' => 'tbe/citation',
		'closing'   => 'tbe/closing-mark',
	);
}

add_action(
	'init',
	static function () {
		$shortcodes = array();
		foreach ( tbe_publishing_blocks() as $tab => $name ) {
			$aliases = tbe_publishing_aliases( $tab );
			$args    = array(
				'attributes'      => tbe_publishing_attributes( $tab ),
				'render_callback' => 'closing' === $tab ? 'tbe_closing_mark' : 'tbe_citation_block',
				'supports'        => array( 'html' => false ),
			);
			register_block_type( $name, $args );
			if ( 'closing' === $tab ) {
				$shortcodes['tbe_mark'] = 'tbe_closing_mark';
			} else {
				$shortcodes['tbe_cite']         = 'tbe_citation';
				$shortcodes['tbe_bibliography'] = 'tbe_bibliography';
				add_filter( 'the_content', 'tbe_citation_reset', 8 );
			}
			if ( tbe_publishing_external( $tab ) ) {
				continue;
			}
			if ( ! WP_Block_Type_Registry::get_instance()->is_registered( $aliases['block'] ) ) {
				$args['supports']['inserter'] = false;
				register_block_type( $aliases['block'], $args );
			}
			if ( 'closing' === $tab ) {
				$shortcodes[ $aliases['shortcode'] ] = 'tbe_closing_mark';
				tbe_closing_meta();
				// After shortcodes, before TBE adds the passage, FAQ links and editorial panels.
				add_filter( 'the_content', 'tbe_closing_auto', 11 );
			} else {
				$shortcodes['cite']                  = 'tbe_citation';
				$shortcodes['cite_bibliography']     = 'tbe_bibliography';
				$shortcodes[ $aliases['shortcode'] ] = 'tbe_citation';
				$shortcodes[ $aliases['list'] ]      = 'tbe_bibliography';
				add_filter( 'the_content', 'tbe_citation_auto', 101 );
				add_action( 'wp_head', 'tbe_citation_head', 6 );
			}
		}
		foreach ( $shortcodes as $tag => $callback ) {
			if ( ! shortcode_exists( $tag ) ) {
				add_shortcode( $tag, $callback );
			}
		}
	},
	20
);

function tbe_citation_eligible( WP_Post $post, array $options ): bool {
	return ! tbe_request() && ! post_password_required( $post ) && in_array( $post->post_type, $options['post_types'], true ) && ! in_array( $post->ID, $options['excluded_posts'], true );
}

function tbe_citation_auto( $content ): string {
	$html = (string) $content;
	if ( ! tbe_toc_is_main() || preg_match( '/data-tbe-publishing="(?:box|text|inline|references)"/', $html ) ) {
		return $html;
	}
	$options = tbe_publishing_options( 'citations' );
	$post    = get_post();
	if ( ! $post || ! $options['auto_display'] || ! tbe_citation_eligible( $post, $options ) ) {
		return $html;
	}
	$box = tbe_citation();
	return 'top' === $options['display_position'] ? $box . $html : $html . $box;
}

function tbe_publishing_editor(): void {
	$blocks = array();
	foreach ( tbe_publishing_blocks() as $tab => $name ) {
		$aliases        = tbe_publishing_aliases( $tab );
		$blocks[ $tab ] = array(
			'name'       => $name,
			'attributes' => tbe_publishing_attributes( $tab ),
			'previous'   => ! tbe_publishing_external( $tab ) && has_block( $aliases['block'] ) ? $aliases['block'] : '',
		);
	}
	tbe_enqueue_theme_script( 'tbe-publishing-editor', 'assets/js/publishing-editor.js', array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-server-side-render' ), array( 'in_footer' => true ) );
	wp_localize_script(
		'tbe-publishing-editor',
		'tbePublishing',
		array(
			'blocks'  => $blocks,
			'formats' => tbe_citation_labels(),
			'mark'    => tbe_publishing_options( 'closing' )['symbol'],
		)
	);
}
add_action( 'enqueue_block_editor_assets', 'tbe_publishing_editor' );

add_action(
	'wp_enqueue_scripts',
	static function () {
		$mark = ! empty( $GLOBALS['tbe_closing_used'] );
		$box  = ! empty( $GLOBALS['tbe_citation_box_used'] );
		if ( ! $mark && ! $box ) {
			return;
		}
		tbe_enqueue_theme_style( 'tbe-publishing', 'assets/css/publishing.css', array( 'tbe-base' ) );
		if ( $mark ) {
			$s    = tbe_publishing_options( 'closing' );
			$rule = $s['use_css_variables'] ? '--tbe-mark-above:%1$s;--tbe-mark-before:%2$s' : 'margin-top:%1$s;margin-inline-start:%2$s';
			wp_add_inline_style( 'tbe-publishing', sprintf( '.tbe-closing-mark{' . $rule . '}', $s['margin_top'], $s['margin_left'] ) );
		}
		if ( $box ) {
			tbe_enqueue_theme_script(
				'tbe-citations',
				'assets/js/citations.js',
				array(),
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
			// Share the templates once. A page has only one visible citation per box and one permalink per citation.
			wp_add_inline_script( 'tbe-citations', 'window.tbeCitationTemplates=' . wp_json_encode( tbe_citation_templates(), JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
			if ( tbe_publishing_options( 'citations' )['enable_analytics'] && ! tbe_publishing_external( 'citations' ) ) {
				wp_localize_script(
					'tbe-citations',
					'tbeCitationCounts',
					array(
						'endpoint' => admin_url( 'admin-ajax.php' ),
						'nonce'    => wp_create_nonce( 'tbe_citation_count' ),
					)
				);
			}
		}
	},
	20
);

/** TBE owns Open Graph dates and type. Add only the extra article properties. */
function tbe_citation_head(): void {
	$post = get_queried_object();
	if ( ! is_singular() || ! $post instanceof WP_Post || is_feed() || '' !== tbe_seo_plugin() || defined( 'AIOSEO_VERSION' ) || defined( 'THE_SEO_FRAMEWORK_VERSION' ) ) {
		return;
	}
	$options = tbe_publishing_options( 'citations' );
	if ( ! tbe_citation_eligible( $post, $options ) ) {
		return;
	}
	if ( $options['show_google_scholar'] ) {
		$data = tbe_citation_data( $post );
		$tags = array(
			'title'             => $data['title'],
			'author'            => $data['authors'],
			'publication_date'  => str_replace( '-', '/', $data['issued'] ),
			'journal_title'     => $data['site'],
			'public_url'        => $data['url'],
			'fulltext_html_url' => $data['url'],
			'language'          => $data['language'],
			'author_orcid'      => get_post_meta( $post->ID, 'orcid', true ),
		);
		foreach ( $tags as $key => $values ) {
			foreach ( (array) $values as $value ) {
				if ( is_scalar( $value ) && '' !== $value ) {
					echo '<meta name="citation_' . esc_attr( $key ) . '" content="' . esc_attr( $value ) . '">' . "\n";
				}
			}
		}
	}
	if ( $options['show_og_academic'] ) {
		$terms  = get_the_terms( $post, 'tbe_commentary' === $post->post_type ? 'tbe_section' : 'category' );
		$author = (string) ( tbe_ld_author_node()['url'] ?? '' );
		if ( '' !== $author ) {
			echo '<meta property="article:author" content="' . esc_url( $author ) . '">' . "\n";
		}
		if ( is_array( $terms ) && $terms ) {
			echo '<meta property="article:section" content="' . esc_attr( $terms[0]->name ) . '">' . "\n";
		}
	}
}

/** Extend the single graph. Never emit a second article for an existing note. */
function tbe_publishing_graph( array &$page, array &$extra, WP_Post $post ): void {
	if ( tbe_request() || post_password_required( $post ) ) {
		return;
	}
	$url  = get_permalink( $post );
	$mark = tbe_publishing_options( 'closing' );
	if ( ! empty( $GLOBALS['tbe_closing_used'][ $post->ID ] ) && $mark['schema_enabled'] && ! tbe_publishing_external( 'closing' ) ) {
		$node  = array(
			'@type'    => $mark['schema_mode'],
			'@id'      => $url . '#closing-mark',
			'name'     => __( 'Closing mark', 'tbe-child' ),
			'isPartOf' => tbe_ld_ref( $page['@id'] ),
		);
		$image = tbe_closing_image( $mark );
		if ( $image ) {
			$node['image'] = array(
				'@type'      => 'ImageObject',
				'contentUrl' => $image,
			);
		}
		$extra[]           = $node;
		$page['hasPart'][] = tbe_ld_ref( $node['@id'] );
	}
	$options = tbe_publishing_options( 'citations' );
	if ( tbe_publishing_external( 'citations' ) || ! $options['show_jsonld'] || ! tbe_citation_eligible( $post, $options ) || '' !== tbe_seo_plugin() || defined( 'AIOSEO_VERSION' ) || defined( 'THE_SEO_FRAMEWORK_VERSION' ) ) {
		return;
	}
	$id = $url . '#article';
	foreach ( $extra as $index => $node ) {
		if ( ( $node['@id'] ?? '' ) === $id ) {
			$extra[ $index ]['@type'] = array( 'Article', 'ScholarlyArticle' );
			return;
		}
	}
	if ( ! empty( $page['mainEntity'] ) ) {
		return;
	}
	$extra[]            = array(
		'@type'            => array( 'Article', 'ScholarlyArticle' ),
		'@id'              => $id,
		'url'              => $url,
		'headline'         => wp_strip_all_tags( get_the_title( $post ) ),
		'author'           => tbe_ld_ref( tbe_ld_author_id() ),
		'datePublished'    => get_the_date( DATE_W3C, $post ),
		'dateModified'     => get_the_modified_date( DATE_W3C, $post ),
		'inLanguage'       => get_bloginfo( 'language' ),
		'mainEntityOfPage' => tbe_ld_ref( $page['@id'] ),
	);
	$page['mainEntity'] = tbe_ld_ref( $id );
}

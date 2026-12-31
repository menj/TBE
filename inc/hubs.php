<?php
/**
 * The subject hubs: Peccatism, the study of sin, at /peccatism/, and Saviourism, the study of salvation, at
 * /saviourism/ (0.10.62), and Worship and Practice at /worship/ (0.10.72). Each hub has a landing page and one page for each study, /peccatism/{study}/.
 * The other spelling, /saviorism/, answers with one 301 to the same page under /saviourism/.
 *
 * Data: data/hubs/{hub}.json (the hubs and their studies), data/hubs/sources.json (the sources they cite, by id)
 * and data/hubs/elsewhere.json (pages of other sites that a study can point to, 0.10.72). A study names its passages; their text is read from the
 * bundled ESV when the page is drawn, so a quotation block can never differ from it. Phrases quoted inside the
 * prose are listed in the study's "quotes", and tools/test_hubs.php checks each one against the ESV.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

final class TBE_Hubs {

	/** The hubs, in the order they are listed. */
	public const IDS = array( 'peccatism', 'saviourism', 'worship' );

	/** One-page subjects of Theological Studies (inc/theology.php) that have studies under them too (0.10.64). */
	public const SUBJECTS = array( 'biblical-ethics', 'prophetology', 'theology-proper' );

	private static function read( string $name ): array {
		static $cache = array();
		if ( ! isset( $cache[ $name ] ) ) {
			$file           = TBE_DIR . '/data/hubs/' . $name . '.json';
			$read           = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
			$cache[ $name ] = is_array( $read ) ? $read : array();
		}
		return $cache[ $name ];
	}

	/** One hub with its studies, or null. */
	public static function hub( string $id ): ?array {
		if ( ! in_array( $id, self::IDS, true ) ) {
			return null;
		}
		$hub = self::read( $id );
		return empty( $hub['topics'] ) ? null : $hub;
	}

	/** @return array<string,array> Every hub that has its data file, by id. */
	public static function all(): array {
		$out = array();
		foreach ( self::IDS as $id ) {
			$hub = self::hub( $id );
			if ( $hub ) {
				$out[ $id ] = $hub;
			}
		}
		return $out;
	}

	/** What a study belongs to: a hub, or a subject that has studies. Null for any other name. */
	public static function parent( string $id ): ?array {
		if ( ! in_array( $id, self::SUBJECTS, true ) ) {
			return self::hub( $id );
		}
		$subject = self::read( $id );
		return empty( $subject['topics'] ) ? null : $subject;
	}

	/** @return array<string,array> Everything that has studies, by id: the hubs, then the subjects. */
	public static function parents(): array {
		$out = self::all();
		foreach ( self::SUBJECTS as $id ) {
			$subject = self::parent( $id );
			if ( $subject ) {
				$out[ $id ] = $subject;
			}
		}
		return $out;
	}

	/** @return array<string,array> The studies of a hub or subject by id, in the order of its groups. */
	public static function topics( string $hub ): array {
		static $cache = array();
		if ( ! isset( $cache[ $hub ] ) ) {
			$data  = self::parent( $hub );
			$byid  = $data ? array_column( $data['topics'], null, 'id' ) : array();
			$order = $data ? array_merge( ...array_column( $data['groups'], 'topics' ) ) : array();
			$out   = array();
			foreach ( $order as $id ) {
				if ( isset( $byid[ $id ] ) ) {
					$out[ $id ] = $byid[ $id ];
				}
			}
			$cache[ $hub ] = $out + $byid;
		}
		return $cache[ $hub ];
	}

	public static function topic( string $hub, string $id ): ?array {
		return self::topics( $hub )[ $id ] ?? null;
	}

	public static function source( string $id ): ?array {
		return self::read( 'sources' )[ $id ] ?? null;
	}

	/** A page of another site with its site, or null. */
	public static function elsewhere( string $id ): ?array {
		$list = self::read( 'elsewhere' );
		$page = $list['pages'][ $id ] ?? null;
		$site = $page ? $list['sites'][ $page['site'] ] ?? null : null;
		return $site ? $page + array(
			'name'  => $site['name'],
			'about' => $site['about'],
		) : null;
	}

	public static function url( string $hub, string $topic = '' ): string {
		return home_url( '/' . $hub . '/' . ( '' !== $topic ? $topic . '/' : '' ) );
	}

	/** @return array<int,array{0:string,1:string}> The hub and study pairs that read a chapter, as [hub, study]. */
	public static function for_chapter( string $book, int $chapter ): array {
		static $index = null;
		if ( null === $index ) {
			$index = array();
			foreach ( array_keys( self::parents() ) as $hub ) {
				foreach ( self::topics( $hub ) as $id => $topic ) {
					foreach ( array_merge( (array) $topic['passages'], (array) $topic['see'] ) as $ref ) {
						$p = TBE_Bible::parse_reference( (string) $ref );
						if ( $p ) {
							$index[ $p['book'] . ':' . $p['chapter'] ][ $hub . '/' . $id ] = array( $hub, (string) $id );
						}
					}
				}
			}
		}
		return array_values( $index[ $book . ':' . $chapter ] ?? array() );
	}
}

/** A study's text: links and emphasis from the data file, then scripture references as links with hover cards. */
function tbe_hub_text( string $html, string $tag = 'p' ): string {
	$allowed = array(
		'a'    => array( 'href' => true ),
		'em'   => array(),
		'i'    => array(),
		'span' => array( 'lang' => true ),
	);
	$html    = wp_kses( $html, $allowed );
	// The data writes site addresses from the root; a site in a folder needs its own home address.
	$html = (string) preg_replace_callback( '#href="(/[^"]*)"#', static fn( $m ) => 'href="' . esc_url( home_url( $m[1] ) ) . '"', $html );
	return tbe_linkify_references( '<' . $tag . '>' . $html . '</' . $tag . '>' );
}

/** @param string[] $paras */
function tbe_hub_paras( array $paras ): string {
	return implode( '', array_map( static fn( $p ) => tbe_hub_text( (string) $p ), $paras ) );
}

/** A passage as a quotation block, its text read from the bundled ESV. '' when the text is missing. */
function tbe_hub_passage( string $ref ): string {
	$p = TBE_Bible::parse_reference( $ref );
	if ( ! $p || ! $p['vstart'] ) {
		return '';
	}
	$text = '';
	foreach ( TBE_Bible::chapter( $p['book'], $p['chapter'] ) ?: array() as $verse ) {
		if ( $verse['n'] >= $p['vstart'] && $verse['n'] <= $p['vend'] ) {
			$text .= ( $p['vend'] > $p['vstart'] ? '<sup class="tbe-hub__vn">' . (int) $verse['n'] . '</sup>' : '' ) . esc_html( trim( (string) preg_replace( '/\s+/u', ' ', (string) $verse['t'] ) ) ) . ' ';
		}
	}
	if ( '' === $text ) {
		return '';
	}
	return '<blockquote class="tbe-hub__passage tbe-scripture"><p>' . trim( $text ) . '</p><cite><a href="' . esc_url( TBE_Bible::url( $p['book'], $p['chapter'], $p['vstart'] ) ) . '">' . esc_html( TBE_Bible::label( $p['book'], $p['chapter'], $p['vstart'], $p['vend'] ) ) . '</a></cite></blockquote>';
}

/** Links to passages. @param string[] $refs */
function tbe_hub_refs( array $refs ): string {
	$out = '';
	foreach ( $refs as $ref ) {
		$p = TBE_Bible::parse_reference( (string) $ref );
		if ( $p ) {
			$out .= '<a href="' . esc_url( TBE_Bible::url( $p['book'], $p['chapter'], $p['vstart'] ? $p['vstart'] : null ) ) . '">' . esc_html( TBE_Bible::label( $p['book'], $p['chapter'], $p['vstart'], $p['vend'] ) ) . '</a>';
		}
	}
	return '' === $out ? '' : '<div class="tbe-chips">' . $out . '</div>';
}

/** One source as a reference: author, title, where and when, with a link when there is one. */
function tbe_hub_source( string $id ): string {
	$s = TBE_Hubs::source( $id );
	if ( ! $s ) {
		return '';
	}
	$url   = (string) ( $s['url'] ?? ( isset( $s['doi'] ) ? 'https://doi.org/' . $s['doi'] : '' ) );
	$title = '<em>' . esc_html( (string) $s['title'] ) . '</em>';
	if ( isset( $s['journal'] ) ) {
		$title = '“' . esc_html( (string) $s['title'] ) . '”';
	}
	$where = array();
	if ( isset( $s['journal'] ) ) {
		/* translators: 1: journal, 2: volume, 3: pages */
		$where[] = sprintf( __( '%1$s %2$s: %3$s', 'tbe-child' ), '<em>' . esc_html( (string) $s['journal'] ) . '</em>', esc_html( (string) $s['volume'] ), esc_html( (string) $s['pages'] ) );
	}
	if ( ! empty( $s['year'] ) && 'primary' === $s['kind'] ) {
		$where[] = esc_html( (string) $s['year'] );
	}
	if ( isset( $s['publisher'] ) ) {
		$where[] = esc_html( (string) $s['publisher'] );
	}
	if ( ! empty( $s['year'] ) && 'primary' !== $s['kind'] ) {
		$where[] = esc_html( (string) $s['year'] );
	}
	return esc_html( (string) $s['author'] ) . ', ' . ( '' !== $url ? '<a href="' . esc_url( $url ) . '" rel="external noopener">' . $title . '</a>' : $title ) . ( $where ? ', ' . implode( ', ', $where ) : '' ) . '.';
}

/** @param string[] $ids */
function tbe_hub_sources( array $ids ): string {
	$items = implode( '', array_map( static fn( $id ) => '<li>' . tbe_hub_source( (string) $id ) . '</li>', array_filter( $ids, static fn( $id ) => null !== TBE_Hubs::source( (string) $id ) ) ) );
	return '' === $items ? '' : '<ul class="tbe-hub__sources">' . $items . '</ul>';
}

/**
 * A table of lexicon words: the word, its gloss, how often it is used, and a note where the hub gives one.
 *
 * @param array<int,array{0:string,1:string}> $words
 */
function tbe_hub_words( array $words ): string {
	$counts = array();
	$rows   = '';
	foreach ( $words as [ $num, $note ] ) {
		$entry = TBE_Lexicon::entry( $num );
		if ( ! $entry ) {
			continue;
		}
		$lang = TBE_Lexicon::language( $num );
		if ( ! isset( $counts[ $lang ] ) ) {
			$counts[ $lang ] = array_column( TBE_Lexicon::index( $lang ), 3, 0 );
		}
		$code  = 'hebrew' === $lang ? 'he' : 'grc';
		$rows .= '<tr><th scope="row"><a href="' . esc_url( TBE_Lexicon::url( $num ) ) . '" lang="' . $code . '" class="tbe-hub__word">' . esc_html( (string) $entry['s'][0]['w'] ) . '</a> <span class="tbe-muted">' . esc_html( $num ) . '</span></th>'
			. tbe_hub_text( esc_html( '' !== $note ? $note : ucfirst( (string) $entry['s'][0]['g'] ) ), 'td' )
			. '<td class="tbe-hub__count">' . esc_html( number_format_i18n( (int) ( $counts[ $lang ][ $num ] ?? 0 ) ) ) . '</td></tr>';
	}
	if ( '' === $rows ) {
		return '';
	}
	return '<div class="tbe-tablewrap" tabindex="0" role="region" aria-label="' . esc_attr__( 'Hebrew and Greek words', 'tbe-child' ) . '"><table class="tbe-table tbe-hub__words"><thead><tr><th scope="col">' . esc_html__( 'Word', 'tbe-child' ) . '</th><th scope="col">' . esc_html__( 'Meaning', 'tbe-child' ) . '</th><th scope="col">' . esc_html__( 'Uses', 'tbe-child' ) . '</th></tr></thead><tbody>' . $rows . '</tbody></table></div>';
}

/** How sure the evidence is, and how widely the reading is held: two separate questions, shown separately. */
function tbe_hub_labels(): array {
	return array(
		'confidence' => array(
			'established' => __( 'Established', 'tbe-child' ),
			'probable'    => __( 'Probable', 'tbe-child' ),
			'disputed'    => __( 'Disputed', 'tbe-child' ),
			'uncertain'   => __( 'Uncertain', 'tbe-child' ),
		),
		'reception'  => array(
			'mainstream'         => __( 'Widely held', 'tbe-child' ),
			'minority'           => __( 'A minority view', 'tbe-child' ),
			'tradition_specific' => __( 'Depends on the tradition', 'tbe-child' ),
			'unknown'            => __( 'Not surveyed', 'tbe-child' ),
		),
	);
}

/** Commentary notes on the verses a study quotes, five at most. */
function tbe_hub_notes( array $topic ): string {
	$items = array();
	foreach ( (array) $topic['passages'] as $ref ) {
		$p = TBE_Bible::parse_reference( (string) $ref );
		if ( ! $p || ! $p['vstart'] ) {
			continue;
		}
		foreach ( tbe_commentary_for_chapter( $p['book'], $p['chapter'] ) as $post ) {
			$from = (int) get_post_meta( $post->ID, 'tbe_vstart', true );
			$to   = max( $from, (int) get_post_meta( $post->ID, 'tbe_vend', true ) );
			if ( $from && $from <= $p['vend'] && $to >= $p['vstart'] ) {
				$items[ $post->ID ] = '<li><a href="' . esc_url( (string) get_permalink( $post ) ) . '">' . esc_html( get_the_title( $post ) ) . '</a></li>';
			}
		}
	}
	return $items ? '<ul class="tbe-hub__list">' . implode( '', array_slice( $items, 0, 5 ) ) . '</ul>' : '';
}

/** The items of a list of studies given as "hub/study", each with its question. @param string[] $paths */
function tbe_hub_related_items( array $paths ): string {
	$items = '';
	foreach ( $paths as $path ) {
		[ $hub, $id ] = explode( '/', (string) $path, 2 ) + array( '', '' );
		$topic        = TBE_Hubs::topic( $hub, $id );
		if ( $topic ) {
			$items .= '<li><a href="' . esc_url( TBE_Hubs::url( $hub, $id ) ) . '">' . esc_html( (string) $topic['title'] ) . '</a> <span class="tbe-muted">' . esc_html( (string) $topic['question'] ) . '</span></li>';
		}
	}
	return $items;
}

/** Links to studies, as a list. '' when there are none. @param string[] $paths */
function tbe_hub_related( array $paths ): string {
	$items = tbe_hub_related_items( $paths );
	return '' === $items ? '' : '<ul class="tbe-hub__list">' . $items . '</ul>';
}

/** Pages of other sites on the same question, each with its site and what kind of site it is. '' when there are none. @param string[] $ids */
function tbe_hub_elsewhere( array $ids ): string {
	$items = '';
	foreach ( array_filter( array_map( array( 'TBE_Hubs', 'elsewhere' ), $ids ) ) as $page ) {
		$items .= '<li><a href="' . esc_url( (string) $page['url'] ) . '" rel="external noopener">' . esc_html( (string) $page['title'] ) . '</a> <span class="tbe-muted">' . esc_html( $page['name'] . ', ' . $page['about'] ) . '</span></li>';
	}
	return '' === $items ? '' : '<h2 class="tbe-ornament" id="elsewhere">' . esc_html__( 'Read elsewhere', 'tbe-child' ) . '</h2><ul class="tbe-hub__list">' . $items . '</ul>';
}

/** The studies of a hub or subject as cards, under the titles of its groups. */
function tbe_hub_cards( array $hub ): string {
	$id     = (string) $hub['id'];
	$topics = TBE_Hubs::topics( $id );
	$out    = '<h2 class="tbe-ornament" id="studies">' . esc_html__( 'The studies', 'tbe-child' ) . '</h2>';
	foreach ( (array) $hub['groups'] as $group ) {
		$out .= '<h3 class="tbe-hub__group">' . esc_html( (string) $group['title'] ) . '</h3><ul class="tbe-hub__cards">';
		foreach ( (array) $group['topics'] as $t ) {
			if ( isset( $topics[ $t ] ) ) {
				$out .= '<li><a class="tbe-hub__card" href="' . esc_url( TBE_Hubs::url( $id, (string) $t ) ) . '"><span class="tbe-hub__cardtitle">' . esc_html( (string) $topics[ $t ]['title'] ) . '</span><span class="tbe-hub__cardtext">' . esc_html( (string) $topics[ $t ]['question'] ) . '</span></a></li>';
			}
		}
		$out .= '</ul>';
	}
	return $out;
}

/** The contents box of a hub page, made from the page's own headings. */
function tbe_hub_contents( string $html ): string {
	return function_exists( 'tbe_toc_box' ) ? tbe_toc_box( tbe_toc_tree( tbe_toc_items( $html, array( 2 ) ) ), __( 'Contents', 'tbe-child' ), 'collapsible' ) : '';
}

/** The citation box of a hub page, with the site as author and the date the text was last changed. */
function tbe_hub_citation( string $title, string $url, string $updated ): string {
	if ( ! function_exists( 'tbe_citation_box' ) || ! function_exists( 'tbe_publishing_options' ) ) {
		return '';
	}
	$options = tbe_publishing_options( 'citations' );
	if ( ! $options['auto_display'] ) {
		return '';
	}
	$time    = (int) strtotime( $updated . ' 12:00:00 UTC' );
	$formats = tbe_citation_formats( array(), $options );
	$shown   = (string) wp_date( (string) get_option( 'date_format' ), $time );
	return tbe_citation_box(
		array(
			'id'            => 0,
			'authors'       => array( tbe_site_author_name() ),
			'title'         => $title,
			'site'          => html_entity_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ),
			'url'           => $url,
			'language'      => substr( get_locale(), 0, 2 ),
			'issued'        => $updated,
			'published'     => $shown,
			'publishedLong' => (string) wp_date( 'j F Y', $time ),
			'modified'      => $shown,
			'date'          => (string) wp_date( (string) get_option( 'date_format' ) ),
			'dateLong'      => (string) wp_date( 'j F Y' ),
		),
		in_array( 'apa', $formats, true ) ? 'apa' : $formats[0],
		$formats,
		$options,
		array(
			'show_toggle' => 'true',
			'show_copy'   => 'true',
			'show_export' => 'true',
		)
	);
}

/** The table that compares churches or theories. Its last cell in each row lists source ids. */
function tbe_hub_table( array $table ): string {
	$head = '<th scope="col">' . esc_html( (string) ( $table['first'] ?? __( 'Tradition', 'tbe-child' ) ) ) . '</th>';
	foreach ( (array) $table['columns'] as $column ) {
		$head .= '<th scope="col">' . esc_html( (string) $column ) . '</th>';
	}
	$body = '';
	foreach ( (array) $table['rows'] as $row ) {
		$ids   = (array) array_pop( $row );
		$name  = (string) array_shift( $row );
		$cells = '';
		foreach ( $row as $cell ) {
			$cells .= tbe_hub_text( (string) $cell, 'td' );
		}
		$links = array();
		foreach ( $ids as $id ) {
			$s = TBE_Hubs::source( (string) $id );
			if ( $s ) {
				$short   = esc_html( (string) $s['title'] );
				$links[] = isset( $s['url'] ) ? '<a href="' . esc_url( (string) $s['url'] ) . '" rel="external noopener">' . $short . '</a>' : $short;
			}
		}
		$body .= '<tr><th scope="row">' . esc_html( $name ) . '</th>' . $cells . ( count( $row ) < count( (array) $table['columns'] ) ? '<td>' . implode( '; ', $links ) . '</td>' : '' ) . '</tr>';
	}
	return '<div class="tbe-tablewrap" tabindex="0" role="region" aria-label="' . esc_attr__( 'Comparison table', 'tbe-child' ) . '"><table class="tbe-table tbe-hub__table"><thead><tr>' . $head . '</tr></thead><tbody>' . $body . '</tbody></table></div>';
}

/** @param array<int,array{0:string,1:string,2:string}> $rows When, what, and a path on this site or ''. */
function tbe_hub_timeline( array $rows ): string {
	$out = '<ol class="tbe-hub__timeline">';
	foreach ( $rows as [ $when, $text, $link ] ) {
		$text = esc_html( (string) $text );
		$out .= '<li><span class="tbe-hub__when">' . esc_html( (string) $when ) . '</span><span>' . ( '' !== $link ? '<a href="' . esc_url( home_url( (string) $link ) ) . '">' . $text . '</a>' : $text ) . '</span></li>';
	}
	return $out . '</ol>';
}

/**
 * Links to the pages before and after one in a list.
 *
 * @param array<string,array{0:string,1:string}> $pages Address and title by id, in order.
 */
function tbe_hub_pager( array $pages, string $id, string $label ): string {
	$keys = array_map( 'strval', array_keys( $pages ) );
	$at   = (int) array_search( $id, $keys, true );
	$prev = $pages[ $keys[ $at - 1 ] ?? '' ] ?? null;
	$next = $pages[ $keys[ $at + 1 ] ?? '' ] ?? null;
	return '<nav class="tbe-pager" aria-label="' . esc_attr( $label ) . '">'
		. ( $prev ? '<a rel="prev" href="' . esc_url( $prev[0] ) . '"><span aria-hidden="true">←</span> ' . esc_html( $prev[1] ) . '</a>' : '<span></span>' )
		. ( $next ? '<a rel="next" href="' . esc_url( $next[0] ) . '">' . esc_html( $next[1] ) . ' <span aria-hidden="true">→</span></a>' : '<span></span>' ) . '</nav>';
}

/** A hub's landing page. */
function tbe_view_hub( array $hub ): string {
	$id     = (string) $hub['id'];
	$topics = TBE_Hubs::topics( $id );

	$body = '<h2 class="tbe-ornament" id="questions">' . esc_html__( 'Questions and short answers', 'tbe-child' ) . '</h2><div class="tbe-hub__questions">';
	foreach ( (array) $hub['questions'] as $q ) {
		$links = '';
		foreach ( (array) $q['topics'] as $t ) {
			if ( isset( $topics[ $t ] ) ) {
				$links .= '<a href="' . esc_url( TBE_Hubs::url( $id, (string) $t ) ) . '">' . esc_html( (string) $topics[ $t ]['title'] ) . '</a>';
			}
		}
		$body .= '<section class="tbe-hub__question"><h3>' . esc_html( (string) $q['q'] ) . '</h3>' . tbe_hub_text( (string) $q['a'] ) . '<div class="tbe-chips">' . $links . '</div></section>';
	}
	$body .= '</div>' . tbe_hub_cards( $hub );

	$body    .= '<h2 class="tbe-ornament" id="words">' . esc_html__( 'Hebrew and Greek words', 'tbe-child' ) . '</h2>' . tbe_hub_words( (array) $hub['words'] );
	$compared = array(
		'saviourism' => __( 'Theories of atonement compared', 'tbe-child' ),
		'worship'    => __( 'The practices compared', 'tbe-child' ),
	);
	$body    .= '<h2 class="tbe-ornament" id="compared">' . esc_html( $compared[ $id ] ?? __( 'The traditions compared', 'tbe-child' ) ) . '</h2>' . tbe_hub_table( (array) $hub['table'] );
	$body    .= '<h2 class="tbe-ornament" id="timeline">' . esc_html__( 'Timeline', 'tbe-child' ) . '</h2>' . tbe_hub_timeline( (array) $hub['timeline'] );
	$body    .= '<h2 class="tbe-ornament" id="reading">' . esc_html__( 'Further reading', 'tbe-child' ) . '</h2>' . tbe_hub_sources( (array) $hub['further'] );

	$out  = '<div class="tbe-reader tbe-hub">';
	$out .= tbe_theology_eyebrow( (string) $hub['academic'] );
	$out .= '<h1 class="tbe-title">' . esc_html( (string) $hub['name'] ) . '</h1>';
	$out .= '<p class="tbe-title-sub">' . esc_html( (string) $hub['subtitle'] ) . '</p>';
	$out .= tbe_hub_paras( (array) $hub['intro'] ) . tbe_hub_contents( $body ) . $body;
	return $out . tbe_hub_citation( (string) $hub['name'], TBE_Hubs::url( $id ), max( array_column( $topics, 'updated' ) ) ) . '</div>';
}

/** One study. */
function tbe_view_hub_topic( array $hub, array $topic ): string {
	$id     = (string) $hub['id'];
	$labels = tbe_hub_labels();
	$weight = (array) $topic['assessment'];

	$body  = '<h2 class="tbe-ornament" id="passages">' . esc_html__( 'The passages', 'tbe-child' ) . '</h2>';
	$body .= implode( '', array_map( 'tbe_hub_passage', (array) $topic['passages'] ) );
	if ( $topic['see'] ) {
		$body .= '<div class="tbe-hub__see"><span class="tbe-muted">' . esc_html__( 'See also', 'tbe-child' ) . '</span>' . tbe_hub_refs( (array) $topic['see'] ) . '</div>';
	}
	$body .= '<h2 class="tbe-ornament" id="context">' . esc_html__( 'What the texts say', 'tbe-child' ) . '</h2>' . tbe_hub_paras( (array) $topic['context'] );
	$body .= '<h2 class="tbe-ornament" id="words">' . esc_html__( 'The words', 'tbe-child' ) . '</h2>' . tbe_hub_paras( (array) $topic['language'] )
		. tbe_hub_words( array_map( static fn( $n ) => array( (string) $n, '' ), (array) $topic['words'] ) );
	$body .= '<h2 class="tbe-ornament" id="readings">' . esc_html__( 'How it has been read', 'tbe-child' ) . '</h2><dl class="tbe-hub__readings">';
	foreach ( (array) $topic['readings'] as $reading ) {
		$body .= '<dt>' . esc_html( (string) $reading['name'] ) . '</dt>' . tbe_hub_text( (string) $reading['text'], 'dd' );
	}
	$body .= '</dl>';
	if ( $topic['history'] ) {
		$body .= '<h2 class="tbe-ornament" id="history">' . esc_html__( 'History', 'tbe-child' ) . '</h2>' . tbe_hub_paras( (array) $topic['history'] );
	}
	$body .= '<h2 class="tbe-ornament" id="assessment">' . esc_html__( 'Our assessment', 'tbe-child' ) . '</h2><div class="tbe-hub__assessment">' . tbe_hub_text( (string) $weight['text'] )
		. '<p class="tbe-hub__weight"><span>' . esc_html__( 'Evidence:', 'tbe-child' ) . ' <strong>' . esc_html( $labels['confidence'][ $weight['confidence'] ] ?? '' ) . '</strong></span><span>' . esc_html__( 'Reception:', 'tbe-child' ) . ' <strong>' . esc_html( $labels['reception'][ $weight['reception'] ] ?? '' ) . '</strong></span></p></div>';
	$notes = tbe_hub_notes( $topic );
	if ( '' !== $notes ) {
		$body .= '<h2 class="tbe-ornament" id="notes">' . esc_html__( 'Commentary on these verses', 'tbe-child' ) . '</h2>' . $notes;
	}
	$body .= '<h2 class="tbe-ornament" id="related">' . esc_html__( 'Related studies', 'tbe-child' ) . '</h2><ul class="tbe-hub__list">' . tbe_hub_related_items( (array) $topic['related'] ) . tbe_evidence_items( TBE_Evidence::for_question( $id . '/' . $topic['id'] ) ) . '</ul>';
	$body .= tbe_hub_elsewhere( (array) ( $topic['elsewhere'] ?? array() ) );
	$body .= '<h2 class="tbe-ornament" id="sources">' . esc_html__( 'Sources', 'tbe-child' ) . '</h2>' . tbe_hub_sources( (array) $topic['sources'] );

	$out  = '<div class="tbe-reader tbe-hub tbe-hub--study">';
	$out .= '<p class="tbe-eyebrow tbe-center"><a href="' . esc_url( TBE_Hubs::url( $id ) ) . '">' . esc_html( (string) $hub['name'] ) . '</a></p>';
	$out .= '<h1 class="tbe-title">' . esc_html( (string) $topic['title'] ) . '</h1>';
	$out .= '<p class="tbe-title-sub">' . esc_html( (string) $topic['question'] ) . '</p>';
	$out .= tbe_hub_contents( $body ) . $body;

	// The studies before and after this one, in the hub's order.
	$titles = array();
	foreach ( TBE_Hubs::topics( $id ) as $key => $study ) {
		$titles[ $key ] = array( TBE_Hubs::url( $id, (string) $key ), (string) $study['title'] );
	}
	$out .= tbe_hub_pager( $titles, (string) $topic['id'], __( 'Studies', 'tbe-child' ) );
	return $out . tbe_hub_citation( (string) $topic['title'], TBE_Hubs::url( $id, (string) $topic['id'] ), (string) $topic['updated'] ) . '</div>';
}

/** On a Bible chapter: the studies and the questions of Theological Studies that read it. '' when there are none. */
function tbe_hub_chapter_note( string $book, int $chapter ): string {
	$rows = array();
	foreach ( TBE_Hubs::for_chapter( $book, $chapter ) as [ $hub, $id ] ) {
		$rows[] = array( TBE_Hubs::url( $hub, $id ), (string) TBE_Hubs::topic( $hub, $id )['title'], (string) TBE_Hubs::parent( $hub )['name'] );
	}
	foreach ( TBE_Theology::for_chapter( $book, $chapter ) as [ $id, $question ] ) {
		$rows[] = array( TBE_Theology::url( $id, (string) $question['id'] ), (string) $question['question'], (string) TBE_Theology::section( $id )['name'] );
	}
	foreach ( TBE_Evidence::for_chapter( $book, $chapter ) as $id => $proposition ) {
		$rows[] = array( TBE_Evidence::url( (string) $id ), (string) $proposition['statement'], __( 'Evidence', 'tbe-child' ) );
	}
	foreach ( TBE_Difficulties::for_chapter( $book, $chapter ) as $id => $difficulty ) {
		$rows[] = array( TBE_Difficulties::url( (string) $id ), (string) $difficulty['title'], __( 'Difficulties', 'tbe-child' ) );
	}
	foreach ( TBE_Prophecies::for_chapter( $book, $chapter ) as $id => $prophecy ) {
		$rows[] = array( TBE_Prophecies::url( (string) $id ), (string) $prophecy['title'], __( 'Prophecies', 'tbe-child' ) );
	}
	foreach ( TBE_History::PAGES as $list ) {
		foreach ( TBE_History::all( $list ) as $id => $entry ) {
			foreach ( $entry['passages'] as $ref ) {
				$p = TBE_Bible::parse_reference( (string) $ref );
				if ( $p && $p['book'] === $book && $p['chapter'] === $chapter ) {
					$rows[] = array( TBE_History::url( $list, (string) $id ), (string) $entry['title'], TBE_History::names()[ $list ] );
					break;
				}
			}
		}
	}
	foreach ( TBE_Lost::for_chapter( $book, $chapter ) as $id => $lost ) {
		$rows[] = array( TBE_Lost::url( (string) $id ), (string) $lost['title'], __( 'Lost books', 'tbe-child' ) );
	}
	foreach ( TBE_Gospel_Tools::for_chapter( $book, $chapter ) as $id => $narrative ) {
		$rows[] = array( TBE_Gospels::url( (string) $id ), (string) $narrative['title'], __( 'Gospel parallels', 'tbe-child' ) );
	}
	if ( ! $rows ) {
		return '';
	}
	$items = '';
	foreach ( $rows as [ $url, $title, $where ] ) {
		$items .= '<li><a href="' . esc_url( $url ) . '">' . esc_html( $title ) . '</a> <span class="tbe-muted">' . esc_html( $where ) . '</span></li>';
	}
	/* translators: %d: number of studies */
	return '<details class="tbe-notice tbe-hub__chapter"><summary>' . esc_html( sprintf( _n( 'Read in %d theological study', 'Read in %d theological studies', count( $rows ), 'tbe-child' ), count( $rows ) ) ) . '</summary><ul>' . $items . '</ul></details>';
}

/** The studies whose words hold every search term, titles first. @return array<int,array{0:string,1:string}> */
function tbe_hub_search( array $terms ): array {
	if ( ! $terms ) {
		return array();
	}
	$first = array();
	$rest  = array();
	foreach ( TBE_Hubs::parents() as $hub => $data ) {
		foreach ( TBE_Hubs::topics( $hub ) as $id => $topic ) {
			$head = $data['name'] . ' ' . ( $data['academic'] ?? '' ) . ' ' . ( $data['also'] ?? '' ) . ' ' . $topic['title'] . ' ' . $topic['question'];
			$text = $head . ' ' . $topic['summary'] . ' ' . wp_strip_all_tags( implode( ' ', array_merge( $topic['context'], $topic['language'], array_column( $topic['readings'], 'name' ), array_column( $topic['readings'], 'text' ), $topic['history'], array( $topic['assessment']['text'] ) ) ) );
			$in   = static fn( string $where ) => ! array_filter( $terms, static fn( $term ) => ! preg_match( tbe_term_pattern( $term ), $where ) );
			if ( $in( $head ) ) {
				$first[] = array( $hub, (string) $id );
			} elseif ( $in( $text ) ) {
				$rest[] = array( $hub, (string) $id );
			}
		}
	}
	return array_slice( array_merge( $first, $rest ), 0, 10 );
}

/** The studies part of the search page. '' when nothing matches. */
function tbe_hub_search_results( array $terms ): string {
	$items = '';
	foreach ( tbe_hub_search( $terms ) as [ $hub, $id ] ) {
		$topic  = TBE_Hubs::topic( $hub, $id );
		$items .= '<li><a class="tbe-hit__ref" href="' . esc_url( TBE_Hubs::url( $hub, $id ) ) . '">' . esc_html( (string) $topic['title'] ) . '</a> <span class="tbe-muted">' . esc_html( (string) TBE_Hubs::parent( $hub )['name'] ) . '</span><br><span class="tbe-hit__text">' . tbe_highlight( (string) $topic['summary'], $terms ) . '</span></li>';
	}
	foreach ( tbe_theology_search( $terms ) as [ $id, $question ] ) {
		$items .= '<li><a class="tbe-hit__ref" href="' . esc_url( TBE_Theology::url( $id, (string) $question['id'] ) ) . '">' . esc_html( (string) $question['question'] ) . '</a> <span class="tbe-muted">' . esc_html( (string) TBE_Theology::section( $id )['name'] ) . '</span><br><span class="tbe-hit__text">' . tbe_highlight( (string) $question['assessment']['text'], $terms ) . '</span></li>';
	}
	foreach ( $terms ? array_slice( TBE_Evidence::filter( array_merge( tbe_evidence_query( array() ), array( 'q' => implode( ' ', array_map( static fn( $t ) => '"' . $t . '"', $terms ) ) ) ) ), 0, 10 ) : array() as $id => $p ) {
		$items .= '<li><a class="tbe-hit__ref" href="' . esc_url( TBE_Evidence::url( (string) $id ) ) . '">' . esc_html( (string) $p['statement'] ) . '</a> <span class="tbe-muted">' . esc_html__( 'Evidence', 'tbe-child' ) . '</span><br><span class="tbe-hit__text">' . tbe_highlight( (string) $p['summary'], $terms ) . '</span></li>';
	}
	$items .= tbe_difficulties_search_items( $terms ) . tbe_prophecies_search_items( $terms ) . tbe_lost_search_items( $terms ) . tbe_plan_search_items( $terms ) . tbe_history_search_items( $terms ) . tbe_witnesses_search_items( $terms );
	return '' === $items ? '' : '<section class="tbe-results"><h2 class="tbe-ornament">' . esc_html__( 'In the studies', 'tbe-child' ) . '</h2><ul class="tbe-hits tbe-hits--notes">' . $items . '</ul></section>';
}

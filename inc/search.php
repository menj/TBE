<?php
/**
 * Search: ESV text (bundled chapters) and commentary, on one results page.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

const TBE_SEARCH_MAX_HITS = 300;
const TBE_SEARCH_PER_PAGE = 20;

/** Split a query into words and "quoted phrases". @return string[] */
function tbe_search_terms( string $query ): array {
	$terms = array();
	if ( preg_match_all( '/"([^"]+)"|(\S+)/u', $query, $m, PREG_SET_ORDER ) ) {
		foreach ( $m as $part ) {
			$raw  = '' !== ( $part[1] ?? '' ) ? $part[1] : ( $part[2] ?? '' );
			$term = trim( preg_replace( '/\s+/u', ' ', trim( $raw, " \t\n\r\0\x0B\"“”.,;:!?()[]" ) ) );
			if ( mb_strlen( $term, 'UTF-8' ) >= 2 ) {
				$terms[] = $term;
			}
		}
	}
	return array_slice( array_values( array_unique( $terms ) ), 0, 6 );
}

/** Regex that matches a term at the start of a word, treating ' and ’ alike. */
function tbe_term_pattern( string $term ): string {
	return '/(?<![\p{L}\p{N}])' . str_replace( "'", "['’‘]", preg_quote( $term, '/' ) ) . '/iu';
}

/**
 * Find verses containing every term, in one translation. Reads the bundled files in canonical order.
 *
 * @param string $translation A key of TBE_Translations::all() that tbe_search_translations() has.
 * @param string $only        One book, or '' for all.
 * @return array{hits:array<int,array{book:string,chapter:int,verse:int,text:string}>,capped:bool,limited?:bool}
 */
function tbe_search_bible( string $query, string $translation = 'esv', string $only = '' ): array {
	$terms = tbe_search_terms( $query );
	$none  = array(
		'hits'   => array(),
		'capped' => false,
	);
	if ( ! $terms ) {
		return $none;
	}
	$key    = 'tbe_s_' . md5( mb_strtolower( implode( '|', $terms ), 'UTF-8' ) . $translation . $only . TBE_VERSION . TBE_Bible::local_chapter_count() );
	$cached = get_transient( $key );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	if ( ! tbe_rate_allows() ) {
		return $none + array( 'limited' => true );
	}

	$patterns = array_map( 'tbe_term_pattern', $terms );
	$needle   = tbe_search_needle( $terms );
	$hits     = array();
	$capped   = false;
	foreach ( '' === $only ? TBE_Bible::books() : array( $only => TBE_Bible::book( $only ) ) as $slug => $book ) {
		if ( 'esv' !== $translation && ! tbe_search_file_has( TBE_DIR . '/data/en/' . $translation . '/' . $slug . '.json', $needle ) ) {
			continue;
		}
		for ( $chapter = 1; $chapter <= $book['chapters']; $chapter++ ) {
			if ( 'esv' === $translation && ! tbe_search_file_has( TBE_DIR . '/data/esv/' . $slug . '/' . $chapter . '.json', $needle ) ) {
				continue;
			}
			foreach ( TBE_Translations::chapter( $translation, (string) $slug, $chapter ) as $verse => $text ) {
				if ( ! tbe_search_fits( $text, $patterns ) ) {
					continue;
				}
				$hits[] = array(
					'book'    => (string) $slug,
					'chapter' => $chapter,
					'verse'   => (int) $verse,
					'text'    => $text,
				);
				if ( count( $hits ) >= TBE_SEARCH_MAX_HITS ) {
					$capped = true;
					break 3;
				}
			}
		}
	}
	$result = array(
		'hits'   => $hits,
		'capped' => $capped,
	);
	set_transient( $key, $result, 6 * HOUR_IN_SECONDS );
	return $result;
}

/** The longest plain run of letters in the first term, for a cheap look at a file before it is read in full. */
function tbe_search_needle( array $terms ): string {
	preg_match_all( '/[A-Za-z]{3,}/', $terms[0], $words );
	return array_reduce( $words[0], static fn( $c, $w ) => strlen( $w ) > strlen( $c ) ? $w : $c, '' );
}

function tbe_search_file_has( string $file, string $needle ): bool {
	return is_readable( $file ) && ( '' === $needle || false !== stripos( (string) file_get_contents( $file ), $needle ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
}

/** Whether a verse has every term. @param string[] $patterns */
function tbe_search_fits( string $text, array $patterns ): bool {
	foreach ( $patterns as $pattern ) {
		if ( ! preg_match( $pattern, $text ) ) {
			return false;
		}
	}
	return true;
}

/** The translations a search can read: those of the whole Bible. @return string[] */
function tbe_search_translations(): array {
	return array( 'esv', 'kjv', 'asv', 'web' );
}

/**
 * Find verses in all four translations at once, and which of them have the terms (0.10.68).
 *
 * @param bool $differ Only the verses where some have them and others do not.
 * @return array{hits:array<int,array{book:string,chapter:int,verse:int,text:string,in:string[]}>,capped:bool,limited?:bool}
 */
function tbe_search_all( string $query, bool $differ = false, string $only = '' ): array {
	$terms = tbe_search_terms( $query );
	$none  = array(
		'hits'   => array(),
		'capped' => false,
	);
	if ( ! $terms ) {
		return $none;
	}
	$key    = 'tbe_sa_' . md5( mb_strtolower( implode( '|', $terms ), 'UTF-8' ) . (int) $differ . $only . TBE_VERSION . TBE_Bible::local_chapter_count() );
	$cached = get_transient( $key );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	if ( ! tbe_rate_allows() ) {
		return $none + array( 'limited' => true );
	}
	$patterns = array_map( 'tbe_term_pattern', $terms );
	$needle   = tbe_search_needle( $terms );
	$ids      = tbe_search_translations();
	$hits     = array();
	$capped   = false;
	foreach ( '' === $only ? TBE_Bible::books() : array( $only => TBE_Bible::book( $only ) ) as $slug => $book ) {
		// The ESV is in one file per chapter, the others in one per book.
		$free = array_filter( array_slice( $ids, 1 ), static fn( $id ) => tbe_search_file_has( TBE_DIR . '/data/en/' . $id . '/' . $slug . '.json', $needle ) );
		for ( $chapter = 1; $chapter <= $book['chapters']; $chapter++ ) {
			$found = array();
			$look  = tbe_search_file_has( TBE_DIR . '/data/esv/' . $slug . '/' . $chapter . '.json', $needle ) ? array_merge( array( 'esv' ), $free ) : $free;
			foreach ( $look as $id ) {
				foreach ( TBE_Translations::chapter( $id, (string) $slug, $chapter ) as $verse => $text ) {
					if ( tbe_search_fits( $text, $patterns ) ) {
						$found[ $verse ]['in'][] = $id;
						$found[ $verse ]['text'] = $found[ $verse ]['text'] ?? $text;
					}
				}
			}
			ksort( $found );
			foreach ( $found as $verse => $row ) {
				if ( $differ && count( $row['in'] ) === count( $ids ) ) {
					continue;
				}
				$hits[] = array(
					'book'    => (string) $slug,
					'chapter' => $chapter,
					'verse'   => (int) $verse,
				) + $row;
				if ( count( $hits ) >= TBE_SEARCH_MAX_HITS ) {
					$capped = true;
					break 3;
				}
			}
		}
	}
	$result = array(
		'hits'   => $hits,
		'capped' => $capped,
	);
	set_transient( $key, $result, 6 * HOUR_IN_SECONDS );
	return $result;
}

/** What the current search finds, once per page: the results page and its structured data both ask. */
function tbe_search_found( array $request ): array {
	static $found = null;
	if ( null === $found ) {
		$t     = (string) ( $request['t'] ?? 'esv' );
		$found = 'all' === $t ? tbe_search_all( (string) $request['q'], ! empty( $request['differ'] ), (string) ( $request['book'] ?? '' ) ) : tbe_search_bible( (string) $request['q'], $t, (string) ( $request['book'] ?? '' ) );
	}
	return $found;
}

/** The parts of a search address besides the words: t, b and d. @return array{t:string,book:string,differ:bool} */
function tbe_search_asked( array $get ): array {
	$t = tbe_filter_choice( $get, 't', array_merge( tbe_search_translations(), array( 'all' ) ) );
	return array(
		't'      => '' === $t ? 'esv' : $t,
		'book'   => tbe_filter_choice( $get, 'b', array_keys( TBE_Bible::books() ) ),
		'differ' => 'all' === $t && '1' === tbe_filter_value( $get, 'd' ),
	);
}

/** One verse found. In a search of all four, which translations have the words and which do not. */
function tbe_search_hit( array $hit, array $terms, string $translation ): string {
	$ref  = TBE_Bible::label( $hit['book'], $hit['chapter'], $hit['verse'] );
	$note = '';
	$name = static fn( $id ) => TBE_Translations::all()[ $id ]['short'];
	if ( isset( $hit['in'] ) ) {
		$out  = array_diff( tbe_search_translations(), $hit['in'] );
		$also = array_slice( $hit['in'], 1 );
		/* translators: %s: translations, such as ASV, WEB */
		$note = '<br><span class="tbe-hit__in tbe-muted">' . esc_html( $name( $hit['in'][0] ) . ( $also ? sprintf( __( ', also in the %s', 'tbe-child' ), implode( ', ', array_map( $name, $also ) ) ) : '' ) );
		if ( $out ) {
			/* translators: %s: translations, such as KJV, ASV */
			$note .= ' · <a href="' . esc_url( add_query_arg( 't', implode( ',', tbe_search_translations() ), TBE_Passage::url( TBE_Passage::make( $hit['book'], $hit['chapter'], $hit['verse'], $hit['chapter'], $hit['verse'] ) ) ) ) . '">' . esc_html( sprintf( __( 'not in the %s', 'tbe-child' ), implode( ', ', array_map( $name, $out ) ) ) ) . '<span class="screen-reader-text"> (' . esc_html( $ref ) . ')</span></a>';
		}
		$note .= '</span>';
	}
	return '<li><a class="tbe-hit__ref" href="' . esc_url( TBE_Bible::url( $hit['book'], $hit['chapter'], $hit['verse'] ) ) . '">' . esc_html( $ref ) . '</a> <span class="tbe-hit__text tbe-scripture">' . tbe_highlight( $hit['text'], $terms ) . '</span>'
		. ( ! isset( $hit['in'] ) && 'esv' !== $translation ? ' <span class="tbe-muted tbe-hit__in">' . esc_html( $name( $translation ) ) . '</span>' : '' ) . $note . '</li>';
}

/** Escape text and wrap every match of the terms in <mark>. */
function tbe_highlight( string $text, array $terms ): string {
	$ranges = array();
	foreach ( $terms as $term ) {
		if ( preg_match_all( tbe_term_pattern( $term ), $text, $m, PREG_OFFSET_CAPTURE ) ) {
			foreach ( $m[0] as [ $match, $offset ] ) {
				// Extend to the end of the word so "love" highlights "loved".
				$end = $offset + strlen( $match );
				if ( preg_match( '/\G[\p{L}\p{N}]*/u', $text, $tail, 0, $end ) ) {
					$end += strlen( $tail[0] );
				}
				$ranges[] = array( $offset, $end );
			}
		}
	}
	usort( $ranges, static fn( $a, $b ) => $a[0] <=> $b[0] );
	$merged = array();
	foreach ( $ranges as $r ) {
		if ( $merged && $r[0] <= end( $merged )[1] ) {
			$merged[ count( $merged ) - 1 ][1] = max( end( $merged )[1], $r[1] );
		} else {
			$merged[] = $r;
		}
	}
	$out    = '';
	$cursor = 0;
	foreach ( $merged as [ $start, $end ] ) {
		$out   .= esc_html( substr( $text, $cursor, $start - $cursor ) ) . '<mark>' . esc_html( substr( $text, $start, $end - $start ) ) . '</mark>';
		$cursor = $end;
	}
	return $out . esc_html( substr( $text, $cursor ) );
}

function tbe_view_search( array $request ): string {
	$query = (string) $request['q'];
	$page  = max( 1, (int) $request['page'] );
	$out   = '<div class="tbe-reader tbe-search-page"><h1 class="tbe-title">' . esc_html__( 'Search', 'tbe-child' ) . '</h1>';
	$out  .= tbe_search_form( $query, $request );

	$terms = tbe_search_terms( $query );
	if ( ! $terms ) {
		return $out . '<p class="tbe-muted">' . esc_html__( 'Type a word or phrase. Put a phrase in quotes. To go straight to a passage, type a reference such as John 3:16.', 'tbe-child' ) . '</p></div>';
	}

	$have = TBE_Bible::local_chapter_count();
	$all  = TBE_Bible::total_chapters();
	if ( $have < $all ) {
		$out .= '<p class="tbe-notice" role="status">' . esc_html( sprintf( /* translators: 1: chapters searched, 2: total chapters */ __( 'The ESV text is not fully loaded yet: the search covers %1$d of %2$d chapters.', 'tbe-child' ), $have, $all ) ) . '</p>';
	}

	// Verses.
	$found = tbe_search_found( $request );
	$total = count( $found['hits'] );
	$slice = array_slice( $found['hits'], ( $page - 1 ) * TBE_SEARCH_PER_PAGE, TBE_SEARCH_PER_PAGE );
	$count = $found['capped'] ? sprintf( /* translators: %d: number of verses */ __( '%d+ verses', 'tbe-child' ), $total ) : sprintf( _n( '%d verse', '%d verses', $total, 'tbe-child' ), $total );
	$out  .= '<section class="tbe-results"><h2 class="tbe-ornament">' . esc_html__( 'In the text', 'tbe-child' ) . '</h2>' . ( empty( $found['limited'] ) ? '<p class="tbe-muted">' . esc_html( $count ) . '</p>' : '' );
	if ( ! empty( $found['limited'] ) ) {
		$out .= tbe_rate_notice();
	} elseif ( $slice ) {
		$args = array_filter(
			array(
				'q' => $query,
				't' => 'esv' === $request['t'] ? '' : $request['t'],
				'b' => $request['book'],
				'd' => $request['differ'] ? '1' : '',
			),
			'strlen'
		);
		$out .= '<ol class="tbe-hits">' . implode( '', array_map( static fn( $hit ) => tbe_search_hit( $hit, $terms, $request['t'] ), $slice ) ) . '</ol>';
		$out .= tbe_pager( home_url( '/bible/search/' ), $args, $page, (int) ceil( $total / TBE_SEARCH_PER_PAGE ) );
	} else {
		$out .= '<p class="tbe-muted">' . esc_html__( 'No verses matched.', 'tbe-child' ) . '</p>';
	}
	$out .= '</section>' . tbe_search_elsewhere( $query );

	$out .= tbe_words_search_note( $query ) . tbe_hub_search_results( $terms );

	// Commentary.
	$posts = new WP_Query(
		array(
			'post_type'      => 'tbe_commentary',
			'post_status'    => 'publish',
			's'              => $query,
			'posts_per_page' => 10,
			'no_found_rows'  => true,
		)
	);
	$out  .= '<section class="tbe-results"><h2 class="tbe-ornament">' . esc_html__( 'In the commentary', 'tbe-child' ) . '</h2>';
	if ( $posts->posts ) {
		$out .= '<ul class="tbe-hits tbe-hits--notes">';
		foreach ( $posts->posts as $post ) {
			$out .= sprintf(
				'<li><a class="tbe-hit__ref" href="%1$s">%2$s</a> <span class="tbe-muted">%3$s</span><br><span class="tbe-hit__text">%4$s</span></li>',
				esc_url( get_permalink( $post ) ),
				esc_html( get_the_title( $post ) ),
				esc_html( (string) get_post_meta( $post->ID, 'tbe_passage', true ) ),
				tbe_highlight( wp_trim_words( wp_strip_all_tags( $post->post_content ), 40 ), $terms )
			);
		}
		$out .= '</ul>';
	} else {
		$out .= '<p class="tbe-muted">' . esc_html__( 'No commentary matched.', 'tbe-child' ) . '</p>';
	}
	return $out . '</section></div>';
}

/** The names that fit the words, and the way to the Hebrew and Greek behind them. */
function tbe_search_elsewhere( string $query ): string {
	$links = array();
	foreach ( array_slice( TBE_Encyclopedia::search( $query ), 0, 6 ) as $row ) {
		$links[] = '<li><a href="' . esc_url( TBE_Encyclopedia::url( $row[0] ) ) . '">' . esc_html( $row[1] ) . '</a> <span class="tbe-muted">' . esc_html( tbe_encyclopedia_about( $row ) ) . '</span></li>';
	}
	if ( 1 === count( tbe_search_terms( $query ) ) && TBE_Concordance::find( $query ) ) {
		$links[] = '<li><a href="' . esc_url( TBE_Concordance::url( array( 'q' => $query ) ) . '#results' ) . '">' . esc_html__( 'The Hebrew and Greek words', 'tbe-child' ) . '</a> <span class="tbe-muted">' . esc_html( sprintf( /* translators: %s: what was typed */ __( 'that “%s” stands for, in the concordance', 'tbe-child' ), $query ) ) . '</span></li>';
	}
	return $links ? '<section class="tbe-results"><h2 class="tbe-ornament">' . esc_html__( 'Names and words', 'tbe-child' ) . '</h2><ul class="tbe-hits tbe-hits--notes">' . implode( '', $links ) . '</ul></section>' : '';
}

/** The search box. On the results page it also has the translation and the book ($request from tbe_request()). */
function tbe_search_form( string $query = '', array $request = array() ): string {
	$more = '';
	if ( $request ) {
		$options = array();
		foreach ( tbe_search_translations() as $id ) {
			$options[ $id ] = TBE_Translations::all()[ $id ]['short'] . ' · ' . TBE_Translations::all()[ $id ]['name'];
		}
		$more = '<div class="tbe-search__more">' . tbe_filter_select( 'tbe-search-t', 't', __( 'Translation', 'tbe-child' ), $options + array( 'all' => __( 'All four, compared', 'tbe-child' ) ), (string) $request['t'] )
			. tbe_filter_select( 'tbe-search-b', 'b', __( 'Book', 'tbe-child' ), tbe_book_options( __( 'All books', 'tbe-child' ) ), (string) $request['book'] )
			. ( 'all' === $request['t'] ? '<p class="tbe-filter__check"><input type="checkbox" id="tbe-search-d" name="d" value="1"' . ( $request['differ'] ? ' checked' : '' ) . '><label for="tbe-search-d">' . esc_html__( 'Only verses where they differ', 'tbe-child' ) . '</label></p>' : '' ) . '</div>';
	}
	return '<form class="tbe-search" role="search"' . ( $request ? ' aria-label="' . esc_attr__( 'Search words', 'tbe-child' ) . '"' : '' ) . ' method="get" action="' . esc_url( home_url( '/bible/search/' ) ) . '">'
		. '<label class="screen-reader-text" for="tbe-q">' . esc_html__( 'Search the text and commentary', 'tbe-child' ) . '</label>'
		. '<input id="tbe-q" type="search" name="q" value="' . esc_attr( $query ) . '" placeholder="' . esc_attr__( 'Search words or "a phrase"', 'tbe-child' ) . '">'
		. '<button type="submit" class="tbe-btn tbe-btn--solid">' . esc_html__( 'Search', 'tbe-child' ) . '</button>' . $more . '</form>';
}

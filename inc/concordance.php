<?php
/**
 * The concordance, /concordance/ (0.10.68): every place a Hebrew or Greek word stands, by its Strong's number, with
 * its form, filtered by book and by grammar. Data: data/concordance/, built from the interlinear by
 * tools/build_concordance.py, which gives the format.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

const TBE_CONCORDANCE_PER_PAGE = 20;

final class TBE_Concordance {

	/** @param array<string,string|int> $args */
	public static function url( array $args = array() ): string {
		$url = home_url( '/concordance/' );
		return $args ? add_query_arg( array_map( 'rawurlencode', array_map( 'strval', $args ) ), $url ) : $url;
	}

	private static function read( string $path ): array {
		static $cache = array();
		if ( ! isset( $cache[ $path ] ) ) {
			$file           = TBE_DIR . '/data/concordance/' . $path . '.json';
			$data           = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
			$cache[ $path ] = is_array( $data ) ? $data : array();
		}
		return $cache[ $path ];
	}

	/** Every place of a number, by grammar code and book: "3.16.4 3.17.2" is chapter, verse, word from 0. */
	public static function codes( string $num ): array {
		return self::read( strtolower( $num[0] ) . '/' . intdiv( (int) substr( $num, 1 ), 100 ) )[ $num ] ?? array();
	}

	/** The words of a book, or of a whole testament ("hebrew", "greek"): n is the total, w is [times, kind] by number. */
	public static function counts( string $book ): array {
		return self::read( 'books/' . $book );
	}

	/** Lower case, without accents, breathings, points and final forms, as tools/build_concordance.py folds. */
	public static function fold( string $word ): string {
		$plain = class_exists( 'Normalizer' ) ? (string) Normalizer::normalize( $word, Normalizer::FORM_D ) : $word;
		$plain = mb_strtolower( (string) preg_replace( '/[\p{Mn}]+/u', '', $plain ), 'UTF-8' );
		return trim( (string) preg_replace( '/[^\p{L}\p{N}_ ]+/u', '', strtr( $plain, array_combine( mb_str_split( 'ςךםןףץ' ), mb_str_split( 'σכמנפצ' ) ) ) ) );
	}

	/**
	 * The words a reader may mean: a Strong's number, a Hebrew or Greek word, a transliteration or an English meaning.
	 *
	 * @return string[] Strong's numbers, the most used first within the closest match.
	 */
	public static function find( string $query ): array {
		$num = TBE_Lexicon::normalise( $query );
		if ( '' !== $num ) {
			return self::codes( $num ) ? array( $num ) : array();
		}
		$word = self::fold( $query );
		if ( '' === $word ) {
			return array();
		}
		$foreign = (bool) preg_match( '/[\p{Hebrew}\p{Greek}]/u', $word );
		$whole   = '/(?<!\p{L})' . preg_quote( $word, '/' ) . '(?!\p{L})/iu';
		$start   = '/(?<!\p{L})' . preg_quote( $word, '/' ) . '/iu';
		$ranked  = array();
		foreach ( self::read( 'find' ) as [ $n, $plain, $translit, $gloss, $count ] ) {
			$gloss = (string) preg_replace( '/^to /', '', (string) $gloss );
			if ( $foreign ) {
				$rank = $plain === $word ? 0 : ( str_starts_with( (string) $plain, $word ) ? 1 : null );
			} elseif ( 0 === strcasecmp( $gloss, $word ) || $translit === $word ) {
				$rank = 0;
			} elseif ( preg_match( $whole, $gloss ) ) {
				$rank = 1;
			} else {
				$rank = preg_match( $start, $gloss ) ? 2 : null;
			}
			if ( null !== $rank ) {
				$ranked[ $rank ][ $n ] = $count;
			}
		}
		ksort( $ranked );
		// A word that starts with the letters typed is offered only when nothing is closer.
		if ( count( $ranked ) > 1 ) {
			unset( $ranked[2] );
			if ( $foreign ) {
				unset( $ranked[1] );
			}
		}
		$out = array();
		foreach ( $ranked as $group ) {
			arsort( $group );
			$out = array_merge( $out, array_keys( $group ) );
		}
		return array_map( 'strval', $out );
	}

	/**
	 * The places of a word, in the order of the Bible.
	 *
	 * @param array<string,string> $grammar
	 * @return array<int,array{0:string,1:int,2:int,3:int,4:string}> Book, chapter, verse, word, grammar code.
	 */
	public static function places( string $num, string $book = '', array $grammar = array() ): array {
		$by_book = array();
		foreach ( self::codes( $num ) as $code => $books ) {
			if ( ! TBE_Grammar::matches( (string) $code, 'H' === $num[0], $grammar ) ) {
				continue;
			}
			foreach ( '' === $book ? $books : array_intersect_key( $books, array( $book => 1 ) ) as $slug => $at ) {
				foreach ( explode( ' ', $at ) as $place ) {
					[ $c, $v, $i ]      = array_map( 'intval', explode( '.', $place ) );
					$by_book[ $slug ][] = array( (string) $slug, $c, $v, $i, (string) $code );
				}
			}
		}
		$out = array();
		foreach ( array_intersect_key( TBE_Bible::books(), $by_book ) as $slug => $info ) {
			sort( $by_book[ $slug ] );
			array_push( $out, ...$by_book[ $slug ] );
		}
		return $out;
	}

	/**
	 * Every word of a book that has a grammar, whatever the word.
	 *
	 * @param array<string,string> $grammar
	 * @return array<int,array{0:string,1:int,2:int,3:int,4:string}>
	 */
	public static function grammar( string $book, array $grammar ): array {
		$out  = array();
		$seen = array();
		for ( $c = 1, $last = (int) TBE_Bible::book( $book )['chapters']; $c <= $last; $c++ ) {
			$data   = TBE_Interlinear::chapter( $book, $c );
			$hebrew = 'gr' !== ( $data['lang'] ?? '' );
			foreach ( (array) ( $data['v'] ?? array() ) as $v => $words ) {
				foreach ( $words as $i => $w ) {
					foreach ( self::parts( $w ) as [ , $code ] ) {
						$seen[ $code ] = $seen[ $code ] ?? TBE_Grammar::matches( $code, $hebrew, $grammar );
						if ( $seen[ $code ] ) {
							$out[] = array( $book, $c, (int) $v, (int) $i, $code );
							break;
						}
					}
				}
			}
		}
		return $out;
	}

	/** The numbers in an interlinear word, each with its grammar code. @return array<int,array{0:string,1:string}> */
	public static function parts( array $w ): array {
		preg_match_all( '/[GH]\d{4}/', (string) ( $w[3] ?? '' ), $m );
		$codes = array_map( static fn( $c ) => trim( substr( strrchr( '=' . $c, '=' ), 1 ) ), explode( ' + ', (string) ( $w[4] ?? '' ) ) );
		$out   = array();
		foreach ( $m[0] as $i => $num ) {
			$out[] = array( $num, $codes[ min( $i, count( $codes ) - 1 ) ] );
		}
		return $out;
	}

	/** The row of a number in the lexicon's index: number, word, gloss, count. */
	public static function word( string $num ): array {
		static $rows = array();
		if ( ! $rows ) {
			foreach ( array( 'greek', 'hebrew' ) as $lang ) {
				foreach ( TBE_Lexicon::index( $lang ) as $row ) {
					$rows[ $row[0] ] = $row;
				}
			}
		}
		return $rows[ $num ] ?? array( $num, $num, '', 0 );
	}
}

/** A Hebrew or Greek word in its script. */
function tbe_original( string $word, bool $hebrew, string $css = '' ): string {
	return '<span class="' . esc_attr( trim( ( $hebrew ? 'tbe-il__he ' : 'tbe-il__gr ' ) . $css ) ) . '" lang="' . ( $hebrew ? 'he' : 'grc' ) . '"' . ( $hebrew ? ' dir="rtl"' : '' ) . '>' . esc_html( $word ) . '</span>';
}

/** The fields for the grammar, folded away until one is used. @param array<string,string> $asked */
function tbe_concordance_grammar( bool $hebrew, array $asked ): string {
	$fields = '';
	foreach ( TBE_Grammar::fields( $hebrew ) as $name => [ $label, $options ] ) {
		$fields .= tbe_filter_select( 'tbe-conc-' . $name, $name, $label, array( '' => __( 'Any', 'tbe-child' ) ) + $options, $asked[ $name ] ?? '' );
	}
	return '<details class="tbe-study__grammar"' . ( $asked ? ' open' : '' ) . '><summary>' . esc_html( $hebrew ? __( 'Filter by Hebrew grammar', 'tbe-child' ) : __( 'Filter by Greek grammar', 'tbe-child' ) ) . '</summary><div class="tbe-study__fields">' . $fields . '</div></details>';
}

/** One place: the words around it in the original, its meaning and form, and the verse in the ESV. */
function tbe_concordance_place( array $place ): string {
	[ $slug, $c, $v, $i, $code ] = $place;
	$data                        = TBE_Interlinear::chapter( $slug, $c );
	$hebrew                      = 'gr' !== ( $data['lang'] ?? '' );
	$words                       = (array) ( $data['v'][ $v ] ?? array() );
	$word                        = (array) ( $words[ $i ] ?? array() );
	$from                        = max( 0, $i - 4 );
	$line                        = '';
	foreach ( array_slice( $words, $from, 9, true ) as $k => $w ) {
		$line .= ( '' === $line ? '' : ' ' ) . ( $k === $i ? '<mark>' . esc_html( (string) $w[0] ) . '</mark>' : esc_html( (string) $w[0] ) );
	}
	$line  = ( $from > 0 ? '… ' : '' ) . $line . ( count( $words ) > $from + 9 ? ' …' : '' );
	$notes = array_filter( array( (string) ( $word[2] ?? '' ), TBE_Grammar::text( $code, $hebrew ) ) );
	$later = ! $hebrew && ! empty( $word[6]['n'] );
	$text  = TBE_Translations::chapter( 'esv', $slug, $c )[ $v ] ?? '';
	return '<li><p class="tbe-study__at"><a class="tbe-hit__ref" href="' . esc_url( TBE_Bible::url( $slug, $c, $v ) ) . '">' . esc_html( TBE_Bible::label( $slug, $c, $v ) ) . '</a> <a class="tbe-study__il" href="' . esc_url( TBE_Interlinear::url( $slug, $c ) . '#v' . $v ) . '">' . esc_html__( 'word by word', 'tbe-child' ) . '<span class="screen-reader-text"> ' . esc_html( TBE_Bible::label( $slug, $c, $v ) ) . '</span></a></p>'
		. '<p class="tbe-study__line ' . ( $hebrew ? 'tbe-il__he' : 'tbe-il__gr' ) . '" lang="' . ( $hebrew ? 'he' : 'grc' ) . '"' . ( $hebrew ? ' dir="rtl"' : '' ) . '>' . $line . '</p>'
		. '<p class="tbe-study__form">' . esc_html( implode( ' · ', $notes ) ) . ( $later ? ' · <em>' . esc_html__( 'only in later manuscripts, not in the critical text', 'tbe-child' ) . '</em>' : '' ) . '</p>'
		. ( '' !== $text ? '<p class="tbe-scripture tbe-hit__text">' . esc_html( $text ) . '</p>' : '' ) . '</li>';
}

/** How the places are spread over the books, as links that keep the rest of the search. */
function tbe_concordance_spread( array $places, array $args ): string {
	$count = array_count_values( array_column( $places, 0 ) );
	if ( count( $count ) < 2 ) {
		return '';
	}
	$most  = max( $count );
	$items = '';
	foreach ( $count as $slug => $n ) {
		$items .= '<li><a href="' . esc_url( TBE_Concordance::url( array_merge( $args, array( 'b' => $slug ) ) ) . '#results' ) . '"><span>' . esc_html( TBE_Bible::book( (string) $slug )['name'] ) . '</span><span class="tbe-study__bar" style="--tbe-share:' . esc_attr( (string) round( 100 * $n / $most, 1 ) ) . '%" aria-hidden="true"></span><span class="tbe-study__n">' . esc_html( number_format_i18n( $n ) ) . '</span></a></li>';
	}
	return '<details class="tbe-study__spread"' . ( count( $count ) <= 12 ? ' open' : '' ) . '><summary>' . esc_html( sprintf( /* translators: %d: number of books */ __( 'By book (%d)', 'tbe-child' ), count( $count ) ) ) . '</summary><ul>' . $items . '</ul></details>';
}

/** The words that fit what was typed, when there are several. @param string[] $nums */
function tbe_concordance_words( array $nums, array $args ): string {
	$out = '';
	foreach ( array(
		'G' => __( 'Greek', 'tbe-child' ),
		'H' => __( 'Hebrew and Aramaic', 'tbe-child' ),
	) as $letter => $label ) {
		$rows = '';
		$list = array_values( array_filter( $nums, static fn( $n ) => $n[0] === $letter ) );
		foreach ( array_slice( $list, 0, 40 ) as $num ) {
			$row   = TBE_Concordance::word( $num );
			$rows .= '<li><a href="' . esc_url( TBE_Concordance::url( array_merge( $args, array( 'q' => $num ) ) ) . '#results' ) . '">' . tbe_original( (string) $row[1], 'H' === $letter, 'tbe-lex__word' ) . ' <span class="tbe-lex__gloss">' . esc_html( (string) $row[2] ) . '</span></a> <span class="tbe-muted tbe-lex__num">' . esc_html( $num . ' · ' . number_format_i18n( (int) $row[3] ) . '×' ) . '</span></li>';
		}
		if ( '' !== $rows ) {
			$out .= '<section class="tbe-study__words"><h2 class="tbe-ornament">' . esc_html( $label ) . '</h2><ul class="tbe-lex__list">' . $rows . '</ul>' . ( count( $list ) > 40 ? '<p class="tbe-muted">' . esc_html( sprintf( /* translators: %d: number of words */ __( 'The 40 closest of %d words. Type more of the meaning to narrow them.', 'tbe-child' ), count( $list ) ) ) . '</p>' : '' ) . '</section>';
		}
	}
	return $out;
}

/** /concordance/ */
function tbe_view_concordance( array $get ): string {
	$query   = tbe_filter_value( $get, 'q' );
	$book    = tbe_filter_choice( $get, 'b', array_keys( TBE_Bible::books() ) );
	$found   = '' === $query ? array() : TBE_Concordance::find( $query );
	$one     = 1 === count( $found ) ? $found[0] : '';
	$hebrew  = '' !== $one ? 'H' === $one[0] : ( '' !== $book ? 'OT' === TBE_Bible::book( $book )['testament'] : null );
	$grammar = null === $hebrew ? array() : TBE_Grammar::asked( $get, $hebrew );
	$args    = array_filter(
		array(
			'q' => $query,
			'b' => $book,
		) + $grammar,
		'strlen'
	);

	$out    = '<div class="tbe-reader tbe-study tbe-concordance"><h1 class="tbe-title">' . esc_html__( 'Concordance', 'tbe-child' ) . '</h1>';
	$out   .= '<p class="tbe-center tbe-muted">' . esc_html__( 'Every place a Hebrew or Greek word is used, whatever English word stands for it. Type an English meaning, a Strong’s number, or the word itself in Hebrew, Greek or plain letters.', 'tbe-child' ) . '</p>';
	$fields = tbe_filter_search( 'tbe-conc-q', __( 'Word, meaning or Strong’s number', 'tbe-child' ), $query )
		. tbe_filter_select( 'tbe-conc-b', 'b', __( 'Book', 'tbe-child' ), tbe_book_options( __( 'All books', 'tbe-child' ) ), $book )
		. ( null === $hebrew ? '<p class="tbe-filter__field tbe-filter__field--wide tbe-muted">' . esc_html__( 'Choose one word or one book, and you can filter by grammar too: tense, case, stem and so on.', 'tbe-child' ) . '</p>' : tbe_concordance_grammar( $hebrew, $grammar ) );
	$out   .= tbe_filter_form( __( 'Search the concordance', 'tbe-child' ), TBE_Concordance::url(), $fields, __( 'Search', 'tbe-child' ), $args ? '<p><a href="' . esc_url( TBE_Concordance::url() ) . '">' . esc_html__( 'Start again', 'tbe-child' ) . '</a></p>' : '' );
	$out   .= '<div id="results">';

	if ( '' !== $query && ! $found ) {
		return $out . '<p class="tbe-notice" role="status">' . esc_html__( 'No Hebrew or Greek word fits. Try a simpler meaning, such as “love” for “loving”.', 'tbe-child' ) . ' <a href="' . esc_url( add_query_arg( 'q', rawurlencode( $query ), home_url( '/bible/search/' ) ) ) . '">' . esc_html__( 'Search the English text', 'tbe-child' ) . '</a></p></div></div>';
	}
	if ( count( $found ) > 1 ) {
		return $out . '<p class="tbe-muted" role="status">' . esc_html( sprintf( /* translators: 1: number of words, 2: what was typed */ __( '%1$d words fit “%2$s”. Choose one.', 'tbe-child' ), count( $found ), $query ) ) . '</p>' . tbe_concordance_words( $found, array_diff_key( $args, $grammar ) ) . '</div></div>';
	}

	if ( '' !== $one ) {
		if ( '' !== $book && ( 'OT' === TBE_Bible::book( $book )['testament'] ) !== $hebrew ) {
			return $out . '<p class="tbe-notice" role="status">' . esc_html( $hebrew ? __( 'That is a Hebrew word, and the book you chose is in Greek.', 'tbe-child' ) : __( 'That is a Greek word, and the book you chose is in Hebrew.', 'tbe-child' ) ) . ' <a href="' . esc_url( TBE_Concordance::url( array( 'q' => $one ) ) . '#results' ) . '">' . esc_html__( 'Search all books', 'tbe-child' ) . '</a></p></div></div>';
		}
		$row    = TBE_Concordance::word( $one );
		$places = TBE_Concordance::places( $one, $book, $grammar );
		$out   .= '<h2 class="tbe-study__head">' . tbe_original( (string) $row[1], $hebrew ) . ' <span>' . esc_html( (string) $row[2] ) . '</span> <a class="tbe-muted" href="' . esc_url( TBE_Lexicon::url( $one ) ) . '">' . esc_html( sprintf( /* translators: %s: Strong's number */ __( '%s in the lexicon', 'tbe-child' ), $one ) ) . '</a></h2>';
	} elseif ( '' !== $book && $grammar ) {
		if ( ! tbe_rate_allows() ) {
			return $out . tbe_rate_notice() . '</div></div>';
		}
		$places = TBE_Concordance::grammar( $book, $grammar );
		$out   .= '<h2 class="tbe-study__head">' . esc_html( TBE_Bible::book( $book )['name'] ) . '</h2>';
	} else {
		return $out . tbe_concordance_help() . '</div></div>';
	}

	$labels = array();
	foreach ( $grammar as $name => $value ) {
		$labels[] = mb_strtolower( TBE_Grammar::fields( (bool) $hebrew )[ $name ][1][ $value ] );
	}
	$total = count( $places );
	$pages = max( 1, (int) ceil( $total / TBE_CONCORDANCE_PER_PAGE ) );
	$page  = min( $pages, max( 1, (int) tbe_filter_value( $get, 'pg' ) ) );
	$out  .= '<p class="tbe-muted" role="status">' . esc_html( sprintf( /* translators: %s: number of places */ _n( '%s place', '%s places', $total, 'tbe-child' ), number_format_i18n( $total ) ) . ( $labels ? ' · ' . implode( ', ', $labels ) : '' ) . ( '' !== $book && '' !== $one ? ' · ' . TBE_Bible::book( $book )['name'] : '' ) ) . '</p>';
	if ( ! $total ) {
		return $out . '<p class="tbe-notice">' . esc_html__( 'No place has that grammar.', 'tbe-child' ) . '</p></div></div>';
	}
	$out .= tbe_concordance_spread( $places, $args );
	$out .= '<ol class="tbe-hits tbe-study__hits" start="' . ( ( $page - 1 ) * TBE_CONCORDANCE_PER_PAGE + 1 ) . '">' . implode( '', array_map( 'tbe_concordance_place', array_slice( $places, ( $page - 1 ) * TBE_CONCORDANCE_PER_PAGE, TBE_CONCORDANCE_PER_PAGE ) ) ) . '</ol>';
	return $out . tbe_pager( TBE_Concordance::url(), $args, $page, $pages ) . '</div>' . tbe_concordance_credit() . '</div>';
}

/** What to try, while nothing has been asked. */
function tbe_concordance_help(): string {
	$items = '';
	foreach ( array(
		array( array( 'q' => 'love' ), __( 'The words for love', 'tbe-child' ), __( 'how many there are, and how often each is used', 'tbe-child' ) ),
		array( array( 'q' => 'H7965' ), 'shalom', __( 'every place, book by book', 'tbe-child' ) ),
		array(
			array(
				'q'    => 'G4102',
				'case' => 'G',
			),
			'pistis',
			__( 'only in the genitive, as in “faith of Christ”', 'tbe-child' ),
		),
		array(
			array(
				'b'     => 'mark',
				'tense' => 'R',
			),
			__( 'Mark', 'tbe-child' ),
			__( 'every verb in the perfect', 'tbe-child' ),
		),
	) as [ $args, $title, $text ] ) {
		$items .= '<li><a href="' . esc_url( TBE_Concordance::url( $args ) . '#results' ) . '">' . esc_html( $title ) . '</a> <span class="tbe-muted">' . esc_html( $text ) . '</span></li>';
	}
	return '<h2 class="tbe-ornament">' . esc_html__( 'Try', 'tbe-child' ) . '</h2><ul class="tbe-hub__list">' . $items . '</ul>' . tbe_concordance_credit();
}

/** What is counted, and the source. */
function tbe_concordance_credit(): string {
	return '<p class="tbe-muted tbe-lex__credit">' . wp_kses_post(
		sprintf(
			/* translators: %s: link to STEPBible */
			__( 'The Hebrew is the Leningrad Codex. The Greek is the Nestle-Aland text with the words that only later manuscripts have, which are marked and counted. In Hebrew the grammar is that of the word itself, not of what is joined to it. Tagging by %s, CC BY 4.0.', 'tbe-child' ),
			'<a href="https://www.STEPBible.org" rel="noopener">STEP Bible</a>'
		)
	) . '</p>';
}

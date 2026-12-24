<?php
/**
 * The Words of Jesus (0.10.64): every place the New Testament has him speak, at /words-of-jesus/, with a page for
 * each Gospel, one for Acts and the letters and one for Revelation, such as /words-of-jesus/mark/.
 *
 * Data: data/gospels/words.json. Each unit names a passage of the Gospel parallels (or carries its own title), the
 * chapter, the verses with the character spans in which Jesus speaks, whom he speaks to, and notes where the
 * speaker, the text or another Gospel raises a question. The text itself is the bundled ESV, read when the page is
 * drawn; the spans count characters in the verse with its spaces collapsed, as tbe_words_text() gives it.
 *
 * The filters are plain GET fields on the landing page, so a filtered list has an address to share and the pages
 * need no script. Its canonical address is the landing page. tools/test_words.php checks every span.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

final class TBE_Words {

	/** The pages, and the books of the data file each one holds. The rewrite rule in inc/routes.php names the same. */
	public const PAGES = array(
		'matthew'          => array( 'matthew' ),
		'mark'             => array( 'mark' ),
		'luke'             => array( 'luke' ),
		'john'             => array( 'john' ),
		'acts-and-letters' => array( 'acts', '1-corinthians', '2-corinthians' ),
		'revelation'       => array( 'revelation' ),
	);

	public const PER_PAGE = 40;

	/** @return array<string,array<int,array>> The units of each book, in the order they stand in it. */
	public static function books(): array {
		static $books = null;
		if ( null === $books ) {
			$file  = TBE_DIR . '/data/gospels/words.json';
			$read  = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
			$books = is_array( $read ) ? (array) ( $read['books'] ?? array() ) : array();
		}
		return $books;
	}

	/** @return array<int,array{0:string,1:array}> The units of a page, or of every page, as [book, unit]. */
	public static function units( string $page = '' ): array {
		$out = array();
		foreach ( '' !== $page ? array( $page => self::PAGES[ $page ] ?? array() ) : self::PAGES as $books ) {
			foreach ( $books as $book ) {
				foreach ( self::books()[ $book ] ?? array() as $unit ) {
					$out[] = array( $book, $unit );
				}
			}
		}
		return $out;
	}

	public static function url( string $page = '', string $anchor = '' ): string {
		return home_url( '/words-of-jesus/' . ( '' !== $page ? $page . '/' : '' ) . ( '' !== $anchor ? '#' . $anchor : '' ) );
	}

	/** The page a book is on, or ''. */
	public static function page_of( string $book ): string {
		foreach ( self::PAGES as $page => $books ) {
			if ( in_array( $book, $books, true ) ) {
				return $page;
			}
		}
		return '';
	}

	public static function name( string $page ): string {
		return 'acts-and-letters' === $page ? __( 'Acts and the letters', 'tbe-child' ) : TBE_Gospels::name( $page );
	}

	/** Whom Jesus speaks to: the letter in the data => [the word in an address, the label]. */
	public static function audiences(): array {
		return array(
			'D' => array( 'disciples', __( 'The disciples', 'tbe-child' ) ),
			'C' => array( 'crowds', __( 'The crowds', 'tbe-child' ) ),
			'O' => array( 'leaders', __( 'Leaders and officials', 'tbe-child' ) ),
			'I' => array( 'one-person', __( 'One person or a few', 'tbe-child' ) ),
			'P' => array( 'prayer', __( 'God, in prayer', 'tbe-child' ) ),
			'S' => array( 'spirits', __( 'Satan, spirits and nature', 'tbe-child' ) ),
			'H' => array( 'churches', __( 'The seven churches', 'tbe-child' ) ),
			'N' => array( 'not-said', __( 'Not said', 'tbe-child' ) ),
		);
	}

	/** The title of a unit: its own, or that of its passage in the Gospel parallels. */
	public static function title( array $unit ): string {
		return (string) ( $unit['t'] ?? ( TBE_Gospels::passage( (string) ( $unit['p'] ?? '' ) )['title'] ?? '' ) );
	}

	/** @return array{0:int,1:int} The first and last verse in which he speaks. */
	public static function range( array $unit ): array {
		$verses = array_map( 'intval', array_keys( $unit['v'] ) );
		return array( min( $verses ), max( $verses ) );
	}

	/** The unit's place on its page: "john-3-3" is John 3:3. */
	public static function anchor( string $book, array $unit ): string {
		return $book . '-' . (int) $unit['c'] . '-' . self::range( $unit )[0];
	}

	/** How many Gospels the parallels table sets side by side in the unit's passage; 0 outside the Gospels. */
	public static function side_by_side( array $unit ): int {
		$passage = TBE_Gospels::passage( (string) ( $unit['p'] ?? '' ) );
		return $passage ? count( TBE_Gospels::books_of( $passage ) ) : 0;
	}

	/** Every verse of a chapter as the spans count it, by number. @return array<int,string> */
	public static function verses( string $book, int $chapter ): array {
		static $cache = array();
		$key          = $book . ':' . $chapter;
		if ( ! isset( $cache[ $key ] ) ) {
			$cache[ $key ] = array();
			foreach ( TBE_Bible::chapter( $book, $chapter ) ?: array() as $verse ) {
				$cache[ $key ][ (int) $verse['n'] ] = trim( (string) preg_replace( '/\s+/u', ' ', (string) $verse['t'] ) );
			}
		}
		return $cache[ $key ];
	}

	/** One verse cut into his words and the rest. @return array<int,array{0:bool,1:string}> [Jesus speaks, text] */
	public static function split( string $text, $spans ): array {
		if ( 1 === $spans ) {
			return array( array( true, $text ) );
		}
		$out = array();
		$at  = 0;
		foreach ( (array) $spans as [ $from, $to ] ) {
			$out[] = array( false, mb_substr( $text, $at, $from - $at, 'UTF-8' ) );
			$out[] = array( true, mb_substr( $text, $from, $to - $from, 'UTF-8' ) );
			$at    = $to;
		}
		$out[] = array( false, mb_substr( $text, $at, null, 'UTF-8' ) );
		return array_values( array_filter( $out, static fn( $part ) => '' !== $part[1] ) );
	}

	/** The words of Jesus in a unit, without the narrator. */
	public static function spoken( string $book, array $unit ): string {
		$verses = self::verses( $book, (int) $unit['c'] );
		$out    = '';
		foreach ( $unit['v'] as $n => $spans ) {
			foreach ( self::split( $verses[ (int) $n ] ?? '', $spans ) as [ $jesus, $text ] ) {
				$out .= $jesus ? $text . ' ' : '';
			}
		}
		return trim( $out );
	}

	/**
	 * The units that pass every filter given.
	 *
	 * @param array{q:string,book:string,to:string,beside:string,notes:string} $filter
	 * @return array<int,array{0:string,1:array}>
	 */
	public static function filter( array $filter ): array {
		$letter = array_search( $filter['to'], array_map( static fn( $a ) => $a[0], self::audiences() ), true );
		$terms  = tbe_search_terms( $filter['q'] );
		return array_values(
			array_filter(
				self::units( $filter['book'] ),
				static function ( array $row ) use ( $filter, $letter, $terms ): bool {
					[ $book, $unit ] = $row;
					if ( $letter && ! str_contains( (string) $unit['to'], (string) $letter ) ) {
						return false;
					}
					if ( '' !== $filter['beside'] && self::side_by_side( $unit ) !== (int) $filter['beside'] ) {
						return false;
					}
					if ( '' !== $filter['notes'] && empty( $unit['n'] ) ) {
						return false;
					}
					if ( ! $terms ) {
						return true;
					}
					$spoken = self::spoken( $book, $unit );
					return ! array_filter( $terms, static fn( $term ) => ! preg_match( tbe_term_pattern( $term ), $spoken ) );
				}
			)
		);
	}

	/** Units, verses and words in a list of units. @return array{0:int,1:int,2:int} */
	public static function totals( array $rows ): array {
		$verses = array();
		foreach ( $rows as [ $book, $unit ] ) {
			foreach ( array_keys( $unit['v'] ) as $n ) {
				$verses[ $book . ':' . $unit['c'] . ':' . $n ] = true;
			}
		}
		return array( count( $rows ), count( $verses ), array_sum( array_map( static fn( $row ) => (int) $row[1]['w'], $rows ) ) );
	}
}

/** The filters in the address, each held to the values the form offers. '' stands for a filter that is not set. */
function tbe_words_query( array $get ): array {
	$value  = static fn( string $key ): string => isset( $get[ $key ] ) && is_string( $get[ $key ] ) ? sanitize_text_field( wp_unslash( $get[ $key ] ) ) : '';
	$one_of = static fn( string $key, array $allowed ): string => in_array( $value( $key ), $allowed, true ) ? $value( $key ) : '';
	return array(
		'q'      => mb_substr( trim( $value( 'q' ) ), 0, 120, 'UTF-8' ),
		'book'   => $one_of( 'book', array_keys( TBE_Words::PAGES ) ),
		'to'     => $one_of( 'to', array_column( TBE_Words::audiences(), 0 ) ),
		'beside' => $one_of( 'beside', array( '1', '2', '3', '4' ) ),
		'notes'  => $one_of( 'notes', array( '1' ) ),
	);
}

/** The filter form. It works without script. */
function tbe_words_form( array $filter ): string {
	$select = static function ( string $name, string $label, array $options ) use ( $filter ): string {
		$out = '<p class="tbe-words__field"><label for="tbe-words-' . $name . '">' . esc_html( $label ) . '</label><select id="tbe-words-' . $name . '" name="' . $name . '">';
		foreach ( $options as $value => $text ) {
			$out .= '<option value="' . esc_attr( (string) $value ) . '"' . ( (string) $value === $filter[ $name ] ? ' selected' : '' ) . '>' . esc_html( $text ) . '</option>';
		}
		return $out . '</select></p>';
	};
	$books  = array( '' => __( 'Every book', 'tbe-child' ) );
	foreach ( array_keys( TBE_Words::PAGES ) as $page ) {
		$books[ $page ] = TBE_Words::name( $page );
	}
	return '<form class="tbe-words__form" role="search" aria-label="' . esc_attr__( 'Words of Jesus', 'tbe-child' ) . '" method="get" action="' . esc_url( TBE_Words::url() ) . '#results">'
		. '<p class="tbe-words__field tbe-words__field--wide"><label for="tbe-words-q">' . esc_html__( 'Words he uses', 'tbe-child' ) . '</label><input type="search" id="tbe-words-q" name="q" maxlength="120" value="' . esc_attr( $filter['q'] ) . '"></p>'
		. $select( 'book', __( 'Book', 'tbe-child' ), $books )
		. $select( 'to', __( 'Spoken to', 'tbe-child' ), array( '' => __( 'Anyone', 'tbe-child' ) ) + array_column( TBE_Words::audiences(), 1, 0 ) )
		. $select(
			'beside',
			__( 'Gospels that have the passage', 'tbe-child' ),
			array(
				''  => __( 'Any number', 'tbe-child' ),
				'1' => __( 'One Gospel only', 'tbe-child' ),
				'2' => __( 'Two Gospels', 'tbe-child' ),
				'3' => __( 'Three Gospels', 'tbe-child' ),
				'4' => __( 'All four', 'tbe-child' ),
			)
		)
		. '<div class="tbe-words__foot"><p class="tbe-words__check"><input type="checkbox" id="tbe-words-notes" name="notes" value="1"' . ( '1' === $filter['notes'] ? ' checked' : '' ) . '> <label for="tbe-words-notes">' . esc_html__( 'Only passages with a note', 'tbe-child' ) . '</label></p>'
		. '<p class="tbe-words__go"><button type="submit" class="tbe-btn tbe-btn--solid">' . esc_html__( 'Show passages', 'tbe-child' ) . '</button></p></div></form>';
}

/**
 * One unit: where it is, whom he speaks to, the Gospels that have the passage, the verses with his words marked,
 * and the notes.
 *
 * @param string[] $terms Search words to mark in what he says.
 */
function tbe_words_unit( string $book, array $unit, array $terms = array() ): string {
	$chapter       = (int) $unit['c'];
	$verses        = TBE_Words::verses( $book, $chapter );
	[ $from, $to ] = TBE_Words::range( $unit );
	$passage       = TBE_Gospels::passage( (string) ( $unit['p'] ?? '' ) );
	$title         = esc_html( TBE_Words::title( $unit ) );
	$label         = TBE_Bible::label( $book, $chapter, $from, $to );
	$before        = $verses[ $from - 1 ] ?? '';
	$introduced    = 1 === ( $unit['v'][ (string) $from ] ?? 0 ) && (bool) preg_match( '/[,:]$/u', $before );
	$text          = '';
	for ( $n = $introduced ? $from - 1 : $from; $n <= $to; $n++ ) {
		if ( ! isset( $verses[ $n ] ) ) {
			continue;
		}
		$spans = $unit['v'][ (string) $n ] ?? null;
		if ( null === $spans && $n >= $from ) {
			// Verses in between where he is silent: a short run is shown, a long one is left out.
			$run = 1;
			while ( ! isset( $unit['v'][ (string) ( $n + $run ) ] ) && $n + $run <= $to ) {
				++$run;
			}
			if ( $run > 3 ) {
				$text .= '<span class="tbe-words__gap">[…]</span> ';
				$n    += $run - 1;
				continue;
			}
		}
		$text .= '<sup class="tbe-hub__vn">' . $n . '</sup>';
		foreach ( null === $spans ? array( array( false, $verses[ $n ] ) ) : TBE_Words::split( $verses[ $n ], $spans ) as [ $jesus, $part ] ) {
			$text .= $jesus ? '<span class="tbe-words__said">' . ( $terms ? tbe_highlight( $part, $terms ) : esc_html( $part ) ) . '</span>' : '<span class="tbe-words__told">' . esc_html( $part ) . '</span>';
		}
		$text .= ' ';
	}

	$to_labels = array();
	foreach ( TBE_Words::audiences() as $letter => $audience ) {
		if ( str_contains( (string) $unit['to'], $letter ) ) {
			$to_labels[] = $audience[1];
		}
	}
	$facts = '<div><dt>' . esc_html__( 'Spoken to', 'tbe-child' ) . '</dt><dd>' . esc_html( implode( '; ', $to_labels ) ) . '</dd></div>';
	if ( $passage ) {
		$in     = array_map( array( 'TBE_Gospels', 'name' ), TBE_Gospels::books_of( $passage ) );
		$facts .= '<div><dt>' . esc_html__( 'Passage in', 'tbe-child' ) . '</dt><dd>' . ( 1 === count( $in ) ? esc_html( sprintf( /* translators: %s: Gospel */ __( '%s only', 'tbe-child' ), $in[0] ) ) : '<a href="' . esc_url( TBE_Gospels::url( (string) $passage['id'] ) ) . '">' . esc_html( implode( ', ', $in ) ) . '</a>' ) . '</dd></div>';
	}
	$facts .= '<div><dt>' . esc_html__( 'Words', 'tbe-child' ) . '</dt><dd>' . esc_html( number_format_i18n( (int) $unit['w'] ) ) . '</dd></div>';

	$kinds = array(
		'speaker'  => __( 'Who speaks', 'tbe-child' ),
		'text'     => __( 'The text', 'tbe-child' ),
		'accounts' => __( 'Other accounts', 'tbe-child' ),
	);
	$notes = '';
	foreach ( (array) ( $unit['n'] ?? array() ) as [ $kind, $at, $note ] ) {
		$notes .= '<li><strong>' . esc_html( $kinds[ $kind ] ?? '' ) . '</strong> <span class="tbe-muted">' . esc_html( sprintf( /* translators: %s: verse or verses */ __( 'v. %s', 'tbe-child' ), str_replace( '-', '–', (string) $at ) ) ) . '</span> ' . tbe_hub_text( esc_html( (string) $note ), 'span' ) . '</li>';
	}

	return '<article class="tbe-words__unit" id="' . esc_attr( TBE_Words::anchor( $book, $unit ) ) . '"><header><h3>' . $title . '</h3><a class="tbe-words__ref" href="' . esc_url( TBE_Bible::url( $book, $chapter, $from ) ) . '">' . esc_html( $label ) . '</a></header>'
		. '<dl class="tbe-words__facts">' . $facts . '</dl>'
		. '<p class="tbe-words__text tbe-scripture">' . trim( $text ) . '</p>'
		. ( '' !== $notes ? '<ul class="tbe-words__notes">' . $notes . '</ul>' : '' ) . '</article>';
}

/** How the words were marked, and what the counts leave out. */
function tbe_words_method(): string {
	return '<h2 class="tbe-ornament" id="method">' . esc_html__( 'How the words were marked', 'tbe-child' ) . '</h2>'
		. '<p>' . esc_html__( 'The Greek manuscripts have no quotation marks. Where a speech begins is usually plain, because the text says “Jesus said”. Where it ends is a decision, and editors and translators sometimes differ: in John 3 nobody can be sure whether Jesus or the writer is speaking from verse 16 on. These pages follow the quotation marks of the ESV, compared with the speaker marks of the public domain World English Bible, and a note says so where the question matters.', 'tbe-child' ) . '</p>'
		. '<p>' . esc_html__( 'The marks show who speaks in the text. They are no judgement on whether Jesus used those words. He probably taught in Aramaic, and the Gospels give his sayings in Greek, often in more than one form.', 'tbe-child' ) . '</p>'
		. '<p>' . esc_html__( 'A saying that stands in three Gospels is counted three times. Places where someone else repeats his words are left out, and so are verses where Revelation and Acts have a voice and do not say that it is his. Verses that the ESV leaves out of its text, such as Matthew 17:21, are not counted either.', 'tbe-child' ) . '</p>'
		. '<p>' . esc_html__( 'Whom he speaks to is taken from the passage. One passage can have more than one audience. The number of Gospels comes from the Gospel parallels, which match passages and not single sentences: a passage found in one Gospel only can hold a saying that another Gospel has somewhere else.', 'tbe-child' ) . '</p>';
}

/** The links between pages of results. */
function tbe_words_pages( array $filter, int $page, int $pages ): string {
	if ( $pages < 2 ) {
		return '';
	}
	$url = static fn( int $n ): string => add_query_arg( array_map( 'rawurlencode', array_filter( $filter, 'strlen' ) ) + ( $n > 1 ? array( 'pg' => $n ) : array() ), TBE_Words::url() ) . '#results';
	return '<nav class="tbe-pager" aria-label="' . esc_attr__( 'Result pages', 'tbe-child' ) . '">'
		. ( $page > 1 ? '<a rel="prev" href="' . esc_url( $url( $page - 1 ) ) . '"><span aria-hidden="true">←</span> ' . esc_html__( 'Previous', 'tbe-child' ) . '</a>' : '<span></span>' )
		. '<span class="tbe-muted">' . esc_html( sprintf( /* translators: 1: page, 2: pages */ __( 'Page %1$d of %2$d', 'tbe-child' ), $page, $pages ) ) . '</span>'
		. ( $page < $pages ? '<a rel="next" href="' . esc_url( $url( $page + 1 ) ) . '">' . esc_html__( 'Next', 'tbe-child' ) . ' <span aria-hidden="true">→</span></a>' : '<span></span>' ) . '</nav>';
}

/** "12 passages, 40 verses, 800 words". */
function tbe_words_count( array $rows ): string {
	[ $units, $verses, $words ] = TBE_Words::totals( $rows );
	return implode(
		', ',
		array(
			/* translators: %s: number */
			sprintf( _n( '%s passage', '%s passages', $units, 'tbe-child' ), number_format_i18n( $units ) ),
			/* translators: %s: number */
			sprintf( _n( '%s verse', '%s verses', $verses, 'tbe-child' ), number_format_i18n( $verses ) ),
			/* translators: %s: number */
			sprintf( _n( '%s word', '%s words', $words, 'tbe-child' ), number_format_i18n( $words ) ),
		)
	);
}

/** /words-of-jesus/: the books and the audiences with their counts, the filters, and the list when one is set. */
function tbe_view_words( array $get ): string {
	$filter = tbe_words_query( $get );
	$out    = '<div class="tbe-reader tbe-words"><h1 class="tbe-title">' . esc_html__( 'The Words of Jesus', 'tbe-child' ) . '</h1>'
		. '<p class="tbe-title-sub">' . esc_html__( 'What he says, where, and to whom', 'tbe-child' ) . '</p>'
		. '<p>' . esc_html__( 'Every passage of the New Testament in which Jesus speaks, with his words set apart from the words of the people who tell the story. Each passage says whom he is speaking to, which Gospels have it, and where the speaker or the text is in question.', 'tbe-child' ) . '</p>';
	if ( ! TBE_Words::books() ) {
		return $out . '</div>';
	}
	$out .= tbe_words_form( $filter );

	if ( array_filter( $filter, 'strlen' ) ) {
		$rows  = TBE_Words::filter( $filter );
		$pages = max( 1, (int) ceil( count( $rows ) / TBE_Words::PER_PAGE ) );
		$page  = min( $pages, max( 1, (int) ( is_scalar( $get['pg'] ?? 1 ) ? $get['pg'] ?? 1 : 1 ) ) );
		$terms = tbe_search_terms( $filter['q'] );
		$out  .= '<section aria-labelledby="results"><h2 class="tbe-ornament" id="results">' . esc_html__( 'Passages found', 'tbe-child' ) . '</h2><p class="tbe-center tbe-muted" role="status">' . esc_html( $rows ? tbe_words_count( $rows ) : __( 'No passage matches. Try fewer words or another filter.', 'tbe-child' ) ) . '. <a href="' . esc_url( TBE_Words::url() ) . '">' . esc_html__( 'Clear the filters', 'tbe-child' ) . '</a></p>';
		foreach ( array_slice( $rows, ( $page - 1 ) * TBE_Words::PER_PAGE, TBE_Words::PER_PAGE ) as [ $book, $unit ] ) {
			$out .= tbe_words_unit( $book, $unit, $terms );
		}
		return $out . tbe_words_pages( $filter, $page, $pages ) . '</section></div>';
	}

	$body = '';
	foreach ( array_keys( TBE_Words::PAGES ) as $page ) {
		[ $units, $verses, $words ] = TBE_Words::totals( TBE_Words::units( $page ) );
		$body                      .= '<tr><th scope="row"><a href="' . esc_url( TBE_Words::url( $page ) ) . '">' . esc_html( TBE_Words::name( $page ) ) . '</a></th><td>' . esc_html( number_format_i18n( $units ) ) . '</td><td>' . esc_html( number_format_i18n( $verses ) ) . '</td><td>' . esc_html( number_format_i18n( $words ) ) . '</td></tr>';
	}
	$out .= '<h2 class="tbe-ornament" id="books">' . esc_html__( 'By book', 'tbe-child' ) . '</h2><div class="tbe-tablewrap" tabindex="0" role="region" aria-label="' . esc_attr__( 'By book', 'tbe-child' ) . '"><table class="tbe-table tbe-words__books"><thead><tr><th scope="col">' . esc_html__( 'Book', 'tbe-child' ) . '</th><th scope="col">' . esc_html__( 'Passages', 'tbe-child' ) . '</th><th scope="col">' . esc_html__( 'Verses', 'tbe-child' ) . '</th><th scope="col">' . esc_html__( 'Words', 'tbe-child' ) . '</th></tr></thead><tbody>' . $body . '</tbody></table></div>';

	$chips = '';
	foreach ( TBE_Words::audiences() as $letter => [ $slug, $label ] ) {
		$n      = count( array_filter( TBE_Words::units(), static fn( $row ) => str_contains( (string) $row[1]['to'], $letter ) ) );
		$chips .= '<a href="' . esc_url( add_query_arg( 'to', $slug, TBE_Words::url() ) ) . '#results">' . esc_html( $label ) . ' <span class="tbe-muted">' . esc_html( number_format_i18n( $n ) ) . '</span></a>';
	}
	$out .= '<h2 class="tbe-ornament" id="audiences">' . esc_html__( 'By audience', 'tbe-child' ) . '</h2><div class="tbe-chips">' . $chips . '</div>';

	$open  = array_filter( TBE_Words::units(), static fn( $row ) => in_array( 'speaker', array_column( (array) ( $row[1]['n'] ?? array() ), 0 ), true ) );
	$items = '';
	foreach ( $open as [ $book, $unit ] ) {
		$items .= '<li><a href="' . esc_url( TBE_Words::url( TBE_Words::page_of( $book ), TBE_Words::anchor( $book, $unit ) ) ) . '">' . esc_html( TBE_Bible::label( $book, (int) $unit['c'], ...TBE_Words::range( $unit ) ) ) . '</a> <span class="tbe-muted">' . esc_html( TBE_Words::title( $unit ) ) . '</span></li>';
	}
	$out .= '<h2 class="tbe-ornament" id="speaker">' . esc_html__( 'Where the speaker is in question', 'tbe-child' ) . '</h2><ul class="tbe-hub__list">' . $items . '</ul>' . tbe_words_method();

	$out .= '<h2 class="tbe-ornament" id="related">' . esc_html__( 'Related pages', 'tbe-child' ) . '</h2><ul class="tbe-hub__list"><li><a href="' . esc_url( TBE_Gospels::url() ) . '">' . esc_html__( 'Gospel parallels', 'tbe-child' ) . '</a> <span class="tbe-muted">' . esc_html__( 'The four Gospels side by side', 'tbe-child' ) . '</span></li>'
		. tbe_hub_related_items( array( 'biblical-ethics/ethics-of-jesus', 'biblical-ethics/sermon-on-the-mount', 'biblical-ethics/kingdom-of-god', 'biblical-ethics/jesus-and-paul' ) ) . '</ul>';
	return $out . '</div>';
}

/** One page: every passage in its books, chapter by chapter. */
function tbe_view_words_page( string $page ): string {
	$rows  = TBE_Words::units( $page );
	$many  = count( TBE_Words::PAGES[ $page ] ) > 1;
	$body  = '';
	$jumps = '';
	$last  = '';
	foreach ( $rows as [ $book, $unit ] ) {
		$at = $book . '-' . (int) $unit['c'];
		if ( $at !== $last ) {
			$label  = TBE_Bible::label( $book, (int) $unit['c'] );
			$body  .= '<h2 class="tbe-ornament" id="' . esc_attr( $at ) . '">' . esc_html( $label ) . '</h2>';
			$jumps .= '<a href="#' . esc_attr( $at ) . '" aria-label="' . esc_attr( $label ) . '">' . esc_html( $many ? $label : (string) (int) $unit['c'] ) . '</a>';
			$last   = $at;
		}
		$body .= tbe_words_unit( $book, $unit );
	}
	$pages = array();
	foreach ( array_keys( TBE_Words::PAGES ) as $key ) {
		$pages[ $key ] = array( TBE_Words::url( $key ), TBE_Words::name( $key ) );
	}
	return '<div class="tbe-reader tbe-words"><p class="tbe-eyebrow tbe-center"><a href="' . esc_url( TBE_Words::url() ) . '">' . esc_html__( 'The Words of Jesus', 'tbe-child' ) . '</a></p>'
		. '<h1 class="tbe-title">' . esc_html( TBE_Words::name( $page ) ) . '</h1><p class="tbe-title-sub">' . esc_html( tbe_words_count( $rows ) ) . '</p>'
		. '<nav class="tbe-chips tbe-words__jump" aria-label="' . esc_attr__( 'Chapters', 'tbe-child' ) . '">' . $jumps . '</nav>' . $body
		. '<p class="tbe-muted tbe-words__credit">' . esc_html__( 'Scripture is the ESV.', 'tbe-child' ) . ' <a href="' . esc_url( TBE_Words::url( '', 'method' ) ) . '">' . esc_html__( 'How the words were marked', 'tbe-child' ) . '</a></p>'
		. tbe_hub_pager( $pages, $page, __( 'Books', 'tbe-child' ) ) . '</div>';
}

/** Under a chapter in the reader: where to read what Jesus says in it. '' when he does not speak. */
function tbe_words_chapter_note( string $book, int $chapter ): string {
	$page = TBE_Words::page_of( $book );
	$rows = '' === $page ? array() : array_filter( TBE_Words::units( $page ), static fn( $row ) => $row[0] === $book && (int) $row[1]['c'] === $chapter );
	if ( ! $rows ) {
		return '';
	}
	$verses = TBE_Words::totals( $rows )[1];
	/* translators: %d: number of verses */
	return '<p class="tbe-notice tbe-words__chapter"><a href="' . esc_url( TBE_Words::url( $page, $book . '-' . $chapter ) ) . '">' . esc_html( sprintf( _n( 'Jesus speaks in %d verse of this chapter', 'Jesus speaks in %d verses of this chapter', $verses, 'tbe-child' ), $verses ) ) . '</a></p>';
}

/** On the search page: how many passages have the words in what Jesus says. '' when none has. */
function tbe_words_search_note( string $query ): string {
	$rows = tbe_search_terms( $query ) ? TBE_Words::filter( array_merge( tbe_words_query( array() ), array( 'q' => $query ) ) ) : array();
	if ( ! $rows ) {
		return '';
	}
	/* translators: %d: number of passages */
	return '<p class="tbe-notice"><a href="' . esc_url( add_query_arg( 'q', rawurlencode( $query ), TBE_Words::url() ) ) . '#results">' . esc_html( sprintf( _n( 'In the words of Jesus: %d passage', 'In the words of Jesus: %d passages', count( $rows ), 'tbe-child' ), count( $rows ) ) ) . '</a></p>';
}

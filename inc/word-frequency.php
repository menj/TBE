<?php
/**
 * Word frequency, /word-frequency/ (0.10.68): how often each Hebrew or Greek word is used in a testament, a book or
 * a chapter, and which words stand out there. Data: data/concordance/books/, by tools/build_concordance.py.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

const TBE_FREQUENCY_PER_PAGE = 50;

/** @param array<string,string|int> $args */
function tbe_frequency_url( array $args = array() ): string {
	return $args ? add_query_arg( array_map( 'rawurlencode', array_map( 'strval', $args ) ), home_url( '/word-frequency/' ) ) : home_url( '/word-frequency/' );
}

/**
 * The words of one chapter, counted from the interlinear as the build tool counts a book.
 *
 * @return array{n:int,w:array<string,array{0:int,1:string}>}
 */
function tbe_frequency_chapter( string $book, int $chapter ): array {
	$data   = TBE_Interlinear::chapter( $book, $chapter );
	$hebrew = 'gr' !== ( $data['lang'] ?? '' );
	$count  = array();
	$kinds  = array();
	foreach ( (array) ( $data['v'] ?? array() ) as $words ) {
		foreach ( $words as $w ) {
			foreach ( TBE_Concordance::parts( $w ) as [ $num, $code ] ) {
				$kind                   = TBE_Grammar::kind( $code, $hebrew );
				$count[ $num ]          = ( $count[ $num ] ?? 0 ) + 1;
				$kinds[ $num ][ $kind ] = ( $kinds[ $num ][ $kind ] ?? 0 ) + 1;
			}
		}
	}
	arsort( $count );
	$out = array();
	foreach ( $count as $num => $n ) {
		arsort( $kinds[ $num ] );
		$out[ $num ] = array( $n, (string) array_key_first( $kinds[ $num ] ) );
	}
	return array(
		'n' => array_sum( $count ),
		'w' => $out,
	);
}

/**
 * How strongly a word stands out: the log-likelihood ratio (Dunning, 1993) of its count here against the rest of
 * the testament. It weighs a small count less than a large one, which a plain ratio does not.
 */
function tbe_frequency_keyness( int $here, int $total_here, int $whole, int $total ): float {
	$share = $whole / max( 1, $total );
	$rest  = $total - $total_here;
	$sum   = 0.0;
	// The word and all other words, here and in the rest: what was counted, and what an even spread would give.
	foreach ( array(
		array( $here, $total_here * $share ),
		array( $whole - $here, $rest * $share ),
		array( $total_here - $here, $total_here * ( 1 - $share ) ),
		array( $rest - $whole + $here, $rest * ( 1 - $share ) ),
	) as [ $seen, $expected ] ) {
		$sum += $seen > 0 && $expected > 0 ? $seen * log( $seen / $expected ) : 0;
	}
	return 2 * $sum;
}

/**
 * The rows of the table: number, times here, times in the testament, kind, times as often as in the testament.
 *
 * @param string $sort 'count', 'distinct' (more often here than in the testament as a whole) or 'once' (used once
 *                     in the whole testament, here).
 * @return array<int,array{0:string,1:int,2:int,3:string,4:float}>
 */
function tbe_frequency_rows( array $here, array $whole, string $sort, string $kind ): array {
	$rows = array();
	foreach ( $here['w'] as $num => [ $n, $k ] ) {
		if ( '' !== $kind && $k !== $kind ) {
			continue;
		}
		$all   = (int) ( $whole['w'][ $num ][0] ?? $n );
		$ratio = ( $n / max( 1, $here['n'] ) ) / ( $all / max( 1, $whole['n'] ) );
		if ( ( 'once' === $sort && 1 !== $all ) || ( 'distinct' === $sort && ( $n < 3 || $ratio <= 1 ) ) ) {
			continue;
		}
		$rows[] = array( (string) $num, $n, $all, $k, $ratio );
	}
	if ( 'distinct' === $sort ) {
		$key = array();
		foreach ( $rows as $row ) {
			$key[ $row[0] ] = tbe_frequency_keyness( $row[1], $here['n'], $row[2], $whole['n'] );
		}
		usort( $rows, static fn( $a, $b ) => $key[ $b[0] ] <=> $key[ $a[0] ] );
	}
	return $rows;
}

/** /word-frequency/ */
function tbe_view_word_frequency( array $get ): string {
	$book    = tbe_filter_choice( $get, 'b', array_merge( array( 'greek', 'hebrew' ), array_keys( TBE_Bible::books() ) ) );
	$book    = '' === $book ? 'greek' : $book;
	$info    = TBE_Bible::book( $book );
	$chapter = $info ? (int) tbe_filter_choice( $get, 'c', range( 1, (int) $info['chapters'] ) ) : 0;
	$kind    = tbe_filter_choice( $get, 'k', array_keys( TBE_Grammar::kinds() ) );
	$hebrew  = $info ? 'OT' === $info['testament'] : 'hebrew' === $book;
	$sorts   = array(
		'count'    => __( 'Most used first', 'tbe-child' ),
		'distinct' => __( 'Words that stand out here', 'tbe-child' ),
		'once'     => $hebrew ? __( 'Used once in the Old Testament', 'tbe-child' ) : __( 'Used once in the New Testament', 'tbe-child' ),
	);
	if ( ! $info ) {
		unset( $sorts['distinct'] );
	}
	$sort  = tbe_filter_choice( $get, 'show', array_keys( $sorts ) );
	$sort  = '' === $sort ? 'count' : $sort;
	$whole = TBE_Concordance::counts( $hebrew ? 'hebrew' : 'greek' );
	$here  = $chapter ? tbe_frequency_chapter( $book, $chapter ) : TBE_Concordance::counts( $book );
	$name  = $info ? ( $chapter ? TBE_Bible::label( $book, $chapter ) : (string) $info['name'] ) : ( $hebrew ? __( 'Old Testament', 'tbe-child' ) : __( 'New Testament', 'tbe-child' ) );

	$places = array(
		'greek'  => __( 'New Testament (Greek)', 'tbe-child' ),
		'hebrew' => __( 'Old Testament (Hebrew)', 'tbe-child' ),
	);
	foreach ( TBE_Bible::books() as $slug => $each ) {
		$places[ $slug ] = (string) $each['name'];
	}
	$fields = tbe_filter_select( 'tbe-freq-b', 'b', __( 'Where', 'tbe-child' ), $places, $book );
	if ( $info ) {
		$fields .= tbe_filter_select( 'tbe-freq-c', 'c', __( 'Chapter', 'tbe-child' ), array( '' => __( 'All chapters', 'tbe-child' ) ) + array_combine( range( 1, (int) $info['chapters'] ), array_map( 'strval', range( 1, (int) $info['chapters'] ) ) ), $chapter ? (string) $chapter : '' );
	}
	$fields .= tbe_filter_select( 'tbe-freq-k', 'k', __( 'Kind of word', 'tbe-child' ), array( '' => __( 'All', 'tbe-child' ) ) + TBE_Grammar::kinds(), $kind )
		. tbe_filter_select( 'tbe-freq-show', 'show', __( 'Show', 'tbe-child' ), $sorts, $sort );

	$out  = '<div class="tbe-reader tbe-study tbe-frequency"><h1 class="tbe-title">' . esc_html__( 'Word frequency', 'tbe-child' ) . '</h1>';
	$out .= '<p class="tbe-center tbe-muted">' . esc_html__( 'How often each Hebrew or Greek word is used in a testament, a book or a chapter, and which words stand out there.', 'tbe-child' ) . '</p>';
	$out .= tbe_filter_form( __( 'Choose the words', 'tbe-child' ), tbe_frequency_url(), $fields, __( 'Show', 'tbe-child' ) );

	$once = count( array_filter( $here['w'], static fn( $w ) => 1 === $w[0] ) );
	$out .= '<div id="results"><h2 class="tbe-ornament">' . esc_html( $name ) . '</h2><dl class="tbe-study__facts">';
	foreach ( array(
		__( 'Words in all', 'tbe-child' )        => (int) $here['n'],
		__( 'Different words', 'tbe-child' )     => count( $here['w'] ),
		__( 'Used only once here', 'tbe-child' ) => $once,
	) as $label => $n ) {
		$out .= '<div><dt>' . esc_html( $label ) . '</dt><dd>' . esc_html( number_format_i18n( $n ) ) . '</dd></div>';
	}
	$out .= '</dl>';

	$rows  = tbe_frequency_rows( $here, $whole, $sort, $kind );
	$total = count( $rows );
	if ( ! $total ) {
		return $out . '<p class="tbe-notice" role="status">' . esc_html__( 'No word fits those choices.', 'tbe-child' ) . '</p></div>' . tbe_frequency_method() . '</div>';
	}
	$pages = (int) ceil( $total / TBE_FREQUENCY_PER_PAGE );
	$page  = min( $pages, max( 1, (int) tbe_filter_value( $get, 'pg' ) ) );
	$body  = '';
	foreach ( array_slice( $rows, ( $page - 1 ) * TBE_FREQUENCY_PER_PAGE, TBE_FREQUENCY_PER_PAGE ) as $i => [ $num, $n, $all, $k, $ratio ] ) {
		$word  = TBE_Concordance::word( $num );
		$link  = TBE_Concordance::url( array( 'q' => $num ) + ( $info ? array( 'b' => $book ) : array() ) ) . '#results';
		$body .= '<tr><td class="tbe-study__rank">' . esc_html( number_format_i18n( ( $page - 1 ) * TBE_FREQUENCY_PER_PAGE + $i + 1 ) ) . '</td><th scope="row"><a href="' . esc_url( TBE_Lexicon::url( $num ) ) . '">' . tbe_original( (string) $word[1], $hebrew ) . '</a></th><td>' . esc_html( (string) $word[2] ) . '</td><td class="tbe-study__num"><a href="' . esc_url( $link ) . '">' . esc_html( number_format_i18n( $n ) ) . '<span class="screen-reader-text"> ' . esc_html__( 'places in the concordance', 'tbe-child' ) . '</span></a></td><td class="tbe-study__num">' . esc_html( number_format_i18n( 1000 * $n / $here['n'], 1 ) ) . '</td>'
			. ( $info ? '<td class="tbe-study__num">' . esc_html( number_format_i18n( $all ) ) . '</td><td class="tbe-study__num">' . esc_html( number_format_i18n( $ratio, $ratio < 10 ? 1 : 0 ) ) . '×</td>' : '' ) . '</tr>';
	}
	$args = array_filter(
		array(
			'b'    => $book,
			'c'    => $chapter ? (string) $chapter : '',
			'k'    => $kind,
			'show' => 'count' === $sort ? '' : $sort,
		),
		'strlen'
	);
	$out .= '<p class="tbe-muted" role="status">' . esc_html( sprintf( /* translators: %s: number of words */ _n( '%s word', '%s words', $total, 'tbe-child' ), number_format_i18n( $total ) ) . ' · ' . $sorts[ $sort ] ) . '</p>';
	$out .= '<div class="tbe-study__scroll" tabindex="0" role="region" aria-label="' . esc_attr__( 'Words by frequency', 'tbe-child' ) . '"><table class="tbe-study__table"><thead><tr><th scope="col">#</th><th scope="col">' . esc_html__( 'Word', 'tbe-child' ) . '</th><th scope="col">' . esc_html__( 'Meaning', 'tbe-child' ) . '</th><th scope="col" class="tbe-study__num">' . esc_html__( 'Times', 'tbe-child' ) . '</th><th scope="col" class="tbe-study__num">' . esc_html__( 'Per 1,000', 'tbe-child' ) . '</th>'
		. ( $info ? '<th scope="col" class="tbe-study__num">' . esc_html( $hebrew ? __( 'In the OT', 'tbe-child' ) : __( 'In the NT', 'tbe-child' ) ) . '</th><th scope="col" class="tbe-study__num">' . esc_html__( 'Against the whole', 'tbe-child' ) . '</th>' : '' ) . '</tr></thead><tbody>' . $body . '</tbody></table></div>';
	return $out . tbe_pager( tbe_frequency_url(), $args, $page, $pages ) . '</div>' . tbe_frequency_method() . '</div>';
}

/** How the numbers are made. */
function tbe_frequency_method(): string {
	return '<section class="tbe-study__method"><h2 class="tbe-ornament">' . esc_html__( 'How to read this', 'tbe-child' ) . '</h2><p>' . esc_html__( 'All forms of a word count as one: “loves” and “loved” are the same word. “Against the whole” compares how often a word is used here with how often it is used in the whole testament: 3× means three times as often. Words that stand out are those used at least three times and more often here than elsewhere, in the order of the log-likelihood test, which gives little weight to small numbers.', 'tbe-child' ) . '</p><p>' . esc_html__( 'A count shows what a writer talks about, not who the writer is. A letter on one subject repeats its words, and short books give uncertain numbers.', 'tbe-child' ) . '</p></section>' . tbe_concordance_credit();
}

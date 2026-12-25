<?php
/**
 * Tools of the Gospel parallels (0.10.70): the choice of translation, the Greek of two Gospels set in line, the
 * files to download, and the comparison of the crucifixion and the resurrection narratives, point by point, at
 * /parallels/crucifixion/ and /parallels/resurrection/.
 *
 * The choices are in the address, so they work without script and can be shared: t is the translation, g the pair
 * of Gospels (mark-luke), export the file (csv or txt). The canonical address has none of them.
 *
 * Data: data/gospels/narratives.json, written for the site. tools/test_gospel_tools.php checks its quotations
 * against the bundled ESV and the alignment against passages whose wording is known.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

final class TBE_Gospel_Tools {

	/** A run this long, in the same words and the same order, is marked and listed. */
	public const RUN = 4;

	/** @return array<string,array> The comparisons of whole narratives, by id. */
	public static function narratives(): array {
		static $all = null;
		if ( null === $all ) {
			$file = TBE_DIR . '/data/gospels/narratives.json';
			$read = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
			$all  = is_array( $read ) ? array_column( (array) ( $read['narratives'] ?? array() ), null, 'id' ) : array();
		}
		return $all;
	}

	public static function narrative( string $id ): ?array {
		return self::narratives()[ $id ] ?? null;
	}

	/** The verses of a comparison, as references. @return string[] */
	public static function refs( array $narrative ): array {
		$out = array();
		foreach ( $narrative['points'] as $point ) {
			foreach ( $point['cells'] as $book => $cell ) {
				$out[] = TBE_Gospels::name( (string) $book ) . ' ' . $cell['ref'];
			}
		}
		return $out;
	}

	/** The comparisons that read a chapter. @return array<string,array> */
	public static function for_chapter( string $book, int $chapter ): array {
		return array_filter(
			self::narratives(),
			static fn( $n ) => (bool) array_filter( $n['points'], static fn( $point ) => (int) ( $point['cells'][ $book ]['ref'] ?? 0 ) === $chapter )
		);
	}

	/** What a point of a comparison is. */
	public static function kinds(): array {
		return array(
			'differ' => __( 'The accounts differ', 'tbe-child' ),
			'three'  => __( 'Told alike', 'tbe-child' ),
			'one'    => __( 'In one writer only', 'tbe-child' ),
		);
	}

	/** The translation an address asks for; the ESV when it names none. */
	public static function translation( array $get ): string {
		return TBE_Translations::asked( $get, array( 'esv' ) )[0];
	}

	/** The translations that have the Gospels here. @return string[] */
	public static function translations(): array {
		return TBE_Translations::having( 'mark' );
	}

	/**
	 * The Greek of one Gospel's part of a passage, word by word.
	 *
	 * @return array<int,array{at:string,w:string,g:string,l:string}> Verse, form, meaning and dictionary form.
	 */
	public static function greek( array $p, string $book ): array {
		$out = array();
		foreach ( (array) ( $p['refs'][ $book ]['ranges'] ?? array() ) as $range ) {
			[ $c1, $v1, $c2, $v2 ] = array_map( 'intval', $range );
			for ( $c = $c1; $c <= $c2; $c++ ) {
				$file = TBE_DIR . "/data/interlinear/$book/$c.json";
				$data = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
				foreach ( (array) ( $data['v'] ?? array() ) as $v => $words ) {
					if ( ( $c === $c1 && (int) $v < $v1 ) || ( $c === $c2 && (int) $v > $v2 ) ) {
						continue;
					}
					foreach ( $words as $word ) {
						if ( is_string( $word[5] ?? null ) && '' !== $word[5] ) {
							$out[] = array(
								'at' => $c . ':' . $v,
								'w'  => str_replace( array( '¶', '[', ']' ), '', (string) $word[0] ),
								'g'  => trim( str_replace( array( '<', '>', '[', ']', '¶' ), '', (string) $word[2] ) ),
								'l'  => $word[5],
							);
						}
					}
				}
			}
		}
		return $out;
	}

	/**
	 * Whether a word can count alone. An article, a conjunction or a pronoun that matches by itself says nothing.
	 * The list is in the spelling of data/interlinear/, whose accents are not all in the composed form (NFC).
	 */
	private static function counts_alone( string $lemma ): bool {
		return ! in_array( $lemma, array( 'ὅς, ἥ', 'τις', 'ἐάν', 'ὁ', 'καί', 'δέ', 'αὐτός', 'ἐν', 'εἰς', 'ἐκ', 'ἐπί', 'ὅτι', 'οὐ', 'μή', 'εἰμί', 'σύ', 'ἐγώ', 'οὗτος', 'πρός', 'ἀπό', 'γάρ', 'ἵνα', 'τίς', 'οὖν', 'διά', 'ὡς', 'ἀλλά', 'εἰ', 'κατά', 'μετά', 'περί', 'ὑπό', 'παρά', 'ἤ' ), true );
	}

	/**
	 * Two Greek texts in line: the longest run of the same words in the same order, then the longest on either
	 * side of it, and so on. Words are compared by dictionary form. A run of small words alone is left out.
	 *
	 * @return array<int,array{0:int,1:int,2:int}> Start in the first, start in the second, length; in order.
	 */
	public static function align( array $a, array $b ): array {
		$la   = array_column( $a, 'l' );
		$lb   = array_column( $b, 'l' );
		$todo = array( array( 0, count( $la ), 0, count( $lb ) ) );
		$runs = array();
		while ( $todo ) {
			[ $a1, $a2, $b1, $b2 ] = array_pop( $todo );
			$best                  = array( 0, 0, 0 );
			$last                  = array();
			for ( $i = $a1; $i < $a2; $i++ ) {
				$now = array();
				for ( $j = $b1; $j < $b2; $j++ ) {
					if ( $la[ $i ] === $lb[ $j ] ) {
						$n         = ( $last[ $j - 1 ] ?? 0 ) + 1;
						$now[ $j ] = $n;
						if ( $n > $best[2] && ( $n > 2 || array_filter( array_slice( $la, $i - $n + 1, $n ), array( self::class, 'counts_alone' ) ) ) ) {
							$best = array( $i - $n + 1, $j - $n + 1, $n );
						}
					}
				}
				$last = $now;
			}
			if ( $best[2] ) {
				$runs[] = $best;
				$todo[] = array( $a1, $best[0], $b1, $best[1] );
				$todo[] = array( $best[0] + $best[2], $a2, $best[1] + $best[2], $b2 );
			}
		}
		sort( $runs );
		return $runs;
	}

	/** The pairs of Gospels of a passage that have Greek to compare. @return string[] */
	public static function pairs( array $p ): array {
		$out = array();
		foreach ( TBE_Gospels::shares( $p ) as $s ) {
			if ( $s['na'] && $s['nb'] ) {
				$out[ $s['a'] . '-' . $s['b'] ] = $s['shared'] / min( $s['na'], $s['nb'] );
			}
		}
		arsort( $out );
		return array_keys( $out );
	}

	/** The pair an address asks for, else the pair with the most words in common. '' when there is none. */
	public static function pair( array $p, array $get ): string {
		$pairs = self::pairs( $p );
		$asked = is_string( $get['g'] ?? null ) ? sanitize_key( $get['g'] ) : '';
		return in_array( $asked, $pairs, true ) ? $asked : ( $pairs[0] ?? '' );
	}

	/** The address of a passage with a choice; a choice that is the usual one is left out. */
	public static function url( string $id, string $translation = 'esv', string $pair = '', string $export = '' ): string {
		$args = array_filter(
			array(
				't'      => 'esv' === $translation ? '' : $translation,
				'g'      => $pair,
				'export' => $export,
			),
			'strlen'
		);
		return $args ? add_query_arg( $args, TBE_Gospels::url( $id ) ) : TBE_Gospels::url( $id );
	}

	/** The credit line of a file, by translation. */
	public static function rights( string $translation ): string {
		$t = TBE_Translations::all()[ $translation ];
		return $t['name'] . ' (' . $t['year'] . ')' . ( $t['free'] ? '. ' . __( 'Public domain.', 'tbe-child' ) : '. ' . trim( wp_strip_all_tags( (string) preg_replace( '#<a\b.*?</a>#s', '', tbe_copyright_html() ) ) ) );
	}

	/** The rows of a file: a header, then one row for each verse of a passage, or each cell of a comparison. */
	public static function rows( array $item, string $translation ): array {
		$rows = array();
		if ( isset( $item['points'] ) ) {
			$rows[] = array( 'point', 'account', 'reference', 'text', 'note' );
			foreach ( $item['points'] as $point ) {
				foreach ( $point['cells'] as $book => $cell ) {
					$rows[] = array( $point['title'], TBE_Gospels::name( (string) $book ), $cell['ref'], $cell['text'], $point['note'] );
				}
			}
			return $rows;
		}
		$rows[] = array( 'gospel', 'reference', 'translation', 'text' );
		foreach ( TBE_Gospels::books_of( $item ) as $book ) {
			foreach ( TBE_Gospels::verses( $item, $book, $translation ) as $part ) {
				foreach ( $part as $v ) {
					$rows[] = array( TBE_Gospels::name( $book ), $v['c'] . ':' . $v['n'], TBE_Translations::all()[ $translation ]['short'], $v['t'] );
				}
			}
		}
		return $rows;
	}

	/** A file to download: 'csv' for a spreadsheet, 'txt' to read. */
	public static function file( array $item, string $translation, string $kind ): string {
		$rows = self::rows( $item, $translation );
		$url  = TBE_Gospels::url( (string) $item['id'] );
		if ( 'csv' === $kind ) {
			$rows[] = array( self::rights( $translation ), $url );
			// The mark at the start tells a spreadsheet that the file is UTF-8.
			return "\xEF\xBB\xBF" . implode( '', array_map( static fn( $row ) => implode( ',', array_map( static fn( $cell ) => '"' . str_replace( '"', '""', (string) $cell ) . '"', $row ) ) . "\r\n", $rows ) );
		}
		$out   = $item['title'] . "\n" . $url . "\n";
		$group = '';
		foreach ( array_slice( $rows, 1 ) as $row ) {
			if ( $row[0] !== $group ) {
				$group = $row[0];
				$out  .= "\n" . mb_strtoupper( $group ) . "\n" . ( isset( $row[4] ) ? $row[4] . "\n" : '' );
			}
			$out .= isset( $row[4] ) ? $row[1] . ' ' . $row[2] . ': ' . $row[3] . "\n" : $row[1] . ' ' . $row[3] . "\n";
		}
		return $out . "\n" . self::rights( $translation ) . "\n";
	}
}

/** Send the file an address asks for, before any page is drawn. */
function tbe_gospels_export(): void {
	$request = tbe_request();
	$kind    = isset( $_GET['export'] ) && is_string( $_GET['export'] ) ? sanitize_key( $_GET['export'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only download.
	$item    = $request && in_array( $request['view'], array( 'gospel', 'narrative' ), true ) ? ( $request['passage'] ?? $request['narrative'] ?? null ) : null;
	if ( ! $item || ! in_array( $kind, array( 'csv', 'txt' ), true ) ) {
		return;
	}
	$translation = isset( $item['points'] ) ? 'esv' : TBE_Gospel_Tools::translation( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- as above.
	header( 'Content-Type: ' . ( 'csv' === $kind ? 'text/csv' : 'text/plain' ) . '; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="' . $item['id'] . ( isset( $item['points'] ) ? '' : '-' . $translation ) . '.' . $kind . '"' );
	header( 'X-Robots-Tag: noindex' );
	header( 'X-Content-Type-Options: nosniff' );
	echo TBE_Gospel_Tools::file( $item, $translation, $kind ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- a text file, sent as an attachment.
	exit;
}
add_action( 'template_redirect', 'tbe_gospels_export', 5 );

/** A row of links to choose one of several. @param array<string,array{0:string,1:string}> $choices Id => name, address. */
function tbe_gospels_choice( string $label, array $choices, string $chosen ): string {
	$out = '';
	foreach ( $choices as $id => [ $name, $url ] ) {
		$out .= '<a rel="nofollow" href="' . esc_url( $url ) . '"' . ( $id === $chosen ? ' aria-current="true"' : '' ) . '>' . esc_html( $name ) . '</a>';
	}
	return '<nav class="tbe-gospels__choice" aria-label="' . esc_attr( $label ) . '"><span class="tbe-muted" aria-hidden="true">' . esc_html( $label ) . '</span><span class="tbe-chips">' . $out . '</span></nav>';
}

/** The links to the files, and the print button. */
function tbe_gospels_files( string $id, string $translation = 'esv' ): string {
	return '<div class="tbe-toolbar tbe-gospels__files" role="group" aria-label="' . esc_attr__( 'Take it with you', 'tbe-child' ) . '">'
		. '<a class="tbe-btn" rel="nofollow" download href="' . esc_url( TBE_Gospel_Tools::url( $id, $translation, '', 'csv' ) ) . '">' . esc_html__( 'Spreadsheet (CSV)', 'tbe-child' ) . '</a>'
		. '<a class="tbe-btn" rel="nofollow" download href="' . esc_url( TBE_Gospel_Tools::url( $id, $translation, '', 'txt' ) ) . '">' . esc_html__( 'Plain text', 'tbe-child' ) . '</a>'
		. tbe_passage_print_button() . '</div>';
}

/** One Greek word with its meaning under it. $run: '' alone in its Gospel, 'same' shared, 'long' in a long run. */
function tbe_gospels_word( array $word, string $run, bool $starts ): string {
	return ( $starts ? '<span class="tbe-vn">' . esc_html( $word['at'] ) . '</span> ' : '' )
		. '<span class="tbe-gospels__w' . ( '' !== $run ? ' is-' . $run : '' ) . '"><span lang="grc">' . esc_html( $word['w'] ) . '</span><span class="tbe-gospels__gloss">' . esc_html( $word['g'] ) . '</span></span> ';
}

/** The Greek of two Gospels in line, verse by verse of the first. */
function tbe_gospels_greek( array $p, string $pair, string $translation ): string {
	if ( '' === $pair ) {
		return '';
	}
	[ $one, $two ] = explode( '-', $pair );
	$a             = TBE_Gospel_Tools::greek( $p, $one );
	$b             = TBE_Gospel_Tools::greek( $p, $two );
	$runs          = TBE_Gospel_Tools::align( $a, $b );
	$choices       = array();
	foreach ( TBE_Gospel_Tools::pairs( $p ) as $each ) {
		[ $x, $y ] = explode( '-', $each );
		/* translators: 1, 2: Gospels */
		$choices[ $each ] = array( sprintf( __( '%1$s and %2$s', 'tbe-child' ), TBE_Gospels::name( $x ), TBE_Gospels::name( $y ) ), TBE_Gospel_Tools::url( (string) $p['id'], $translation, $each ) . '#greek' );
	}
	$out = '<section class="tbe-gospels__greek" aria-labelledby="greek"><h2 class="tbe-ornament" id="greek">' . esc_html__( 'The Greek, in line', 'tbe-child' ) . '</h2>'
		. ( count( $choices ) > 1 ? tbe_gospels_choice( __( 'Compare', 'tbe-child' ), $choices, $pair ) : '' );
	if ( ! $runs ) {
		return $out . '<p>' . esc_html__( 'These two share no run of Greek words here beyond the smallest ones.', 'tbe-child' ) . '</p></section>';
	}

	$inside = 0;
	$long   = array();
	$mark_a = array();
	$mark_b = array();
	$to_b   = array();
	foreach ( $runs as [ $i, $j, $n ] ) {
		$inside += $n;
		$is_long = $n >= TBE_Gospel_Tools::RUN;
		if ( $is_long ) {
			$long[] = array( $i, $j, $n );
		}
		for ( $k = 0; $k < $n; $k++ ) {
			$mark_a[ $i + $k ] = $is_long ? 'long' : 'same';
			$mark_b[ $j + $k ] = $is_long ? 'long' : 'same';
			$to_b[ $i + $k ]   = $j + $k;
		}
	}
	$out .= '<p>' . esc_html(
		sprintf(
			/* translators: 1: words in line, 2: Gospel, 3: its words here, 4: Gospel, 5: its words here, 6: words in the longest run */
			__( 'In the same order: %1$d of the %3$d words in %2$s and the %5$d in %4$s. The longest run without a break has %6$d words.', 'tbe-child' ),
			$inside,
			TBE_Gospels::name( $one ),
			count( $a ),
			TBE_Gospels::name( $two ),
			count( $b ),
			max( array_column( $runs, 2 ) )
		)
	) . '</p>';
	if ( $long ) {
		usort( $long, static fn( $x, $y ) => $y[2] <=> $x[2] );
		$out .= '<h3>' . esc_html__( 'The longest runs', 'tbe-child' ) . '</h3><ol class="tbe-gospels__runs">';
		foreach ( array_slice( $long, 0, 5 ) as [ $i, $j, $n ] ) {
			$words = array_slice( $a, $i, $n );
			$out  .= '<li><span lang="grc">' . esc_html( implode( ' ', array_column( $words, 'w' ) ) ) . '</span> <span class="tbe-muted">' . esc_html(
				/* translators: 1: number of words, 2: Gospel and verse, 3: Gospel and verse */
				sprintf( __( '%1$d words, %2$s and %3$s', 'tbe-child' ), $n, TBE_Gospels::name( $one ) . ' ' . $a[ $i ]['at'], TBE_Gospels::name( $two ) . ' ' . $b[ $j ]['at'] )
			) . '</span></li>';
		}
		$out .= '</ol>';
	}

	// A row for each verse of the first; the second is cut where the next verse finds its first match.
	$rows = array();
	foreach ( $a as $i => $word ) {
		$rows[ $word['at'] ][] = $i;
	}
	$cuts = array( 0 );
	foreach ( array_slice( array_values( $rows ), 1 ) as $row ) {
		$first  = array_filter( array_map( static fn( $i ) => $to_b[ $i ] ?? null, $row ), 'is_int' );
		$cuts[] = $first ? min( $first ) : null;
	}
	$end = count( $b );
	$to  = array();
	for ( $r = count( $cuts ) - 1; $r >= 0; $r-- ) {
		$to[ $r ]   = $end;
		$cuts[ $r ] = $cuts[ $r ] ?? $end;
		$end        = $cuts[ $r ];
	}
	$body = '';
	foreach ( array_values( $rows ) as $r => $row ) {
		$left  = '';
		$right = '';
		foreach ( $row as $n => $i ) {
			$left .= tbe_gospels_word( $a[ $i ], $mark_a[ $i ] ?? '', 0 === $n );
		}
		for ( $j = $cuts[ $r ]; $j < $to[ $r ]; $j++ ) {
			$right .= tbe_gospels_word( $b[ $j ], $mark_b[ $j ] ?? '', $j === $cuts[ $r ] || $b[ $j ]['at'] !== $b[ $j - 1 ]['at'] );
		}
		$body .= '<tr><td>' . $left . '</td><td>' . ( '' !== $right ? $right : '<span class="tbe-muted">' . esc_html__( 'Nothing in line', 'tbe-child' ) . '</span>' ) . '</td></tr>';
	}
	return $out . '<details class="tbe-gospels__lines"' . ( count( $a ) + count( $b ) < 260 ? ' open' : '' ) . '><summary>' . esc_html__( 'Word by word', 'tbe-child' ) . '</summary>'
		. '<p class="tbe-gospels__key"><span class="tbe-gospels__w is-long">' . esc_html__( 'In a run of four words or more', 'tbe-child' ) . '</span> <span class="tbe-gospels__w is-same">' . esc_html__( 'In a shorter run', 'tbe-child' ) . '</span> <span class="tbe-gospels__w">' . esc_html__( 'Not in line', 'tbe-child' ) . '</span></p>'
		. '<div class="tbe-tablewrap" role="region" tabindex="0" aria-label="' . esc_attr__( 'Word by word', 'tbe-child' ) . '"><table class="tbe-table tbe-gospels__inline"><thead><tr><th scope="col">' . esc_html( TBE_Gospels::name( $one ) ) . '</th><th scope="col">' . esc_html( TBE_Gospels::name( $two ) ) . '</th></tr></thead><tbody>' . $body . '</tbody></table></div></details>'
		. '<p class="tbe-muted">' . esc_html__( 'Words are matched by dictionary form, the longest run first. A long run in the same order is stronger evidence of a link between two texts than a count of shared words. It does not say who used whom, or whether both used a third text.', 'tbe-child' ) . '</p></section>';
}

/** The comparisons of whole narratives, as cards for the index. */
function tbe_gospels_narratives(): string {
	$out = '';
	foreach ( TBE_Gospel_Tools::narratives() as $id => $n ) {
		$out .= '<li class="tbe-gospels__card"><a href="' . esc_url( TBE_Gospels::url( (string) $id ) ) . '">' . esc_html( (string) $n['title'] ) . '</a><p>' . esc_html( (string) $n['summary'] ) . '</p></li>';
	}
	return '' === $out ? '' : '<h2 class="tbe-ornament" id="narratives">' . esc_html__( 'Point by point', 'tbe-child' ) . '</h2><ul class="tbe-gospels__cards">' . $out . '</ul>';
}

/** /parallels/crucifixion/ and /parallels/resurrection/. */
function tbe_view_narrative( array $n ): string {
	$kinds = TBE_Gospel_Tools::kinds();
	$count = array_count_values( array_column( $n['points'], 'kind' ) );
	$rows  = '';
	foreach ( $n['points'] as $point ) {
		$see   = '' !== $point['see'] ? TBE_Difficulties::get( (string) $point['see'] ) : null;
		$cells = '';
		foreach ( $n['books'] as $book ) {
			$cell   = $point['cells'][ $book ] ?? null;
			$cells .= '<td data-label="' . esc_attr( TBE_Gospels::name( $book ) ) . '"' . ( $cell ? '' : ' class="is-empty"' ) . '>';
			if ( $cell ) {
				$at     = TBE_Bible::parse_reference( TBE_Gospels::name( $book ) . ' ' . $cell['ref'] );
				$cells .= '<a class="tbe-gospels__at" href="' . esc_url( TBE_Bible::url( $book, $at['chapter'], $at['vstart'] ) ) . '"><span class="screen-reader-text">' . esc_html( TBE_Gospels::name( $book ) ) . ' </span>' . esc_html( str_replace( '-', '–', (string) $cell['ref'] ) ) . '</a> ' . esc_html( (string) $cell['text'] );
			} else {
				$cells .= '<span aria-hidden="true">–</span><span class="screen-reader-text">' . esc_html__( 'Not mentioned', 'tbe-child' ) . '</span>';
			}
			$cells .= '</td>';
		}
		$rows .= '<tbody id="' . esc_attr( (string) $point['id'] ) . '"><tr class="tbe-gospels__point"><th scope="rowgroup" colspan="' . count( $n['books'] ) . '"><span class="tbe-gospels__name">' . esc_html( (string) $point['title'] ) . '</span> <span class="tbe-gospels__kind is-' . esc_attr( (string) $point['kind'] ) . '">' . esc_html( $kinds[ $point['kind'] ] ) . '</span></th></tr><tr>' . $cells . '</tr>'
			. '<tr class="tbe-gospels__remark"><td colspan="' . count( $n['books'] ) . '">' . esc_html( (string) $point['note'] ) . ( $see ? ' <a href="' . esc_url( TBE_Difficulties::url( (string) $see['id'] ) ) . '">' . esc_html( (string) $see['title'] ) . '</a>' : '' ) . '</td></tr></tbody>';
	}
	$head = '';
	foreach ( $n['books'] as $book ) {
		$head .= '<th scope="col">' . esc_html( TBE_Gospels::name( $book ) ) . '</th>';
	}
	$parts = '';
	foreach ( TBE_Gospels::passages() as $id => $p ) {
		if ( (int) $n['section'] === (int) $p['section'] && count( TBE_Gospels::books_of( $p ) ) > 1 ) {
			$parts .= '<li><a href="' . esc_url( TBE_Gospels::url( (string) $id ) ) . '">' . esc_html( (string) $p['title'] ) . '</a></li>';
		}
	}
	$body = '<h2 class="tbe-ornament" id="points">' . esc_html__( 'Point by point', 'tbe-child' ) . '</h2><p>' . esc_html(
		sprintf(
			/* translators: 1: number of points, 2: points where the accounts differ, 3: points in one writer only */
			__( '%1$d points. The accounts differ in %2$d, and %3$d are in one writer only.', 'tbe-child' ),
			count( $n['points'] ),
			$count['differ'] ?? 0,
			$count['one'] ?? 0
		)
	) . '</p><div class="tbe-tablewrap tbe-gospels__wide" role="region" tabindex="0" aria-label="' . esc_attr__( 'Point by point', 'tbe-child' ) . '"><table class="tbe-table tbe-gospels__points"><thead><tr>' . $head . '</tr></thead>' . $rows . '</table></div>'
		. '<h2 class="tbe-ornament" id="harmonies">' . esc_html__( 'Proposed harmonies', 'tbe-child' ) . '</h2>' . tbe_difficulty_answers( $n['harmonies'] )
		. '<h2 class="tbe-ornament" id="critics">' . esc_html__( 'Critical responses', 'tbe-child' ) . '</h2>' . tbe_difficulty_answers( $n['critics'] )
		. '<h2 class="tbe-ornament" id="assessment">' . esc_html__( 'Our assessment', 'tbe-child' ) . '</h2><div class="tbe-hub__assessment">' . tbe_hub_text( (string) $n['assessment']['text'] ) . '<p>' . tbe_evidence_weight( (array) $n['assessment'] ) . '</p></div>'
		. '<h2 class="tbe-ornament" id="passages">' . esc_html__( 'The full texts, side by side', 'tbe-child' ) . '</h2><ul class="tbe-hub__list tbe-gospels__passages">' . $parts . '</ul>'
		. '<h2 class="tbe-ornament" id="sources">' . esc_html__( 'Sources', 'tbe-child' ) . '</h2>' . tbe_hub_sources( (array) $n['sources'] );
	$pages = array();
	foreach ( TBE_Gospel_Tools::narratives() as $id => $each ) {
		$pages[ (string) $id ] = array( TBE_Gospels::url( (string) $id ), (string) $each['title'] );
	}
	return '<div class="tbe-reader tbe-hub tbe-hub--study tbe-gospels tbe-gospels--narrative"><p class="tbe-eyebrow tbe-center"><a href="' . esc_url( TBE_Gospels::url() ) . '">' . esc_html__( 'Gospel parallels', 'tbe-child' ) . '</a></p>'
		. '<h1 class="tbe-title">' . esc_html( (string) $n['title'] ) . '</h1>' . tbe_hub_paras( (array) $n['intro'] ) . tbe_gospels_files( (string) $n['id'] )
		. tbe_hub_contents( $body ) . $body . tbe_hub_pager( $pages, (string) $n['id'], __( 'Comparisons', 'tbe-child' ) )
		. tbe_hub_citation( (string) $n['title'], TBE_Gospels::url( (string) $n['id'] ), (string) $n['updated'] ) . '</div>';
}

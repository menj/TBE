<?php
/**
 * A passage: a run of verses in one book, which may cross chapters (0.10.67). Its address is
 * /bible/{book}/{chapter}/{verse}/, /bible/{book}/{chapter}/{verse}-{verse}/ or, across chapters,
 * /bible/{book}/{chapter}/{verse}-{chapter}.{verse}/: /bible/mark/1/40-2.12/ is Mark 1:40 to 2:12.
 *
 * A passage is array{book:string,c1:int,v1:int,c2:int,v2:int}.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

final class TBE_Passage {

	/** The most verses one passage may have; a longer one ends there. Psalm 119, the longest chapter, has 176. */
	const LIMIT = 200;

	/** The number of the last verse of a chapter, 0 when there is no such chapter. */
	public static function last( string $slug, int $chapter ): int {
		static $last = array();
		$key         = $slug . ':' . $chapter;
		if ( ! isset( $last[ $key ] ) ) {
			$verses       = TBE_Bible::chapter( $slug, $chapter );
			$last[ $key ] = $verses ? (int) max( array_column( $verses, 'n' ) ) : 0;
		}
		return $last[ $key ];
	}

	/** A passage held to the verses the book has and to LIMIT, or null when it starts at no verse or ends before it. */
	public static function make( string $slug, int $c1, int $v1, int $c2, int $v2 ): ?array {
		$book = TBE_Bible::book( $slug );
		if ( ! $book || $c1 < 1 || $v1 < 1 || $c2 > $book['chapters'] || $c2 < $c1 || ( $c2 === $c1 && $v2 < $v1 ) || $v2 < 1 || $v1 > self::last( $slug, $c1 ) ) {
			return null;
		}
		$v2   = min( $v2, self::last( $slug, $c2 ) );
		$room = self::LIMIT + $v1 - 1;
		for ( $c = $c1; $c <= $c2; $c++ ) {
			$end = $c === $c2 ? $v2 : self::last( $slug, $c );
			if ( $room <= $end ) {
				$c2 = $c;
				$v2 = $room;
				break;
			}
			$room -= $end;
		}
		return array(
			'book' => $slug,
			'c1'   => $c1,
			'v1'   => $v1,
			'c2'   => $c2,
			'v2'   => $v2,
		);
	}

	/** The verse part of an address: "16", "16-18" or "40-2.12". */
	public static function from_address( string $slug, int $chapter, string $range ): ?array {
		if ( ! preg_match( '/^(\d{1,3})(?:-(?:(\d{1,3})\.)?(\d{1,3}))?$/', $range, $m ) ) {
			return null;
		}
		$c2 = isset( $m[2] ) && '' !== $m[2] ? (int) $m[2] : $chapter;
		return self::make( $slug, $chapter, (int) $m[1], $c2, isset( $m[3] ) ? (int) $m[3] : (int) $m[1] );
	}

	/** What a reader types: "John 3:16", "1 Cor 13", "Mark 1:40-2:12", "Isaiah 2-3", "Jude 5-9". */
	public static function parse( string $input ): ?array {
		$input = trim( str_replace( array( '–', '—' ), '-', $input ) );
		if ( preg_match( '/^(.+?)\s*(\d+)\s*[:.]\s*(\d+)\s*-\s*(\d+)\s*[:.]\s*(\d+)$/', $input, $m ) ) {
			$p = TBE_Bible::parse_reference( $m[1] . ' ' . $m[2] . ':' . $m[3] );
			return $p ? self::make( $p['book'], $p['chapter'], $p['vstart'], (int) $m[4], (int) $m[5] ) : null;
		}
		if ( preg_match( '/^(.*[a-z]\.?)\s*(\d+)\s*-\s*(\d+)$/i', $input, $m ) ) {
			$p = TBE_Bible::parse_reference( $m[1] );
			if ( ! $p ) {
				return null;
			}
			if ( 1 === (int) TBE_Bible::book( $p['book'] )['chapters'] ) {
				return self::make( $p['book'], 1, (int) $m[2], 1, (int) $m[3] );
			}
			return self::make( $p['book'], (int) $m[2], 1, (int) $m[3], self::last( $p['book'], (int) $m[3] ) );
		}
		$p = TBE_Bible::parse_reference( $input );
		if ( ! $p ) {
			return null;
		}
		$whole = 0 === $p['vstart'];
		return self::make( $p['book'], $p['chapter'], $whole ? 1 : $p['vstart'], $p['chapter'], $whole ? self::last( $p['book'], $p['chapter'] ) : $p['vend'] );
	}

	public static function range( array $p ): string {
		if ( $p['c1'] !== $p['c2'] ) {
			return $p['v1'] . '-' . $p['c2'] . '.' . $p['v2'];
		}
		return $p['v1'] . ( $p['v2'] > $p['v1'] ? '-' . $p['v2'] : '' );
	}

	public static function url( array $p ): string {
		return TBE_Bible::url( $p['book'], $p['c1'] ) . self::range( $p ) . '/';
	}

	/** "John 3:16", "John 3:16–18", "Mark 1:40–2:12". */
	public static function label( array $p ): string {
		if ( $p['c1'] !== $p['c2'] ) {
			return TBE_Bible::label( $p['book'], $p['c1'], $p['v1'] ) . '–' . $p['c2'] . ':' . $p['v2'];
		}
		return TBE_Bible::label( $p['book'], $p['c1'], $p['v1'], $p['v2'] );
	}

	/** The first and last verse the passage has in one of its chapters. @return array{0:int,1:int} */
	public static function span( array $p, int $chapter ): array {
		return array( $chapter === $p['c1'] ? $p['v1'] : 1, $chapter === $p['c2'] ? $p['v2'] : self::last( $p['book'], $chapter ) );
	}

	/** The verses of the passage in the numbering of the ESV, with the numbers it leaves out, such as Acts 8:37. */
	public static function size( array $p ): int {
		$n = 0;
		for ( $c = $p['c1']; $c <= $p['c2']; $c++ ) {
			[ $from, $to ] = self::span( $p, $c );
			$n            += $to - $from + 1;
		}
		return $n;
	}

	/**
	 * The passage in one translation. @return array<string,string> Text by "chapter:verse"; a verse the translation
	 * leaves out is missing.
	 */
	public static function text( array $p, string $translation ): array {
		$out = array();
		for ( $c = $p['c1']; $c <= $p['c2']; $c++ ) {
			$verses        = TBE_Translations::chapter( $translation, $p['book'], $c );
			[ $from, $to ] = self::span( $p, $c );
			for ( $v = $from; $v <= $to; $v++ ) {
				if ( isset( $verses[ $v ] ) && '' !== $verses[ $v ] ) {
					$out[ $c . ':' . $v ] = $verses[ $v ];
				}
			}
		}
		return $out;
	}

	/** Whether two passages share a verse. */
	public static function overlap( array $a, array $b ): bool {
		return $a['book'] === $b['book']
			&& array( $a['c1'], $a['v1'] ) <= array( $b['c2'], $b['v2'] )
			&& array( $b['c1'], $b['v1'] ) <= array( $a['c2'], $a['v2'] );
	}

	/** Whether any of a list of references shares a verse with the passage. @param string[] $refs */
	public static function touches( array $p, array $refs ): bool {
		foreach ( $refs as $ref ) {
			$other = TBE_Bible::parse_reference( (string) $ref );
			if ( ! $other || $other['book'] !== $p['book'] ) {
				continue; // most references: answered without reading a chapter.
			}
			$other = self::parse( (string) $ref );
			if ( $other && self::overlap( $p, $other ) ) {
				return true;
			}
		}
		return false;
	}

	/** The passage of one verse before or after a passage, crossing chapters, or null at the ends of the book. */
	public static function step( array $p, int $by ): ?array {
		$c    = $by < 0 ? $p['c1'] : $p['c2'];
		$v    = ( $by < 0 ? $p['v1'] : $p['v2'] ) + $by;
		$last = (int) TBE_Bible::book( $p['book'] )['chapters'];
		if ( $v < 1 ) {
			--$c;
			$v = $c < 1 ? 0 : self::last( $p['book'], $c );
		} elseif ( $v > self::last( $p['book'], $c ) ) {
			++$c;
			$v = 1;
		}
		return $c < 1 || $c > $last ? null : self::make( $p['book'], $c, $v, $c, $v );
	}
}

/**
 * One passage, verse by verse, in several translations. Each verse is a row whose cells wrap to the width there is;
 * a verse a translation leaves out says so.
 *
 * @param string[] $translations
 */
function tbe_passage_rows( array $p, array $translations ): string {
	$texts = array();
	$keys  = array();
	foreach ( $translations as $id ) {
		$texts[ $id ] = TBE_Passage::text( $p, $id );
		$keys        += $texts[ $id ];
	}
	uksort( $keys, 'strnatcmp' );
	$many = TBE_Passage::size( $p ) > 1;
	$out  = '<div class="tbe-passage__rows tbe-passage__rows--' . count( $translations ) . '">';
	foreach ( array_keys( $keys ) as $key ) {
		[ $c, $v ] = array_map( 'intval', explode( ':', (string) $key ) );
		$out      .= '<div class="tbe-passage__row" id="v' . $c . '-' . $v . '">';
		if ( $many ) {
			$one  = TBE_Passage::make( $p['book'], $c, $v, $c, $v );
			$out .= '<h3 class="tbe-passage__n"><a rel="nofollow" href="' . esc_url( $one ? TBE_Passage::url( $one ) : TBE_Bible::url( $p['book'], $c, $v ) ) . '"><span class="screen-reader-text">' . esc_html( TBE_Bible::book( $p['book'] )['name'] ) . ' </span>' . $c . ':' . $v . '</a></h3>';
		}
		foreach ( $translations as $id ) {
			$t    = TBE_Translations::all()[ $id ];
			$out .= '<div class="tbe-passage__cell"><p class="tbe-passage__t"><abbr title="' . esc_attr( $t['name'] ) . '">' . esc_html( $t['short'] ) . '</abbr></p>';
			$out .= isset( $texts[ $id ][ $key ] )
				? '<p class="tbe-scripture" lang="en">' . esc_html( $texts[ $id ][ $key ] ) . '</p>'
				: '<p class="tbe-muted">' . esc_html__( 'This translation has no such verse.', 'tbe-child' ) . '</p>';
			$out .= '</div>';
		}
		$out .= '</div>';
	}
	return $out . '</div>';
}

/** The passage in one translation as running text with verse numbers. '' when the translation does not have it. */
function tbe_passage_flow( array $p, string $translation ): string {
	$out     = '';
	$chapter = 0;
	$single  = 1 === TBE_Passage::size( $p );
	foreach ( TBE_Passage::text( $p, $translation ) as $key => $text ) {
		[ $c, $v ] = array_map( 'intval', explode( ':', $key ) );
		$number    = $c !== $chapter && $p['c1'] !== $p['c2'] ? $c . ':' . $v : (string) $v;
		$chapter   = $c;
		$out      .= '<span class="tbe-passage__verse">' . ( $single ? '' : '<sup>' . $number . '</sup> ' ) . esc_html( $text ) . '</span> ';
	}
	return '' === $out ? '' : '<p class="tbe-scripture" lang="en">' . trim( $out ) . '</p>';
}

/** Send every other spelling of a passage's address, and the form's t[], to the one address it has. */
add_action(
	'template_redirect',
	static function () {
		$request = tbe_request();
		if ( ! $request || ! in_array( $request['view'], array( 'passage', 'compare' ), true ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- a read-only choice of what to show.
		$list = isset( $_GET['t'] ) && is_array( $_GET['t'] );
		$same = 'compare' === $request['view'] || TBE_Passage::range( $request['passage'] ) === (string) get_query_var( 'tbe_ms' );
		if ( ! $list && $same ) {
			return;
		}
		$chosen = TBE_Translations::asked( $_GET, array() );
		if ( 'compare' === $request['view'] ) {
			$url = tbe_compare_url( tbe_filter_value( $_GET, 'p' ), $chosen );
		} else {
			$url = TBE_Passage::url( $request['passage'] ) . ( $chosen ? '?t=' . implode( ',', $chosen ) : '' );
		}
		// phpcs:enable
		wp_safe_redirect( $url, $same ? 302 : 301 );
		exit;
	},
	6
);

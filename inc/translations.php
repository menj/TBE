<?php
/**
 * The English translations a passage can be read in (0.10.67): the ESV, translations in the public domain (data/en/,
 * built by tools/build_english.py; nine since 0.10.83) and, for the books it covers here, the Jewish translation of 1917.
 * 'free' marks a text in the public domain, the only kind offered on verse cards (inc/passage-page.php).
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

final class TBE_Translations {

	/** The translations a passage opens in when none is asked for; the others are one tick away (0.10.83). */
	public const SHOWN = array( 'esv', 'kjv', 'asv', 'web', 'jps' );

	/** @return array<string,array{short:string,name:string,year:string,free:bool}> */
	public static function all(): array {
		return array(
			'esv' => array(
				'short' => 'ESV',
				'name'  => 'English Standard Version',
				'year'  => '2001',
				'free'  => false,
			),
			'kjv' => array(
				'short' => 'KJV',
				'name'  => 'King James Version',
				'year'  => '1769',
				'free'  => true,
			),
			'asv' => array(
				'short' => 'ASV',
				'name'  => 'American Standard Version',
				'year'  => '1901',
				'free'  => true,
			),
			'web' => array(
				'short' => 'WEB',
				'name'  => 'World English Bible Updated',
				'year'  => '2020',
				'free'  => true,
			),
			'bsb' => array(
				'short' => 'BSB',
				'name'  => 'Berean Standard Bible',
				'year'  => '2023',
				'free'  => true,
			),
			'rv'  => array(
				'short' => 'RV',
				'name'  => 'Revised Version',
				'year'  => '1885',
				'free'  => true,
			),
			'ylt' => array(
				'short' => 'YLT',
				'name'  => 'Young’s Literal Translation',
				'year'  => '1898',
				'free'  => true,
			),
			'dby' => array(
				'short' => 'Darby',
				'name'  => 'Darby Translation',
				'year'  => '1890',
				'free'  => true,
			),
			'wbt' => array(
				'short' => 'Webster',
				'name'  => 'Webster Bible',
				'year'  => '1833',
				'free'  => true,
			),
			'bbe' => array(
				'short' => 'BBE',
				'name'  => 'Bible in Basic English',
				'year'  => '1949',
				'free'  => true,
			),
			'jps' => array(
				'short' => 'JPS',
				'name'  => 'The Holy Scriptures (Jewish Publication Society)',
				'year'  => '1917',
				'free'  => true,
			),
		);
	}

	/**
	 * One chapter, keyed by the ESV's verse numbers. Empty when the translation has no such chapter.
	 *
	 * @return array<int,string>
	 */
	public static function chapter( string $id, string $slug, int $chapter ): array {
		static $books = array();
		$out          = array();
		if ( 'esv' === $id ) {
			foreach ( TBE_Bible::chapter( $slug, $chapter ) ?: array() as $verse ) {
				$out[ (int) $verse['n'] ] = (string) $verse['t'];
			}
		} elseif ( 'jps' === $id ) {
			$out = TBE_Bible::jps( $slug, $chapter );
		} elseif ( isset( self::all()[ $id ] ) && TBE_Bible::book( $slug ) ) {
			$key = $id . '/' . $slug;
			if ( ! isset( $books[ $key ] ) ) {
				$file          = TBE_DIR . '/data/en/' . $key . '.json';
				$data          = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
				$books[ $key ] = is_array( $data ) ? (array) ( $data['chapters'] ?? array() ) : array();
			}
			$out = (array) ( $books[ $key ][ $chapter - 1 ] ?? array() );
		}
		return array_map( static fn( $t ) => trim( (string) preg_replace( '/\s+/u', ' ', (string) $t ) ), $out );
	}

	/** The translations that have a book here. @return string[] */
	public static function having( string $slug ): array {
		return array_values( array_filter( array_keys( self::all() ), static fn( $id ) => array() !== self::chapter( $id, $slug, 1 ) ) );
	}

	/** The translations to show when none is asked for: those of SHOWN that have a book here. @return string[] */
	public static function shown( string $slug ): array {
		return array_values( array_intersect( self::having( $slug ), self::SHOWN ) );
	}

	/**
	 * The translations an address asks for: ?t=kjv,web, or t[] from the form. In the order of all(), without
	 * unknown ones; $fallback when none is left.
	 *
	 * @param string[] $fallback
	 * @return string[]
	 */
	public static function asked( array $get, array $fallback ): array {
		$raw = isset( $get['t'] ) ? wp_unslash( $get['t'] ) : '';
		$raw = is_array( $raw ) ? array_filter( $raw, 'is_string' ) : explode( ',', is_string( $raw ) ? $raw : '' );
		$out = array_values( array_intersect( array_keys( self::all() ), array_map( 'sanitize_key', $raw ) ) );
		return $out ? $out : $fallback;
	}

	/** Checkboxes to choose translations with. @param string[] $offered @param string[] $chosen */
	public static function choices( array $offered, array $chosen ): string {
		$out = '<fieldset class="tbe-passage__choices"><legend>' . esc_html__( 'Translations', 'tbe-child' ) . '</legend>';
		foreach ( $offered as $id ) {
			$t    = self::all()[ $id ];
			$out .= '<label><input type="checkbox" name="t[]" value="' . esc_attr( $id ) . '"' . ( in_array( $id, $chosen, true ) ? ' checked' : '' ) . '> <span>' . esc_html( $t['short'] ) . ' <span class="tbe-muted">' . esc_html( $t['year'] ) . '</span></span></label>';
		}
		return $out . '</fieldset>';
	}
}

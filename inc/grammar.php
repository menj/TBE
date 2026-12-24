<?php
/**
 * The grammar codes of the interlinear, read as features to filter by (0.10.68). For a Hebrew word the features are
 * those of the word itself, not of what is joined to it: in "and in his house" they are those of "house".
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

final class TBE_Grammar {

	/** The segment of a Hebrew code that stands for the word itself: "HC/Td/Ncmpa/Sp3ms" gives "Ncmpa". */
	public static function main( string $code ): string {
		$parts = array_values( array_filter( explode( '/', (string) preg_replace( '/^[HA]/', '', $code ) ), 'strlen' ) );
		while ( count( $parts ) > 1 && ( 'S' === end( $parts )[0] || in_array( end( $parts ), array( 'Ta', 'Td' ), true ) ) ) {
			array_pop( $parts );
		}
		return $parts ? (string) end( $parts ) : '';
	}

	/** The kind of word, as one letter: see kinds(). tools/build_concordance.py has the same rule. */
	public static function kind( string $code, bool $hebrew ): string {
		if ( $hebrew ) {
			$s = self::main( $code );
			if ( str_starts_with( $s, 'N' ) ) {
				return in_array( substr( $s, 1, 1 ), array( 'p', 'g' ), true ) ? 'p' : 'n';
			}
			if ( 'd' === $s || str_starts_with( $s, 'Td' ) ) {
				return 't';
			}
			return array(
				'V' => 'v',
				'A' => 'a',
				'P' => 'r',
				'R' => 'e',
				'r' => 'e',
				'C' => 'c',
				'c' => 'c',
				'D' => 'd',
			)[ substr( $s, 0, 1 ) ] ?? 'o';
		}
		$parts = explode( '-', $code );
		if ( 'N' === $parts[0] ) {
			return ( in_array( end( $parts ), array( 'P', 'L' ), true ) && count( $parts ) > 2 ) || array( 'PRI' ) === array_slice( $parts, 1, 1 ) ? 'p' : 'n';
		}
		if ( in_array( $parts[0], array( 'P', 'R', 'C', 'D', 'K', 'I', 'X', 'Q', 'F' ), true ) ) {
			return 'r';
		}
		return array(
			'V'    => 'v',
			'A'    => 'a',
			'S'    => 'a',
			'T'    => 't',
			'PREP' => 'e',
			'CONJ' => 'c',
			'COND' => 'c',
			'ADV'  => 'd',
		)[ $parts[0] ] ?? 'o';
	}

	/** @return array<string,string> Label by letter. */
	public static function kinds(): array {
		return array(
			'n' => __( 'Noun', 'tbe-child' ),
			'p' => __( 'Name', 'tbe-child' ),
			'v' => __( 'Verb', 'tbe-child' ),
			'a' => __( 'Adjective or number', 'tbe-child' ),
			'r' => __( 'Pronoun', 'tbe-child' ),
			't' => __( 'Article', 'tbe-child' ),
			'e' => __( 'Preposition', 'tbe-child' ),
			'c' => __( 'Conjunction', 'tbe-child' ),
			'd' => __( 'Adverb', 'tbe-child' ),
			'o' => __( 'Other', 'tbe-child' ),
		);
	}

	/**
	 * What a grammar can be filtered by, for each language: the label and the choices of each field.
	 *
	 * @return array<string,array{0:string,1:array<string,string>}>
	 */
	public static function fields( bool $hebrew ): array {
		$person = array(
			__( 'Person', 'tbe-child' ),
			array(
				'1' => __( 'First', 'tbe-child' ),
				'2' => __( 'Second', 'tbe-child' ),
				'3' => __( 'Third', 'tbe-child' ),
			),
		);
		if ( $hebrew ) {
			return array(
				'pos'    => array( __( 'Kind of word', 'tbe-child' ), self::kinds() ),
				'stem'   => array(
					__( 'Stem (Hebrew)', 'tbe-child' ),
					array(
						'q' => 'Qal',
						'N' => 'Niphal',
						'p' => 'Piel',
						'P' => 'Pual',
						'h' => 'Hiphil',
						'H' => 'Hophal',
						't' => 'Hithpael',
						'x' => __( 'Any other', 'tbe-child' ),
					),
				),
				'form'   => array(
					__( 'Verb form', 'tbe-child' ),
					array(
						'p' => __( 'Perfect', 'tbe-child' ),
						'q' => __( 'Sequential perfect', 'tbe-child' ),
						'i' => __( 'Imperfect', 'tbe-child' ),
						'w' => __( 'Sequential imperfect', 'tbe-child' ),
						'h' => __( 'Cohortative', 'tbe-child' ),
						'j' => __( 'Jussive', 'tbe-child' ),
						'v' => __( 'Imperative', 'tbe-child' ),
						'r' => __( 'Active participle', 'tbe-child' ),
						's' => __( 'Passive participle', 'tbe-child' ),
						'a' => __( 'Infinitive absolute', 'tbe-child' ),
						'c' => __( 'Infinitive construct', 'tbe-child' ),
					),
				),
				'person' => $person,
				'gender' => array(
					__( 'Gender', 'tbe-child' ),
					array(
						'm' => __( 'Masculine', 'tbe-child' ),
						'f' => __( 'Feminine', 'tbe-child' ),
					),
				),
				'number' => array(
					__( 'Number', 'tbe-child' ),
					array(
						's' => __( 'Singular', 'tbe-child' ),
						'p' => __( 'Plural', 'tbe-child' ),
						'd' => __( 'Dual', 'tbe-child' ),
					),
				),
				'state'  => array(
					__( 'State', 'tbe-child' ),
					array(
						'a' => __( 'Absolute', 'tbe-child' ),
						'c' => __( 'Construct', 'tbe-child' ),
						'd' => __( 'Determined (Aramaic)', 'tbe-child' ),
					),
				),
			);
		}
		return array(
			'pos'    => array( __( 'Kind of word', 'tbe-child' ), self::kinds() ),
			'tense'  => array(
				__( 'Tense', 'tbe-child' ),
				array(
					'P' => __( 'Present', 'tbe-child' ),
					'I' => __( 'Imperfect', 'tbe-child' ),
					'F' => __( 'Future', 'tbe-child' ),
					'A' => __( 'Aorist', 'tbe-child' ),
					'R' => __( 'Perfect', 'tbe-child' ),
					'L' => __( 'Pluperfect', 'tbe-child' ),
				),
			),
			'voice'  => array(
				__( 'Voice', 'tbe-child' ),
				array(
					'A' => __( 'Active', 'tbe-child' ),
					'M' => __( 'Middle', 'tbe-child' ),
					'P' => __( 'Passive', 'tbe-child' ),
					'E' => __( 'Middle or passive', 'tbe-child' ),
				),
			),
			'mood'   => array(
				__( 'Mood', 'tbe-child' ),
				array(
					'I' => __( 'Indicative', 'tbe-child' ),
					'S' => __( 'Subjunctive', 'tbe-child' ),
					'O' => __( 'Optative', 'tbe-child' ),
					'M' => __( 'Imperative', 'tbe-child' ),
					'N' => __( 'Infinitive', 'tbe-child' ),
					'P' => __( 'Participle', 'tbe-child' ),
				),
			),
			'person' => $person,
			'case'   => array(
				__( 'Case', 'tbe-child' ),
				array(
					'N' => __( 'Nominative', 'tbe-child' ),
					'G' => __( 'Genitive', 'tbe-child' ),
					'D' => __( 'Dative', 'tbe-child' ),
					'A' => __( 'Accusative', 'tbe-child' ),
					'V' => __( 'Vocative', 'tbe-child' ),
				),
			),
			'gender' => array(
				__( 'Gender', 'tbe-child' ),
				array(
					'M' => __( 'Masculine', 'tbe-child' ),
					'F' => __( 'Feminine', 'tbe-child' ),
					'N' => __( 'Neuter', 'tbe-child' ),
				),
			),
			'number' => array(
				__( 'Number', 'tbe-child' ),
				array(
					'S' => __( 'Singular', 'tbe-child' ),
					'P' => __( 'Plural', 'tbe-child' ),
				),
			),
		);
	}

	/** The features of one code, under the names fields() uses. @return array<string,string> */
	public static function features( string $code, bool $hebrew ): array {
		$out = array( 'pos' => self::kind( $code, $hebrew ) );
		if ( $hebrew ) {
			$s = self::main( $code );
			if ( str_starts_with( $s, 'V' ) ) {
				$stem = substr( $s, 1, 1 );
				if ( 'A' !== substr( $code, 0, 1 ) ) {
					$out['stem'] = str_contains( 'qNpPhHt', $stem ) ? $stem : 'x';
				}
				$out['form'] = substr( $s, 2, 1 );
				$rest        = substr( $s, 3 );
			} elseif ( preg_match( '/^[NAP]./', $s ) ) {
				$rest = substr( $s, 2 );
			} else {
				return $out;
			}
			if ( preg_match( '/^([123])?([mfbc])?([spd])?([acd])?/', $rest, $m ) ) {
				$out += array_filter(
					array(
						'person' => $m[1] ?? '',
						'gender' => $m[2] ?? '',
						'number' => $m[3] ?? '',
						'state'  => $m[4] ?? '',
					),
					'strlen'
				);
			}
			return $out;
		}
		$parts = explode( '-', $code );
		if ( 'V' === $parts[0] ) {
			if ( preg_match( '/^2?([PIFARL])([A-Z])([A-Z])$/', $parts[1] ?? '', $m ) ) {
				// Deponent verbs: middle or passive in form.
				$out += array(
					'tense' => $m[1],
					'voice' => array(
						'D' => 'M',
						'O' => 'P',
						'N' => 'E',
						'Q' => 'A',
					)[ $m[2] ] ?? $m[2],
					'mood'  => 'R' === $m[3] ? 'P' : $m[3],
				);
			}
			if ( preg_match( '/^([123])([SP])$/', $parts[2] ?? '', $m ) ) {
				return $out + array(
					'person' => $m[1],
					'number' => $m[2],
				);
			}
			$parts[1] = $parts[2] ?? '';
		}
		if ( preg_match( '/^([123])?[SP]?([NGDAV])([SP])([MFN])?$/', $parts[1] ?? '', $m ) ) {
			$out += array_filter(
				array(
					'person' => $m[1],
					'case'   => $m[2],
					'number' => $m[3],
					'gender' => $m[4] ?? '',
				),
				'strlen'
			);
		}
		return $out;
	}

	/** Whether a code has every feature asked for. @param array<string,string> $filter */
	public static function matches( string $code, bool $hebrew, array $filter ): bool {
		return ! $filter || array() === array_diff_assoc( $filter, self::features( $code, $hebrew ) );
	}

	/** The features an address asks for, only those the language has. @return array<string,string> */
	public static function asked( array $get, bool $hebrew ): array {
		$out = array();
		foreach ( self::fields( $hebrew ) as $name => [ , $options ] ) {
			$value = tbe_filter_choice( $get, $name, array_keys( $options ) );
			if ( '' !== $value ) {
				$out[ $name ] = $value;
			}
		}
		return $out;
	}

	/** A code in words. */
	public static function text( string $code, bool $hebrew ): string {
		return $hebrew ? tbe_hebrew_morph_text( $code ) : tbe_greek_morph_text( $code );
	}
}

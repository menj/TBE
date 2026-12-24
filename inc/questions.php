<?php
/**
 * The questions index (0.10.65), /questions/: every question the site answers in its studies and in the subjects of
 * Theological Studies, under its subject, with the labels of its assessment. It is made from the data of
 * inc/hubs.php and inc/theology.php, so a new study or question is listed as soon as its data file has it.
 * The form and the filters are those of the evidence database (inc/evidence.php).
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

final class TBE_Questions {

	/**
	 * Every question by its key: "christology#claim" for a question of a subject, "saviourism/ransom" for a study.
	 *
	 * @return array<string,array{question:string,where:string,url:string,subject:string,refs:string[],assessment:array,text:string}>
	 */
	public static function all(): array {
		static $all = null;
		if ( null === $all ) {
			$all = array();
			foreach ( TBE_Theology::all() as $id => $subject ) {
				$id      = (string) $id;
				$section = TBE_Theology::section( $id );
				foreach ( $section['questions'] ?? array() as $q ) {
					$all[ $id . '#' . $q['id'] ] = array(
						'question'   => (string) $q['question'],
						'where'      => (string) $subject['name'],
						'url'        => TBE_Theology::url( $id, (string) $q['id'] ),
						'subject'    => $id,
						'refs'       => array_merge( (array) $q['passages'], (array) $q['see'] ),
						'assessment' => (array) $q['assessment'],
						'text'       => wp_strip_all_tags( implode( ' ', (array) $q['text'] ) ),
					);
				}
				foreach ( TBE_Hubs::topics( $id ) as $key => $topic ) {
					$all[ $id . '/' . $key ] = array(
						'question'   => (string) $topic['question'],
						'where'      => (string) $topic['title'],
						'url'        => TBE_Hubs::url( $id, (string) $key ),
						'subject'    => $id,
						'refs'       => array_merge( (array) $topic['passages'], (array) $topic['see'] ),
						'assessment' => (array) $topic['assessment'],
						'text'       => (string) $topic['summary'],
					);
				}
			}
		}
		return $all;
	}

	public static function get( string $key ): ?array {
		return self::all()[ $key ] ?? null;
	}

	public static function url(): string {
		return home_url( '/questions/' );
	}

	/** The questions that pass every filter of tbe_evidence_query(). @return array<string,array> */
	public static function filter( array $filter ): array {
		$terms = tbe_search_terms( $filter['q'] );
		return array_filter(
			self::all(),
			static fn( array $q ): bool => ( '' === $filter['subject'] || $filter['subject'] === $q['subject'] )
				&& ( '' === $filter['book'] || in_array( $filter['book'], tbe_evidence_books( $q['refs'] ), true ) )
				&& ( '' === $filter['evidence'] || $filter['evidence'] === $q['assessment']['confidence'] )
				&& ( '' === $filter['reception'] || $filter['reception'] === $q['assessment']['reception'] )
				&& tbe_evidence_matches( $terms, $q['question'] . ' ' . $q['where'] . ' ' . $q['text'] . ' ' . wp_strip_all_tags( (string) $q['assessment']['text'] ) )
		);
	}
}

/** /questions/. */
function tbe_view_questions( array $get ): string {
	$filter   = tbe_evidence_query( $get );
	$all      = TBE_Questions::all();
	$found    = TBE_Questions::filter( $filter );
	$filtered = (bool) array_filter( $filter, 'strlen' );
	$books    = tbe_evidence_books( array_merge( array(), ...array_values( array_column( $all, 'refs' ) ) ) );
	$out      = '<div class="tbe-reader tbe-hub tbe-evidence"><h1 class="tbe-title">' . esc_html__( 'Questions index', 'tbe-child' ) . '</h1>'
		. '<p class="tbe-title-sub">' . esc_html__( 'Every question the studies answer', 'tbe-child' ) . '</p>'
		/* translators: %d: number of questions */
		. '<p>' . esc_html( sprintf( __( '%d questions about God, Christ, sin, salvation, ethics, scripture and the end. Each leads to the passages, the ways they have been read and an assessment.', 'tbe-child' ), count( $all ) ) ) . '</p>'
		. tbe_evidence_form( $filter, __( 'Questions index', 'tbe-child' ), TBE_Questions::url(), __( 'Show questions', 'tbe-child' ), array_column( $all, 'subject' ), $books );

	$out .= '<section aria-labelledby="results"><h2 class="tbe-ornament" id="results">' . ( $filtered ? esc_html__( 'Questions found', 'tbe-child' ) : esc_html__( 'The questions', 'tbe-child' ) ) . '</h2>';
	if ( $filtered ) {
		/* translators: %d: number of questions */
		$out .= tbe_evidence_status( $found ? sprintf( _n( '%d question', '%d questions', count( $found ), 'tbe-child' ), count( $found ) ) : __( 'No question matches. Try fewer words or another filter', 'tbe-child' ), TBE_Questions::url() );
	}
	foreach ( tbe_evidence_subjects( array_column( $found, 'subject' ) ) as $id => $name ) {
		$out .= '<h3 class="tbe-hub__group" id="' . esc_attr( $id ) . '"><a href="' . esc_url( TBE_Theology::url( $id ) ) . '">' . esc_html( $name ) . '</a></h3><ul class="tbe-questions">';
		foreach ( $found as $q ) {
			if ( $id === $q['subject'] ) {
				$out .= '<li><a href="' . esc_url( $q['url'] ) . '">' . esc_html( $q['question'] ) . '</a> ' . tbe_evidence_weight( $q['assessment'] ) . '</li>';
			}
		}
		$out .= '</ul>';
	}
	$out .= '</section>' . tbe_evidence_method();
	return $out . '<h2 class="tbe-ornament" id="related">' . esc_html__( 'Related pages', 'tbe-child' ) . '</h2><ul class="tbe-hub__list"><li><a href="' . esc_url( TBE_Evidence::url() ) . '">' . esc_html__( 'Evidence database', 'tbe-child' ) . '</a> <span class="tbe-muted">' . esc_html__( 'The passages for and against a proposition', 'tbe-child' ) . '</span></li><li><a href="' . esc_url( TBE_Theology::url() ) . '">' . esc_html__( 'Theological Studies', 'tbe-child' ) . '</a></li></ul></div>';
}

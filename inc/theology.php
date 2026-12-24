<?php
/**
 * Theological Studies (0.10.63): the landing page of the twelve subjects at /theological-studies/, and the ten
 * subjects that are one page each, such as /christology/. The other two are the hubs of inc/hubs.php, whose
 * text, passage, word and source helpers these pages share.
 *
 * Data: data/hubs/theological-studies.json (the order and groups of the twelve) and data/hubs/{subject}.json.
 * A subject asks its questions one after another, each with its passages, text, readings and assessment, at an
 * anchor of its own. tools/test_theology.php checks every quotation against the ESV.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

final class TBE_Theology {

	/** The subjects that are one page. Their addresses are the rewrite rule in inc/routes.php. */
	public const IDS = array( 'theology-proper', 'christology', 'pneumatology', 'biblical-anthropology', 'biblical-ethics', 'biblical-law', 'ecclesiology', 'bibliology', 'prophetology', 'eschatology' );

	private static function read( string $name ): array {
		static $cache = array();
		if ( ! isset( $cache[ $name ] ) ) {
			$file           = TBE_DIR . '/data/hubs/' . $name . '.json';
			$read           = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
			$cache[ $name ] = is_array( $read ) ? $read : array();
		}
		return $cache[ $name ];
	}

	/** The landing page's data, or null when its file is missing. */
	public static function landing(): ?array {
		$data = self::read( 'theological-studies' );
		return empty( $data['groups'] ) ? null : $data;
	}

	/** One subject, or null. */
	public static function section( string $id ): ?array {
		if ( ! in_array( $id, self::IDS, true ) ) {
			return null;
		}
		$data = self::read( $id );
		return empty( $data['questions'] ) ? null : $data;
	}

	/** @return array<string,array> Every subject that has its data file, by id. */
	public static function sections(): array {
		$out = array();
		foreach ( self::IDS as $id ) {
			$section = self::section( $id );
			if ( $section ) {
				$out[ $id ] = $section;
			}
		}
		return $out;
	}

	/** @return array<string,array> The twelve subjects in the landing page's order, the two hubs included. */
	public static function all(): array {
		$out = array();
		foreach ( self::landing()['groups'] ?? array() as $group ) {
			foreach ( (array) $group['sections'] as $id ) {
				$subject = self::section( (string) $id ) ?? TBE_Hubs::hub( (string) $id );
				if ( $subject ) {
					$out[ (string) $id ] = $subject;
				}
			}
		}
		return $out;
	}

	public static function url( string $id = 'theological-studies', string $question = '' ): string {
		return home_url( '/' . $id . '/' . ( '' !== $question ? '#' . $question : '' ) );
	}

	/** @return array<int,array{0:string,1:array}> The questions that read a chapter, as [subject id, question]. */
	public static function for_chapter( string $book, int $chapter ): array {
		static $index = null;
		if ( null === $index ) {
			$index = array();
			foreach ( self::sections() as $id => $section ) {
				foreach ( $section['questions'] as $question ) {
					foreach ( array_merge( (array) $question['passages'], (array) $question['see'] ) as $ref ) {
						$p = TBE_Bible::parse_reference( (string) $ref );
						if ( $p ) {
							$index[ $p['book'] . ':' . $p['chapter'] ][ $id . '#' . $question['id'] ] = array( (string) $id, $question );
						}
					}
				}
			}
		}
		return array_values( $index[ $book . ':' . $chapter ] ?? array() );
	}
}

/** The landing page: the twelve subjects in their groups. */
function tbe_view_theology( array $data ): string {
	$body = '';
	foreach ( (array) $data['groups'] as $i => $group ) {
		$body .= '<h2 class="tbe-ornament" id="group-' . ( (int) $i + 1 ) . '">' . esc_html( (string) $group['title'] ) . '</h2><ul class="tbe-hub__cards">';
		foreach ( (array) $group['sections'] as $id ) {
			$subject = TBE_Theology::section( (string) $id );
			$hub     = $subject ? null : TBE_Hubs::hub( (string) $id );
			if ( ! $subject && ! $hub ) {
				continue;
			}
			$lines = '';
			foreach ( $subject ? array_column( $subject['questions'], 'question' ) : array_column( $hub['questions'], 'q' ) as $question ) {
				$lines .= '<li>' . esc_html( (string) $question ) . '</li>';
			}
			$count = count( TBE_Hubs::topics( (string) $id ) );
			$note  = $count ? '<span class="tbe-hub__cardnote">' . esc_html( sprintf( /* translators: %d: number of studies */ __( '%d studies', 'tbe-child' ), $count ) ) . '</span>' : '';
			$body .= '<li class="tbe-hub__subject"><h3><a href="' . esc_url( TBE_Theology::url( (string) $id ) ) . '">' . esc_html( (string) ( $subject['name'] ?? $hub['name'] ) ) . '</a>' . $note . '</h3><p>' . esc_html( (string) ( $subject['subtitle'] ?? $hub['subtitle'] ) ) . '</p><ul>' . $lines . '</ul></li>';
		}
		$body .= '</ul>';
	}
	return '<div class="tbe-reader tbe-hub"><h1 class="tbe-title">' . esc_html( (string) $data['name'] ) . '</h1><p class="tbe-title-sub">' . esc_html( (string) $data['subtitle'] ) . '</p>'
		. tbe_hub_paras( (array) $data['intro'] ) . $body . '</div>';
}

/** One question of a subject, at its own anchor. */
function tbe_theology_question( array $question, string $subject = '' ): string {
	$labels = tbe_hub_labels();
	$weight = (array) $question['assessment'];
	$out    = '<h2 class="tbe-ornament" id="' . esc_attr( (string) $question['id'] ) . '">' . esc_html( (string) $question['question'] ) . '</h2>';
	$out   .= implode( '', array_map( 'tbe_hub_passage', (array) $question['passages'] ) ) . tbe_hub_paras( (array) $question['text'] );
	$out   .= '<h3 class="tbe-hub__group">' . esc_html__( 'How it has been read', 'tbe-child' ) . '</h3><dl class="tbe-hub__readings">';
	foreach ( (array) $question['readings'] as $reading ) {
		$out .= '<dt>' . esc_html( (string) $reading['name'] ) . '</dt>' . tbe_hub_text( (string) $reading['text'], 'dd' );
	}
	$out .= '</dl><h3 class="tbe-hub__group">' . esc_html__( 'Our assessment', 'tbe-child' ) . '</h3><div class="tbe-hub__assessment">' . tbe_hub_text( (string) $weight['text'] )
		. '<p class="tbe-hub__weight"><span>' . esc_html__( 'Evidence:', 'tbe-child' ) . ' <strong>' . esc_html( $labels['confidence'][ $weight['confidence'] ] ?? '' ) . '</strong></span><span>' . esc_html__( 'Reception:', 'tbe-child' ) . ' <strong>' . esc_html( $labels['reception'][ $weight['reception'] ] ?? '' ) . '</strong></span></p></div>';
	if ( $question['see'] ) {
		$out .= '<div class="tbe-hub__see"><span class="tbe-muted">' . esc_html__( 'See also', 'tbe-child' ) . '</span>' . tbe_hub_refs( (array) $question['see'] ) . '</div>';
	}
	$evidence = tbe_evidence_items( TBE_Evidence::for_question( $subject . '#' . $question['id'] ) );
	if ( '' !== $evidence ) {
		$out .= '<ul class="tbe-hub__list">' . $evidence . '</ul>';
	}
	return $out;
}

/** One subject's page. */
function tbe_view_theology_section( array $section ): string {
	$id   = (string) $section['id'];
	$all  = TBE_Theology::all();
	$body = implode( '', array_map( static fn( $question ) => tbe_theology_question( $question, $id ), (array) $section['questions'] ) );
	if ( TBE_Hubs::topics( $id ) ) {
		$body .= tbe_hub_cards( $section );
	}

	$body .= '<h2 class="tbe-ornament" id="words">' . esc_html__( 'Hebrew and Greek words', 'tbe-child' ) . '</h2>' . tbe_hub_words( (array) $section['words'] );
	if ( $section['timeline'] ) {
		$body .= '<h2 class="tbe-ornament" id="timeline">' . esc_html__( 'Timeline', 'tbe-child' ) . '</h2>' . tbe_hub_timeline( (array) $section['timeline'] );
	}
	$notes = tbe_hub_notes( array( 'passages' => array_merge( ...array_column( $section['questions'], 'passages' ) ) ) );
	if ( '' !== $notes ) {
		$body .= '<h2 class="tbe-ornament" id="notes">' . esc_html__( 'Commentary on these verses', 'tbe-child' ) . '</h2>' . $notes;
	}

	$related = '';
	foreach ( (array) $section['related'] as $path ) {
		$subject = $all[ $path ] ?? null;
		if ( $subject ) {
			$related .= '<li><a href="' . esc_url( TBE_Theology::url( (string) $path ) ) . '">' . esc_html( (string) $subject['name'] ) . '</a> <span class="tbe-muted">' . esc_html( (string) $subject['subtitle'] ) . '</span></li>';
		}
	}
	foreach ( (array) $section['links'] as [ $path, $text ] ) {
		$related .= '<li><a href="' . esc_url( home_url( (string) $path ) ) . '">' . esc_html( (string) $text ) . '</a></li>';
	}
	$related .= tbe_hub_related_items( (array) $section['related'] );
	if ( '' !== $related ) {
		$body .= '<h2 class="tbe-ornament" id="related">' . esc_html__( 'Related pages', 'tbe-child' ) . '</h2><ul class="tbe-hub__list">' . $related . '</ul>';
	}
	$body .= '<h2 class="tbe-ornament" id="sources">' . esc_html__( 'Sources', 'tbe-child' ) . '</h2>' . tbe_hub_sources( (array) $section['sources'] );

	$out  = '<div class="tbe-reader tbe-hub tbe-hub--study">' . tbe_theology_eyebrow();
	$out .= '<h1 class="tbe-title">' . esc_html( (string) $section['name'] ) . '</h1><p class="tbe-title-sub">' . esc_html( (string) $section['subtitle'] ) . '</p>';
	$out .= tbe_hub_paras( (array) $section['intro'] ) . tbe_hub_contents( $body ) . $body;

	$titles = array();
	foreach ( $all as $key => $subject ) {
		$titles[ $key ] = array( TBE_Theology::url( (string) $key ), (string) $subject['name'] );
	}
	return $out . tbe_hub_pager( $titles, $id, __( 'Subjects', 'tbe-child' ) ) . tbe_hub_citation( (string) $section['name'], TBE_Theology::url( $id ), (string) $section['updated'] ) . '</div>';
}

/** The link up to the landing page, over a subject's title. '' when the landing page has no data. */
function tbe_theology_eyebrow( string $after = '' ): string {
	if ( ! TBE_Theology::landing() ) {
		return '' === $after ? '' : '<p class="tbe-eyebrow tbe-center">' . esc_html( $after ) . '</p>';
	}
	return '<p class="tbe-eyebrow tbe-center"><a href="' . esc_url( TBE_Theology::url() ) . '">' . esc_html__( 'Theological Studies', 'tbe-child' ) . '</a>' . ( '' !== $after ? ' · ' . esc_html( $after ) : '' ) . '</p>';
}

/** The questions whose words hold every search term, those whose title does first. */
function tbe_theology_search( array $terms ): array {
	$first = array();
	$rest  = array();
	foreach ( $terms ? TBE_Theology::sections() : array() as $id => $section ) {
		foreach ( $section['questions'] as $q ) {
			$head = $section['name'] . ' ' . $q['question'];
			$text = $head . ' ' . wp_strip_all_tags( implode( ' ', array_merge( $q['text'], array_column( $q['readings'], 'name' ), array_column( $q['readings'], 'text' ), array( $q['assessment']['text'] ) ) ) );
			$in   = static fn( string $where ) => ! array_filter( $terms, static fn( $term ) => ! preg_match( tbe_term_pattern( $term ), $where ) );
			if ( $in( $head ) ) {
				$first[] = array( (string) $id, $q );
			} elseif ( $in( $text ) ) {
				$rest[] = array( (string) $id, $q );
			}
		}
	}
	return array_slice( array_merge( $first, $rest ), 0, 10 );
}

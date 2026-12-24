<?php
/**
 * The Old Testament in four ancient texts (0.10.69): the traditional Hebrew text, the Samaritan Pentateuch, the
 * Greek translation and the Dead Sea Scrolls, set side by side at places where they differ, each on a page of its
 * own, /manuscripts/hebrew/{id}/. Listed on /manuscripts/ and /manuscripts/hebrew/.
 *
 * Data: data/manuscripts/old-testament.json; its sources are those of data/hubs/sources.json.
 * tools/test_difficulties.php checks the readings against the bundled Hebrew, Samaritan, Greek and scroll texts.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

final class TBE_Comparisons {

	/** @return array<string,array> Every comparison by id, in the order of the Bible. */
	public static function all(): array {
		static $all = null;
		if ( null === $all ) {
			$file = TBE_DIR . '/data/manuscripts/old-testament.json';
			$read = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
			$all  = is_array( $read ) ? array_column( (array) ( $read['comparisons'] ?? array() ), null, 'id' ) : array();
		}
		return $all;
	}

	public static function get( string $id ): ?array {
		return self::all()[ $id ] ?? null;
	}

	public static function url( string $id ): string {
		return home_url( '/manuscripts/hebrew/' . $id . '/' );
	}

	/** The verse of a comparison, "Psalm 22:16" as this site writes it. */
	public static function label( array $comparison ): string {
		$p = TBE_Bible::parse_reference( (string) $comparison['ref'] );
		return $p ? TBE_Bible::label( $p['book'], $p['chapter'], $p['vstart'], $p['vend'] ) : (string) $comparison['ref'];
	}

	/** @return array<string,array> The comparisons in a chapter. */
	public static function for_chapter( string $book, int $chapter ): array {
		return array_filter(
			self::all(),
			static function ( array $comparison ) use ( $book, $chapter ): bool {
				$p = TBE_Bible::parse_reference( (string) $comparison['ref'] );
				return $p && $p['book'] === $book && $p['chapter'] === $chapter;
			}
		);
	}

	/** What each text is: id => [name, one sentence]. */
	public static function witnesses(): array {
		return array(
			'mt'       => array( __( 'Traditional Hebrew text', 'tbe-child' ), __( 'The Masoretic text, copied with great care by Jewish scribes. The oldest complete copy is of 1008.', 'tbe-child' ) ),
			'sp'       => array( __( 'Samaritan Pentateuch', 'tbe-child' ), __( 'The five books of Moses in Hebrew, as the Samaritans have kept them.', 'tbe-child' ) ),
			'lxx'      => array( __( 'Greek translation', 'tbe-child' ), __( 'The Septuagint, made by Jews from the third century BCE. It often shows what its Hebrew text had.', 'tbe-child' ) ),
			'dss'      => array( __( 'Dead Sea Scrolls', 'tbe-child' ), __( 'Copies from the third century BCE to the second century CE, most of them in fragments.', 'tbe-child' ) ),
			'syriac'   => array( __( 'Syriac translation', 'tbe-child' ), '' ),
			'vulgate'  => array( __( 'Latin of Jerome', 'tbe-child' ), '' ),
			'latin'    => array( __( 'Old Latin', 'tbe-child' ), '' ),
			'greek'    => array( __( 'Other Greek translations', 'tbe-child' ), '' ),
			'hebrew'   => array( __( 'Other Hebrew copies', 'tbe-child' ), '' ),
			'josephus' => array( __( 'Josephus', 'tbe-child' ), '' ),
		);
	}
}

/** The comparisons as a list of links. */
function tbe_comparisons_list(): string {
	$items = '';
	foreach ( TBE_Comparisons::all() as $id => $each ) {
		$items .= '<li><a href="' . esc_url( TBE_Comparisons::url( (string) $id ) ) . '">' . esc_html( TBE_Comparisons::label( $each ) ) . '</a> <span class="tbe-muted">' . esc_html( (string) $each['title'] ) . '</span></li>';
	}
	return '<ul class="tbe-compared__list">' . $items . '</ul>';
}

/** Where to read the verse in each text on this site. */
function tbe_comparison_links( array $p ): string {
	$slug  = $p['book'];
	$links = array( array( TBE_Interlinear::url( $slug, $p['chapter'] ) . '#v' . $p['vstart'], __( 'The Hebrew, word by word', 'tbe-child' ) ) );
	$lxx   = TBE_Septuagint::for_esv( $slug, $p['chapter'] );
	if ( $lxx ) {
		$links[] = array( TBE_Septuagint::url( $lxx[0], $lxx[1] ), __( 'The Greek, with an English translation', 'tbe-child' ) );
	}
	if ( tbe_sp_column( $slug, $p['chapter'] ) ) {
		$links[] = array( TBE_Bible::url( $slug, $p['chapter'], $p['vstart'] ), __( 'The Samaritan text: choose Samaritan above the chapter', 'tbe-child' ) );
	}
	return '<ul class="tbe-hub__list">' . implode( '', array_map( static fn( $l ) => '<li><a href="' . esc_url( $l[0] ) . '">' . esc_html( $l[1] ) . '</a></li>', $links ) ) . '</ul>';
}

/** /manuscripts/hebrew/{id}/: the readings, the texts that have them, the reasons and the sources. */
function tbe_view_comparison( array $each ): string {
	$names = TBE_Comparisons::witnesses();
	$p     = TBE_Bible::parse_reference( (string) $each['ref'] );
	$rows  = '';
	$key   = '';
	$shown = array();
	foreach ( $each['readings'] as $reading ) {
		$who = '';
		foreach ( $reading['witnesses'] as $witness ) {
			$shown[ $witness['w'] ] = true;
			$who                   .= '<li>' . esc_html( $names[ $witness['w'] ][0] ) . ( '' !== $witness['note'] ? ' <span class="tbe-muted">' . esc_html( (string) $witness['note'] ) . '</span>' : '' ) . '</li>';
		}
		$original = '' !== $reading['original'] ? '<br><bdi class="tbe-compared__original" lang="' . esc_attr( (string) $reading['lang'] ) . '">' . esc_html( (string) $reading['original'] ) . '</bdi>' : '';
		$rows    .= '<tr><td>' . esc_html( (string) $reading['text'] ) . $original . '</td><td><ul>' . $who . '</ul></td></tr>';
	}
	foreach ( $names as $id => [ $name, $what ] ) {
		$key .= isset( $shown[ $id ] ) && '' !== $what ? '<dt>' . esc_html( $name ) . '</dt><dd>' . esc_html( $what ) . '</dd>' : '';
	}
	$body = '<h2 class="tbe-ornament" id="verse">' . esc_html__( 'The verse', 'tbe-child' ) . '</h2>' . tbe_hub_passage( (string) $each['ref'] )
		. '<h2 class="tbe-ornament" id="readings">' . esc_html__( 'The readings', 'tbe-child' ) . '</h2><div class="tbe-tablewrap" role="region" tabindex="0" aria-label="' . esc_attr__( 'The readings', 'tbe-child' ) . '"><table class="tbe-table tbe-compared__table"><thead><tr><th scope="col">' . esc_html__( 'Reading', 'tbe-child' ) . '</th><th scope="col">' . esc_html__( 'Texts that have it', 'tbe-child' ) . '</th></tr></thead><tbody>' . $rows . '</tbody></table></div>'
		. tbe_hub_paras( (array) $each['paras'] )
		. '<h2 class="tbe-ornament" id="reasons">' . esc_html__( 'Which reading is older?', 'tbe-child' ) . '</h2><div class="tbe-hub__assessment">' . tbe_hub_text( (string) $each['why'] ) . '</div>'
		. '<h2 class="tbe-ornament" id="texts">' . esc_html__( 'The texts', 'tbe-child' ) . '</h2><dl class="tbe-hub__readings">' . $key . '</dl>' . tbe_witnesses_behind( (string) $each['id'] ) . '<h3>' . esc_html__( 'Read the verse', 'tbe-child' ) . '</h3>' . ( $p ? tbe_comparison_links( $p ) . tbe_manuscripts_bearing( $p['book'], array( $p['chapter'], $p['vstart'], $p['chapter'], $p['vend'] ) ) : '' )
		. '<h2 class="tbe-ornament" id="sources">' . esc_html__( 'Sources', 'tbe-child' ) . '</h2>' . tbe_hub_sources( (array) $each['sources'] );

	$pages = array();
	foreach ( TBE_Comparisons::all() as $id => $other ) {
		$pages[ (string) $id ] = array( TBE_Comparisons::url( (string) $id ), TBE_Comparisons::label( $other ) );
	}
	return '<div class="tbe-reader tbe-hub tbe-hub--study tbe-compared"><p class="tbe-eyebrow tbe-center"><a href="' . esc_url( TBE_Manuscripts::url() ) . '#hebrew">' . esc_html__( 'Manuscripts: the Old Testament', 'tbe-child' ) . '</a></p>'
		. '<h1 class="tbe-title">' . esc_html( TBE_Comparisons::label( $each ) ) . '</h1><p class="tbe-title-sub">' . esc_html( (string) $each['title'] ) . '</p><p>' . esc_html( (string) $each['summary'] ) . '</p>'
		. tbe_hub_contents( $body ) . $body . tbe_hub_pager( $pages, (string) $each['id'], __( 'Comparisons', 'tbe-child' ) )
		. tbe_hub_citation( TBE_Comparisons::label( $each ) . ': ' . (string) $each['title'], TBE_Comparisons::url( (string) $each['id'] ), (string) $each['updated'] ) . '</div>';
}

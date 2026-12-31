<?php
/**
 * Reading plans (0.12.0): short courses of passages on one question, at /reading-plans/ and /reading-plans/{id}/.
 *
 * Data: data/plans/plans.json, checked by tools/test_plans.php. A plan is a plain page that works without a script.
 * Where the notebook is on (inc/notebook.php), a reader can tick the readings; the ticks stay in the reader's browser.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

final class TBE_Plans {

	/** Every plan by id. @return array<string,array<string,mixed>> */
	public static function all(): array {
		static $plans = null;
		if ( null === $plans ) {
			$file  = TBE_DIR . '/data/plans/plans.json';
			$data  = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions -- a bundled file.
			$plans = array_column( (array) ( $data['plans'] ?? array() ), null, 'id' );
		}
		return $plans;
	}

	public static function get( string $id ): ?array {
		return self::all()[ $id ] ?? null;
	}

	public static function url( string $id = '' ): string {
		return home_url( '/reading-plans/' . ( '' !== $id ? $id . '/' : '' ) );
	}

	/** All the words of a plan, for the search. */
	public static function text( array $plan ): string {
		$words = array( $plan['title'], $plan['summary'], $plan['question'], $plan['intro'] );
		foreach ( $plan['readings'] as $reading ) {
			array_push( $words, $reading['title'], $reading['look'], implode( ' ', $reading['refs'] ) );
		}
		return implode( ' ', $words );
	}
}

/** The study a reading or a plan points to: "worship/prostration", "difficulties/{id}", or a subject such as "christology". @return array{0:string,1:string}|null Address and title. */
function tbe_plan_study( string $path ): ?array {
	[ $hub, $id ] = explode( '/', $path, 2 ) + array( '', '' );
	if ( 'difficulties' === $hub ) {
		$entry = TBE_Difficulties::get( $id );
		return $entry ? array( TBE_Difficulties::url( $id ), (string) $entry['title'] ) : null;
	}
	if ( '' === $id ) {
		$subject = TBE_Theology::section( $hub );
		return $subject ? array( TBE_Theology::url( $hub ), (string) $subject['name'] ) : null;
	}
	$topic = TBE_Hubs::topic( $hub, $id );
	return $topic ? array( TBE_Hubs::url( $hub, $id ), (string) $topic['title'] ) : null;
}

/** /reading-plans/ */
function tbe_view_plans(): string {
	$out = '<div class="tbe-reader tbe-hub tbe-plans"><h1 class="tbe-title">' . esc_html__( 'Reading plans', 'tbe-child' ) . '</h1>'
		. '<p class="tbe-title-sub">' . esc_html__( 'Short courses of reading, each on one question', 'tbe-child' ) . '</p>'
		. '<p>' . esc_html__( 'A plan is a list of passages in an order that helps. Each reading takes a few minutes and comes with one thing to look for. There are no dates to keep: read one a day, or all of them in an evening.', 'tbe-child' ) . '</p>'
		. '<ul class="tbe-plans__list">';
	foreach ( TBE_Plans::all() as $id => $plan ) {
		$count = count( $plan['readings'] );
		$out  .= '<li class="tbe-plans__card"><h2><a href="' . esc_url( TBE_Plans::url( (string) $id ) ) . '">' . esc_html( (string) $plan['title'] ) . '</a></h2>'
			. '<p>' . esc_html( (string) $plan['question'] ) . '</p>'
			/* translators: %d: number of readings */
			. '<p class="tbe-muted"><span>' . esc_html( sprintf( _n( '%d reading', '%d readings', $count, 'tbe-child' ), $count ) ) . '</span><span data-tbe-plan-count="' . esc_attr( (string) $id ) . '" data-of="' . (int) $count . '"></span></p></li>';
	}
	return $out . '</ul>' . ( tbe_notebook_on() ? '<p>' . wp_kses_post( sprintf( /* translators: %s: address of the notebook */ __( 'Tick a reading when you have done it, and the page remembers your place. The ticks are kept in this browser only, with <a href="%s">your notebook</a>.', 'tbe-child' ), esc_url( tbe_notebook_url() ) ) ) . '</p>' : '' ) . '</div>';
}

/** /reading-plans/{id}/ */
function tbe_view_plan( array $plan ): string {
	$id    = (string) $plan['id'];
	$count = count( $plan['readings'] );
	$out   = '<div class="tbe-reader tbe-hub tbe-plan" data-tbe-plan="' . esc_attr( $id ) . '">'
		. '<nav class="tbe-breadcrumb" aria-label="' . esc_attr__( 'Breadcrumb', 'tbe-child' ) . '"><a href="' . esc_url( TBE_Plans::url() ) . '">' . esc_html__( 'Reading plans', 'tbe-child' ) . '</a></nav>'
		. '<h1 class="tbe-title">' . esc_html( (string) $plan['title'] ) . '</h1><p class="tbe-title-sub">' . esc_html( (string) $plan['question'] ) . '</p>'
		. '<p>' . esc_html( (string) $plan['intro'] ) . '</p>'
		. '<div class="tbe-plan__progress" data-tbe-plan-progress hidden><progress max="' . (int) $count . '" value="0" aria-label="' . esc_attr__( 'Readings done', 'tbe-child' ) . '"></progress><p role="status"></p></div>'
		. '<h2 class="tbe-ornament" id="readings">' . esc_html__( 'The readings', 'tbe-child' ) . '</h2><ol class="tbe-plan__readings">';
	foreach ( $plan['readings'] as $i => $reading ) {
		$n     = $i + 1;
		$study = tbe_plan_study( (string) ( $reading['study'] ?? '' ) );
		$out  .= '<li class="tbe-plan__reading" id="r' . $n . '"><h3>' . esc_html( (string) $reading['title'] ) . '</h3>' . tbe_hub_refs( (array) $reading['refs'] )
			. '<p>' . esc_html( (string) $reading['look'] ) . '</p>';
		if ( $study ) {
			$out .= '<p class="tbe-plan__study">' . esc_html__( 'Go further:', 'tbe-child' ) . ' <a href="' . esc_url( $study[0] ) . '">' . esc_html( $study[1] ) . '</a></p>';
		}
		if ( tbe_notebook_on() ) {
			$out .= '<label class="tbe-plan__done" hidden><input type="checkbox" data-tbe-done="' . $n . '"> ' . esc_html__( 'Read', 'tbe-child' ) . '<span class="screen-reader-text">: ' . esc_html( (string) $reading['title'] ) . '</span></label>';
		}
		$out .= '</li>';
	}
	$out  .= '</ol>';
	$items = '';
	foreach ( (array) $plan['studies'] as $path ) {
		$study  = tbe_plan_study( (string) $path );
		$items .= $study ? '<li><a href="' . esc_url( $study[0] ) . '">' . esc_html( $study[1] ) . '</a></li>' : '';
	}
	if ( '' !== $items ) {
		$out .= '<h2 class="tbe-ornament" id="after">' . esc_html__( 'When you have finished', 'tbe-child' ) . '</h2><ul class="tbe-hub__list">' . $items . '</ul>';
	}
	return $out . tbe_hub_pager( array_map( static fn( $p ) => array( TBE_Plans::url( (string) $p['id'] ), (string) $p['title'] ), TBE_Plans::all() ), $id, __( 'Reading plans', 'tbe-child' ) ) . '</div>';
}

/** The plans in the search page's studies. @param string[] $terms */
function tbe_plan_search_items( array $terms ): string {
	$items = '';
	foreach ( $terms ? TBE_Plans::all() : array() as $id => $plan ) {
		if ( tbe_evidence_matches( $terms, TBE_Plans::text( $plan ) ) ) {
			$items .= '<li><a class="tbe-hit__ref" href="' . esc_url( TBE_Plans::url( (string) $id ) ) . '">' . esc_html( (string) $plan['title'] ) . '</a> <span class="tbe-muted">' . esc_html__( 'Reading plan', 'tbe-child' ) . '</span><br><span class="tbe-hit__text">' . tbe_highlight( (string) $plan['summary'], $terms ) . '</span></li>';
		}
	}
	return $items;
}

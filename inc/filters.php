<?php
/**
 * The filter form shared by the lists that can be narrowed down (0.10.65): the Words of Jesus, the evidence
 * database and the questions index. The fields are plain GET fields, so a filtered list has an address to share and
 * needs no script. Styles: assets/css/filters.css.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

/** One value from the address: a string, cleaned. Anything else is ''. */
function tbe_filter_value( array $get, string $key ): string {
	return isset( $get[ $key ] ) && is_string( $get[ $key ] ) ? trim( mb_substr( sanitize_text_field( wp_unslash( $get[ $key ] ) ), 0, 120, 'UTF-8' ) ) : '';
}

/**
 * One value from the address, held to the values the form offers. '' for any other.
 *
 * @param array<int|string> $allowed
 */
function tbe_filter_choice( array $get, string $key, array $allowed ): string {
	$value = tbe_filter_value( $get, $key );
	return in_array( $value, array_map( 'strval', $allowed ), true ) ? $value : '';
}

/** A labelled search field over the full width of the form. */
function tbe_filter_search( string $id, string $label, string $value, string $name = 'q' ): string {
	return '<p class="tbe-filter__field tbe-filter__field--wide"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label><input type="search" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" maxlength="120" value="' . esc_attr( $value ) . '"></p>';
}

/**
 * A labelled choice.
 *
 * @param array<int|string,string> $options Label by value; the value '' stands for no filter.
 */
function tbe_filter_select( string $id, string $name, string $label, array $options, string $current ): string {
	$out = '<p class="tbe-filter__field"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label><select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
	foreach ( $options as $value => $text ) {
		$out .= '<option value="' . esc_attr( (string) $value ) . '"' . ( (string) $value === $current ? ' selected' : '' ) . '>' . esc_html( $text ) . '</option>';
	}
	return $out . '</select></p>';
}

/** The form around its fields. $before stands beside the button. */
function tbe_filter_form( string $label, string $action, string $fields, string $button, string $before = '' ): string {
	return '<form class="tbe-filter" role="search" aria-label="' . esc_attr( $label ) . '" method="get" action="' . esc_url( $action ) . '#results">' . $fields
		. '<div class="tbe-filter__foot">' . ( '' !== $before ? $before : '<span></span>' ) . '<p class="tbe-filter__go"><button type="submit" class="tbe-btn tbe-btn--solid">' . esc_html( $button ) . '</button></p></div></form>';
}

/** Previous and next, with the page between. @param array<string,string|int> $args */
function tbe_pager( string $url, array $args, int $page, int $pages ): string {
	if ( $pages < 2 ) {
		return '';
	}
	$to = static fn( int $n ) => esc_url( add_query_arg( array_map( 'rawurlencode', array_map( 'strval', $args + array( 'pg' => $n ) ) ), $url ) );
	return '<nav class="tbe-pager" aria-label="' . esc_attr__( 'Result pages', 'tbe-child' ) . '">'
		. ( $page > 1 ? '<a rel="prev" href="' . $to( $page - 1 ) . '"><span aria-hidden="true">←</span> ' . esc_html__( 'Previous', 'tbe-child' ) . '</a>' : '<span></span>' )
		. '<span class="tbe-muted">' . esc_html( sprintf( /* translators: 1: page, 2: pages */ __( 'Page %1$d of %2$d', 'tbe-child' ), $page, $pages ) ) . '</span>'
		. ( $page < $pages ? '<a rel="next" href="' . $to( $page + 1 ) . '">' . esc_html__( 'Next', 'tbe-child' ) . ' <span aria-hidden="true">→</span></a>' : '<span></span>' ) . '</nav>';
}

/** The books to choose from, under a first choice for all. @return array<string,string> */
function tbe_book_options( string $all, string $testament = '' ): array {
	$out = array( '' => $all );
	foreach ( TBE_Bible::books() as $slug => $book ) {
		if ( '' === $testament || $testament === $book['testament'] ) {
			$out[ $slug ] = (string) $book['name'];
		}
	}
	return $out;
}

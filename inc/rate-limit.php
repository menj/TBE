<?php
/**
 * A limit on the searches that cost the server the most: a whole translation read for a word, or a book read for a
 * grammar (0.10.68). Answers kept from an earlier search do not count. A visitor is known only by a hash of the
 * address, kept for a minute.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

const TBE_RATE_LIMIT = 60;

/** Whether this visitor may run one more costly search in this minute. Counts the search. */
function tbe_rate_allows(): bool {
	/**
	 * How many costly searches one address may run in a minute. 0 lifts the limit.
	 *
	 * @param int $limit
	 */
	$limit = (int) apply_filters( 'tbe_rate_limit', TBE_RATE_LIMIT );
	if ( $limit < 1 || current_user_can( 'edit_posts' ) ) {
		return true;
	}
	$ip   = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
	$key  = 'tbe_rate_' . substr( wp_hash( $ip . '|' . intdiv( time(), 60 ) ), 0, 20 );
	$used = (int) get_transient( $key );
	if ( $used >= $limit ) {
		return false;
	}
	set_transient( $key, $used + 1, 2 * MINUTE_IN_SECONDS );
	return true;
}

/** The answer over the limit: status 429 and a plain sentence. */
function tbe_rate_notice(): string {
	if ( ! headers_sent() ) {
		status_header( 429 );
		header( 'Retry-After: 60' );
		nocache_headers();
	}
	return '<p class="tbe-notice" role="status">' . esc_html__( 'Too many searches in a short time. Please wait a minute and try again.', 'tbe-child' ) . '</p>';
}

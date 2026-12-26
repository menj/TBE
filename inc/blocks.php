<?php
/**
 * Small server-rendered blocks used by the templates.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

/** The clean brand mark: the hollow inverted cross, broken through the shaft, in currentColor. */
function tbe_brandmark_svg(): string {
	return '<span class="tbe-brandmark" aria-hidden="true"><svg viewBox="0 -52 340 717" focusable="false" fill="none" stroke="currentColor" stroke-width="26" stroke-linejoin="round"><path d="M135.75 210L144 216L159 202L174 217L190 204L202.25 209.5V460.75H331.25V526.25H202.25V656.25H135.75V526.25H7.75V460.75H135.75Z"/><path d="M135.75 7.75H202.25V209.5L190 204L174 217L159 202L144 216L135.75 210Z" transform="translate(-24 -40) rotate(-8 169 218)"/></svg></span>';
}

/**
 * The menu shows which section the reader is in (0.11.0).
 *
 * @param string $link   A menu link's address.
 * @param string $path   The page's path, from the site's root.
 */
function tbe_nav_is_current( string $link, string $path ): bool {
	$link = '/' . trim( $link, '/' ) . '/';
	$path = '/' . trim( $path, '/' ) . '/';
	$has  = static fn( string $prefix ): bool => str_starts_with( $path, $prefix );
	switch ( $link ) {
		case '/bible/interlinear/':
			return $has( '/bible/interlinear/' ) || (bool) preg_match( '#^/bible/[a-z0-9-]+/[0-9]+/interlinear/$#', $path );
		case '/bible/':
			return $has( '/bible/' ) && ! $has( '/bible/index/' ) && ! $has( '/bible/search/' ) && ! tbe_nav_is_current( '/bible/interlinear/', $path );
		case '/theological-studies/':
			return (bool) preg_match( '#^/(theological-studies|peccatism|saviourism|worship|biblical-ethics|biblical-law|biblical-anthropology|prophetology|theology-proper|christology|pneumatology|ecclesiology|bibliology|eschatology)/#', $path );
		default:
			return '//' !== $link && $has( $link );
	}
}

add_filter(
	'render_block_core/navigation-link',
	static function ( $html, $block ) {
		$url  = (string) ( $block['attrs']['url'] ?? '' );
		$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only compared with fixed prefixes, never printed.
		$path = (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH );
		if ( '' !== $home && str_starts_with( $path, $home ) ) {
			$path = substr( $path, strlen( $home ) );
		}
		if ( '' === $url || ! str_starts_with( $url, '/' ) || ! tbe_nav_is_current( $url, $path ) ) {
			return $html;
		}
		$html = (string) preg_replace( '/class="([^"]*wp-block-navigation-item(?![\w-])[^"]*)"/', 'class="$1 current-menu-item"', (string) $html, 1 );
		return (string) preg_replace( '/<a /', '<a aria-current="page" ', $html, 1 );
	},
	10,
	2
);

/** WordPress search shows short results with the words asked for marked (0.11.0). */
function tbe_search_mark( string $html, string $query ): string {
	$words = array_filter( preg_split( '/\s+/u', $query ) ?: array(), static fn( string $w ): bool => mb_strlen( $w ) > 1 );
	if ( ! $words ) {
		return $html;
	}
	$pattern = '/(' . implode( '|', array_map( static fn( string $w ): string => preg_quote( esc_html( $w ), '/' ), $words ) ) . ')/iu';
	$parts   = preg_split( '/(<[^>]*>|&[#a-z0-9]+;)/i', $html, -1, PREG_SPLIT_DELIM_CAPTURE ) ?: array( $html );
	foreach ( $parts as $i => $part ) {
		// Even parts are text; odd ones are tags and entities, which stay as they are.
		if ( 0 === $i % 2 ) {
			$parts[ $i ] = (string) preg_replace( $pattern, '<mark>$1</mark>', $part );
		}
	}
	return implode( '', $parts );
}

foreach ( array( 'render_block_core/post-excerpt', 'render_block_core/post-title' ) as $tbe_hook ) {
	add_filter(
		$tbe_hook,
		static fn( $html ) => is_search() && ! is_admin() ? tbe_search_mark( (string) $html, (string) get_search_query( false ) ) : $html
	);
}
unset( $tbe_hook );

add_action(
	'init',
	static function () {
		register_block_type( 'tbe/bible', array( 'render_callback' => 'tbe_render_reader' ) );

		register_block_type(
			'tbe/passage-search',
			array(
				'render_callback' => static function (): string {
					return '<form class="tbe-search" role="search" method="get" action="' . esc_url( home_url( '/' ) ) . '">'
						. '<label class="screen-reader-text" for="tbe-ref">' . esc_html__( 'Go to a passage or search', 'tbe-child' ) . '</label>'
						. '<input id="tbe-ref" type="search" name="tbe_ref" placeholder="' . esc_attr__( 'Go to a passage or search — e.g. John 1:1-18, mercy', 'tbe-child' ) . '" autocomplete="off">'
						. '<button type="submit" class="tbe-btn tbe-btn--solid">' . esc_html__( 'Go', 'tbe-child' ) . '</button>'
						. '</form>';
				},
			)
		);

		register_block_type(
			'tbe/tagline',
			array(
				'render_callback' => static function (): string {
					return '<p class="tbe-tagline">' . esc_html( (string) tbe_setting( 'tagline' ) ) . '</p>';
				},
			)
		);

		register_block_type(
			'tbe/brandmark',
			array(
				'attributes'      => array(
					'variant' => array(
						'type'    => 'string',
						'default' => 'mark',
					),
				),
				'render_callback' => static function ( array $attrs ): string {
					if ( 'hero' === ( $attrs['variant'] ?? '' ) ) {
						// The hand-worn mark, coloured by the active scheme through a CSS mask.
						return '<span class="tbe-brandmark tbe-brandmark--hero" aria-hidden="true"></span>';
					}
					return tbe_brandmark_svg();
				},
			)
		);

		// "© 2026 The Bible Exposed", running on to "© 2026–2027" and so on as the years pass.
		register_block_type(
			'tbe/rights',
			array(
				'render_callback' => static function (): string {
					$start = 2026;
					$year  = (int) wp_date( 'Y' );
					$span  = $year > $start ? $start . '–' . $year : (string) $start;
					return '<p class="tbe-footer__rights">© ' . esc_html( $span ) . ' ' . esc_html( get_bloginfo( 'name' ) ) . '</p>';
				},
			)
		);

		// The not-found message: a different line each time the page loads.
		register_block_type(
			'tbe/error-message',
			array(
				'attributes'      => array(
					'code' => array(
						'type'    => 'string',
						'default' => '404',
					),
				),
				'render_callback' => static function ( array $attrs ): string {
					$variant = tbe_error_variant( (string) ( $attrs['code'] ?? '404' ) );
					$out     = '<h1 class="wp-block-heading has-text-align-center">' . esc_html( $variant['title'] ) . '</h1>';
					foreach ( $variant['lines'] as $line ) {
						$out .= '<p class="has-text-align-center">' . esc_html( $line ) . '</p>';
					}
					return $out;
				},
			)
		);

		register_block_type( 'tbe/glossary', array( 'render_callback' => 'tbe_render_glossary' ) );

		register_block_type(
			'tbe/copyright',
			array(
				'render_callback' => 'tbe_copyright_html',
			)
		);
	}
);

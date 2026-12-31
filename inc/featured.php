<?php
/**
 * The featured picture of a page (0.10.76): a banner over the title of every section, study and book page.
 *
 * data/featured.json lists the pictures, each with its caption, its alt text, its museum and its page there. The
 * files in assets/img/featured/ are cut from the museums' own photographs by tools/build_featured.py. An entry
 * with a WordPress featured image of its own shows that instead. The same pictures sit on the tiles of the home
 * page, and go out as the picture of a shared link. The switch is on the Appearance tab of the settings.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

/**
 * Every featured picture whose files are in the theme, by id.
 *
 * @return array<string,array<string,mixed>>
 */
function tbe_featured_pictures(): array {
	static $pictures = null;
	if ( null === $pictures ) {
		$path     = TBE_DIR . '/data/featured.json';
		$pictures = is_readable( $path ) ? (array) json_decode( (string) file_get_contents( $path ), true ) : array(); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A file of the theme.
		$pictures = array_filter( $pictures, static fn( $id ) => is_file( TBE_DIR . '/assets/img/featured/' . $id . '.jpg' ), ARRAY_FILTER_USE_KEY );
	}
	return $pictures;
}

/** The address of a picture's file: '' for the full JPEG, or 800 or 480 for a smaller WebP. */
function tbe_featured_src( string $id, string $size = '' ): string {
	return TBE_URI . '/assets/img/featured/' . $id . ( '' === $size ? '.jpg' : '-' . $size . '.webp' );
}

/**
 * The picture that stands for one of the 66 books, by the part of the Bible it is in.
 *
 * @param array<string,mixed>|string $book The book, or its slug.
 */
function tbe_featured_book( $book ): string {
	$order = (int) ( ( is_array( $book ) ? $book : TBE_Bible::book( (string) $book ) )['order'] ?? 0 );
	foreach ( array(
		5  => 'law',
		17 => 'history',
		22 => 'poetry',
		39 => 'prophets',
		44 => 'gospel-books',
		66 => 'letters',
	) as $last => $id ) {
		if ( $order > 0 && $order <= $last ) {
			return $id;
		}
	}
	return '';
}

/**
 * Which picture a request takes, and how it is shown: 'full' on the front page of a section, 'slim' on a page
 * inside it, 'share' where the page is for reading and only a shared link uses the picture.
 *
 * @param array<string,mixed> $request What tbe_request() answers.
 * @return array{0:string,1:string} The picture's id ('' for none) and how it is shown.
 */
function tbe_featured_for( array $request ): array {
	$view     = (string) ( $request['view'] ?? '' );
	$sections = array(
		'interlinear-index' => 'interlinear',
		'lxx'               => 'septuagint',
		'index'             => 'commentary',
	);
	$inside   = array(
		'difficulty'         => 'difficulties',
		'prophecy'           => 'prophecies',
		'council'            => 'councils',
		'father'             => 'fathers',
		'author'             => 'authors',
		'movement'           => 'movements',
		'evidence-page'      => 'evidence',
		'words-page'         => 'words',
		'theology-section'   => 'theology',
		'further-book'       => 'lost-books',
		'manuscripts-hebrew' => 'second-temple',
		'lxx-book'           => 'septuagint',
		'witnesses'          => 'manuscripts',
		'witness'            => 'manuscripts',
		'comparison'         => 'manuscripts',
		'narrative'          => 'gospels',
		'atlas-journey'      => 'atlas',
		'graph-node'         => 'graph',
		'plan'               => 'plans',
		'genealogy-person'   => 'genealogy',
		'gospel'             => 'gospels',
		'lexicon-letter'     => 'lexicon',
		'lexicon-frequency'  => 'lexicon',
	);
	$reading  = array(
		'manuscript'          => 'manuscripts',
		'interlinear'         => 'interlinear',
		'lexicon-entry'       => 'lexicon',
		'encyclopedia-letter' => 'encyclopedia',
		'encyclopedia-entry'  => 'encyclopedia',
		'encyclopedia-name'   => 'encyclopedia',
		'lxx-chapter'         => 'septuagint',
		'further-chapter'     => 'lost-books',
	);
	if ( 'hub' === $view || 'hub-topic' === $view ) {
		return array( (string) ( $request['hub']['id'] ?? '' ), 'hub' === $view ? 'full' : 'slim' );
	}
	if ( 'book' === $view ) {
		return array( tbe_featured_book( $request['book'] ), 'slim' );
	}
	if ( 'chapter' === $view || 'passage' === $view ) {
		return array( tbe_featured_book( $request['book'] ?? '' ), 'share' );
	}
	if ( isset( $inside[ $view ] ) ) {
		return array( $inside[ $view ], 'slim' );
	}
	if ( isset( $reading[ $view ] ) ) {
		return array( $reading[ $view ], 'share' );
	}
	return array( $sections[ $view ] ?? $view, 'full' );
}

/**
 * The picture of the page being shown, or an empty id: a reader page, the commentary list, the index of terms, or
 * a note on a passage.
 *
 * @return array{0:string,1:string}
 */
function tbe_featured_here(): array {
	$request = tbe_request();
	$found   = array( '', '' );
	if ( $request ) {
		$found = tbe_featured_for( $request );
	} elseif ( is_post_type_archive( 'tbe_commentary' ) ) {
		$found = array( 'commentary', 'full' );
	} elseif ( is_post_type_archive( 'tbe_term' ) ) {
		$found = array( 'glossary', 'full' );
	} elseif ( is_singular( 'tbe_term' ) ) {
		$found = array( 'glossary', 'share' );
	} elseif ( is_singular( 'tbe_commentary' ) ) {
		$book  = tbe_featured_book( (string) get_post_meta( get_queried_object_id(), 'tbe_book', true ) );
		$found = array( '' !== $book ? $book : 'commentary', 'slim' );
	}
	$found = (array) apply_filters( 'tbe_featured_picture', $found, $request );
	return isset( tbe_featured_pictures()[ $found[0] ?? '' ] ) ? array( (string) $found[0], (string) ( $found[1] ?? 'full' ) ) : array( '', '' );
}

/** A picture's credit line: its licence and its museum, linked to its page there. */
function tbe_featured_credit( array $p ): string {
	return sprintf(
		/* translators: 1: licence, 2: link to the picture's page at its museum */
		esc_html__( '%1$s, from %2$s.', 'tbe-child' ),
		esc_html( (string) $p['license'] ),
		'<a href="' . esc_url( (string) $p['page'] ) . '" rel="noopener">' . esc_html( (string) $p['museum'] ) . '</a>'
	);
}

/** The banner of one picture, with its caption and its credit. */
function tbe_featured_figure( string $id, string $how = 'full' ): string {
	$p = tbe_featured_pictures()[ $id ] ?? null;
	if ( ! $p ) {
		return '';
	}
	return '<figure class="tbe-featured tbe-featured--' . esc_attr( $how ) . '"><img class="tbe-featured__img" src="' . esc_url( tbe_featured_src( $id ) ) . '"'
		. ' srcset="' . esc_url( tbe_featured_src( $id, '480' ) ) . ' 480w, ' . esc_url( tbe_featured_src( $id, '800' ) ) . ' 800w, ' . esc_url( tbe_featured_src( $id ) ) . ' 1200w"'
		. ' sizes="(min-width: 76rem) 72rem, 94vw" width="1200" height="630" fetchpriority="high" decoding="async" alt="' . esc_attr( (string) $p['alt'] ) . '"'
		. ( isset( $p['at'] ) ? ' style="object-position:50% ' . (int) $p['at'] . '%"' : '' ) . '><figcaption>' . esc_html( (string) $p['caption'] ) . ' <span class="tbe-muted">' . tbe_featured_credit( $p ) . '</span></figcaption></figure>';
}

/** The banner of the page being shown: the entry's own featured image first, then the theme's picture. */
function tbe_featured_banner(): string {
	if ( ! tbe_setting( 'featured_pictures' ) ) {
		return '';
	}
	if ( ! tbe_request() && is_singular() && has_post_thumbnail( get_queried_object_id() ) ) {
		$post    = get_queried_object_id();
		$caption = (string) wp_get_attachment_caption( (int) get_post_thumbnail_id( $post ) );
		return '<figure class="tbe-featured tbe-featured--full">'
			. get_the_post_thumbnail(
				$post,
				'large',
				array(
					'class'         => 'tbe-featured__img',
					'loading'       => 'eager',
					'fetchpriority' => 'high',
				)
			)
			. ( '' !== $caption ? '<figcaption>' . wp_kses_post( $caption ) . '</figcaption>' : '' ) . '</figure>';
	}
	[ $id, $how ] = tbe_featured_here();
	return '' === $id || 'share' === $how ? '' : tbe_featured_figure( $id, $how );
}

/**
 * The picture a shared link carries, or nothing for the brand card.
 *
 * @return array{url:string,width:int,height:int,alt:string}|null
 */
function tbe_featured_share(): ?array {
	if ( ! tbe_setting( 'featured_pictures' ) || ( ! tbe_request() && is_front_page() ) ) {
		return null;
	}
	if ( ! tbe_request() && is_singular() && has_post_thumbnail( get_queried_object_id() ) ) {
		$media = (int) get_post_thumbnail_id( get_queried_object_id() );
		$image = wp_get_attachment_image_src( $media, 'large' );
		return $image ? array(
			'url'    => (string) $image[0],
			'width'  => (int) $image[1],
			'height' => (int) $image[2],
			'alt'    => (string) get_post_meta( $media, '_wp_attachment_image_alt', true ),
		) : null;
	}
	[ $id ] = tbe_featured_here();
	return '' === $id ? null : array(
		'url'    => tbe_featured_src( $id ),
		'width'  => 1200,
		'height' => 630,
		'alt'    => (string) tbe_featured_pictures()[ $id ]['alt'],
	);
}

/**
 * The page's picture as an ImageObject for the structured data, or nothing.
 *
 * @return array<string,mixed>|null
 */
function tbe_featured_ld(): ?array {
	$share = tbe_featured_share();
	if ( ! $share ) {
		return null;
	}
	$node = array(
		'@type'      => 'ImageObject',
		'url'        => $share['url'],
		'contentUrl' => $share['url'],
		'width'      => $share['width'],
		'height'     => $share['height'],
	);
	if ( str_starts_with( $share['url'], TBE_URI . '/' ) ) {
		$p                          = tbe_featured_pictures()[ tbe_featured_here()[0] ];
		$node['caption']            = (string) $p['caption'];
		$node['creditText']         = (string) $p['museum'];
		$node['license']            = 'https://creativecommons.org/publicdomain/zero/1.0/';
		$node['acquireLicensePage'] = (string) $p['page'];
	}
	return $node;
}

/**
 * Put the picture of its page on every tile that leads to a section.
 *
 * @param string $html Markup that may hold tiles.
 */
function tbe_featured_tiles( string $html ): string {
	if ( ! str_contains( $html, 'class="tbe-tile"' ) || ! tbe_setting( 'featured_pictures' ) ) {
		return $html;
	}
	$paths = array();
	foreach ( tbe_featured_pictures() as $id => $p ) {
		if ( ! empty( $p['path'] ) ) {
			$paths[ (string) $p['path'] ] = $id;
		}
	}
	return (string) preg_replace_callback(
		'#<a class="tbe-tile" href="([^"]+)">#',
		static function ( array $m ) use ( $paths ): string {
			$id = $paths[ (string) preg_replace( '#^' . preg_quote( untrailingslashit( home_url() ), '#' ) . '#', '', $m[1] ) ] ?? '';
			return '' === $id ? $m[0] : '<a class="tbe-tile tbe-tile--picture" href="' . $m[1] . '"><img class="tbe-tile__img" src="' . esc_url( tbe_featured_src( $id, '480' ) ) . '" width="480" height="252" loading="lazy" decoding="async" alt="">';
		},
		$html
	);
}
add_filter( 'render_block_core/html', 'tbe_featured_tiles' );

add_action(
	'init',
	static function () {
		register_block_type( 'tbe/featured', array( 'render_callback' => static fn(): string => tbe_featured_banner() ) );
	}
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( tbe_setting( 'featured_pictures' ) ) {
			tbe_enqueue_theme_style( 'tbe-featured', 'assets/css/featured.css', array( 'tbe-components' ) );
		}
	}
);

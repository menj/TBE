<?php
/**
 * schema.org structured data (JSON-LD) for every page of the theme.
 *
 * One @graph per page: organisation, website (with site search), the page itself, breadcrumbs,
 * header, footer and navigation, plus the page's real content (the Bible, its books and chapters,
 * verses, commentary notes with their variants tables, Qur'an citations and glossary mentions,
 * glossary terms, search results, interlinear). Every type and property is checked against the
 * official schema.org vocabulary by tools/check_schema.py.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/schema-nodes.php';

/** ItemList of posts. @param WP_Post[] $posts */
function tbe_ld_post_list( string $id, array $posts, string $name ): array {
	$items = array();
	foreach ( array_values( $posts ) as $i => $post ) {
		$items[] = array(
			'@type'    => 'ListItem',
			'position' => $i + 1,
			'url'      => get_permalink( $post ),
			'name'     => get_the_title( $post ),
		);
	}
	return array(
		'@type'           => 'ItemList',
		'@id'             => $id,
		'name'            => $name,
		'numberOfItems'   => count( $items ),
		'itemListElement' => $items,
	);
}

/* The graph --------------------------------------------------------------- */

function tbe_ld_graph(): array {
	$url     = tbe_ld_current_url();
	$page_id = $url . '#webpage';
	$request = tbe_request();
	$home    = array( get_bloginfo( 'name' ), home_url( '/' ) );
	$nodes   = tbe_ld_site_nodes();
	$extra   = array();
	$page    = array(
		'@type'               => 'WebPage',
		'@id'                 => $page_id,
		'url'                 => $url,
		'name'                => wp_get_document_title(),
		'isPartOf'            => tbe_ld_ref( tbe_ld_site_id() ),
		'inLanguage'          => str_replace( '_', '-', strtok( get_locale(), '_' ) ),
		'isAccessibleForFree' => true,
		'breadcrumb'          => tbe_ld_ref( $url . '#webpage-breadcrumb' ),
	);
	$trail   = array( $home );

	if ( $request && 'books' === $request['view'] ) {
		$page['@type'] = 'CollectionPage';
		$trail[]       = array( __( 'The Books of the Bible', 'tbe-child' ), home_url( '/bible/' ) );
		$extra[]       = tbe_ld_bible_node( true );
		$items         = array();
		$pos           = 0;
		foreach ( TBE_Bible::books() as $book ) {
			[ $node ] = tbe_ld_book_node( $book );
			$extra[]  = $node;
			$items[]  = array(
				'@type'    => 'ListItem',
				'position' => ++$pos,
				'item'     => tbe_ld_ref( $node['@id'] ),
			);
		}
		$extra[]            = array(
			'@type'           => 'ItemList',
			'@id'             => $url . '#books',
			'name'            => 'Books of the Bible',
			'numberOfItems'   => count( $items ),
			'itemListElement' => $items,
		);
		$page['mainEntity'] = tbe_ld_ref( $url . '#books' );
		$page['about']      = tbe_ld_ref( tbe_ld_bible_id() );

	} elseif ( $request && 'book' === $request['view'] ) {
		$book                = $request['book'];
		$trail[]             = array( __( 'Books', 'tbe-child' ), home_url( '/bible/' ) );
		$trail[]             = array( $book['name'], TBE_Bible::url( $book['slug'] ) );
		[ $node, $chapters ] = tbe_ld_book_node( $book, true );
		$extra[]             = tbe_ld_bible_node();
		$extra[]             = $node;
		$extra               = array_merge( $extra, $chapters );
		foreach ( tbe_commentary_for_book( $book['slug'] ) as $entry ) {
			$extra = array_merge( $extra, tbe_ld_note_nodes( $entry ) );
		}
		$page['mainEntity'] = tbe_ld_ref( $node['@id'] );

	} elseif ( $request && in_array( $request['view'], array( 'chapter', 'interlinear' ), true ) ) {
		$book          = $request['book'];
		$chapter       = (int) $request['chapter'];
		$slug          = $book['slug'];
		$cid           = tbe_ld_chapter_id( $slug, $chapter );
		$trail[]       = array( __( 'Books', 'tbe-child' ), home_url( '/bible/' ) );
		$trail[]       = array( $book['name'], TBE_Bible::url( $slug ) );
		$trail[]       = array( TBE_Bible::label( $slug, $chapter ), TBE_Bible::url( $slug, $chapter ) );
		[ $book_node ] = tbe_ld_book_node( $book );
		$extra[]       = tbe_ld_bible_node();
		$extra[]       = $book_node;

		$verse_nodes = array();
		$verse_refs  = array();
		foreach ( (array) TBE_Bible::chapter( $slug, $chapter ) as $verse ) {
			$vid           = TBE_Bible::url( $slug, $chapter ) . '#v' . (int) $verse['n'];
			$verse_refs[]  = tbe_ld_ref( $vid );
			$verse_nodes[] = array(
				'@type'      => 'Quotation',
				'@id'        => $vid,
				'url'        => $vid,
				'position'   => (int) $verse['n'],
				'text'       => preg_replace( '/\s+/u', ' ', (string) $verse['t'] ),
				'inLanguage' => 'en',
				'isPartOf'   => tbe_ld_ref( $cid ),
			);
		}
		$chapter_node = array(
			'@type'               => 'Chapter',
			'@id'                 => $cid,
			'name'                => TBE_Bible::label( $slug, $chapter ),
			'url'                 => TBE_Bible::url( $slug, $chapter ),
			'position'            => $chapter,
			'inLanguage'          => 'en',
			'isPartOf'            => tbe_ld_ref( tbe_ld_book_id( $slug ) ),
			'copyrightHolder'     => tbe_ld_ref( tbe_ld_crossway_id() ),
			'copyrightYear'       => 2001,
			'isAccessibleForFree' => true,
		);
		if ( $verse_refs ) {
			$chapter_node['hasPart'] = $verse_refs;
		}
		$extra[] = $chapter_node;
		$extra   = array_merge( $extra, $verse_nodes );

		if ( 'chapter' === $request['view'] ) {
			$page['mainEntity'] = tbe_ld_ref( $cid );
			foreach ( tbe_commentary_for_chapter( $slug, $chapter ) as $entry ) {
				$extra = array_merge( $extra, tbe_ld_note_nodes( $entry, $cid ) );
			}
			if ( TBE_Interlinear::available( $slug, $chapter ) ) {
				$page['significantLink'] = TBE_Interlinear::url( $slug, $chapter );
			}
		} else {
			// Interlinear page: describes the same chapter in Hebrew or Greek, with its data source.
			$greek              = 'NT' === ( $request['book']['testament'] ?? '' );
			$lang               = $greek ? 'grc' : 'he';
			$trail[]            = array( sprintf( /* translators: %s: passage */ __( 'Interlinear: %s', 'tbe-child' ), TBE_Bible::label( $slug, $chapter ) ), TBE_Interlinear::url( $slug, $chapter ) );
			$page['about']      = tbe_ld_ref( $cid );
			$page['inLanguage'] = array( 'en', $lang );
			$page['isBasedOn']  = tbe_ld_ref( home_url( '/#step-bible-data' ) );
			$extra[]            = array(
				'@type'      => 'Dataset',
				'@id'        => home_url( '/#step-bible-data' ),
				'name'       => $greek ? 'STEPBible Translators Amalgamated Greek NT (TAGNT)' : 'STEPBible Translators Amalgamated Hebrew OT (TAHOT)',
				'url'        => 'https://github.com/STEPBible/STEPBible-Data',
				'license'    => 'https://creativecommons.org/licenses/by/4.0/',
				'creator'    => array(
					'@type' => 'Organization',
					'name'  => 'STEP Bible',
					'url'   => 'https://www.STEPBible.org',
				),
				'inLanguage' => $lang,
			);
			$audio              = TBE_Audio::chapter( $slug, $chapter );
			if ( $audio ) {
				$extra[]       = array(
					'@type'          => 'AudioObject',
					'@id'            => TBE_Interlinear::url( $slug, $chapter ) . '#audio',
					'name'           => sprintf( /* translators: %s: passage */ ( $greek ? __( 'Greek reading of %s', 'tbe-child' ) : __( 'Hebrew reading of %s', 'tbe-child' ) ), TBE_Bible::label( $slug, $chapter ) ),
					'contentUrl'     => $audio['url'],
					'encodingFormat' => 'audio/mpeg',
					'duration'       => TBE_Audio::iso_duration( (float) $audio['duration'] ),
					'inLanguage'     => $lang,
					'about'          => tbe_ld_ref( $cid ),
				);
				$page['audio'] = tbe_ld_ref( TBE_Interlinear::url( $slug, $chapter ) . '#audio' );
			}
			$data = TBE_Interlinear::chapter( $slug, $chapter );
			foreach ( (array) ( $data['v'] ?? array() ) as $n => $words ) {
				$hid     = TBE_Interlinear::url( $slug, $chapter ) . '#he-v' . (int) $n;
				$extra[] = array(
					'@type'           => 'Quotation',
					'@id'             => $hid,
					'position'        => (int) $n,
					'text'            => implode( ' ', array_map( static fn( $w ) => (string) $w[0], $words ) ),
					'inLanguage'      => $lang,
					'isPartOf'        => tbe_ld_ref( $cid ),
					'workTranslation' => tbe_ld_ref( TBE_Bible::url( $slug, $chapter ) . '#v' . (int) $n ),
				);
			}
		}
	} elseif ( $request && 'search' === $request['view'] ) {
		$page['@type'] = 'SearchResultsPage';
		$trail[]       = array( __( 'Search', 'tbe-child' ), home_url( '/bible/search/' ) );
		$items         = array();
		$pos           = 0;
		$found         = tbe_search_found( $request );
		foreach ( array_slice( $found['hits'], ( max( 1, (int) $request['page'] ) - 1 ) * TBE_SEARCH_PER_PAGE, TBE_SEARCH_PER_PAGE ) as $hit ) {
			$items[] = array(
				'@type'    => 'ListItem',
				'position' => ++$pos,
				'name'     => TBE_Bible::label( $hit['book'], $hit['chapter'], $hit['verse'] ),
				'url'      => TBE_Bible::url( $hit['book'], $hit['chapter'], $hit['verse'] ),
			);
		}
		$extra[]            = array(
			'@type'           => 'ItemList',
			'@id'             => $url . '#results',
			'name'            => 'Search results',
			'numberOfItems'   => count( $items ),
			'itemListElement' => $items,
		);
		$page['mainEntity'] = tbe_ld_ref( $url . '#results' );

	} elseif ( $request && 'index' === $request['view'] ) {
		$page['@type']      = 'CollectionPage';
		$trail[]            = array( __( 'Commentary by passage', 'tbe-child' ), home_url( '/bible/index/' ) );
		$posts              = get_posts(
			array(
				'post_type'   => 'tbe_commentary',
				'post_status' => 'publish',
				'numberposts' => 500,
			)
		);
		$extra[]            = tbe_ld_post_list( $url . '#notes', $posts, 'Commentary by passage' );
		$page['mainEntity'] = tbe_ld_ref( $url . '#notes' );

	} elseif ( $request && in_array( $request['view'], array( 'lexicon', 'lexicon-letter', 'lexicon-frequency' ), true ) ) {
		$page['@type'] = 'CollectionPage';
		$trail[]       = array( __( 'Lexicon', 'tbe-child' ), TBE_Lexicon::url() );

	} elseif ( $request && 'lexicon-entry' === $request['view'] ) {
		$entry              = $request['entry'];
		$sense              = $entry['s'][0];
		$trail[]            = array( __( 'Lexicon', 'tbe-child' ), TBE_Lexicon::url() );
		$trail[]            = array( (string) $sense['w'], TBE_Lexicon::url( (string) $entry['num'] ) );
		$extra[]            = array(
			'@type'            => 'DefinedTerm',
			'@id'              => TBE_Lexicon::url( (string) $entry['num'] ) . '#term',
			'name'             => (string) $sense['w'],
			'alternateName'    => (string) $sense['t'],
			'termCode'         => (string) $entry['num'],
			'description'      => (string) $sense['g'],
			'inLanguage'       => 'H' === $entry['num'][0] ? 'he' : 'grc',
			'inDefinedTermSet' => array(
				'@type' => 'DefinedTermSet',
				'name'  => 'Strong’s concordance numbers',
				'url'   => TBE_Lexicon::url(),
			),
		);
		$page['mainEntity'] = tbe_ld_ref( TBE_Lexicon::url( (string) $entry['num'] ) . '#term' );

	} elseif ( $request && in_array( $request['view'], array( 'further-book', 'further-chapter' ), true ) ) {
		$book    = $request['book'];
		$slug    = (string) $book['slug'];
		$trail[] = array( __( 'Books', 'tbe-child' ), home_url( '/bible/' ) );
		$trail[] = array( (string) $book['name'], TBE_Bible::url( $slug ) );
		$work    = array(
			'@type'             => 'Book',
			'@id'               => TBE_Bible::url( $slug ) . '#book',
			'name'              => (string) $book['name'],
			'url'               => TBE_Bible::url( $slug ),
			'inLanguage'        => 'en',
			'license'           => (string) ( $book['source']['licence_url'] ?? '' ),
			'isBasedOn'         => (string) ( $book['source']['url'] ?? '' ),
			// A translation made for the site (4 Baruch) names its translator as the site's author, in full.
			'translator'        => ! empty( $book['source']['translator']['site_author'] ) ? tbe_ld_author_node() + array( 'alternateName' => 'MENJ' ) : array(
				'@type' => (string) ( $book['source']['translator']['type'] ?? 'Organization' ),
				'name'  => (string) ( $book['source']['translator']['name'] ?? '' ),
				'url'   => (string) ( $book['source']['translator']['url'] ?? '' ),
			),
			'translationOfWork' => array(
				'@type'      => 'Book',
				'name'       => (string) $book['name'],
				'inLanguage' => tbe_ld_language_code( (string) ( $book['language'] ?? '' ) ),
			),
		);
		$also    = (array) ( TBE_Further::canon( $slug )['also_called'] ?? array() );
		if ( $also ) {
			// "2 Esdras 3–14 (English Bibles: KJV, RSV, NRSV)" is named "2 Esdras 3–14".
			$work['alternateName'] = array_values( array_unique( array_map( static fn( $n ) => trim( preg_replace( '/\s*\(.*\)$/', '', (string) $n ) ), $also ) ) );
		}
		if ( 'further-chapter' === $request['view'] ) {
			$chapter            = (int) $request['chapter'];
			$trail[]            = array( TBE_Further::label( $slug, $chapter ), TBE_Bible::url( $slug, $chapter ) );
			$extra[]            = $work;
			$extra[]            = array(
				'@type'    => 'Chapter',
				'@id'      => TBE_Bible::url( $slug, $chapter ) . '#chapter',
				'name'     => TBE_Further::label( $slug, $chapter ),
				'position' => $chapter,
				'isPartOf' => tbe_ld_ref( $work['@id'] ),
				'license'  => $work['license'],
			);
			$page['mainEntity'] = tbe_ld_ref( TBE_Bible::url( $slug, $chapter ) . '#chapter' );
		} else {
			$extra[]            = $work;
			$page['mainEntity'] = tbe_ld_ref( $work['@id'] );
		}
		$page['license'] = $work['license'];

	} elseif ( $request && in_array( $request['view'], array( 'lxx', 'lxx-book', 'lxx-chapter' ), true ) ) {
		// The Septuagint: Brenton's Greek and his English translation, both public domain (inc/septuagint.php).
		$trail[] = array( __( 'Books', 'tbe-child' ), home_url( '/bible/' ) );
		$trail[] = array( __( 'Septuagint', 'tbe-child' ), TBE_Septuagint::url() );
		$brenton = array(
			'@type' => 'Person',
			'name'  => 'Lancelot Charles Lee Brenton',
		);
		if ( 'lxx' === $request['view'] ) {
			$page['@type']      = 'CollectionPage';
			$page['mainEntity'] = tbe_ld_ref( TBE_Septuagint::url() . '#book' );
			$extra[]            = array(
				'@type'         => 'Book',
				'@id'           => TBE_Septuagint::url() . '#book',
				'name'          => 'The Septuagint',
				'alternateName' => array( 'LXX', 'Ἡ μετάφρασις τῶν Ἑβδομήκοντα' ),
				'url'           => TBE_Septuagint::url(),
				'inLanguage'    => array( 'grc', 'en' ),
				'translator'    => $brenton,
				'isBasedOn'     => 'https://ebible.org/details.php?id=grcbrent',
			);
		} else {
			$book    = $request['book'];
			$slug    = (string) $book['slug'];
			$trail[] = array( (string) $book['name'], TBE_Septuagint::url( $slug ) );
			$work    = array(
				'@type'         => 'Book',
				'@id'           => TBE_Septuagint::url( $slug ) . '#book',
				'name'          => (string) $book['name'],
				'alternateName' => array_values( array_filter( array_merge( array( (string) $book['greek'] ), array_map( static fn( $n ) => trim( (string) preg_replace( '/\s*\(.*\)$/', '', (string) $n ) ), array_filter( (array) ( $book['also_called'] ?? array() ), static fn( $n ) => ! str_contains( (string) $n, ':' ) && ! str_starts_with( (string) $n, 'Not ' ) && ! str_starts_with( (string) $n, 'The ' ) && ! str_starts_with( (string) $n, 'One ' ) ) ) ) ) ),
				'url'           => TBE_Septuagint::url( $slug ),
				'inLanguage'    => array( 'grc', 'en' ),
				'translator'    => $brenton,
				'isPartOf'      => tbe_ld_ref( TBE_Septuagint::url() . '#book' ),
			);
			if ( 'lxx-chapter' === $request['view'] ) {
				$chapter            = (int) $request['chapter'];
				$trail[]            = array( TBE_Septuagint::label( $slug, $chapter ), TBE_Septuagint::url( $slug, $chapter ) );
				$extra[]            = $work;
				$extra[]            = array(
					'@type'    => 'Chapter',
					'@id'      => TBE_Septuagint::url( $slug, $chapter ) . '#chapter',
					'name'     => TBE_Septuagint::label( $slug, $chapter ),
					'position' => $chapter,
					'isPartOf' => tbe_ld_ref( $work['@id'] ),
				);
				$page['mainEntity'] = tbe_ld_ref( TBE_Septuagint::url( $slug, $chapter ) . '#chapter' );
			} else {
				$extra[]            = $work;
				$page['mainEntity'] = tbe_ld_ref( $work['@id'] );
			}
		}
	} elseif ( $request && 'manuscripts' === $request['view'] ) {
		$page['@type']     = 'CollectionPage';
		$trail[]           = array( __( 'Manuscripts', 'tbe-child' ), TBE_Manuscripts::url() );
		$page['isBasedOn'] = tbe_ld_ref( home_url( '/#cntr-data' ) );
		$extra[]           = tbe_ld_cntr_node();

	} elseif ( $request && 'manuscript' === $request['view'] ) {
		$passage           = $request['passage'];
		$trail[]           = array( __( 'Manuscripts', 'tbe-child' ), TBE_Manuscripts::url() );
		$trail[]           = array( TBE_Manuscripts::label( $passage ), TBE_Manuscripts::url( (string) $passage['id'] ) );
		$page['about']     = tbe_ld_ref( tbe_ld_chapter_id( (string) $passage['book'], (int) $passage['ref'][0] ) );
		$page['isBasedOn'] = tbe_ld_ref( home_url( '/#cntr-data' ) );
		$page['license']   = 'https://creativecommons.org/licenses/by-sa/4.0/';
		$extra[]           = tbe_ld_cntr_node();

	} elseif ( $request && 'theology' === $request['view'] ) {
		$home          = TBE_Theology::url();
		$trail[]       = array( (string) $request['landing']['name'], $home );
		$page['@type'] = 'CollectionPage';
		$parts         = array();
		foreach ( TBE_Theology::all() as $key => $subject ) {
			$parts[] = array(
				'@type'    => 'ListItem',
				'position' => count( $parts ) + 1,
				'url'      => TBE_Theology::url( (string) $key ),
				'name'     => (string) $subject['name'],
			);
		}
		$extra[]            = array(
			'@type'           => 'ItemList',
			'@id'             => $home . '#subjects-list',
			'numberOfItems'   => count( $parts ),
			'itemListElement' => $parts,
		);
		$page['mainEntity'] = tbe_ld_ref( $home . '#subjects-list' );

	} elseif ( $request && 'theology-section' === $request['view'] ) {
		$section = $request['section'];
		$home    = TBE_Theology::url( (string) $section['id'] );
		$trail[] = array( __( 'Theological Studies', 'tbe-child' ), TBE_Theology::url() );
		$trail[] = array( (string) $section['name'], $home );
		$extra[] = array(
			'@type'       => 'DefinedTerm',
			'@id'         => $home . '#term',
			'name'        => (string) $section['name'],
			'description' => (string) $section['subtitle'],
			'url'         => $home,
		);
		$extra[] = array(
			'@type'               => 'Article',
			'@id'                 => $home . '#article',
			'headline'            => (string) $section['name'],
			'alternativeHeadline' => (string) $section['subtitle'],
			'description'         => (string) $section['description'],
			'articleSection'      => array_column( $section['questions'], 'question' ),
			'url'                 => $home,
			'inLanguage'          => 'en',
			'datePublished'       => (string) $section['updated'],
			'dateModified'        => (string) $section['updated'],
			'author'              => tbe_ld_person( 0 ),
			'publisher'           => tbe_ld_ref( tbe_ld_org_id() ),
			'about'               => tbe_ld_ref( $home . '#term' ),
			'mainEntityOfPage'    => tbe_ld_ref( $page_id ),
		);

		$page['mainEntity'] = tbe_ld_ref( $home . '#article' );

	} elseif ( $request && in_array( $request['view'], array( 'hub', 'hub-topic' ), true ) ) {
		$hub     = $request['hub'];
		$home    = TBE_Hubs::url( (string) $hub['id'] );
		$trail[] = array( __( 'Theological Studies', 'tbe-child' ), TBE_Theology::url() );
		$trail[] = array( (string) $hub['name'], $home );
		$term    = array(
			'@type'         => 'DefinedTerm',
			'@id'           => $home . '#term',
			'name'          => (string) $hub['name'],
			'alternateName' => array_values( array_filter( array( (string) ( $hub['academic'] ?? '' ), (string) ( $hub['also'] ?? '' ) ) ) ),
			'description'   => (string) $hub['subtitle'],
			'url'           => $home,
		);
		$extra[] = $term;
		if ( 'hub' === $request['view'] ) {
			$page['@type'] = 'CollectionPage';
			$page['about'] = tbe_ld_ref( $term['@id'] );
			$parts         = array();
			foreach ( TBE_Hubs::topics( (string) $hub['id'] ) as $key => $study ) {
				$parts[] = array(
					'@type'    => 'ListItem',
					'position' => count( $parts ) + 1,
					'url'      => TBE_Hubs::url( (string) $hub['id'], (string) $key ),
					'name'     => (string) $study['title'],
				);
			}
			$extra[]            = array(
				'@type'           => 'ItemList',
				'@id'             => $home . '#studies-list',
				'numberOfItems'   => count( $parts ),
				'itemListElement' => $parts,
			);
			$page['mainEntity'] = tbe_ld_ref( $home . '#studies-list' );
		} else {
			$topic    = $request['topic'];
			$address  = TBE_Hubs::url( (string) $hub['id'], (string) $topic['id'] );
			$trail[]  = array( (string) $topic['title'], $address );
			$chapters = array();
			foreach ( (array) $topic['passages'] as $ref ) {
				$p = TBE_Bible::parse_reference( (string) $ref );
				if ( $p ) {
					$chapters[ $p['book'] . $p['chapter'] ] = tbe_ld_ref( tbe_ld_chapter_id( $p['book'], $p['chapter'] ) );
				}
			}
			$extra[]            = array(
				'@type'               => 'Article',
				'@id'                 => $address . '#article',
				'headline'            => (string) $topic['title'],
				'alternativeHeadline' => (string) $topic['question'],
				'description'         => (string) $topic['summary'],
				'url'                 => $address,
				'inLanguage'          => 'en',
				'datePublished'       => (string) $topic['updated'],
				'dateModified'        => (string) $topic['updated'],
				'author'              => tbe_ld_person( 0 ),
				'publisher'           => tbe_ld_ref( tbe_ld_org_id() ),
				'about'               => array_merge( array( tbe_ld_ref( $term['@id'] ) ), array_values( $chapters ) ),
				'mainEntityOfPage'    => tbe_ld_ref( $page_id ),
			);
			$page['mainEntity'] = tbe_ld_ref( $address . '#article' );
		}
	} elseif ( $request && in_array( $request['view'], array( 'witnesses', 'witness' ), true ) ) {
		$trail[] = array( __( 'Manuscripts', 'tbe-child' ), TBE_Manuscripts::url() );
		$trail[] = array( __( 'The manuscripts themselves', 'tbe-child' ), TBE_Witnesses::url() );
		if ( 'witnesses' === $request['view'] ) {
			$page['@type'] = 'CollectionPage';
		} else {
			$witness            = $request['witness'];
			$trail[]            = array( (string) $witness['name'], TBE_Witnesses::url( (string) $witness['id'] ) );
			$page['mainEntity'] = array(
				'@type'          => 'Manuscript',
				'@id'            => TBE_Witnesses::url( (string) $witness['id'] ) . '#manuscript',
				'name'           => (string) $witness['name'],
				'material'       => (string) $witness['material'],
				// The date is an estimate in words, which dateCreated does not take.
				'description'    => $witness['date'] . '. ' . $witness['contents'],
				'holdingArchive' => array_map(
					static fn( $place ) => array(
						'@type' => 'ArchiveOrganization',
						'name'  => (string) $place['place'],
					),
					$witness['kept']
				),
			);
		}
	} elseif ( $request && in_array( $request['view'], array( 'difficulties', 'prophecies', 'lost-books' ), true ) ) {
		[ $class, $list ] = array(
			'difficulties' => array( 'TBE_Difficulties', __( 'Biblical difficulties', 'tbe-child' ) ),
			'prophecies'   => array( 'TBE_Prophecies', __( 'Messianic prophecies', 'tbe-child' ) ),
			'lost-books'   => array( 'TBE_Lost', __( 'Lost books', 'tbe-child' ) ),
		)[ $request['view'] ];
		$trail[]          = array( $list, $class::url() );
		$parts            = array();
		foreach ( array_values( $class::all() ) as $i => $each ) {
			$parts[] = array(
				'@type'    => 'ListItem',
				'position' => $i + 1,
				'name'     => (string) $each['title'],
				'url'      => $class::url( (string) $each['id'] ),
			);
		}
		$page['@type']      = 'CollectionPage';
		$page['mainEntity'] = array(
			'@type'           => 'ItemList',
			'numberOfItems'   => count( $parts ),
			'itemListElement' => $parts,
		);
	} elseif ( $request && in_array( $request['view'], array( 'councils', 'creeds', 'movements', 'doctrine', 'fathers', 'authors', 'canon', 'second-temple' ), true ) ) {
		$list    = 'doctrine' === $request['view'] ? 'timeline' : $request['view'];
		$trail[] = array( TBE_History::names()[ $list ], TBE_History::url( $list ) );
		$parts   = array();
		foreach ( array_values( TBE_History::all( $list ) ) as $i => $each ) {
			$parts[] = array(
				'@type'    => 'ListItem',
				'position' => $i + 1,
				'name'     => (string) $each['title'],
				'url'      => TBE_History::url( $list, (string) $each['id'] ),
			);
		}
		$page['@type']      = 'CollectionPage';
		$page['mainEntity'] = array(
			'@type'           => 'ItemList',
			'numberOfItems'   => count( $parts ),
			'itemListElement' => $parts,
		);
	} elseif ( $request && in_array( $request['view'], array( 'difficulty', 'comparison', 'narrative', 'prophecy', 'council', 'movement', 'father', 'author' ), true ) ) {
		// One article on several passages, on one verse in several texts, or on one narrative in several writers.
		$each = $request[ $request['view'] ];
		if ( 'comparison' === $request['view'] ) {
			$address = TBE_Comparisons::url( (string) $each['id'] );
			$above   = array( __( 'Manuscripts', 'tbe-child' ), TBE_Manuscripts::url() );
			$name    = TBE_Comparisons::label( $each );
			$refs    = array( $each['ref'] );
		} elseif ( 'narrative' === $request['view'] ) {
			$address = TBE_Gospels::url( (string) $each['id'] );
			$above   = array( __( 'Gospel parallels', 'tbe-child' ), TBE_Gospels::url() );
			$name    = (string) $each['title'];
			$refs    = TBE_Gospel_Tools::refs( $each );
		} elseif ( isset( TBE_History::PAGES[ $request['view'] ] ) ) {
			$list    = TBE_History::PAGES[ $request['view'] ];
			$address = TBE_History::url( $list, (string) $each['id'] );
			$above   = array( TBE_History::names()[ $list ], TBE_History::url( $list ) );
			$name    = (string) $each['title'];
			$refs    = $each['passages'];
		} elseif ( 'prophecy' === $request['view'] ) {
			$address = TBE_Prophecies::url( (string) $each['id'] );
			$above   = array( __( 'Messianic prophecies', 'tbe-child' ), TBE_Prophecies::url() );
			$name    = (string) $each['title'];
			$refs    = TBE_Prophecies::refs( $each );
		} else {
			$address = TBE_Difficulties::url( (string) $each['id'] );
			$above   = array( __( 'Biblical difficulties', 'tbe-child' ), TBE_Difficulties::url() );
			$name    = (string) $each['title'];
			$refs    = TBE_Difficulties::refs( $each );
		}
		$trail[]  = $above;
		$trail[]  = array( $name, $address );
		$chapters = array();
		foreach ( $refs as $ref ) {
			$p = TBE_Bible::parse_reference( (string) $ref );
			if ( $p ) {
				$chapters[ $p['book'] . $p['chapter'] ] = tbe_ld_ref( tbe_ld_chapter_id( $p['book'], $p['chapter'] ) );
			}
		}
		$extra[]            = array(
			'@type'            => 'Article',
			'@id'              => $address . '#article',
			'headline'         => (string) $each['title'],
			'description'      => (string) $each['summary'],
			'url'              => $address,
			'inLanguage'       => 'en',
			'datePublished'    => (string) $each['updated'],
			'dateModified'     => (string) $each['updated'],
			'author'           => tbe_ld_person( 0 ),
			'publisher'        => tbe_ld_ref( tbe_ld_org_id() ),
			'about'            => array_values( $chapters ),
			'mainEntityOfPage' => tbe_ld_ref( $page_id ),
		);
		$page['mainEntity'] = tbe_ld_ref( $address . '#article' );
	} elseif ( $request && in_array( $request['view'], array( 'evidence', 'evidence-page' ), true ) ) {
		$trail[] = array( __( 'Evidence database', 'tbe-child' ), TBE_Evidence::url() );
		if ( 'evidence' === $request['view'] ) {
			$parts = array();
			foreach ( array_values( TBE_Evidence::all() ) as $i => $each ) {
				$parts[] = array(
					'@type'    => 'ListItem',
					'position' => $i + 1,
					'name'     => (string) $each['statement'],
					'url'      => TBE_Evidence::url( (string) $each['id'] ),
				);
			}
			$page['@type']      = 'CollectionPage';
			$page['mainEntity'] = array(
				'@type'           => 'ItemList',
				'numberOfItems'   => count( $parts ),
				'itemListElement' => $parts,
			);
		} else {
			$each     = $request['proposition'];
			$address  = TBE_Evidence::url( (string) $each['id'] );
			$trail[]  = array( (string) $each['title'], $address );
			$chapters = array();
			foreach ( TBE_Evidence::refs( $each ) as $ref ) {
				$p = TBE_Bible::parse_reference( (string) $ref );
				if ( $p ) {
					$chapters[ $p['book'] . $p['chapter'] ] = tbe_ld_ref( tbe_ld_chapter_id( $p['book'], $p['chapter'] ) );
				}
			}
			$extra[]            = array(
				'@type'               => 'Article',
				'@id'                 => $address . '#article',
				'headline'            => (string) $each['title'],
				'alternativeHeadline' => (string) $each['statement'],
				'description'         => (string) $each['summary'],
				'url'                 => $address,
				'inLanguage'          => 'en',
				'datePublished'       => (string) $each['updated'],
				'dateModified'        => (string) $each['updated'],
				'author'              => tbe_ld_person( 0 ),
				'publisher'           => tbe_ld_ref( tbe_ld_org_id() ),
				'about'               => array_values( $chapters ),
				'mainEntityOfPage'    => tbe_ld_ref( $page_id ),
			);
			$page['mainEntity'] = tbe_ld_ref( $address . '#article' );
		}
	} elseif ( $request && 'concordance' === $request['view'] ) {
		$trail[] = array( __( 'Concordance', 'tbe-child' ), TBE_Concordance::url() );
	} elseif ( $request && 'word-frequency' === $request['view'] ) {
		$trail[] = array( __( 'Word frequency', 'tbe-child' ), tbe_frequency_url() );
	} elseif ( $request && in_array( $request['view'], array( 'graph', 'graph-node' ), true ) ) {
		$trail[] = array( __( 'Knowledge Graph', 'tbe-child' ), TBE_Graph::url() );
		if ( 'graph-node' === $request['view'] ) {
			$trail[] = array( (string) $request['node']['title'], TBE_Graph::url( (string) $request['node']['type'], (string) $request['node']['id'] ) );
		}
		$page['@type'] = 'CollectionPage';
	} elseif ( $request && in_array( $request['view'], array( 'plans', 'plan' ), true ) ) {
		$trail[]       = array( __( 'Reading plans', 'tbe-child' ), TBE_Plans::url() );
		$page['@type'] = 'CollectionPage';
		$rows          = array();
		if ( 'plan' === $request['view'] ) {
			$plan    = $request['plan'];
			$trail[] = array( (string) $plan['title'], TBE_Plans::url( (string) $plan['id'] ) );
			foreach ( $plan['readings'] as $i => $reading ) {
				$rows[] = array( $reading['title'] . ': ' . implode( '; ', $reading['refs'] ), TBE_Plans::url( (string) $plan['id'] ) . '#r' . ( $i + 1 ) );
			}
		} else {
			foreach ( TBE_Plans::all() as $id => $plan ) {
				$rows[] = array( (string) $plan['title'], TBE_Plans::url( (string) $id ) );
			}
		}
		$page['mainEntity'] = array(
			'@type'           => 'ItemList',
			'numberOfItems'   => count( $rows ),
			'itemListElement' => array_map(
				static fn( $row, $i ) => array(
					'@type'    => 'ListItem',
					'position' => $i + 1,
					'name'     => $row[0],
					'url'      => $row[1],
				),
				$rows,
				array_keys( $rows )
			),
		);
	} elseif ( $request && in_array( $request['view'], array( 'notebook', 'notebook-shared' ), true ) ) {
		$trail[] = array( __( 'My notebook', 'tbe-child' ), tbe_notebook_url() );
	} elseif ( $request && 'api' === $request['view'] ) {
		$trail[] = array( __( 'Research API', 'tbe-child' ), tbe_api_docs_url() );
	} elseif ( $request && in_array( $request['view'], array( 'atlas', 'atlas-journey' ), true ) ) {
		$trail[] = array( __( 'Biblical Atlas', 'tbe-child' ), TBE_Atlas::url() );
		if ( 'atlas-journey' === $request['view'] ) {
			$trail[] = array( (string) $request['journey']['title'], TBE_Atlas::url( (string) $request['journey']['id'] ) );
		} else {
			$page['@type'] = 'CollectionPage';
		}
	} elseif ( $request && in_array( $request['view'], array( 'genealogy', 'genealogy-person' ), true ) ) {
		$trail[] = array( __( 'Genealogy Explorer', 'tbe-child' ), TBE_Genealogy::url() );
		if ( 'genealogy-person' === $request['view'] ) {
			/* translators: %s: name of a person or people */
			$trail[] = array( sprintf( __( 'The family of %s', 'tbe-child' ), (string) $request['person']['n'] ), TBE_Genealogy::url( (string) $request['person']['id'] ) );

			$page['about'] = tbe_ld_ref( TBE_Encyclopedia::url( (string) $request['person']['id'] ) . '#term' );
		} else {
			$page['@type'] = 'CollectionPage';
		}
	} elseif ( $request && 'chronology' === $request['view'] ) {
		$trail[] = array( __( 'Bible Chronology', 'tbe-child' ), TBE_Chronology::url() );
	} elseif ( $request && str_starts_with( $request['view'], 'encyclopedia' ) ) {
		$set     = TBE_Encyclopedia::url();
		$trail[] = array( __( 'Biblical Encyclopedia', 'tbe-child' ), $set );
		if ( 'encyclopedia-entry' === $request['view'] ) {
			$entry   = (array) $request['entry'];
			$address = TBE_Encyclopedia::url( (string) $entry['slug'] );
			$trail[] = array( (string) $entry['n'], $address );
			$extra[] = array(
				'@type'            => 'DefinedTerm',
				'@id'              => $address . '#term',
				'name'             => (string) $entry['n'],
				'description'      => tbe_seo_route_description( $request ),
				'url'              => $address,
				'inDefinedTermSet' => array(
					'@type' => 'DefinedTermSet',
					'@id'   => $set . '#set',
					'name'  => __( 'Biblical Encyclopedia', 'tbe-child' ),
					'url'   => $set,
				),
			);

			$page['mainEntity'] = tbe_ld_ref( $address . '#term' );
		} else {
			$page['@type'] = 'CollectionPage';
			if ( 'encyclopedia-letter' === $request['view'] ) {
				$trail[] = array( strtoupper( (string) $request['letter'] ), TBE_Encyclopedia::url( (string) $request['letter'] ) );
			} elseif ( 'encyclopedia-name' === $request['view'] ) {
				$trail[] = array( (string) $request['name'], TBE_Encyclopedia::url( TBE_Encyclopedia::slug( (string) $request['name'] ) ) );
			}
		}
	} elseif ( $request && 'compare' === $request['view'] ) {
		$trail[] = array( __( 'Compare passages', 'tbe-child' ), tbe_compare_url() );
	} elseif ( $request && 'passage' === $request['view'] ) {
		$slug    = (string) $request['book']['slug'];
		$chapter = (int) $request['chapter'];
		$trail[] = array( __( 'Books', 'tbe-child' ), home_url( '/bible/' ) );
		$trail[] = array( (string) $request['book']['name'], TBE_Bible::url( $slug ) );
		$trail[] = array( TBE_Bible::label( $slug, $chapter ), TBE_Bible::url( $slug, $chapter ) );
		$trail[] = array( TBE_Passage::label( $request['passage'] ), TBE_Passage::url( $request['passage'] ) );

		$page['about'] = tbe_ld_ref( tbe_ld_chapter_id( $slug, $chapter ) );
	} elseif ( $request && 'questions' === $request['view'] ) {
		$page['@type'] = 'CollectionPage';
		$trail[]       = array( __( 'Questions index', 'tbe-child' ), TBE_Questions::url() );
	} elseif ( $request && in_array( $request['view'], array( 'words', 'words-page' ), true ) ) {
		$page['@type'] = 'CollectionPage';
		$trail[]       = array( __( 'The Words of Jesus', 'tbe-child' ), TBE_Words::url() );
		if ( 'words-page' === $request['view'] ) {
			$trail[]       = array( TBE_Words::name( (string) $request['page'] ), TBE_Words::url( (string) $request['page'] ) );
			$page['about'] = array();
			foreach ( TBE_Words::units( (string) $request['page'] ) as [ $book, $unit ] ) {
				$page['about'][ $book . $unit['c'] ] = tbe_ld_ref( tbe_ld_chapter_id( $book, (int) $unit['c'] ) );
			}
			$page['about'] = array_values( $page['about'] );
		}
	} elseif ( $request && 'gospels' === $request['view'] ) {
		$page['@type'] = 'CollectionPage';
		$trail[]       = array( __( 'Gospel parallels', 'tbe-child' ), TBE_Gospels::url() );

	} elseif ( $request && 'gospel' === $request['view'] ) {
		$passage       = $request['passage'];
		$trail[]       = array( __( 'Gospel parallels', 'tbe-child' ), TBE_Gospels::url() );
		$trail[]       = array( (string) $passage['title'], TBE_Gospels::url( (string) $passage['id'] ) );
		$page['about'] = array();
		foreach ( TBE_Gospels::books_of( $passage ) as $book ) {
			$first = $passage['refs'][ $book ]['ranges'][0] ?? null;
			if ( $first ) {
				$page['about'][] = tbe_ld_ref( tbe_ld_chapter_id( $book, (int) $first[0] ) );
			}
		}
	} elseif ( is_singular( 'tbe_commentary' ) ) {
		$entry              = get_queried_object();
		$trail[]            = array( __( 'Commentary', 'tbe-child' ), home_url( '/commentary/' ) );
		$trail[]            = array( get_the_title( $entry ), get_permalink( $entry ) );
		$notes              = tbe_ld_note_nodes( $entry );
		$extra              = array_merge( $extra, $notes );
		$page['mainEntity'] = tbe_ld_ref( $notes[0]['@id'] );
		$page['@type']      = 'ItemPage';
		// The FAQ the entry shows, and the parts of the page read aloud (0.10.8).
		if ( function_exists( 'tbe_article_ld' ) ) {
			$article_ld = tbe_article_ld( $entry, $url, $page_id );
			$extra      = array_merge( $extra, $article_ld['nodes'] );
			if ( $article_ld['speakable'] ) {
				$page['speakable'] = array(
					'@type'       => 'SpeakableSpecification',
					'cssSelector' => $article_ld['speakable'],
				);
			}
		}
		$book = (string) get_post_meta( $entry->ID, 'tbe_book', true );
		if ( $book ) {
			[ $bn ]  = tbe_ld_book_node( TBE_Bible::book( $book ) );
			$extra[] = tbe_ld_bible_node();
			$extra[] = $bn;
			$ch      = (int) get_post_meta( $entry->ID, 'tbe_chapter', true );
			if ( $ch ) {
				$extra[] = array(
					'@type'    => 'Chapter',
					'@id'      => tbe_ld_chapter_id( $book, $ch ),
					'name'     => TBE_Bible::label( $book, $ch ),
					'url'      => TBE_Bible::url( $book, $ch ),
					'position' => $ch,
					'isPartOf' => tbe_ld_ref( tbe_ld_book_id( $book ) ),
				);
				$vs      = (int) get_post_meta( $entry->ID, 'tbe_vstart', true );
				$ve      = max( $vs, (int) get_post_meta( $entry->ID, 'tbe_vend', true ) );
				if ( $vs ) {
					foreach ( TBE_Bible::chapter( $book, $ch ) ?: array() as $verse ) {
						if ( $verse['n'] >= $vs && $verse['n'] <= min( $ve, $vs + 40 ) ) {
							$extra[] = array(
								'@type'      => 'Quotation',
								'@id'        => TBE_Bible::url( $book, $ch ) . '#v' . (int) $verse['n'],
								'url'        => TBE_Bible::url( $book, $ch ) . '#v' . (int) $verse['n'],
								'position'   => (int) $verse['n'],
								'text'       => preg_replace( '/\s+/u', ' ', (string) $verse['t'] ),
								'inLanguage' => 'en',
								'isPartOf'   => tbe_ld_ref( tbe_ld_chapter_id( $book, $ch ) ),
							);
						}
					}
				}
			}
		}
	} elseif ( is_post_type_archive( 'tbe_commentary' ) || is_tag() || is_tax( array( 'tbe_section', 'tbe_type' ) ) ) {
		$page['@type'] = 'CollectionPage';
		$trail[]       = array( __( 'Commentary', 'tbe-child' ), home_url( '/commentary/' ) );
		global $wp_query;
		if ( is_tax() || is_tag() ) {
			$obj     = get_queried_object();
			$trail[] = array( $obj->name, $url );
		}
		$extra[]            = tbe_ld_post_list( $url . '#notes', (array) $wp_query->posts, 'Commentary' );
		$page['mainEntity'] = tbe_ld_ref( $url . '#notes' );

	} elseif ( is_post_type_archive( 'tbe_term' ) ) {
		$page['@type'] = 'CollectionPage';
		$trail[]       = array( __( 'Index', 'tbe-child' ), home_url( '/glossary/' ) );
		$terms         = tbe_glossary_terms();
		$set           = array(
			'@type'          => 'DefinedTermSet',
			'@id'            => tbe_ld_terms_set_id(),
			'name'           => 'Glossary',
			'url'            => home_url( '/glossary/' ),
			'hasDefinedTerm' => array_map( static fn( $t ) => tbe_ld_ref( $t['url'] . '#term' ), $terms ),
		);
		$extra[]       = $set;
		foreach ( $terms as $term ) {
			$extra[] = tbe_ld_term_node( $term );
		}
		$page['mainEntity'] = tbe_ld_ref( tbe_ld_terms_set_id() );

	} elseif ( is_singular( 'tbe_term' ) ) {
		$post          = get_queried_object();
		$trail[]       = array( __( 'Index', 'tbe-child' ), home_url( '/glossary/' ) );
		$trail[]       = array( get_the_title( $post ), get_permalink( $post ) );
		$page['@type'] = 'ItemPage';
		$extra[]       = array(
			'@type' => 'DefinedTermSet',
			'@id'   => tbe_ld_terms_set_id(),
			'name'  => 'Glossary',
			'url'   => home_url( '/glossary/' ),
		);
		foreach ( tbe_glossary_terms() as $term ) {
			if ( (int) $term['id'] === (int) $post->ID ) {
				$extra[]            = tbe_ld_term_node( $term );
				$page['mainEntity'] = tbe_ld_ref( $term['url'] . '#term' );
			}
		}
	} elseif ( is_front_page() ) {
		$page['@type']      = 'CollectionPage';
		$posts              = get_posts(
			array(
				'post_type'   => 'tbe_commentary',
				'post_status' => 'publish',
				'numberposts' => 6,
			)
		);
		$extra[]            = tbe_ld_post_list( $url . '#latest', $posts, 'Latest commentary' );
		$page['mainEntity'] = tbe_ld_ref( $url . '#latest' );
		$page['about']      = tbe_ld_ref( tbe_ld_bible_id() );
		$extra[]            = tbe_ld_bible_node();
	}

	$chrome          = tbe_ld_chrome_nodes( $page_id );
	$page['hasPart'] = array( tbe_ld_ref( $page_id . '-header' ), tbe_ld_ref( $page_id . '-footer' ) );

	// The sections the contents box lists, as parts of the page with their anchors (inc/toc.php).
	if ( is_singular() && function_exists( 'tbe_toc_sections' ) && get_queried_object() instanceof WP_Post ) {
		$base = (string) get_permalink( get_queried_object() );
		foreach ( tbe_toc_sections( get_queried_object() ) as $section ) {
			$sid               = $base . '#' . $section[0];
			$extra[]           = array(
				'@type'    => 'WebPageElement',
				'@id'      => $sid,
				'name'     => $section[1],
				'url'      => $sid,
				'isPartOf' => tbe_ld_ref( $page_id ),
			);
			$page['hasPart'][] = tbe_ld_ref( $sid );
		}
	}
	$page['significantLink'] = $page['significantLink'] ?? array_map( static fn( $n ) => $n['url'], array_filter( $chrome, static fn( $n ) => 'SiteNavigationElement' === $n['@type'] ) );

	// Any glossary term mentioned by a note must be defined in the graph, with its term set.
	$mentioned = array();
	foreach ( array_merge( $extra, array( $page ) ) as $node ) {
		foreach ( (array) ( $node['mentions'] ?? array() ) as $m ) {
			$mentioned[ $m['@id'] ] = true;
		}
	}
	if ( $mentioned ) {
		foreach ( tbe_glossary_terms() as $term ) {
			if ( isset( $mentioned[ $term['url'] . '#term' ] ) ) {
				$extra[] = tbe_ld_term_node( $term );
			}
		}
		$extra[] = array(
			'@type' => 'DefinedTermSet',
			'@id'   => tbe_ld_terms_set_id(),
			'name'  => 'Glossary',
			'url'   => home_url( '/glossary/' ),
		);
	}

	if ( function_exists( 'tbe_publishing_graph' ) && is_singular() && get_queried_object() instanceof WP_Post ) {
		tbe_publishing_graph( $page, $extra, get_queried_object() );
	}

	$picture = tbe_featured_ld();
	if ( $picture ) {
		$page['primaryImageOfPage'] = $picture;
	}

	$nodes[] = $page;
	$nodes[] = tbe_ld_breadcrumb( $url . '#webpage', $trail );
	$nodes   = array_merge( $nodes, $chrome, $extra );

	// De-duplicate nodes by @id (first definition wins; later ones with extra detail are merged).
	$by_id = array();
	$out   = array();
	foreach ( $nodes as $node ) {
		if ( isset( $node['@id'] ) ) {
			if ( isset( $by_id[ $node['@id'] ] ) ) {
				$out[ $by_id[ $node['@id'] ] ] = array_merge( $node, $out[ $by_id[ $node['@id'] ] ] );
				continue;
			}
			$by_id[ $node['@id'] ] = count( $out );
		}
		$out[] = $node;
	}
	return array(
		'@context' => 'https://schema.org',
		'@graph'   => tbe_ld_one_author( array_values( $out ) ),
	);
}

add_action(
	'wp_footer',
	static function () {
		if ( ! tbe_setting( 'schema' ) || is_admin() || is_feed() ) {
			return;
		}
		$graph = tbe_ld_graph();
		echo '<script type="application/ld+json">' . wp_json_encode( $graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	},
	99
);

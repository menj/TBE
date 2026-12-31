<?php
/**
 * Server-side rendering of the reader: books, chapters, verse-by-verse text with commentary
 * boxes under the verses they discuss, introductions, search and the index.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

/** Render whichever view the current URL asks for. */
function tbe_render_reader(): string {
	$request = tbe_request();
	return $request ? tbe_featured_banner() . tbe_featured_tiles( tbe_render_view( $request ) ) : '';
}

/**
 * The view a request asks for.
 *
 * @param array<string,mixed> $request What tbe_request() answers.
 */
function tbe_render_view( array $request ): string {
	switch ( $request['view'] ) {
		case 'books':
			return tbe_view_books();
		case 'book':
			return tbe_view_book( $request['book'] );
		case 'chapter':
			return tbe_view_chapter( $request['book'], $request['chapter'] );
		case 'interlinear':
			return tbe_view_interlinear( $request['book'], $request['chapter'] );
		case 'search':
			return tbe_view_search( $request );
		case 'index':
			return tbe_view_index();
		case 'interlinear-index':
			return tbe_view_interlinear_index();
		case 'credits':
			return tbe_view_credits();
		case 'manuscripts':
			return tbe_view_manuscripts();
		case 'manuscripts-hebrew':
			return tbe_view_manuscripts_hebrew();
		case 'which-bible':
			return tbe_view_which_bible();
		case 'sitemap':
			return tbe_view_site_map();
		case 'lexicon':
			return tbe_view_lexicon();
		case 'lexicon-frequency':
			return tbe_view_lexicon_frequency();
		case 'lexicon-letter':
			return tbe_view_lexicon_letter( $request['lang'], $request['letter'] );
		case 'lexicon-entry':
			return tbe_view_lexicon_entry( $request['entry'] );
		case 'manuscript':
			return tbe_view_manuscript_passage( $request['passage'] );
		case 'hub':
			return tbe_view_hub( $request['hub'] );
		case 'theology':
			return tbe_view_theology( $request['landing'] );
		case 'theology-section':
			return tbe_view_theology_section( $request['section'] );
		case 'hub-topic':
			return tbe_view_hub_topic( $request['hub'], $request['topic'] );
		case 'evidence':
			return tbe_view_evidence( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filters, each checked in tbe_evidence_query().
		case 'compare':
			return tbe_view_compare( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only choices, each checked in inc/compare.php.
		case 'concordance':
			return tbe_view_concordance( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only choices, each checked in inc/filters.php.
		case 'word-frequency':
			return tbe_view_word_frequency( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only choices, each checked in inc/filters.php.
		case 'graph':
			return tbe_view_graph( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only choices, each checked in inc/filters.php.
		case 'graph-node':
			return tbe_view_graph_node( (array) $request['node'] );
		case 'plans':
			return tbe_view_plans();
		case 'plan':
			return tbe_view_plan( (array) $request['plan'] );
		case 'notebook':
			return tbe_view_notebook();
		case 'notebook-shared':
			return tbe_view_notebook_shared();
		case 'api':
			return tbe_view_api();
		case 'atlas':
			return tbe_view_atlas( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only choices, each checked in inc/filters.php.
		case 'atlas-journey':
			return tbe_view_atlas_journey( (array) $request['journey'] );
		case 'genealogy':
			return tbe_view_genealogy( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only choices, each checked in inc/filters.php.
		case 'genealogy-person':
			return tbe_view_genealogy_person( (array) $request['person'] );
		case 'chronology':
			return tbe_view_chronology( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only choices, each checked in inc/filters.php.
		case 'encyclopedia':
			return tbe_view_encyclopedia( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only choices, each checked in inc/filters.php.
		case 'encyclopedia-letter':
			return tbe_view_encyclopedia_letter( (string) $request['letter'] );
		case 'encyclopedia-name':
			return tbe_view_encyclopedia_name( (string) $request['name'], (array) $request['rows'] );
		case 'encyclopedia-entry':
			return tbe_view_encyclopedia_entry( (array) $request['entry'] );
		case 'passage':
			return tbe_view_passage( $request['passage'], $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the translations to show, checked in TBE_Translations::asked().
		case 'difficulties':
			return tbe_view_difficulties( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filters, each checked in tbe_difficulties_query().
		case 'difficulty':
			return tbe_view_difficulty( $request['difficulty'] );
		case 'prophecies':
			return tbe_view_prophecies( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filters, each checked in tbe_prophecies_query().
		case 'councils':
			return tbe_view_councils( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filters, each checked in the view.
		case 'council':
			return tbe_view_council( $request['council'] );
		case 'creeds':
			return tbe_view_creeds();
		case 'movements':
			return tbe_view_movements( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filters, each checked in the view.
		case 'movement':
			return tbe_view_movement( $request['movement'] );
		case 'authors':
			return tbe_view_authors( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filters, each checked in the view.
		case 'author':
			return tbe_view_author( $request['author'] );
		case 'canon':
			return tbe_view_canon( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filters, each checked in the view.
		case 'second-temple':
			return tbe_view_second_temple( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filters, each checked in the view.
		case 'fathers':
			return tbe_view_fathers( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filters, each checked in the view.
		case 'father':
			return tbe_view_father( $request['father'] );
		case 'doctrine':
			return tbe_view_doctrine( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filters, each checked in the view.
		case 'lost-books':
			return tbe_view_lost_books( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filters, each checked in tbe_lost_query().
		case 'prophecy':
			return tbe_view_prophecy( $request['prophecy'] );
		case 'witnesses':
			return tbe_view_witnesses();
		case 'witness':
			return tbe_view_witness( $request['witness'] );
		case 'comparison':
			return tbe_view_comparison( $request['comparison'] );
		case 'evidence-page':
			return tbe_view_evidence_page( $request['proposition'] );
		case 'questions':
			return tbe_view_questions( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filters, each checked in tbe_evidence_query().
		case 'words':
			return tbe_view_words( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filters, each checked in tbe_words_query().
		case 'words-page':
			return tbe_view_words_page( (string) $request['page'] );
		case 'gospels':
			return tbe_view_gospels();
		case 'gospel':
			return tbe_view_gospel_passage( $request['passage'], $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only choices, each checked in TBE_Gospel_Tools.
		case 'narrative':
			return tbe_view_narrative( $request['narrative'] );
		case 'further-book':
			return tbe_view_further_book( $request['book'] );
		case 'further-chapter':
			return tbe_view_further_chapter( $request['book'], $request['chapter'] );
		case 'lxx':
			return tbe_view_lxx_index();
		case 'lxx-book':
			return tbe_view_lxx_book( $request['book'] );
		case 'lxx-chapter':
			return tbe_view_lxx_chapter( $request['book'], $request['chapter'] );
		default:
			return tbe_view_missing();
	}
}

/**
 * The Polyglot Bible of the Creation story (Genesis 1:1 to 2:3): a word-by-word table of the Masoretic Hebrew, the
 * Samaritan Pentateuch, the Ge'ez, Targum Onkelos, the Syriac Peshitta and the Greek, each with a transliteration
 * in Hebrew letters, supplied by the owner as assets/pdf/polyglot-creation-story.pdf (0.10.26). Shown on the
 * reading and interlinear pages of Genesis 1 and 2.
 */
function tbe_polyglot_note( string $slug, int $chapter ): string {
	if ( 'genesis' !== $slug || $chapter > 2 ) {
		return '';
	}
	$url = get_stylesheet_directory_uri() . '/assets/pdf/polyglot-creation-story.pdf';
	return '<aside class="tbe-notice tbe-polyglot"><p><strong>' . esc_html__( 'Polyglot Bible: the Creation story', 'tbe-child' ) . '</strong> ' . esc_html__( 'Genesis 1:1 to 2:3 word by word in six versions side by side: the Masoretic Hebrew, the Samaritan Pentateuch, the Ge’ez, Targum Onkelos, the Syriac Peshitta and the Greek Septuagint, each with a transliteration in Hebrew letters.', 'tbe-child' ) . ' <a class="tbe-btn tbe-btn--solid" href="' . esc_url( $url ) . '">' . esc_html__( 'Open the Polyglot (PDF, 41 pages)', 'tbe-child' ) . '</a></p></aside>';
}

function tbe_view_missing(): string {
	return '<div class="tbe-reader"><h1 class="tbe-title">' . esc_html__( 'Passage not found', 'tbe-child' ) . '</h1><p>'
		. sprintf(
			/* translators: %s: link to book list */
			esc_html__( 'That book or chapter does not exist. Try the %s.', 'tbe-child' ),
			'<a href="' . esc_url( TBE_Bible::url() ) . '">' . esc_html__( 'list of books', 'tbe-child' ) . '</a>'
		) . '</p></div>';
}

/** The Jewish name of a book, set beneath its title: the Hebrew and its transliteration. Empty for New Testament books. */
function tbe_book_subtitle( array $book ): string {
	$name = TBE_Bible::jewish_name( $book['slug'] );
	if ( ! $name ) {
		return '';
	}
	return '<p class="tbe-title-sub"><span class="tbe-title-sub__he" lang="he" dir="rtl">' . esc_html( (string) $name['he'] ) . '</span><span class="tbe-title-sub__tr">' . esc_html( (string) $name['tr'] ) . '</span></p>';
}

/** Sources: the credits for everything the site draws on, including each bundled commentary pack, and further resources. */
function tbe_view_credits(): string {
	$out  = '<div class="tbe-reader tbe-credits">';
	$out .= '<h1 class="tbe-title">' . esc_html__( 'Sources', 'tbe-child' ) . '</h1>';

	$out .= '<h2 class="tbe-ornament">' . esc_html__( 'Scripture', 'tbe-child' ) . '</h2><p>' . esc_html( (string) tbe_setting( 'copyright' ) ) . '</p>';

	$out .= '<h2 class="tbe-ornament">' . esc_html__( 'Septuagint', 'tbe-child' ) . '</h2><p>' . wp_kses_post( sprintf( /* translators: 1: link to the Septuagint on this site, 2: link to the Greek text, 3: link to the English translation */ __( 'The %1$s is the Greek text printed by Sir Lancelot Brenton and his English translation, The Septuagint Version of the Old Testament (1844), both in the public domain, from eBible.org (%2$s and %3$s).', 'tbe-child' ), '<a href="' . esc_url( TBE_Septuagint::url() ) . '">' . esc_html__( 'Septuagint', 'tbe-child' ) . '</a>', '<a href="https://ebible.org/details.php?id=grcbrent" rel="noopener">' . esc_html__( 'Greek', 'tbe-child' ) . '</a>', '<a href="https://ebible.org/details.php?id=eng-Brenton" rel="noopener">' . esc_html__( 'English', 'tbe-child' ) . '</a>' ) ) . '</p>';

	$out .= '<h2 class="tbe-ornament">' . esc_html__( 'Canons', 'tbe-child' ) . '</h2><p>'
		. wp_kses_post( sprintf( /* translators: %s: link */ __( 'The lists of which churches count which books as scripture were checked against the comparison tables in the %s (CC BY-SA 4.0) and the sources it cites. The lists differ between authorities, which each section says.', 'tbe-child' ), '<a href="https://en.wikipedia.org/wiki/Biblical_canon" rel="noopener">Wikipedia article “Biblical canon”</a>' ) ) . '</p>';

	$out .= '<h2 class="tbe-ornament">' . esc_html__( 'Ethiopian Orthodox books', 'tbe-child' ) . '</h2><p>'
		. esc_html__( 'The names and the 81-book list of the Ethiopian Orthodox canon, and the short notes on its books, follow the Ethiopian Orthodox Tewahedo Church website, used with the church’s permission.', 'tbe-child' ) . '</p><p>'
		. wp_kses_post( sprintf( /* translators: 1: link to Wikisource, 2: link to the licence */ __( 'The text of 1, 2 and 3 Meqabyan is the English translation from Ge’ez made by contributors to %1$s, shared under %2$s. It is a working translation, not one authorised by the church. The text is given as Wikisource has it, divided into chapters and verses.', 'tbe-child' ), '<a href="https://en.wikisource.org/wiki/Translation:1_Meqabyan" rel="noopener">Wikisource</a>', '<a href="https://creativecommons.org/licenses/by-sa/4.0/" rel="noopener">CC BY-SA 4.0</a>' ) ) . '</p><p>'
		. wp_kses_post( sprintf( /* translators: 1: link to Charles's Jubilees, 2: link to Lightfoot's Apostolic Fathers, 3: link to the Ante-Nicene Fathers */ __( 'The deuterocanonical books, 1 Esdras, the Prayer of Manasseh, Ezra Sutu’el (2 Esdras 3 to 14) and 5 and 6 Ezra (2 Esdras 1 and 2, 15 and 16) are the King James Version with the Apocrypha (1769), in the public domain, from eBible.org; Ezra Sutu’el’s 2 Esdras 7:36–105, which the King James Version lacks, is the English Revised Version Apocrypha (1895), also in the public domain, from eBible.org. 1 Enoch is Richard Laurence’s translation, The Book of Enoch the Prophet (1883), read from the scan on the Internet Archive. Jubilees is R. H. Charles’s translation from Ge’ez, %1$s (1902), read from the scan on the Internet Archive without his notes. The Shepherd of Hermas is J. B. Lightfoot’s translation, in %2$s (1891), and the Greek Apocalypse of Peter is Andrew Rutherfurd’s, in %3$s (1896). All three are in the public domain. 1 and 2 Clement, the Didache and Barnabas are J. B. Lightfoot’s translations in the same book, as transcribed on earlychristianwritings.com; 3 Corinthians and the Epistle to the Laodiceans are M. R. James’s, in The Apocryphal New Testament (1924), and the Latin of Laodiceans is the text J. B. Lightfoot printed in his commentary on Colossians and Philemon, from Project Gutenberg; 3 and 4 Maccabees and Psalm 151 are Sir Lancelot Brenton’s, in his English Septuagint (1844), from eBible.org. The Ethiopic Apocalypse of Peter is J. K. Elliott’s translation, as printed in Bart D. Ehrman, <cite>Lost Scriptures</cite> (Oxford University Press, 2003), used with permission.', 'tbe-child' ), '<a href="https://archive.org/details/bookofjubileesor00char" rel="noopener"><cite>The Book of Jubilees or the Little Genesis</cite></a>', '<a href="https://archive.org/details/apostolicfathers00ligh" rel="noopener"><cite>The Apostolic Fathers</cite></a>', '<a href="https://www.ccel.org/ccel/schaff/anf09.vii.ii.html" rel="noopener"><cite>The Ante-Nicene Fathers</cite>, Additional Volume</a>' ) ) . '</p>';

	$out .= '<h2 class="tbe-ornament">' . esc_html__( 'Dead Sea Scrolls', 'tbe-child' ) . '</h2><p>'
		. wp_kses_post( sprintf( /* translators: %s: link */ __( 'The readings of the scrolls are compared using the %s: Jarod Jacobs, Martijn Naaijer and Dirk Roorda, built on the data files of Martin Abegg, licensed CC BY-NC 4.0 (version 2.0, doi:10.5281/zenodo.23731063). The Great Isaiah Scroll (1QIsa-a) is compared with the whole of Isaiah. The scroll photographs belong to the Israel Antiquities Authority and are not reproduced here.', 'tbe-child' ), '<a href="https://github.com/ETCBC/dss" rel="noopener">CACCHT / ETCBC Dead Sea Scrolls dataset</a>' ) ) . '</p>';
	$out .= '<h2 class="tbe-ornament">' . esc_html__( 'Samaritan Pentateuch', 'tbe-child' ) . '</h2><p>'
		. wp_kses_post( sprintf( /* translators: %s: link */ __( 'The chapters of Genesis to Deuteronomy can show the Samaritan Pentateuch beside the ESV, and their Hebrew interlinear marks where it reads differently from the Masoretic text. Its text is Stefan Schorch’s critical edition (de Gruyter, 2018 onwards), from MS Dublin, Chester Beatty Library 751, and MS Garizim 1, in the %s by Christian Canu Højgaard, Martijn Naaijer and Stefan Schorch (doi:10.5281/zenodo.7734632), licensed CC BY-NC 4.0. The comparison built from it shares that licence.', 'tbe-child' ), '<a href="https://github.com/DT-UCPH/sp" rel="noopener">CACCHT Samaritan Pentateuch dataset</a>' ) ) . '</p>';

	$out .= '<h2 class="tbe-ornament">' . esc_html__( 'Greek manuscripts', 'tbe-child' ) . '</h2><p>'
		. wp_kses_post( sprintf( /* translators: 1: link to CNTR, 2: link to the licence */ __( 'The manuscript pages are built from the electronic transcriptions of the early Greek manuscripts by Alan Bunning and the %1$s, licensed %2$s. The tables and texts built from them are shared under the same licence. The English wording beside them comes from the public-domain King James Version (Pure Cambridge Edition), World English Bible and Berean Standard Bible, as set out on the Center’s translation pages. The photographs of manuscript pages come from Wikimedia Commons and from public-domain photographic facsimiles on the Internet Archive: Codex Bezae Cantabrigiensis (Cambridge University Press, 1899) and Henry A. Sanders’ Facsimile of the Washington Manuscript of the Four Gospels (University of Michigan, 1912). Each is credited under the picture, with its licence and a link to its page.', 'tbe-child' ), '<a href="https://greekcntr.org/" rel="noopener">Center for New Testament Restoration</a>', '<a href="https://creativecommons.org/licenses/by-sa/4.0/" rel="noopener">CC BY-SA 4.0</a>' ) ) . '</p>';

	$out .= '<h2 class="tbe-ornament">' . esc_html__( 'Biblical Atlas', 'tbe-child' ) . '</h2>' . tbe_atlas_credit()
		. '<p>' . esc_html__( 'Where a site has no better source, the data takes its position from OpenStreetMap, © OpenStreetMap contributors, under the Open Database License.', 'tbe-child' ) . '</p>';

	$out .= '<h2 class="tbe-ornament">' . esc_html__( 'Gospel parallels', 'tbe-child' ) . '</h2><p>'
		. wp_kses_post( sprintf( /* translators: %s: link to the Gospel parallels on this site */ __( 'The text of the %s is the ESV, or another translation of this site where you choose one, and the count of Greek words two Gospels share is made on this site from the STEPBible interlinear.', 'tbe-child' ), '<a href="' . esc_url( TBE_Gospels::url() ) . '">' . esc_html__( 'Gospel parallels', 'tbe-child' ) . '</a>' ) ) . '</p>';

	$out .= '<h2 class="tbe-ornament">' . esc_html__( 'Words of Jesus', 'tbe-child' ) . '</h2><p>'
		. wp_kses_post( sprintf( /* translators: 1: link to the Words of Jesus on this site, 2: link to the World English Bible */ __( 'In the %1$s the text is the ESV. Where he speaks was marked with the help of the public-domain %2$s, which marks the speaker in its text, and then read through by hand.', 'tbe-child' ), '<a href="' . esc_url( TBE_Words::url() ) . '">' . esc_html__( 'Words of Jesus', 'tbe-child' ) . '</a>', '<a href="https://ebible.org/web/" rel="noopener">World English Bible</a>' ) ) . '</p>';

	$out .= '<h2 class="tbe-ornament">' . esc_html__( 'Lexicon', 'tbe-child' ) . '</h2><p>'
		. wp_kses_post( sprintf( /* translators: 1: link to STEP Bible, 2: link to Metzger */ __( 'The lexicon’s definitions come from the Translators Brief lexicons of Extended Strongs by %1$s (CC BY 4.0): the Greek after G. Abbott-Smith’s Manual Greek Lexicon of the New Testament, the Hebrew after the abridged Brown-Driver-Briggs. The list of Greek words by frequency, and the frequency note on each Greek word, come from %2$s by Bruce M. Metzger (new edition, 1969), read from the scan by machine.', 'tbe-child' ), '<a href="https://www.STEPBible.org" rel="noopener">STEP Bible</a>', '<a href="' . esc_url( home_url( '/pdf/lexical-aids.pdf' ) ) . '"><cite>Lexical Aids for Students of New Testament Greek</cite></a>' ) ) . '</p>';

	$out .= '<h2 class="tbe-ornament">' . esc_html__( 'Encyclopedia', 'tbe-child' ) . '</h2><p>'
		. wp_kses_post( sprintf( /* translators: 1: link to the encyclopedia on this site, 2: link to the data, 3: link to the licence */ __( 'The names, verses and family links of the %1$s come from the Translators Individualised Proper Names (TIPNR), data created by STEPBible.org based on work at Tyndale House, Cambridge, from %2$s, licensed %3$s. They are reformatted here. Links that the data marks as uncertain, and those whose two names never stand near each other in the text, are left out, and some entries are corrected. The descriptions are written for this site.', 'tbe-child' ), '<a href="' . esc_url( TBE_Encyclopedia::url() ) . '">' . esc_html__( 'Biblical Encyclopedia', 'tbe-child' ) . '</a>', '<a href="https://github.com/STEPBible/STEPBible-Data" rel="noopener">STEPBible-Data</a>', '<a href="https://creativecommons.org/licenses/by/4.0/" rel="noopener">CC BY 4.0</a>' ) ) . '</p>';

	$out .= '<h2 class="tbe-ornament">' . esc_html__( 'Printed apparatuses', 'tbe-child' ) . '</h2><p>'
		. wp_kses_post( sprintf( /* translators: 1: link to the Greek New Testament, 2: link to Swanson */ __( 'The evidence of the later manuscripts on the manuscript pages, and the page images, come from %1$s (United Bible Societies) and from %2$s, edited by Reuben J. Swanson (Sheffield Academic Press and William Carey International University Press, 1995).', 'tbe-child' ), '<a href="' . esc_url( home_url( '/pdf/greek-nt.pdf' ) ) . '"><cite>The Greek New Testament</cite></a>', '<a href="' . esc_url( home_url( '/pdf/nt-variant-readings.pdf' ) ) . '"><cite>New Testament Greek Manuscripts: Variant Readings Arranged in Horizontal Lines against Codex Vaticanus. Matthew</cite></a>' ) ) . '</p>';

	$out .= '<h2 class="tbe-ornament">' . esc_html__( 'Other English translations', 'tbe-child' ) . '</h2><p>'
		. wp_kses_post( sprintf( /* translators: 1: link to the comparison on this site, 2: link to eBible.org */ __( 'The %1$s and the verse pages also show the King James Version (the standard text of 1769), the American Standard Version (1901), the World English Bible Updated (2020), the Berean Standard Bible (2023), the Revised Version (1885), Young’s Literal Translation (1898), the Darby Translation (1890), the Webster Bible (1833) and the Bible in Basic English (1949), all in the public domain as %2$s lists them, and from %2$s. In the United Kingdom the Crown holds the right to print the King James Version. The words are unchanged; notes and headings are left out. The World English Bible prints Romans 16:25–27 after Romans 14:23; here those verses stand under their usual numbers. The Douay-Rheims Bible and the Geneva Bible are not offered: they number the Psalms and some chapters of Job, Daniel and Esther differently, so their verses could not stand beside the ESV’s.', 'tbe-child' ), '<a href="' . esc_url( tbe_compare_url() ) . '">' . esc_html__( 'passage comparison', 'tbe-child' ) . '</a>', '<a href="https://ebible.org/" rel="noopener">eBible.org</a>' ) ) . '</p>';

	$out .= '<h2 class="tbe-ornament">' . esc_html__( 'Jewish translation', 'tbe-child' ) . '</h2><p>'
		. wp_kses_post( sprintf( /* translators: %s: link */ __( 'The Jewish text beside the ESV is The Holy Scriptures: A New Translation (JPS 1917), published by the Jewish Publication Society and in the public domain. The digital text comes from %s, by way of the Open Siddur Project.', 'tbe-child' ), '<a href="https://www.sefaria.org" rel="noopener">Sefaria</a>' ) ) . '</p>';

	$out .= '<h2 class="tbe-ornament">' . esc_html__( 'Hebrew and Greek text and interlinear', 'tbe-child' ) . '</h2><p>'
		. wp_kses_post( sprintf( /* translators: %s: link */ __( 'Hebrew: Westminster Leningrad Codex. Greek: Nestle-Aland 28th edition, with variants from the SBL Greek New Testament, the Textus Receptus and others. Both tagged by Tyndale House, Cambridge. Word-by-word data from %s, licensed CC BY 4.0.', 'tbe-child' ), '<a href="https://www.STEPBible.org" rel="noopener">STEP Bible</a>' ) ) . '</p>';

	$out .= '<h2 class="tbe-ornament">' . esc_html__( 'The mark', 'tbe-child' ) . '</h2><p>' . esc_html__( 'The mark of the site is a cross that is hollow, upside down and broken. The breaking of the cross is taken from a report of the Prophet:', 'tbe-child' ) . '</p>'
		. '<blockquote class="tbe-credits__quote"><p class="tbe-hadith-ar" lang="ar" dir="rtl">' . esc_html( 'حَدَّثَنَا عَلِيُّ بْنُ عَبْدِ اللَّهِ، حَدَّثَنَا سُفْيَانُ، حَدَّثَنَا الزُّهْرِيُّ، قَالَ أَخْبَرَنِي سَعِيدُ بْنُ الْمُسَيَّبِ، سَمِعَ أَبَا هُرَيْرَةَ ـ رضى الله عنه ـ عَنْ رَسُولِ اللَّهِ صلى الله عليه وسلم قَالَ: «لاَ تَقُومُ السَّاعَةُ حَتَّى يَنْزِلَ فِيكُمُ ابْنُ مَرْيَمَ حَكَمًا مُقْسِطًا، فَيَكْسِرَ الصَّلِيبَ، وَيَقْتُلَ الْخِنْزِيرَ، وَيَضَعَ الْجِزْيَةَ، وَيَفِيضَ الْمَالُ حَتَّى لاَ يَقْبَلَهُ أَحَدٌ».' ) . '</p><p>' . esc_html__( 'Narrated Abu Huraira: Allah’s Messenger (peace be upon him) said, “The Hour will not be established until the son of Mary (i.e. Jesus) descends amongst you as a just ruler, he will break the cross, kill the pigs, and abolish the Jizya tax. Money will be in abundance so that nobody will accept it (as charitable gifts).”', 'tbe-child' ) . '</p>'
		. '<cite>' . esc_html__( 'Sahih al-Bukhari 2476, in the chapter “The breaking of the cross and the killing of the pigs”. In-book reference: Book 46, Hadith 37. USC-MSA web (English) reference: Vol. 3, Book 43, Hadith 656 (deprecated numbering scheme).', 'tbe-child' ) . '</cite></blockquote>';

	$out .= '<h2 class="tbe-ornament">' . esc_html__( 'Typefaces', 'tbe-child' ) . '</h2><p>' . esc_html__( 'Bible text is set in the SBL BibLit, SBL Hebrew and SBL Greek fonts, by the Society of Biblical Literature. Ge’ez text is set in Abyssinica SIL, by SIL Global (SIL Open Font License). The text, headings, labels and menus are set in EB Garamond, by Georg Duffner, Octavio Pardo and the EB Garamond Project Authors (SIL Open Font License).', 'tbe-child' ) . '</p><p>'
		. wp_kses_post( sprintf( /* translators: %s: link */ __( 'The site name is set in Angel, a freeware font by JuliaL of %s.', 'tbe-child' ), '<a href="http://nocturne.simplenet.com/angel/" rel="noopener">Tangled in Destiny</a>' ) ) . '</p>';
	$out .= '<p>' . wp_kses_post( sprintf( /* translators: 1: link to Font Awesome, 2: link to the licence */ __( 'Page speed is measured with web-vitals by Google (Apache License 2.0), and code on the research API page is coloured with Prism by Lea Verou (MIT licence). The profile icons are from the Minimalist Social and Platform Icons Pack, GPL. The LinkedIn and Scribd icons are by %1$s, %2$s. The print styles follow the Hartija CSS Print Framework by Vladimir Carrer, MIT licence. Pictures open in Lightbox2 by Lokesh Dhakar, MIT licence. Previews of Wikipedia articles use a script by the Wikimedia Foundation and contributors, MIT licence, and show Wikipedia\'s text under its own licence. The hand-set post order follows the ReOrder Posts within Categories plugin by Aurovrata V. and its contributors, GPL.', 'tbe-child' ), '<a href="https://fontawesome.com" rel="noopener">Font Awesome</a>', '<a href="https://creativecommons.org/licenses/by/4.0/" rel="noopener">CC BY 4.0</a>' ) ) . '</p>';

	$out .= '<h2 class="tbe-ornament">' . esc_html__( 'Pictures', 'tbe-child' ) . '</h2><p>'
		. wp_kses_post( sprintf( /* translators: 1: link to the Metropolitan Museum, 2: link to the Cleveland Museum of Art, 3: link to the licence */ __( 'The pictures over the titles are photographs of works in %1$s and %2$s, which both museums give freely under %3$s. Each is credited under the picture, with a link to its page at the museum.', 'tbe-child' ), '<a href="https://www.metmuseum.org/art/collection" rel="noopener">The Metropolitan Museum of Art</a>', '<a href="https://www.clevelandart.org/art/collection/search" rel="noopener">The Cleveland Museum of Art</a>', '<a href="https://creativecommons.org/publicdomain/zero/1.0/" rel="noopener">CC0</a>' ) ) . '</p>';

	$packs = tbe_packs();
	if ( $packs ) {
		$out .= '<h2 class="tbe-ornament">' . esc_html__( 'Commentary sources', 'tbe-child' ) . '</h2><ul class="tbe-credits__list">';
		foreach ( $packs as $pack ) {
			$out .= '<li>' . esc_html( (string) $pack['source'] );
			if ( ! empty( $pack['licence'] ) ) {
				$out .= ' <span class="tbe-muted">(' . esc_html( (string) $pack['licence'] ) . ')</span>';
			}
			$out .= '</li>';
		}
		$out .= '</ul>';
	}

	$links = array(
		array( 'https://www.stepbible.org/', 'STEP Bible', __( 'Free Bible study tools and the Hebrew and Greek data behind the word-by-word pages.', 'tbe-child' ) ),
		array( 'https://www.sefaria.org/', 'Sefaria', __( 'The Jewish library in Hebrew and English, with the JPS 1917 Tanakh.', 'tbe-child' ) ),
		array( 'https://greekcntr.org/', 'Center for New Testament Restoration', __( 'The early Greek manuscripts, transcribed, compared verse by verse and set beside translations.', 'tbe-child' ) ),
		array( 'https://github.com/ETCBC/dss', 'ETCBC, Dead Sea Scrolls data', __( 'The scroll transcriptions behind the variant comparison.', 'tbe-child' ) ),
		array( 'https://betamasaheft.eu/', 'Beta maṣāḥǝft', __( 'A research project on the manuscripts and texts of Ethiopia and Eritrea.', 'tbe-child' ) ),
		array( 'https://www.ethiopianorthodox.org/english/', 'Ethiopian Orthodox Tewahedo Church', __( 'The church’s own pages on its canon and history.', 'tbe-child' ) ),
		array( 'https://en.wikipedia.org/wiki/Biblical_canon', 'Biblical canon (Wikipedia)', __( 'Comparison tables of which churches count which books.', 'tbe-child' ) ),
	);
	$out  .= '<h2 class="tbe-ornament">' . esc_html__( 'Resources', 'tbe-child' ) . '</h2><p>' . esc_html__( 'Where to read further, and to check the texts for yourself.', 'tbe-child' ) . '</p><ul class="tbe-credits__list">';
	foreach ( $links as $link ) {
		$out .= '<li><a href="' . esc_url( $link[0] ) . '" rel="noopener">' . esc_html( $link[1] ) . '</a> <span class="tbe-muted">' . esc_html( $link[2] ) . '</span></li>';
	}
	return $out . '</ul></div>';
}

/** Every chapter that has a Hebrew interlinear, by book; a note marks the ones with a recorded reading. */
function tbe_view_interlinear_index(): string {
	$out   = '<div class="tbe-reader tbe-books tbe-il-index">';
	$out  .= '<h1 class="tbe-title">' . esc_html__( 'Interlinear', 'tbe-child' ) . '</h1>';
	$out  .= '<p class="tbe-center tbe-muted">' . esc_html__( 'The Old Testament in Hebrew and the New Testament in Greek, word by word, with transliteration, gloss, Strong\'s numbers and grammar. Chapters marked with ♪ also have a recorded reading that follows along word by word.', 'tbe-child' ) . '</p>';
	$found = false;
	foreach ( TBE_Bible::books() as $book ) {
		$items = '';
		for ( $i = 1; $i <= (int) $book['chapters']; $i++ ) {
			if ( ! TBE_Interlinear::available( $book['slug'], $i ) ) {
				continue;
			}
			$sound  = TBE_Audio::chapter( $book['slug'], $i ) ? ' <span class="tbe-il-index__note" title="' . esc_attr__( 'Recorded reading', 'tbe-child' ) . '" aria-label="' . esc_attr__( 'with recorded reading', 'tbe-child' ) . '">♪</span>' : '';
			$items .= '<li><a href="' . esc_url( TBE_Interlinear::url( $book['slug'], $i ) ) . '">' . (int) $i . $sound . '</a></li>';
		}
		if ( '' === $items ) {
			continue;
		}
		$found = true;
		$out  .= '<section class="tbe-testament"><h2 class="tbe-ornament"><a href="' . esc_url( TBE_Bible::url( $book['slug'] ) ) . '">' . esc_html( $book['name'] ) . '</a></h2><ol class="tbe-chapters">' . $items . '</ol></section>';
	}
	if ( ! $found ) {
		$out .= '<p class="tbe-notice">' . esc_html__( 'No interlinear chapters have been added yet.', 'tbe-child' ) . '</p>';
	}
	return $out . '</div>';
}

function tbe_view_books(): string {
	$out  = '<div class="tbe-reader tbe-books">';
	$out .= '<h1 class="tbe-title">' . esc_html__( 'The Books of the Bible', 'tbe-child' ) . '</h1>';
	$out .= '<p class="tbe-center"><a href="' . esc_url( home_url( '/bible/interlinear/' ) ) . '">' . esc_html__( 'Interlinear', 'tbe-child' ) . '</a> &nbsp;·&nbsp; <a href="' . esc_url( TBE_Manuscripts::url() ) . '">' . esc_html__( 'Manuscripts', 'tbe-child' ) . '</a> &nbsp;·&nbsp; <a href="' . esc_url( tbe_which_bible_url() ) . '">' . esc_html__( 'Which Bible?', 'tbe-child' ) . '</a> &nbsp;·&nbsp; <a href="' . esc_url( TBE_Lexicon::url() ) . '">' . esc_html__( 'Lexicon', 'tbe-child' ) . '</a> &nbsp;·&nbsp; <a href="' . esc_url( TBE_Septuagint::url() ) . '">' . esc_html__( 'Septuagint', 'tbe-child' ) . '</a> &nbsp;·&nbsp; <a href="' . esc_url( home_url( '/bible/index/' ) ) . '">' . esc_html__( 'Commentary by passage', 'tbe-child' ) . '</a></p>';

	$out .= tbe_canon_filter();

	foreach ( array(
		'OT' => __( 'Old Testament', 'tbe-child' ),
		'NT' => __( 'New Testament', 'tbe-child' ),
	) as $code => $heading ) {
		$out .= '<section class="tbe-testament"><h2 class="tbe-ornament">' . esc_html( $heading ) . '</h2><ul class="tbe-booklist">';
		foreach ( TBE_Bible::books() as $book ) {
			if ( $book['testament'] !== $code ) {
				continue;
			}
			$out .= sprintf(
				'<li data-canon="' . esc_attr( implode( ' ', TBE_Canon::for_book( $book ) ) ) . '"><a href="%s"><span class="tbe-booklist__name">%s</span><span class="tbe-booklist__count">%s</span></a></li>',
				esc_url( TBE_Bible::url( $book['slug'] ) ),
				esc_html( $book['name'] ),
				esc_html( sprintf( /* translators: %d: number of chapters */ _n( '%d chapter', '%d chapters', (int) $book['chapters'], 'tbe-child' ), $book['chapters'] ) )
			);
		}
		$out .= '</ul></section>';
	}
	return $out . tbe_canon_sections() . '</div>';
}

function tbe_view_book( array $book ): string {
	$out  = '<div class="tbe-reader tbe-book">';
	$out .= tbe_breadcrumb( $book );
	$out .= '<p class="tbe-eyebrow">' . esc_html( 'OT' === $book['testament'] ? __( 'Old Testament', 'tbe-child' ) : __( 'New Testament', 'tbe-child' ) ) . '</p>';
	$out .= '<h1 class="tbe-title">' . esc_html( $book['name'] ) . '</h1>';
	$out .= tbe_book_subtitle( $book );
	$out .= tbe_canon_line( $book );
	$out .= tbe_author_line( $book );

	foreach ( tbe_commentary_for_book( $book['slug'] ) as $entry ) {
		$out .= tbe_render_box( $entry, $book['slug'], 0, true );
	}

	$out .= '<h2 class="tbe-ornament">' . esc_html__( 'Chapters', 'tbe-child' ) . '</h2><ol class="tbe-chapters">';
	for ( $i = 1; $i <= $book['chapters']; $i++ ) {
		$has  = TBE_Interlinear::available( $book['slug'], $i );
		$out .= sprintf(
			'<li%s><a href="%s"%s>%d</a></li>',
			$has ? ' class="has-interlinear"' : '',
			esc_url( TBE_Bible::url( $book['slug'], $i ) ),
			$has ? ' title="' . esc_attr__( 'Interlinear available', 'tbe-child' ) . '"' : '',
			$i
		);
	}
	return $out . '</ol></div>';
}

function tbe_breadcrumb( array $book, ?int $chapter = null ): string {
	$out = '<nav class="tbe-breadcrumb" aria-label="' . esc_attr__( 'Breadcrumb', 'tbe-child' ) . '"><a href="' . esc_url( TBE_Bible::url() ) . '">' . esc_html__( 'Books', 'tbe-child' ) . '</a>';
	if ( $chapter ) {
		$out .= ' <span aria-hidden="true">›</span> <a href="' . esc_url( TBE_Bible::url( $book['slug'] ) ) . '">' . esc_html( $book['name'] ) . '</a>';
	}
	return $out . '</nav>';
}

/* Chapter page ------------------------------------------------------------ */

function tbe_view_chapter( array $book, int $chapter ): string {
	$slug   = $book['slug'];
	$verses = TBE_Bible::chapter( $slug, $chapter );
	$layout = 'flow' === tbe_setting( 'layout' ) ? 'flow' : 'verse';

	$out  = '<div class="tbe-reader tbe-chapter tbe-layout-' . esc_attr( $layout ) . '" data-book="' . esc_attr( $slug ) . '" data-chapter="' . (int) $chapter . '">';
	$out .= tbe_breadcrumb( $book, $chapter );
	$out .= '<p class="tbe-eyebrow">' . esc_html( sprintf( /* translators: %d: chapter number */ __( 'Chapter %d', 'tbe-child' ), $chapter ) ) . '</p>';
	$out .= '<h1 class="tbe-title">' . esc_html( $book['name'] ) . '</h1>';
	$out .= tbe_book_subtitle( $book );
	// The reading tools fold into one bar (0.11.0), so the first verse is near the top of the page.
	$tools = tbe_reader_toolbar();
	if ( TBE_Interlinear::available( $slug, $chapter ) ) {
		$out  .= '<p class="tbe-center tbe-il-link"><a class="tbe-btn tbe-btn--solid" href="' . esc_url( TBE_Interlinear::url( $slug, $chapter ) ) . '">' . esc_html( 'OT' === $book['testament'] ? __( 'Hebrew interlinear', 'tbe-child' ) : __( 'Greek interlinear', 'tbe-child' ) ) . ' <span aria-hidden="true">→</span></a></p>';
		$audio = TBE_Audio::chapter( $slug, $chapter );
		if ( $audio ) {
			$tools .= '<figure class="tbe-il__audio tbe-il__audio--inline"><figcaption>' . esc_html( 'OT' === $book['testament'] ? __( 'Listen to the Hebrew reading', 'tbe-child' ) : __( 'Listen to the Greek reading', 'tbe-child' ) ) . ' <a href="' . esc_url( TBE_Interlinear::url( $slug, $chapter ) ) . '">' . esc_html__( 'Follow it word by word', 'tbe-child' ) . '</a></figcaption><audio data-tbe-audio controls preload="metadata" src="' . esc_url( $audio['url'] ) . '"></audio>';
			if ( '' !== trim( (string) $audio['credit'] ) ) {
				$tools .= '<p class="tbe-muted tbe-il__credit">' . esc_html( (string) $audio['credit'] ) . '</p>';
			}
			$tools .= '</figure>';
		}
	}

	$entries = tbe_commentary_for_chapter( $slug, $chapter );
	$intro   = array();
	$starts  = array();
	$covered = array();
	foreach ( $entries as $entry ) {
		$vs = (int) get_post_meta( $entry->ID, 'tbe_vstart', true );
		$ve = max( $vs, (int) get_post_meta( $entry->ID, 'tbe_vend', true ) );
		if ( 0 === $vs ) {
			$intro[] = $entry;
			continue;
		}
		$starts[ $vs ][] = $entry;
		for ( $v = $vs; $v <= $ve; $v++ ) {
			$covered[ $v ] = true;
		}
	}

	foreach ( $intro as $entry ) {
		$out .= tbe_render_box( $entry, $slug, $chapter, true );
	}
	$out   .= tbe_manuscripts_chapter_note( $slug, $chapter );
	$out   .= tbe_gospels_chapter_note( $slug, $chapter );
	$out   .= tbe_words_chapter_note( $slug, $chapter );
	$tools .= tbe_hub_chapter_note( $slug, $chapter );
	$tools .= tbe_polyglot_note( $slug, $chapter );
	$tools .= tbe_lxx_chapter_link( $slug, $chapter );
	$tools .= tbe_passage_chapter_form( $slug, $chapter );
	$out   .= '<details class="tbe-tools"><summary>' . esc_html__( 'Reading tools', 'tbe-child' ) . '</summary><div class="tbe-tools__body">' . $tools . '</div></details>';
	$out   .= tbe_render_notes_contents( $starts, $slug, $chapter );
	$out   .= tbe_render_related_essays( $entries );

	if ( ! $verses ) {
		return $out . '<p class="tbe-notice">' . esc_html__( 'The text of this chapter is not available right now.', 'tbe-child' ) . '</p></div>';
	}

	$class = 'tbe-text' . ( tbe_setting( 'verse_numbers' ) ? '' : ' tbe-hide-numbers' );
	$jps   = TBE_Bible::jps( $slug, $chapter );
	$sp    = $jps ? tbe_sp_column( $slug, $chapter ) : array();
	// The Torah opens in the Samaritan Hebrew alone (owner decision, 20 December 2026); the reader's own choice is kept under its own key.
	$view = $sp ? 'spo' : 'esv';
	$out .= ( $jps ? tbe_parallel_toolbar( (bool) $sp, $view ) : '' ) . '<div class="' . esc_attr( $class ) . '" lang="en" dir="ltr"' . ( $jps ? ' data-tbe-view="' . esc_attr( $view ) . '"' . ( $sp ? ' data-tbe-view-store="tbe-view-torah"' : '' ) : '' ) . '>' . ( $sp ? tbe_sp_intro( $slug, $chapter ) : '' ) . ( $jps ? tbe_parallel_head() : '' ) . tbe_render_verses( $verses, $starts, $covered, $slug, $chapter, $jps, $sp ) . '</div>';
	$out .= tbe_render_chapter_nav( $slug, $chapter );
	return $out . '</div>';
}

function tbe_reader_toolbar(): string {
	return '<div class="tbe-toolbar" role="group" aria-label="' . esc_attr__( 'Reading tools', 'tbe-child' ) . '">'
		. '<button type="button" class="tbe-btn" data-tbe-size="-1" aria-label="A− ' . esc_attr__( 'Smaller text', 'tbe-child' ) . '" data-tbe-tip="' . esc_attr__( 'Smaller text', 'tbe-child' ) . '">A−</button>'
		. '<button type="button" class="tbe-btn" data-tbe-size="1" aria-label="A+ ' . esc_attr__( 'Larger text', 'tbe-child' ) . '" data-tbe-tip="' . esc_attr__( 'Larger text', 'tbe-child' ) . '">A+</button>'
		. '<button type="button" class="tbe-btn" data-tbe-numbers aria-pressed="' . ( tbe_setting( 'verse_numbers' ) ? 'true' : 'false' ) . '">' . esc_html__( 'Verse numbers', 'tbe-child' ) . '</button>'
		. '<button type="button" class="tbe-btn" data-tbe-layout aria-pressed="' . ( 'flow' === tbe_setting( 'layout' ) ? 'true' : 'false' ) . '" data-tbe-tip="' . esc_attr__( 'Switch between one verse per line and continuous paragraphs', 'tbe-child' ) . '">' . esc_html__( 'Continuous text', 'tbe-child' ) . '</button>'
		. '<button type="button" class="tbe-btn" data-tbe-toggle-notes="open">' . esc_html__( 'Open all notes', 'tbe-child' ) . '</button>'
		. '<button type="button" class="tbe-btn" data-tbe-toggle-notes="close">' . esc_html__( 'Close all notes', 'tbe-child' ) . '</button>'
		. '<button type="button" class="tbe-btn tbe-print" data-tbe-print data-tbe-tip="' . esc_attr__( 'Print this page, or choose Save as PDF in the print window. Notes print open.', 'tbe-child' ) . '">' . esc_html__( 'Print or save as PDF', 'tbe-child' ) . '</button>'
		. '</div>';
}

/** The buttons that choose the original, the translation or both, for a text whose verses carry both. */
function tbe_language_toolbar( array $views ): string {
	$out = '<div class="tbe-toolbar tbe-parallel" role="group" aria-label="' . esc_attr__( 'Language', 'tbe-child' ) . '">';
	foreach ( $views as $key => $label ) {
		$out .= '<button type="button" class="tbe-btn" data-tbe-view-set="' . esc_attr( $key ) . '" aria-pressed="' . ( 'both' === $key ? 'true' : 'false' ) . '">' . esc_html( $label ) . '</button>';
	}
	return $out . '</div>';
}

/** Choose the text: the Samaritan Hebrew alone (the Torah's default) or beside the ESV, the Christian (ESV), the Jewish (JPS 1917), or the last two side by side. */
function tbe_parallel_toolbar( bool $samaritan = false, string $current = 'esv' ): string {
	$views = array(
		'spo'  => __( 'Samaritan · Hebrew', 'tbe-child' ),
		'esv'  => __( 'Christian · ESV', 'tbe-child' ),
		'jps'  => __( 'Jewish · JPS 1917', 'tbe-child' ),
		'sp'   => __( 'Samaritan beside ESV', 'tbe-child' ),
		'both' => __( 'Side by side', 'tbe-child' ),
	);
	$tips  = array(
		'spo'  => __( 'The Samaritan Hebrew alone, with what differs explained', 'tbe-child' ),
		'sp'   => __( 'The Samaritan Hebrew beside the ESV, with what differs explained', 'tbe-child' ),
		'both' => __( 'The Christian and the Jewish text in two columns', 'tbe-child' ),
	);
	if ( ! $samaritan ) {
		unset( $views['spo'], $views['sp'] );
	}
	$out = '<div class="tbe-toolbar tbe-parallel" role="group" aria-label="' . esc_attr__( 'Text', 'tbe-child' ) . '">';
	foreach ( $views as $key => $label ) {
		$out .= '<button type="button" class="tbe-btn" data-tbe-view-set="' . esc_attr( $key ) . '" aria-pressed="' . ( $current === $key ? 'true' : 'false' ) . '"' . ( isset( $tips[ $key ] ) ? ' data-tbe-tip="' . esc_attr( $tips[ $key ] ) . '"' : '' ) . '>' . esc_html( $label ) . '</button>';
	}
	return $out . '</div>';
}

/** Column headings, shown in the two views with columns; the second or the third is hidden (reader.css). */
function tbe_parallel_head(): string {
	return '<div class="tbe-parallel-head" aria-hidden="true"><span>' . esc_html__( 'Christian · ESV', 'tbe-child' ) . '</span><span class="tbe-parallel-head__jps">' . esc_html__( 'Jewish · JPS 1917', 'tbe-child' ) . '</span><span class="tbe-parallel-head__sp">' . esc_html__( 'Samaritan · Hebrew', 'tbe-child' ) . '</span></div>';
}

/** A short list of the notes in this chapter, linking to each box. @param array<int,WP_Post[]> $starts */
function tbe_render_notes_contents( array $starts, string $slug, int $chapter ): string {
	if ( ! $starts ) {
		return '';
	}
	ksort( $starts );
	$count = 0;
	$items = '';
	foreach ( $starts as $verse => $entries ) {
		foreach ( $entries as $entry ) {
			++$count;
			$items .= '<li><a href="#note-' . (int) $entry->ID . '"><span class="tbe-toc__ref">' . esc_html( (string) $verse ) . '</span> ' . esc_html( get_the_title( $entry ) ) . '</a></li>';
		}
	}
	return '<details class="tbe-toc"><summary>' . esc_html( sprintf( /* translators: %d: number of notes */ _n( '%d note in this chapter', '%d notes in this chapter', $count, 'tbe-child' ), $count ) ) . '</summary><ol>' . $items . '</ol></details>';
}

/**
 * Turn verse records into paragraphs and poetry, with commentary boxes after the verse they start at.
 *
 * @param array<int,array>      $verses
 * @param array<int,WP_Post[]>  $starts  Entries keyed by first verse.
 * @param array<int,bool>       $covered Verses touched by any entry.
 */
function tbe_render_verses( array $verses, array $starts, array $covered, string $slug, int $chapter, array $jps = array(), array $sp = array() ): string {
	$out     = '';
	$para    = '';
	$in_poem = false;

	$flush = static function () use ( &$out, &$para ) {
		if ( '' !== $para ) {
			$out .= '<div class="tbe-para">' . $para . '</div>';
			$para = '';
		}
	};

	foreach ( $verses as $verse ) {
		$n       = (int) $verse['n'];
		$text    = (string) $verse['t'];
		$is_poem = false !== strpos( $text, "\n" ) || preg_match( '/^\s{2,}/', $text );
		$classes = 'tbe-verse' . ( isset( $covered[ $n ] ) ? ' has-note' : '' );
		// Where a run of verses with commentary opens and closes, for the half brackets (assets/css/apparatus.css).
		$classes .= isset( $covered[ $n ] ) && ! isset( $covered[ $n - 1 ] ) ? ' tbe-note-open' : '';
		$classes .= isset( $covered[ $n ] ) && ! isset( $covered[ $n + 1 ] ) ? ' tbe-note-close' : '';
		$marks    = '';
		$boxes    = '';
		foreach ( $starts[ $n ] ?? array() as $entry ) {
			$marks .= sprintf(
				'<a class="tbe-mark" href="#note-%1$d" aria-label="%2$s" data-tbe-tip="%3$s">✦</a>',
				(int) $entry->ID,
				esc_attr( sprintf( /* translators: %d: verse number */ __( 'Commentary on verse %d', 'tbe-child' ), $n ) ),
				esc_attr( get_the_title( $entry ) )
			);
		}
		// A note comes in at the verse it begins on: in the margin on wide screens, above its verses on narrow ones.
		foreach ( $starts[ $n ] ?? array() as $entry ) {
			$boxes .= tbe_render_box( $entry, $slug, $chapter );
		}
		$jewish = isset( $jps[ $n ] ) ? '<span class="tbe-jps' . ( $is_poem ? ' tbe-jps--n' : '' ) . '" lang="en" data-n="' . $n . '">' . esc_html( $jps[ $n ] ) . '</span>' : '';
		// The original-language text of a translated verse, such as the Greek of 4 Baruch or the Latin of Laodiceans ('ol' is its language).
		$jewish .= isset( $verse['o'] ) ? '<span class="tbe-orig' . ( $is_poem ? ' tbe-orig--n" data-n="' . $n : '' ) . '" lang="' . esc_attr( (string) ( $verse['ol'] ?? 'grc' ) ) . '">' . esc_html( (string) $verse['o'] ) . '</span>' : '';
		// The Samaritan Hebrew, for its own view (inc/samaritan.php).
		$jewish .= $sp[ $n ] ?? '';
		$shown   = isset( $verse['l'] ) ? esc_html( (string) $verse['l'] ) : (string) $n; // a printed reference, such as Hermas's "3[11]:2"
		$number  = '<a class="tbe-vn" href="#v' . $n . '"><span class="screen-reader-text">' . esc_html__( 'Verse', 'tbe-child' ) . ' </span>' . $shown . '</a>';

		if ( $is_poem ) {
			if ( ! $in_poem ) {
				$flush();
				$out    .= '<div class="tbe-poem">';
				$in_poem = true;
			}
			$lines = '';
			foreach ( explode( "\n", $text ) as $i => $line ) {
				$indent = min( 3, (int) floor( ( strlen( $line ) - strlen( ltrim( $line, ' ' ) ) ) / 4 ) );
				$lines .= '<span class="tbe-line tbe-i' . $indent . '">' . ( 0 === $i ? $number : '' ) . esc_html( ltrim( $line ) ) . '</span>';
			}
			$out .= $boxes . '<span class="' . esc_attr( $classes ) . '" id="v' . $n . '" data-v="' . $n . '">' . ( $jewish ? '<span class="tbe-pv">' . $lines . '</span>' : $lines ) . $jewish . $marks . '</span>';
			if ( ! empty( $verse['p'] ) ) {
				$out .= '<span class="tbe-stanza" aria-hidden="true"></span>';
			}
			continue;
		}

		if ( $in_poem ) {
			$out    .= '</div>';
			$in_poem = false;
		}
		$para .= $boxes . '<span class="' . esc_attr( $classes ) . '" id="v' . $n . '" data-v="' . $n . '">' . $number . '<span class="tbe-vt">' . esc_html( $text ) . '</span>' . $jewish . $marks . '</span> ';
		if ( ! empty( $verse['p'] ) ) {
			$flush();
		}
	}
	if ( $in_poem ) {
		$out .= '</div>';
	}
	$flush();
	return $out;
}

function tbe_render_chapter_nav( string $slug, int $chapter ): string {
	[ $prev, $next ] = TBE_Bible::neighbours( $slug, $chapter );
	$out             = '<nav class="tbe-pager" aria-label="' . esc_attr__( 'Chapter navigation', 'tbe-child' ) . '">';
	$out            .= $prev
		? '<a class="tbe-pager__prev" rel="prev" href="' . esc_url( TBE_Bible::url( $prev[0], $prev[1] ) ) . '"><span aria-hidden="true">←</span> ' . esc_html( TBE_Bible::label( $prev[0], $prev[1] ) ) . '</a>'
		: '<span></span>';
	$out            .= $next
		? '<a class="tbe-pager__next" rel="next" href="' . esc_url( TBE_Bible::url( $next[0], $next[1] ) ) . '">' . esc_html( TBE_Bible::label( $next[0], $next[1] ) ) . ' <span aria-hidden="true">→</span></a>'
		: '<span></span>';
	return $out . '</nav>' . tbe_copyright_html();
}

/* Commentary box ---------------------------------------------------------- */

/** Help text for a section label, shown as a tooltip. */
function tbe_section_help( string $slug ): string {
	$help = array(
		'textual-criticism'   => __( 'Compares manuscripts and variant readings to establish the earliest text that can be recovered.', 'tbe-child' ),
		'critical-commentary' => __( 'Examines language, context, authorship and historical background.', 'tbe-child' ),
		'islamic-perspective' => __( 'Reads the passage in light of the Qur\'an and Islamic scholarship (tafsir).', 'tbe-child' ),
		'reflection'          => __( 'Contemplation of the passage, the counterpart of tadabbur.', 'tbe-child' ),
	);
	return $help[ $slug ] ?? '';
}

/** Entry body with its footnotes, scripture cards and glossary tooltips. */
function tbe_entry_html( WP_Post $entry ): string {
	static $cache = array();
	if ( isset( $cache[ $entry->ID ] ) ) {
		return $cache[ $entry->ID ];
	}
	global $post;
	$backup = $post;
	$post   = $entry; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	setup_postdata( $entry );
	$html = apply_filters( 'the_content', $entry->post_content );
	if ( $backup instanceof WP_Post ) {
		$post = $backup; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		setup_postdata( $backup );
	} else {
		wp_reset_postdata();
	}
	$cache[ $entry->ID ] = tbe_enrich_commentary( $html );
	return $cache[ $entry->ID ];
}

/**
 * One commentary box. Introductions (book or chapter) are open and unlabelled by verse.
 */
function tbe_render_box( WP_Post $entry, string $slug, int $chapter, bool $is_intro = false ): string {
	$vs   = (int) get_post_meta( $entry->ID, 'tbe_vstart', true );
	$ve   = max( $vs, (int) get_post_meta( $entry->ID, 'tbe_vend', true ) );
	$open = $is_intro || tbe_setting( 'boxes_open' );

	if ( $is_intro ) {
		$ref = __( 'Introduction', 'tbe-child' );
	} elseif ( $vs ) {
		$ref = $vs . ( $ve > $vs ? '–' . $ve : '' );
	} else {
		$ref = tbe_passage_label( $slug, $chapter );
	}

	$chips = '';
	$terms = get_the_terms( $entry, 'tbe_section' );
	if ( is_array( $terms ) ) {
		foreach ( $terms as $term ) {
			$chips .= '<span class="tbe-chip tbe-chip--' . esc_attr( $term->slug ) . '" data-tbe-tip="' . esc_attr( tbe_section_help( $term->slug ) ) . '" tabindex="0">' . esc_html( $term->name ) . '</span>';
		}
	}
	$chips .= tbe_note_chips( $entry->ID );
	if ( tbe_get_variants( $entry->ID ) ) {
		$chips .= '<span class="tbe-chip tbe-chip--variants" data-tbe-tip="' . esc_attr__( 'This note includes a table of manuscript variants.', 'tbe-child' ) . '" tabindex="0">' . esc_html__( 'Variants', 'tbe-child' ) . '</span>';
	}
	if ( tbe_get_quran_refs( $entry->ID ) ) {
		$chips .= '<span class="tbe-chip tbe-chip--quran" data-tbe-tip="' . esc_attr__( 'This note cross-references the Qur\'an.', 'tbe-child' ) . '" tabindex="0">' . esc_html__( 'Qur\'an', 'tbe-child' ) . '</span>';
	}

	return sprintf(
		'<details class="tbe-box%1$s" id="note-%2$d" data-vs="%3$d" data-ve="%4$d"%5$s><summary><span class="tbe-box__ref">%6$s</span><span class="tbe-box__title">%7$s</span></summary><div class="tbe-chips">%8$s</div><div class="tbe-box__body">%9$s%10$s</div><p class="tbe-box__link"><a href="%11$s">%12$s</a></p></details>',
		$is_intro ? ' tbe-box--intro' : '',
		(int) $entry->ID,
		$vs,
		$ve,
		$open ? ' open' : '',
		esc_html( $ref ),
		esc_html( get_the_title( $entry ) ),
		$chips, // Escaped above.
		tbe_entry_html( $entry ), // phpcs:ignore WordPress.Security.EscapeOutput
		tbe_render_entry_extras( $entry->ID ), // Escaped inside.
		esc_url( get_permalink( $entry ) ),
		esc_html__( 'Permalink to this note', 'tbe-child' )
	);
}

/* Commentary by passage ------------------------------------------------------ */

function tbe_view_index(): string {
	$posts = get_posts(
		array(
			'post_type'     => 'tbe_commentary',
			'post_status'   => 'publish',
			'numberposts'   => 1000,
			'no_found_rows' => true,
		)
	);
	$out   = '<div class="tbe-reader tbe-index"><h1 class="tbe-title">' . esc_html__( 'Commentary by passage', 'tbe-child' ) . '</h1>' . tbe_search_form()
		. '<p class="tbe-center"><a href="' . esc_url( TBE_Encyclopedia::url() ) . '">' . esc_html__( 'People, places and subjects from A to Z: the encyclopedia', 'tbe-child' ) . '</a></p>';

	if ( ! $posts ) {
		return $out . '<p class="tbe-muted">' . esc_html__( 'No commentary has been published yet.', 'tbe-child' ) . '</p></div>';
	}

	// By passage, in canonical order.
	$by_book = array();
	foreach ( $posts as $post ) {
		$book = (string) get_post_meta( $post->ID, 'tbe_book', true );
		if ( $book ) {
			$by_book[ $book ][] = $post;
		}
	}
	$out .= '<section><h2 class="tbe-ornament">' . esc_html__( 'By passage', 'tbe-child' ) . '</h2>';
	foreach ( TBE_Bible::books() as $slug => $book ) {
		if ( empty( $by_book[ $slug ] ) ) {
			continue;
		}
		usort(
			$by_book[ $slug ],
			static function ( $a, $b ) {
				return array( (int) get_post_meta( $a->ID, 'tbe_chapter', true ), (int) get_post_meta( $a->ID, 'tbe_vstart', true ) )
					<=> array( (int) get_post_meta( $b->ID, 'tbe_chapter', true ), (int) get_post_meta( $b->ID, 'tbe_vstart', true ) );
			}
		);
		$out .= '<h3 class="tbe-index__book"><a href="' . esc_url( TBE_Bible::url( $slug ) ) . '">' . esc_html( $book['name'] ) . '</a></h3><ul class="tbe-index__list">';
		foreach ( $by_book[ $slug ] as $post ) {
			$out .= '<li><a href="' . esc_url( get_permalink( $post ) ) . '">' . esc_html( get_the_title( $post ) ) . '</a> <span class="tbe-muted">' . esc_html( (string) get_post_meta( $post->ID, 'tbe_passage', true ) ) . '</span></li>';
		}
		$out .= '</ul>';
	}
	$out .= '</section>';

	// By theme and by section.
	foreach ( array(
		'post_tag'    => __( 'By tag', 'tbe-child' ),
		'tbe_section' => __( 'By section', 'tbe-child' ),
		'tbe_type'    => __( 'By type', 'tbe-child' ),
	) as $taxonomy => $heading ) {
		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => true,
			)
		);
		if ( is_wp_error( $terms ) || ! $terms ) {
			continue;
		}
		$out .= '<section><h2 class="tbe-ornament">' . esc_html( $heading ) . '</h2><ul class="tbe-tags">';
		foreach ( $terms as $term ) {
			$out .= '<li><a href="' . esc_url( get_term_link( $term ) ) . '">' . esc_html( $term->name ) . ' <span class="tbe-muted">' . (int) $term->count . '</span></a></li>';
		}
		$out .= '</ul></section>';
	}
	$out .= '<p class="tbe-center"><a href="' . esc_url( get_post_type_archive_link( 'tbe_term' ) ) . '">' . esc_html__( 'Index of terms', 'tbe-child' ) . '</a></p>';
	return $out . '</div>';
}

/** The ESV copyright notice, taken from the settings screen. */
function tbe_copyright_html(): string {
	$text = trim( (string) tbe_setting( 'copyright' ) );
	if ( '' === $text ) {
		return '';
	}
	// Pages carry the short form (up to "All rights reserved."); the full notice stays on the Credits page.
	$end = stripos( $text, 'All rights reserved.' );
	if ( false !== $end && strlen( $text ) > $end + 20 ) {
		return '<p class="tbe-copyright">' . wp_kses_post( substr( $text, 0, $end + 20 ) ) . ' <a href="' . esc_url( home_url( '/sources/' ) ) . '">' . esc_html__( 'Full notice', 'tbe-child' ) . '</a></p>';
	}
	return '<p class="tbe-copyright">' . wp_kses_post( $text ) . '</p>';
}

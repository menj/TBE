<?php
/**
 * Front-end assets. CSS lives in /assets/css/, JavaScript in /assets/js/.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

/**
 * The version in a theme file's address: a hash of the file's contents (0.10.6). The owner uploads by FTP,
 * style.css and functions.php first, so a version taken from the theme went out before the new files were there
 * and visitors got 404s for the stylesheets and scripts. An address now changes only once its own file has
 * changed on the server, and it changes whenever the contents do: a file caught while FTP is still writing it,
 * a file replaced twice in one second, or one uploaded with its old time kept, each gets an address of its own.
 * The hash is xxh3 where PHP has it (8.1 and later), else crc32b; both read the theme's stylesheets, scripts and
 * fonts (about 1.5 MB) in a millisecond or two, from the server's file cache. Null when the file is missing.
 *
 * @param string $rel The file's path inside the theme folder, such as assets/css/base.css.
 */
function tbe_asset_version( string $rel ): ?string {
	$file = TBE_DIR . '/' . ltrim( $rel, '/' );
	$hash = is_file( $file ) ? @hash_file( tbe_asset_hash_algo(), $file ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors
	return false === $hash ? null : $hash;
}

/** The hash for asset versions: xxh3 where PHP has it, else crc32b. */
function tbe_asset_hash_algo(): string {
	return in_array( 'xxh3', hash_algos(), true ) ? 'xxh3' : 'crc32b';
}

/**
 * Enqueue a stylesheet from the theme, versioned by tbe_asset_version(), with the @font-face rules of the fonts
 * it uses (tbe_attach_font_faces()). While the file is missing (an upload still running) the handle is an empty
 * one: the stylesheets that depend on it and its inline CSS still load, and no address that answers 404 goes out.
 *
 * @param string   $handle Handle.
 * @param string   $rel    Path inside the theme folder.
 * @param string[] $deps   Handles it depends on.
 */
function tbe_enqueue_theme_style( string $handle, string $rel, array $deps = array() ): void {
	$ver = tbe_asset_version( $rel );
	if ( null === $ver ) {
		wp_register_style( $handle, false, $deps, TBE_VERSION );
		wp_enqueue_style( $handle );
		tbe_attach_font_faces( $handle );
		return;
	}
	wp_enqueue_style( $handle, TBE_URI . '/' . ltrim( $rel, '/' ), $deps, $ver );
	tbe_attach_font_faces( $handle );
}

/**
 * Enqueue a script from the theme, versioned and with the same empty handle as tbe_enqueue_theme_style()
 * while the file is missing.
 *
 * @param string     $handle Handle.
 * @param string     $rel    Path inside the theme folder.
 * @param string[]   $deps   Handles it depends on.
 * @param array|bool $args   In the footer, and the loading strategy, as wp_enqueue_script() takes them.
 */
function tbe_enqueue_theme_script( string $handle, string $rel, array $deps = array(), $args = array() ): void {
	$ver = tbe_asset_version( $rel );
	if ( null === $ver ) {
		wp_register_script( $handle, false, $deps, TBE_VERSION, $args );
		wp_enqueue_script( $handle );
		return;
	}
	wp_enqueue_script( $handle, TBE_URI . '/' . ltrim( $rel, '/' ), $deps, $ver, $args );
}

/**
 * The address of a theme file with its version (tbe_asset_version()), or '' while the file is missing.
 *
 * @param string $rel Path inside the theme folder.
 */
function tbe_asset_url( string $rel ): string {
	$ver = tbe_asset_version( $rel );
	return null === $ver ? '' : TBE_URI . '/' . ltrim( $rel, '/' ) . '?ver=' . rawurlencode( $ver );
}

/**
 * The theme's fonts: family, file and the characters each covers. Their @font-face rules are written here, not
 * in the stylesheets, so each address carries its file's version and a font whose file is missing (an upload
 * still running) is left out: the text falls back to the next face in its stack, and no 404 request goes out.
 */
function tbe_font_faces(): array {
	return array(
		'angel'         => array( 'Angel', 'assets/fonts/Angel.woff2', '' ),
		// EB Garamond (0.10.84): the text face, and the same files a tenth larger for labels, buttons and menus.
		'garamond'      => array( 'EB Garamond', 'assets/fonts/EBGaramond-Regular.woff2', '', '400 500', 'normal' ),
		'garamond-i'    => array( 'EB Garamond', 'assets/fonts/EBGaramond-Italic.woff2', '', '400 500', 'italic' ),
		'garamond-b'    => array( 'EB Garamond', 'assets/fonts/EBGaramond-SemiBold.woff2', '', '600 700', 'normal' ),
		'garamond-bi'   => array( 'EB Garamond', 'assets/fonts/EBGaramond-SemiBoldItalic.woff2', '', '600 700', 'italic' ),
		'garamond-ui'   => array( 'EB Garamond UI', 'assets/fonts/EBGaramond-Regular.woff2', '', '400 500', 'normal', '110%' ),
		'garamond-ui-i' => array( 'EB Garamond UI', 'assets/fonts/EBGaramond-Italic.woff2', '', '400 500', 'italic', '110%' ),
		'garamond-ui-b' => array( 'EB Garamond UI', 'assets/fonts/EBGaramond-SemiBold.woff2', '', '600 700', 'normal', '110%' ),
		'naskh'         => array( 'Noto Naskh Arabic', 'assets/fonts/NotoNaskhArabic-Regular.woff2', 'U+0600-06FF, U+0750-077F, U+08A0-08FF, U+FB50-FDFF, U+FE70-FEFF' ),
		'biblit'        => array( 'SBL BibLit', 'assets/fonts/SBL_BLit.woff2', '' ),
		'hebrew'        => array( 'SBL Hebrew', 'assets/fonts/SBL_Hbrw.woff2', 'U+0590-05FF, U+FB1D-FB4F' ),
		'greek'         => array( 'SBL Greek', 'assets/fonts/SBL_grk.woff2', 'U+0370-03FF, U+1F00-1FFF' ),
		'geez'          => array( 'Abyssinica SIL', 'assets/fonts/AbyssinicaSIL-Ethiopic.woff2', 'U+1200-139F, U+2D80-2DDF, U+AB00-AB2F' ),
		'estrangela'    => array( 'Estrangela', 'assets/fonts/Estrangela.woff2', 'U+0700-074F' ),
	);
}

/** The fonts each stylesheet carries the rules for. */
function tbe_font_face_handles(): array {
	return array(
		'tbe-base'      => array( 'angel', 'garamond', 'garamond-i', 'garamond-b', 'garamond-bi', 'garamond-ui', 'garamond-ui-i', 'garamond-ui-b' ),
		'tbe-login'     => array( 'angel', 'garamond', 'garamond-i', 'garamond-b', 'garamond-bi', 'garamond-ui', 'garamond-ui-i', 'garamond-ui-b' ),
		'tbe-reader'    => array( 'naskh' ),
		'tbe-scripture' => array( 'biblit', 'hebrew', 'greek', 'estrangela', 'geez' ),
	);
}

/**
 * The @font-face rules for some of the theme's fonts, with versioned addresses; a font whose file is missing is
 * left out.
 *
 * @param string[] $keys Keys of tbe_font_faces().
 * @param string   $q    The quote mark: TinyMCE takes its settings in double quotes, so it gets single ones.
 */
function tbe_font_face_css( array $keys, string $q = '"' ): string {
	$css   = '';
	$faces = tbe_font_faces();
	foreach ( $keys as $key ) {
		if ( ! isset( $faces[ $key ] ) ) {
			continue;
		}
		list( $family, $rel, $range ) = $faces[ $key ];
		$weight                       = $faces[ $key ][3] ?? 'normal';
		$style                        = $faces[ $key ][4] ?? 'normal';
		$adjust                       = $faces[ $key ][5] ?? '';
		$url                          = tbe_asset_url( $rel );
		if ( '' === $url ) {
			continue;
		}
		$css .= '@font-face{font-family:' . $q . $family . $q . ';src:url(' . $q . esc_url( $url ) . $q . ') format(' . $q . 'woff2' . $q . ');font-weight:' . $weight . ';font-style:' . $style . ';font-display:swap' . ( '' !== $adjust ? ';size-adjust:' . $adjust : '' ) . ( '' !== $range ? ';unicode-range:' . $range : '' ) . '}';
		if ( 'garamond' === $key ) {
			// Until EB Garamond arrives, Times scaled to its measurements stands in, so the swap moves little (0.10.29, 0.10.84).
			$css .= '@font-face{font-family:' . $q . 'EB Garamond Fallback' . $q . ';src:local(' . $q . 'Times New Roman' . $q . '),local(' . $q . 'Liberation Serif' . $q . ');size-adjust:93.88%;ascent-override:107.26%;descent-override:31.74%;line-gap-override:0%}';
		}
	}
	return $css;
}

/**
 * Attach the @font-face rules to the stylesheet that uses them, once per request, when it is enqueued.
 *
 * @param string $handle Handle of a theme stylesheet.
 */
function tbe_attach_font_faces( string $handle ): void {
	static $done = array();
	if ( isset( $done[ $handle ] ) ) {
		return;
	}
	$done[ $handle ] = true;
	$keys            = tbe_font_face_handles()[ $handle ] ?? array();
	$css             = $keys ? tbe_font_face_css( $keys ) : '';
	if ( '' !== $css ) {
		wp_add_inline_style( $handle, $css );
	}
}

/**
 * A preload line for one of the theme's fonts, at the same versioned address its @font-face rule names, or
 * nothing while the file is missing.
 *
 * @param string $rel Path inside the theme folder.
 */
function tbe_font_preload( string $rel ): string {
	$url = tbe_asset_url( $rel );
	if ( '' === $url ) {
		return '';
	}
	return sprintf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( $url ) );
}

/**
 * The theme's editor styles (base.css, scripture.css) in the classic editor's TinyMCE, which loads them by address:
 * each gets its file's hash as its version, and one whose file is missing is left out. The block editor needs
 * nothing of the kind: get_block_editor_theme_styles() reads each file from disk and puts its text inline, and
 * skips a file that is not there, so no address is requested or cached.
 *
 * @param string $css Comma-separated stylesheet addresses.
 */
function tbe_mce_css( $css ): string {
	$out  = array();
	$base = TBE_URI . '/';
	foreach ( array_filter( array_map( 'trim', explode( ',', (string) $css ) ) ) as $url ) {
		if ( 0 !== strpos( $url, $base ) ) {
			$out[] = $url;
			continue;
		}
		$rel = rawurldecode( (string) strtok( substr( $url, strlen( $base ) ), '?' ) );
		$new = tbe_asset_url( $rel );
		if ( '' !== $new ) {
			$out[] = str_replace( ',', '%2C', $new );
		}
	}
	return implode( ',', $out );
}
add_filter( 'mce_css', 'tbe_mce_css', 20 );

/**
 * The classic editor's TinyMCE gets the same font rules as the block editor, in its content_style setting, which
 * WordPress writes out in double quotes: the rules use single ones.
 *
 * @param array $init TinyMCE settings.
 */
function tbe_mce_font_faces( $init ) {
	$css = tbe_font_face_css( tbe_editor_font_keys(), "'" );
	if ( '' !== $css && is_array( $init ) ) {
		$init['content_style'] = trim( (string) ( $init['content_style'] ?? '' ) . ' ' . $css );
	}
	return $init;
}
add_filter( 'tiny_mce_before_init', 'tbe_mce_font_faces' );

/** The fonts the editor styles (base.css, scripture.css) use. */
function tbe_editor_font_keys(): array {
	return array( 'angel', 'garamond', 'garamond-i', 'garamond-b', 'garamond-bi', 'garamond-ui', 'garamond-ui-i', 'garamond-ui-b', 'biblit', 'hebrew', 'greek', 'estrangela' );
}

/** The editor loads base.css and scripture.css as editor styles; the fonts they use come with them. */
add_filter(
	'block_editor_settings_all',
	static function ( $settings ) {
		$css = tbe_font_face_css( tbe_editor_font_keys() );
		if ( '' !== $css && is_array( $settings ) ) {
			$settings['styles']   = (array) ( $settings['styles'] ?? array() );
			$settings['styles'][] = array( 'css' => $css );
		}
		return $settings;
	}
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		$deps = wp_style_is( 'twentytwentyfive-style', 'registered' ) ? array( 'twentytwentyfive-style' ) : array();

		tbe_enqueue_theme_style( 'tbe-base', 'assets/css/base.css', $deps );
		tbe_enqueue_theme_style( 'tbe-reader', 'assets/css/reader.css', array( 'tbe-base' ) );
		tbe_enqueue_theme_style( 'tbe-scripture', 'assets/css/scripture.css', array( 'tbe-reader' ) );
		tbe_enqueue_theme_style( 'tbe-components', 'assets/css/components.css', array( 'tbe-reader' ) );
		wp_add_inline_style( 'tbe-base', tbe_scheme_css() );
		tbe_enqueue_theme_script(
			'tbe-apparatus',
			'assets/js/apparatus.js',
			array(),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_localize_script(
			'tbe-apparatus',
			'tbeApparatus',
			array(
				/* translators: %s: the note's number */
				'note'  => __( 'Note %s', 'tbe-child' ),
				'close' => __( 'Close', 'tbe-child' ),
				'list'  => __( 'Go to the list of notes', 'tbe-child' ),
			)
		);

		tbe_enqueue_theme_script(
			'tbe-tooltips',
			'assets/js/tooltips.js',
			array(),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		$request = tbe_request();
		if ( $request && 'interlinear' === $request['view'] ) {
			tbe_enqueue_theme_style( 'tbe-interlinear', 'assets/css/interlinear.css', array( 'tbe-components', 'tbe-scripture' ) );
			tbe_enqueue_theme_script(
				'tbe-interlinear',
				'assets/js/interlinear.js',
				array(),
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}

		// The Gospel parallels: columns side by side (0.10.49).
		$gospels = $request && in_array( $request['view'], array( 'gospels', 'gospel', 'narrative' ), true );
		if ( $gospels ) {
			tbe_enqueue_theme_style( 'tbe-hubs', 'assets/css/hubs.css', array( 'tbe-components', 'tbe-scripture' ) );
			tbe_enqueue_theme_style( 'tbe-gospels', 'assets/css/gospels.css', array( 'tbe-hubs' ) );
			if ( 'narrative' === $request['view'] ) {
				tbe_toc_enqueue();
			}
		}

		// The Words of Jesus (0.10.64). Its lists and words table are those of the hubs.
		$words = $request && in_array( $request['view'], array( 'words', 'words-page' ), true );

		// The subject hubs (0.10.62). A Bible chapter lists the studies that read it, in a box base styles cover.
		$hubs = $request && in_array( $request['view'], array( 'hub', 'hub-topic', 'theology', 'theology-section' ), true );
		if ( $hubs ) {
			tbe_toc_enqueue();
			tbe_enqueue_theme_style( 'tbe-hubs', 'assets/css/hubs.css', array( 'tbe-components', 'tbe-scripture' ) );
		}
		// The evidence database and the questions index (0.10.65) share the filter form with the Words of Jesus.
		$evidence = $request && in_array( $request['view'], array( 'evidence', 'evidence-page', 'questions', 'difficulties', 'difficulty', 'prophecies', 'prophecy', 'lost-books', 'councils', 'council', 'creeds', 'movements', 'movement', 'doctrine', 'fathers', 'father', 'authors', 'author', 'canon', 'second-temple', 'atlas', 'atlas-journey', 'genealogy', 'genealogy-person', 'chronology' ), true );
		if ( $words || $evidence ) {
			tbe_enqueue_theme_style( 'tbe-hubs', 'assets/css/hubs.css', array( 'tbe-components', 'tbe-scripture' ) );
			tbe_enqueue_theme_style( 'tbe-filters', 'assets/css/filters.css', array( 'tbe-hubs' ) );
		}
		if ( $words ) {
			tbe_enqueue_theme_style( 'tbe-words', 'assets/css/words.css', array( 'tbe-filters' ) );
		}
		if ( $evidence ) {
			tbe_enqueue_theme_style( 'tbe-evidence', 'assets/css/evidence.css', array( 'tbe-filters' ) );
		}
		if ( $request && in_array( $request['view'], array( 'councils', 'council', 'creeds', 'movements', 'movement', 'doctrine', 'fathers', 'father', 'authors', 'author', 'canon', 'second-temple', 'chronology' ), true ) ) {
			tbe_toc_enqueue();
			tbe_enqueue_theme_style( 'tbe-history', 'assets/css/history.css', array( 'tbe-evidence' ) );
		}
		// The knowledge graph and the handbook of the research API (0.10.78).
		if ( $request && in_array( $request['view'], array( 'graph', 'graph-node', 'api' ), true ) ) {
			tbe_enqueue_theme_style( 'tbe-graph', 'assets/css/graph.css', array( 'tbe-components' ) );
		}
		// Colour for the two code examples of the research API, and only there (0.11.0).
		if ( $request && 'api' === $request['view'] ) {
			tbe_enqueue_theme_script(
				'tbe-prism',
				'assets/js/lib/prism.js',
				array(),
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}
		// The atlas, the genealogies and the chronology (0.10.77), and the small map of a place in the encyclopedia.
		if ( $request && in_array( $request['view'], array( 'atlas', 'atlas-journey', 'genealogy', 'genealogy-person', 'chronology', 'encyclopedia-entry' ), true ) ) {
			tbe_enqueue_theme_style( 'tbe-atlas', 'assets/css/atlas.css', array( 'tbe-components' ) );
		}
		if ( $request && in_array( $request['view'], array( 'atlas', 'atlas-journey' ), true ) ) {
			tbe_enqueue_theme_script(
				'tbe-atlas',
				'assets/js/atlas.js',
				array(),
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}
		if ( $request && 'lost-books' === $request['view'] ) {
			tbe_toc_enqueue();
			tbe_enqueue_theme_style( 'tbe-lost-books', 'assets/css/lost-books.css', array( 'tbe-evidence' ) );
		}
		// The difficulties database and the comparisons of the ancient texts (0.10.69).
		$compared = $request && in_array( $request['view'], array( 'difficulties', 'difficulty', 'prophecies', 'prophecy', 'comparison', 'manuscripts', 'manuscripts-hebrew', 'manuscript', 'witnesses', 'witness' ), true );
		if ( $compared ) {
			tbe_enqueue_theme_style( 'tbe-hubs', 'assets/css/hubs.css', array( 'tbe-components', 'tbe-scripture' ) );
			tbe_enqueue_theme_style( 'tbe-difficulties', 'assets/css/difficulties.css', array( $evidence ? 'tbe-evidence' : 'tbe-hubs' ) );
		}
		if ( $compared && in_array( $request['view'], array( 'comparison', 'witness' ), true ) ) {
			tbe_toc_enqueue();
		}
		if ( $evidence && in_array( $request['view'], array( 'evidence-page', 'difficulty', 'prophecy' ), true ) ) {
			tbe_toc_enqueue();
			tbe_enqueue_theme_script(
				'tbe-evidence',
				'assets/js/evidence.js',
				array(),
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}

		// The concordance, word frequency, the encyclopedia and the search's choices (0.10.68).
		if ( $request && ( 'search' === $request['view'] || 'concordance' === $request['view'] || 'word-frequency' === $request['view'] || str_starts_with( $request['view'], 'encyclopedia' ) || in_array( $request['view'], array( 'atlas', 'atlas-journey', 'genealogy', 'genealogy-person', 'graph', 'graph-node', 'api', 'plans', 'plan', 'notebook', 'notebook-shared' ), true ) ) ) {
			tbe_enqueue_theme_style( 'tbe-hubs', 'assets/css/hubs.css', array( 'tbe-components', 'tbe-scripture' ) );
			tbe_enqueue_theme_style( 'tbe-filters', 'assets/css/filters.css', array( 'tbe-hubs' ) );
			tbe_enqueue_theme_style( 'tbe-study-tools', 'assets/css/study-tools.css', array( 'tbe-filters' ) );
		}

		// The reading plans (0.12.0); the notebook's own pages and its Save button load theirs in inc/notebook.php.
		if ( $request && in_array( $request['view'], array( 'plans', 'plan' ), true ) ) {
			tbe_enqueue_theme_style( 'tbe-notebook', 'assets/css/notebook.css', array( 'tbe-study-tools' ) );
		}

		// The verse pages and the comparison (0.10.67). A chapter page has only their small form, in reader.css.
		$passage = $request && in_array( $request['view'], array( 'passage', 'compare' ), true );
		if ( $passage ) {
			tbe_enqueue_theme_style( 'tbe-hubs', 'assets/css/hubs.css', array( 'tbe-components', 'tbe-scripture' ) );
			tbe_enqueue_theme_style( 'tbe-filters', 'assets/css/filters.css', array( 'tbe-hubs' ) );
			tbe_enqueue_theme_style( 'tbe-interlinear', 'assets/css/interlinear.css', array( 'tbe-components', 'tbe-scripture' ) );
			tbe_enqueue_theme_style( 'tbe-passage', 'assets/css/passage.css', array( 'tbe-filters', 'tbe-interlinear' ) );
			tbe_enqueue_theme_script(
				'tbe-passage',
				'assets/js/passage.js',
				array(),
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}

		// Shape and motion go last so they refine everything above.
		$polish_deps = array( 'tbe-components', 'tbe-scripture' );
		if ( $request && 'interlinear' === $request['view'] ) {
			$polish_deps[] = 'tbe-interlinear';
		}
		if ( $gospels ) {
			$polish_deps[] = 'tbe-gospels';
		}
		if ( $hubs ) {
			$polish_deps[] = 'tbe-hubs';
		}
		if ( $words ) {
			$polish_deps[] = 'tbe-words';
		}
		if ( $passage ) {
			$polish_deps[] = 'tbe-passage';
		}
		if ( $evidence ) {
			$polish_deps[] = 'tbe-evidence';
		}
		if ( $compared ) {
			$polish_deps[] = 'tbe-difficulties';
		}
		tbe_enqueue_theme_style( 'tbe-polish', 'assets/css/polish.css', $polish_deps );
		// Note numbers, links and quotations (0.10.84); after polish so it has the last word on them.
		tbe_enqueue_theme_style( 'tbe-apparatus', 'assets/css/apparatus.css', array( 'tbe-polish' ) );
		// The second audit's refinements (0.11.0), and the script for the header, menu, tables and quick jump.
		tbe_enqueue_theme_style( 'tbe-refine', 'assets/css/refine.css', array( 'tbe-apparatus' ) );
		tbe_enqueue_theme_script(
			'tbe-shell',
			'assets/js/shell.js',
			array(),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_localize_script( 'tbe-shell', 'tbeShell', tbe_shell_strings() );

		if ( $request && in_array( $request['view'], array( 'chapter', 'interlinear' ), true ) ) {
			tbe_enqueue_theme_script(
				'tbe-audio',
				'assets/js/audio.js',
				array(),
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}

		if ( tbe_request() || is_singular( 'tbe_commentary' ) ) {
			tbe_enqueue_theme_script(
				'tbe-reader',
				'assets/js/reader.js',
				array(),
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}
	}
);

/** The words assets/js/shell.js shows, and the two addresses it asks. */
function tbe_shell_strings(): array {
	return array(
		'home'      => home_url( '/' ),
		'api'       => function_exists( 'tbe_api_on' ) && tbe_api_on() ? rest_url( 'tbe/v1/search' ) : '',
		'top'       => __( 'Back to top', 'tbe-child' ),
		'search'    => __( 'Go to a passage or search', 'tbe-child' ),
		'go'        => __( 'Go', 'tbe-child' ),
		'swipe'     => __( 'Scroll sideways for more →', 'tbe-child' ),
		'map'       => __( 'Notes and differences in this chapter', 'tbe-child' ),
		/* translators: %s: verse number */
		'noteAt'    => __( 'Note at verse %s', 'tbe-child' ),
		/* translators: %s: verse number */
		'differsAt' => __( 'Difference at verse %s', 'tbe-child' ),
		'diff'      => __( 'Mark differences', 'tbe-child' ),
		'diffNote'  => __( 'Words are compared with the first translation shown.', 'tbe-child' ),
		'jump'      => __( 'Go to a passage, a person or a study', 'tbe-child' ),
		'links'     => __( 'Links', 'tbe-child' ),
		/* translators: %d: number of suggestions */
		'results'   => __( '%d suggestions', 'tbe-child' ),
	);
}

/** Start fetching the Bible font early on reader pages. */
add_action(
	'wp_head',
	static function () {
		$request = tbe_request();
		// Only the pages that open with scripture (0.11.0); elsewhere the font is fetched if and when a verse shows.
		if ( $request && in_array( $request['view'], array( 'chapter', 'interlinear', 'passage', 'further-chapter', 'lxx-chapter' ), true ) ) {
			echo tbe_font_preload( 'assets/fonts/SBL_BLit.woff2' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in tbe_font_preload().
		}
		// The text and interface font sets every line, toolbar and button; fetched late, it re-wrapped the reading toolbar and
		// moved the page (layout shift 0.061 on the interlinear at 375 px). Fetch it first on every page (0.10.29).
		echo tbe_font_preload( 'assets/fonts/EBGaramond-Regular.woff2' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in tbe_font_preload().
	},
	1
);

/** A "Scripture" style for Quote blocks, so Bible quotations in commentary use the Bible font. */
add_action(
	'init',
	static function () {
		register_block_style(
			'core/quote',
			array(
				'name'  => 'scripture',
				'label' => __( 'Scripture', 'tbe-child' ),
			)
		);
	}
);

/**
 * Mobile-first patches (0.10.21): one sheet after every other front-end sheet, so it only refines them.
 */
add_action(
	'wp_enqueue_scripts',
	static function () {
		tbe_enqueue_theme_style( 'tbe-mobile-first', 'assets/css/mobile-first.css', array( 'tbe-refine' ) );
		// Print and "Save as PDF" (0.10.27): last of all, for paper only.
		tbe_enqueue_theme_style( 'tbe-print', 'assets/css/print.css', array( 'tbe-mobile-first' ) );
		$styles = wp_styles();
		if ( isset( $styles->registered['tbe-print'] ) && $styles->registered['tbe-print']->src ) {
			$styles->registered['tbe-print']->args = 'print'; // the media attribute
		}
	},
	99
);

/**
 * Give a table or a code block in the main text a way to scroll on its own on a narrow screen, and a way for a
 * keyboard to reach it: a bare table is wrapped in a labelled group, a code block takes tabindex 0 unless it has one.
 *
 * @param string $html Rendered text.
 * @return string
 */
function tbe_content_scroll_regions( $html ) {
	if ( is_admin() || ! in_the_loop() || ! is_main_query() ) {
		return $html;
	}
	$html = (string) $html;
	if ( false !== stripos( $html, '<table' ) ) {
		$attrs = ' role="group" tabindex="0" aria-label="' . esc_attr__( 'Table', 'tbe-child' ) . '"';
		$html  = (string) preg_replace_callback(
			'#<div\b[^>]*\b(?:tbe-tablewrap|tbe-scroll)\b[^>]*>(?:(?!</table>).)*</table>.*?</div>|<table\b.*?</table>#is',
			static function ( $m ) use ( $attrs ) {
				// A table already in the theme's own box stays as it is.
				return 0 === stripos( $m[0], '<table' ) ? '<div class="tbe-scroll"' . $attrs . '>' . $m[0] . '</div>' : $m[0];
			},
			$html
		);
	}
	if ( false !== stripos( $html, '<pre' ) ) {
		$html = (string) preg_replace( '#<pre\b(?![^>]*\btabindex\s*=)#i', '<pre tabindex="0"', $html );
	}
	return $html;
}
add_filter( 'the_content', 'tbe_content_scroll_regions', 25 );

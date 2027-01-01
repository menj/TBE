# TBE: The Bible Exposed (child theme)

Child theme of **Twenty Twenty-Five** for https://thebible.exposed.

**Scope: the complete ESV, the Hebrew Old Testament and the Greek New Testament, word by word.** Recorded readings exist for Genesis 1 (Hebrew) and Matthew 1 (Greek) so far. The interface is English only. Requires WordPress 6.7+ (the parent theme's minimum) and PHP 8.4+.

## Before you upload
- **Install Twenty Twenty-Five first.** This is a child theme; WordPress refuses it without its parent.
- **Hosting:** PHP 8.4+ with the `dom` and `mbstring` extensions (almost every host has both; without `dom` the glossary tooltips and scripture hover cards quietly switch off). The ZIP is about 41 MB, so check the host's upload limit (Appearance → Themes → Add New → Upload shows it), or upload by SFTP into the theme folder under `wp-content/themes/`. The folder may be called `tbe` or `TBE` (the live site uses `TBE`); the theme reads its own folder name at run time, and the Error pages tab gives the exact `.htaccess` lines for it.
- After activating, go to Settings → Permalinks and press **Save** once. Pretty permalinks (not "Plain") are required for `/bible/…`.
- **Uploading by FTP:** turn on "show hidden files" in the FTP client (in FileZilla: Server, Force showing hidden files), so the theme's `.htaccess` and `tools/.htaccess` go up with the rest. They keep the web server from serving `.git`, `tools/` and the Markdown files while they are on the server. Upload `functions.php` last, or use the temporary folder and rename in UPGRADING.md. While a file in `inc/` is missing or half-written, a visitor gets the 503 page with `Retry-After`, never a fatal error. The guard lives in `functions.php`, so it cannot cover `functions.php` itself: a visitor who arrives while that one file is half-written can get a PHP parse error. Each stylesheet, script, font and icon address carries a hash of its own file as `?ver=`, so an address changes only once its new file is on the server, and a font, brand icon or preload whose file is not there yet is left out. The theme writes the `@font-face` rules itself (`tbe_font_face_css()` in `inc/enqueue.php`), so a font's address carries its version too.

## Install
1. Install and keep **Twenty Twenty-Five** (the parent) on the site.
2. Download this repository as a ZIP (or zip its contents into a folder named `tbe` or `TBE`) and upload it under Appearance → Themes → Add New, then activate it. The theme files live at the repository root.
3. Add the ESV API token to `wp-config.php` (optional, only needed for the live fallback):
   ```php
   define( 'TBE_ESV_API_TOKEN', 'your-token' );
   ```
   Never commit the token. It is not stored in the database or shown in the admin.
4. Visit Settings → Permalinks and press Save once if `/bible/` returns a 404.

## Architecture

**Boot sequence.** WordPress loads Twenty Twenty-Five, then this theme's `functions.php`, which:
1. defines `TBE_VERSION`, `TBE_DIR` and `TBE_URI` (the last two from the stylesheet directory, so the folder name is never written down);
2. checks that every file in `tbe_theme_files()` and `tbe_theme_support_files()` is readable, and sends the static 503 page if one is missing (`tbe_incomplete_theme()`);
3. loads the files in `inc/` in the order `tbe_theme_files()` gives, inside a `try`, so a half-written file is caught too;
4. adds editor-style support and, on `init` at 99, flushes the rewrite rules once whenever `TBE_VERSION` changes (option `tbe_rewrite_version`).

**File map.**

| Path | Purpose |
|---|---|
| `functions.php` | Version, paths, the upload guard and the loader |
| `style.css` | The theme header only |
| `theme.json` | Block settings and styles on top of the parent's |
| `inc/settings.php` | The settings screen, defaults and colour schemes |
| `inc/bible.php`, `inc/canon.php` | Book data, the reference parser and the canon labels |
| `inc/routes.php`, `inc/reader.php` | The `/bible/` routes and the reader views |
| `inc/interlinear.php`, `inc/dss.php`, `inc/audio.php` | Interlinear pages, Dead Sea Scroll variants and recorded readings |
| `inc/toc.php` | The contents box: heading anchors, nesting, `[wp_toc]`, the automatic contents on pages, posts and glossary terms |
| `inc/lexicon.php`, `data/lexicon/` | The Strong's lexicon pages and their data (STEPBible TBESG and TBESH, CC BY 4.0; Metzger's frequency list) |
| `tools/build_lexicon.py`, `tools/build_metzger.py` | Build `data/lexicon/` from STEPBible and from Metzger's scan |
| `inc/further.php`, `data/further/`, `tools/build_meqabyan.py` | Books beyond the 66 read on the site: 1 to 3 Meqabyan (Wikisource, CC BY-SA 4.0; see its README.txt) |
| `inc/manuscripts.php` | The `/manuscripts/` pages and the note under a chapter (class `TBE_Manuscripts`) |
| `inc/esv-api.php`, `inc/quran.php` | The live ESV fallback and the Qur'an references |
| `inc/frontend-edit.php` | Front-end editing: the Edit / Add a note drawer built on core's block editor packages, for users who can edit |
| `inc/live-notes.php` | Live editing: private verse notes, the verse bar, pencils on commentary boxes, the home page article form and shortcuts |
| `inc/commentary.php`, `inc/entry-fields.php`, `inc/starter-commentary.php` | The commentary post type, its boxes, and the starter packs |
| `inc/glossary.php`, `inc/enrich.php` | The glossary, tooltips and scripture hover cards |
| `inc/search.php`, `inc/search-permalinks.php` | The Bible search and the `/search/term/` addresses |
| `inc/schema.php`, `inc/schema-nodes.php` | The JSON-LD graph (`tbe_ld_graph()`), and the node builders it uses |
| `inc/blocks.php`, `inc/site-links.php` | The theme's blocks and the template links under `home_url()` |
| `inc/article.php` | The single commentary page: breadcrumb, dek, meta row, answer box, contents, notes and sources, next step, related entries, the FAQ style and pattern, and the Key points and review box |
| `inc/contextual-links.php`, `data/link-map.json` | Contextual links in an entry, from the shared link map and the settings |
| `inc/enqueue.php` | Stylesheets, scripts, fonts and their versions |
| `inc/branding.php` | Favicon, touch icon, web app manifest, `/favicon.ico`, social preview and theme colour |
| `inc/error-pages.php`, `inc/error-page-html.php` | Drop-ins, static error pages and the Error pages tab |
| `inc/social.php`, `inc/progress.php`, `inc/unlist.php`, `inc/unlist-admin.php`, `inc/login.php` | Profile links, the reading bar, unlisted posts and the login screen |
| `inc/post-order.php`, `inc/post-order-admin.php` | The hand-set order of a term's posts, its Reorder screens and the Post order tab |
| `inc/gospels.php`, `data/gospels/` | The Gospel parallels at `/parallels/`: the table, the columns, the shared Greek words, the notes on where the Gospels differ and the chapter note |
| `inc/words.php`, `data/gospels/words.json` | The Words of Jesus at `/words-of-jesus/`: the filters, the six pages, the chapter note and the search line |
| `inc/translations.php`, `data/en/` | The English translations: the ESV, KJV, ASV, WEB, BSB, RV, YLT, Darby, Webster, BBE and, for Genesis to Deuteronomy, the JPS 1917 |
| `inc/passages.php`, `inc/passage-page.php`, `inc/passage-cite.php` | A passage and its address; the page of a verse or passage; its citations |
| `inc/featured.php`, `data/featured.json`, `assets/img/featured/`, `assets/css/featured.css` (0.10.76) | The banner over a page's title and the pictures on the tiles; `tools/build_featured.py` cuts them |
| `inc/pictures.php`, `data/pictures.json`, `assets/img/pages/` | The picture on a page, with its caption and credit; `tools/build_pictures.py` writes them |
| `inc/concordance.php`, `inc/grammar.php`, `data/concordance/` | The concordance at `/concordance/`; the grammar codes, their fields and words |
| `inc/word-frequency.php` | Word frequency at `/word-frequency/` |
| `inc/atlas.php`, `data/atlas/`, `assets/js/atlas.js`, `assets/css/atlas.css` (0.10.77) | The atlas at `/atlas/` and its journeys |
| `inc/genealogy.php`, `data/family.json`, `data/genealogies.json` (0.10.77) | The families at `/genealogy/` |
| `inc/chronology.php`, `data/chronology.json` (0.10.77) | The chronology at `/chronology/` |
| `inc/plans.php`, `data/plans/plans.json` (0.12.0) | The reading plans at `/reading-plans/` |
| `inc/notebook.php`, `assets/js/notebook.js`, `assets/css/notebook.css` (0.12.0) | The reader's notebook at `/notebook/`, shared lists at `/notebook/shared/`, and the Save button |
| `inc/graph.php`, `assets/css/graph.css` (0.10.78) | The knowledge graph at `/graph/` |
| `inc/api.php` (0.10.78) | The research API under `/wp-json/tbe/v1/` and its handbook at `/research-api/` |
| `inc/encyclopedia.php`, `data/encyclopedia/` | The Biblical Encyclopedia at `/encyclopedia/` |
| `inc/rate-limit.php` | The limits on costly searches and on the API |
| `inc/compare.php` | The passage comparison at `/compare/` |
| `inc/evidence.php`, `data/evidence/propositions.json` | The evidence database at `/evidence/`: the propositions, their filters and pages |
| `inc/difficulties.php`, `data/difficulties/difficulties.json` | The biblical difficulties at `/difficulties/`: the entries, their filters and pages |
| `inc/lost-books.php`, `data/lost/books.json`, `assets/css/lost-books.css` | The lost books at `/lost-books/`: the writings, their filters and the page |
| `inc/history.php`, `data/history/`, `assets/css/history.css` | Historical Christianity: the councils, the creeds, the early movements, the timeline of doctrine and the Patristic Library |
| `inc/bible-history.php` (0.10.75) | Who wrote each book, the canon lists and the Second Temple writings |
| `inc/prophecies.php`, `data/prophecies/prophecies.json` | The Messianic prophecies at `/prophecies/`: the entries, their filters and pages |
| `inc/gospel-tools.php`, `data/gospels/narratives.json` | The tools of the Gospel parallels: translations, the Greek in line, files to download, and the comparisons at `/parallels/crucifixion/` and `/parallels/resurrection/` |
| `inc/witnesses.php`, `data/manuscripts/witnesses.json` | The manuscripts themselves at `/manuscripts/witnesses/` |
| `inc/text-comparisons.php`, `data/manuscripts/old-testament.json` | Verses of the Old Testament in four ancient texts, at `/manuscripts/hebrew/{id}/` |
| `inc/questions.php` | The questions index at `/questions/` |
| `inc/filters.php` | The filter form and the page links that the lists and study tools share |
| `inc/note-types.php` | The types of commentary, the evidence and reception labels and their editor box |
| `inc/site-map.php`, `inc/site-map-provider.php` | The site map page `/sitemap/`, the theme's XML sitemap parts and the sitemap stylesheet |
| `inc/seo.php` | Titles, descriptions, canonicals, robots and sharing tags on every page; defers to Rank Math or Yoast SEO |
| `inc/hardening.php`, `inc/sitemaps.php`, `inc/dev-files.php` | Hardening and probes, sitemaps, and the dev-file clean-up |
| `inc/hubs.php`, `data/hubs/` | The subject hubs at `/peccatism/` and `/saviourism/`: landing pages, studies, sources, the chapter note and the search section |
| `inc/theology.php`, `data/hubs/` | Theological Studies at `/theological-studies/` and its ten one-page subjects |
| `assets/css/` | `base.css` (tokens, chrome), `reader.css`, `scripture.css`, `components.css`, `interlinear.css`, `gospels.css` (the Gospel parallels), `hubs.css` (the subject hubs), `words.css` (the Words of Jesus), `passage.css` (the verse pages and the comparison), `filters.css` (the shared filter form), `evidence.css` (the evidence database and the questions index), `difficulties.css` (the biblical difficulties and the comparisons of the ancient texts), `polish.css`, `mobile-first.css` (loaded last, phone patches) (loaded last), `article.css` (single commentary pages), `progress.css`, `social.css`, `apparatus.css` (note numbers, note lists, margin notes and the phone slip, link and quotation styles, half brackets), `login.css`, `admin.css` |
| `assets/js/` | `reader.js`, `tooltips.js`, `interlinear.js`, `audio.js`, `article.js` (the sticky contents bar), `progress.js`, `admin.js`, `admin-entry.js`, `unlist-admin.js`, `apparatus.js` |
| `assets/fonts/`, `assets/img/`, `assets/audio/` | Fonts with their licences, brand and social images, recordings |
| `data/esv/{book}/{chapter}.json` | Bundled ESV text, one file per chapter (1,189) |
| `data/books.json`, `data/canons.json`, `data/jewish-names.json` | The 66 books and their order, the canons, the Jewish book names |
| `data/interlinear/` | Hebrew Old Testament and Greek New Testament, word by word (STEP Bible, CC BY 4.0; see its README.txt) |
| `data/jps/`, `data/jps-versification.json`, `data/dss/`, `data/audio/` | JPS 1917 text, Dead Sea Scroll comparisons, word timings |
| `data/manuscripts/passages.json` | The manuscripts section: each passage, each early manuscript's reading and text, the editions and the English (CNTR, CC BY-SA 4.0; see its README.txt) |
| `data/manuscripts/readings.json` | What is said of the places where the copies have different words: the reading counted, the later copies, the reasons and sources |
| `data/commentary/` | The starter commentary packs |
| `templates/`, `parts/` | Block templates (front page, reader, commentary and glossary single and archive, 404), header and footer |
| `errors/` | The theme's own static error pages, built by `tools/build_error_pages.php` |
| `tools/` | Build scripts and self-tests, refused on the web and removed from a live site |
| `tools/fetch_esv.py` | Downloads the ESV text slowly and resumably (default one request every 15-30 s; stops on any rate-limit reply; `--max N` per run) |
| `tools/build_interlinear.py` | Downloads the open STEPBible data and builds `data/interlinear/` |
| `data/manuscripts/editions.json`, `assets/img/manuscripts/books/` | The UBS and Swanson evidence for each passage, and the scanned pages |
| `tools/commons_api.py` | A polite Wikimedia Commons client: search, licence and author (Commons, else Toolforge), download a resized copy |
| `tools/fetch_manuscript_images.py`, `data/manuscripts/images.json`, `assets/img/manuscripts/` | The manuscript photographs from Wikimedia Commons, their list and credits |
| `tools/build_manuscripts.py` | Clones the CNTR transcriptions, reads CNTR's translation pages, and builds `data/manuscripts/passages.json` |
| `tools/ttf2woff2.js` | Dependency-free lossless TTF to WOFF2 converter |

## At a glance
- Version 0.12.1. WordPress 6.7 or later with Twenty Twenty-Five, PHP 8.4 or later with `dom` and `mbstring`. On older PHP, WordPress will not activate the theme, and an installed copy shows administrators a notice on every admin screen until PHP is upgraded (`tbe_php_notice()` in `functions.php`).
- Apache 2.2 or 2.4 reads the theme's `.htaccess` and `tools/.htaccess` as they are. On Nginx those files do nothing; add the lines under "Nginx" below to the server block.
- Multisite works: each site keeps its own settings, and one site writes the shared error pages (see Error pages).
- The theme makes no call to another site from a visitor's browser. With Web Vitals on, the browser sends its figures to this site only. The server calls the ESV API only for a chapter the bundle lacks, and only with a token.

## Tags (0.10.53)

Every starter pack entry has a `tags` list and every site update post in `data/site/content.json` has one: three to six, lower case, no repeats (`tbe_tags_clean()`). The pack import sets them with `tbe_pack_tags()` (an entry without `tags` falls back to its `themes`, lower-cased). They are not part of an entry's fingerprint, so a change of tags never marks an entry as changed text. The update step `post_tags` (0.10.53) applies them to entries and posts already on a site, by `tbe_pack_key` and by slug, and removes the old capitalised theme tags that no post uses any more. `tools/test_tags.php` checks the data.

## Text, notes, link previews and the login address (0.10.52)

Four tools that were plugins are built in, each with its own tab under Appearance, TBE, and nothing to install.

- **Text** (`inc/text-setting.php`, `assets/css/text-setting.css`). Body classes `tbe-justify`, `tbe-justify-hyphens` and `tbe-justify-wide` switch the static rules; only `justify_exclude` is printed inline, after `tbe_text_clean_selectors()` strips anything that is not a selector. Applies to singular entries outside the Bible reader. The rules skip centred and right-aligned text, right-to-left text, `:lang(grc|he|hbo|ar|syc)`, scripture, citations, notes, captions and tables. `text_widows` and `text_dashes` run on `the_content` at priority 25, on text nodes only. Settings: `justify` (on), `justify_hyphens` (on), `justify_narrow` (off), `justify_exclude`, `text_widows` (off), `text_dashes` (off). Filter `tbe_text_setting`.
- **Notes** (`inc/inline-notes.php`, `assets/css/inline-notes.css`). `the_content` at priority 9, before paragraphs are made, turns `((text))` into `<sup class="tbe-noteref">` links and a list `<ol class="wp-block-footnotes tbe-notes">`, with links both ways (`tbe-note-{post}-{n}`, `tbe-noteref-{post}-{i}`). The way back quotes the three words before the number (`tbe_notes_quote()`). On a commentary page whose template has the Notes and sources block, the list is added to the WordPress footnotes there. Outside a single entry the notes are removed. Settings: `notes_inline`, `notes_combine`, `notes_tips` (on), `notes_style`. Filter `tbe_notes_markers`.
- **Link previews** (`inc/link-previews.php`, `assets/vendor/link-preview/`). The vendored MIT script, made light only (its dark rules removed), loads only when the entry has a Wikipedia link or a `data-wp-title` word, and is started on the entry's text with `detectLinks` and the light scheme. Previews are fetched from `*.wikipedia.org`, allowed in `connect-src`. Setting: `link_previews` (on). Filter `tbe_link_previews`.
- **Login address** (`inc/login-address.php`, loaded right after the settings). The request is read as the theme loads, ahead of `wp_loaded`, where the old addresses get the 404 page and the new one serves `wp-login.php`. `site_url`, `network_site_url` and `wp_redirect` turn links to `wp-login.php` into the new address. Off on multisite, while another plugin moves the address (filter `tbe_login_address_taken`), and with `TBE_LOGIN_ADDRESS_OFF`. `tbe_login_slug_clean()` refuses query variables, WordPress's own names, words under four letters and words a post or page already uses.
- `tools/test_built_in_tools.php` checks all four, and that none of their files carries a product name.

## Security gate (0.10.51)

The repository blocks a change while GitHub reports an open security alert. `.github/workflows/security-gate.yml` runs Security Gate 0.1.0 by LESIS (MIT), kept unchanged in `tools/security-gate/` (removed from the live theme with the rest of `tools/`), with a limit of 0 at every severity:

- Code scanning alerts, read with the workflow's own token. CodeQL (`.github/workflows/codeql.yml`) scans the JavaScript and the workflows on every change and weekly. Until its first analysis exists the step passes with a note.
- Dependabot and secret scanning alerts, read with the `SECURITY_GATE_TOKEN` secret. Without it the step passes with a notice.
- `.github/dependabot.yml` checks the workflow actions, Composer and npm weekly. `SECURITY.md` says how to report a problem privately. Checkouts in the workflows do not keep the token on disk.

## Citations and closing marks (0.10.50)

These features load through the normal theme file list. They use the active light colour scheme and the theme asset helpers. They need no plugin, build step or external service. Citation boxes appear automatically on posts and commentary entries; closing marks start off. Change either under Appearance, TBE, or place them by hand with the blocks or shortcodes, which work either way. The stylesheet loads only on a page that shows one of them. Automatic display skips reader routes, feeds, excerpts, archives and password prompts.

- `inc/publishing.php` registers `tbe/citation` and `tbe/closing-mark`, loads the editor controls in the block editor and commentary drawer, and extends the existing schema graph. Scholarly articles retain their existing article ID, authorship and citations. The Google Scholar and extra Open Graph tags stand down with the supported SEO plugins.
- `inc/publishing-settings.php` supplies the Citations and Closing marks tabs under Appearance, TBE. The options `tbe_citations` and `tbe_closing` are separate so saving one tab leaves the others alone.
- `inc/citations.php` renders `[cite]`, `[tbe_cite]`, `[cite_bibliography]` and `[tbe_bibliography]`. Use `[cite mode="inline" style="ieee"]` followed by `[cite_bibliography style="mla"]` for linked markers and return links. The bibliography belongs to the current entry. Use `mode="bibliography"` for a single formatted reference. The box accepts `formats`, `exclude_formats`, `custom_author`, `show_toggle`, `show_copy` and `show_export`. Inline references accept `page` and `link`.
- `inc/closing-marks.php` handles `[tbe_mark]`, automatic placement, the post override `_tbe_hide_mark`, and the notes moved by the commentary template. It protects quotes, lists, tables, FAQs, microdata, code and footnotes. A custom selector takes a single class or ID. A missing target places the mark at the end.
- `inc/publishing-compat.php` handles old storage keys, block names and shortcodes. An active provider keeps control of its own automatic output. After deactivation an administrator visit copies settings, previous counts and up to 100 post overrides per visit. The original data stays in place. The theme reads remaining overrides directly until migration finishes.
- `inc/citation-stats.php` uses the site table `tbe_citation_events` for optional counts, created when enabled or when importing history. The AJAX action `tbe_citation_count` accepts views, copies and downloads. Counting defaults to off. With consent required, a missing signal blocks collection. The `tbe_citation_consent` filter accepts true or false, and `tbe_citation_optout` blocks counting when true. Daily event `tbe_citation_retention` expires old counts after 90 days by default. The administrator action `tbe_clear_citation_counts` clears the theme counts.
- `assets/js/citations.js` switches the single rendered reference and handles copying, keyboard controls and local downloads in BibTeX, RIS, EndNote, CSL-JSON, CFF and Dublin Core XML. The other assets are `assets/js/publishing-editor.js`, `assets/js/publishing-settings.js` and `assets/css/publishing.css`.

Run `php tools/test_publishing.php` for the standalone checks. For a WordPress smoke test, save each tab, switch a commentary entry between automatic and manual placement, check a previous block in the editor, and confirm that one article node and one closing mark appear. Verify an excluded entry and an ordinary Bible chapter separately.

## Test and release
```bash
set -e
for t in tools/test_*.php; do php "$t"; done
for f in functions.php inc/*.php tools/*.php; do php -l "$f" >/dev/null; done
php tools/build_error_pages.php --check
python3 tools/check_packs.py
```
With `set -e` the first failure stops the run with a non-zero exit code.

Since 0.10.38 the same checks run with standard tools, and GitHub Actions runs them on PHP 8.4 for every pull request and every push to `main` (`.github/workflows/ci.yml`):

```bash
composer install
vendor/bin/phpcs -q
vendor/bin/phpunit
```

```bash
npm ci
npm run lint
```

- `composer.json` holds the development tools only: the WordPress Coding Standards, PHPCompatibilityWP and PHPUnit. The theme needs no Composer package to run.
- `phpcs.xml.dist` is the coding standard: WordPress-Extra and the WordPress security sniffs, PHP 8.4 compatibility and the `tbe-child` text domain. The few house-style sniffs it leaves out are listed in the file with the reason.
- `phpunit.xml.dist` runs `tools/phpunit/ThemeScriptsTest.php`, which runs every `tools/test_*.php` in its own PHP process, one test case each. New checks can be ordinary PHPUnit tests in `tools/phpunit/`.
- `package.json`, `eslint.config.mjs` and `.stylelintrc.json` lint `assets/js/` and `assets/css/`. The theme has no build step.
- `vendor/` and `node_modules/` are not committed. These files and folders are refused by the theme's `.htaccess` and removed from a live site with the other development files (`tbe_dev_top_names()` in `inc/dev-files.php`). A release bumps `Version:` in `style.css`, `TBE_VERSION` in `functions.php` and `Stable tag:` in `readme.txt`, adds the entry to `CHANGELOG.md` and its short form to `readme.txt`, and adds a note to `UPGRADING.md` when the owner must act. `SSOT.md` holds the full checklist.

## The home page as a story
`templates/front-page.html` reads top to bottom as one argument, the way the site works: make the claim, open the text, show what the notes find, then hand the reader the whole text.

| Step | Section | Its job |
|---|---|---|
| 1 | Hero: the broken cross, the name, the tagline | The claim: textual criticism, critical commentary and reflection on the Bible (the tagline, Appearance → TBE). |
| 2 | Passage search, in the hero | The reader's question: go straight to any passage or word. |
| 2a | "Start reading today" panel (`.tbe-quick`), then "Ways to study", eight cards (`.tbe-tiles`) | Where to go next: books, interlinear, commentary, lexicon, manuscripts, Gospel parallels, Septuagint, index (0.10.54, layout after a Bible portal's front page). "Studies by subject" follows with Theological Studies, the two subject hubs, the Words of Jesus, the evidence database, the biblical difficulties and the questions index (0.10.62 to 0.10.69). |
| 2a+ | "Popular passages" chips (`.tbe-passages`) and "Listen" cards (`.tbe-tiles--pair`) | Quick entry points: ten well-read chapters, and the two recorded readings (0.10.57). |
| 2b | Approach note (`.tbe-approach`) | How the site reads the text: critically, manuscripts first, with proposals labelled (0.10.55). |
| 3 | "Latest commentary", the six latest notes | The evidence. Its line says each note is filed under the passage it reads, so it can be checked against the text. |
| 4 | "Read the text yourself", the Read the books, Interlinear and Browse commentary buttons | The next step: the 66 books of the ESV with the Hebrew and Greek beneath them. |

The buttons sat in the hero until 0.10.4 and now close the page; the header menu carries the same links at the top. The templates write their links as root paths (`/bible/`); `inc/site-links.php` turns them into full addresses under `home_url()` as each block renders, so a subfolder install keeps them inside the site. A new template link to another section goes in `tbe_site_link_sections()`. Each section heading is an ornamented `h2` followed by one line (`.tbe-section-lede`). A front-page template saved in the Site Editor keeps its own layout; reset it (Appearance → Editor → Templates → Front page → Reset) to take this one.

## Settings (Appearance → TBE)
Tabbed: **General** (tagline, structured data), **Appearance** (three colour schemes, burgundy and gold by default, or fully custom colours, and the switch for the pictures over the titles), **Reader and commentary** (text size, verse numbers, section names), **Commentary pages** (contents and its style, the answer box, the next step and its mid-article line, related entries, an Ask a question page, contextual links), **Reading bar** (on or off, where it shows, top or bottom, height, colours), **Live editing** (private verse notes, the home page article form, shortcuts), **Profile links** (the address of each of the site's profiles), **Post order** (the post types and taxonomies to order by hand, and where a new post goes), **ESV and licence** (token status, local-text count, live fallback, copyright notice), **Login screen** (the theme's dress on wp-login.php on or off, a logo URL, a line above the form), **Starter commentary** (import the packs again as drafts) and **Error pages** (the drop-ins, the static copies and the `.htaccess` lines). The search base is set under Settings → Permalinks.

Every setting is one key in the option `tbe_settings`, read with `tbe_setting( $key )` and merged with the defaults in `inc/settings.php`, which also draws the tabs (`tbe_render_settings_page()`). The Error pages tab is drawn by `tbe_render_errors_tab()` in `inc/error-pages.php`; the Starter commentary tab by `inc/starter-commentary.php`. The keys, by tab:

| Tab | Keys |
|---|---|
| General | `tagline`, `schema`, `pack_sync`, `error_pages` |
| Appearance | `scheme`, `colors`, `featured_pictures` |
| Reader and commentary | `font_scale`, `verse_numbers`, `layout`, `boxes_open`, `glossary_tooltips`, `ref_cards`, `label_textual`, `label_critical`, `label_islamic`, `label_reflection` |
| Commentary pages | `toc`, `toc_style`, `answer_box`, `next_step`, `mid_next`, `related_count`, `ask_url`, `ctx_out`, `ctx_out_max`, `ctx_own_max`, `ctx_extra` |
| Reading bar | `progress`, `progress_types`, `progress_position`, `progress_height`, `progress_color`, `progress_track` |
| Profile links | `social_profiles` |
| Post order | `post_order` (post type => taxonomies), `order_new_first` |
| ESV and licence | `esv_live_fallback`, `copyright` |
| Login screen | `login_design`, `login_logo`, `login_message` |

## Built in from four plugins (0.8.0)
The theme does the work of the Minimalist Social Icons Pack, Reading Progress Bar, Unlist Posts & Pages and Pretty Search Permalinks. None of them existed in the theme before. The last three turn themselves off while their plugin is active, so nothing runs twice.

- **Profile links** (`inc/social.php`, `assets/css/social.css`, `assets/img/social/`). Forty-five icons from the Minimalist Social and Platform Icons Pack (2026), GPL, stripped of their titles; the twelve networks of before come first and keep their order (0.10.27). Each is inline SVG filled with `currentColor`, marked `aria-hidden` and `focusable="false"`, inside a link named by its `aria-label` and 44 pixels square. The footer carries the `tbe/social` block; the `[tbe_social]` shortcode puts the row anywhere else. With no address set, nothing prints and the stylesheet does not load. The pack's LinkedIn and Scribd icons are Font Awesome's under CC BY 4.0; they keep Font Awesome's own viewBox and licence comment, and the Sources page credits them. The pack's notes are in `assets/img/social/README-PACK.txt`. Filter: `tbe_social_networks`.

## Which Bible? (0.10.28)
`inc/which-bible.php` renders `/which-bible/` (rewrite `^which-bible/?$`, view `which-bible` in `tbe_request()`). It reads the book counts it explains from `data/canons.json` notes, the Samaritan counts by summing `data/sp/` (`tbe_which_bible_sp_counts()`, kept a day in a transient keyed by `TBE_VERSION`), the passages from `TBE_Manuscripts::passages()` and the dropped books from `TBE_Further::book()`, and links every point to its evidence. The graphic `assets/img/which-bible.png` is drawn by `node tools/build_which_bible_graphic.js` (Playwright); edit the numbers there and run it again. By the owner's rule the page says nothing about Islam.

## Print and Save as PDF (0.10.27)
`assets/css/print.css` (handle `tbe-print`, enqueued last at priority 99 with its `media` set to `print`) follows the Hartija CSS Print Framework (Vladimir Carrer, MIT; `assets/css/LICENSE-HARTIJA.txt`): black on white, a serif face, `break-after: avoid` on headings, orphans and widows at 3, the address of an outside link after it, `thead` repeated, rows and verses kept whole. It hides the site's chrome (`.tbe-header`, `.tbe-footer`, the menu, `.tbe-toolbar`, tooltips, `.tbe-progress`, the editing drawer, buttons, audio) and always prints `.tbe-copyright`, `.tbe-source` and the BDB credit. The reading toolbars (`tbe_reader_toolbar()`, the further-book chapter) carry a `[data-tbe-print]` button; `assets/js/reader.js` calls `window.print()` and, on `beforeprint`, opens every closed `<details>` and closes them again on `afterprint`. Server-side PDF tools (headless Chrome from PHP, a Node web-to-print command line) are not used: they need Chrome or Node on the web server, and the browser's Save as PDF gives the same page.
- **Reading progress bar** (`inc/progress.php`, `assets/css/progress.css`, `assets/js/progress.js`). It shows on single posts, pages and commentary notes, and on Bible chapter and interlinear pages, as chosen on the Reading bar tab. It never shows on the home page. The script uses a passive scroll listener with one `requestAnimationFrame` per frame and moves the fill with a transform; reduced motion drops the transition. Above 600 pixels a top bar starts under the admin bar, and below that the admin bar covers it until it scrolls away. The bar is `aria-hidden`, because the scroll bar already says how far down the page you are and a live `progressbar` would be announced on every scroll.
- **Unlisted posts** (`inc/unlist.php`, `inc/unlist-admin.php`, `assets/js/unlist-admin.js`). Each public post type, commentary and glossary terms included, gets an Unlist box in the editor sidebar, an Unlisted column, Quick Edit and Bulk Edit, the "Unlisted" post state and an "Unlisted (n)" view. An unlisted entry opens at its address. It is left out of the home page, archives, feeds, search, REST collections, the commentary boxes under the verses, the commentary index, the core and Rank Math sitemaps, `wp_list_pages()`, the page-list block and the previous and next links. Its head carries `noindex`, through `rank_math/frontend/robots` when Rank Math is active. Admin screens, and AJAX calls from this site's admin, still see it. Each entry keeps its state in the post meta `_tbe_unlisted`, and every save rebuilds the option `tbe_unlisted` from it, so two saves at once cannot undo each other. The list is mirrored to the plugin's `unlist_posts`, and a change the plugin later makes to that list is taken over on the theme's next read. `tbe_unlisted_live_ids()` returns whichever list is live. Filter: `tbe_unlist_enabled`.
- **Search addresses** (`inc/search-permalinks.php`). `/?s=term` answers 301 to `/search/term/`, and `/?s=term&paged=2` to `/search/term/page/2/`. Other query arguments are kept, arrays such as `post_type[]` included, and an empty search is not redirected. Set the base under Settings → Permalinks → Optional (option `tbe_search_base`): lower-case letters, digits and hyphens. A base the theme's own routes use (`bible`, `interlinear`, `credits`, `sources`, `commentary`, `section`, `glossary`) one WordPress keeps, or a live category, tag, post type or taxonomy base is refused with a notice, and `search` is used instead (filter `tbe_search_reserved_bases`). When the base in force differs from the one the rewrite rules were built with (`tbe_search_rules_base`), the rules are flushed once. The Bible search at `/bible/search/` is its own route and is unchanged. The rules are flushed by the existing version check in `functions.php`, never on an ordinary load. Filter: `tbe_search_permalinks_enabled`.

`php tools/test_plugin_features.php` checks the unlisted filtering and the search addresses.

## Login screen (0.9.0)
`inc/login.php` and `assets/css/login.css`: the broken-cross mark and the name in Angel above the form, linking home, on the active colour scheme. Every screen wp-login.php serves is covered, the session-expired box included. Body classes `tbe-login` and `tbe-login--interim`; title "<screen> | <site name>" under 60 characters. It steps aside while a login styling plugin is active (filter `tbe_login_plugin_active`) and builds no login address, so WPS Hide Login keeps working. `php tools/test_login.php` checks it.

## How a chapter is laid out
Modelled on the verse-by-verse commentary book format, with web-only improvements:
- **Chapter opener**: chapter number, book title, an optional **chapter introduction**, and a clickable list of the notes in the chapter. Book pages show a **book introduction**.
- **Verse by verse**: each verse is its own line (switch to continuous paragraphs with one click). A **commentary box** sits directly under the verse it discusses; a ✦ beside the verse opens it and lights up every verse it covers.
- **Footnotes pop up on hover** instead of sending you to the back of the page.
- **Scripture references in commentary** (`John 3:16`, `Rom 8:28`, `Qur'an 112:1-4`, `Q 2:255`) become links with a hover card showing the ESV verse; Qur'an references open quran.com.
- **Glossary terms** are underlined once per note with a tooltip and a link to the term page. The Bible text itself is never annotated.
- **Textual variants table** and **Qur'an cross-references** (validated against the 114 surahs) can be attached to any note.
- **Commentary by passage** at `/bible/index/` (by passage, theme and section), **glossary** at `/glossary/`, **search** at `/bible/search/`.

## Shape and motion
`assets/css/polish.css` (loaded last) holds the rounded corners, soft shadows and hover states. Radii are tokens (`--tbe-radius-sm`, `--tbe-radius`, `--tbe-radius-lg`, `--tbe-radius-pill`), and every hover colour is mixed from the active scheme (accent, gold, rubric), so custom colours follow automatically. Old Testament books answer in burgundy and New Testament books in gold; chapter numbers fill with burgundy, bronze or red gradients; verses wash gold; notes, interlinear words and cards lift with a coloured glow; section chips take the colour of what they name. Text on every filled hover keeps at least 4.9:1 contrast. With "reduce motion" on, colours still change but nothing moves.

## Structured data (schema.org)
Every page outputs one JSON-LD graph (`inc/schema.php`), switchable under Appearance → TBE → General:
- **Site-wide:** `Organization`, `WebSite` with a `SearchAction`, the page itself (`WebPage`, `CollectionPage`, `ItemPage` or `SearchResultsPage`), a `BreadcrumbList`, the header and footer (`WPHeader`, `WPFooter`) and each navigation link (`SiteNavigationElement`).
- **The Bible:** the ESV edition as a `Book` (publisher and copyright holder Crossway), each biblical book as a `Book`, each chapter as a `Chapter`, each verse as a `Quotation`.
- **Commentary:** each note is an `Article` about the verses it covers, with its sections, themes, author and dates; its variants table is a `Table`; its Qur'an cross-references and its footnotes are `citation`s; the glossary terms it uses are `mentions`. On the note's own page the `ItemPage` carries `speakable` (`.tbe-dek`, `.tbe-answer`, when shown), and a `FAQPage` node lists the questions of its FAQ-style Details blocks, only when there are some on the page (`tbe_article_ld()`).
- **Glossary:** a `DefinedTermSet` of `DefinedTerm`s (with alternate names).
- **Interlinear:** the Hebrew of each verse as a `Quotation` (`inLanguage` `he`, a `workTranslation` link to the ESV verse) and the STEPBible `Dataset` it came from.
- **Search and index:** results and the commentary index as `ItemList`s.

Individual interlinear words are not marked up: schema.org has no suitable type, and hundreds of nodes per page would only add weight. Check the output with `python3 tools/check_schema.py page.json`, which tests every type, property and cross-reference against the official vocabulary (downloaded to `tools/.cache/` on first use).

## Interlinear (Hebrew and Greek)
Each Old Testament chapter links to a word-by-word Hebrew interlinear at `/bible/{book}/{chapter}/interlinear/`: Hebrew in SBL Hebrew, running right to left, with English gloss, transliteration, Strong's number, root word and grammar. Hover or focus a word for its root, meaning and grammar spelled out. Readers can switch each layer on or off and hide the vowel points or cantillation marks. Qere corrections and other variant readings are outlined and flagged.

Every New Testament chapter has the same page in Greek: SBL Greek, left to right, the Nestle-Aland 28th edition with the same layers, plus Robinson-style grammar spelled out. Words that are in other editions (the Textus Receptus, for example) but not in the Nestle-Aland text are outlined, and a toggle shows or hides the flags.

Data: STEP Bible (https://www.STEPBible.org), CC BY 4.0, based on work at Tyndale House Cambridge.

## Recorded readings (audio)
A chapter can have a recording, timed word by word. The interlinear page then shows a player, a play button on every verse, click-a-word-to-hear, and highlights the word being read. **Genesis 1** (Hebrew) and **Matthew 1** (Greek) are done. Files: `assets/audio/{he|gr}/{book}-{chapter}.mp3` (web copy) and `data/audio/{he|gr}/{book}-{chapter}.json` (start/end time of every word, and a flag for the words whose timing is only an estimate). Add a `"credit"` line to that JSON to show a credit under the player.

`tools/align_audio.py` makes the timings: a speech model (faster-whisper) finds when words are spoken, and a global alignment matches what it heard against the exact Hebrew words we already have, so timings are tied to the known text rather than to a transcription. Boundaries are then snapped to the quietest instant nearby. Editors see a **Check timings** button that outlines the estimated words so they can be checked by ear. For Genesis 1: 434 words, 97% matched by sound, 94% confident, and every verse cut from the recording by these timings is heard by the model as that verse. The recording starts with about 20 seconds of spoken introduction; the timings begin at verse 1.

## Front-end editing
`inc/frontend-edit.php`, `assets/js/frontend-edit.js` and `assets/css/frontend-edit.css` give signed-in users a drawer for commentary notes. On a note, "Edit this note" opens it for a user who may edit it; on a Bible chapter, "Add a note here" opens a blank note with the chapter filled in for a user who may create notes. The drawer is built from WordPress's own packages (`wp-block-editor`, `wp-components`, `wp-block-library`, `wp-format-library`, `wp-api-fetch`), loaded only for those users, and saves through `/wp/v2/tbe_commentary` as the signed-in user. **Save** keeps the note's state; **Publish** (shown only to users who may publish) makes a draft public. New notes start as drafts. The passage goes with the request as `tbe_passage_text`: `rest_pre_insert_tbe_commentary` refuses one that is not a real reference, and `rest_after_insert_tbe_commentary` stores it with `tbe_store_passage()`, the function the meta box uses as well.

## Live editing
`inc/live-notes.php`, `assets/js/live-notes.js` and `assets/css/live-notes.css` (0.10.61) load only for a signed-in user who can write posts, and only where they are used: a Bible chapter and the home page. Turn each part off on Appearance, TBE, **Live editing** (`live_notes`, `article_box`, `live_shortcuts`).

- **Verse bar.** Select a block of verses in a chapter and a bar shows the range, four highlight colours and clear, **Private note** and **Commentary**.
- **Highlights** are private notes with a colour (`tbe_ann_color`: `gold`, `rose`, `sage`, `sky`) and no text. Colouring or clearing part of a highlight keeps the rest in its colour; clearing takes the colour off a note with text but keeps the note. A note may carry a colour from its form. Gold and rose follow the scheme's gold and accent. Highlights never print and cannot be made public. Commentary opens the drawer above with the passage filled in, through the `tbe-edit:open` event (`detail.passage` for a new note, `detail.id` to edit one).
- **Private notes** are the `tbe_annotation` post type: not public, not in search, the sitemaps or the core REST API, always status `private`. They are read and written through `tbe/v1/notes`, which returns and changes only the current user's own notes. A note sits before its first verse, marked "Only you can see this note", with **Edit** (text and verse range), **Delete** (to the trash) and **Make public**, which creates a `tbe_commentary` draft for the same passage (`/tbe/v1/notes/{id}/promote`) and opens it in the drawer. Notes are plain text; a blank line starts a paragraph.
- **Pencils.** Each commentary box on a chapter gets a pencil for users who may edit others' notes; it opens the note in the drawer.
- **New article** on the home page posts through `/tbe/v1/article`: a draft, or published for a user who may publish, with tags cleaned by `tbe_tags_clean()` (lower case, without repeats, six at most). The tag field suggests the site's tags from `/wp/v2/tags`.
- **Shortcuts:** `h`, `n`, `c`, `e`, `j`, `k` on a chapter, `a` on the home page, `?` for the list, Esc to close. None fires while typing or with a modifier key.

## Author names on pages
No page shows the owner's name or a WordPress account's name (owner decision, 24 December 2026). The structured data keeps the owner as author (`tbe_ld_author_node()`); everything a visitor reads names the site (`tbe_site_author_name()`, the site title): the citation box, unless a post has a `guest-author` or the box a custom author; feeds; and embeds. Author blocks render nothing on the site, `patterns/hidden-written-by.php` replaces Twenty Twenty-Five's "Written by" line on posts, and author archives answer 301 to the home page (`inc/hardening.php`). `tools/test_author_hidden.php` checks it.

## Introductions and essays
An entry whose passage is only a book name introduces that book and shows at the top of the book page; an entry for a chapter with no verse shows at the top of that chapter. An entry with no passage at all is a thematic essay. A chapter page lists up to four essays under "Related essays" when they share a tag with the notes on that chapter (`tbe_essays_for_entries()`, `tbe_render_related_essays()`).

## Canons and labels
Further books share the canon's verse numbers and `#v` anchors (`tbe_render_verses()`); a second translation beside one (4 Baruch) is anchored `#p1` onward. `tbe_linkify_references()` links "Jubilees 4:17" and the like when the book has that verse, maps "4 Ezra 7" to the chapter titled "2 Esdras 7", names Laurence's numbering on 1 Enoch cards, and leaves out the Shepherd of Hermas and the Testament of Abraham, whose numbers here are not the ones a printed reference means.

`data/canons.json` records which tradition counts which book as scripture: **Jewish** (the Tanakh), **Protestant**, **Catholic**, **Orthodox** (Eastern) and **Ethiopian** (Tewahedo). Every book page says who counts it ("Counted as scripture by …", each label explaining itself on hover), and the book list has a row of buttons that dims the books a tradition does not count (choose *Jewish* and the New Testament fades). The 66 books follow their testament (`inc/canon.php`). Below the New Testament the list carries **prepared sections**, clearly marked "Not on the site yet": the deuterocanonical books, the further Orthodox books and the Ethiopian Orthodox books (1 Enoch, Jubilees, 1 to 3 Meqabyan). Since 0.10.26, the deuterocanonical books (KJV), 1 Esdras and the Prayer of Manasseh, 5 and 6 Ezra (since 0.10.36), 1 Enoch, Jubilees, 1 to 3 Meqabyan, Ezra Sutu'el, the Shepherd of Hermas and the Apocalypse of Peter are readable and linked there; the rest are not on the site yet. A book may carry its Ge'ez name (`geez`) and its transliteration (`geez_latin`), shown beside its English name. Since 0.10.36 a book may also list the names it goes by in other Bibles (`also_called`, each with the Bible that uses it) and the books it is not to be confused with (`not_to_confuse`); its page shows them in an "Also called" box (`tbe_further_names()` in `inc/further.php`), and its structured data carries the names as `alternateName`. The books of Esdras use this, because each Bible numbers them differently. A last section lists the **early Christian writings once read as scripture** (1 and 2 Clement, the Didache, Barnabas, the Shepherd of Hermas, the Apocalypse of Peter, 3 Corinthians and Laodiceans), each labelled "Once read as scripture" because no church counts them today; writings that were never put forward as scripture are not listed. Church lists differ, so each section says so, and the Ethiopian list is flagged as still to be confirmed. To add a book later, give it an entry in `canons.json` and put its text in `data/further/{slug}.json` (see Further books).

## Further books (0.10.26)
`inc/further.php` (class `TBE_Further`) reads books beyond the 66 from `data/further/{slug}.json`: `name`, `source` (`title`, `url`, `credit`, `licence`, `licence_url`) and `chapters`, each with `n`, an optional `heading` and `verses` (`n`, `t`). Only a slug listed in a prepared section of `data/canons.json` is read. Such a book answers at `/bible/{slug}/` and `/bible/{slug}/{chapter}/` (views `further-book` and `further-chapter` in `tbe_request()`); it has no interlinear and no commentary. Its chapter is set out like a Bible chapter (`tbe_render_verses()`), with the size, verse-number and layout buttons; the first chapter and the book page carry the source, the licence and the statement that the translation is not authorised by the church, and the other chapters a short credit line. The pager crosses from the last chapter of one book to the first of the next.

The three books of Meqabyan come from the Wikisource translation from Ge'ez (CC BY-SA 4.0). `tools/build_meqabyan.py` reads copies of the three pages from `tools/.cache/meqabyan/` (not in the repository), splits them into chapters and verses without rewording, splits verses the page runs together at the next expected number, and lists any verse number that is missing. Wikisource has no 2 Meqabyan 16:9 or 21:9, and neither does the site. In November 2026 the Wikisource pages carried a proposal to delete them; the site keeps the copy taken then.

`tools/build_kjva.py` reads the KJV Apocrypha's USFM files from eBible.org (public domain) and writes each book of the prepared sections it has: Tobit, Judith, Wisdom, Sirach, Baruch (its chapter 6 is the Letter of Jeremiah), 1 and 2 Maccabees, the Additions to Esther (KJV chapters 10 to 16), the Additions to Daniel (the Song of the Three, Susanna, and Bel and the Dragon as titled chapters), 1 Esdras, the Prayer of Manasseh, Ezra Sutu'el, which is 2 Esdras 3 to 14, and 5 Ezra (2 Esdras 1 and 2) and 6 Ezra (2 Esdras 15 and 16), all titled with its 2 Esdras chapter numbers; the KJV lacks 2 Esdras 7:36-105, so `fragment()` takes those verses from the English Revised Version (1895, eBible.org, public domain) and the KJV's 7:36-70 become 7:106-140. Footnotes and italics marks are dropped. 3 and 4 Maccabees and Psalm 151 are not in the KJV and stay "Not on the site yet".

1 Enoch is Richard Laurence's translation of 1883 (public domain), built by `tools/build_enoch.py` from the scan's word positions in the same way: each image is two pages; the text is about 39 pixels tall and the notes 29; a line of one to three small words between two lines of text is kept; the chapter headings are counted in order and numbered by their numerals where the OCR reads one that fits. Laurence has no chapters XI, XXXVI or CI, as his own notes say ("Chap. xxxvi. does not occur in the MS."; "There is no chap. ci. in the MSS."), and those pages quote them. Headings the OCR misread ("CHAR LXIV.", "CEAP. LXV.") are matched too.

A book with an `original` field (`lang`, `name`, `title`, `url`, `licence`, `note`) shows the original of each verse (`o`) beside the translation, with buttons for both, the original or the English: the Epistle to the Laodiceans has J. B. Lightfoot's Latin beside M. R. James's English (`tools/build_laodiceans.py`). The view is the Septuagint's (`.tbe-lxx-text`, `tbe_language_toolbar()`), and works for any language.

Jubilees is R. H. Charles's translation of 1902 (public domain). `tools/build_jubilees.py` reads the Internet Archive's OCR with word positions (`_djvu.xml`): the translation is set across the page in type about 41 pixels tall, the notes below in two columns at about 30, and the A.M. dates in the margin, so it keeps the large type above the notes, drops margin dates, Greek lines and note words that share a line with the text, cuts the italic chapter summary (hanging indent, verse ranges, "(Cf. Gen. ...)") and splits at the chapter numerals and verse numbers, taking the longest rising run of numbers and filling single gaps. It lists every verse whose number the scan lost and mends six spots by hand (`CORRECTIONS`). The Shepherd of Hermas (J. B. Lightfoot) has titled chapters (`title`: "Vision 1" to "Parable 10") and each paragraph keeps its printed reference in `l`, which the reader shows in place of the verse number. `tools/build_apostolic.py` builds 1 Clement, 2 Clement, the Didache and Barnabas from Lightfoot's translations on earlychristianwritings.com, split at the page's verse marks ("1Clem 1:1"; "1:1" in the Didache, whose braces round scripture quotations are dropped). `tools/build_3corinthians.py` takes the three parts of 3 Corinthians from James's Acts of Paul. `tools/build_brenton.py` reads 3 and 4 Maccabees and Psalm 151 from Brenton's English Septuagint (eBible.org USFM) with the KJV parser. 4 Baruch still waits for an English translation: Rendel Harris's edition (1889) gives the Greek only. `tools/build_diatessaron.py` builds the Diatessaron from Hope W. Hogg's translation of the Arabic (ANF 9, 1896; public domain), read from the copy on earlychristianwritings.com that the owner supplied (`tools/.cache/diatessaron/diatessaron-hogg.txt`, not in the repository). The numbers in that copy are the print's line numbers, not verses, so the script drops them and numbers the paragraphs it cuts at the print's short lines. The copy runs Section XXXIII into Section XXXII, with a run of x's where the heading and the section's first four lines stood; the script cuts Section XXXII there and starts Section XXXIII with those lines (`XXXIII_OPENING`), taken from another transcription of Hogg's text. A book's `background` in `data/canons.json` (a list of paragraphs) is shown on its page by `tbe_further_background()`. The Epistle to the Laodiceans is M. R. James's translation (1924), with his introduction as the chapter heading (`tools/build_laodiceans.py`). The Apocalypse of Peter has seventeen Ethiopic chapters (J. K. Elliott's translation as printed in Ehrman's *Lost Scriptures*, owner's permission; `tools/build_apocalypse_peter_ethiopic.py` reads the PDF's word positions, starts a paragraph at each indented line and drops the footnotes), then the Greek Akhmim fragment and the quoted passages (Andrew Rutherfurd). A translator marked `site_author` is given in structured data as the site's author Person (Mohd Elfie Nieshaem Juferi, `alternateName` MENJ); `translationOfWork` takes its language from the book's `language` (`tbe_ld_language_code()`). A file may give `prologue` (shown above chapter 1) and the source may give `church` (a sentence on the church's authority) and `translator`. The pager stays within a section of the book list.

4 Baruch is MENJ's English translation, made verse by verse for the site from J. Rendel Harris's Greek edition of 1889 (public domain), since no public-domain English translation was found; the Greek is printed under each verse. The English is kept in `tools/4baruch_en.json`, keyed "chapter:verse". The Internet Archive's OCR reads the Greek as Latin letters, so `tools/build_4baruch.py` reads the page images again with Tesseract (`grc+eng`; it needs Tesseract and Pillow), keeps the text between the running head and the notes, mends common misreadings ("Bapovy" for Βαροὺχ), and splits at the chapter numerals and margin verse numbers. Where the scan lost a margin number, two verses stay together and are labelled "6–7". Each verse keeps the Greek in `o`, which the reader prints under the English, marked `lang="grc"`. The Greek is not yet proofread.

Beside it stands S. E. Robinson's translation from Charlesworth's The Old Testament Pseudepigrapha (1985), which the owner supplied under licence. It was read from the scan with Tesseract, with the margin numbers, cross-references and footnotes dropped, split at Robinson's verse marks and checked against his verse count in each chapter (12, 10, 22, 12, 35, 25, 37, 12, 32). It is kept in `tools/4baruch_robinson.json` and goes into the book's `parallel` field; `tbe_further_parallel()` shows it with its own verse numbers, side by side on screens 1100 pixels wide or more.

The section of books proposed as the Scrolls (Suhuf) of Abraham and Moses holds four public-domain translations, built by `tools/build_suhuf.py`: the Testament of Abraham (W. A. Craigie, Ante-Nicene Fathers 9) and the Apocalypse of Moses (Alexander Walker, Ante-Nicene Fathers 8) from CCEL's transcriptions, without their footnotes; Sefer Yetzirah (W. Wynn Westcott, 1893) from the Internet Archive's plain OCR, split at his numbered sections, with his footnote marks and the two modern supplements left out; and the Testament of Moses (R. H. Charles, 1913) from the scan's word positions, keeping the text type (about 31 pixels) and dropping the notes (26), with the margin verse numbers listed in the script because the OCR misreads several. Where Charles's verse begins mid-line, the script starts it at the first stop or comma in the line, so some breaks are approximate.

## Dead Sea Scrolls variants
On the Hebrew interlinear, words where a Dead Sea Scroll reads differently from the Masoretic text are outlined in teal, with a note under the verse ("The scroll reads … where the Masoretic text has …", "The scroll adds …", "The scroll has no …"). **Two levels:** differences of *meaning* (a different word, one added or left out, a different form) show by default; differences of *spelling* only (the same word written with different vowel letters, a longer pronoun, a different word division) appear with the **Spelling too** button. Readings the editors have restored, or are unsure of, are marked. Words are matched by `tools/build_dss_variants.py` against the dataset from the CACCHT project (ETCBC, built on Martin Abegg's data, CC BY-NC 4.0; Zenodo v2.0); the data is not stored here, only the comparison, in `data/dss/{book}/{chapter}.json`. **all 66 chapters of Isaiah so far**, against the Great Isaiah Scroll (1QIsa-a). The spelling rules are a heuristic: they can hide a real difference as spelling and show a spelling one as meaning, which is why the spelling view exists.


## Samaritan Pentateuch (0.10.26)
**The view (0.10.66).** `inc/samaritan.php` adds the Samaritan Hebrew to every chapter page of Genesis to Deuteronomy (`data-tbe-view="sp"`, beside the ESV, a button of `tbe_parallel_toolbar()`). **The default (0.10.81).** The chapter opens in `data-tbe-view="spo"`, the Samaritan Hebrew alone (`tbe_view_chapter()`); the reader's choice is stored under `tbe-view-torah`. `tools/test_samaritan_default.php` checks the wiring. The Hebrew is not stored: `data/sp/` holds every difference from the Masoretic words of `data/interlinear/`, spelling included, so `tbe_sp_verse()` rebuilds the verse from the two. All 5,842 verses were compared with the dataset and match; final letters are added for display.

**Verse numbers (0.10.66).** The dataset numbers as Hebrew Bibles do. `align()` in the builder moves each verse to its English number with `data/jps-versification.json`, except in the Ten Commandments, which the dataset divides as the ESV does, and puts Numbers 25:19 at the start of 26:1. `"at"` in a chapter names verses that stand elsewhere in the Samaritan text.

`tools/build_sp_variants.py` clones the CACCHT Samaritan Pentateuch dataset (github.com/DT-UCPH/sp; Stefan Schorch's edition of MS Dublin, Chester Beatty Library 751, and MS Garizim 1; CC BY-NC 4.0) into `tools/.cache/sp/`, reads its Text-Fabric files directly (no Text-Fabric library), folds the dataset's precomposed shin (U+FB2A), joins prefixes written with their word, and compares each verse with the Masoretic Hebrew of the interlinear using the Dead Sea Scrolls comparison (`tools/build_dss_variants.py`). It writes `data/sp/{book}/{chapter}.json` in the same format, with `"source": "sp"`. `tbe_dss_chapter()` reads a scroll first and the Samaritan Pentateuch second; `tbe_dss_is_sp()` tells them apart, so the button reads "Samaritan Pentateuch" and the notes say "the Samaritan text". The canon labels gain "Samaritan" for the Torah (`TBE_Canon::for_book()`).
## Lexicon (0.10.18)
`/lexicon/` (`inc/lexicon.php`, class `TBE_Lexicon`; views `lexicon`, `lexicon-letter`, `lexicon-frequency`, `lexicon-entry`; query vars `tbe_lang` and `tbe_ms`) has a page per Strong's number at `/lexicon/{g|h}{number}/` (any of `g3056`, `G3056`, `h430` works; `TBE_Lexicon::normalise()`), lists by letter at `/lexicon/{greek|hebrew}/{letter name}/`, Metzger's frequency list at `/lexicon/greek/frequency/`, and a look-up box that answers `/lexicon/?n=…` with a 302 to the entry. The interlinear's Strong's numbers link to their entries (`tbe_il_strongs_links()`). An entry's structured data is a `DefinedTerm`.

`python3 tools/build_lexicon.py` downloads STEPBible's TBESG and TBESH (CC BY 4.0) into `tools/.cache/lexicon/`, folds STEP's split numbers (`H0122a`, `G2060A`) under the plain number the interlinear uses, normalises the text to NFC, keeps `<b>` and `<i>`, turns `<ref='Mat.8.8'>` into `[[matthew 8 8|label]]` (linked by `TBE_Lexicon::definition()`), counts each number in `data/interlinear/` and keeps up to 120 places. It writes `data/lexicon/{g|h}/{n}.json` (numbers n×100 to n×100+99, so a page reads one small file) and `data/lexicon/{g|h}-index.json` for the letter lists.

`python3 tools/build_metzger.py` builds `data/lexicon/metzger.json` from Part I of Metzger's *Lexical Aids* (`https://thebible.exposed/pdf/lexical-aids.pdf`, or `--pdf PATH`). The scan is sideways two-page spreads with no text layer: the script extracts the images, turns them upright and reads them with Tesseract (`grc+eng`; needs `tesseract-ocr` and `tesseract-ocr-grc`), caching the text in `tools/.cache/metzger/`. It splits the groups at each "WORDS OCCURRING … TIMES" heading, joins wrapped lines, keeps apart lines whose headword the OCR misread, strips the Greek forms the OCR garbles from the meanings, and matches each headword to a Strong's number (accents ignored, deponents under STEP's active form, a close spelling only where its count fits the group). `CORRECTIONS` holds meanings set by hand from the page image.

A passage of kind `words` may list several spellings separated by `|`; they match as whole words (`has_words()`), so 1 Timothy 3:16 counts both ΘΕΟΣ and its short form ΘΣ as “God” without mistaking ΟΣ inside ΘΕΟΣ. A verse counts as lost, never as lacking the words, only where part of it is lost (`*`, `&`), unreadable (U+FFFD) or supplied whole by the editors (`~`, `+`); a letter the editors restored inside a surviving word (`^`) leaves the reading clear.


Since 0.10.26 a Hebrew page also gives the full Brown-Driver-Briggs article (1906, public domain). `tools/fetch_bdb.py` keeps a copy of the Enhanced BDB pages at www.ericlevy.com/revel/bdb/bdb/ (one page a second) in `tools/.cache/bdb/`; `tools/build_bdb.py` starts an article at each headword that carries a Strong's number ("S 24"), adds the paragraphs that follow it, leaves out the TWOT and GK numbers and bare "see under" headwords, and writes `data/lexicon/bdb/{n div 100}.json` as simple HTML (Hebrew in `<span lang="he">`, glosses in `<i>`, sense numbers in `<b>`). `TBE_Lexicon::bdb()` reads it and the entry page prints it through `wp_kses()`.
## Contents (0.10.26)
`inc/toc.php` builds the contents box, bringing the features of [WP TOC](https://github.com/menj/wp-toc) (GPL-3.0-or-later, by MENJ) into the theme so there is one look and one set of anchors. `tbe_toc_heading_list()` gives every heading of the main text an anchor, so a shortcode's `tags` always link. The author's id is kept. Level-two anchors are made exactly as before 0.10.26: only level-two author ids are reserved, then each level-two heading takes its slug (from its text, letters outside ASCII kept, numbered when taken); deeper headings' own ids are reserved and their slugs made only after that, so no deeper heading ever moves an anchor links already point to. `tbe_article_heading_list()` and `tbe_article_heading_ids()` in `inc/article.php` are built on it. A heading with the class `no-toc` or `data-no-toc` is left out. `tbe_toc_items()` takes levels two and three by default, `tbe_toc_tree()` nests them (a skipped level or deeper first heading nests cleanly; `depth` limits it), and `tbe_toc_box()` prints the box inline, sticky (commentary setting) or collapsible.

Commentary entries show it where the template puts `tbe/contents`; pages, posts and glossary terms (`tbe_toc_post_types`) get it before the first heading once they have three entries (the_content at 13). `[wp_toc]` and `[auto_toc]` leave a mark that the same filter replaces once the headings have anchors; a post with one shows no automatic contents. The structured data adds each section the box shows as a `WebPageElement` in the page's `hasPart` (`tbe_toc_sections()`), read with a shortcode's own `tags`, `min` and `depth` when the post has one. The styles are in `assets/css/article.css`, loaded where a box shows. When the plugin is active (`WP_TOC_VERSION`), the theme registers no shortcodes and inserts nothing outside commentary entries, and filters `wp_toc_enabled` to keep the plugin off them.

## Manuscripts (0.10.18)
`/manuscripts/` lists thirty-eight passages where the Greek manuscripts disagree, twenty-two of them words the King James Version prints and the earliest manuscripts leave out; `/manuscripts/{id}/` shows one (`inc/manuscripts.php`, routes in `inc/routes.php`, view names `manuscripts` and `manuscript`, query var `tbe_ms`). A passage page has the KJV wording and the WEB and BSB, a table of every CNTR "class 1" manuscript (papyri and parchment up to about AD 400) that covers the place, the four printed editions (Textus Receptus, Robinson-Pierpont, Westcott-Hort, CNTR's Statistical Restoration), and each manuscript's first-hand text line by line, with the verse either side. A chapter that holds a passage shows `tbe_manuscripts_chapter_note()` under its heading.

The data is `data/manuscripts/passages.json`, built by `python3 tools/build_manuscripts.py` (or `--src DIR` for a local copy; `--no-translations` skips the English). It clones https://github.com/Center-for-New-Testament-Restoration/transcriptions into `tools/.cache/cntr` and fetches one translation page a second from `https://greekcntr.org/translation/data/{verse}.html` into `tools/.cache/cntr-translation`. A whole verse counts from CNTR's own marks (`-` absent; `-~`, `+~` or an empty line lost); a few words inside a verse count by their key words in the first scribe's text, and a damaged verse without them counts as lost. To add a passage, add a line to `PASSAGES` in the script and a title and sentence to `TBE_Manuscripts::about()`. The transcriptions are CC BY-SA 4.0, so `passages.json` and the pages built from it carry that licence and the credit to Alan Bunning and the CNTR (`tbe_manuscripts_credit()`). The NET Bible on CNTR's translation pages is left out: CNTR shows it by the publisher's permission, which does not pass on.

Printed apparatuses: `data/manuscripts/editions.json` holds, for each passage, the evidence of the United Bible Societies *Greek New Testament* (`ubs`: letter rating, book page, PDF page, readings with their Greek manuscripts) and, for the Matthew passages, of Swanson's *New Testament Greek Manuscripts: Matthew* (`swanson`). It was transcribed by hand from the page images, since the scans' text layers are unreliable. `sources` names each book and the PDF the owner serves under `/pdf/`, which the page links to at the right page (`#page=N`). The page scans are `assets/img/manuscripts/books/{ubs|swanson}-{pdf page}.jpg`, greyscale, 1000 pixels wide. `TBE_Manuscripts::apparatus()` reads the file and `tbe_manuscripts_apparatus()` renders it under "Later manuscripts too". The owner holds the rights to both books (SSOT.md, owner decisions).

Photographs: `data/manuscripts/images.json` lists Wikimedia Commons files by passage and manuscript, with a caption. Each is chosen by hand and checked by eye to show the passage. `python3 tools/fetch_manuscript_images.py` (with `--local "File:Name=path"` to use a copy already downloaded from Commons when its image server keeps refusing) refuses anything but public domain, CC0, CC BY or CC BY-SA, saves a JPEG no wider than 1200 pixels to `assets/img/manuscripts/{passage}-{ms}.jpg`, and writes the size, licence, author and Commons page back into the list. A run cut short by a rate limit exits 1; run it again and it picks up where it stopped.

It talks to Wikimedia through `tools/commons_api.py`, which also works on its own:

```bash
python3 tools/commons_api.py search "Codex Bezae John"
```

```bash
python3 tools/commons_api.py info "File:Mark16-B.JPG"
```

```bash
python3 tools/commons_api.py download "File:Mark16-B.JPG" /tmp/mark16.jpg --width 1200
```

`info` reads the Commons API and falls back to Magnus Manske's Commons API on Toolforge (`https://magnustools.toolforge.org/commonsapi/`) when Commons answers with a rate limit; Toolforge's licence templates become short names (`licence_name()`). `download` refuses a file that is not free unless given `--any-licence`. Every request names the client and the site in its User-Agent, waits at least 5 seconds after the last one to the same host, honours `Retry-After` on a 429 (else waits 60, 120, 240 and 480 seconds), and is cached in `tools/.cache/commons/`. `tbe_manuscripts_gallery()` shows only entries that have a licence and a file, each linked to its page at its source, with the author named where known (CC BY-SA requires it). An entry may instead carry `"archive": {"item", "leaf", "credit"}`: a page of a public-domain photographic facsimile on the Internet Archive (the Cambridge Codex Bezae of 1899, Sanders' Codex Washingtonianus of 1912), fetched from `https://archive.org/download/{item}/page/n{leaf}_w1200.jpg`; `--skip-commons` fetches only those. Find a leaf by the printed caption under each plate; `python3 tools/index_facsimiles.py facsimileofwashi02sand` reads those captions with Tesseract into `tools/.cache/facsimiles/{item}.json` (leaf, book, first and last verse). Bezae's small italic captions defeat the OCR, so its leaves are found by eye: Greek pages are the odd leaves, marked "F. … b".

## Parallel view: Christian and Jewish translations
Chapters that have a JPS 1917 text (**the five books of the Torah so far**; the rest of the Old Testament is added a book at a time with `python3 tools/fetch_jps.py --books joshua`, then `python3 tools/build_jps_versification.py`, which writes the verse-number differences from the chapter lengths and the hand-made Ten Commandments rules; a rule of `""` means the English verse has no Hebrew verse of its own) show a choice above the text: **Christian · ESV**, **Jewish · JPS 1917**, or **Side by side**, verse by verse, so the differences are plain (heaven and earth, "expanse" and "firmament", "first day" and "one day"). The choice is remembered, and on a phone the two stack. The JPS 1917 is in the public domain; it comes from Sefaria's API and is credited on the Sources page. Old Testament book pages and titles also give the Jewish name of the book (Bereshit, Shemot...) in Hebrew and transliteration beneath the title (`data/jewish-names.json`).

## Update runner (0.10.37)
`inc/updater.php` runs the steps an upgrade needs, in the background, with a live progress page; the steps are in `inc/update-steps.php`. To add one: write its callback (it receives a `TBE_Update_Context`: `row( $item, $result, $kind )` for the report, `progress( $done, $total )` inside long loops, `journal( $key, $original )` before changing stored data and `journalled( $key )` to skip an item an earlier run changed), list it in `tbe_update_steps()` in the place it should run, with `repeatable` false if "Run again" must not repeat it, and name it under the new version in `tbe_update_versions()`.

A run is pending while `tbe_update_version` is older than `TBE_VERSION` (or "Run again" set `tbe_update_force`). It holds the lease `tbe_update_lock` (stale after five minutes, released on shutdown), saves after each step which steps are done and how often each was started (`tbe_update_state`), passes over a step started twice without finishing, and catches every step's errors. The progress page (`admin.php?page=tbe-update`) is a full-screen document drawn on `load-` of a hidden admin page; its config is a JSON block read by `assets/js/updater.js`, its colours the site's scheme (`tbe_scheme_css()`) in `assets/css/updater.css`. The report and "Run again" / "Undo" are on Appearance, TBE, Updates (`tbe_render_updates_tab()`). Test: `php tools/test_updater.php`.

## Septuagint (0.10.36)
The Greek Old Testament at `/septuagint/` (`inc/septuagint.php`, class `TBE_Septuagint`): Sir Lancelot Brenton's Greek text and his English translation (1844), both public domain, from eBible.org's USFM files. `tools/build_lxx.py` downloads them into `tools/.cache/lxx/`, reads them with the KJV Apocrypha's USFM reader (`chapters_of()` in `tools/build_kjva.py`) and writes `data/lxx/{slug}.json` (each verse: English `t`, Greek `o`) and `data/lxx/index.json` (four sections, 52 books with their Greek titles and `also_called` names, and how an ESV chapter finds its Greek chapter). The two editions number their verses alike except 1 Kingdoms 17 (verses 12 to 31 and 55 to 58 are Brenton's translation of Codex Alexandrinus and have no Greek) and Sirach 7:17 (three Greek lines, joined).

The books keep the Greek order, names and numbering: 1 to 4 Kingdoms, 2 Esdras (Ezra and Nehemiah), the Psalms one behind the Hebrew from 10 to 147 with Psalm 151, Joel in four chapters, Malachi in three, Jeremiah in the Greek order, Greek Esther and Daniel with their additions, and the books the Greek Bible adds. A chapter page has a **Greek and English** / **Greek** / **English** switch (side by side on a wide screen, the Greek first; stacked on a phone), remembered under its own key (`data-tbe-view-store` in `assets/js/reader.js`). Each ESV Old Testament chapter carries a line linking to its Greek chapter (`tbe_lxx_chapter_link()`), and says so when the number differs: the Psalms, Jeremiah (Brenton's own table), Joel, Malachi, Ezra and Nehemiah are mapped in `esv_map()`. Structured data gives each book and chapter with Brenton as translator. Test: `php tools/test_lxx.php`.

## Cross-references between the Testaments
`data/commentary/cross-references.json` holds 32 critical cross-references, each written once and filed on **both** passages, so the note appears under the New Testament verse and under the Old Testament verse it cites. They cover how Paul reworks the Law (Galatians 3:10-17, Romans 3, 9 and 10, 1 Corinthians 9), how New Testament authors quote the Old Testament differently from its wording (Ephesians 4:8, Hebrews 10:5, Acts 7, Luke 3:36), and Jesus’ own use of Scripture (Matthew 5, 15 and 22, Mark 2 and 12, Luke 4, John 10 and 17). Each note sets the two ESV texts side by side and says plainly where they differ. They are tagged **Cross-reference**, imported and kept in step like the other starter commentary, and carry no typology: they compare wording and context only.

## Lightbox (0.10.46)
Pictures open enlarged over the page with Lightbox2 2.12.0 by Lokesh Dhakar (MIT), bundled in `assets/vendor/lightbox2/` (`js/lightbox.min.js`, `css/lightbox.min.css`, its four images and `LICENSE.txt`); the script needs jQuery, which WordPress provides. `inc/lightbox.php`:

- A link takes part when it carries `data-lightbox` (the set) and optionally `data-title` (the caption); `tbe_lightbox_attrs( $set, $title )` writes both and notes that the page needs the lightbox.
- In posts, pages, commentary and glossary terms (`the_content`, priority 30), an image linked to an image file gets the attributes, and an image with no link gets a link to its full size (`wp_get_attachment_image_url()` for `wp-image-N`, else its own address). An image linked to anything else keeps its link. Each post's pictures form one set; the caption is the figure caption or the alt text.
- The manuscript gallery (set `manuscripts`, caption with its credit), each page scan (with a separate link to the book's PDF at that page) and the Which Bible? graphic open in it too.
- The script and stylesheet load only on a page with such a picture: the views and the content are built before the head is printed. Options: wrap around, plain-text captions (`sanitizeTitle`), the label "Picture %1 of %2", shorter fades; filter `tbe_lightbox_options`. The colours follow the scheme. Filter `tbe_lightbox` returning false turns it off.
- `.gitignore` now ignores only the root `vendor/` (Composer), so `assets/vendor/` is kept.

## Theological Studies (0.10.63)
`/theological-studies/` lists twelve subjects; ten are one page each at the root (`/christology/`), and two are subject hubs below. Views `theology` and `theology-section`, drawn by `inc/theology.php` with the helpers of `inc/hubs.php`.

- **Data.** `data/hubs/theological-studies.json` holds the intro and the `groups` that order the twelve. `data/hubs/{subject}.json` holds `name`, `subtitle`, `description` (158 characters at most), `intro`, `questions`, `words`, `timeline`, `sources` (ids in `sources.json`), `related` (a subject, or `hub/study`), `links` (path and text), `review` and `updated`. A question has `id` (its anchor), `question`, `passages`, `see`, `text`, `readings`, `assessment` and `quotes`.
- **A new question.** Add it to `questions` with an `id` of its own. The page, the contents box, search, the chapter notes and the landing page read the data.
- **Studies under a subject (0.10.64).** `biblical-ethics.json`, since 0.10.71 `prophetology.json` and since 0.10.72 `theology-proper.json` also have `groups` and `topics`, in the shape of the hubs' studies below. The id of each is in `TBE_Hubs::SUBJECTS` and in the `hub-topic` rewrite rule; `TBE_Hubs::parents()` gives the hubs and such subjects together. Add the id of a new study to its list in `tools/test_hubs.php` (`$ethics`, `$prophets` or `$unity`).
- **A new subject.** Add its id to `TBE_Theology::IDS`, to the rewrite rule in `inc/routes.php` and to a group; `tools/test_theology.php` checks that they agree.

## Subject hubs (0.10.62)
`/peccatism/` (sin), `/saviourism/` (salvation) and `/worship/` (Worship and Practice, 0.10.72) are landing pages. Worship and Practice is not one of the twelve subjects; the landing page of Theological Studies links to it. `/{hub}/{study}/` is one study. Views `hub` and `hub-topic` in `tbe_request()`, drawn by `tbe_view_hub()` and `tbe_view_hub_topic()` in `inc/hubs.php`.

- **Data.** `data/hubs/peccatism.json`, `data/hubs/saviourism.json` and `data/hubs/worship.json` hold the hub (`intro`, `groups`, `questions`, `words`, `timeline`, `table`, `further`) and its `topics`; `data/hubs/sources.json` holds the sources they cite, by id. A study has `title`, `question`, `summary` (the meta description, 158 characters at most), `passages` (quoted from the bundled ESV when the page is drawn), `see`, `context`, `words` (Strong's numbers), `language`, `readings`, `history`, `assessment`, `sources`, `related` (`hub/study`), `quotes` (every phrase of scripture quoted in the prose, with its reference), `review` and `updated`.
- **Labels.** `assessment.confidence` is `established`, `probable`, `disputed` or `uncertain`: how strong the evidence is. `assessment.reception` is `mainstream`, `minority`, `tradition_specific` or `unknown`: how widely the reading is held. They are shown apart and neither is derived from the other.
- **A new study.** Add it to `topics` and to one of the `groups`, correct the count in the hub's `description` and on the home page, add its id to `$expect` in `tools/test_hubs.php`, and run that test. The sitemap, `/sitemap/`, search and the chapter notes read the data.
- **The other spelling.** `^saviorism` has its own rewrite rule, answered with one 301 on `template_redirect`; nothing links to it.
- **Other sites (0.10.72).** A study may have `elsewhere`, a list of ids in `data/hubs/elsewhere.json`, which has the title, address and site of each page and says what kind of site it is. They show under "Read elsewhere", apart from the sources. Read a page before you list it; the test refuses one that no study uses.
- **Citation box.** Shown while the automatic boxes are on (Appearance, TBE, Citations), with the site as author.

## The Words of Jesus (0.10.64)
`/words-of-jesus/` (view `words`) has the counts, the filters and the method; `/words-of-jesus/{page}/` (view `words-page`) has every passage of a page, chapter by chapter. Drawn by `inc/words.php`; `assets/css/words.css` loads on those views only. No script.

- **Data.** `data/gospels/words.json`: `books`, each a list of units. A unit has `p` (a passage id of the Gospel parallels) or `t` (its own title), `c` (chapter), `v` (verse => `1` for the whole verse, or a list of `[start, end]`), `to` (letters of `TBE_Words::audiences()`), `w` (words) and `n` (notes as `[speaker|text|accounts, verse, text]`). The spans count Unicode characters in the ESV verse with its spaces collapsed, so a change to a verse in `data/esv/` means its spans must be looked at again; `tools/test_words.php` fails when one no longer opens and closes at a quotation mark.
- **What is left out.** Someone else repeating his words, voices in Acts and Revelation the text does not give to him, and verses the ESV leaves out.
- **Filters.** `q` (searches his words only), `book`, `to`, `beside` (how many Gospels have the passage), `notes` and `pg`. `tbe_words_query()` drops a value the form does not offer.

## Verse pages and the passage comparison

`/bible/{book}/{chapter}/{verses}/` (view `passage`) is the page of a verse or passage: `16`, `16-18` or, across chapters, `40-2.12`. `/compare/` (view `compare`) sets passages or translations side by side (0.10.67).

- **Passages.** `TBE_Passage` (`inc/passages.php`) reads what a reader types (`parse()`) and what an address says (`from_address()`), holds a passage to the verses the ESV numbers and to 200 of them, and writes its one address. Any other spelling of an address answers 301 to it; a passage that does not exist answers 404. The further books have no verse pages.
- **Translations.** `TBE_Translations` returns a chapter keyed by the ESV's verse numbers. `?t=kjv,web` chooses; the form's `t[]` answers 302 to that. A translation with `'free' => false` is never offered on a card.
- **Data.** `data/en/{kjv,asv,web,bsb,rv,ylt,dby,wbt,bbe}/{book}.json`, built by `tools/build_english.py` from eBible.org's USFM files. A passage opens in `TBE_Translations::SHOWN` (ESV, KJV, ASV, WEB and the JPS where it exists); the others are offered as tick boxes (0.10.83). The Douay-Rheims and Geneva Bibles were tried and left out because their verse numbers differ from the ESV's. The words are not changed, which the name World English Bible requires. A verse a translation leaves out has no entry. The World English Bible's Romans 14:24-26 is filed as 16:25-27.
- **The page.** `tbe_passage_links()` gathers what has a verse in common with the passage: commentary, the Septuagint, the Samaritan text, the manuscripts, the Gospel parallels, the studies and the evidence.
- **Citations.** `tbe_cite_book()` has the abbreviations of the SBL, Chicago and MLA lists. The BibTeX and RIS files are `data:` links, so they need no script.
- **Script.** `assets/js/passage.js` shows the copy buttons and draws the card on a canvas; nothing is sent anywhere. Without it the rest of the page is complete.
- **Pictures.** `tbe_picture( $id )` prints a picture of `data/pictures.json`, or nothing. To add one: name its Commons file, write its caption and alt text after looking at it, download it with [commons-image-dl](https://github.com/menj/commons-image-dl), run `python3 tools/build_pictures.py FOLDER`, and print it on a page. The script refuses a licence other than public domain, CC0, CC BY and CC BY-SA.
- **Featured pictures.** `tbe_featured_for( $request )` says which picture of `data/featured.json` a page takes: a full banner on the front page of a section, a slim one on a book or a page inside a section, and none on a page for reading (a chapter, an interlinear, an entry), where only a shared link carries it. The `tbe/featured` block prints the banner in the commentary and index templates; an entry's own featured image comes first. The filter `tbe_featured_picture` changes the choice: `array( $id, 'full' | 'slim' | 'share' )`. A tile whose link is an entry's `path` gets its picture. To add one: list the work with its museum's file and page, run `python3 tools/build_featured.py ID`, look at it, then write the caption and the alt text. Only works given under CC0 belong there (`tools/test_featured.php`).
- **Search engines.** A verse page repeats its chapter's text, so its canonical address is the chapter and it is in no sitemap.

## Knowledge graph and research API (0.10.78)

`TBE_Graph` in `inc/graph.php` keeps no data of its own. `works()` lists every page that reads passages, from the data files of the studies, with its passages, related pages and sources; add a new kind of page there and in `types()`. `links( $type, $id )` gives the groups of one thing:

- **Names** are joined by family (`data/family.json`) and by standing in the same verses. A name counts for more the fewer verses it stands in.
- **Pages** are joined when they read the same verses, when one calls the other related, and when they share two sources or more. A verse read as part of a whole chapter counts for less than one read by itself.
- **Councils, lists of the canon, steps in doctrine and dated events** are also joined to the one before and the one after.
- **Passages** are joined to the names in them, the pages that read them, and the passages those pages read beside them.

An address is `/graph/{type}/{id}/`; the id of a question or study is `subject--id`, that of a passage `john-1-1-18`. The start page is indexed, the pages under it are not.

`tbe_api_routes()` in `inc/api.php` is the one list of the API's routes. The registration, the handbook and the OpenAPI file are made from it, so a route is added there and nowhere else. The rules of the API:

- GET only, no key, and nothing about readers, writers or accounts. The private routes of the notes (`inc/live-notes.php`) share the namespace and still need a signed-in author.
- No ESV text. The field `t` takes only translations marked `free` in `inc/translations.php`, and the answer checks it again.
- No descriptions or notes written for the site: titles, links and references only.
- Each route names its licences from `tbe_api_licences()`.
- `TBE_API_LIMIT` requests a minute from one address, signed in or not, filter `tbe_api_limit`; 0 lifts it. Behind a proxy, WordPress must see the visitor's own address in `REMOTE_ADDR`, or all visitors share one count.

Run `php tools/test_graph.php` after a change to either.

## Reading plans and the notebook (0.12.0)

A plan in `data/plans/plans.json` has an `id`, `title`, `summary`, `question`, `intro`, its `readings` (`title`, `refs`, `look` and, where there is one, `study`) and the `studies` for afterwards. A study is written as `subject/study`, as a subject of the Theological Studies alone, or as `difficulties/{id}`. A reader's ticks are kept by the number of the reading, so add new readings at the end of a plan and do not change an `id`.

The notebook is kept by `assets/js/notebook.js` in the browser's local storage, under `tbe-notebook`: `{v, items: [{p, l, n, c, t}], lists: [{id, n}], plans: {id: [numbers]}}`, where an item has its path, label, note, collections and time. The rules, which `tools/test_notebook.php` holds it to:

- It sends nothing. A shared list is packed (`deflate-raw`, base64url) into the part of the link after the `#`.
- What comes from storage, a file or a link goes through `clean()` or `cleanItem()`, and is shown with `textContent`.
- `cleanPath()` keeps only addresses on this site, without `wp-` addresses, and drops the query everywhere but on `/compare/`.

`tbe_notebook_here()` in `inc/notebook.php` says which pages have a Save button and under what name they are saved. The private notes of signed-in editors (`inc/live-notes.php`) are kept on the server and have nothing to do with it.

Run `php tools/test_plans.php` and `php tools/test_notebook.php` after a change.

## Atlas, genealogies and chronology (0.10.77)

| Address | View | Data |
|---|---|---|
| `/atlas/` | `atlas` | `data/atlas/places.json`, `data/atlas/maps.json` |
| `/atlas/{journey}/` | `atlas-journey` | `data/atlas/journeys.json` |
| `/genealogy/` | `genealogy` | `data/family.json`, `data/genealogies.json` |
| `/genealogy/{person}/` | `genealogy-person` | `data/family.json`; the id is the entry's in the encyclopedia |
| `/chronology/` | `chronology` | `data/chronology.json` |

- **Places.** `python3 tools/build_atlas.py` (needs `shapely`) downloads the Bible Geocoding data of OpenBible.info and the Natural Earth outlines, and writes the places and the maps. `c` is the agreement from 0 to 100: `TBE_Atlas::sure()` calls 80 and over widely agreed, 50 and over likely, and the rest uncertain. Do not edit `places.json` by hand.
- **Maps.** `tbe_atlas_svg()` draws a map on the server. `tbe_atlas_labels()` decides at which zoom a name has room. The map is one picture to a screen reader; the list under it gives the same places in words. `atlas.js` only adds zoom, drag and the card, and calls no other site.
- **Journeys.** Each stop is `[place id, reference, what happens]`. One map must hold every stop.
- **Families.** `python3 tools/build_family.py` builds `family.json` from `data/encyclopedia/`. `TBE_Genealogy::relation()` looks for the closest ancestor that two people share, and then for the shortest way through marriages. In an address, `~id` stands for one person and a plain word for a name. A family of fewer than `TBE_GENEALOGY_MIN` people is `noindex`.
- **Chronology.** `before`, `flood`, `after` and `abram` hold the ages and sums of the three texts (`mt`, `sp`, `lxx`); `kings` the reigns; `events` the dated events, each with `basis`, `confidence` and `sources`.
- `tools/test_research.php` compares the ages and reigns with the text of the ESV, works out the sums again, and checks the links, relations and pages.

## Concordance, word frequency and encyclopedia (0.10.68)

- **Concordance data.** `tools/build_concordance.py` reads `data/interlinear/` and writes `data/concordance/`: `h/` and `g/` hold the places of each word by grammar code and book, `books/` the counts of each book and testament, and `find.json` the words with their meanings for the search. Run it again after any change to the interlinear. Its counts must equal the lexicon's; `tools/test_study_tools.php` checks that.
- **Grammar.** `TBE_Grammar` reads the codes of STEPBible (`fields()`, `matches()`, `text()`). A filter needs one word or one book; without either the page asks for one.
- **Word frequency.** A book's counts come from `data/concordance/books/`, a chapter's from the interlinear when the page is asked for. "Words that stand out" are used at least three times and more often than in the testament, in the order of the log-likelihood ratio (`tbe_frequency_keyness()`).
- **Encyclopedia data.** `tools/build_encyclopedia.py` downloads STEPBible's TIPNR into `tools/.cache/names/` and writes one file per letter, `index.json` and `verses/`. It uses the tagged facts only. It leaves out links the source marks as uncertain, family links whose two names never stand within three verses of each other, and map coordinates. Put a correction in `corrections.json` with its reason, not in the built files.
- **Descriptions.** Write one in `descriptions.json` under the entry's slug: a sentence or two, with a reference for each statement in the form `Genesis 17:5`. Run the test.
- **Addresses.** `/encyclopedia/mary/` lists everyone called Mary; each of them has an address with the first verse. `TBE_Encyclopedia::listed()` decides which entries search engines get.
- **Search.** `tbe_search_bible( $query, $translation, $book )` reads one translation, `tbe_search_all()` all four, with the translations that have the words in `in`. Both keep their answer for six hours and stop at `TBE_SEARCH_MAX_HITS`.
- **Rate limit.** `tbe_rate_allows()` counts only searches that have to read the texts. The visitor's address is kept as a hash, for two minutes.

## Lost books (0.10.72)

`/lost-books/` (view `lost-books`) is one page; each writing has an anchor, `/lost-books/#jashar`. Drawn by `inc/lost-books.php`, with `assets/css/lost-books.css` on that view only. No script of its own.

- **Data.** An entry in `data/lost/books.json` has `id`, `title`, `group` (`early`, `royal`, `prophets`, `letters`, `quoted`, `quran`), `state` (`lost`, `quoted`, `partly`, `preserved`, `replaced`, `uncertain`), `refs`, `quran` (for the last group only), `summary`, `text`, `identified` (what it may have been), `confidence`, `read` (a page on this site, or empty) and `sources`.
- **The book list.** The section `suhuf` of `data/canons.json` has a `link` to the study of the Scrolls; any section may have one.
- `tools/test_lost_books.php` checks every quotation, link, label and filter.

## Historical Christianity (0.10.73)

Eight lists, one class (`TBE_History` in `inc/history.php`), one stylesheet (`assets/css/history.css`), no script of their own.

| Address | View | Data |
| --- | --- | --- |
| `/history-of-doctrine/` | `doctrine` | `data/history/timeline.json`; each entry has an anchor |
| `/councils/`, `/councils/{id}/` | `councils`, `council` | `data/history/councils.json` |
| `/creeds/` | `creeds` | `data/history/creeds.json`; each creed has an anchor |
| `/early-christian-movements/`, `/early-christian-movements/{id}/` | `movements`, `movement` | `data/history/movements.json` |
| `/patristic-library/`, `/patristic-library/{id}/` (0.10.74) | `fathers`, `father` | `data/history/fathers.json` |
| `/who-wrote-the-bible/`, `/who-wrote-the-bible/{id}/` (0.10.75) | `authors`, `author` | `data/history/authors.json` |
| `/canon-of-scripture/#{id}` (0.10.75) | `canon` | `data/history/canon.json` |
| `/second-temple-judaism/#{id}` (0.10.75) | `second-temple` | `data/history/second-temple.json` |

- **Filters.** `q` on the councils, movements and timeline; `kind` and `church` on the councils; `strand` on the timeline; `q`, `period` and `language` on the Patristic Library; `q`, `part` and `status` on the authorship list; `q` and `part` on the canon; `q` and `kind` on the Second Temple writings.
- **Authorship and canon.** Views in `inc/bible-history.php`. `books` in `authors.json` holds the slugs that an entry covers: each of the 66 exactly once. `ot` and `nt` in `canon.json` hold `yes`, `disputed`, `reading`, `no` or `silent` for each book that the lists differ on.
- **Writers.** `period` is `apostolic`, `second`, `third`, `fourth` or `later`; `language` is `greek`, `latin` or `syriac`. Each of the `works` has `title`, `about` and, where a free English text exists, `url`.
- **Councils.** `kind` is `first`, `ecumenical`, `western`, `regional` or `disputed`. `accepted` lists the churches that hold to it: `catholic`, `orthodox`, `oriental`, `east`, `protestant`. `ecumenical` is kept for the seven that the Catholic and Orthodox churches both count.
- **Quotations.** `quote` has `text` and `source`, an id in `data/hubs/sources.json` that the entry also lists in `sources`. The editions are not bundled, so compare a new quotation with the edition before you add it. The texts of the creeds are the older English versions; words in square brackets are the translator's.
- `tools/test_history.php` checks the fields, labels, passages, links, sources and pages.

## Messianic prophecies (0.10.71)

`/prophecies/` lists the entries under what the New Testament does with them; `/prophecies/{id}/` is one entry. Views `prophecies` and `prophecy`, drawn by `inc/prophecies.php` with the helpers of the difficulties, the evidence and the hubs, and styled by `evidence.css` and `difficulties.css`.

- **Data.** An entry in `data/prophecies/prophecies.json` has `id`, `title`, `question`, `summary` (60 to 158 characters), `use` (`fulfilled`, `applied`, `later`), `passages` (`ref`, `note`), `context` (paragraphs on the setting), `nt`, `readings` (`name`, `text`), `text` (on the Hebrew, the Greek and the translation, or empty), `variants` (`ref`, `passage`, `note`), `assessment`, `sources` (ids in `data/hubs/sources.json`), `related`, `studies` (`hub/study`) and `updated`.
- **`use` is a claim.** `fulfilled` needs a passage of the New Testament in the entry that has the word. The test holds each entry to this.
- `tools/test_prophecies.php` checks every quotation, link, label and page.

## Gospel tools and the manuscripts themselves (0.10.70)

- **Choices in the address.** A page of the Gospel parallels takes `t` (any key of `TBE_Translations::all()`, such as `esv`, `kjv`, `ylt`), `g` (two Gospels, such as `mark-luke`) and `export` (`csv` or `txt`). They work without script; a value that does not exist is ignored; the canonical address has none of them. `tbe_gospels_export()` sends the file on `template_redirect`, with `X-Robots-Tag: noindex` and the notice of the translation in it.
- **The Greek in line.** `TBE_Gospel_Tools::align()` finds the longest run of the same dictionary forms in the same order, then the longest on either side of it, and so on. A run of one or two small words (articles, conjunctions, pronouns) is left out. Runs of `TBE_Gospel_Tools::RUN` (4) words or more are marked and the five longest listed. The Greek is read from `data/interlinear/` when the page is asked for; the slowest pair takes a few milliseconds.
- **Comparisons of narratives.** `data/gospels/narratives.json`. A point has `id`, `title`, `kind` (`differ`, `three` for told alike, `one` for one writer only), `cells` (book => `ref`, `text`), a `note` and `see`, the id of a difficulty or empty. `section` is the section of the parallels whose passages the page lists.
- **Manuscripts.** `data/manuscripts/witnesses.json`. `id` is the address, `ms` the number in the tables; `date` begins with the date `TBE_Manuscripts::witness()` gives; `compares` lists comparisons of the Old Testament's texts (`*mt` for all of them). What a manuscript has at each passage is read from `passages.json`, so a new passage appears by itself. A new manuscript in the tables needs an entry; the test says so.
- **Pictures of manuscripts.** Add an entry to `data/manuscripts/images.json` with the `file` on Wikimedia Commons, `ms`, `passage` (`witness` for the manuscript's own page only) and `caption`, run `tools/fetch_manuscript_images.py`, and look at the result. An entry without a file is not shown.
- `tools/test_gospel_tools.php` holds the quotations to the ESV and checks the alignment of every pair; `tools/test_witnesses.php` checks the manuscripts.

## Biblical difficulties and compared texts (0.10.69)

- **Difficulties.** `data/difficulties/difficulties.json`. An entry has `id`, `title`, `question`, `summary` (158 characters at most), `kinds` (`numerical`, `chronological`, `genealogical`, `narrative`; the first is the group it stands under), `passages` (`ref`, `note`), `harmonies` and `critics` (`name`, `text`), `variants` (`passage` is an id of the Manuscripts section, `hebrew/` and the id of a comparison, or empty), `assessment`, `sources` and `related`. Both sides are put as those who hold them would put them; the assessment is kept apart. The form, labels and styles are those of the evidence database.
- **Readings.** A passage of `tools/build_manuscripts.py` with `kind` `words` and an entry in `data/manuscripts/readings.json` is a place where the copies have different words. `reading` is what the table looks for; `note` says what the translations have, `later` what the later copies have, `why` gives the reasons. `TBE_Manuscripts::reading()` returns it, and the page's wording follows.
- **Comparisons.** `data/manuscripts/old-testament.json`: a verse, its `readings` (`text`, `original`, `lang`, `witnesses`), paragraphs, reasons and sources. The witnesses are in `TBE_Comparisons::witnesses()`.
- **What a variant bears on.** `tbe_manuscripts_bearing()` lists the studies and notes that read its verses, from `tbe_passage_links()`, so a new study appears by itself.
- `tools/test_difficulties.php` holds every quotation to the ESV and finds the Hebrew, Samaritan and Greek readings in the bundled texts. What the scrolls have, apart from Isaiah, is not in the theme and rests on the sources named.

## Evidence database and questions index (0.10.65)
`/evidence/` (view `evidence`) lists the propositions, `/evidence/{id}/` (view `evidence-page`) is one of them, and `/questions/` (view `questions`) lists every question of Theological Studies and every study. The list pages work without script; `assets/js/evidence.js` only copies the summary.

- **Data.** `data/evidence/propositions.json`. A proposition has `id`, `title`, `statement`, `summary` (158 characters at most), `subjects` (ids of Theological Studies), `evidence` (`ref`, `side`: `supports`, `qualifies` or `conflicts`, `note`), `words` (Strong's numbers), `language`, `variants` (`passage` is an id of the Manuscripts section or empty), `readings`, `assessment`, `questions` (`subject#question` or `subject/study`), `related`, `sources` and `updated`. A quotation in a note must stand word for word in the passage above it; `tools/test_evidence.php` checks this and every link.
- **Evidence and reception** are separate everywhere, with the labels of `tbe_hub_labels()`: how well the texts bear a claim out, and how widely it is held.
- **Filters.** `q`, `subject`, `book`, `evidence` and `reception`. `tbe_evidence_query()` drops a value the form does not offer.

## Types of commentary (0.10.65)
The taxonomy `tbe_type` on commentary entries has nine fixed terms (`tbe_note_types()`); editors choose among them, and nobody can add or delete one. The post meta `tbe_confidence` and `tbe_reception` hold the two labels, set in the box "Evidence and reception"; an entry without them shows none. `tbe_pack_types()` gives the entries of the theme's packs their types, and the update step `note_types` does it once for entries already on the site.

## Gospel parallels (0.10.49)
`/parallels/` lists 366 passages in 18 sections, each with the verses Matthew, Mark, Luke and John give it; `/parallels/{n}-{title}/` sets them side by side. The site names no source for the table (owner decision, 18 December 2026).

- **Data.** `data/gospels/parallels.json`, built by `python3 -I tools/build_parallels.py SYNOPTIC.html JOHN.html` from the owner's two saved tables (not kept in the theme). Each passage has `id` (`{n}-{slug}`), `n`, `section`, `title`, `refs` (per Gospel, the table's `label` and `ranges` as `[c1, v1, c2, v2]`), `words` (Greek words per Gospel), `shared` (per pair, the size of the multiset intersection of lemmas from `data/interlinear/`) and `also` (the other places the table lists the same title). The script stops on a reference it cannot read or that leaves its ESV chapter. Part-verse letters ("9a") are dropped: the whole verse is shown and counted.
- **Notes.** `data/gospels/notes.json`: each note has `passages` (title slugs, so every placement carries it), `head`, `quotes` (`ref` as `book c:v`, `text` as the ESV has it), and `text`. `tools/test_gospels.php` checks every quotation word for word against `data/esv/`, and the prose for contractions, em dashes and Islamic claims.
- **Pages.** `TBE_Gospels` reads the data; `tbe_view_gospels()` and `tbe_view_gospel_passage()` draw the pages; `tbe_gospels_chapter_note()` lists a Gospel chapter's passages in the reader. Views `gospels` and `gospel` in `tbe_request()`; the title is the passage's, clipped to 38 characters so the full title stays under 60. `assets/css/gospels.css` loads on those views only: one column on a phone, two from 48rem (the columns then take the page's width, up to 80rem), three from 64rem, four from 76rem.

## Post order (0.10.48)
The features of the ReOrder Posts within Categories plugin (Aurovrata V. and contributors, GPLv2 or later), written again for the theme. Nothing of the plugin's code is copied: its AJAX handlers checked a nonce but not the user's capability, and wrote posted values into its SQL.

- **Storage.** The plugin's format, so its orders carry over and it can read the theme's: one post meta row `_rpwc2` (constant `TBE_ORDER_META`) per post and term, valued with the term ID; the order is the rows' `meta_id` order. `tbe_order_write()` replaces a term's rows of one post type in a single multi-row insert, so the IDs rise in the order given, and clears the posts' meta cache. Per-term switches are in the option `tbe_post_order_terms`: post type => term ID => `order` (use it on the site) and `override` (use it even where a list sets its own `orderby`).
- **Settings.** `post_order` in `tbe_settings` (post type => taxonomies), read by `tbe_order_types()`, which drops a type or taxonomy that no longer exists or no longer pair. `order_new_first` puts a newly published post first instead of last.
- **The site.** `tbe_order_clauses()` on `posts_clauses` (front end only) for a query of one term (`tbe_order_query_target()`): a category, tag or taxonomy page, or a Query Loop of one term. The post type is the query's own, or the first set-up type whose order for the term is on. It adds a `LEFT JOIN` on the term's lowest `_rpwc2` row per post and puts `tbe_rank.rank_id IS NULL, tbe_rank.rank_id` before the query's own `ORDER BY`, so posts with no place follow in the usual order instead of dropping out. A query for `any` post type, or two terms, is left alone.
- **Previous and next.** `get_previous_post_where` and `get_next_post_where`, when the links keep to the same term (`in_same_term`) and the post has a place in that term's order: the neighbour by `meta_id`, published, unlisted posts skipped; the term join is dropped. Otherwise WordPress's own links stand.
- **Up to date.** `tbe_order_sync_post()` on `transition_post_status` and `set_object_terms` (the block editor saves terms after the status): a post in a ranked status (`publish`, `private`, `future`) gets a place in each set-up term it is in, at the end or the start; a draft, pending or trashed post, or one that left a term, loses it. Places in a taxonomy the settings no longer cover are kept. `delete_term` removes a term's rows and switches.
- **Admin.** A Reorder submenu under each set-up post type (`edit.php?page=tbe-order-post`, `edit.php?post_type={type}&page=tbe-order-{type}`), capability `manage_categories`. The term menu lists each taxonomy's terms under their parents, with the count of the term's own posts of the type; fewer than two are greyed out. The cards carry `order[]` in their order and a `pos[ID]` box each: without the script the boxes alone set the order, and `tbe_order_by_positions()` sorts by them, ties kept in place. `admin-post.php` actions `tbe_post_order_save` and `tbe_post_order_reset` go through `tbe_order_request()`: capability, nonce `tbe_post_order_{type}_{term}`, and a term of a set-up taxonomy. A save keeps only the term's own posts of the type and adds any the form left out after the rest.
- **The plugin.** While it is active (`REORDER_POST_WITHIN_CATEGORIES_VERSION` or its class), `tbe_order_on()` is false and the theme adds no hook; the tab says so. The update step `post_order_import` (`inc/update-steps.php`) copies its options `deefuse_ReOrderSettingAdminOptions` and `_rpwc2_sort_options` where the theme has nothing yet. Its functions `get_rpwc2_order()` and `get_adjacent_rpwc2_posts()` are defined when it is not loaded.
- Test: `php tools/test_post_order.php` runs the theme's SQL on SQLite (needs `pdo_sqlite`).

## The text examined (0.10.44)
`data/commentary/text-examined.json` holds 270 critical notes (92 in 0.10.44, 175 in 0.10.45, 3 in 0.10.60) on points long raised about the Bible's text: who wrote the Torah (Deuteronomy 34, Genesis 12:6, the Samaritan reading of Deuteronomy 27:4), how God is described (regret, the face of God, the divine council), numbers and dates (the ages in Genesis 5 and 11, the census of Numbers 1, Solomon's provisions), the law and its keeping, the Gospels compared (the genealogies, the empty tomb, the anointing), the sayings of Jesus, who Jesus is said to be, the patriarchs and prophets, the church and its teaching, and the law in the New Testament. Each note quotes the verses from the ESV and checks the point against the text, saying where it holds and where it is answered. A handful of passages are also discussed by another pack, from another angle. The pack is `manual`: it is imported from the Starter commentary tab, as drafts or published, never automatically. `tools/test_text_examined.php` checks every quotation against the bundled ESV text.

## Hooks, filters and constants

| Name | Kind | What it does |
|---|---|---|
| `tbe_site_map_sections` | filter | The parts of the `/sitemap/` page, each as [id, title, lead, HTML] (`inc/site-map.php`). |
| `tbe_seo_meta` | filter | What the theme says about a page: title, description, canonical, noindex, Open Graph type and dates (`inc/seo.php`). |
| `tbe_lightbox` | filter | False turns the lightbox off (`inc/lightbox.php`). Default true. |
| `tbe_lightbox_options` | filter | The Lightbox2 options, as an array. |
| `tbe_post_order_enabled` | filter | False turns the theme's post order off (`inc/post-order.php`). Default true, false while the ReOrder Posts within Categories plugin is active. |
| `tbe_post_order_statuses` | filter | The post statuses that hold a place in an order. Default `publish`, `private`, `future`. |
| `tbe_post_order_applies` | filter | The [post type, term ID] whose order a query follows, or null; with the query and the term. |
| `tbe_post_order_adjacent_term` | filter | The term whose order the previous and next links follow; with the post's ordered terms, the post and the taxonomy. |
| `tbe_post_order_capability` | filter | The capability for a post type's Reorder screen (`inc/post-order-admin.php`). Default `manage_categories`. |
| `tbe_combine_styles` | filter | False loads the theme's stylesheets separately instead of as one joined file (`inc/style-bundle.php`). Default true. |
| `tbe_keep_emoji` | filter | True keeps WordPress's emoji script and styles, which the theme removes (`inc/hardening.php`). Default false. |
| `tbe_security_headers` | filter | The security headers sent with every page (`inc/hardening.php`), as name => value. An empty value sends nothing. |
| `TBE_ESV_API_TOKEN` | constant | The ESV API token for the live fallback. Set it in `wp-config.php` only. |
| `TBE_KEEP_DOTFILES` | constant | Keeps `.git`, `.claude`, `tools/` and the other dev files on a live site. A local or development site keeps them anyway. |
| `TBE_ALLOW_XMLRPC` | constant | Keeps XML-RPC on. Jetpack keeps it on without this. |
| `tbe_core_sitemaps` | filter | `false` turns WordPress's sitemaps off. |
| `tbe_plugin_sitemap_url` | filter | The address of an SEO plugin's sitemap the theme does not detect. |
| `tbe_login_plugin_active` | filter | `true` makes the login design step aside. |
| `tbe_rate_limit` | filter | How many costly searches one address may run in a minute (60). `0` lifts the limit. |
| `tbe_search_permalinks_enabled` | filter | `false` turns the `/search/term/` addresses off. |
| `tbe_search_reserved_bases` | filter | Slugs the search base may not take. |
| `tbe_social_meta` | filter | `false` drops the theme's `og:image` and Twitter tags. |
| `tbe_social_networks` | filter | The list of profile networks. |
| `tbe_unlist_enabled` | filter | `false` turns unlisted posts off. |
| `tbe/social`, `[tbe_social]` | block, shortcode | The profile links row. |
| `tbe_toc_post_types` | filter | Post types that get the automatic contents before their first heading, besides commentary entries (default `post`, `page`, `tbe_term`). |
| `[wp_toc]`, `[auto_toc]` | shortcode | The contents, placed by hand, with WP TOC's attributes `tags`, `title`, `depth`, `min`, `collapsible`, `collapsed`. |
| `tbe_contextual_links_map` | filter | The link map read from `data/link-map.json` (`sites`, `links` with `site`, `path`, `phrases`). |
| `tbe_contextual_links_enabled` | filter | `false` turns contextual links off for one entry (second argument, the post). |
| `tbe/breadcrumbs`, `tbe/dek`, `tbe/article-meta`, `tbe/answer-box`, `tbe/contents`, `tbe/sources`, `tbe/next-step`, `tbe/related` | blocks | The pieces of the single commentary page. `tbe/answer-box` takes `summary` and `points` (one a line); `tbe/next-step` takes `variant` (`end` or `mid`). |

Constants the theme defines for itself: `TBE_VERSION`, `TBE_DIR`, `TBE_URI`, `TBE_DROPIN_VERSION`, `TBE_STATIC_ERRORS`, `TBE_ERROR_FONT_RELATIVE`, `TBE_UNLISTED`, `TBE_UNLISTED_META`, `TBE_SEARCH_MAX_HITS`, `TBE_SEARCH_PER_PAGE`.

## Page shell and refinements (0.11.0)
- `assets/css/refine.css` loads after `apparatus.css`; `assets/js/shell.js` adds the returning header, back to top, the fuller phone menu (copied from the footer's columns), scroll cues for wide tables, the chapter map, "Mark differences" on passage pages, quick jump on `/` (suggestions from `tbe/v1/search` while the research API is on) and the list of outside links in print. Every page works without the script.
- A chapter's reading tools sit in `details.tbe-tools`; the browser remembers whether it was left open (`localStorage`, `tbe-tools`).
- `templates/search.html` gives WordPress search short results with the words marked (`tbe_search_mark()` in `inc/blocks.php`); `tbe_nav_is_current()` marks the menu's current section.
- Prism 1.30.0 (core, Bash, JSON) in `assets/js/lib/prism.js`, on the research API page only.

## Web Vitals (0.11.0)
`inc/vitals.php`, off by default (option `tbe_vitals_on`; Appearance → Web Vitals). `assets/js/lib/web-vitals.attribution.iife.js` (web-vitals 6.2.3, Apache 2.0, unmodified) and `assets/js/vitals.js` send LCP, INP, CLS, FCP and TTFB to `POST tbe/v1/vitals` when the page is hidden. The route checks the origin, limits each address to 30 calls a minute, and stores metric, value, kind of page, phone or desktop, the element's CSS selector and the hour in `{prefix}tbe_vitals`. No address, user agent, cookie or URL is stored; signed-in users are not measured; rows expire after 90 days (`tbe_vitals_retention`) and stop at 200,000. The screen shows the 75th percentile for the last 28 days.

## Performance
- Assets are versioned by a hash of each file (`tbe_asset_version()`): about 1 ms for every stylesheet, script, font and icon together, and a browser keeps each file until it really changes.
- The Bible font and Angel are preloaded at the same versioned address their `@font-face` rules name.
- Scanner probes get a 10-byte 404 before the query runs, where they used to render a 74 KB page with every query of a page view.
- Search results are cached per query and theme version (`inc/search.php`).

## Search engine basics (0.10.39)
Every page follows Google's "Search Engine Optimization Starter Guide" (`inc/seo.php`).

- **Titles.** Every page is titled `<page> | The Bible Exposed`, the theme's reader pages included (WordPress takes them for the front page and left off the site name). The home page is the site name.
- **Descriptions.** Each page gets its own summary of at most 155 characters, cut at a word. A chapter gives the passage and its opening words; a lexicon entry its word, number, gloss and definition; a book, the Septuagint, the interlinear, the manuscripts and the other list pages a sentence on what they hold; a post or page its excerpt, or the start of its text; a topic its description; the front page the tagline.
- **One address per document.** A canonical link on every indexed page: its own address, without query strings, and the page number on later pages of a list. WordPress's own canonical (single posts only) is replaced.
- **Robots.** The theme's search page, WordPress search, missing pages, and date and author lists are `noindex, follow`.
- **Sharing.** `og:type`, `og:site_name`, `og:locale`, `og:title`, `og:description`, `og:url`, the article dates on posts, and `twitter:title` and `twitter:description`, beside the image tags of `inc/branding.php`.
- **Already in place:** words in the URLs (`/bible/genesis/1/`), breadcrumbs and the site structure in the structured data, an XML sitemap named in `robots.txt`, a 404 page with a 404 status and links back into the site, one `<h1>` per page, alt text on every image, and `rel="ugc nofollow"` on links in comments (WordPress).

**With Rank Math (or Yoast SEO) active,** the plugin is in charge and the theme writes no tags of its own. Two exceptions:

1. On the theme's own pages (the reader, lexicon, manuscripts, Septuagint, interlinear, sources and the other `tbe_request()` views) the plugin cannot know the page and takes it for the home page. There the theme's title, description, canonical, sharing address and type, and robots replace the plugin's, and the plugin's structured data is left out; the theme's own graph describes the page.
2. On every other page the plugin's value is kept. Where it is empty (a post with no description written in Rank Math), the theme's value fills it.

The values come from `tbe_seo_meta()`, and the filter `tbe_seo_meta` changes them.

## Pages and posts (0.10.43)

The reader, commentary and glossary do not use WordPress's Pages and Posts. From 0.10.43 they hold the site's own pages and its news:

- On the upgrade, the update step `site_content` (`inc/update-steps.php`) drafts the pages and posts in `data/site/content.json`: About (`/about/`), How to use this site (`/how-to-use/`), Contact and corrections (`/contact/`), Privacy Policy (`/privacy-policy/`), and six posts in the category Site updates. Text in square brackets is for the owner to fill in before publishing.
- Nothing that exists is changed. An item whose address is taken is left alone, and the keys made are kept in the option `tbe_site_content_made`, so one trashed or deleted is never made again, even by Run again.
- The privacy page becomes WordPress's privacy policy page (Settings, Privacy) when none is set.
- Published pages appear on the site map under About the site, as before; published posts appear under Site updates (`inc/site-map.php`). No route, menu, template or reading setting changes.

## Speed (0.10.41)

- The theme folder's `.htaccess` gives its stylesheets and scripts `Cache-Control: public, max-age=31536000, immutable`, since each is requested with `?ver=` set from its content, and its fonts and images 30 days. With `mod_deflate`, stylesheets, scripts, SVG and XML go compressed. These rules reach only files in the theme folder; the page itself, WordPress's own files and the protocol (HTTP/1.1 or HTTP/2) are set by the host.
- One stylesheet in place of many (0.10.42, `inc/style-bundle.php`). Just before the head prints its styles, the theme's sheets at the start of WordPress's print order (base, reader, scripture, components, polish, mobile-first, and any the page adds between them, such as interlinear or article) are joined with the inline CSS each carries, in the same order, comments and extra spaces removed, into `wp-content/uploads/tbe-css/<hash>.css`. The name changes whenever the content does, and the folder's own `.htaccess` gives the file a year's cache. A sheet from a plugin in the middle of the run ends it, so the order stays as it was; the print sheet stays separate. Files older than a day are removed when a new one is written. If uploads cannot be written, or a sheet is missing, the sheets load separately as before. The filter `tbe_combine_styles` returning false turns this off.
- WordPress's emoji detection script and styles are not loaded (`inc/hardening.php`). The filter `tbe_keep_emoji` returning true keeps them.

## Site maps (0.10.40)
Two site maps, as Google's SEO Starter Guide asks: one for people, one for search engines (`inc/site-map.php`).

- **`/sitemap/`, for people.** The whole site by subject, in the theme's style: the 66 books with their chapter counts, the books beyond the 66, the Septuagint, the study tools (with the Greek and Hebrew lexicon letters and the manuscript passages), the commentary by section, the glossary A to Z, and the pages. Each part is a card with a banner in its own colour from the scheme and arrow-marked links in columns; the Bible runs the full width, the other parts sit two to a row on a wide screen. Jump links at the top lead to each part; the page ends with a link to the XML sitemap. The filter `tbe_site_map_sections` changes the parts.
- **The theme's pages in the XML sitemap.** The reader pages are not posts, so no plugin lists them. The theme serves them in six parts, `/tbe-bible-sitemap.xml` (books, chapters, interlinear chapters), `/tbe-further-sitemap.xml`, `/tbe-septuagint-sitemap.xml`, `/tbe-lexicon-sitemap.xml` (every entry and letter), `/tbe-study-sitemap.xml` and `/tbe-names-sitemap.xml` (the encyclopedia entries worth a page), and adds them to the live index: Rank Math's (`rank_math/sitemap/index`), Yoast SEO's (`wpseo_sitemap_index`), or WordPress's own as the `tbe` provider (`inc/site-map-provider.php`). `/tbe-sitemap.xml` lists the six.
- **In a browser,** every sitemap of the site (the plugin's, WordPress's and the theme's) is shown with the theme's stylesheet `/tbe-sitemap.xsl`: the theme's colours, light only like the site, a count, a readable table, and a link to `/sitemap/`. The sitemap files carry `X-Robots-Tag: noindex, follow`.

## Sitemaps (0.10.6)
WordPress serves `/wp-sitemap.xml` only while Settings, Reading, "Search engine visibility" is unticked. On the live site the box was ticked, so `/sitemap.xml` answered 301 to `/wp-sitemap.xml`, which answered 404, `robots.txt` named no sitemap, and every page carried `noindex, nofollow`. `inc/sitemaps.php` keeps WordPress's sitemaps on either way (`tbe_core_sitemaps_enabled()` on `wp_sitemaps_enabled` at priority 1), unless an SEO plugin serves its own: Yoast SEO, Rank Math, All in One SEO, SEOPress or The SEO Framework, while its sitemap is on (`tbe_plugin_sitemap_url()`). A plugin that turns WordPress's sitemaps off still does so. `robots.txt` names the live sitemap, the plugin's or WordPress's, once (`tbe_robots_sitemap()`). The box itself stays as the owner set it; while it is ticked, the dashboard and Appearance, TBE say so, with a link to Settings, Reading. To serve no sitemap at all, add `add_filter( 'tbe_core_sitemaps', '__return_false' );`.

## Hardening (0.10.5)
Fixes from the live logs, where an FTP upload of a working copy, password guessing and bots asking for WordPress's own files showed up again and again.

- **Development files.** The theme's `.htaccess` refuses every file and folder whose name begins with a dot (`.well-known` stays open), the `tests`, `tools`, `bin` and `docs` folders, and every Markdown file. `tools/.htaccess` refuses its folder wherever the theme sits. Where mod_alias is missing, mod_rewrite refuses the same paths. On the first request after the version changes, `inc/dev-files.php` removes the hidden entries and `tools/` from a live site, once, under a lease that only one request can hold. A local or development site keeps them, and so does `define( 'TBE_KEEP_DOTFILES', true );` in `wp-config.php`. Every PHP script in `tools/` exits unless it runs from the command line.
- **A theme caught half uploaded.** `functions.php` checks every file in `inc/` before it loads any (`tbe_theme_files()`, `tbe_theme_support_files()`), and loads them inside a `try`. A missing or half-written file gives the static 503 page with `Retry-After: 300` and one line in the error log every ten minutes (`tbe_incomplete_theme()`). A missing file leaves the admin alone; the login screen, AJAX, cron and the command line never get the page.
- **Accounts.** `/wp/v2/users` and `/wp/v2/users/<id>` are refused to visitors who are not logged in (`tbe_hide_rest_users()`), `?author=N` and `?author_name=` go to the home page with a 301 (`tbe_block_author_query()`), and the users sitemap goes.
- **Scanner probes** (0.10.6) get a short plain 404, `Not found.`, from `tbe_short_circuit_probe()` on `parse_request` at priority 0, before the REST API, the query and the 74 KB theme 404. A probe (`tbe_is_probe()`) is a path with a dot file or folder in it (`/.env`, `/.env.local`, `/sitemaps/.env`, `/.git/config`, `/.aws/credentials`); a PHP file, or a backup of one (`x.php~`, `x.php.bak`), that is not one of WordPress's entry points or in `wp-admin/`; or `wp-config`, `phpinfo` or `_environment`, bare or with an extension (`/phpinfo`, `/_profiler/phpinfo`, `/webroot/index.php/_environment`). `.well-known`, the admin, AJAX, cron, the login screen, REST routes and any path with a real file behind it, such as a plugin's own PHP endpoint, are never caught.
- **Security headers** (0.10.38). Every public page, admin screen and the login screen sends `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, a `Permissions-Policy` that turns off the camera, microphone, location, payment and USB, and over HTTPS `Strict-Transport-Security: max-age=31536000`. The Content Security Policy is sent as `Content-Security-Policy-Report-Only`: it blocks nothing, and the browser console lists what a strict policy would refuse. The policy allows Google Analytics and Google Tag Manager (0.10.41). A header the host or a plugin already sent is left alone. The list comes from `tbe_security_headers()` in `inc/hardening.php`, and the filter `tbe_security_headers` changes it; to enforce the policy, rename the key to `Content-Security-Policy` once the console shows nothing it would refuse.
- **XML-RPC** is off: no methods, no pingback header, and `xmlrpc.php` answers 403. It stays on while Jetpack is active, or with `define( 'TBE_ALLOW_XMLRPC', true );` in `wp-config.php`.
- **At the web server.** The theme does not write the site's `.htaccess`. The Error pages tab shows the lines to paste after the WordPress section (`tbe_security_htaccess_snippet()`): a "Block xmlrpc.php" section, left out while XML-RPC is allowed, and "TBE: deny direct core files", which answers 403 for the PHP files in `wp-includes` (TinyMCE's loader and `ms-files.php` excepted), `wp-settings.php`, `wp-config-sample.php`, `readme.html` and `wp-admin/install.php`. With WordPress in its own subfolder the lines carry it. At the domain root they read:

  ```
  # BEGIN Block xmlrpc.php
  <Files xmlrpc.php>
  <IfModule mod_authz_core.c>
  Require all denied
  </IfModule>
  <IfModule !mod_authz_core.c>
  Order Deny,Allow
  Deny from all
  </IfModule>
  </Files>
  # END Block xmlrpc.php
  # BEGIN TBE: deny direct core files
  <IfModule mod_rewrite.c>
  RewriteEngine On
  RewriteRule ^wp-includes/(?!js/tinymce/|ms-files\.php$).+\.php$ - [F,L]
  RewriteRule ^(wp-settings|wp-config-sample)\.php$ - [F,L]
  RewriteRule ^readme\.html$ - [F,L]
  RewriteRule ^wp-admin/install\.php$ - [F,L]
  </IfModule>
  # END TBE: deny direct core files
  ```

  `php tools/test_live_logs.php` checks all of the above.

## Nginx
Nginx reads no `.htaccess`. These lines in the site's `server` block do the same work as the theme's `.htaccess`, `tools/.htaccess`, the "Block xmlrpc.php" and "TBE: deny direct core files" sections, and the `ErrorDocument` lines, for WordPress at the domain root:

```nginx
# Dot files and folders anywhere (.git, .env, .claude), but .well-known.
location ~ /\.(?!well-known(/|$)) { deny all; }
# The theme's dev folders and Markdown documents, whatever the folder is called.
location ~ ^/wp-content/themes/[^/]+/(tests|tools|bin|docs)(/|$) { deny all; }
location ~* ^/wp-content/themes/[^/]+/.*\.md$ { deny all; }
# XML-RPC. Nginx cannot read TBE_ALLOW_XMLRPC or see Jetpack: leave this
# line out on a site that needs XML-RPC (Jetpack, an old mobile app).
location = /xmlrpc.php { deny all; }
# WordPress files never meant to be opened by address.
location ~ ^/wp-includes/(?!js/tinymce/|ms-files\.php$).+\.php$ { deny all; }
location ~ ^/(wp-settings|wp-config-sample)\.php$ { deny all; }
location = /readme.html { deny all; }
location = /wp-admin/install.php { deny all; }
# The theme's error pages.
error_page 400 /wp-content/tbe-errors/400.html;
error_page 401 /wp-content/tbe-errors/401.html;
error_page 403 /wp-content/tbe-errors/403.html;
error_page 404 /wp-content/tbe-errors/404.html;
error_page 500 /wp-content/tbe-errors/500.html;
error_page 502 /wp-content/tbe-errors/502.html;
error_page 503 /wp-content/tbe-errors/503.html;
error_page 504 /wp-content/tbe-errors/504.html;
```

Put them above the `location ~ \.php$` block. These lines are not tested by the theme's tools; check them on a staging server first.

## Error pages
Errors get their own pages, in the site's look (the broken cross, Angel, burgundy and gold) and with a dry edge aimed at the doctrines, not the people.

- **Errors WordPress answers.** `maintenance.php` (503), `db-error.php` (the database cannot be reached) and `php-error.php` (a fatal PHP error) are written into `wp-content` by the theme, so they show even when WordPress is down. They are installed on activation and after each update, refreshed from **Appearance → TBE → Error pages**, and removed again if another theme is activated. They answer `503` with `Retry-After` (maintenance, database) or `500` ("Something went wrong"), with `noindex` and `no-store`. The tab shows each as not installed, installed and current, installed and outdated, or someone else's file. A copy another theme left behind, marked "safe to delete", is replaced (from 0.10.2); a file with no such mark is yours and is never overwritten. Switch it off under General.
- **Errors the web server answers.** 400, 401, 403, 404 for files, 500, 502, 503 and 504 come from Apache before WordPress starts. The theme writes a static page for each into `wp-content/tbe-errors/`, with the drop-ins and under the same marker. Each copy carries the site's real home address for its links and the real path of the Angel font, so the pages work on a site in a subfolder or with `wp-content` moved. The drop-ins use the same addresses. The copies go when another theme is activated. The Error pages tab gives the `ErrorDocument` lines to paste into `.htaccess`, built from the real address of `wp-content`. At the domain root they read:

  ```
  ErrorDocument 400 /wp-content/tbe-errors/400.html
  ErrorDocument 401 /wp-content/tbe-errors/401.html
  ErrorDocument 403 /wp-content/tbe-errors/403.html
  ErrorDocument 404 /wp-content/tbe-errors/404.html
  ErrorDocument 500 /wp-content/tbe-errors/500.html
  ErrorDocument 502 /wp-content/tbe-errors/502.html
  ErrorDocument 503 /wp-content/tbe-errors/503.html
  ErrorDocument 504 /wp-content/tbe-errors/504.html
  ```

  Use these copies in `wp-content/tbe-errors/`, as the lines above do. `errors/` in the theme keeps the theme's own copies, with links from the domain root and the font named relative to `errors/` (`../assets/fonts/Angel.woff2`, with the font's version), since the theme folder may be `tbe` or `TBE`. A relative font address resolves only when a page is opened at its own address, so an `ErrorDocument` line that names `errors/` shows the page in Georgia; the copies in `wp-content/tbe-errors/` carry the real folder. The 503 page the upload guard sends from `errors/` gets the real font address on the way out. Rebuild `errors/` with `php tools/build_error_pages.php`; `--check` fails on a stale page. If the font cannot be found, a page falls back to Georgia.

- **On a network** every site shares `wp-content`, so one site writes the files: the main site, or, while the main site runs another theme, the subsite with the lowest ID that runs TBE (`tbe_error_files_owner()`). A theme switch removes them only when no other site, the main site included, still runs TBE (`tbe_error_files_in_use_elsewhere()`); the last site to switch away removes them, even a subsite. Both scans read the sites 500 at a time.
- Missing pages inside the site use `templates/404.html`, whose message is chosen at random on each load.
- Every page has several wordings (`inc/error-page-html.php`); a different one greets each visit. Static pages and the drop-ins pick one in the browser, so a visitor without JavaScript sees the first.

## Branding
The brand mark is a hollow, inverted cross that is broken through the shaft, drawn in two forms: a clean vector built into the header and footer, and a worn, hand-drawn version (`assets/img/brand/mark-textured.png`, used as a mask so the active colour scheme tints it). The break follows the report in Sahih al-Bukhari 2476 that Jesus, son of Mary, will break the cross on his return; it is cited, in English, on the Sources page. It sits beside the site name in the header and above the title on the home page, and it takes its colour from the scheme. The site name itself is set in Angel.

`assets/img/brand/` also holds the favicon (`favicon.svg`, `favicon-32.png` and `favicon.ico` at 16, 32 and 48px), the touch icon (`apple-touch-icon.png`, on a solid background), the app icons (`icon-192.png`, `icon-maskable-512.png`) with `site.webmanifest`, the logo used in structured data (`icon-512.png`) and the 1200 × 630 social preview (`social-preview.png`). They are used unless a Site Icon is set under Appearance → Customize, which takes precedence. `tbe_brand_icon_tags()` prints them on the site, the login screen and the admin. `/favicon.ico` reaches WordPress when no such file sits in the site root, and `tbe_serve_favicon()` answers it with a day's cache and an ETag (304 on a match, HEAD covered through `template_redirect`). The manifest is static, with relative icon paths. The theme `.htaccess` refuses dot entries, the development folders and Markdown only, so the icons are served. The error pages carry the mark as a `data:` tab icon. The theme also sets the browser theme colour from the scheme and the organisation logo in the structured data. On a site in a subfolder, such as `example.com/blog/`, browsers still ask for `example.com/favicon.ico`, which WordPress never sees: put a copy of `assets/img/brand/favicon.ico` at the domain root there (on a multisite in subfolders every site shares that one file). The head tags cover the pages either way. If a Site Icon is set, put that icon there, converted to an ICO file named favicon.ico, instead.

## Starter commentary
A pack may carry `"manual": true`: `tbe_autosync_packs()` then skips its first import, and the editor imports it from the Starter commentary tab (`canon-history` and `canon-lists-and-editions` do this, because their notes need a human check). Entry keys must start with the pack id (`combat-kit:…`, `cross-references:…`), because that is how a later update finds, updates and removes the imported entries; `python3 tools/check_packs.py` checks this.

`data/commentary/` holds ready-made entries. Except for a pack marked `manual`, they are imported and **published automatically** when the theme is activated (or the first time an administrator opens the dashboard after uploading it). **Appearance → TBE → Starter commentary** remains for importing again as drafts. The first pack is a set of critical-commentary notes (its source is on the Sources page): 70 entries, one per topic or per item, each attached to the first passage it discusses, filed under **Critical Commentary**, tagged by topic, and credited. The entries are written for this site: each restates an argument from the source in our own words and quotes scripture only from the bundled ESV. The source is named on the Sources page, and nowhere else.

**Staying in step with the theme.** Once a pack has been imported it follows the theme. After a theme update the sync reads each entry it created and decides by `tbe_pack_decide()` and `tbe_pack_decide_removed()`. New entries arrive as drafts. An entry the owner has not touched takes the new text, and one the pack dropped goes to the Trash (restorable, never deleted). An entry the owner edited is never overwritten and never trashed: it is listed in one admin notice ("Newer version available", "Removed from the bundle"), and the Starter commentary tab lets the owner take the bundled text or keep their own for each one. An entry counts as edited when its stored title and body differ from the fingerprint the sync recorded (`tbe_pack_body` post meta), or when no fingerprint was recorded, as for an entry imported by an older version. The choice is stored as `tbe_pack_ack` for that version of the entry, so a later version asks again. The Starter commentary tab also shows a dry run of the next sync and a log of the last changes (`tbe_pack_log`, 100 lines). A pack that was never imported is left alone, and the theme only ever touches entries it created. The "Keep my edits" box of earlier versions is now "Do not ask me about newer versions": it only silences the notice for an entry you edited; an entry you did not edit still updates or goes to the Trash. The whole behaviour can be switched off under Appearance → TBE → General.


## The commentary page (0.10.8)
`templates/single-tbe_commentary.html` places the pieces in reading order: `tbe/breadcrumbs`, the title, the section chips, `tbe/dek` (the excerpt), `tbe/article-meta`, `tbe/answer-box`, `tbe/contents`, the content, `tbe/sources`, `tbe/next-step`, the tags and `tbe/related`. Each renders nothing when it has nothing to show. There is no byline: the author is named in the structured data only.

- The meta row shows the published date, the updated date when it falls on a later day, "Last reviewed" from post meta `tbe_reviewed` (a real `Y-m-d` date), and the reading time at 220 words a minute, counting every run of non-space characters.
- The answer box lists post meta `tbe_takeaways`, one point a line. Both meta keys are set in the Key points and review box and shown in REST.
- The contents list comes from the level-two headings in the stored text (`tbe_article_headings()`), from three up; the rendered headings get the same ids (`tbe_article_heading_ids()`, `the_content` at 12).
- The footnotes block renders empty in the body and its list prints in `tbe/sources`, when the current template has that block after Post Content. Author-set heading ids are reserved before any id is made. The Qur'an cross-references move there too, and the variants title becomes a level-two heading.
- Related entries come from the same book, scored 3 for the same chapter, 2 a shared tag and 1 a shared section, then the nearer chapter and verse; mirror copies of cross-references are left out.
- Tables (`core/table`) in an entry become a focusable region labelled by their caption.

The passage line, the apparatus, the tooltips and the article pieces all test for the entry's body with `tbe_is_entry_body()` (the queried entry, in or out of the classic Loop, never an excerpt). Contextual links run on `the_content` at 100, after the scripture cards and glossary tooltips, on the entry's own page only. Each target is linked once, a paragraph gets one new link at most, and nothing inside a link, heading, table, quotation, figure, footnote, the passage line, the apparatus or text marked Hebrew, Greek, Arabic or Syriac is touched. Outbound links carry `tbe-ctx-link--out` and `rel="noopener"`. `php tools/test_article.php` checks the ids, the mid-article line and the links.

## Writing commentary
Commentary → Add New. Fill the **Passage** box (for example `John 1:1-18`, `Psalm 23`, `Jude 5`), choose one or more **Sections** (Textual Criticism, Critical Commentary, Islamic Perspective, Reflection), and write the entry in the block editor. Entries appear in a box under the verse they begin at, with a ✦ marker beside it.

- Passage `John 3` (no verses) makes a **chapter introduction**; a bare book name such as `John` makes a **book introduction**.
- Use the **Footnote** block for notes; they pop up on hover, and on the entry's page they list under Notes and sources.
- Fill **Key points and review** for the "In short" box and the "Last reviewed" date. For questions and answers, insert the **Questions and answers** pattern (Details blocks in the FAQ style).
- Add **Textual variants** (unit, reading, witnesses, notes) and **Qur'an cross-references** (`2:255`, `112:1-4`, `19`) in the boxes below the editor.
- Glossary: Glossary → Add New. Give a short **Excerpt** (shown in the tooltip) and optional spellings/abbreviations. The theme adds 13 starter terms as **drafts** for you to review and publish.

## Refreshing the ESV text
```bash
ESV_API_TOKEN=... python3 tools/fetch_esv.py --delay 15 --max-delay 30 --max 100
```
Existing chapter files are skipped, so delete a file to re-fetch it. The script is deliberately slow and stops immediately if the API reports a rate limit.

## Licence note
The theme is licensed under the GNU General Public License, version 3 or later; the full text is in `LICENSE`.

The profile icons in `assets/img/social/` are from the Minimalist Social and Platform Icons Pack, released under the GPL; `linkedin.svg` and `scribd.svg` are Font Awesome Free icons, CC BY 4.0, credited on the Sources page. The brand marks stay trademarks of their owners.

The ESV text is © Crossway. The copyright notice shown in the footer is editable under ESV and licence; use the exact wording your Crossway permission requires.

## Fonts

**Bible text only** is set in the SBL fonts in `assets/fonts/`: SBL BibLit for the ESV, SBL Hebrew for the Hebrew words and SBL Greek for the Greek words, via `assets/css/scripture.css`, with the `@font-face` rules written by `tbe_font_face_css()` in `inc/enqueue.php`. The site name ("The Bible Exposed", in the header and on the home page) is set in **Angel** by JuliaL, a freeware font; its notes are kept in `assets/fonts/LICENSE-ANGEL-FONT.txt` and it is credited, with a link back to Tangled in Destiny, on the Sources page. A Syriac face, **Estrangelo** (`assets/fonts/Estrangela.woff2`), is ready for the Syriac interlinear and not yet used on any page; its notes are in `assets/fonts/NOTES-ESTRANGELA.txt`. The Arabic of the hadith on the Sources page is set in **Noto Naskh Arabic** (SIL Open Font License; notes in `assets/fonts/LICENSE-NOTO-NASKH-ARABIC.txt`), used there and nowhere else. Text, headings, labels and menus are set in **EB Garamond** (SIL Open Font License; `assets/fonts/LICENSE-EB-GARAMOND.txt`), four WOFF2 files (regular, italic, semibold, semibold italic; about 400 KB together, each fetched only when a page uses it) built by `python3 tools/build_garamond.py <folder of the TTFs>` with every OpenType feature kept. It is registered twice: `EB Garamond` for text and `EB Garamond UI`, the same files at 110%, for `--tbe-ui`. Until it arrives, a local Times New Roman scaled to its measurements stands in. Montserrat stays in the theme only for `tools/build_which_bible_graphic.js`.

## The apparatus (0.10.84)

`assets/js/apparatus.js` shows a note when its number is hovered, focused or tapped: in the margin on a page whose text has 230px or more beside it, else on a card over the number, and on a phone or other touch screen on a slip at the foot of the screen (Escape or Close returns to the number). Chapter commentary boxes use the card or slip, because their margin holds other boxes. The script also marks links that leave the site, sets LORD in small capitals inside quotations and words the way back from a WordPress footnote. Without it the numbers lead to the note list as before. `tooltips.js` no longer handles footnotes. Sizes in the front-end stylesheets come from the `--tbe-fs-*` scale in `base.css`; `tools/test_apparatus.php` checks the faces, the quoted way back and the bracket classes.

**Every font in the theme is WOFF2.** Montserrat is a Latin subset of the owner's OTF and EB Garamond is built as above; the others are lossless conversions of the original TTFs, made with `node tools/ttf2woff2.js in.ttf out.woff2` (identical glyphs, much smaller). The site owner holds the SBL / Tiro Typeworks licence; its text is kept in `assets/fonts/LICENSE-SBL-FONTS.txt`.

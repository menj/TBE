# Single source of truth

The fixed facts and the rules of the TBE theme. When README.md, readme.txt, CHANGELOG.md, UPGRADING.md, a comment or a test disagrees with this file, this file is right and the other one gets corrected in the same change. Keep it short and factual. How things work belongs in README.md; what a site owner needs belongs in readme.txt.

## Identity

| Fact | Value |
|---|---|
| Site name | The Bible Exposed |
| Domain | https://thebible.exposed |
| Theme name | TBE (`Theme Name:` in `style.css`) |
| Theme folder | `TBE`, upper case, on the live server. A folder named `tbe` works too. No code names the folder: it is read at run time (`get_stylesheet_directory()`, `get_stylesheet_directory_uri()`, `TBE_DIR`, `TBE_URI`). |
| Author in `style.css` | MENJ |
| Author for schema | Mohd Elfie Nieshaem Juferi, https://menj.bio (`tbe_ld_author_node()`) |
| Text domain | `tbe-child` |
| Repository | https://github.com/menj/TBE, branch `main` |
| Parent theme | Twenty Twenty-Five (`twentytwentyfive`). It must stay installed. |
| Version | `Version:` in `style.css`, `TBE_VERSION` in `functions.php`, `Stable tag:` in `readme.txt` and the top heading of `CHANGELOG.md`, always equal |
| Requires | WordPress 6.7, PHP 8.4, with the `dom` and `mbstring` extensions |
| Licence | GNU General Public License v3 or later (owner decision, 5 November 2026), full text in `LICENSE`. Fonts, texts, data and images keep their own licences. |

## Purpose and position

- The site reads the Bible critically: textual criticism, critical commentary and reflection, from an Islamic-leaning position.
- The Bible text is the ESV, shown as published. The commentary is the site's own and is filed under the verses it discusses, so a reader can check every note against the text.
- The Hebrew and Greek are shown word by word, so a claim about the original language can be checked too.
- The commentary quotes scripture only from the bundled ESV.

## Owner decisions

Copied word for word from `.claude/CLAUDE.md`, oldest first. A new decision goes into `.claude/CLAUDE.md` first, then here.

- 4 November 2026: the structured data names Mohd Elfie Nieshaem Juferi as the author of every entry, whoever the WordPress user is. Nothing visible changes (`tbe_ld_person()`, `tools/test_schema_author.php`).
- 5 November 2026: the live theme folder is `TBE`, and nothing in the theme may assume `tbe` (0.10.6).
- 5 November 2026: every theme is licensed under the GNU General Public License, version 3 or later (0.10.9).
- 5 November 2026: the theme has a complete favicon set. In the owner's words: "make sure you have favicon too". Every brand icon is drawn from `assets/img/brand/favicon.svg`, and a Site Icon set by the owner always wins (0.10.11).
- 6 November 2026: the site is light only. In the owner's words: "I do not want dark mode". No dark mode exists in the theme: no switch, no `theme.js`, no Night scheme, no dark rules (0.10.15; `tools/test_light_only.php` since 0.10.47).
- 7 November 2026: the owner holds the rights to the books the site serves under `/pdf/` and uses on its pages: Reuben J. Swanson, *New Testament Greek Manuscripts: Matthew* (`nt-variant-readings.pdf`), the United Bible Societies *Greek New Testament* (`greek-nt.pdf`) and Bruce M. Metzger, *Lexical Aids for Students of New Testament Greek* (`lexical-aids.pdf`). In the owner's words: "i have the full copyright". Their evidence and page images may be used on the site.
- 8 November 2026: the theme requires PHP 8.4 or later. In the owner's words: "the theme needs to be updated to PHP 8.4 minimum".
- 9 November 2026 (standing): the owner holds the licences for every text, file and link the owner pastes or uploads in a session, and they may be used on the site without asking again. In the owner's words: "i have all licenses ... everything i paste here are legal and LICENSED". Credit the source as usual.
- 9 November 2026: the owner holds the rights to use Bart D. Ehrman, *Lost Scriptures: Books that Did Not Make It into the New Testament* (Oxford University Press, 2003), including the translation of the Apocalypse of Peter by J. K. Elliott that it prints, on the site. In the owner's words: "i have all rights".
- 23 November 2026: the owner asked for "a separate Section identifying them as possible Suhuf": the book list's `suhuf` section holds books scholars propose as the Scrolls of Abraham and Moses, presented as proposals. Otherwise nothing Islamic goes on the site for now.
- 18 December 2026: the Gospel parallels name no source for their table of passages. In the owner's words: "dont mention the source". The ESV and STEPBible credits stay (0.10.49).
- 21 December 2026: the owner said "do not name IA as a source". No page, pack or credit on the site names that organisation as a source; the primary sources are named instead (0.10.59).
- 21 December 2026: the owner said "keep theHailes verse counts". The Lord Hailes note keeps the published count of the notebooks, worded as a count this site has not checked (0.10.59).
- 24 December 2026: two earlier limits are lifted. Pages may offer a dark colour scheme alongside the light one, which ends the light-only rule of 6 November; `tools/test_light_only.php` stays until a dark scheme is built. Interreligious and comparative studies may go on the site, with contextual links to other sites where they are relevant and accurately attributed, which ends the 23 November and 20 December limits. Everything else stays as recorded.
- 24 December 2026: no page shows the owner's name or a WordPress account's name. In the owner's words: "i dont mind my name being in structured data but it MUST NOT be displayed on the front end". The structured data keeps the 4 November author; citations, feeds and embeds name the site, author bylines and author archives are gone (0.10.61; `tools/test_author_hidden.php`).

## Content facts

- The ESV is bundled: 66 books, 1,189 chapter files in `data/esv/{book}/{chapter}.json`. The live API fallback needs `TBE_ESV_API_TOKEN` in `wp-config.php`. The token is never committed, stored in the database or shown in the admin.
- The Hebrew Old Testament and the Greek New Testament, word by word, come from STEPBible (CC BY 4.0) in `data/interlinear/`.
- Recorded readings: Genesis 1 (Hebrew) and Matthew 1 (Greek) only.
- The chapter pages of Genesis to Deuteronomy offer three texts: Christian (ESV), Jewish (JPS 1917) and Samaritan (Hebrew, 0.10.66). The site has no English translation of the Samaritan text and says so.
- English translations beside the ESV (0.10.67, 0.10.83): KJV (1769), ASV (1901), WEB Updated (2020), BSB (2023), RV (1885), YLT (1898), Darby (1890), Webster (1833) and BBE (1949), all in the public domain as eBible.org lists them, in `data/en/`, with their words unchanged. A passage opens in the ESV, KJV, ASV and WEB (and the JPS where it exists); the rest are one tick away. The Douay-Rheims and Geneva Bibles are left out because their verse numbers differ from the ESV's. The JPS 1917 covers Genesis to Deuteronomy only.
- Concordance and word frequency (0.10.68): `data/concordance/`, counted from `data/interlinear/`: 305,634 Hebrew and Aramaic words and 141,720 Greek words.
- Atlas (0.10.77): 1,210 places in `data/atlas/places.json`, from the Bible Geocoding data of OpenBible.info (CC BY 4.0; some positions from OpenStreetMap, ODbL), the best supported site of each; outlines from Natural Earth (public domain) in `maps.json`; seven journeys in `journeys.json`, written for the site.
- Genealogies (0.10.77): 2,029 people in `data/family.json`, built from `data/encyclopedia/`; the lists of Matthew 1 (41 names) and Luke 3 (77) in `data/genealogies.json`.
- Chronology (0.10.77): the ages of Genesis 5 and 11 in three texts, 39 reigns and 39 events in `data/chronology.json`, checked by `tools/test_research.php`. Marked `review: pending`.
- Web Vitals (0.11.0): off until an administrator turns it on. Stores no cookie, network address, user agent, account or page address; signed-in users are not measured; rows are deleted after 90 days.
- Libraries shipped as released, in `assets/js/lib/` with their licences: web-vitals 6.2.3 (Apache 2.0) and Prism 1.30.0 core, Bash and JSON (MIT).
- Knowledge graph (0.10.78): no file of its own. `TBE_Graph` works the links out from the data of the pages, the encyclopedia and `data/family.json`.
- Research API (0.10.78): the same data as JSON, read only. No ESV text, no text written for the site, no names of accounts; each answer names its licence. Limit `TBE_API_LIMIT` = 60 a minute from one address; setting `public_api`, on by default.
- Reader's notebook (0.12.0): kept only in the reader's browser (local storage key `tbe-notebook`); the server never receives it. A shared list is in the link after the `#`, is marked as made by a reader, is shown as text and holds only addresses on this site. `/notebook/` and `/notebook/shared/` are not indexed. Setting `notebook`, on by default.
- Encyclopedia (0.10.68): `data/encyclopedia/`, 4,188 names, from STEPBible's TIPNR (CC BY 4.0), tagged facts only, reformatted; corrections, each with its reason, in `corrections.json`; 224 descriptions written for the site in `descriptions.json`. The articles in TIPNR are never used.
- Samaritan Pentateuch comparison: Genesis to Deuteronomy against the Masoretic text, `data/sp/`, from the CACCHT dataset of Stefan Schorch's edition (CC BY-NC 4.0). That data and the pages built from it stay under CC BY-NC 4.0.
- Dead Sea Scrolls comparison: all of Isaiah (66 chapters) against 1QIsa-a. Hebrew written and read: 1,528 places in `data/manuscripts/hebrew.json`, at `/manuscripts/hebrew/`. The CACCHT source data (CC BY-NC 4.0) is never stored in the theme, only the comparison in `data/dss/`.
- JPS 1917 parallel text: Genesis to Deuteronomy (`data/jps/`), with the verse-number differences in `data/jps-versification.json` (built by `tools/build_jps_versification.py`).
- Brown-Driver-Briggs (1906, public domain) for the Hebrew lexicon pages in `data/lexicon/bdb/`, from the Enhanced BDB pages at ericlevy.com.
- Lexicon: every Hebrew and Greek Strong's number in `data/lexicon/`, from STEPBible's TBESG and TBESH (CC BY 4.0), and Metzger's frequency list in `data/lexicon/metzger.json`.
- Manuscripts evidence from the printed apparatuses: `data/manuscripts/editions.json` (UBS for the twenty-two passages of 0.10.18, Swanson for the four in Matthew) with page images in `assets/img/manuscripts/books/`.
- Manuscripts: thirty-eight New Testament passages in `data/manuscripts/passages.json`, sixteen of them (0.10.69) places where the copies have different words, described in `data/manuscripts/readings.json`, built from the CNTR transcriptions (CC BY-SA 4.0). That file and the pages built from it stay under CC BY-SA 4.0, whatever the theme's licence.
- Starter commentary packs in `data/commentary/`: `combat-kit` (70 entries), `cross-references` (32 cross-references, each filed on both passages, so 64 entries) `gospels-and-canon` (8 entries, after two videos by C. J. Cornthwaite, restated in the site's own words) and `canon-history` (4 entries on Luke 24:44, Jude 14 to 15, Hebrews 1:3 and Revelation 22:18 to 19, after Samuel Davidson, *The Canon of the Bible*, 1877, each with its printed page numbers). `canon-lists-and-editions` (3 notes, `manual`, on 1 Corinthians 7:1, Jeremiah 23:3 and Matthew 5:18: the Armenian canon lists, Biblia Hebraica Quinta after Richard D. Weis, and the Lord Hailes story). Every entry key starts with its pack id.
- Glossary: 13 starter terms, created as drafts (`tbe_seed_terms()`).
- Canons in `data/canons.json`: Jewish, Protestant, Catholic, Orthodox and Ethiopian. The deuterocanonical, further Orthodox and Ethiopian books are prepared sections marked "Not on the site yet", except 1 to 3 Meqabyan.
- Further books from the KJV Apocrypha (public domain): Tobit, Judith, Wisdom, Sirach, Baruch, 1 and 2 Maccabees, the Additions to Esther and to Daniel, 1 Esdras, the Prayer of Manasseh, Ezra Sutu'el (2 Esdras 3 to 14), 5 Ezra (2 Esdras 1 and 2) and 6 Ezra (2 Esdras 15 and 16). Their names say which part of 2 Esdras each is, and each book page lists its other names (Vulgate 4 Esdras, Slavonic 3 Esdras, and so on) from `also_called` in `data/canons.json`. 2 Esdras 7:36-105, which the KJV lacks, is the English Revised Version Apocrypha (1895), public domain; the KJV's 7:36-70 are numbered 7:106-140.
- The Septuagint (0.10.36): Brenton's Greek text and English translation (1844), public domain, from eBible.org; 52 books in the Greek order, names and numbering (1 to 4 Kingdoms, 2 Esdras for Ezra and Nehemiah, the Psalms one behind the Hebrew from 10 to 147, Jeremiah's Greek order), 28,301 verses, each with Greek and English except 1 Kingdoms 17:12-31 and 55-58, which Brenton translates from Codex Alexandrinus. Every ESV Old Testament chapter links to its Greek chapter. Built by `tools/build_lxx.py` into `data/lxx/`.
- Further books: 1, 2 and 3 Meqabyan (7, 21 and 10 chapters) in `data/further/`, the Wikisource translation from Ge'ez (CC BY-SA 4.0). Those files and the pages built from them stay under CC BY-SA 4.0, whatever the theme's licence. 1 Enoch (105 chapters, Richard Laurence 1883), Jubilees (50 chapters, R. H. Charles 1902), the Shepherd of Hermas (27 parts, J. B. Lightfoot) and the Apocalypse of Peter (Andrew Rutherfurd) are public domain, as are the four books of the `suhuf` section (Craigie, Westcott, Charles, Walker; `tools/build_suhuf.py`), and J. Rendel Harris's Greek of 4 Baruch (1889, 9 chapters, unproofread OCR), which the site translates itself; a verse's `o` field holds the Greek, shown under the English. Its `parallel` field holds S. E. Robinson's translation (Charlesworth, 1985; licensed by the owner), shown beside the chapter by `tbe_further_parallel()`. The Ethiopian list is still to be confirmed.
- The book list's `suhuf` section holds the Testament of Abraham, Sefer Yetzirah, the Testament of Moses and the Apocalypse of Moses, each proposed as one of the Scrolls (Suhuf) of Abraham and Moses named in the Qur'an. The Ethiopic chapters of the Apocalypse of Peter come from Ehrman's *Lost Scriptures*, in J. K. Elliott's translation.
- Gospel parallels (0.10.49): 366 passages in 18 sections in `data/gospels/parallels.json`, from the owner's synopsis tables, built by `tools/build_parallels.py`; the site names no source for the tables. The Greek words two Gospels share are counted by lemma from the STEPBible interlinear. Seventeen notes on where they differ, in `data/gospels/notes.json`, quote only the bundled ESV and are drafts for the owner.
- Biblical Ethics has 20 studies as well as its four questions (0.10.64), in `data/hubs/biblical-ethics.json`, in the shape of the hubs' studies and checked by `tools/test_hubs.php`. Marked `review: pending`.
- The Words of Jesus (0.10.64): 437 passages, 2,017 verses, in `data/gospels/words.json`: character spans in the bundled ESV, whom he speaks to, and notes. The marks were made from the World English Bible's speaker marks and the ESV's quotation marks and read through by hand; checked by `tools/test_words.php`. The notes are drafts for the owner.
- Evidence database (0.10.65): 25 propositions in `data/evidence/propositions.json`, written for the site; every scripture quotation is from the bundled ESV and checked by `tools/test_evidence.php`. Marked `review: pending`.
- Biblical difficulties (0.10.69): 49 entries in `data/difficulties/difficulties.json`, and eighteen comparisons of the ancient texts in `data/manuscripts/old-testament.json`, written for the site and checked by `tools/test_difficulties.php`. Marked `review: pending`, as `readings.json` is.
- Comparisons of the crucifixion (15 points) and the resurrection (13 points) in `data/gospels/narratives.json`, and 31 manuscripts in `data/manuscripts/witnesses.json` (0.10.70), written for the site and checked by `tools/test_gospel_tools.php` and `tools/test_witnesses.php`. Marked `review: pending`. A run of shared Greek words is never said to prove that one Gospel used another.
- Messianic prophecies (0.10.71): 32 entries in `data/prophecies/prophecies.json`, written for the site and checked by `tools/test_prophecies.php`. An entry is `fulfilled` only when a New Testament writer uses that word of the passage. Marked `review: pending`.
- Prophetology has 20 studies as well as its four questions (0.10.71, 0.10.72), in `data/hubs/prophetology.json`, checked by `tools/test_hubs.php`. Marked `review: pending`. Muslim readings are given as Muslim readings, with the writer who holds them, and the Qur'an is cited by number only.
- Theology Proper has 8 studies on the unity of God (0.10.72), in `data/hubs/theology-proper.json`, checked by `tools/test_hubs.php`. Marked `review: pending`.
- Worship and Practice (0.10.72): 14 studies in `data/hubs/worship.json`, a hub beside the twelve subjects, checked by `tools/test_hubs.php`. That a practice is old or widespread is kept apart from whether a text commands it. Marked `review: pending`.
- Lost books (0.10.72): 33 entries in `data/lost/books.json`, checked by `tools/test_lost_books.php`. Marked `review: pending`. No surviving book is said to be the Scrolls of Abraham and Moses; the book list gives the case for and against each proposal.
- Links to other sites (0.10.72): `data/hubs/elsewhere.json`, seven pages of Bismika Allahuma and Islamic Dilemma. Each link names the site and says that it is a Muslim site that argues for Islam. They are never listed as sources.
- Historical Christianity (0.10.73): 19 councils, 6 creeds, 15 movements and 34 timeline entries in `data/history/`, checked by `tools/test_history.php`. Marked `review: pending`. Councils that were set aside are listed with those that are counted, and movements are described with what the evidence for them is. The count of ecumenical councils is seven, those that the Catholic and Orthodox churches share.
- Patristic Library (0.10.74): 34 writers in `data/history/fathers.json`, checked by `tools/test_history.php`. Marked `review: pending`. The links to the works lead to New Advent, which each page names as a Catholic site.
- Authorship, canon and Second Temple Judaism (0.10.75): 37 entries for the 66 books, 23 lists and 21 writings in `data/history/{authors,canon,second-temple}.json`, checked by `tools/test_history.php`. Marked `review: pending`.
- Ethiopian books not on the site (0.10.75): complete older English translations are known for the Didascalia only (Harden, 1920); Horner’s Statutes of the Apostles (1904) covers part of the Sinodos. None is known for the Zena Ayhud, the Book of the Covenant or Ethiopic Clement.
- Types of commentary (0.10.65): linguistic, textual, historical, comparative, theological, patristic, interreligious, ethical and exegetical. Strength of evidence (established, probable, disputed, uncertain) and reception (widely held, a minority view, held in one tradition, unknown) are separate labels and are never set automatically.
- Theological Studies (0.10.63): ten subjects with four questions each in `data/hubs/`, written for the site; every scripture quotation is from the bundled ESV and checked by `tools/test_theology.php`. Marked `review: pending` until the owner has read them.
- Subject hubs (0.10.62): Peccatism (sin, 13 studies) and Saviourism (salvation, 19 studies) in `data/hubs/`, with their sources in `data/hubs/sources.json`. Written for the site; every scripture quotation is from the bundled ESV and checked by `tools/test_hubs.php`. Each study is marked `review: pending` until the owner has read it.
- The brand mark is a broken inverted cross. It follows Sahih al-Bukhari 2476, cited on the Sources page.

- Numbering (0.10.85, asked by the owner): the books outside the canon are numbered and anchored like the 66. The Testament of Abraham's translation prints no verse numbers; the site's run one to a sentence and the page says they are the site's own. Never present them as an edition's.

## Addresses

- Which Bible?: `/which-bible/` (0.10.28).
- Theological Studies (0.10.63): `/theological-studies/`, and `/theology-proper/`, `/christology/`, `/pneumatology/`, `/biblical-anthropology/`, `/biblical-ethics/`, `/biblical-law/`, `/ecclesiology/`, `/bibliology/`, `/prophetology/`, `/eschatology/`.
- Studies of Biblical Ethics (0.10.64): `/biblical-ethics/{study}/`; of Prophetology (0.10.71): `/prophetology/{study}/`; of Theology Proper (0.10.72): `/theology-proper/{study}/`.
- Worship and Practice (0.10.72): `/worship/` and `/worship/{study}/`.
- Lost books (0.10.72): `/lost-books/`, with the filters `q`, `state` and `book`; each writing has an anchor.
- Historical Christianity (0.10.73): `/history-of-doctrine/` (filters `q`, `strand`), `/councils/` (filters `q`, `kind`, `church`) and `/councils/{council}/`, `/creeds/`, `/early-christian-movements/` (filter `q`) and `/early-christian-movements/{movement}/`.
- Patristic Library (0.10.74): `/patristic-library/` (filters `q`, `period`, `language`) and `/patristic-library/{writer}/`.
- How the Bible came to be (0.10.75): `/who-wrote-the-bible/` (filters `q`, `part`, `status`) and `/who-wrote-the-bible/{id}/`; `/canon-of-scripture/` (filters `q`, `part`) and `/second-temple-judaism/` (filters `q`, `kind`), with an anchor for each entry.
- Evidence database and questions index (0.10.65): `/evidence/`, `/evidence/{id}/` and `/questions/`, with the filters `q`, `subject`, `book`, `evidence` and `reception`; types of commentary: `/commentary-type/{kind}/`.
- Biblical difficulties (0.10.69): `/difficulties/`, with the filters `q`, `kind`, `book`, `evidence` and `reception`, and `/difficulties/{id}/`; compared texts: `/manuscripts/hebrew/{id}/`.
- Messianic prophecies (0.10.71): `/prophecies/`, with the filters `q`, `use`, `book`, `evidence` and `reception`, and `/prophecies/{id}/`.
- Gospel tools and manuscripts (0.10.70): `/parallels/crucifixion/`, `/parallels/resurrection/`, the choices `t`, `g` and `export` on `/parallels/{passage}/`, `/manuscripts/witnesses/` and `/manuscripts/witnesses/{id}/`.
- Verse pages and the comparison (0.10.67): `/bible/{book}/{chapter}/{verse}/`, `/bible/{book}/{chapter}/{verse}-{verse}/`, `/bible/{book}/{chapter}/{verse}-{chapter}.{verse}/` and `/compare/`, with `p` and `t`. A verse page's canonical address is its chapter.
- Atlas, genealogies and chronology (0.10.77): `/atlas/` (`map`, `q`, `book`, `sure`, `pg`), `/atlas/{journey}/`, `/genealogy/` (`a`, `b`), `/genealogy/{person}/` and `/chronology/` (`q`, `era`, `evidence`).
- Knowledge graph and research API (0.10.78): `/graph/` (`q`), `/graph/{type}/{id}/`, `/research-api/`, and under `/wp-json/tbe/v1/` the routes `search`, `graph/{type}/{id}`, `passages/{ref}`, `names`, `names/{id}`, `relations`, `places`, `chronology` and `openapi`.
- Reading plans and notebook (0.12.0): `/reading-plans/`, `/reading-plans/{id}/`, `/notebook/`, `/notebook/shared/`. Plans: `data/plans/plans.json`.
- Concordance, word frequency and encyclopedia (0.10.68): `/concordance/` (`q`, `b`, the grammar fields and `pg`), `/word-frequency/` (`b`, `c`, `k`, `show`, `pg`), `/encyclopedia/` (`q`, `k`, `pg`), `/encyclopedia/{letter}/` and `/encyclopedia/{name}/`. The Bible search at `/bible/search/` also takes `t`, `b` and `d`. The canonical address of each has no choices in it.
- Featured pictures (0.10.76): 51 works in `data/featured.json`, all CC0, from The Metropolitan Museum of Art and The Cleveland Museum of Art; the files are in `assets/img/featured/`, three sizes each. The setting is `featured_pictures`, on by default.
- Pictures on pages (0.10.67) come from Wikimedia Commons, with the licence and the link under each; the files are in `assets/img/pages/`.
- Verse cards are never made from the ESV (0.10.67): only from translations in the public domain.
- The Words of Jesus (0.10.64): `/words-of-jesus/`, with the filters `q`, `book`, `to`, `beside`, `notes` and `pg`, and `/words-of-jesus/{page}/` for `matthew`, `mark`, `luke`, `john`, `acts-and-letters` and `revelation`. A passage is at `#{book}-{chapter}-{verse}`, a chapter at `#{book}-{chapter}`.
- Subject hubs (0.10.62): `/peccatism/`, `/peccatism/{study}/`, `/saviourism/`, `/saviourism/{study}/`. `/saviorism/` and the pages under it answer 301 to `/saviourism/`.
- Reorder screens: `wp-admin/edit.php?page=tbe-order-post` and `wp-admin/edit.php?post_type={type}&page=tbe-order-{type}`, with `admin-post.php` actions `tbe_post_order_save` and `tbe_post_order_reset` (capability `manage_categories`, nonce `tbe_post_order_{type}_{term}`) (0.10.48).
- Update progress: `wp-admin/admin.php?page=tbe-update`, with `admin-ajax.php` actions `tbe_update_run` and `tbe_update_status` (administrators, `tbe_update` nonce), and `admin-post.php` actions `tbe_update_again` and `tbe_update_undo` (0.10.37).
- Reader: `/bible/`, `/bible/{book}/`, `/bible/{book}/{chapter}/`, `/bible/{book}/{chapter}/interlinear/`, `/bible/interlinear/`, `/bible/index/`, `/bible/search/`, the further books at `/bible/{slug}/` and `/bible/{slug}/{chapter}/` (0.10.26) and `/sources/` (the old `/credits/` answers 301), and `/manuscripts/` with `/manuscripts/{passage}/`, and `/parallels/` with `/parallels/{n}-{title}/` (0.10.49), and `/septuagint/` with `/septuagint/{book}/` and `/septuagint/{book}/{chapter}/` (0.10.36), and `/lexicon/` with `/lexicon/{number}/`, `/lexicon/{greek|hebrew}/{letter}/` and `/lexicon/greek/frequency/` (`inc/routes.php`).
- Commentary: post type `tbe_commentary` at `/commentary/`, its sections at `/section/`. Glossary: post type `tbe_term` at `/glossary/`.
- Front-end editing: only a signed-in user who may edit a note (or create notes) gets the drawer, which saves through the core REST API (`/wp/v2/tbe_commentary`); new notes are drafts until Publish, and a passage that is not a real reference is refused (0.10.15). The drawer reads a saved note's passage from the `tbe_passage_text` REST field (0.10.61).
- Live editing (0.10.61): `GET`/`POST /wp-json/tbe/v1/notes`, `POST`/`DELETE /wp-json/tbe/v1/notes/{id}`, `POST /wp-json/tbe/v1/notes/{id}/promote` and `POST /wp-json/tbe/v1/article`, all needing `edit_posts`. A private note is seen and changed only by its writer.
- Search: `/search/{term}/`. The base is set under Settings, Permalinks (option `tbe_search_base`).
- Sitemap: WordPress's `/wp-sitemap.xml`, unless an SEO plugin serves its own. `robots.txt` names the live sitemap. There is no users sitemap. `robots.txt` also asks six heavy crawlers for `Crawl-delay: 10` (filters `tbe_crawl_delay`, `tbe_crawl_delay_bots`) and `Disallow: /*/null$`. The `/credits/` 301 lives in Rank Math's Redirections when that module is on (option `tbe_rm_redirects`), else in `inc/routes.php`.
- Error pages: the drop-ins in `wp-content/` and the static copies in `wp-content/tbe-errors/`.

## Names that must not change

- Options: `tbe_settings` (every setting on Appearance, TBE), `tbe_search_base`, `tbe_search_rules_base`, `tbe_unlisted`, `tbe_rewrite_version`, `tbe_dropins`, `tbe_dev_files_version`, `tbe_dev_files_lock`, `tbe_glossary_seeded`, `tbe_update_version`, `tbe_update_lock`, `tbe_update_state`, `tbe_update_progress`, `tbe_update_report`, `tbe_update_journal`, `tbe_update_force`, `tbe_sections_seeded`, `tbe_themes_to_tags`, `tbe_unlisted_src`, `tbe_post_order_terms`, and the `tbe_pack_sync_*` family.
- Post meta: `_tbe_unlisted`, `tbe_takeaways`, `tbe_reviewed`, and `_rpwc2`, the ReOrder Posts within Categories plugin's key for a post's place in a term's order, kept so its orders carry over (0.10.48).
- Post types and taxonomy: `tbe_commentary`, `tbe_term`, `tbe_annotation` (private notes, 0.10.61), the `section` rewrite slug.
- Private note meta: `tbe_ann_book`, `tbe_ann_chapter`, `tbe_ann_vs`, `tbe_ann_ve`, `tbe_ann_color` (`gold`, `rose`, `sage`, `sky` or empty), `tbe_ann_promoted` (0.10.61).
- Constants a site sets in `wp-config.php`: `TBE_ESV_API_TOKEN`, `TBE_KEEP_DOTFILES`, `TBE_ALLOW_XMLRPC`.
- Filters: `tbe_core_sitemaps`, `tbe_plugin_sitemap_url`, `tbe_login_plugin_active`, `tbe_search_permalinks_enabled`, `tbe_search_reserved_bases`, `tbe_social_meta`, `tbe_social_networks`, `tbe_unlist_enabled`, `tbe_contextual_links_map`, `tbe_contextual_links_enabled`, `tbe_toc_post_types`, `tbe_post_order_enabled`, `tbe_post_order_statuses`, `tbe_post_order_applies`, `tbe_post_order_adjacent_term`, `tbe_post_order_capability`. The functions `get_rpwc2_order()` and `get_adjacent_rpwc2_posts()`, kept compatible with the plugin. Shortcodes: `[wp_toc]` and `[auto_toc]`, kept compatible with the WP TOC plugin.
- Block and shortcode: `tbe/social`, `[tbe_social]`. The commentary page blocks: `tbe/breadcrumbs`, `tbe/dek`, `tbe/article-meta`, `tbe/answer-box`, `tbe/contents`, `tbe/sources`, `tbe/next-step`, `tbe/related`. The block style `is-style-faq` on `core/details` and the pattern `tbe/faq`.
- Design tokens in `assets/css/base.css`: `--tbe-paper`, `--tbe-surface`, `--tbe-ink`, `--tbe-muted`, `--tbe-accent`, `--tbe-rubric`, `--tbe-gold`, `--tbe-line`, `--tbe-scale`, `--tbe-ui`, and the radius tokens in `assets/css/polish.css`.
- The default scheme: paper `#f6f1e3`, ink `#1f1a14`, accent (oxblood) `#6a1b24`, rubric `#96331f`, gold `#a67c2e` (rules and marks, not body text). Verdigris `#2c574b` marks glossary words.
- Type (0.10.84, approved by the owner): EB Garamond for text, headings and interface; the SBL fonts for scripture; Angel for the site name.

## Credits that must stay

- The ESV copyright line (Crossway), editable under ESV and licence but never removed.
- STEPBible and Tyndale House Cambridge for the interlinear data.
- Sefaria for the JPS 1917 text, and CACCHT (ETCBC, Martin Abegg's data) for the scroll comparison.
- Stefan Schorch's edition and the CACCHT Samaritan Pentateuch dataset (Højgaard, Naaijer, Schorch) with CC BY-NC 4.0, on the Sources page and under each Pentateuch interlinear.
- Brown, Driver and Briggs (Clarendon Press, 1906) and the ericlevy.com pages, under each Brown-Driver-Briggs article.
- STEP Bible for the lexicon's definitions (CC BY 4.0), with Abbott-Smith and the abridged Brown-Driver-Briggs named, and Metzger's *Lexical Aids* for the frequency list, on the Sources page and on every lexicon page.
- The titles, editors and publishers of the United Bible Societies *Greek New Testament* and Swanson's *New Testament Greek Manuscripts: Matthew*, on the Sources page and beside their evidence on each manuscripts page.
- The credit under each manuscript photograph: its author where known, its licence and a link to its page on Wikimedia Commons or the Internet Archive.
- C. J. Cornthwaite, named on the Sources page as the source of the `gospels-and-canon` pack's arguments.
- Samuel Davidson, *The Canon of the Bible* (3rd revised ed., 1877; Project Gutenberg eBook 30132), named on the Sources page, through the `canon-history` pack's `source`, as the source of that pack and of the page references in `data/canons.json` notes.
- Alan Bunning and the Center for New Testament Restoration for the manuscripts data, on the Sources page and on every manuscripts page, with the CC BY-SA 4.0 licence. The licence requires it.
- MENJ as translator of 4 Baruch, on the book; in structured data the translator is the site's author Person, Mohd Elfie Nieshaem Juferi (`site_author` on the translator in `data/further/4-baruch.json`).
- M. R. James as translator of the Epistle to the Laodiceans and J. B. Lightfoot as editor of its Latin text (Project Gutenberg 50857), on the book and on the Sources page.
- Hope W. Hogg as translator of the Diatessaron (from the Arabic, 1896), on the book.
- J. K. Elliott as translator and Bart D. Ehrman's *Lost Scriptures* (Oxford University Press) as the source of the Ethiopic Apocalypse of Peter, on the Sources page and on the book.
- Sir Lancelot Brenton for the Septuagint's Greek text and English translation (public domain, eBible.org), on the Sources page, on the Septuagint's front page and book pages, and under each of its chapters.
- Sir Lancelot Brenton (3 and 4 Maccabees, Psalm 151) and earlychristianwritings.com (the transcription of Lightfoot's Apostolic Fathers and James's Acts of Paul), on the Sources page and on each book.
- Richard Laurence, R. H. Charles, J. B. Lightfoot and Andrew Rutherfurd as translators of Jubilees, Hermas and the Apocalypse of Peter, on the Sources page and on each book.
- Wikisource contributors for the 1 to 3 Meqabyan translation, with the CC BY-SA 4.0 licence and a link to each page, on the Sources page and on every page of those books. The licence requires it.
- The licences in `assets/fonts/` for SBL, Angel, Noto Naskh Arabic, Abyssinica SIL, EB Garamond and Montserrat, and the Angel credit with its link on the Sources page.
- The Minimalist Social and Platform Icons Pack (GPL) for the profile icons, and Font Awesome (CC BY 4.0) for the LinkedIn and Scribd icons, on the Sources page. The CC BY licence requires it.
- Vladimir Carrer's Hartija CSS Print Framework (MIT) for the print styles, on the Sources page and in `assets/css/LICENSE-HARTIJA.txt`.
- Lokesh Dhakar's Lightbox2 (MIT) for enlarged pictures, on the Sources page and in `assets/vendor/lightbox2/LICENSE.txt` (0.10.46).
- The Metropolitan Museum of Art and The Cleveland Museum of Art under each featured picture, with a link to its page there, and on the Sources page (0.10.76). CC0 asks for no credit; the site gives it.
- OpenBible.info (CC BY 4.0) under every page of the atlas and on the Sources page, with OpenStreetMap's contributors on the Sources page; both licences require it. Natural Earth asks for no credit; the site gives it (0.10.77).
- Aurovrata V. and the contributors of the ReOrder Posts within Categories plugin (GPL), whose features and storage the post order follows, on the Sources page and in readme.txt (0.10.48).
- The source of the critical-commentary pack, on the Sources page and nowhere else.
- Michael E. Stone (Armenian Canon Lists, Harvard Theological Review), Vrej Nersessian, Richard D. Weis, Robert Philip and the National Library of Scotland catalogue, named on the Sources page through the `canon-lists-and-editions` pack's `source`.

## Contributor rules

- Never remove a feature. A rename comes with a redirect or a fallback.
- Prose in the five documents, admin strings and commit messages is plain, direct English: no contractions, no em dashes, none of the banned words and constructions of the `anti-ai-writing-style` skill, short paragraphs.
- Never describe the site as related to other sites. Links to other sites are fine.
- The commentary page shows no byline: the author is named in the structured data only. A next step is only ever keep reading, check the sources or ask a question; never a price, a buy button or "get started" wording (0.10.8).
- `FAQPage` goes in the graph only for questions shown on the page, from Details blocks in the FAQ style.
- "Discourage search engines" under Settings, Reading is the owner's setting. The theme keeps the sitemap open either way and says on the dashboard when the box is ticked; it never changes the setting (0.10.6).
- Every page has a unique title, a description of at most 155 characters and one canonical address; search results, missing pages and date and author lists are noindex, follow (0.10.39, after Google's SEO Starter Guide). With Rank Math or Yoast SEO active, the plugin decides, except on the theme's own reader pages, which it cannot know, and where its value is empty.
- The theme's stylesheets and scripts are cached by browsers for a year and its fonts and images for 30 days, through the theme folder's `.htaccess`; WordPress's emoji script is not loaded (0.10.41). The theme's stylesheets load as one joined file from `wp-content/uploads/tbe-css/` (0.10.42). Pages hold About, the guide, contact and the privacy policy, and Posts the Site updates, drafted from `data/site/content.json` on the upgrade to 0.10.43. The starter commentary has five packs; the fifth, The text examined (267 notes, 0.10.44 and 0.10.45), is imported by hand. Compression of the page itself and HTTP/2 are the host's.
- The title tags the theme builds (the reader views, the login screen and the error pages) read `<page> | The Bible Exposed` and stay under 60 characters. That leaves 32 characters for the page part. A new view keeps the same rule.
- Every theme stylesheet and script goes through `tbe_enqueue_theme_style()` or `tbe_enqueue_theme_script()`, every font through `tbe_font_faces()`, every brand image through `tbe_brand_url()`. Each address carries a hash of its own file, and a missing file is left out. No stylesheet carries an `@font-face` rule of its own.
- The theme writes no `.htaccess` outside its own folder. Lines for the site's `.htaccess` are shown on Appearance, TBE, Error pages.
- Error pages come from `inc/error-page-html.php`. After a change, run `php tools/build_error_pages.php` and commit `errors/`.
- Every PHP script in `tools/` exits at once unless PHP runs it from the command line.
- A pull request passes `vendor/bin/phpcs -q`, `vendor/bin/phpunit` and `npm run lint` before it is merged; GitHub Actions runs them (0.10.38). A sniff is left out in `phpcs.xml.dist` only with its reason written there; a single line is excused with a `phpcs:ignore` comment that names the sniff and the reason.
- A local or development site keeps `.git`, `.claude` and `tools/`. A live site loses them on the first request after an update, and again at the first WP-Cron run after an hour has passed if an upload puts them back (`inc/dev-files.php`, WP-Cron event `tbe_dev_files_sweep`), unless `TBE_KEEP_DOTFILES` is set.

## Release checklist

1. The version is the same in `style.css`, `functions.php`, `readme.txt` (Stable tag and its changelog) and `CHANGELOG.md`.
2. `CHANGELOG.md` has the new entry, and `readme.txt` has the short form.
3. `UPGRADING.md` has a note if the site owner must do anything, and its roadmap is updated.
4. `README.md` covers any new hook, filter, constant, setting, file or rule; this file covers any new fixed fact or owner decision.
5. Every path named in a document exists.
6. Every `tools/test_*.php` passes, `php -l` passes on each changed PHP file, and `php tools/build_error_pages.php --check` passes.
7. `vendor/bin/phpcs -q`, `vendor/bin/phpunit` and `npm run lint` pass, and the GitHub Actions check is green.

## Documents

| File | For | Served on the live site |
|---|---|---|
| `readme.txt` | Site owners, in plain words | Yes, in WordPress's readme format |
| `README.md` | Developers and hosts | No |
| `SSOT.md` | The fixed facts and rules (this file) | No |
| `CHANGELOG.md` | Everyone | No |
| `UPGRADING.md` | Site owners and developers: upgrade notes and the roadmap | No |

The theme's `.htaccess` refuses every `*.md` file, in any letter case, and every dot file and folder (`.claude/` included) except `.well-known`, which stays open for certificate checks. The documents ship in the theme folder; `.claude/` is `export-ignore` in `.gitattributes`. `.claude/skills/theme-docs/SKILL.md` is the standard the five documents follow.

## Article tools (0.10.50)

- Citations and closing marks belong to Appearance, TBE. Options are `tbe_citations` and `tbe_closing`. The block names are `tbe/citation` and `tbe/closing-mark`. The per-entry override is `_tbe_hide_mark`.
- Automatic citation boxes default to on and automatic closing marks to off (owner decision, 18 December 2026); automatic placement covers posts and standalone commentary. Manual placement suppresses the automatic copy. The site stays light. Commentary citations use the theme author unless an editor supplies an override for that reference.
- Keep the original settings and content intact during transfer. Keep old identifiers in the compatibility reader. The event table is `tbe_citation_events` with the site prefix. The migration options are `tbe_citation_table`, `tbe_citation_history` and `tbe_mark_imported`. Counts default to off.
- The citation templates by MENJ carry GPL-2.0-or-later. The closing mark adaptation by MENJ carries GPL-3.0-or-later. The combined theme remains GPL-3.0-or-later.

## Security gate (0.10.51)

- The repository fails a pull request or push to `main` while any security alert is open: code scanning always, Dependabot and secret scanning once `SECURITY_GATE_TOKEN` is set. Limits are 0 at every severity. The gate is Security Gate 0.1.0 by LESIS (MIT) in `tools/security-gate/`, unchanged; workflows in `.github/workflows/security-gate.yml` and `codeql.yml`.
- Workflows run with read-only permissions by default and check out with `persist-credentials: false`.

## Built-in tools (0.10.52)

- Text setting, inline notes, link previews and the private login address are theme modules with neutral names (`inc/text-setting.php`, `inc/inline-notes.php`, `inc/link-previews.php`, `inc/login-address.php`). Their files carry no product names, authors or links of the plugins they replace (owner decision, 19 December 2026). The only old names left are data keys read once to carry earlier settings over, and the licence notice the preview script's MIT licence requires.
- Justified text is on by default; scripture and the original languages are never justified. Link previews and inline notes are on and act only where an entry uses them. The login address is empty, and so off, until set. `TBE_LOGIN_ADDRESS_OFF` is the way back in.
- Link previews show Wikipedia's text with Wikipedia's credit; that credit stays.

## Tags (0.10.53)

- Tags are lower case, chosen for search, and six at most per post (owner decision, 19 December 2026). Every pack entry and site update post carries three to six. `tools/test_tags.php` enforces it.

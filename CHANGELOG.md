# Changelog

## 0.12.1

Section XXXIII of the Diatessaron, 2 January 2027. Nothing removed; the addresses of the Diatessaron's last twenty-three chapters move up by one.

### Fixed
- The Diatessaron has all fifty-five of Hogg's sections. The copy the text was built from (0.10.80) does not lack Section XXXIII, as that entry said: it runs it into Section XXXII, and its one gap, marked […], stands where the heading and the first four printed lines of Section XXXIII were. Section XXXII now ends where the print ends it ("that they have been done in God."), and Section XXXIII starts with those four lines ("And when evening came, Jesus went forth outside of the city, he and his disciples" to "My Master, behold,"), copied from another transcription of Hogg's text on biblehub.com. The rest of the section is the copy's, as before. Sections XXXIV to LV and the subscriptions each come one chapter later, so their addresses go up by one (Section XXXIV was chapter 33 and is now chapter 34). No text is left with a gap.
- `tools/build_diatessaron.py` cuts Section XXXII at the gap and adds the four lines (`XXXIII_OPENING`), and the source note on the book says so.
- Tests in `tools/test_further.php`.

## 0.12.0

Reading plans and a notebook for readers, 31 December 2026.

### Added
- Ten reading plans at `/reading-plans/` and `/reading-plans/{id}/` (`inc/plans.php`, `data/plans/plans.json`): 83 readings, each with its passages, one thing to look for and, where there is one, the study that goes further. The plans are in the search, the site map, the footer and on the home page.
- A notebook for every reader at `/notebook/`, without an account (`inc/notebook.php`, `assets/js/notebook.js`, `assets/css/notebook.css`). A Save button on chapters, studies and articles keeps the page, or the verses in the address (`#v16`), with a note and in collections. The notebook has a search, undo, a copy as a file, printing and a button that deletes everything. It is kept in the reader's browser and never sent to the site.
- Sharing a collection by a link at `/notebook/shared/`. The list travels in the part of the address after the `#`, which browsers do not send to a server. The page says that a reader made the list, shows its text as text only and keeps only addresses on this site.
- Tick boxes and a place marker on the reading plans, kept with the notebook.
- The setting `notebook` on the General tab, on by default.
- `tools/test_plans.php` and `tools/test_notebook.php`.

### Changed
- The starter Privacy page says what the notebook keeps and what a shared link carries.

### Fixed
- The header touched the left and right edges of the screen on phones and small tablets.

## 0.11.2

The Latin of the Epistle to the Laodiceans, 31 December 2026.

### Added
- J. B. Lightfoot's Latin beside M. R. James's English on `/bible/laodiceans/1/`, one row to a verse under one number, with buttons for both, Latin or English. The credit says where the two differ in numbering (verse 17).
- An `original` field for a further book (`lang`, `name`, `title`, `url`, `licence`, `note`), which gives any such book the same view.
- `tools/build_laodiceans.py` reads the Latin from the Project Gutenberg edition.

### Changed
- The language buttons of the Septuagint and of further books come from one function, `tbe_language_toolbar()`.

## 0.11.1

Paul’s missing letters, 31 December 2026.

### Changed
- The Lost Books page says more on the earlier letter to Corinth, the letter written with tears and the letter from Laodicea: what Calvin and Wesley wrote of lost letters, the other readings of each verse, and the oldest copy of the Latin letter to the Laodiceans.

### Added
- Five sources in `data/hubs/sources.json`: Calvin and Wesley on 1 Corinthians, Robertson and Plummer (1911), Gregory (1907), and the OpenIslam article that prompted the change.

## 0.11.0

The proposals of the second design audit.

### Added
- Web Vitals: real readers' page speed, on its own screen under Appearance, off until turned on.
- Quick jump on `/`; "Mark differences" between translations; a chapter map of notes and differences; back to top; search and every section in the phone menu; a marked current section in the menu; code colouring on the research API page.

### Changed
- A chapter's reading tools fold into one bar, and the choice of text is one row on phones.
- The header leaves on the way down and returns on the way up. The footer has four columns: Read, Study, History, About.
- WordPress search shows short results with the words marked.
- One style for breadcrumbs and picture captions; tags look unlike buttons; forms share a corner and focus ring; ragged text on phones; shorter banners on phones; quiet motion that respects reduced-motion settings.
- Fewer names on the whole atlas map until you zoom in. The Which Bible graphic is set in EB Garamond.
- "Index of commentary" is now "Commentary by passage".
- The Bible font is preloaded only on pages that open with scripture.

### Fixed
- Three or more translations showed in two columns that ran outside the text.
- Printed pages stretched lines around web addresses; outside links are now listed at the end.
- Wide tables were cut off on phones with no sign that they scroll; tall ones now keep their headings.
- Verse numbers in the Samaritan Hebrew view sat at the end of the line.
- The home and 404 banners showed a hard-edged panel.

## 0.10.87

### Added
- Second Temple page: writing in another’s name, as a question scholars dispute (Najman, Ehrman); where to read the texts in English (Outside the Bible); on Jubilees, what the name “rewritten Bible” assumes (Zahn).
- Canon page: no copy of Esther among the Dead Sea Scrolls.

## 0.10.86

New text on the Jewish writings between the Testaments, with scholarly references: Athas, Nickelsburg and Collins on the Second Temple page; Moore and the New American Bible on Judith; the 1534 title page and Metzger on the Apocrypha; Megillah 7a on Esther.

### Added
- Judith among the Second Temple writings, now 21.
- On that page: that the years between the Testaments were not silent; on 1 Enoch, the Animal Apocalypse and the family of Daniel and Revelation.
- The name Apocrypha and Luther’s placing of the books, on the book list; the doubt about Esther (Megillah 7a), on the canon page.

## 0.10.85

The books outside the canon numbered and anchored like the 66.

### Added
- References to further books in commentary ("Jubilees 4:17", "4 Ezra 7:28", "Sirach 24:8") become links with hover cards.
- Anchors on the second translation of 4 Baruch.

### Changed
- The Testament of Abraham is numbered one verse to a sentence; the words are unchanged and the page says the numbers are the site's own.

### Fixed
- 1 Enoch: 84 verses the scan reader had run into the verse before are separate again (`tools/build_enoch.py` allows for a lost number).
- "4 Ezra 7:28" no longer links to the book of Ezra.

## 0.10.84

The type and the apparatus redrawn. Nothing removed; no settings or saved text change.

### Added
- EB Garamond for text, headings and interface, self-hosted in four weights and styles, with a size-matched fallback; `tools/build_garamond.py`.
- `assets/css/apparatus.css` and `assets/js/apparatus.js`: margin notes on wide article pages, a card elsewhere, a slip on phones; marks on links that leave the site; LORD in small capitals in quotations.
- Half brackets round verses with commentary, in place of the dotted underline.
- A fixed type scale, `--tbe-fs-xs` to `--tbe-fs-4xl`.
- Test: `tools/test_apparatus.php`.

### Changed
- The Manuscript colours are a little warmer and darker. Small labels are set in small capitals, and body text is larger.
- Note numbers are bold rubric figures with a larger target. Note lists have hanging figures, and the way back reads ↑ with the words before the number.
- Ordinary links, scripture references and glossary words each have their own style. Quotations have a hanging mark and no side rule.

### Fixed
- A note's hover box no longer runs off a phone screen.
- Quotations are no longer indented twice.
- Labels are no longer drawn in a faked bold.

## 0.10.83

Six more English translations to compare. Nothing removed, nothing renamed.

### Added
- The Berean Standard Bible (2023), the Revised Version (1885), Young's Literal Translation (1898), the Darby Translation (1890), the Webster Bible (1833) and the Bible in Basic English (1949), in `data/en/{bsb,rv,ylt,dby,wbt,bbe}/`, from eBible.org, words unchanged. They are offered on every verse and passage page, on `/compare/` and in the Gospel parallels, and in the verse cards and the API, which give only public-domain texts. All nine are in the public domain as eBible.org lists them.
- `TBE_Translations::shown()` and `SHOWN`: a passage still opens in the ESV, KJV, ASV, WEB and JPS; the six new ones are tick boxes, so a page does not open with eleven columns.
- Wider rows in `passage.css` for six to ten translations.

### Changed
- `tools/build_english.py` builds nine translations and knows the extra USFM markers (cross-references, section headings, acrostic headings).
- The Sources page lists the nine, and says why the Douay-Rheims and the Geneva Bible are not offered: they number the Psalms and some chapters of Job, Daniel and Esther differently, so their verses could not stand beside the ESV's.
- Test: `tools/test_passages.php` checks every verse of the ESV in all nine, their verse counts, known verses and the default selection.

## 0.10.82

Development tools only; nothing on the site changes. Nothing removed, nothing renamed.

### Changed
- stylelint 18.2.0 and stylelint-config-standard 41.1.0 (together, since each needs the other's major version), replacing the two Dependabot pull requests that could not be merged one at a time. `.stylelintrc.json` drops `declaration-block-single-line-max-declarations`, which stylelint no longer has.
- Seven stylesheets write `rgb(0, 0, 0, 0.15)` for `rgba(0, 0, 0, 0.15)`, the same colour, as the new `color-function-alias-notation` rule asks; `print.css` loses two `page-break-*` lines that repeated the `break-*` lines beside them.

## 0.10.81

Owner request, 20 December 2026: "must show Samaritan text by default, side-by-side as an option". Nothing removed, nothing renamed.

### Changed
- Every chapter of Genesis to Deuteronomy opens in the Samaritan Hebrew alone (new view `spo`, first button "Samaritan · Hebrew"), with the differences from the Masoretic text marked and explained as before. The Samaritan text beside the ESV is the button "Samaritan beside ESV" (the view `sp` of 0.10.66); Christian, Jewish and the two side by side are unchanged. The reader's choice is kept under its own key (`tbe-view-torah`), so an earlier ESV choice does not hide the new default. Other books open in the ESV as before.
- The line above the Samaritan column says the ESV can be shown beside it.
- Test: `tools/test_samaritan_default.php`.

## 0.10.80

The Diatessaron. Nothing removed, nothing renamed.

### Added
- `data/further/diatessaron.json`: Tatian's Diatessaron in Hope W. Hogg's translation from the Arabic (Ante-Nicene Fathers 9, 1896; public domain), from the copy on earlychristianwritings.com that the owner supplied. 54 printed sections (the copy has no Section XXXIII), 321 paragraphs, about 64,000 words, and the two subscriptions that end the manuscripts. `tools/build_diatessaron.py` drops the print's line numbers (they split sentences), the "Arabic" footnote marks and the broken-word hyphens, marks one gap the copy has ("xxxxxx") as [...], and cuts each section into paragraphs at the print's short lines. Not reworded.
- A "Background" section on a further book's page (`background` in `data/canons.json`, `tbe_further_background()`). For the Diatessaron: Tatian and the harmony; its use in the Syriac-speaking churches; its removal under Rabbula of Edessa and Theodoret of Cyrrhus; what survives (Ephrem's commentary, Codex Fuldensis, the Dura-Europos fragment, the Arabic translation); and why critics read it.
- The Diatessaron in the "Which books were once scripture?" list on Which Bible?.
- Tests in `tools/test_further.php`.
## 0.10.79

Home page width, 25 December 2026. Nothing removed, nothing renamed.

### Fixed
- Every section of the home page is as wide as the header and the commentary cards. The tiles, the popular passages, the readings and the note on our approach stood in a narrow column between them.
- A gap between a section heading of the home page and the tiles or passages under it.

## 0.10.78

Knowledge graph and research API, 25 December 2026. Nothing removed, nothing renamed.

### Added
- **Knowledge Graph** at `/graph/` (`inc/graph.php`, `assets/css/graph.css`): how names, passages, subjects, studies, councils, writers and dated events are joined. `/graph/{type}/{id}/` shows one of them with its links in groups, each with its reason, as a drawing and as lists. The links are worked out from the data of the other pages, so a new study is in it at once.
- **Research API** under `/wp-json/tbe/v1/` with its handbook at `/research-api/` (`inc/api.php`): nine routes that only read, for the graph, passages, names, family links, places and the chronology, and an OpenAPI file. Each answer names its licence. The ESV and the texts written for the site are not in it.
- The API answers 60 requests a minute from one address (`TBE_API_LIMIT`, filter `tbe_api_limit`), and says how many are left in `X-RateLimit` headers. An answer that was found also carries an `ETag` and may be kept for an hour.
- The setting `public_api` on the General tab switches the API and its handbook off.
- A link to the graph on the pages of the encyclopedia and of verses.
- One picture and `tools/test_graph.php`.

### Changed
- `tbe_rate_allows()` counts through the new `tbe_rate_left()`, which keeps one count for searches and one for the API.

## 0.10.77

Atlas, genealogies and chronology, 25 December 2026. Nothing removed, nothing renamed.

### Added
- **Biblical Atlas** at `/atlas/` (`inc/atlas.php`, `data/atlas/`, `assets/js/atlas.js`): 1,210 places on three maps, drawn on the server as SVG, each with its modern name and how far modern works agree on the site. The list filters by name, book and agreement. The script adds zoom, drag and a card for a place.
- Seven journeys at `/atlas/{journey}/`: Abraham, the ark, Elijah, and Paul's three journeys and his voyage to Rome, stop by stop with the verses.
- **Genealogy Explorer** at `/genealogy/` (`inc/genealogy.php`, `data/family.json`): 2,029 people. One name shows a family; two names show how they are related, step by step. `/genealogy/{person}/` has the line back and the descendants. The two family lines of Jesus stand side by side (`data/genealogies.json`).
- **Bible Chronology** at `/chronology/` (`inc/chronology.php`, `data/chronology.json`): the ages of Genesis 5 and 11 in the Hebrew, Samaritan and Greek texts with their sums, the reigns of the 39 kings beside Thiele's dates, and 39 dated events with how each is known.
- A small map on the encyclopedia page of a place, and a link to the family on that of a person.
- Three pictures, thirteen sources, `tools/build_atlas.py`, `tools/build_family.py` and `tools/test_research.php`.

### Changed
- `tbe_filter_search()` takes the name of its field as a fourth value, `q` when it is left out.
- The Sources page credits OpenBible.info, OpenStreetMap and Natural Earth.

## 0.10.76

Featured pictures, 25 December 2026. Nothing removed, nothing renamed.

### Added
- A picture over the title of each section, study and book page, with its caption and its credit (`inc/featured.php`, `data/featured.json`, `assets/img/featured/`, `assets/css/featured.css`): 48 manuscripts, prints, photographs, paintings and objects, all CC0, from The Metropolitan Museum of Art and The Cleveland Museum of Art. Chapters, interlinears and entries keep their plain reading page.
- The same pictures on the tiles of the home page.
- The `tbe/featured` block in the commentary, commentary list and index templates. An entry with its own featured image shows that one.
- The page's picture as `og:image`, `twitter:image` and `primaryImageOfPage`, in place of the brand card.
- The setting `featured_pictures` on the Appearance tab, and the filter `tbe_featured_picture`.
- `tools/build_featured.py` cuts the pictures; `tools/test_featured.php` checks them.

### Changed
- The commentary list is headed "Commentary", not "Archives: Commentary", and its entries are second-level headings.
- The Sources page credits both museums.
- The "Jewish" label on the book pages is darker, so that it reads clearly on its ground.

## 0.10.75

How the Bible came to be, 25 December 2026. Nothing removed, nothing renamed.

### Added
- **Who wrote the Bible?** at `/who-wrote-the-bible/` and `/who-wrote-the-bible/{id}/` (`data/history/authors.json`): 37 pages that cover all 66 books. Each keeps apart what the book says, what tradition says, the evidence and what scholars hold. The list filters by words, part of the Bible and how the author stands today. The page of each book links to it.
- **The canon of scripture** at `/canon-of-scripture/` (`data/history/canon.json`): 23 steps from Josephus to today, with two tables that set the ancient lists side by side for the books that they differ on.
- **Second Temple Judaism** at `/second-temple-judaism/` (`data/history/second-temple.json`): 20 Jewish writings, what they are, why they matter for the Bible, and where to read them on this site.
- The views are in `inc/bible-history.php`; the lists are read by `TBE_History`. Thirty-eight sources, ancient and modern.

### Changed
- `/which-bible/` links to the canon and authorship pages, and says that the old Syriac New Testament has twenty-two books.
- The five Ethiopian books marked as not on the site yet (Zena Ayhud, Sinodos, Book of the Covenant, Ethiopic Clement and Ethiopic Didascalia) say which editions and translations exist.

## 0.10.74

The Patristic Library, 25 December 2026. Nothing removed, nothing renamed.

### Added
- **Patristic Library** at `/patristic-library/` and `/patristic-library/{writer}/` (`data/history/fathers.json`, drawn by `inc/history.php`): 34 early Christian writers from Clement of Rome to John of Damascus. Each page has the life, what the writer says of God, Christ and scripture, a quotation, the main works with links to free English texts, an assessment and the sources. It filters by words, period and language.
- Chapters, verse pages, the Bible search, the site map, the XML sitemap, the footer and the home page link to the new pages.
- Forty-seven sources, ancient and modern.

## 0.10.73

Historical Christianity: the councils, the creeds, the early movements and a timeline of doctrine, 25 December 2026. Nothing removed, nothing renamed.

### Added
- **History of Christian doctrine** at `/history-of-doctrine/` (`inc/history.php`, `data/history/timeline.json`): 34 entries from Paul to 1870, on God and the Trinity, who Jesus is, the Holy Spirit, the books of the Bible, and church and salvation. Most quote the writer. It filters by words and subject.
- **Councils of the Church** at `/councils/` and `/councils/{council}/` (`data/history/councils.json`): 19 councils, among them several that were later set aside. Each page has the question, the background, the decisions, what came of it, an assessment and the sources. A table shows which churches accept which.
- **The creeds compared** at `/creeds/` (`data/history/creeds.json`): the texts of six creeds, and a table that sets them side by side.
- **Early Christian movements** at `/early-christian-movements/` and `/early-christian-movements/{movement}/` (`data/history/movements.json`): 15 groups, what they taught, how we know and what became of them.
- Chapters, verse pages, the Bible search, the site map, the XML sitemap, the footer and the home page link to the new pages.
- Fifty-two sources, ancient and modern, and `tools/test_history.php`.

## 0.10.72

Worship and practice, the unity of God, and the lost books, 25 December 2026. Nothing removed, nothing renamed.

### Added
- **Worship and Practice** at `/worship/` (`data/hubs/worship.json`): 14 studies in the shape of the other hubs, on prostration, the hours and the direction of prayer, washing, fasting, almsgiving, clean and unclean food, pork, blood, wine, circumcision, Paul and circumcision, pilgrimage and covering the head. The landing page compares nine practices in the Hebrew Bible, Judaism, Christianity and Islam.
- **Eight studies under Theology Proper** at `/theology-proper/{study}/`: the Shema, other gods and the divine council, God without an image, Jesus and the one God, what worship means, to whom Jesus prayed, whether the three traditions worship the same God, and their teachings of unity compared.
- **The lost books** at `/lost-books/` (`inc/lost-books.php`, `data/lost/books.json`): 33 writings that the Bible and the Qur'an name, each with what is left of it, what it may have been, the evidence and the sources. It filters by words, state and book.
- **The Scrolls of Abraham and Moses** at `/prophetology/scrolls-of-abraham-and-moses/`: what the Qur'an says of them, where the Bible says the same, and how well each proposed book fits.
- **Read elsewhere**: a study can point to pages of other sites, with the kind of site named (`data/hubs/elsewhere.json`).
- Chapters, verse pages, the Bible search, the site map, the XML sitemap, the questions index, the footer and the home page link to the new pages.
- Fifty-four sources, ancient and modern, and `tools/test_lost_books.php`.

### Changed
- The book list gives the case for and against each book proposed as the Scrolls of Abraham and Moses, and links to the study.

## 0.10.71

The Messianic prophecies, and nineteen studies under Prophetology, 25 December 2026. Nothing removed, nothing renamed.

### Added
- **The Messianic prophecies** at `/prophecies/` (`inc/prophecies.php`, `data/prophecies/`): 32 passages that have been read of the Messiah. They are grouped by what the New Testament does with them: said to be fulfilled, applied to Jesus, or read so only later. Each page gives the passages from the ESV, the setting, the use in the New Testament, the Jewish, Christian, Muslim and critical readings where there are any, the text and its translation, an assessment, a summary to quote and the sources. It filters by use, book, words, evidence and reception.
- **Nineteen studies under Prophetology** at `/prophetology/{study}/`, in four groups: the prophet like Moses (five), the Paraclete (three), Ishmael and his descendants (five), and prophets and their calling (six). They have the shape of the studies of Biblical Ethics.
- Chapters, verse pages, the Bible search, the site map, the XML sitemap, the questions index, the footer and the home page link to the new pages.
- Fifty-four sources, ancient and modern, and `tools/test_prophecies.php`.

### Changed
- On a phone, the names of the writers in the comparisons of the Gospel narratives, which only screen readers read out, no longer wrap letter by letter.

## 0.10.70

The crucifixion and the resurrection point by point, the Greek of the Gospels in line, translations and files for the Gospel parallels, and pages on the manuscripts themselves, 24 December 2026. Nothing removed, nothing renamed.

### Added
- **Two comparisons of whole narratives** at `/parallels/crucifixion/` and `/parallels/resurrection/` (`inc/gospel-tools.php`, `data/gospels/narratives.json`): fifteen points and thirteen, with what each writer says, where they differ, the proposed harmonies, the critical responses, an assessment and the sources. The resurrection has a column for 1 Corinthians 15.
- **A choice of translation** on every passage of the Gospel parallels: ESV, KJV, ASV or WEB.
- **The Greek of two Gospels in line**: the words that both have in the same order, with their meanings, how many they are, and the longest runs. The page says what such a run shows and what it does not.
- **Files**: a passage or a comparison as a spreadsheet (CSV) or plain text, with the notice of the translation, and a print button.
- **The manuscripts themselves** at `/manuscripts/witnesses/` (`inc/witnesses.php`, `data/manuscripts/witnesses.json`): 31 papyri, codices and Hebrew scrolls, each with its date and how it is dated, what it is made of, what it has, where it was found, where it is, its history, its pictures, its readings at the disputed places and its sources.
- Passages and comparisons in the Manuscripts section link to their manuscripts. Chapters, verse pages, the passages of the Passion and the resurrection, the Bible search and the site map link to the new pages.
- Eleven sources, `tools/test_gospel_tools.php` and `tools/test_witnesses.php`.

## 0.10.69

Sixteen more New Testament variants, eighteen comparisons of the Old Testament's ancient texts and a database of biblical difficulties, 24 December 2026. Nothing removed, nothing renamed.

### Added
- **The Biblical Difficulties database** at `/difficulties/` (`inc/difficulties.php`, `data/difficulties/`): 49 places where two passages do not seem to agree, as numerical, chronological, genealogical or narrative. Each page gives the passages from the ESV, the proposed harmonies, the critical responses, the manuscripts, an assessment, a summary to quote and the sources. It filters by kind, book, words, evidence and reception.
- **Sixteen passages in the Manuscripts section where the copies have different words**, not only verses that some leave out: Matthew 5:22, 19:17, 24:36 and 27:16-17 (Jesus Barabbas), Mark 1:1, 1:2 and 1:41, Luke 2:33 and 22:19-20, John 1:18, 1:34, 3:13 and 7:8, Acts 20:28, Ephesians 1:1 and Jude 5. Each names the reading that is counted, what the later copies have, the reasons for and against, and its sources (`data/manuscripts/readings.json`).
- **The Old Testament in four ancient texts** at `/manuscripts/hebrew/{id}/` (`inc/text-comparisons.php`, `data/manuscripts/old-testament.json`): eighteen verses where the traditional Hebrew, the Samaritan, the Greek and the Dead Sea Scrolls differ, among them Deuteronomy 32:8 and Psalm 22:16.
- Every variant page lists the studies and notes that read its verses. Chapters, verse pages, the Bible search, the site map, the footer and the home page link to the new pages.
- Names and dates of nine more early manuscripts, and 24 sources.
- `tools/test_difficulties.php`, which checks the readings against the Hebrew, Samaritan and Greek texts in the theme.

### Fixed
- `tools/build_manuscripts.py` read a word divided at the end of a line as two words. The twenty-two earlier passages come out the same. It also reads the new layout of the CNTR translation pages.

## 0.10.68

A concordance, word frequency, an encyclopedia and a search of four translations, 24 December 2026. Nothing removed, nothing renamed.

### Added
- **The concordance** at `/concordance/` (`inc/concordance.php`, `data/concordance/`, `tools/build_concordance.py`): every place a Hebrew or Greek word is used, with the words around it, its form and the ESV. A word is found by its English meaning, its Strong's number, or its spelling in Hebrew, Greek or plain letters. The places are counted by book.
- **Grammar filters** (`inc/grammar.php`): kind of word, tense, voice, mood, person, case, gender and number for Greek; kind of word, stem, form, person, gender, number and state for Hebrew. They work on one word or on a whole book.
- **Word frequency** at `/word-frequency/` (`inc/word-frequency.php`): the words of a testament, a book or a chapter by how often they are used, those that stand out there, and those used once in the testament.
- **The Biblical Encyclopedia** at `/encyclopedia/` (`inc/encyclopedia.php`, `data/encyclopedia/`, `tools/build_encyclopedia.py`): 4,188 people, places, peoples, feasts and other names, with their verses, their names in Hebrew and Greek, their family and others of the same name; 224 have a description written for the site. The letters also list the subjects, studies, books and glossary terms of the site. The index of commentary stays and links to it.
- **Search in other translations**: the KJV, the ASV, the WEB, or all four at once, with the translations that have the words and those that do not, and a choice of one book. A search also offers matching names and the Hebrew and Greek words.
- **A rate limit** on the searches that cost the server most (`inc/rate-limit.php`): 60 a minute for each address, then status 429. Kept answers and people who can edit do not count. The filter `tbe_rate_limit` changes it.
- Verse pages list the people and places the passage names; lexicon pages link to the concordance.
- `/tbe-names-sitemap.xml`, with the encyclopedia entries that have a description or at least five verses. The others, and the pages that list everyone of one name, are `noindex, follow`.
- A page of Codex Sinaiticus in Constantin von Tischendorf's printed edition on the Septuagint page, in the public domain, from Wikimedia Commons.
- `tools/test_study_tools.php`; `test_site_map.php`, `test_lexicon.php` and `test_passages.php` cover the changes.

### Changed
- The results page of the Bible search shows every page number the same way as the concordance.

## 0.10.67

Verse pages, a passage comparison and three more translations, 24 December 2026. Nothing removed, nothing renamed.

### Added
- **Three English translations in the public domain** (`data/en/`, `inc/translations.php`, `tools/build_english.py`): the King James Version (1769), the American Standard Version (1901) and the World English Bible Updated (2020), from eBible.org.
- **A page for every verse and passage** (`inc/passages.php`, `inc/passage-page.php`): `/bible/john/3/16/`, `/bible/john/3/16-18/` and, across chapters, `/bible/mark/1/40-2.12/`. It shows the translations verse by verse, the Hebrew or Greek of up to five verses, links to the other texts, the commentary and the studies that read the passage, how to cite it, and a picture to share. A verse a translation leaves out, such as Acts 8:37, says so. Each chapter links to its passages.
- **The passage comparison** at `/compare/` (`inc/compare.php`): one passage in up to five translations, or up to four passages side by side. The choice is in the address, so it can be shared. It works without script and prints or saves as a PDF.
- **Citations of a passage** (`inc/passage-cite.php`) in SBL, Chicago, MLA and APA style, with copy buttons and BibTeX and RIS files.
- **Verse cards**: a picture of a short passage drawn in the browser in the colours of the scheme, only in translations that are in the public domain.
- The citation box of articles offers SBL style.
- **Pictures** on the manuscripts page and "Which Bible?", with places ready on the Gospel parallels, the comparison and the Septuagint (`inc/pictures.php`, `data/pictures.json`, `assets/img/pages/`), in the public domain, from Wikimedia Commons, each with its caption and credit. `tools/build_pictures.py` puts them in the theme from a folder that commons-image-dl filled.
- `tools/test_passages.php` and `tools/test_pictures.php`; `test_site_map.php` and `test_publishing.php` cover the changes.

### Changed
- The search box opens a passage that crosses chapters, such as Mark 1:40-2:12, instead of searching for its words.
- A verse page names its chapter as the address to index, and is in no sitemap.

## 0.10.66

Owner request, 24 December 2026: "Shouldnt it be: Christian, Jewish, Samaritan?" Nothing removed, nothing renamed.

### Added
- **The Samaritan view** on every chapter of Genesis to Deuteronomy (`inc/samaritan.php`): a button beside "Christian" and "Jewish" shows the whole Samaritan Hebrew next to the ESV. Words that differ in meaning from the Masoretic text are marked and explained under the verse, with an English gloss of the Masoretic words. The choice is remembered. The page says that the site has no English translation of the Samaritan text.
- Verses that stand elsewhere in the Samaritan text (Exodus 30:1-10, after 26:35) or that it lacks (Deuteronomy 34:2-3) say so, in the view and on the interlinear.

### Fixed
- **The Samaritan comparison was wrong in thirteen chapters.** Hebrew and English Bibles number some verses differently, and in Genesis 31 and 32, Exodus 8 and 22, Leviticus 6, Numbers 16, 17, 26 and 30, and Deuteronomy 12, 13, 23 and 29 the interlinear compared some or all verses with the wrong Samaritan verse, or with none, and showed differences that do not exist. The count on "Which Bible?" goes from 3,300 differences of meaning to 3,007, and from 4,535 of spelling to 4,676.
- The text-size buttons have an accessible name that contains what they show, and the heading of the second column has enough contrast.

## 0.10.65

Owner request, 24 December 2026: an evidence database, an index of questions and types for the commentary. Nothing removed, nothing renamed.

### Added
- **The evidence database** at `/evidence/` (`inc/evidence.php`, `assets/css/evidence.css`, `assets/js/evidence.js`, `data/evidence/propositions.json`): 25 propositions about the Bible, each at `/evidence/{id}/` with the passages that support it, qualify it or appear to conflict with it, the Hebrew and Greek words, the variants in the manuscripts, the ways it has been read, an assessment and the sources. A summary with its address can be copied.
- **The questions index** at `/questions/` (`inc/questions.php`): all 92 questions and studies of Theological Studies and the subject hubs.
- Both lists filter by words, subject, book, strength of evidence and reception, with plain GET fields and no script, so a filtered list has an address to share.
- **Types of commentary** (`inc/note-types.php`): nine fixed kinds of note (taxonomy `tbe_type`), each with an archive at `/commentary-type/{kind}/`, and two separate labels on an entry, how well the texts bear it out and how widely the reading is held. They show on the note and are chosen in the editor. The entries that come with the theme get their types on import; an update step types the ones already on the site and leaves a type chosen by hand alone. No entry is given a label automatically.
- Links to the propositions from Bible chapters, the search page, the studies and the subjects; both sitemaps, titles, descriptions, canonicals, breadcrumbs, structured data, the footer and the home page cover the new pages.
- `data/hubs/sources.json` gains six sources.
- `tools/test_evidence.php`; `test_hubs.php`, `test_theology.php`, `test_words.php` and `test_site_map.php` cover the changes.

### Changed
- The filter form of the Words of Jesus is shared (`inc/filters.php`, `assets/css/filters.css`).

## 0.10.64

Owner request, 24 December 2026: biblical ethics and the teachings of Jesus. Nothing removed, nothing renamed.

### Added
- **Twenty studies in Biblical Ethics**, at `/biblical-ethics/{study}/` (`data/hubs/biblical-ethics.json`), in four groups: the Hebrew Bible and its world, the teaching of Jesus, law, worship and institutions, and Paul and the churches. They have the same parts as the studies of the two hubs. `/biblical-ethics/` keeps its four questions and their anchors and lists the studies under them.
- **The Words of Jesus** at `/words-of-jesus/` (`inc/words.php`, `assets/css/words.css`, `data/gospels/words.json`): 437 passages and 2,017 verses in which Jesus speaks, on six pages (each Gospel, Acts and the letters, Revelation). His words are set apart from everyone else's. Each passage gives whom he speaks to, the Gospels that have it with a link to the Gospel parallels, and 30 of them carry notes on the speaker, the text or the other accounts. The landing page filters by words, book, audience, number of Gospels and notes, with plain GET fields and no script.
- `data/hubs/sources.json` gains 38 sources the studies cite.
- The chapter note "Jesus speaks in N verses of this chapter", a line on the search page, both sitemaps, titles, descriptions, canonicals, breadcrumbs, structured data, the footer and the home page cover the new pages. A filtered list names the landing page as its canonical address.
- The Sources page names the World English Bible (public domain), whose speaker marks were used.
- `tools/test_words.php`; `tools/test_hubs.php`, `test_theology.php` and `test_site_map.php` cover the new studies.

### Changed
- `TBE_Hubs::parent()`, `parents()` and `SUBJECTS`: a one-page subject of Theological Studies can have studies under it.
- Related pages on the one-page subjects are one list, with no empty list when there are none.
- "Studies by subject" on the home page has four cards; the class `tbe-tiles--trio` is gone.

### Fixed
- The Gospel parallels passage "Jesus Departs from Capernaum" had a typing slip in its title. Its address is unchanged.

## 0.10.63

Owner request, 24 December 2026: the rest of the core theological sections. Nothing removed, nothing renamed.

### Added
- **Theological Studies** at `/theological-studies/` (`inc/theology.php`, `data/hubs/theological-studies.json`): the landing page of twelve subjects in four groups, each with its questions. Peccatism and Saviourism are two of them.
- Ten subjects of one page each: `/theology-proper/`, `/christology/`, `/pneumatology/`, `/biblical-anthropology/`, `/biblical-ethics/`, `/biblical-law/`, `/ecclesiology/`, `/bibliology/`, `/prophetology/` and `/eschatology/`. Each asks four questions, and each question has its own anchor, the passages from the bundled ESV, the main readings, and the site's assessment with the strength of the evidence apart from its reception. A Hebrew and Greek word table, a timeline where there is one, related pages, sources and a citation box follow.
- `data/hubs/sources.json` gains the 47 sources they cite.
- "Studies" in the header menu; Theological Studies in the footer and on the home page.
- The chapter note, the search section "In the studies", both sitemaps, titles, descriptions, canonicals, breadcrumbs and structured data cover the new pages. The breadcrumbs of the two hubs now pass through Theological Studies.
- `tools/test_theology.php`.

### Changed
- The note on a Bible chapter reads "Read in 5 theological studies", since it now lists more than sin and salvation.

## 0.10.62

Owner request, 24 December 2026: the Peccatism and Saviourism hubs. Nothing removed, nothing renamed.

### Added
- **Peccatism** at `/peccatism/`, the study of sin (hamartiology), with 13 studies, and **Saviourism** at `/saviourism/`, the study of salvation (soteriology), with 19 (`inc/hubs.php`, `data/hubs/`, `assets/css/hubs.css`). Each landing page explains its name beside the academic term and carries the research questions with short answers, the studies in groups, the Hebrew and Greek words with their counts from the lexicon, a comparison table of traditions or theories, a timeline and further reading.
- One page for each study, `/peccatism/{study}/` and `/saviourism/{study}/`: the passages from the bundled ESV, what the texts say, the words, how the text has been read, history, the site's assessment, commentary already on the same verses, related studies in both hubs, sources, the pages before and after, and a citation box. The assessment shows how strong the evidence is (established, probable, disputed, uncertain) apart from how widely the reading is held (widely held, a minority view, depends on the tradition, not surveyed).
- `/saviorism/` and the pages under it answer with one 301 to the same page under `/saviourism/`, and are not in the sitemap.
- A Bible chapter lists the studies that read it (`tbe_hub_chapter_note()`), and the search page has "In the studies".
- Titles, descriptions, canonicals, breadcrumbs and structured data (`DefinedTerm`, `CollectionPage` with an `ItemList`, `Article`); both hubs in the study sitemap, on `/sitemap/`, on the home page under "Studies by subject" and in the footer.
- `tools/test_hubs.php`, which checks every scripture quotation in the studies against the ESV word for word.

### Fixed
- Scripture links in text (`tbe_linkify_references()`): a reference that opens a sentence after a capitalised word ("Adam. Psalm 51:5") is now linked.

## 0.10.61

Owner request, 24 December 2026: live notes on Bible verses, a posting form on the home page and keyboard shortcuts, after the ideas of a team-blog theme the owner uploaded (GPL). None of its code, names or look is used. Nothing removed, nothing renamed.

### Added
- `inc/live-notes.php`, `assets/js/live-notes.js`, `assets/css/live-notes.css`. Loaded only for a signed-in user who can write posts (`tbe_live_can()`); visitors load nothing.
- **Highlights**: select a block of verses and colour it gold, rose, sage or sky from the bar, or clear it. Highlights are private notes with a colour (`tbe_ann_color`) and no text, so only their writer sees them; colouring or clearing part of a highlight keeps the rest. A note with text can carry a colour too. Shortcut `h` uses the last colour. Highlights never print.
- **Private notes** on a Bible chapter: select one or more verses and a bar offers **Private note** and **Commentary**. A private note is the `tbe_annotation` post type, never public, always status `private`, with meta `tbe_ann_book`, `tbe_ann_chapter`, `tbe_ann_vs`, `tbe_ann_ve`, `tbe_ann_color` and `tbe_ann_promoted`. It shows before its first verse with Edit, Delete and Make public. Make public creates a `tbe_commentary` draft for the same verses and opens it in the drawer. The notes are listed under Commentary, Private notes in the dashboard.
- REST routes, all needing `edit_posts`, and each returning or changing only the current user's own notes: `GET` and `POST /tbe/v1/notes`, `POST` and `DELETE /tbe/v1/notes/{id}`, `POST /tbe/v1/notes/{id}/promote` (needs the right to create commentary). Verses must exist in their chapter.
- **A pencil** on each commentary box, for users who may edit others' notes, opens it in the drawer. **Commentary** on the verse bar opens the drawer with the passage filled in. The drawer listens for the `tbe-edit:open` event (`assets/js/frontend-edit.js`).
- **New article** on the home page: title, text (a blank line starts a paragraph) and tags, with suggestions from the site's tags. `POST /tbe/v1/article` saves a draft, or publishes for a user who may publish; tags go through `tbe_tags_clean()`.
- **Shortcuts**: on a chapter `h` (highlight the selected verses), `n` (private note on the selected verses), `c` (commentary on them), `e` (edit the open note), `j` and `k` (next and previous note); on the home page `a` (new article); `?` lists them and Esc closes a form. They never fire while typing or with Ctrl, Alt or Cmd.
- A **Live editing** tab on Appearance, TBE, with `live_notes`, `article_box` and `live_shortcuts`, all on by default.
- `tools/test_live_notes.php`.

### Changed
- Owner decision, 24 December 2026: no page shows the owner's name or an account's name. The structured data still names the owner as author.
  - Citation boxes name the site (or a post's `guest-author`, or the box's custom author) instead of the owner on commentary and the account's display name on posts (`tbe_citation_authors()`, `tbe_site_author_name()`).
  - Author blocks (`core/post-author`, `core/post-author-name`, `core/post-author-biography`) render nothing on the site, and `patterns/hidden-written-by.php` replaces the parent theme's "Written by" line on posts with the categories alone.
  - Author archives (`/author/{name}/`) answer 301 to the home page; feeds and embeds name the site (`inc/hardening.php`).
  - `tools/test_author_hidden.php`.

### Fixed
- The front-end drawer opened a saved commentary note with an empty passage, because the commentary type does not declare custom-field support and its meta never reached the REST response; saving it there cleared the passage. The passage now comes as the `tbe_passage_text` REST field (edit context, editors only). Broken since 0.10.15.

## 0.10.60

Small fixes from the audit of 24 December 2026. Nothing removed, nothing renamed.

### Added
- Three notes in "The text examined" (`data/commentary/text-examined.json`, now 270):
  - Deuteronomy 32:8: the Masoretic "sons of Israel" against "sons of God" (4QDeut<sup>j</sup>, the ESV) and "angels of God" (the Septuagint).
  - Psalm 22:16: the Masoretic "like a lion" against the verb "they dug" (some Hebrew manuscripts, the Septuagint) behind the ESV's "pierced".
  - Matthew 27:16-17: "Jesus Barabbas", which Nestle-Aland and the SBL Greek New Testament print and the ESV leaves out.
- Each note quotes only the bundled ESV and links to the interlinear, Septuagint or Hebrew variants page that shows the evidence.

### Changed
- Gospel parallels (`inc/gospels.php`, `inc/seo.php`): the method no longer says that a high share of shared words is how scholars tell that one Gospel copied another. It now says that a count alone does not show that, and that the evidence weighed is long runs of the same words in the same order. The introduction and description say "agree word for word" instead of "copied".

## 0.10.59

Owner request, 21 December 2026: add the material on the Armenian canon lists, Biblia Hebraica Quinta and the Lord Hailes story. Nothing removed, nothing renamed.

### Added
- The `canon-lists-and-editions` commentary pack (`data/commentary/canon-lists-and-editions.json`): three notes, filed under 1 Corinthians 7:1 (the Armenian canon lists and 3 Corinthians), Jeremiah 23:3 (what Biblia Hebraica Quinta marks, after Richard D. Weis) and Matthew 5:18 (the Lord Hailes story). The pack is marked `manual`, so the editor imports it from the Starter commentary tab.

## 0.10.58

Owner request, 20 December 2026: the site does not argue the other side for its subject. Nothing renamed.

### Removed
- The "The defence." paragraph under each of the 17 Gospel parallels notes, and the `reply` field behind it (`data/gospels/notes.json`, `inc/gospels.php`, `assets/css/gospels.css`, `tools/test_gospels.php`).

## 0.10.57

More home page sections, with cues from five Bible study sites (popular passages, a listen strip). No text, image or name was copied. Nothing removed, nothing renamed.

### Added
- "Popular passages": ten chapter links (`.tbe-passages`) under the study grid.
- "Listen": the two recorded readings, Genesis 1 in Hebrew and Matthew 1 in Greek, linked to their interlinear pages (`.tbe-tiles--pair`). Add a card when a recording is added under `assets/audio/`.

## 0.10.56

Review fixes for the home page. Nothing removed, nothing renamed.

### Fixed
- The home search box, quick-link tiles and study cards use `--tbe-surface`, and their shadows are mixed from `--tbe-ink`, so every colour now follows the active scheme (the 0.10.54 note said so; two literal whites and a literal shadow did not).
- Reduced motion also cancels the tile lift on keyboard focus and the quick-link arrow shift on hover.
- README: the home page table lists the approach note.

## 0.10.55

Owner decision of 20 December 2026. Nothing removed, nothing renamed.

### Added
- Home page: a short approach note under the study grid (`.tbe-approach`) saying the site reads the text critically, manuscripts first, and labels proposals as proposals. It links to the book list.

## 0.10.54

A new home page, with its layout taken from a Bible portal's front page. No text, image or name was copied. Nothing removed, nothing renamed.

### Changed
- `templates/front-page.html`: a "Start reading today" panel of four quick links under the hero, a grid of eight "Ways to study" cards (books, interlinear, commentary, lexicon, manuscripts, Gospel parallels, Septuagint, index) and the latest commentary under "Latest commentary".
- `assets/css/base.css`: a warm full-width band behind the hero, a larger passage search with a gold border, the accent-coloured quick-link panel and the card grid (`.tbe-quick`, `.tbe-tiles`). Every colour comes from the scheme's tokens; the site stays light only.
- `tbe_site_link_sections()` also covers `lexicon`, `manuscripts`, `parallels` and `septuagint`, so the new links stay inside a subfolder install.

## 0.10.53

Tags for the posts. Nothing removed, nothing renamed.

### Added
- Every commentary pack entry (413) carries `tags`: three to six, lower case, chosen for search. They are built from the entry's theme (for example "nature of god", "authorship of the torah"), its book ("book of genesis", "gospel of matthew"), the subjects it discusses ("moses", "genealogy of jesus"), the pack's field ("biblical criticism", "textual criticism") and its testament.
- The six site update posts in `data/site/content.json` carry tags too, and new ones are drafted with them.
- Update step `post_tags`: tags the entries the packs made and the site update posts, replacing the old capitalised theme tags, and removes those old tags once no post uses them. Titles, text and your edits are not touched.
- `tbe_tags_clean()` and `tbe_pack_tags()` (lower case, no repeats, six at most). Test: `tools/test_tags.php`.

## 0.10.52

Four tools built into the theme. Nothing removed, nothing renamed.

### Added
- `inc/text-setting.php` and `assets/css/text-setting.css`: justified text with hyphenation for posts, pages and commentary entries, ragged on phones by default, editor selectors to leave alone, and two optional refinements (a short last word kept on the line before, thin no-break spaces around dashes). Scripture, the original languages, captions, notes, tables and citations are never justified; the Bible reader is untouched. New tab: Appearance, TBE, Text.
- `inc/inline-notes.php` and `assets/css/inline-notes.css`: text ((between double brackets)) becomes a numbered note, with `ref:N`, identical notes combined, `<!--startnum=N-->`, seven numbering styles (the custom field `footnote_style` per entry) and the note shown on hover or focus. On a commentary page the list joins Notes and sources. New tab: Notes.
- `inc/link-previews.php` with `assets/vendor/link-preview/` (MIT, licence beside it): previews of Wikipedia articles on hover or tap, loaded only on an entry with a Wikipedia link or a `data-wp-title` word, in the site's light colours. The content security policy allows `*.wikipedia.org` for the previews. New tab: Link previews.
- `inc/login-address.php`: an optional private login address (`login_slug` on the Login screen tab). `/wp-login.php`, `/wp-register.php` and, for visitors not logged in, `/wp-admin/` answer with the 404 page. `TBE_LOGIN_ADDRESS_OFF` in wp-config.php restores the usual address. An earlier address carries over once.
- Credit for the preview script on the Sources page and in readme.txt.
- Test: `tools/test_built_in_tools.php`.

### Fixed
- The security gate installs the TLS module its web client needs (`libio-socket-ssl-perl`). Without it the code scanning check stopped with an error once CodeQL had made its first analysis.
- The closing-mark image preview on the settings screen (`assets/js/publishing-settings.js`) now parses the typed address and shows only an http or https image. Code scanning had raised it as a high alert (DOM text used as a URL).
- The security gate prints each open code scanning alert (rule and file) before it checks them. CodeQL runs on version 4 of its action.

## 0.10.51

A security gate for the repository, after Security Gate by LESIS (MIT). Nothing on the site changes.

### Added
- `.github/workflows/security-gate.yml` runs `tools/security-gate/` (Security Gate 0.1.0, unchanged) on every pull request and push to `main`. It fails when any code scanning alert is open, and, once the `SECURITY_GATE_TOKEN` secret is set, any Dependabot or secret scanning alert. The limit is 0 at every severity.
- `.github/workflows/codeql.yml`: CodeQL code scanning for the JavaScript and the workflows, on every change and weekly.
- `.github/dependabot.yml`: weekly update checks for the workflow actions, Composer and npm, minor and patch updates grouped.
- `SECURITY.md`: how to report a security problem privately.

### Changed
- `ci.yml` checks out without keeping the GitHub token on disk (`persist-credentials: false`).

## 0.10.50

Citations and closing marks, built into the theme. Citation boxes appear on posts and commentary entries; closing marks are off until turned on. Nothing removed, nothing renamed.

### Added
- Citations and Closing marks under Appearance, TBE, with blocks in the editor and commentary drawer (`inc/publishing.php`, `inc/publishing-settings.php`, `inc/citations.php`, `inc/closing-marks.php`).
- Twenty citation styles, inline references, bibliographies, six download formats, Google Scholar metadata and optional citation counts (`inc/citation-stats.php`, off by default, consent required).
- Symbols and image marks with five placement modes, entry overrides and exclusions. The article template can place a mark after its own footnotes.
- Reads earlier CitePress and Endmark settings, blocks, shortcodes, hidden marks and counts (`inc/publishing-compat.php`).
- Test: `tools/test_publishing.php`.

### Changed
- Automatic closing marks default to off; automatic citation boxes default to on.
- Small clean-ups from review: one template lookup per citation, one export list per box, the mark's class escaped, no empty `article:author` tag when the author has no address.
- `assets/css/publishing.css` loads only on a page that shows a citation box or a closing mark.

## 0.10.49

The Gospel parallels, and the review notes on 0.10.47. Nothing removed, nothing renamed.

### Added
- Gospel parallels at `/parallels/` and `/parallels/{passage}/` (`inc/gospels.php`, `assets/css/gospels.css`): 366 passages in 18 sections, from the owner's synopsis tables. A passage page sets each Gospel's ESV text in its own column, side by side from 48rem, with a link into the reader, the previous and next passages, and the other place the table lists a passage it gives twice.
- Greek words in common: for each pair of Gospels in a passage, how many words they share, counted by dictionary form from the STEPBible interlinear, and what share of each that is. The page explains the method and its limits.
- Where the Gospels differ: seventeen notes (`data/gospels/notes.json`) on passages where one Gospel changes another or where they disagree, from the voice at the baptism to the women at the tomb. Each quotes only the bundled ESV and gives the usual defence. The index marks those passages "Differs". They are drafts for the owner to read.
- Each Gospel chapter in the reader lists the passages it takes part in.
- The section in the study sitemap (367 addresses), on the `/sitemap/` page, on the Sources page, in the SEO titles and descriptions and in the structured data.
- `tools/build_parallels.py`, which builds `data/gospels/parallels.json` and checks every reference against the ESV, and the test `tools/test_gospels.php`, which checks every quotation in the notes against the ESV.

### Fixed
- `tools/test_light_only.php` reads every stylesheet, script, template, PHP and JSON file at any depth, `style.css` included; catches `"color-scheme": "dark"` in JSON, `[data-theme=dark]` without quotes and a `.dark` class; fails on a file it cannot read; and tests its own patterns.
- The update progress page declares `color-scheme: light`, so the browser's scrollbars and controls stay light.
- The browser view of the sitemap takes the active colour scheme's colours instead of the default ones.

## 0.10.48

The features of the ReOrder Posts within Categories plugin, built into the theme. Nothing removed, nothing renamed.

### Added
- A hand-set order for the posts of a category, tag, section or other term. Appearance, TBE has a new Post order tab: tick the post types and taxonomies to order, and choose whether a newly published post goes first or last (`post_order`, `order_new_first` in `tbe_settings`).
- A Reorder screen under each ticked post type (`inc/post-order-admin.php`, `assets/js/post-order.js`, `assets/css/post-order.css`): choose a term, drag cards into order, move a card with its arrows or by typing its position, or tick several and move them to the top, the bottom or a position together. Two switches per term: use the order on the site, and use it even where a list asks for its own order. "Start again" resets the order newest first or A to Z.
- On the site (`inc/post-order.php`), a term's page follows its order when switched on, and so do the previous and next links that keep to the same term. A post with no place in the order still shows, after the ordered ones; the plugin dropped it from the list. Unlisted posts stay out of the previous and next links.
- Orders keep themselves up to date: a post takes a place when it is published in a term and loses it when it goes back to draft, goes to the Trash or leaves the term; a deleted term takes its places with it.
- The orders are stored as the plugin stored them (post meta `_rpwc2`), so orders made with the plugin carry over. The update step "Take over the post orders of the ReOrder Posts within Categories plugin" copies its choices and per-term switches into the theme's settings and option `tbe_post_order_terms`, and leaves the plugin's own data alone. While the plugin is active, the theme leaves the ordering to it.
- The plugin's functions `get_rpwc2_order()` and `get_adjacent_rpwc2_posts()`, for code written against it.
- Filters `tbe_post_order_enabled`, `tbe_post_order_statuses`, `tbe_post_order_applies`, `tbe_post_order_adjacent_term`, `tbe_post_order_capability`.
- Credit on the Sources page and in readme.txt.
- Test: `tools/test_post_order.php`, which runs the theme's SQL on SQLite.

### Security
- Every save and reset checks the user's capability (`manage_categories` by default) and a nonce for that post type and term, and every query is prepared. The plugin's AJAX handlers checked only a nonce and wrote posted values into its SQL.

### Changed
- CI loads the `pdo_sqlite` extension for the new test.

## 0.10.47

The site is light only everywhere, as the owner decided on 6 November 2026. Nothing removed, nothing renamed.

### Fixed
- The browser view of the sitemap (`/tbe-sitemap.xsl`, built in `inc/site-map.php`) no longer turns dark when the visitor's system is set to dark.
- The update progress page (`assets/css/updater.css`) no longer turns dark either.

### Added
- Test: `tools/test_light_only.php` fails if a stylesheet, script, PHP file, template or error page carries a dark colour scheme.

### Changed
- README.md no longer describes a dark mode for the login screen, the hover colours, the sitemap, the error pages or the brand mark.
- SSOT.md and `.claude/CLAUDE.md` record the same owner decisions.

## 0.10.46

A lightbox for pictures. Nothing removed, nothing renamed.

### Added
- `inc/lightbox.php` with Lightbox2 2.12.0 (Lokesh Dhakar, MIT) in `assets/vendor/lightbox2/`: images in posts, pages, commentary and glossary terms, the manuscript gallery and page scans, and the Which Bible? graphic open enlarged, with captions, arrows and the keyboard. Loaded only on pages with such a picture. Filters `tbe_lightbox`, `tbe_lightbox_options`.
- A page scan keeps a link to the book's PDF at that page, below the picture.
- Credit on the Sources page and in readme.txt.
- Test: `tools/test_lightbox.php`.

### Changed
- `.gitignore` ignores only the root `vendor/`.

## 0.10.45

"The text examined" completed. Nothing removed, nothing renamed.

### Added
- 175 more notes in `data/commentary/text-examined.json` (267 in all), covering every non-Islamic point of the owner's research list, with three new themes: The patriarchs and prophets, The church and its teaching, The law in the New Testament. Closely related points share a note.

### Changed
- `tools/test_text_examined.php` allows a passage that another pack also discusses, from another angle.

## 0.10.44

A new starter commentary pack. Nothing removed, nothing renamed.

### Added
- `data/commentary/text-examined.json`, "The text examined": 92 notes in seven themes (Who wrote the Torah, How God is described, Numbers and dates, The law and its keeping, The Gospels compared, Sayings of Jesus, Who Jesus is said to be), each quoting its passages from the ESV, none repeating a passage another pack covers. The pack is `manual`, imported from the Starter commentary tab.
- Test: `tools/test_text_examined.php`.

## 0.10.43

Pages and Posts put to use without changing the site's structure. Nothing removed, nothing renamed.

### Added
- `data/site/content.json` and the update step `site_content`: drafts of About, How to use this site, Contact and corrections, and Privacy Policy, and six Site updates posts (the Septuagint, Which Bible?, nine more books, the manuscripts, printing, the site map). The privacy page becomes WordPress's privacy page when none is set. Existing items are never changed and deleted ones are not made again (option `tbe_site_content_made`).
- The site map lists published posts under Site updates.
- Test: `tools/test_site_content.php`.

## 0.10.42

One stylesheet in place of six, for the "render-blocking requests" item in PageSpeed Insights. Nothing removed, nothing renamed.

### Added
- `inc/style-bundle.php`: the theme's front-end stylesheets, with their inline CSS, joined in their print order into one file in `wp-content/uploads/tbe-css/`, named by a hash of its contents and cached for a year. The handles stay registered, so whatever depends on them still loads after them. Filter `tbe_combine_styles`.
- Test: `tools/test_style_bundle.php`.

## 0.10.41

Speed fixes from a PageSpeed Insights report (desktop: 95 performance, 96 best practices). Nothing removed, nothing renamed.

### Added
- Browser caching and compression for the theme's own files in the theme folder's `.htaccess`: a year for stylesheets and scripts, which carry a content hash in `?ver=`, and 30 days for fonts and images.
- Filter `tbe_keep_emoji`.

### Changed
- WordPress's emoji script and styles (about 22 KiB) are no longer loaded.

### Fixed
- The report-only Content Security Policy listed Google Tag Manager and Google Analytics as violations, which PageSpeed counted against best practices; it now allows them.

## 0.10.40

A site map for people at `/sitemap/`, the theme's pages in the XML sitemap, and a readable sitemap in the browser. Nothing removed, nothing renamed.

### Added
- `/sitemap/` (`tbe_view_site_map()` in `inc/site-map.php`): the whole site by subject in the theme's style, with jump links: the Bible, the books beyond the 66, the Septuagint, the study tools, the commentary by section, the glossary and the pages. Each part is a card with a banner in its own colour from the scheme and arrow-marked links in columns; the Bible runs the full width and the other parts sit two to a row on a wide screen, one on a phone. The study tools give a line on each, after the link. Filter `tbe_site_map_sections`.
- The theme's own pages in the XML sitemap, in five parts (`/tbe-{bible,further,septuagint,lexicon,study}-sitemap.xml`, about 22,400 addresses), added to Rank Math's or Yoast SEO's sitemap index, or to WordPress's as the provider `tbe` (`inc/site-map-provider.php`). Before, the sitemap listed only the commentary, the glossary and the sections.
- `/tbe-sitemap.xsl`: the stylesheet every sitemap of the site uses in a browser, in the theme's colours, in place of Rank Math's `main-sitemap.xsl` and WordPress's.
- Test: `tools/test_site_map.php`.

## 0.10.39

Search engine basics on every page, after Google's "Search Engine Optimization Starter Guide". Nothing removed, nothing renamed.

### Added
- `inc/seo.php`: a unique title, a description of at most 155 characters, one canonical address, robots rules and Open Graph and Twitter tags on every page (`tbe_seo_meta()`, filter `tbe_seo_meta`). Descriptions come from the page itself: a chapter's opening words, a lexicon entry's definition, a post's excerpt or text, a topic's description, the tagline on the front page.
- The theme's search page, WordPress search, missing pages, and date and author lists are `noindex, follow`.
- With Rank Math or Yoast SEO active, the plugin decides: the theme writes no tags of its own and keeps the plugin's values, filling only those left empty. On the theme's reader pages, which the plugin takes for the home page, the theme's title, description, canonical, sharing address, type and robots replace the plugin's, and the plugin's structured data is left out.
- Test: `tools/test_seo.php`.

### Fixed
- The reader pages were titled without the site name ("Genesis 1"), because WordPress takes them for the front page; they now read "Genesis 1 | The Bible Exposed".
- With no SEO plugin, the reader pages had no description, no canonical and no sharing title, and the other pages no description; WordPress titles used an en dash where the theme's own use "|".

## 0.10.38

Development tooling, security headers and a tidy-up from a review of the code against standard practice. Nothing removed, nothing renamed, and no change to what visitors see.

### Added
- GitHub Actions (`.github/workflows/ci.yml`): on every pull request and every push to `main`, PHP 8.4 runs the syntax check, the coding standards and the tests, and Node 22 lints the JavaScript and CSS.
- `composer.json` (development tools only), `phpcs.xml.dist` (WordPress-Extra, the WordPress security sniffs, PHP 8.4 compatibility) and `phpunit.xml.dist` with `tools/phpunit/ThemeScriptsTest.php`, which runs every `tools/test_*.php` as one PHPUnit case.
- `package.json`, `eslint.config.mjs` and `.stylelintrc.json` for linting `assets/js/` and `assets/css/`.
- Security headers on every page, admin screen and the login screen (`tbe_security_headers()`, filter `tbe_security_headers`): nosniff, SAMEORIGIN framing, a referrer policy, a permissions policy, HSTS over HTTPS, and a Content Security Policy in report-only mode. Test: `tools/test_security_headers.php`.
- The theme's `.htaccess` refuses, and `inc/dev-files.php` removes from a live site, the new tool files and the `vendor/` and `node_modules/` folders (`tbe_dev_top_names()`).

### Changed
- `inc/schema.php` is split: the node builders and `tbe_ld_language_code()` move to `inc/schema-nodes.php`, which `inc/schema.php` loads and `functions.php` checks before loading (`tbe_theme_support_files()`). `tbe_ld_graph()` and its output are unchanged.
- The PHP in `functions.php` and `inc/` is formatted to the WordPress Coding Standards (spacing and alignment only).

### Fixed
- `inc/settings.php`: a slider's minimum and maximum are printed as whole numbers.
- `inc/starter-commentary.php`: the "take or keep" choice is unslashed and sanitised before it is compared, like every other posted value.
- `assets/js/reader.js`, `assets/js/interlinear.js`: unused error variables removed.
- `inc/updater.php`: a step's progress at 100 per cent is stored as the decimal 1.0 on every PHP version, not sometimes as the whole number 1. The new CI run on PHP 8.4 found it.

## 0.10.37

An update runner with a live progress page. Nothing removed, nothing renamed.

### Added
- `inc/updater.php`: after an upgrade, the steps the new version needs run in the background (`tbe_update_run()`). The steps and the version that added each are in `inc/update-steps.php` (`tbe_update_steps()`, `tbe_update_versions()`), so an upgrade runs only the steps of the versions it passes. The version reached is `tbe_update_version`; on the first load of 0.10.37 it is seeded from `tbe_rewrite_version`, the version the site ran before.
- One run at a time: the lease `tbe_update_lock` (taken over once five minutes stale with `tbe_swap_lock()`, renewed while the run reports progress, released on shutdown even after a fatal error or timeout).
- Resumable: `tbe_update_state` records the steps done and how often each was started. A restarted run skips finished steps; a step started twice without finishing is recorded as an error and passed over. Each step's exceptions are caught and recorded.
- Progress (`tbe_update_progress`): step index, total, name and label, the labels of this run's steps, sub-progress inside long loops (saved at most every two seconds), start time and report row count.
- The progress page (`admin.php?page=tbe-update`, `assets/js/updater.js`, `assets/css/updater.css`): full screen, colours from the site's scheme, dark mode and reduced motion; percentage, "Step X of Y", a bar, one cell per step, elapsed time and time left, and "Finish in the background". It starts the run with one request without a timeout, polls `wp_ajax_tbe_update_status` every 4 seconds (each poll aborted after 20), restarts a run that died (pending, nothing running for three polls; at most three times), and copes with going offline. Both endpoints need `manage_options` and the `tbe_update` nonce.
- The report (`tbe_update_report`, rows of step, item, result and kind) on a new **Updates** tab of Appearance, TBE, with "Run again" (the repeatable steps; `tbe_update_force`) and "Undo" from the journal `tbe_update_journal`, which keeps the earliest copy of each changed item only.
- Admin notices: steps waiting, an update finishing in the background, or one that stopped part-way, each linking to the progress page.
- Three steps: check the data files (0.10.37); renumber hand-made links to Ezra Sutu'el 5:36-70 in posts, pages and notes to 5:106-140 (0.10.36, journalled, not repeatable); clear search caches of earlier versions (0.10.37).
- Test: `tools/test_updater.php`.

## 0.10.36

The Septuagint, Ezra Sutu'el complete, and the rest of 2 Esdras. Nothing removed; Ezra Sutu'el's displayed name now says which part of 2 Esdras it is, and its address stays `/bible/4-ezra/`.

### Added
- The Septuagint at `/septuagint/` (`inc/septuagint.php`, `data/lxx/`, built by `tools/build_lxx.py`): Sir Lancelot Brenton's Greek text and English translation (1844), public domain, from eBible.org. 52 books in the Greek order and numbering, 28,301 verses, with a Greek and English / Greek / English switch on each chapter. Every ESV Old Testament chapter links to its Greek chapter, renumbered for the Psalms, Jeremiah, Joel, Malachi, Ezra and Nehemiah. Credited on the Sources page; given in structured data; linked from the book list. Test: `tools/test_lxx.php`.
- 2 Esdras 7:36-105, the passage cut from the main Latin manuscripts and recovered by R. L. Bensly in 1875, which the King James Version lacks. The text is the English Revised Version Apocrypha (1895), public domain, from eBible.org; `tools/build_kjva.py` (`fragment()`) reads it and puts it in chapter 5 (2 Esdras 7), which now has 140 verses.
- 5 Ezra (2 Esdras 1 and 2) and 6 Ezra (2 Esdras 15 and 16), the Christian opening and ending of the Latin book, in the King James Version, as two books in Further Orthodox books after 1 Esdras (`data/canons.json`; built by `tools/build_kjva.py`). Their chapters are titled with their 2 Esdras numbers. They are not in the Ge'ez Ezra Sutu'el, so they stay out of it.
- An "Also called" box on a further book's page (`tbe_further_names()` in `inc/further.php`, styled in `assets/css/reader.css`), from the new `also_called` and `not_to_confuse` fields of `data/canons.json`, also given to search engines as `alternateName`. 1 Esdras, Ezra Sutu'el and 5 and 6 Ezra list their names in English, Latin, Slavonic, Greek and Ethiopian Bibles.

### Changed
- The language switch in `assets/js/reader.js` remembers each page's choice under the key its text names (`data-tbe-view-store`), and accepts any view the page offers.
- The three parts of 2 Esdras are named by their place in it: Ezra Sutu'el (4 Ezra, 2 Esdras 3–14), 5 Ezra (2 Esdras 1–2) and 6 Ezra (2 Esdras 15–16).
- The KJV's 2 Esdras 7:36-70 are numbered 7:106-140, as in the Revised Version and modern editions. A link to Ezra Sutu'el 5:36 to 5:70 now reaches a verse of the recovered passage.

## 0.10.35

Two fixes to 0.10.34's hourly clean-up, from a review after the merge. Nothing removed, nothing renamed.

### Fixed
- A site that sets `TBE_KEEP_DOTFILES` or becomes a local or development site after the sweep was scheduled now has `tbe_dev_files_sweep` cleared (`tbe_schedule_cleanup_sweep()`), instead of an event that fires every hour and does nothing.
- The documentation said the sweep runs "within the hour". WP-Cron runs only when a request arrives or the server's cron calls `wp-cron.php`, so it runs at the first such run after the hour has passed; `SSOT.md`, `readme.txt` and the code comment now say so.

## 0.10.34

The development-files clean-up on a schedule. Nothing removed, nothing renamed.

### Added
- An hourly WP-Cron event (it runs at the first WP-Cron run after each hour), `tbe_dev_files_sweep` (`tbe_cleanup_sweep()` in `inc/dev-files.php`): when `.git`, a dot entry or `tools/` is in the theme folder, it forgets the recorded version and runs `tbe_cleanup_on_version_change()`, under the same lease. On 23 November 2026 a 45 MB `.git/objects/pack` was uploaded after that day's clean-up and stayed until the next version. A folder with nothing to remove costs one `scandir()`. The event is scheduled on `init`, removed when the theme is switched away, and not scheduled on a site that keeps its development files (`TBE_KEEP_DOTFILES`, local or development).

## 0.10.33

Redirects through Rank Math, and the /null addresses. Nothing removed, nothing renamed.

### Added
- With Rank Math's Redirections module active, the theme adds the `/credits/` to `/sources/` 301 there once (`tbe_register_rank_math_redirects()` in `inc/routes.php`, remembered in the option `tbe_rm_redirects`). It is not added again if the owner edits or deletes it. The theme's own 301 stays for a site without Rank Math. `?author=` stays in the theme, because it is a security rule; `?s=` stays too (a query-string pattern).
- `robots.txt` carries `Disallow: /*/null$` (`tbe_robots_null_links()` in `inc/sitemaps.php`), in the `*` group and in each crawler group. In November 2026 Meta's crawler requested 265 addresses such as `/lexicon/h1138/null` and `/commentary/<slug>/null`, each a 404 with the page itself as referer; no link of the theme's makes them.

## 0.10.32

Crawler rate limit. Nothing removed, nothing renamed.

### Added
- `robots.txt` carries `Crawl-delay: 10` for GPTBot, Applebot, Amazonbot, Reflectionbot, meta-externalagent and SERankingBacklinksBot (`tbe_robots_crawl_delay()` in `inc/sitemaps.php`), each group repeating the admin rule because a named group ignores `*`. The November 2026 server log showed these crawlers making tens of thousands of requests each, with 503 answers in the bursts. Google ignores `Crawl-delay`. Filters `tbe_crawl_delay` (seconds, 0 for none) and `tbe_crawl_delay_bots` change it.

## 0.10.31

Structured data only. Nothing removed, nothing renamed.

### Changed
- The `Book` node of 4 Baruch names its translator as the site's author Person, Mohd Elfie Nieshaem Juferi (https://menj.bio), with `alternateName` MENJ; the page still credits MENJ. A further book's translator marked `site_author` in `data/further/` is given this way.

### Fixed
- `translationOfWork` gives each further book's own original language (`tbe_ld_language_code()`: Greek `grc`, Ge'ez `gez`, Hebrew `he`, Latin `la`) instead of Ge'ez for every book.

## 0.10.30

A new section of the book list: four books scholars have put forward as the lost Scrolls (Suhuf) of Abraham and Moses named in the Qur'an. Nothing removed, nothing renamed.

### Added
- The section "Books proposed as the Scrolls of Abraham and Moses" in `data/canons.json` (`suhuf`), whose introduction says what the Scrolls are, that the identifications are proposals, and that some take the Scrolls of Moses to be the Torah.
- The Testament of Abraham in W. A. Craigie's translation (Ante-Nicene Fathers 9, 1896), both Greek versions, each printed chapter titled "Longer version" or "Shorter version" with its numeral, from CCEL.
- Sefer Yetzirah in W. Wynn Westcott's translation (1893), chapters I to VI with his numbered sections, without his notes or the two supplements he marks as modern, from the Internet Archive scan.
- The Testament (Assumption) of Moses in R. H. Charles's translation (1913), twelve chapters with his verse numbers, read from the scan's text type with the notes left out; chapter 10 as verse.
- The Apocalypse of Moses (the Greek Life of Adam and Eve) in Alexander Walker's translation, "Revelation of Moses" (Ante-Nicene Fathers 8, 1886), in his paragraphs, from CCEL.
- `tools/build_suhuf.py` builds all four; `tools/test_further.php` checks them.

## 0.10.29

Nine more books beyond the 66: eight in public-domain translations and 4 Baruch in a new translation by MENJ. Nothing removed, nothing renamed.

### Added
- 1 Clement, 2 Clement, the Didache and the Epistle of Barnabas in J. B. Lightfoot's translations (The Apostolic Fathers, 1891), from the transcriptions on earlychristianwritings.com (`tools/build_apostolic.py`). 1 Clement's greeting is the heading of its first chapter.
- 3 Corinthians from the Acts of Paul in M. R. James's translation (1924): the Corinthians' letter, the deacons bringing it, and Paul's reply, as three titled chapters (`tools/build_3corinthians.py`).
- 3 Maccabees, 4 Maccabees and Psalm 151 in Brenton's English Septuagint (1844), from eBible.org (`tools/build_brenton.py`).
- 4 Baruch (The Rest of the Words of Baruch) in MENJ's English translation, made verse by verse for the site from J. Rendel Harris's Greek text (Cambridge, 1889), with the Greek under each verse; no public-domain English translation was found. The Greek is read from the scan with Tesseract and not yet proofread (`tools/build_4baruch.py`, `tools/4baruch_en.json`). A verse may now carry its original-language text as `o`, shown under the verse (`.tbe-orig`).
- S. E. Robinson's translation of 4 Baruch (in Charlesworth, The Old Testament Pseudepigrapha, 1985, supplied by the owner under licence) beside the site's, with his own verse numbers: side by side on wide screens, below on narrow ones. A further book's `parallel` field holds a second translation (`tbe_further_parallel()`, `tools/4baruch_robinson.json`).
- The book list links all nine; `tools/test_further.php` checks them.
- `/manuscripts/hebrew/`: the 1,528 places where the Hebrew Bible is written one way and read another (ketiv and qere, 1,323), or where a word is restored from other manuscripts, found only in some copies, or read otherwise in another edition, book by book with each place linked to its interlinear verse; 815 of them change the meaning. Genesis 18:22, a "correction of the scribes", is shown first. Built from the interlinear's own notes by `tools/build_hebrew_variants.py` into `data/manuscripts/hebrew.json`; the manuscripts index links it.
- The Dead Sea Scrolls comparison covers the whole of Isaiah: the Great Isaiah Scroll against all 66 chapters (1,227 differences of meaning, 3,798 of spelling), among them "he shall see light" at 53:11. `tools/build_dss_variants.py` now reads the dataset's files directly when the Text-Fabric library is not installed, and gives the same output for Isaiah 1 to 5 as before.
- The Christian and Jewish side-by-side view (ESV and JPS 1917) covers Exodus, Leviticus, Numbers and Deuteronomy as well as Genesis. `tools/build_jps_versification.py` writes where the verse numbers differ (Exodus 8:1 is the Hebrew 7:26, Numbers 16:36 the Hebrew 17:1, and so on); in the Ten Commandments the Hebrew makes one verse of "Thou shalt not murder" to "false witness", so the English verses after the first show no separate Jewish verse (`""` in the rules, read by `TBE_Bible::jps()`).
- `/favicon.png` is answered with the brand icon (192 pixels), as `/favicon.ico` already was, unless a Site Icon is set (`tbe_serve_favicon_png()`, `tbe_send_brand_file()` in `inc/branding.php`).

### Fixed
- 1 Enoch: chapters LXIV and LXV have their own text again (the OCR had read their headings as "CHAR LXIV." and "CEAP. LXV."), and the pages for XXXVI and CI quote Laurence's notes that his manuscripts have no such chapters.

### Changed
- Cloud credential files a scanner asks for (`/google-credentials.json`, `/sa.json`, `/key.json`, `/gcp-key.json`, `/firebase-adminsdk.json`, `/service-account.json`, `secrets.yaml` and the like) get the short plain 404, and so does a bare `/info` unless the site has a page there. A real file at such an address is still served.
- The interface font (Montserrat) is preloaded on every page, and until it arrives a size-matched Arial ("Montserrat Fallback") stands in, so the swap no longer re-wraps the reading toolbar. The live interlinear at 375 pixels measured a layout shift of 0.061 from the toolbar's text; the colour-contrast failure the 0.10.21 audit listed there is gone (axe finds none).


## 0.10.28

"Which Bible?": one page and one graphic that set out, from the site's own data, how far "the Bible" is from being one book. Nothing removed, nothing renamed.

### Added
- `/which-bible/` (`inc/which-bible.php`, view `which-bible`): how many books each tradition counts (Samaritan 5, Jewish 24, Protestant 66, Catholic 73, Orthodox 76 and more, Ethiopian 81); which Hebrew text stands underneath (the Samaritan Pentateuch's differences from the Masoretic text, counted from `data/sp/`, and the Great Isaiah Scroll); which verses the earliest manuscripts lack (the ending of Mark, the woman caught in adultery, the three witnesses, "Father, forgive them"); and which books were once read as scripture (Hermas, the Apocalypse of Peter, Laodiceans). Every point links to the page that shows the evidence. The book list links the page.
- `assets/img/which-bible.png` (1080 by 1350), a shareable graphic in five escalating panels, from "1 Bible" to "Which Bible?", drawn by `tools/build_which_bible_graphic.js` with Playwright in the site's colours and Montserrat. It is about the claim, not about people.
- `tools/test_which_bible.php`.


## 0.10.27

Print and "Save as PDF", and the new profile icons pack. Nothing removed, nothing renamed.

### Added
- A print stylesheet (`assets/css/print.css`, handle `tbe-print`, loaded last with `media="print"`), after the Hartija CSS Print Framework by Vladimir Carrer (MIT, `assets/css/LICENSE-HARTIJA.txt`). A page prints black on white in a serif face, without the header, menu, footer, toolbars, tooltips, progress bar or editing drawer; headings stay with what follows, the address of an outside link prints after it, table headers repeat on each page, and the source and licence lines always print.
- A "Print or save as PDF" button on the toolbar of every Bible chapter and every further-book chapter. Notes and commentary print open, however they were set on screen, and close again afterwards; this also happens with the browser's own Print command on any page that loads `assets/js/reader.js`.
- 33 more profile networks under Profile links, from the 2026 Minimalist Social and Platform Icons Pack (GPL): LinkedIn, Pinterest, Reddit, Discord, Signal, LINE, WeChat, Snapchat, Tumblr, Medium, Quora, Twitch, Vimeo, Spotify, SoundCloud, Suno, Flickr, Behance, Dribbble, Fiverr, GTribe, Goodreads, Issuu, Scribd, Academia.edu, WordPress, WordPress.org profile, Wikipedia, Wikidata, ORCID, VIAF, ISNI and OCLC. The twelve networks of before keep their order.
- `tools/test_print_social.php`.

### Fixed in review
- A verse highlighted by a link (`:target`) or a note printed its colour wash when the print window's background graphics were on; print now clears it.
- A note in a named group (`<details name>`) could stay closed after printing, because opening a sibling closes it; the group name is set aside while printing and every note's own state is restored afterwards.
- The icon test now also catches an event attribute written with a space before `=`.
- `assets/img/social/README-PACK.txt` gave three different icon totals; it now says 45, the number of files.

### Changed
- The twelve profile icons of before are the new pack's drawings. The LinkedIn and Scribd icons are Font Awesome's (CC BY 4.0), credited on the Sources page with the pack and Hartija.


## 0.10.26

Two pieces of work that waited on a branch while 0.10.21 to 0.10.25 were released: the further books and lexicon additions, and the contents box with WP TOC built in and the PHP 8.4 minimum.

The first books beyond the 66 can be read on the site: 1 Enoch, Jubilees and 1, 2 and 3 Meqabyan of the Ethiopian Orthodox canon, and the Shepherd of Hermas and the Apocalypse of Peter, once read as scripture. Nothing was removed.

### Added
- 1, 2 and 3 Meqabyan at `/bible/1-meqabyan/` to `/bible/3-meqabyan/`, chapter by chapter, in the English translation from Ge'ez made by Wikisource contributors (CC BY-SA 4.0): 7, 21 and 10 chapters. Each book says where the translation comes from, under which licence, and that the church has not authorised it. The pager runs from one book into the next.
- On the book list, the three books are linked in the Ethiopian Orthodox section with their chapter counts; the other prepared books stay marked "Not on the site yet".
- The Ge'ez names of 1 Enoch (መጽሐፈ ሄኖክ, *mätṣḥäfä henok*), Jubilees (መጽሐፈ ኩፋሌ, *mäṣḥafä kufale*) and Zëna Ayhud (ዜና፡ አይሁድ) beside their English names (`geez` and `geez_latin` in `data/canons.json`).
- The structured data gives each book as a `Book` translated from Ge'ez, with its licence, its Wikisource source and each chapter as a `Chapter`.
- 1 Enoch in Richard Laurence's translation of 1883 (public domain), the one Wikisource carries: 105 chapters in Laurence's own numbering, read from the scan on the Internet Archive without his notes (`tools/build_enoch.py`). Laurence has no chapter XI, and the page for it says so.
- Jubilees in R. H. Charles's translation of 1902 (public domain), 50 chapters, read from the scan on the Internet Archive with his notes, chapter summaries and margin dates left out (`tools/build_jubilees.py`).
- The Shepherd of Hermas in J. B. Lightfoot's translation (public domain): its five Visions, twelve Mandates and ten Parables are its chapters, and each paragraph shows its printed reference, such as "3[11]:2" (`tools/build_hermas.py`).
- The Apocalypse of Peter: the full Ethiopic text in seventeen chapters, in J. K. Elliott's translation as printed in Bart D. Ehrman's *Lost Scriptures* (2003), used with the owner's permission, then the Greek Akhmim fragment and the passages the Fathers quote in Andrew Rutherfurd's public-domain translation (`tools/build_apocalypse_peter_ethiopic.py`, `tools/build_apocalypse_peter.py`).
- The deuterocanonical books in the King James Version (public domain, from eBible.org): Tobit, Judith, Wisdom, Sirach, Baruch with the Letter of Jeremiah, 1 and 2 Maccabees, the Additions to Esther and to Daniel, 1 Esdras and the Prayer of Manasseh, and Ezra Sutu'el (4 Ezra) as chapters 3 to 14 of 2 Esdras (`tools/build_kjva.py`).
- Brown-Driver-Briggs on every Hebrew lexicon page that has an article (7,888 Strong's numbers, with the Biblical Aramaic appendix): the full 1906 BDB entry (public domain) with its Hebrew, senses and references, from the Enhanced BDB pages at ericlevy.com, keyed by Strong's number (`tools/fetch_bdb.py`, `tools/build_bdb.py`, `data/lexicon/bdb/`). The TWOT and GK numbers of the electronic edition are left out.
- The Epistle to the Laodiceans in M. R. James's translation (1924), with his introduction (`tools/build_laodiceans.py`).
- The Polyglot Bible of the Creation story (Genesis 1:1 to 2:3 word by word in the Masoretic Hebrew, Samaritan, Ge'ez, Targum Onkelos, Peshitta and Greek), supplied by the owner, linked from the reading and interlinear pages of Genesis 1 and 2 (`assets/pdf/polyglot-creation-story.pdf`, `tbe_polyglot_note()`).
- The Samaritan Pentateuch: the Hebrew interlinear of Genesis to Deuteronomy marks where it reads differently from the Masoretic text, with a button and notes under each verse, as Isaiah does with the Great Isaiah Scroll: 3,300 differences of meaning and 4,535 of spelling. The text is Stefan Schorch's edition in the CACCHT dataset (CC BY-NC 4.0); `tools/build_sp_variants.py` builds `data/sp/`, and `tools/test_sp.php` checks it (Gerizim for Ebal at Deuteronomy 27:4, the longer Genesis 1:14).
- A Samaritan label on the book list: the Samaritans count the five books of the Torah, and the tradition buttons can show them.
- `inc/further.php` (class `TBE_Further`), `data/further/`, `tools/build_meqabyan.py` and `tools/test_further.php`.

### Added: the contents box
- Level-three headings get anchors and appear in the contents, nested under their level-two heading. Level-two anchors are made first and stay exactly as before, so links already shared still work.
- Pages, posts and glossary terms get the same contents box before their first heading once they have three entries, as commentary entries already did (filter `tbe_toc_post_types`).
- `[wp_toc]` and `[auto_toc]` place the contents exactly where they are typed, with WP TOC's attributes: `tags` (default `h2,h3`), `title` (`title=""` hides it), `depth`, `min`, `collapsible`, `collapsed`. A post that has one shows no automatic contents.
- A heading with the class `no-toc` or a `data-no-toc` attribute is left out of the contents.
- The structured data lists each section the box shows as a `WebPageElement` part of the page, with its anchor, following a shortcode's `tags`, `min` and `depth`.
- Every heading gets an anchor, so `[wp_toc tags="h5"]` links work; a deeper heading's own id never moves a level-two anchor.
- `inc/toc.php` and `tools/test_toc.php`.

### Changed: contents box, PHP and the home page
- The home page's lockup sits closer under the header: the hero's top padding is now 1.5 to 2.5rem (was up to 5rem), and the main area adds no space of its own above it.
- When the WP TOC plugin itself is active, the theme leaves posts, pages and the shortcodes to it and keeps it off commentary entries, so only one contents box ever shows.
- The theme requires PHP 8.4 or later, as the owner decided ("Requires PHP: 8.4" in `style.css` and `readme.txt`). WordPress will not activate it on older PHP; a copy already installed keeps working and shows administrators a notice on every admin screen until PHP is upgraded.

## 0.10.25

Starter packs no longer overwrite or trash entries the owner edited. No setting key renamed and no feature removed.

### Changed
- `inc/starter-commentary.php`: `tbe_sync_pack()` now plans first (`tbe_pack_plan()`, built on the pure `tbe_pack_decide()` and `tbe_pack_decide_removed()`). New entries arrive as drafts; an untouched entry updates; an untouched dropped entry goes to the Trash. An edited entry (stored title and body differ from the `tbe_pack_body` fingerprint, or no fingerprint was recorded) is never overwritten and never trashed.
- The two defaults that destroyed owner work are gone: before, an entry was overwritten unless "Keep my edits" was ticked, and a dropped entry was trashed even if edited. The box is now "Do not ask me about newer versions" and only silences the notice for an entry the owner edited.
- `tbe_write_entry()` records `tbe_pack_body`, the fingerprint of the stored body.
- The "Keep imported starter commentary in step" setting keeps its key, `pack_sync`, and its text says what it now does.

### Added
- One grouped admin notice: "Newer version available" and "Removed from the bundle", with a link to the tab.
- On the Starter commentary tab: a dry run of the next sync per entry, "Take the bundled text" or "Keep mine" for each entry that waits (the choice is stored as `tbe_pack_ack` for that version, so a newer one asks again), "Run the sync now", and a log of the last changes (`tbe_pack_log`).
- `tools/test_pack_sync.php`.

### Fixed in review
- "Run the sync now" no longer records a fingerprint for a pack that was never imported, so the first import of such a pack still runs.
- The "Do not ask me about newer versions" box only affects an entry the owner edited. An untouched entry updates or goes to the Trash whether or not the box is ticked.

## 0.10.24

Canon history, after Samuel Davidson, *The Canon of the Bible* (3rd revised ed., New York: Peter Eckler, 1877; Project Gutenberg eBook 30132). No feature removed and no public identifier renamed.

### Added
- `data/commentary/canon-history.json`: a fourth starter pack, `canon-history`, with four entries: `luke-24-44`, `jude-14`, `hebrews-1-3` and `revelation-22-18`. Davidson is quoted exactly with his printed page numbers; scripture is the bundled ESV. The pack's `source` puts Davidson on the Sources page. The pack carries `"manual": true`, which `tbe_autosync_packs()` (`inc/starter-commentary.php`) honours: it is never first-imported by the automatic sync, only from the Starter commentary tab, where the editor picks drafts or published.

### Changed
- `data/canons.json`: the Jewish, Catholic, Orthodox and Ethiopian notes and the deuterocanon introduction carry short additions with page references (Josephus's twenty-two books, Trent in 1546, the Jerusalem synod of 1672, the fluctuating Ethiopic canon).
- `data/commentary/gospels-and-canon.json`: the `2-peter-3-16` entry adds a line citing Davidson pp. 103 and 118 to 120. Davidson's date for 2 Peter is not used.

## 0.10.23

Settings page presentation. No setting renamed, no value changed, no feature removed.

### Changed
- `inc/settings.php`: a header (icon, title, short description, version badge) and a footer; dashicons on the tabs; the tab panel is a card; `tbe_field_check()` draws a switch (`role="switch"`); `tbe_field_number()` draws a range slider with a live value; the layout, contents style and reading bar position selects become cards (`tbe_field_choice()`) posting the same names and values.
- `assets/css/admin.css`, `assets/js/admin.js`: field rows with the label beside the control above 782 px and stacked below it, a scrolling tab bar, focus rings, the live range value. Loaded on the TBE settings page only.
- `inc/error-pages.php`: the two read-only rule boxes on the Error pages tab have accessible names.
- `assets/js/tooltips.js`: a tooltip whose trigger still has keyboard focus stays open (a CodeAnt finding on 0.10.22).

## 0.10.22

WCAG 2.2 AA audit and fixes. No feature removed and no public identifier renamed.

### Fixed
- `assets/css/interlinear.css`: words outside the verse were dimmed with `opacity: 0.8`, which took the muted transliteration to a 3.77:1 contrast (WCAG 1.4.3, 18 nodes on an interlinear page). A dotted frame now marks them and the text keeps its full colour.
- `assets/js/tooltips.js` and `assets/css/components.css`: the tooltip ignored the pointer (`pointer-events: none`) and closed when the pointer left the trigger. It now stays open while the pointer rests on it, and Escape still closes it (WCAG 1.4.13).

### Added
- `tools/axe-audit.js`: an axe-core and Playwright scan of a list of URLs at a given width.
- `tools/test_a11y.php`: guards for both fixes and for removed focus outlines.

## 0.10.21

Mobile-first audit and fixes. No feature removed and no public identifier renamed.

### Fixed
- Long words, addresses and unwrapped images in post text, comments and the commentary dek widened the page on every phone width (scrollWidth 1044 to 1888 on six page types). `assets/css/mobile-first.css` (new, handle `tbe-mobile-first`, loaded last at priority 99) wraps them and caps images at the column.
- Bare tables and code blocks in a post had no scroll box and no keyboard access (`scrollable-region-focusable`). `tbe_content_scroll_regions()` in `inc/enqueue.php` (`the_content`, priority 25, main query only) wraps a bare table in a labelled, focusable group and gives a code block `tabindex="0"`. Texts with the theme's own `tbe-tablewrap` or `tbe-scroll` are left alone.
- Post title and author links, pagination and the audio seek bar take a 24 px minimum target (44 px for pagination on coarse pointers).
- Embeds scale with the column (16:9 for YouTube and Vimeo frames).

### Audit record
Findings, remaining risks and follow-ups are in `UPGRADING.md` under To 0.10.21.

## 0.10.20

### Fixed
- On the home page the menu is centred in the header, above the centred cross and name, instead of sitting on the right beside an empty space where the header lockup had been hidden in 0.10.19. Every other page keeps the lockup on the left and the menu on the right.

## 0.10.19

Two fixes to the home page. Nothing was removed.

### Fixed
- The header no longer repeats the cross and the name on the home page, where the hero carries them; the menu stays where it is (`body:has(.tbe-hero)` in `assets/css/base.css`). Every other page keeps the header lockup.
- The home-page search box has its full width again (up to 32rem); the 0.10.18 lockup grid had shrunk it, cutting off its placeholder.

## 0.10.18

A Manuscripts section and a Strong's lexicon. Nothing was removed.

### Added
- `/manuscripts/` lists twenty-two passages where the Greek manuscripts disagree, most of them verses and words that the King James Version prints and the earliest Greek manuscripts leave out: the long ending of Mark, the woman caught in adultery, Luke 22:43-44, "Father, forgive them", the ending of the Lord's Prayer, the three witnesses of 1 John 5:7, John 5:4, Acts 8:37 and twelve shorter verses, and two readings scribes changed: “today I have begotten you” at Luke 3:22 and “God was manifested” at 1 Timothy 3:16. Each has a page at `/manuscripts/{passage}/`.
- A passage page gives the KJV wording and two modern translations, a table of every early Greek manuscript (up to about AD 400) that survives at the place and whether it has the passage, what four printed Greek editions do, and each manuscript's own text, line by line as on the page, with the verses either side. A page that is lost counts neither way.
- Codex Washingtonianus on ten more passages from the 1912 facsimile, found with `tools/index_facsimiles.py`: Matthew 17:21, 18:11 and 23:14, John 5:4, Luke 17:36, 22:43-44 and 23:17, Mark 7:16, 9:44-46 and 11:26. Where it lacks a passage, the caption says what runs on instead (Luke 17:35 straight to 17:37).
- Codex Bezae on every passage it holds: thirteen more plates from the 1899 facsimile, each found by the caption under it, among them Luke 23:34, where a later hand added “Father, forgive them” under the first scribe’s last line. `tools/index_facsimiles.py` reads the plate captions of the Washingtonianus facsimile into an index of leaves, to find its pages (Bezae’s italic captions defeat the OCR, so its leaves are found by eye).
- Photographs of manuscript pages from public-domain facsimiles on the Internet Archive: Codex Bezae (Cambridge, 1899) at John 7:43-8:4, where the story of the woman begins after 7:52, and at Luke 3:19-23, where the voice says “today I have begotten you”; and Codex Washingtonianus (Sanders, 1912) at John 7:46-8:16, where 7:52 runs straight into 8:12, and at Matthew 6:7-17, the Lord’s Prayer with “for thine is the kingdom”. Entries with an `archive` item and leaf in `data/manuscripts/images.json`; `fetch_manuscript_images.py --skip-commons` fetches only these. The credit under each picture now names its author where known (required for CC BY-SA) and its source.
- Photographs of the manuscript pages where Wikimedia Commons has them, each under "The pages themselves" with a caption, its licence and a link to its Commons page. Mark 16 has three: Vaticanus and Sinaiticus ending at 16:8, and Alexandrinus running on. The list is `data/manuscripts/images.json`, chosen by hand and checked by eye; `tools/fetch_manuscript_images.py` fetches each one, refuses any file that is not public domain, CC0, CC BY or CC BY-SA, and saves a copy no wider than 1200 pixels in `assets/img/manuscripts/`.
- `tools/commons_api.py`, a Wikimedia Commons client for the command line and for the other tools: `search`, `info` (licence, author, size, page; from Commons, or from Magnus Manske's Commons API on Toolforge when Commons refuses) and `download`. It names itself, spaces its requests, honours `Retry-After` and caches every answer.
- "Later manuscripts too" on every passage page: the evidence of the United Bible Societies *Greek New Testament* (its {A} to {D} rating, and the Greek manuscripts on each side, later ones included) and, for the four Matthew passages, of Swanson's *New Testament Greek Manuscripts: Matthew*. Each comes with the page number, a scan of the page and a link to the page in the full book, and a short key to the manuscript numbers. The evidence is in `data/manuscripts/editions.json` and the scans in `assets/img/manuscripts/books/`; the Sources page names both books. Used by the owner's permission.
- A Strong's lexicon at `/lexicon/`: a page for each of the 9,362 Greek and 8,723 Hebrew Strong's numbers (`/lexicon/g3056/`) with the word, transliteration, gloss, part of speech, every sense and its definition (its scripture references linked to the reader), how often the word is used and up to 120 places, each linked to its interlinear chapter. Lists by letter (`/lexicon/greek/alpha/`, `/lexicon/hebrew/aleph/`) and a look-up box (`/lexicon/?n=G3056`).
- Metzger's *Lexical Aids for Students of New Testament Greek*, Part I, at `/lexicon/greek/frequency/`: 967 words in 35 groups from "more than 500 times" down to "10 times", with his meanings and English derivatives, 961 of them linked to their entries; each Greek entry names its Metzger group and links to the page in the scan. Read from the scan by OCR, used by the owner's permission.
- Every Strong's number on the interlinear pages links to its lexicon entry. The book list links to the lexicon, and the Sources page credits it.
- `inc/lexicon.php` (class `TBE_Lexicon`), `data/lexicon/` with its `README.txt`, `tools/build_lexicon.py` (STEPBible's TBESG and TBESH, CC BY 4.0), `tools/build_metzger.py` and `tools/test_lexicon.php`.
- The home page lockup: the broken cross now stands beside "The Bible Exposed" instead of above it, at 1.6 times the letter height, and the pair is centred as one. The name had been wider than its column at full size and sat off centre; it now scales with the screen up to 4.6rem so the pair always fits on one line (`.tbe-hero` in `assets/css/base.css`, a grid on the existing blocks; the template is unchanged).
- The broken cross moves. On the home page it drops into place once with a small bounce, and hovering the cross or the name swings it from its top like a hanging sign while its gold-to-burgundy colour shifts; the small cross in the header and footer tilts on hover. The manuscripts and lexicon pages share the site's hover effects: photographs and page scans lift with a gold glow, manuscript texts and notes light up, lexicon letters lift into a gold or burgundy tile, and list rows take a gold wash. With "reduce motion" set, nothing moves (`assets/css/polish.css`). The apparatus page scans have rounded corners like the photographs.
- Running text is justified, with hyphenation: commentary, the Bible text, lexicon definitions and the prose of the reader pages (`assets/css/polish.css`). Centred lines, headings, lists, tables, the Greek set line by line on the manuscripts pages and any paragraph aligned in the editor keep their alignment.
- Labels, buttons and menus are set in Montserrat (SIL Open Font License, `assets/fonts/Montserrat-Regular.woff2`, a 36 KB Latin subset), with the system fonts behind it, on the site and the login screen. The Sources page credits it under Typefaces.
- A third starter-commentary pack, `gospels-and-canon` (8 entries), after two videos by C. J. Cornthwaite and restated in the site's own words: how Matthew, Luke and John rework Mark (the family that thought Jesus mad, “could not” become “did not”, four tellings of the baptism, Galilee against Jerusalem, Lazarus built from Luke, the temple cleansing moved), Tatian's harmony and Irenaeus's four gospels, and a long essay on how the New Testament came together, filed under 2 Peter 3:15-16. The Sources page names the videos with the other commentary sources.
- A Bible chapter that holds one of the passages shows a short note under its heading, with the count and a link. The book list links to the section.
- `inc/manuscripts.php` (class `TBE_Manuscripts`), `data/manuscripts/passages.json` with its `README.txt`, `tools/build_manuscripts.py` and `tools/test_manuscripts.php`. The data is built from the Center for New Testament Restoration's transcriptions (Alan Bunning, CC BY-SA 4.0), and the English from the public-domain KJV, WEB and BSB on its translation pages. The Sources page credits it, and its Resources list links to it. The structured data names it as a Dataset.

## 0.10.17

The Credits page becomes Sources, and gains a Resources section. Nothing was removed.

### Changed
- The page is at `/sources/`, titled "Sources", and the footer link reads "Sources". The old `/credits/` answers 301 to it. `sources` joins the reserved search bases and the site-link sections.
- A new "Resources" section lists six places to read further: STEP Bible, Sefaria, the ETCBC Dead Sea Scrolls data, Beta maṣāḥǝft, the Ethiopian Orthodox Tewahedo Church and Wikipedia's "Biblical canon".

## 0.10.16

Thematic essays reach the chapters they relate to. Nothing was removed.

### Added
- A "Related essays" strip on a Bible chapter page: published commentary entries filed under no passage (the thematic essays) that share a tag with the notes on that chapter, at most four (`tbe_essays_for_entries()`, `tbe_render_related_essays()` in `inc/commentary.php`). `assets/css/article.css` now loads on chapter pages for its cards.
- Book and chapter introductions already worked (an entry whose passage is a book name, or a chapter with no verse); this release only documents them.

## 0.10.15

Front-end editing for people who may edit. Nothing was renamed or removed.

### Changed
- The site is light only, as the owner decided on 6 November 2026. All dark mode is removed: the switch and the `tbe/theme-toggle` block, `assets/js/theme.js`, the `allow_toggle` setting, the "Night study" scheme and every `data-theme="dark"` and `prefers-color-scheme: dark` rule (login screen and error pages included). A site that had chosen Night study falls back to its custom colours, which start from the Manuscript scheme.

### Added
- `inc/frontend-edit.php`, `assets/js/frontend-edit.js` and `assets/css/frontend-edit.css`. A signed-in user who can edit a commentary note sees an "Edit this note" button on it, and one who can create notes sees "Add a note here" on a Bible chapter. Both open a drawer with the title, the passage and WordPress's own block editor, built from core's `wp-block-editor`, `wp-components`, `wp-block-library`, `wp-format-library` and `wp-api-fetch` packages (no outside library), and save through the core REST API. New notes are saved as drafts, and a Publish button (shown to users who may publish) makes a note public. The scripts load only for those users.
- The "Ask a question" button on a commentary note carries an envelope icon (inline SVG, `.tbe-btn--icon` in `assets/css/article.css`), and the editor button an open-book icon.
- `tbe_store_passage()` in `inc/commentary.php` holds the passage check that the meta box already used; the drawer uses it through `rest_after_insert_tbe_commentary` (request parameter `tbe_passage_text`).

## 0.10.14

The Ethiopian sections take the church's own names and short notes. Nothing was removed.

### Changed
- `data/canons.json`: the Ethiopian books carry the church's names (Sirate Tsion, Tizaz, Gitsew, Abtilis, Dominos, Bengorion) and short notes from the church's pages.
- `assets/fonts/AbyssinicaSIL-Ethiopic.woff2` (Ge'ez script, SIL Open Font License, with its licence file) is registered as the `geez` face in `tbe_font_faces()` and credited under Typefaces. No page uses it yet.
- The Credits page thanks the Ethiopian Orthodox Tewahedo Church, whose site is used with its permission.

## 0.10.13

The canon lists are checked against Wikipedia's "Biblical canon" article (facts only). Nothing was removed.

### Changed
- `data/canons.json`: the deuterocanonical, further Orthodox and Ethiopian sections are corrected and completed, and a new section lists the early Christian writings once read as scripture (1 and 2 Clement, the Didache, Barnabas, the Shepherd of Hermas, the Apocalypse of Peter, 3 Corinthians, Laodiceans), each with the badge "Once read as scripture".
- `inc/canon.php` prints that badge and a short note on each prepared book; `assets/css/reader.css` styles them.
- The Credits page thanks Wikipedia for the canon lists (CC BY-SA 4.0).

## 0.10.12

The docs name the subfolder favicon step. No feature removed.

### Changed
- `readme.txt` and `README.md` say that a site in a subfolder needs a copy of `favicon.ico` at the domain root, because browsers ask for it there and WordPress never sees the request.

## 0.10.11

### Added
- `assets/img/brand/icon-192.png`, `icon-maskable-512.png` (the mark at 80% on the brand red) and `site.webmanifest`, rendered from `favicon.svg`.
- `tbe_brand_icon_tags()` prints the icon tags, now with the manifest, and `theme-color`, on the login screen and the admin as well as the site. The icon tags still print only while no Site Icon is set.
- The error pages and drop-ins carry the mark as their tab icon, as a `data:` address (`tbe_error_icon_link()`), so it shows on any path and in a subfolder install.

### Changed
- `apple-touch-icon.png` is rendered again from `favicon.svg` on a solid background; it had transparent corners.
- `/favicon.ico` answers a list of ETags, a weak one or `*` with a 304, and a HEAD request gets the headers alone. `template_redirect` at priority 0 serves it, since WordPress ends a HEAD request before `do_favicon`.

## 0.10.10

### Changed
- The FTP update steps in `readme.txt` and `UPGRADING.md` send the theme's `.htaccess` files first (the theme folder's, then `tools/.htaccess`), so its private files stay closed to visitors while the rest uploads.
- The FTP update steps do the two renames straight after each other, with the admin closed, and point Nginx sites to the server lines in `README.md`.
- `.claude/skills/theme-docs/SKILL.md` takes the refreshed standard.

## 0.10.9

### Changed
- The theme is licensed under the GNU General Public License, version 3 or later, as the owner decided on 5 November 2026. `style.css` and `readme.txt` name it, and `LICENSE` holds the full, unmodified text. The fonts, texts, data and images keep their own licences and credits.
- `.claude/skills/theme-docs/SKILL.md` gains its Licence section.

## 0.10.8

The single commentary entry gets the pieces a long article needs, in reading order. No sales prompt, no byline: the author stays in the structured data only. Nothing was renamed or removed.

### Added
- A breadcrumb above the title (the site, Commentary, the entry), the same trail as the `BreadcrumbList` in the structured data.
- The excerpt under the title as a dek, then a meta row: published, updated when that is a later day, "Last reviewed" when the new Key points and review box gives a date, and the reading time.
- An "In short" box with the entry's key points, one a line in that box. A `tbe/answer-box` block can carry its own summary and points.
- A contents list of the entry's level-two headings, from three of them up. The headings get ids from their text. Inline by default; a sticky bar that opens on a tap is the other style.
- A notes and sources section: the entry's footnotes move there, with the passage in the ESV, the word-by-word page where there is one, and the Qur'an cross-references. The footnotes also feed the Article `citation`.
- A next step at the end: "Read the passage" in the reader, the Hebrew or Greek word by word, the next entry on the same book, and "Ask a question" when the settings name a page. An optional one-line next step goes before the third section.
- Related entries on the same book as cards, scored by chapter, shared tags and shared sections.
- A FAQ style for Details blocks and a "Questions and answers" pattern. The page's graph gains a `FAQPage` only when those questions are on the page.
- `speakable` on the page, naming the dek and the "In short" box when they are there.
- Tables in an entry scroll on their own on a phone, as a labelled region a keyboard can reach, with the caption in the theme's style.
- Contextual links (`inc/contextual-links.php`): the first mention of a phrase in the shared link map (`data/link-map.json`) links to the page that treats it, once a target and at most once a paragraph, never inside scripture, headings, tables, quotations or links. Scripture cards and glossary tooltips come first. Lines of your own go in the settings.
- A Commentary pages tab under Appearance, TBE, for all of the above.
- `tools/test_article.php` checks the heading ids, the mid-article next step and the contextual links.

### Changed
- On an entry's own page the "Textual variants" title is a level-two heading, so the headings run in order; inside the reader's boxes it stays as it was.
- The passage line, the apparatus, the glossary tooltips and the contextual links all find the entry's body the same way (`tbe_is_entry_body()`): the queried entry, in or out of the classic Loop. On a WordPress that renders the Post Content block outside the Loop they used to be left out, and a contextual link could take "John 3:16" from its scripture card.
- Two answer boxes on one page get headings with ids of their own, and a box that carries its own points counts as speakable.
- A heading id the author set is reserved, so a made id never repeats it. A heading in Hebrew, Greek or Arabic keeps its letters in its id, so its contents link finds it. The reading time counts every word, Hebrew, Greek and Arabic included. "Last reviewed" takes only a real calendar date, and shows the date saved in any time zone.
- A contextual link never takes a chapter and verse, and a ">" inside an attribute no longer splits a tag. The footnotes move to Notes and sources only when that block follows the body in the template, and are read whether WordPress stored them as JSON or as an array.
- Related entries and the next entry read every entry on the book, with their terms from the cache. Ties go to the nearer chapter, then the nearer verse.
## 0.10.7

The theme's documents, brought to one standard. Nothing in the site changed for visitors, and nothing was renamed or removed.

### Added
- `readme.txt`, for site owners in plain words: what the theme does, installing and updating by FTP (with the temporary folder and rename), each settings tab, questions, credits and an upgrade notice.
- `SSOT.md`, the fixed facts and rules: identity (the live folder is `TBE`), purpose, owner decisions with their dates, content counts, addresses, the option, filter, constant and token names that must not change, the credits that must stay, the contributor rules and the release checklist.
- `UPGRADING.md`, the steps for updating a site, one note per version that needs action, and a roadmap (Next, Later, Ideas) with the evidence for each item.
- `.claude/CLAUDE.md` and `.claude/skills/theme-docs/SKILL.md`, the documentation standard the five documents follow. `.gitattributes` marks `/.claude` `export-ignore`.

### Changed
- README.md gains an "At a glance" section (version, requirements, Apache and Nginx, multisite), the boot sequence and a full file map, the settings and their option, the hooks, filters and constants, the commands to test and release, Nginx lines for the `.htaccess` rules, and a performance note. Its file table lists every stylesheet and script, its settings list names the Starter commentary and Error pages tabs, and the ZIP size reads about 21 MB (it said 14). The note that New Testament notes wait for the New Testament text is gone: all 66 books are bundled.
- The theme's `.htaccess` refuses `*.md` in any letter case (`(?i)\.md$`). Dot folders, `.claude/` among them, were refused already. Checked on Apache 2.4: the four Markdown documents, an `x.MD` file, `.claude/`, `.git/config` and `tools/` answer 403; `readme.txt`, the stylesheets and `errors/` answer 200.
- The changelog no longer names other sites, and gains the 0.7.0 and 0.7.1 entries from the history.
- `tools/test_docs.php` checks that the five documents are there, that the version agrees across `style.css`, `functions.php`, `readme.txt`, `CHANGELOG.md`, README.md and UPGRADING.md, that they carry no em dash or contraction, and the `.htaccess` and `.gitattributes` rules. The README title loses its em dash.

## 0.10.6

Fixes from the live logs of thebible.exposed. Nothing was renamed or removed.

- The live theme folder is `TBE`, and 0.10.2 had set the README's `ErrorDocument` paths and the font address in `errors/*.html` to `/wp-content/themes/tbe/`, which answers 404 there. No code names the folder now. The copies in `wp-content/tbe-errors/` and the drop-ins already took it from `get_stylesheet_directory_uri()`, and the Error pages tab builds its lines from `content_url()`; the network check now reads the folder name from the stylesheet directory too (`tbe_theme_folder()`), so `TBE` matches `TBE` on a case-sensitive server. The theme's own `errors/*.html` cannot know the folder, so they name the font relative to `errors/` (`TBE_ERROR_FONT_RELATIVE`, `../assets/fonts/Angel.woff2`); the 503 page the upload guard sends from `errors/` gets the real address on the way out. The README says the folder may be `TBE` and that the `ErrorDocument` lines name the copies in `wp-content/tbe-errors/`, which the Error pages tab gives exactly. `tools/test_error_pages.php` runs with the folder named `TBE` and fails if any code names `themes/tbe/`.
- The owner uploads `style.css` and `functions.php` first, so the new `?ver=` went out before the new asset files were there, and visitors and Googlebot got 404s for the stylesheets, scripts and fonts. Every stylesheet, script, font and brand icon now carries a hash of its own file as its version (`tbe_asset_version()`, xxh3, or crc32b before PHP 8.1; under a millisecond for all of them), with `tbe_enqueue_theme_style()` and `tbe_enqueue_theme_script()`. An address changes only once its file has changed on the server, and it changes whenever the contents do, so a part-written file, a file replaced twice in one second and one uploaded with its old time each get an address of their own. While a file is missing, its handle is an empty one: the stylesheets that depend on it and its inline CSS still load, and no address that answers 404 goes out. The `@font-face` rules moved from the stylesheets into PHP (`tbe_font_faces()`, `tbe_font_face_css()`): each goes inline with the stylesheet that uses it, and to the block editor, at a versioned address, and a font whose file is missing is left out, so the text falls back to the next face in its stack. The font preloads name the same versioned addresses. The brand icons, the social preview image and the JSON-LD logo and image wait for their files too (`tbe_font_preload()`, `tbe_brand_tag()`, `tbe_brand_url()`). In the classic editor, TinyMCE loads `base.css` and `scripture.css` by address; they get their hashes too, and a missing one is left out (`tbe_mce_css()`). The block editor reads the editor styles from disk and puts them inline, so it requests no address. Both editors get the font rules: the block editor through `block_editor_settings_all`, TinyMCE through its `content_style` (`tbe_mce_font_faces()`). The error pages version their font too, with the first 12 characters of its MD5 (`tbe_error_font_version()`), the same on every PHP version so `--check` holds; a new font makes the copies in `wp-content/tbe-errors/` outdated, and the next admin page writes them again. `/favicon.ico`, which cannot carry a version, is cached for a day instead of a week and carries the file's hash as its `ETag`, so a browser holding the same icon gets 304 and a changed one is sent at once; while the file is missing, WordPress answers as it would without the theme.
- `/wp-sitemap.xml` answered the theme's 404. The cause was Settings, Reading, "Search engine visibility": the box was ticked on the live site, so WordPress turned its sitemaps off (the 404), left the sitemap out of `robots.txt` (67 bytes, no `Sitemap:` line) and put `noindex, nofollow` on every page. No filter, route, query trap or `site-links` rule of the theme was involved. `inc/sitemaps.php` keeps WordPress's sitemaps on either way (`tbe_core_sitemaps_enabled()` on `wp_sitemaps_enabled` at priority 1), unless Yoast SEO, Rank Math, All in One SEO, SEOPress or The SEO Framework serves its own (`tbe_plugin_sitemap_url()`). `robots.txt` names the live sitemap once (`tbe_robots_sitemap()`). The box stays as the owner set it; while it is ticked, the dashboard and Appearance, TBE say so (`tbe_search_visibility_notice()`). `add_filter( 'tbe_core_sitemaps', '__return_false' );` turns the sitemaps off.
- Scanner probes rendered the full 74 KB theme 404. `tbe_short_circuit_probe()` now answers them with `Not found.` (10 bytes, `404`, `noindex`, `no-store`) on `parse_request` at priority 0, before the REST API, the query and the template. A probe (`tbe_is_probe()`) is a dot file or folder anywhere in the path (`/.env*`, `/.git*`, `/.aws`); a PHP file, or a backup of one, that is not a WordPress entry point or in `wp-admin/`; or `wp-config`, `phpinfo` or `_environment`, bare or with an extension. `.well-known`, the admin, AJAX, cron, the login screen, REST routes and any path with a real file behind it are never caught.
- `tools/test_assets_sitemaps.php` is new and checks the asset versions and the sitemaps; `tools/test_live_logs.php` checks the probe paths from the logs and the site's own paths; `tools/test_login.php` checks the login stylesheet's version. Checked on WordPress 7.1.4 under PHP's built-in server, with the theme in a folder named `TBE` and "Discourage search engines" ticked: `/wp-sitemap.xml` answers 200, `robots.txt` names it, the probes answer 10 bytes, the site's pages, the REST API, `wp-login.php` and the theme 404 for other paths answer as before, and with `reader.css`, `reader.js` and `SBL_BLit.woff2` taken away the chapter page names none of them.

### Upgrading from 0.10.5
- Upload as before. The asset addresses change once, to file hashes.
- If `.htaccess` has `ErrorDocument` lines that name `/wp-content/themes/tbe/errors/`, replace them with the lines from Appearance, TBE, Error pages, which name `/wp-content/tbe-errors/`.
- Untick Settings, Reading, "Discourage search engines from indexing this site" when the site should be found. WordPress's sitemap stays open either way, and while an SEO plugin serves its own, that one is used.

## 0.10.5

Fixes from the live logs. Nothing was renamed or removed.

- The owner uploads by FTP from a working copy, which puts `.git` and `tools/` on the live server. A new theme `.htaccess` refuses every dot entry (`.well-known` stays open), the `tests`, `tools`, `bin` and `docs` folders and every Markdown file, with a mod_rewrite fallback where mod_alias is missing. `tools/.htaccess` refuses its folder wherever the theme sits.
- `inc/dev-files.php` removes the hidden entries and `tools/` on the first request of any kind after the version changes (`tbe_cleanup_on_version_change()` on `init`). One request runs it, under a lease taken with `add_option()`, renewed once a minute while the walk runs and taken over after five minutes by one compare-and-set UPDATE (`tbe_swap_lock()`). The version is recorded only when nothing is left; an entry that cannot be removed is tried again five minutes later and logged once a day. A local or development site keeps everything, and so does `TBE_KEEP_DOTFILES`.
- Every PHP script in `tools/` exits at once unless PHP runs it from the command line.
- An upload that sent `functions.php` before `inc/` would end every request in a fatal error. `functions.php` now lists its files (`tbe_theme_files()`, and `tbe_theme_support_files()` for the two that other files load), checks every one before any loads, and loads them inside a `try`, so a half-written file is caught too. Visitors get the static 503 page (the site's copy in `wp-content/tbe-errors/`, else the theme's) with `Retry-After: 300`; the log gets one line per problem every ten minutes (`tbe_incomplete_theme()`). A missing file leaves the admin alone; a file that breaks part-way sends the page to the admin too. The login screen, AJAX, cron and the command line never get it (`tbe_incomplete_serves()`).
- `/wp/v2/users` and `/wp/v2/users/<id>` were public. `inc/hardening.php` removes them for visitors who are not logged in (`tbe_hide_rest_users()`); the block editor keeps them. `?author=N` and `?author_name=` go to the home page with a 301 before WordPress's canonical redirect names the account (`tbe_block_author_query()`), and the users sitemap goes.
- XML-RPC answered password guesses. It is now off (`xmlrpc_enabled` false, no methods, no pingback header or RSD link, and `xmlrpc.php` answers 403), unless Jetpack is active or `TBE_ALLOW_XMLRPC` is set (`tbe_xmlrpc_allowed()`).
- The theme does not write the site's `.htaccess`, so the Error pages tab shows the lines to paste for it (`tbe_security_htaccess_snippet()`): "Block xmlrpc.php" (left out while XML-RPC is allowed) and "TBE: deny direct core files", which answers 403 for the PHP files in `wp-includes` (TinyMCE's loader and `ms-files.php` excepted), `wp-settings.php`, `wp-config-sample.php`, `readme.html` and `wp-admin/install.php`. The README gives them too.
- `tools/test_live_logs.php` checks all of the above. Checked on Apache 2.4 with mod_php, with and without mod_alias: every denied path answers 403, and the login screen, the admin, the REST API, TinyMCE's loader, the stylesheets, fonts, error pages and data files answer 200. With a stubbed WordPress, a missing or half-written `inc/` file gives the 503 page and one log line.

### Upgrading from 0.10.4
- Upload the whole theme folder with hidden files shown in the FTP client, so `.htaccess` and `tools/.htaccess` go up. The first page load afterwards removes `.git`, `.gitignore` and `tools/` from the theme folder on the server; add `define( 'TBE_KEEP_DOTFILES', true );` to `wp-config.php` first to keep them.
- Paste the lines from Appearance, TBE, Error pages, "Requests the web server should refuse", into the site's `.htaccess`, after the WordPress section.
- If Jetpack or a mobile app needs XML-RPC and Jetpack is not active, add `define( 'TBE_ALLOW_XMLRPC', true );` to `wp-config.php`.

## 0.10.4

The home page reads as one story, and the error pages are shared properly on a network. Nothing was renamed or removed.

- The home page runs claim, question, evidence, next step: the hero with its tagline and passage search, then "What the commentary finds" (the six latest notes, a heading that read "Latest commentary"), then "Read the text yourself" with the Read the books, Interlinear and Browse commentary buttons, which used to sit in the hero. Each section heading has one line under it (`.tbe-section-lede`). The README sets out each step and its job.
- The links the block templates and parts carry as root paths (`/bible/`, `/commentary/`, `/glossary/`, `/credits/` and their subpages: 16 in the templates and footer, 4 in the header menu) left the site on a subfolder install. `inc/site-links.php` rewrites them on render, in `core/html`, `core/button`, `core/paragraph` and `core/navigation-link` blocks, to the full address under `home_url()`. `tools/test_site_links.php` checks every one at the root and in a subfolder.
- On a phone the site name in the hero ran past the edge of the screen (the page scrolled sideways by 34 pixels at 375). It now scales to fit.
- The header and footer parts were a `<header>` inside the template's `<header>` and a `<footer>` inside its `<footer>`, which gave every page two banner and two contentinfo landmarks. The inner groups are now `<div>`s with the same classes. axe reports no violations on the home page at 1280 and 375 pixels.
- On a network, 0.10.3 let only the main site write or remove the error pages. A theme switch on the main site then deleted the shared files while subsites still ran TBE, and a network whose main site runs another theme never got them. `tbe_error_files_owner()` now also lets the lowest-ID subsite that runs TBE write them while the main site runs another theme (`tbe_error_files_first_theme_site()`), and `tbe_remove_dropins()` keeps them while any other site still runs TBE (`tbe_error_files_in_use_elsewhere()`), so the last site to switch away removes them. Both read the sites 500 at a time. The writer's next admin page also writes the files back when one is missing (`tbe_error_files_missing()`), even when the stamp says they are current. `tools/test_error_pages.php` covers the main site switching away, the single writer and a network past 500 sites.

## 0.10.3

The web server error pages work on a site in a subfolder. Nothing was renamed or removed.

- `tbe_install_dropins()` also writes a copy of each static page (400, 401, 403, 404, 500, 502, 503, 504) into `wp-content/tbe-errors/`, with the site's home address for the links and the real path of the Angel font. The Error pages tab lists them, `tbe_remove_dropins()` deletes them on a theme switch, and `tbe_htaccess_snippet()` points at them. `errors/` stays as the copy for a site at the domain root.
- `tbe_error_page_html()` takes the home address as a third argument (default `/`), so the drop-ins also link to a subfolder home.
- The admin check rewrites the files when the home address or the theme folder changes, as well as after an update (option `tbe_dropins`).
- On a network only the main site writes or removes the files (`tbe_error_files_owner()`), since every site shares `wp-content`; a subsite no longer overwrites the main site's copies.
- When a plugin serves theme files from another host, the pages ask for the Angel font at its full address (`tbe_error_font_url()`).
- `tools/build_error_pages.php --check` fails on a stale page in `errors/`. `tools/test_error_pages.php` covers the copies in a subfolder.

## 0.10.2

The error pages, after a check on a live copy of WordPress. Nothing was renamed or removed.

- A drop-in another theme left behind, marked "Written by the … theme; safe to delete", is now replaced when the theme installs its own. It used to be detected and kept, so a site that switched from another theme went on showing that theme's pages. A file with no such mark is still never touched. The Error pages tab says "written by another theme: press the button to replace it".
- A 504 page (gateway timeout), `errors/504.html`, in the same design as the 502 page, with its own three wordings. The `.htaccess` lines in the tab and the README gain `ErrorDocument 504`.
- The README and the static pages named the theme folder `TBE`. The folder is `tbe` (the install steps say so, and the tab builds its lines from the real folder), so the README's `ErrorDocument` paths and the font address in `errors/*.html` now read `/wp-content/themes/tbe/`. (Corrected in 0.10.6: the live folder is `TBE`, and no file names the folder any more.)
- `tools/test_error_pages.php` checks the 504 page and the replacement of another theme's leftover.

## 0.10.1

The structured data names the author. Nothing visible changes, and nothing was renamed or removed.

- One Person node, `#author` at the site root: "Mohd Elfie Nieshaem Juferi", `url` `https://menj.bio`, `sameAs` `https://menj.bio` (`tbe_ld_author_node()` in `inc/schema.php`). It is added once to every graph. `tbe_ld_person()` now returns a reference to it, so every commentary Article points to it, whoever the WordPress user is; before, each Article embedded the user's display name and author archive.
- `tbe_ld_one_author()` points every `author` in the graph to that Person and gives page nodes (WebPage, ItemPage, CollectionPage, SearchResultsPage and the like) the same reference. The publisher stays the site.
- `tools/test_schema_author.php` checks the Person, the references, one Person per graph and the publisher.
- The front end was searched for wording that presents other sites as related ("sister", "network", "our other site", "family of sites"). There is none to change: the hits are Bible text and the names of social networks.

## 0.10.0

The error pages, checked against the brief for all eight themes. The drop-ins, the static pages, the button and the `.htaccess` lines were already here. Nothing was renamed or removed.

- The installer no longer replaces a drop-in another theme wrote. It used to treat any "Written by the … theme; safe to delete" file as replaceable; now it writes only a missing file or its own, and the Error pages tab says "written by another theme; left alone".
- The Error pages tab tells a current copy from an outdated one ("installed (this theme), outdated"). `tbe_dropin_state()` returns `outdated` when the file differs from what the theme would write now. `TBE_DROPIN_VERSION` is 2, so the first admin page after the update writes the new copies.
- Each write goes to a temporary file and is renamed into place, so WordPress never reads half a drop-in.
- `php-error.php` opens on "Something went wrong" and `db-error.php` on "We cannot reach our database"; the other variants stay and the script still picks one at random.
- Every error page's title tag reads "<page> | The Bible Exposed" (it used " · ") and stays under 60 characters: a variant title over 32 characters falls back to the page's short name (`tbe_error_title_tag()`), in PHP and in the script.
- The drop-ins send `X-Robots-Tag: noindex` beside the robots meta tag.
- The code above the heading takes the rubric red instead of the gold, which fell below 4.5:1 on the light card.
- The 404 page sends `noindex, follow`, and its title reads "Page not found | The Bible Exposed" (it used an en dash).
- `tools/test_error_pages.php`.

## 0.9.0

A login screen in the site's dress. Nothing was renamed or removed.

- `inc/login.php` and `assets/css/login.css` cover every screen wp-login.php serves: log in, lost password, reset, registration and the box shown when a session expires. The broken-cross mark and the name in Angel sit above the form and link home. The card, fields and button take the active colour scheme, custom colours included, and dark mode follows the choice the visitor saved on the site, because `theme.js` loads on the login screen too.
- The stylesheet loads only through `login_enqueue_scripts`, and every rule is scoped to `body.tbe-login` (`tbe-login--interim` in the session box). The title tag reads "Log In | The Bible Exposed", cut to stay under 60 characters.
- WCAG 2.2 AA: field edges and focus rings reach 3:1 or more, text 4.5:1 or more in light and dark, and the links, checkbox and buttons are at least 24px. On phones the button runs the full width of the card.
- A new tab, Appearance → TBE → Login screen, holds a switch (`login_design`, on by default), a logo URL (`login_logo`) and a line above the form (`login_message`).
- While a plugin that styles the login screen is active (LoginPress, Custom Login, Login Logo, Branda, Admin Custom Login, Login Designer, Erident), the theme leaves the screen alone; the `tbe_login_plugin_active` filter adds others. The module builds no login address, so WPS Hide Login keeps moving it.
- The clean brand mark is now `tbe_brandmark_svg()`, used by the `tbe/brandmark` block and the login screen.
- `tools/test_login.php` checks all of this.

## 0.8.2

Two fixes to the search base, from a second code review.

- A page whose address is the base now refuses it, and the fallback candidates are checked the same way, so a page at `/search/` keeps its child paths.
- When `search`, `find` and `search-results` are all taken, the fallback numbers the last (`search-results-2`, `search-results-3` and on) until one is free.
- `tools/test_plugin_features.php` checks both.

## 0.8.1

Fixes to the search base from a code review. Nothing was renamed or removed.

- The list of refused bases also takes the live category and tag bases from Settings → Permalinks and the rewrite slug of every registered post type and taxonomy (`tbe_search_live_slugs()`).
- A base stored before it was refused left the saved rewrite rules on the old base. The option `tbe_search_rules_base` records the base the rules were built with, and `init` flushes once when the base in force differs.
- An array posted for the field made `sanitize_key()` throw a TypeError on PHP 8. The value is checked with `is_string()` first.
- A post type registered on `init` after priority 1 could take the stored base. The late `init` hook now sets `$wp_rewrite->search_base` to the base in force on every load, before any flush, so the rebuilt rules and the search links use it.
- When the chosen base is refused, the fallback is the first free one of `search`, `find` and `search-results` (`tbe_search_fallback_base()`), since a post type or taxonomy may register `search` itself. The notice names the base used.
- `tools/test_plugin_features.php` checks all of these.

## 0.8.0

The features of four plugins, built into the theme. Nothing was renamed or removed.

- Profile links: icons from the Minimalist Social Icons Pack in the footer, set under Appearance → TBE → Profile links. Also the `tbe/social` block and the `[tbe_social]` shortcode.
- Reading progress bar: a new Reading bar tab sets where it shows, the edge, the height and the colours. It is decorative and hidden from screen readers.
- Unlisted posts: an Unlist box in the editor, Quick Edit, Bulk Edit and an Unlisted view. An unlisted entry keeps its address, drops out of every listing, feed, search and sitemap, and is marked noindex. Its state is post meta, so two saves at once cannot undo each other, and a change made by the plugin to its own list is taken over.
- Search addresses: `/?s=term` redirects to `/search/term/`, with the base set under Settings → Permalinks. A base such as `bible`, which the reader's own routes use, is refused and `search` is kept.
- Each of the last three steps aside while its plugin is active.
- `tools/test_plugin_features.php` tests the unlisted filtering and the search redirect.

## 0.7.1

- The site name in the hero stays on one line. Its size follows the space inside the side padding (Angel is about 8em wide), so it fits from 200 pixels up with no sideways scroll.

## 0.7.0

The first version in this repository.

- The ESV reader, the Hebrew and Greek interlinear, the commentary post type with its sections, the glossary, the search and the index, the settings screen under Appearance, and the error pages.
- `data/canons.json` records which tradition counts each book as scripture: Jewish, Protestant, Catholic, Orthodox and Ethiopian. Every book page says who counts it, the book list has a filter that dims the books a tradition does not count, and the deuterocanonical, further Orthodox and Ethiopian books sit below the New Testament as prepared sections, marked "Not on the site yet".

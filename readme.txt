=== TBE ===
Contributors: menj
Tags: blog, one-column, custom-colors, editor-style, full-site-editing, block-styles
Requires at least: 6.7
Tested up to: 7.1
Requires PHP: 8.4
Stable tag: 0.12.1
Template: twentytwentyfive
License: GNU General Public License v3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Child theme of Twenty Twenty-Five, built for one site: The Bible Exposed at thebible.exposed.

== Description ==

TBE turns a WordPress site into a Bible reader with commentary. It carries the whole ESV, the Hebrew Old Testament and the Greek New Testament word by word, and a commentary you write in the block editor, filed under the verses it discusses.

What a visitor gets:

* The 66 books of the ESV, one verse per line, at /bible/.
* A word-by-word Hebrew or Greek page for every chapter, with gloss, transliteration, Strong's number and grammar.
* Commentary boxes under the verses they discuss, with footnotes that pop up on hover.
* A picture over the title of every section, study and book, from museum collections that give their photographs freely, or your own featured image on a commentary entry.
* A glossary, an index of the commentary and a passage search.
* Recorded readings of Genesis 1 (Hebrew) and Matthew 1 (Greek), with each word lit as it is read.
* Christian, Jewish and Samaritan texts for Genesis to Deuteronomy (ESV, JPS 1917 and the Samaritan Hebrew, with what differs explained), and Dead Sea Scroll readings for the whole of Isaiah.
* A lexicon at /lexicon/: every Hebrew and Greek word by its Strong's number, with its meaning, how often it is used and where, and Metzger's list of Greek words by how often they occur. Each Strong's number on the word-by-word pages opens its entry.
* A Manuscripts section at /manuscripts/: thirty-eight places where the Greek manuscripts disagree, many of them passages that the King James Version prints and the earliest Greek manuscripts leave out, such as the long ending of Mark and the woman caught in adultery, with each manuscript's own words line by line.
* Gospel parallels at /parallels/: 366 passages of Matthew, Mark, Luke and John in columns side by side, with how many Greek words each pair shares, and notes on the places where the Gospels change one another or disagree. Each passage can be read in four translations, with the Greek of two Gospels set in line, and saved as a file.
* The crucifixion and the resurrection compared point by point, at /parallels/crucifixion/ and /parallels/resurrection/.
* The manuscripts themselves, at /manuscripts/witnesses/: 31 papyri, codices and Hebrew scrolls, with their dates, where they were found, where they are and what they have at the disputed places.
* Theological Studies at /theological-studies/: twelve subjects in biblical theology, ten of them one page with four questions each, answered from the texts. Biblical Ethics has 20 studies of its own, from the Hebrew Bible to Jesus, Paul and the churches. Prophetology has 20, on the prophet like Moses, the Paraclete, Ishmael and his descendants, prophets and their calling, and the Scrolls of Abraham and Moses. Theology Proper has 8, on the unity of God in the Bible and in the three traditions.
* Worship and Practice at /worship/: 14 studies of prayer, prostration, fasting, food, circumcision, washing, alms and pilgrimage in the Bible, and what Jews, Christians and Muslims made of them.
* Lost books at /lost-books/: 33 writings that the Bible and the Qur'an name and that are lost, found again or not identified.
* Historical Christianity: a timeline of doctrine at /history-of-doctrine/, 19 councils at /councils/, six creeds at /creeds/ and 15 early movements at /early-christian-movements/.
* Patristic Library, at /patristic-library/: 34 early Christian writers, what they believed and where to read them.
* Who wrote the Bible, at /who-wrote-the-bible/: the authorship of all 66 books. The canon of scripture, at /canon-of-scripture/: the ancient lists of books compared. Second Temple Judaism, at /second-temple-judaism/: 20 Jewish writings between the Testaments.
* The Words of Jesus at /words-of-jesus/: every passage in which he speaks, by book and by audience, with his words set apart from the narrator's.
* Verse pages, such as /bible/john/3/16/, and a passage comparison at /compare/: the ESV beside the King James Version, the American Standard Version and the World English Bible, with ways to cite, print and share.
* A concordance at /concordance/ with filters for the grammar of the Hebrew and Greek, and word frequency by book and chapter at /word-frequency/.
* A Biblical Atlas at /atlas/: 1,210 places on three maps, how sure each site is, and seven journeys.
* A Genealogy Explorer at /genealogy/: 2,029 people, how any two are related, and the two family lines of Jesus.
* Ten reading plans at /reading-plans/, each a short course of passages on one question.
* A notebook for readers at /notebook/: saved pages and verses, notes and collections, kept in the reader's own browser, without an account. A collection can be shared by a link.
* A Knowledge Graph at /graph/: how people, places, passages, studies and events are joined.
* A read-only research API with its handbook at /research-api/: names, places, families, dates and links as JSON.
* A Bible Chronology at /chronology/: the ages of Genesis in three texts, the reigns of the kings, and dated events.
* A Biblical Encyclopedia at /encyclopedia/: 4,188 people, places, peoples and feasts, with every verse that names them.
* An evidence database at /evidence/: 25 propositions about the Bible, each with the passages that support it, qualify it or appear to conflict with it, and an index of every question the studies answer at /questions/.
* A database of biblical difficulties at /difficulties/: 49 places where two passages do not seem to agree, with both sides of each question.
* The Messianic prophecies at /prophecies/: 32 passages of the Old Testament, each in its own setting, in the New Testament, and as Jewish, Christian, Muslim and critical readers understand it.
* Eighteen verses of the Old Testament compared in the Hebrew, Samaritan, Greek and Dead Sea texts, at /manuscripts/hebrew/.
* Commentary notes marked by type, such as textual or historical, with separate labels for the strength of the evidence and how widely a reading is held.
* Two subject hubs: Peccatism at /peccatism/, on sin and responsibility, and Saviourism at /saviourism/, on salvation and atonement, with 32 studies that give the passages, the words, the different readings, their history and the sources.
* Three colour schemes, or your own colours. The site is light only.

The theme is made for thebible.exposed and is not meant for other sites.

== Installation ==

1. Install Twenty Twenty-Five first, and keep it. TBE does not work without it.
2. If you use FTP, turn on "show hidden files" in your FTP program first (in FileZilla: Server, Force showing hidden files), so the .htaccess files go up with the rest.
3. Upload the theme folder to wp-content/themes/. Name it TBE, as on the live site.
4. Activate TBE under Appearance, Themes.
5. Go to Settings, Permalinks and press Save once. Do not use "Plain" permalinks.
6. Optional: the theme can fetch ESV text live from Crossway as a fallback. That needs an ESV API token in the site's configuration file; ask your developer, or see README.md.

On activation the theme publishes its starter commentary and adds 13 glossary terms as drafts for you to check.

== Updating ==

1. Turn on "show hidden files" in your FTP program.
2. Upload the new version to a temporary folder next to the old one, for example wp-content/themes/TBE-new. Send its .htaccess files first: the one at the top of the folder, then the one in tools. On Apache they close the theme's private files to visitors while the rest arrives. On Nginx, which ignores them, add the server lines from README.md before the first FTP update.
3. When every file is up, rename the old folder (for example to TBE-old) and, straight after, rename TBE-new to TBE. The site switches over in a moment. Keep the admin closed from before the first rename until the second is done: while no folder is named TBE, an admin page can switch the site to another theme.
4. Open any admin screen once. The theme refreshes its error pages and settles in.
5. Read UPGRADING.md in the theme folder for anything a version asks you to do by hand. Delete TBE-old when all is well.

The temporary folder and rename is the safe way. Uploading straight over the old folder is riskier. While other theme files are still missing, visitors see a short "back shortly" page and you can still log in. But functions.php holds that safety check itself, so while functions.php is half written, the theme cannot show that page: visitors get a plain PHP error from the server instead. If you do upload over the old folder, send functions.php last.

Never upload a fresh copy of WordPress itself without the site's wp-config.php in place, or the site starts its installer.

== Settings ==

Everything lives under Appearance, TBE:

* General: the tagline, structured data and whether starter commentary follows theme updates.
* Appearance: the colour scheme, or your own colours.
* Reader and commentary: text size, verse numbers and section names.
* Commentary pages: the contents list (in the page, or a bar that stays at the top), the "In short" box, the next step at the end, related entries, an optional "Ask a question" page, and links from known phrases to the pages that treat them.
* Citations lets readers copy a reference in one of 21 styles or download it in six formats. Choose which articles show the box and whether to count activity. The box appears on posts and commentary entries; counting starts off.
* Closing marks lets you choose a symbol or image for the end of an article, its position and the entries to skip. You can hide the mark on an individual entry. Off until you turn it on.
* Text: justified text with hyphenation for posts, pages and commentary, ragged on phones unless you choose otherwise, and two finishing touches (no short word alone on a last line, thin spaces around dashes).
* Notes: text written ((between double brackets)) becomes a numbered note, listed after the text or in Notes and sources, with the note shown when a reader points at its number.
* Link previews: a short preview of a Wikipedia article when a reader hovers over or taps a link to it.
* Reading bar: the thin bar that shows how far down a page you are.
* Profile links: the addresses of the site's social profiles, shown in the footer.
* Post order: which kinds of post you can put in your own order within a category, tag or section, and whether a newly published post goes first or last.
* ESV and licence: the token status, the live fallback and the copyright line.
* Login screen: the site's look on the login page.
* Starter commentary: import the ready-made notes again, as drafts.
* Error pages: the site's own pages for errors, and lines to paste into .htaccess.

== Putting posts in your own order ==

A category, tag or section page lists its posts newest first. To choose the order yourself:

1. Under Appearance, TBE, Post order, tick the kind of post and the kind of term, for example Commentary and Sections, and save.
2. Open the Reorder screen in that post type's menu (Commentary, Reorder) and choose a term.
3. Drag the cards into order. You can also use the arrows on each card, type a position number, or tick several cards and move them together.
4. Switch on "Use this order on the site" and click Save order.

The order stays off until you switch it on, so you can prepare it first. A post you publish later joins the order at the end, or at the start if you choose that under Post order. "Start again" puts the posts back newest first or A to Z. The previous and next links at the foot of a post follow the order when they keep to the same term.

== Citations and closing marks ==

A citation box appears at the end of posts and commentary entries. Closing marks start off. Change either, and the content types, under Appearance, TBE.

To choose the position yourself, insert the Citation or Closing mark block. For numbered references, use inline citations and put a bibliography at the end. In the Citations tab you can choose the formats readers see and the files they can download.

If you previously used separate plugins for these features, deactivate them after updating the theme. Open Appearance, TBE and check both tabs before removing any old files. The theme can read the earlier blocks and shortcodes.

== Notes, text and the login address ==

To add a note, write it in double brackets where it belongs: "added later ((The oldest copies omit it.))". It gets a number, and the note is listed at the end. ((ref:1)) repeats the first note.

Justified text is on for posts, pages and commentary entries. Scripture and the Greek and Hebrew are never justified. Change it under Appearance, TBE, Text.

Under Appearance, TBE, Login screen you can set a private login address, such as /enter-here/. The login form then answers there only. Bookmark it. If it is lost, add define( 'TBE_LOGIN_ADDRESS_OFF', true ); to wp-config.php.

== Writing commentary ==

Go to Commentary, Add New. Type the passage (for example John 1:1-18), pick one or more sections, and write. The note shows under the first verse of the passage, with a mark beside the verse.

A passage with no verses, such as John 3, makes a chapter introduction. A book name alone, such as John, makes a book introduction.

Each entry's own page shows, in order: the breadcrumb, the title, the excerpt under it, the dates and reading time, the "In short" box, the contents, the text, the notes and sources, the next step and related entries on the same book. Fill the Key points and review box beside the editor for the "In short" list and the "Last reviewed" date. An entry with three or more sections gets a contents list, with sub-sections (level-three headings) nested under their section. Pages, posts and glossary terms get one too. To put it somewhere else, type [wp_toc] where it should go; to leave a heading out, add no-toc under Advanced, Additional CSS class(es).

For questions and answers, insert the "Questions and answers" pattern: each question is a Details block in the FAQ style. Search engines are told about the questions only when they are on the page.

== Search engines ==

If Settings, Reading, "Discourage search engines from indexing this site" is ticked, every page tells search engines to stay away. The dashboard reminds you while it is ticked. Untick it when the site should be found. WordPress's own sitemap at /wp-sitemap.xml stays open either way. While an SEO plugin serves its own sitemap, the sitemap is at the plugin's address instead.

== Frequently Asked Questions ==

= /bible/ shows "page not found". =
Go to Settings, Permalinks and press Save.

= Can I use an SEO plugin? =
Yes. While Yoast SEO, Rank Math, All in One SEO, SEOPress or The SEO Framework serves a sitemap, the theme uses that one.

= Where do the error pages come from? =
Appearance, TBE, Error pages writes them into wp-content, and gives you a few lines to paste into the site's .htaccess file so the web server uses them too.

= A visitor saw "Back shortly" during an update. =
That is the theme waiting for the rest of its files. It goes away by itself once the upload finishes.

= I used the ReOrder Posts within Categories plugin. Do I lose my orders? =
No. The theme reads the orders the plugin saved, and the update takes over its choices. Deactivate the plugin after updating: while it is active, the theme leaves the ordering to it.

= What are Peccatism and Saviourism? =
The site's names for the study of sin and the study of salvation, which universities call hamartiology and soteriology. The studies were written for the site; a test checks every scripture quotation in them against the ESV the theme carries. They are drafts for you to read: change them in data/hubs/.

= Where do the notes on the Gospel parallels come from? =
They were written for the site and quote only the ESV the theme carries; a test checks every quotation word for word. Each gives the usual defence as well. They are drafts for you to read: change them in data/gospels/notes.json.

= Can I turn the reading bar or the login design off? =
Yes, on the Reading bar and Login screen tabs.

= My site is in a subfolder. Where does the browser icon go? =

Browsers ask for /favicon.ico at the top of the domain, such as example.com/favicon.ico, even when the site lives in example.com/blog/. WordPress never sees that request, so put a copy of the theme's favicon.ico in the domain root folder. The icon tags in each page cover the pages either way. If you have set a Site Icon, put that icon there, converted to an ICO file named favicon.ico, instead.

== Page speed ==

Appearance > Web Vitals measures how quickly pages load and respond for your readers. It is off until you tick the box. No cookie, network address or account is stored, signed-in people are not measured, and figures are deleted after 90 days.

== Credits ==

* web-vitals by Google (Apache License 2.0) measures page speed.
* Prism by Lea Verou (MIT licence) colours the code on the research API page.
TBE is distributed under the GNU General Public License v3 or later. The full text is in the LICENSE file.

* The ESV text is copyright Crossway, used by permission. The copyright line in the footer is set under ESV and licence.
* The Hebrew and Greek word-by-word data is from STEPBible (www.STEPBible.org), CC BY 4.0, based on work at Tyndale House Cambridge.
* The JPS 1917 translation is in the public domain and comes through Sefaria.
* The Dead Sea Scroll comparison is built from the CACCHT project's data (ETCBC, after Martin Abegg), CC BY-NC 4.0.
* The King James Version (1769), the American Standard Version (1901), the World English Bible Updated (2020), the Berean Standard Bible (2023), the Revised Version (1885), Young's Literal Translation (1898), the Darby Translation (1890), the Webster Bible (1833) and the Bible in Basic English (1949) are in the public domain, as eBible.org lists them, and come from eBible.org. World English Bible is a trademark of eBible.org; the text is unchanged. In the United Kingdom the Crown holds the right to print the King James Version.
* The Manuscripts pages are built from the transcriptions of the early Greek manuscripts by Alan Bunning and the Center for New Testament Restoration, CC BY-SA 4.0, and share that licence. Their English wording is from the public-domain KJV, World English Bible and Berean Standard Bible. The lexicon's definitions are from STEP Bible's brief lexicons (CC BY 4.0), and its Greek frequency list from Bruce M. Metzger's Lexical Aids for Students of New Testament Greek. The manuscript photographs come from Wikimedia Commons, each credited under the picture. The evidence of later manuscripts comes from the United Bible Societies Greek New Testament and from Reuben J. Swanson's New Testament Greek Manuscripts: Matthew, used by the owner's permission. 1 and 2 Clement, the Didache and Barnabas (J. B. Lightfoot), 3 Corinthians (M. R. James) and 3 and 4 Maccabees and Psalm 151 (Brenton, 1844) are public-domain translations.
* The text of 1, 2 and 3 Meqabyan is the English translation from Ge'ez made by Wikisource contributors, CC BY-SA 4.0, and shares that licence. 1 Enoch (Richard Laurence, 1883), Jubilees (R. H. Charles, 1902), the Shepherd of Hermas (J. B. Lightfoot, 1891) and the Greek Apocalypse of Peter (Andrew Rutherfurd, 1896) are public-domain translations. The Ethiopic Apocalypse of Peter is J. K. Elliott's translation as printed in Bart D. Ehrman's Lost Scriptures (Oxford University Press, 2003), used by the owner's permission.
* The Septuagint is Sir Lancelot Brenton's Greek text and English translation (1844), public domain, from eBible.org.
* The deuterocanonical books, Ezra Sutu'el and 5 and 6 Ezra are the King James Version with the Apocrypha (1769), public domain, from eBible.org. The passage the KJV lacks in Ezra Sutu'el, 2 Esdras 7:36-105, is the English Revised Version Apocrypha (1895), public domain, from eBible.org.
* The Brown-Driver-Briggs articles are the 1906 Clarendon Press lexicon (public domain), as set out in the Enhanced Brown-Driver-Briggs pages at ericlevy.com.
* The Samaritan Pentateuch comparison is built from the CACCHT dataset of Stefan Schorch's edition (Christian Canu Højgaard, Martijn Naaijer and Stefan Schorch), CC BY-NC 4.0, and shares that licence.
* Fonts: SBL BibLit, SBL Hebrew and SBL Greek under the SBL and Tiro Typeworks licence; Angel, freeware by JuliaL; Noto Naskh Arabic, Abyssinica SIL, EB Garamond and Montserrat under the SIL Open Font License.
* Profile icons: the Minimalist Social and Platform Icons Pack, GPL; the LinkedIn and Scribd icons by Font Awesome, CC BY 4.0.
* Print styles: after the Hartija CSS Print Framework by Vladimir Carrer, MIT.
* Lightbox: Lightbox2 by Lokesh Dhakar, MIT.
* Link previews: the preview script by the Wikimedia Foundation and contributors, MIT.
* The pictures over the titles: photographs of works in The Metropolitan Museum of Art and The Cleveland Museum of Art, CC0.
* The atlas: Bible Geocoding data by OpenBible.info, CC BY 4.0, with some positions from OpenStreetMap, © OpenStreetMap contributors, ODbL; coasts and rivers from Natural Earth, public domain.
* Post order: after the ReOrder Posts within Categories plugin by Aurovrata V. and its contributors, GPL.

== Changelog ==

= 0.12.1 =
* The Diatessaron has all fifty-five of its sections. Section XXXIII, which had run into Section XXXII with its first lines missing, stands on its own and reads in full.

= 0.12.0 =
* Ten reading plans, at /reading-plans/: 83 short readings, each with one thing to look for.
* A notebook for every reader, at /notebook/. Save a chapter, a verse, a study or an article, add a note and put pages together in collections. There is no account: the notebook stays in the reader's own browser.
* A collection can be shared by a link that holds the list itself. The site never receives it.
* The header no longer touches the edge of the screen on phones.

= 0.11.2 =
* The Epistle to the Laodiceans shows its Latin beside the English, verse by verse, with buttons for Latin only or English only.

= 0.11.1 =
* More on Paul’s missing letters to Corinth and Laodicea, on the Lost Books page.

= 0.11.0 =
* Easier reading: the chapter tools fold into one bar, the header returns when you scroll up, a button takes you back to the top, and the phone menu holds every part of the site.
* New: press / to jump to a passage, a person or a study; mark the words that differ between translations; see where a chapter has notes; measure page speed (Appearance > Web Vitals, off until you turn it on).
* Fixed: translations take their columns, printing no longer leaves wide gaps, wide tables show that they scroll, and Hebrew verse numbers sit on the right.
* "Index of commentary" is now "Commentary by passage".

= 0.10.87 =
* More on the Second Temple page: books written in another's name, and what the label "rewritten Bible" assumes. The canon page notes that Esther is missing from the Dead Sea Scrolls.

= 0.10.86 =
* More on the Jewish writings between the Testaments: the "silent years" answered, Judith added, and new notes on 1 Enoch, the name Apocrypha and the doubts about Esther.

= 0.10.85 =
* The books outside the canon are numbered and linked like the others. The Testament of Abraham now has verse numbers (one to a sentence, the site's own), verses that had run together in 1 Enoch are separated, and references such as "Jubilees 4:17" or "4 Ezra 7:28" in commentary become links.

= 0.10.84 =
* A new look for the type and the notes. The site is set in EB Garamond, with slightly warmer colours and larger text.
* Note numbers are easier to tap. Notes show in the margin on wide screens, and on a slip at the foot of a phone. Each note's way back quotes the words you were reading.
* Verses with commentary are marked with half brackets. Links, scripture references, glossary words and quotations have their own clear styles.

= 0.10.83 =
* Six more translations to compare: the Berean Standard Bible, the Revised Version, Young's Literal Translation, Darby, Webster and the Bible in Basic English.

= 0.10.82 =
* Development tools updated. Nothing changes on the site.

= 0.10.81 =
* The Torah (Genesis to Deuteronomy) opens in the Samaritan Hebrew. A button puts the Samaritan text beside the ESV, and the ESV and the Jewish text are one click away. Your choice is remembered.

= 0.10.80 =
* The Diatessaron, Tatian's single Gospel made from the four, can be read in full (Hope W. Hogg's translation from the Arabic), with a background page on how the Syriac-speaking churches used it and why it was suppressed.
= 0.10.79 =
* The sections of the home page are all as wide as the header and the commentary cards.

= 0.10.78 =
* A Knowledge Graph, at /graph/: choose a name, a passage or a subject and see the names, studies, councils, writers and events that meet in the same verses.
* A research API, with its handbook at /research-api/: the data behind the study tools as JSON. It only reads, needs no key, and names the licence of each answer.
* A switch for the API on the General tab.

= 0.10.77 =
* A Biblical Atlas, at /atlas/: 1,210 places on three maps, with their modern names and how sure each site is, and seven journeys from Abraham to Paul.
* A Genealogy Explorer, at /genealogy/: search a person, see how two people are related, and compare the two family lines of Jesus.
* A Bible Chronology, at /chronology/: the ages of Genesis in the Hebrew, Samaritan and Greek texts, the reigns of the kings, and 39 events with a date.
* A small map on the encyclopedia page of a place, and a link to the family on that of a person.

= 0.10.76 =
* A picture over the title of each section, study and book, and on the tiles of the home page: 48 works from the Metropolitan Museum of Art and the Cleveland Museum of Art, each with a caption and its credit.
* A commentary entry with its own featured image shows that image.
* A shared link carries the picture of its page.
* A switch for the pictures on the Appearance tab.

= 0.10.75 =
* Who wrote the Bible, at /who-wrote-the-bible/: what each book says of its author, what tradition says, the evidence, and what scholars hold.
* The canon of scripture, at /canon-of-scripture/: 23 steps in the making of the list, and two tables that compare the lists book by book.
* Second Temple Judaism, at /second-temple-judaism/: 21 writings and why they matter for the Bible.
* The five Ethiopian books not yet on the site now say where they have been published.

= 0.10.74 =
* Patristic Library, at /patristic-library/: 34 writers from Clement of Rome to John of Damascus. Each page has the life, what the writer says of God, Christ and scripture, a quotation, and links to free English texts.

= 0.10.73 =
* History of Christian doctrine, at /history-of-doctrine/: a timeline of 34 entries from Paul to 1870, with the words of the writers.
* Councils, at /councils/: 19 councils, what each decided, and which churches accept it.
* Creeds, at /creeds/: the texts of six creeds and a table that sets them side by side.
* Early Christian movements, at /early-christian-movements/: 15 groups, what they taught and how we know.

= 0.10.72 =
* Worship and Practice, at /worship/: 14 studies, among them prostration, the hours and direction of prayer, fasting, pork, blood, wine and circumcision, with a table that compares the practices.
* Theology Proper has 8 studies on the unity of God: the Shema, other gods, images, what worship means, to whom Jesus prayed, and whether Jews, Christians and Muslims worship the same God.
* Lost books, at /lost-books/: 33 writings such as the Book of Jashar, the Book of the Wars of the LORD and the letter from Laodicea, with what is known of each.
* A study of the Scrolls of Abraham and Moses weighs each book that has been proposed, and the book list gives the case for and against each.
* Some studies link to pages on other sites, with the kind of site named.

= 0.10.71 =
* Messianic prophecies, at /prophecies/: 32 passages such as Isaiah 7:14, Isaiah 53, Psalm 22 and Daniel 9. Each page gives the passage in its own time, what the New Testament does with it, how it has been read, the text and its translation, and an assessment.
* Prophetology has 19 studies: the prophet like Moses, the Paraclete, Ishmael and his descendants, and how prophets are called and tested.
* Bible chapters, verse pages and the search list the new pages.

= 0.10.70 =
* The crucifixion and the resurrection, point by point: what each writer says, where they differ, the proposed harmonies and the critical responses.
* The Gospel parallels can be read in the ESV, the King James Version, the American Standard Version and the World English Bible.
* The Greek of any two Gospels in line, word by word, with the longest runs of the same words in the same order.
* Save a passage or a comparison as a spreadsheet or plain text, or print it.
* The manuscripts themselves, at /manuscripts/witnesses/: 31 papyri, codices and Hebrew scrolls, with their dates, history and places.

= 0.10.69 =
* Biblical difficulties, at /difficulties/: 49 places where two passages do not seem to agree, with the proposed harmonies, the critical responses, the manuscripts and an assessment.
* Sixteen more places in the Manuscripts section, such as John 1:18, Jesus Barabbas, "nor the Son" in Matthew 24:36 and Jude 5, each with the reasons for and against the readings.
* The Old Testament in four ancient texts: eighteen verses where the Hebrew, the Samaritan, the Greek and the Dead Sea Scrolls differ, such as Deuteronomy 32:8 and Psalm 22:16.
* Every page on a variant lists the studies and notes that read its verses.

= 0.10.68 =
* A concordance, at /concordance/: every place a Hebrew or Greek word is used, found by its meaning, Strong's number or spelling, with filters for its grammar.
* Word frequency, at /word-frequency/: which words a testament, a book or a chapter uses most, and which stand out there.
* A Biblical Encyclopedia, at /encyclopedia/: 4,188 people, places, peoples and feasts from A to Z, with their verses, family and names in Hebrew and Greek.
* Search the King James Version, the American Standard Version and the World English Bible, or all four translations at once to see where they differ.
* A verse page lists the people and places it names.
* A page of Codex Sinaiticus in Tischendorf's edition on the Septuagint page.

= 0.10.67 =
* Every verse and passage has its own page, such as /bible/john/3/16/: the translations, the Hebrew or Greek, the notes and studies that read it, and how to cite it.
* Compare passages, at /compare/: one passage in several translations, or up to four passages side by side. Share the address, print it or save it as a PDF.
* Three more English translations: the King James Version, the American Standard Version and the World English Bible.
* Make a picture of a verse to share, in a translation that is in the public domain.
* The citation box offers SBL style.
* Pictures of Codex Alexandrinus and the Great Isaiah Scroll on the pages about them, each with its source.

= 0.10.66 =
* Genesis to Deuteronomy have a Samaritan view: the Samaritan Hebrew beside the ESV, with the words that differ marked and explained.
* Fixed: in thirteen chapters the word-by-word page compared some verses with the wrong Samaritan verse and showed differences that do not exist.

= 0.10.65 =
* The evidence database, at /evidence/: 25 propositions, each with the passages for it, those that qualify it and those that appear to conflict with it, the Hebrew and Greek words, the variants, the different readings, an assessment and the sources. A summary can be copied with one button.
* The questions index, at /questions/: all 92 questions and studies in one list.
* Choose a subject, a book, or how strong the evidence is, in both lists, and share the address of what you found.
* Commentary notes have types, such as textual, historical or comparative. In the editor you can also say how strong the evidence is and how widely the reading is held.

= 0.10.64 =
* Biblical Ethics has 20 studies: the Hebrew Bible, the Judaism of the time, the Sermon on the Mount, the kingdom of God, love of enemies, forgiveness, wealth, the law of Moses, Paul, conduct and salvation, slavery, war and the state. Each quotes its passages and gives the different readings, their history, an assessment and the sources.
* The Words of Jesus, at /words-of-jesus/: 437 passages in the Gospels, Acts, Paul's letters and Revelation. Choose a book, whom he is speaking to or how many Gospels have the passage, or search only what he says. Notes mark the places where the speaker or the text is in question.
* Links on the home page, in the footer, on Bible chapters and on the search page.

= 0.10.63 =
* Theological Studies, at /theological-studies/: twelve subjects in biblical theology. Ten are new pages, from God, Christ and the Spirit to law, prophets and the last things. Each asks four questions and answers them with the passages, the main readings, an assessment and the sources. Peccatism and Saviourism are the other two.
* "Studies" in the menu, and links on the home page and in the footer. Bible chapters and the search page list the new questions.

= 0.10.62 =
* Two subject hubs. Peccatism, at /peccatism/, studies sin in 13 pages; Saviourism, at /saviourism/, studies salvation in 19. Each study quotes its passages, explains the Hebrew and Greek words, sets the different readings side by side with their history, gives the site's assessment and lists its sources.
* The address /saviorism/ goes to /saviourism/.
* Bible chapters list the studies that read them, and the search page finds the studies.
* Fixed: a scripture reference at the start of a sentence was sometimes left without its link.

= 0.10.61 =
* Live editing for signed-in editors, without the dashboard. On a Bible chapter, select a block of verses to highlight it in one of four colours, to keep a private note on it, seen only by you, or to start a commentary note in the drawer. A private note can be edited, deleted or made public as a commentary draft, and each commentary note has a pencil that opens it in the drawer.
* On the home page, a "New article" form saves a post as a draft or publishes it, with its tags in lower case, six at most.
* Keyboard shortcuts for both; press ? on the page for the list. All three can be turned off under Appearance, TBE, Live editing.
* No page shows the owner's name or an account's name any more: citations, feeds and embeds name the site, posts no longer say "Written by", and author archives go to the home page. The structured data is unchanged.
* Fixed: the drawer opened a saved note with its passage empty, and saving it there cleared the passage.

= 0.10.60 =
* Three new notes in "The text examined": the sons of God in Deuteronomy 32:8, "pierced" or "like a lion" in Psalm 22:16, and Jesus Barabbas in Matthew 27:16-17.
* The Gospel parallels no longer suggest that a count of shared words shows that one Gospel copied another.

= 0.10.59 =
* Three new notes on the canon and the text, ready to import from the Starter commentary tab: the Armenian canon lists, Biblia Hebraica Quinta at Jeremiah 23:3, and the Lord Hailes story.

= 0.10.58 =
* The Gospel parallels notes no longer print "The defence" under each note.

= 0.10.57 =
* The home page has a row of popular passages and a Listen strip with the recorded readings.

= 0.10.56 =
* Home page cards and search use the scheme's colours, and reduced motion also stops movement on keyboard focus.

= 0.10.55 =
* The home page has a short note on how the site reads the text: critically, manuscripts first, with proposals labelled as such.

= 0.10.54 =
* A new home page: a warm band with a larger search box, a "Start reading today" panel of quick links, and a grid of ways to study (books, interlinear, commentary, lexicon, manuscripts, Gospel parallels, Septuagint, index).

= 0.10.53 =
* Every commentary entry and site update post has tags: lower case, chosen for search, six at most.

= 0.10.52 =
* Justified text, inline notes, Wikipedia link previews and a private login address are now part of TBE, under Appearance, TBE. Your earlier notes and login address keep working.

= 0.10.51 =
* A security check on every change to the theme's code: it fails when GitHub reports an open security alert. Nothing changes on the site.

= 0.10.50 =
* Citations, bibliographies and closing marks are part of TBE. Citation boxes appear on posts and commentary entries; closing marks are off until you turn them on. Earlier content keeps working.

= 0.10.49 =
* Gospel parallels at /parallels/: the four Gospels side by side, passage by passage, with the Greek words they share and seventeen notes on where they disagree. Each Gospel chapter links to its passages.
* The sitemap's browser view follows your colour scheme, and a stricter test keeps every stylesheet of the theme light only.

= 0.10.48 =
* Put the posts of a category, tag or section in your own order, by dragging them on a Reorder screen. This replaces the ReOrder Posts within Categories plugin and keeps its orders.

= 0.10.47 =
* The browser view of the sitemap and the update progress page are light only, like the rest of the site.

= 0.10.46 =
* Pictures open enlarged over the page: images in posts, pages and commentary, the manuscript pages and scans, and the Which Bible? graphic. Arrows step through a set, Escape closes.

= 0.10.45 =
* "The text examined" grows from 92 to 267 notes, with three new themes: the patriarchs and prophets, the church and its teaching, and the law in the New Testament.

= 0.10.44 =
* A fifth starter commentary pack, "The text examined": 92 notes on who wrote the Torah, how God is described, the numbers and dates, the law, the Gospels compared, the sayings of Jesus and who Jesus is said to be. Each quotes the passages it discusses. Imported by hand from the Starter commentary tab.

= 0.10.43 =
* Pages and Posts put to use: the update drafts an About page, a guide to the site, a contact page and a privacy policy, and six "Site updates" posts on what the site offers. All are drafts to read and publish. Published posts appear on the site map.

= 0.10.42 =
* Faster first paint: the theme's stylesheets load as one file instead of six.

= 0.10.41 =
* Faster pages: the theme's stylesheets and scripts are cached by the browser for a year and sent compressed, and WordPress's emoji script is no longer loaded. Google Analytics no longer shows as a security warning in the browser.

= 0.10.40 =
* A site map at /sitemap/ in the theme's style: the whole site by subject, with jump links. The XML sitemap now lists the Bible chapters, the lexicon, the Septuagint and the other reader pages, and shows in a browser in the theme's colours.

= 0.10.39 =
* Search engines: every page has a unique title, a description, one canonical address and sharing tags, after Google's SEO Starter Guide. Search results, missing pages and date lists stay out of the index. With Rank Math active, Rank Math decides, and the theme fills only what it leaves empty and the reader pages it cannot know.

= 0.10.38 =
* Development: coding standards, a PHPUnit run of every self-test, JavaScript and CSS linting, and a GitHub Actions check on every pull request. Security headers on every page. No change to what visitors see.

= 0.10.37 =
* After an upgrade the theme runs its update steps in the background, with a progress page (percentage, steps, time left) that can be left at any time. Appearance, TBE, Updates shows the report, with Run again and Undo.

= 0.10.36 =
* The Septuagint: the Greek Old Testament with Brenton's English, at /septuagint/, with a Greek, English or both switch. Every Old Testament chapter links to its Greek chapter, renumbered where the Greek differs (the Psalms, Jeremiah).
* Ezra Sutu'el (4 Ezra) now has the passage the King James Version lacks, 2 Esdras 7:36-105, from the English Revised Version (1895), and the verses after it carry the modern numbers 7:106-140.
* 5 Ezra and 6 Ezra, the opening and closing chapters of 2 Esdras (1-2 and 15-16), can be read in the King James Version.
* Each book of Esdras says which part of 2 Esdras it is, and lists the other names it goes by in other Bibles.

= 0.10.35 =
* The hourly clean-up is taken off the schedule on a site that keeps its development files, and its description now says it runs when WordPress's scheduler next runs after the hour (a visit, or the server's cron).

= 0.10.34 =
* The clean-up of development files (.git, tools) also runs hourly (when WordPress's scheduler next runs), so a .git uploaded by FTP after an update is removed without waiting for the next version.

= 0.10.33 =
* With Rank Math's Redirections module on, the old /credits/ address is redirected there, where you can see and change it. robots.txt keeps crawlers off the /null addresses Meta's crawler kept requesting.

= 0.10.32 =
* robots.txt asks the crawlers that made tens of thousands of requests in November to wait 10 seconds between requests.

= 0.10.31 =
* Structured data: 4 Baruch's translator is named in full, and each further book gives its own original language.

= 0.10.30 =
* A new section of the book list: four books proposed as the lost Scrolls of Abraham and Moses (the Testament of Abraham, Sefer Yetzirah, the Testament of Moses and the Apocalypse of Moses), all public domain.

= 0.10.29 =
* Nine more books can be read: 1 and 2 Clement, the Didache, Barnabas, 3 Corinthians, 3 and 4 Maccabees, Psalm 151, and 4 Baruch in a new translation by MENJ with the Greek under each verse and S. E. Robinson's translation beside it.
* A Hebrew manuscripts page: 1,528 places where the Hebrew is written one way and read another.
* The Dead Sea Scroll comparison now covers all of Isaiah.

= 0.10.28 =
* A "Which Bible?" page at /which-bible/, with a graphic to share: how many books each church counts, which text, which verses, and which books were dropped, each point linked to its evidence.

= 0.10.27 =
* Print or save any chapter as a PDF: a button on the reading toolbar, a clean page for paper, and notes that print open.
* 33 more networks for the profile links in the footer, from the new icons pack.

= 0.10.26 =
* Hebrew lexicon pages give the full Brown-Driver-Briggs article.
* The Epistle to the Laodiceans can be read (M. R. James).
* The Diatessaron can be read (Hope W. Hogg, from the Arabic).
* Genesis 1 and 2 link to a six-version Polyglot of the Creation story (PDF).
* The Hebrew interlinear of Genesis to Deuteronomy marks where the Samaritan Pentateuch differs from the Masoretic text.
* 1, 2 and 3 Meqabyan of the Ethiopian Orthodox canon can be read, in the English translation from Ge'ez made on Wikisource.
* The deuterocanonical books, Ezra Sutu'el (4 Ezra), 5 Ezra and 6 Ezra can be read in the King James Version.
* The Septuagint, the Greek Old Testament, can be read in Greek and in Brenton's English, side by side.
* 1 Enoch (Richard Laurence), Jubilees (R. H. Charles), the Shepherd of Hermas (J. B. Lightfoot) and the Apocalypse of Peter (Andrew Rutherfurd) can be read too.
* 1 Enoch, Jubilees and Zëna Ayhud show their Ge'ez names on the book list.

* A contents list on pages, posts and glossary terms too, with sub-sections nested; [wp_toc] places it by hand, and a heading marked no-toc stays out.

= 0.10.25 =
* Starter commentary now protects your edits. An entry you have edited is never overwritten and never moved to the Trash by a theme update. A notice lists the entries that have a newer version or were dropped from the bundle, and the Starter commentary tab lets you take the bundled text or keep yours, shows what the next update would do and keeps a short log. An entry you have not edited still updates by itself, and a dropped one goes to the Trash. Nothing removed, nothing renamed.

= 0.10.24 =
* A fourth starter commentary pack, "How the canon was formed", with four notes: Luke 24:44, Jude 14 to 15, Hebrews 1:3 and Revelation 22:18 to 19, after Samuel Davidson's history of the canon (1877). The canon comparison page and the 2 Peter note cite his pages. Nothing removed, nothing renamed. The pack is imported by hand from the Starter commentary tab, not automatically.

= 0.10.23 =
* The TBE settings page has a new look: a header with the version, tabs with icons that scroll on a phone, cards, switches for on and off options, sliders that show their value, and cards for choosing between styles. Every option, name and saved value is unchanged.

= 0.10.22 =
* Accessibility pass (WCAG 2.2 AA): the interlinear words outside the verse keep readable text, and tooltips stay open while the pointer rests on them. Nothing removed, nothing renamed.

= 0.10.21 =
* Phone layout pass: long words and web addresses wrap, wide tables and code blocks in posts scroll inside their own box, embeds scale with the column, and small links are easier to tap. Larger screens look the same.

= 0.10.20 =
* On the home page the menu is centred above the cross and the name, with no empty space beside it.

= 0.10.19 =
* The home page shows the cross and the name once, in the hero, and its search box is full width again.

= 0.10.18 =
* A lexicon page for every Strong's number, with Metzger's frequency list for Greek.
* New commentary on how the gospels rework one another and on how the New Testament came together.
* A new Manuscripts section shows, manuscript by manuscript, which early Greek copies have twenty-two disputed passages, with their own text, photographs of the pages, and the evidence of later manuscripts from two printed editions. A chapter that holds one says so under its heading.

= 0.10.17 =
* The Credits page is now Sources, at /sources/, with a Resources section; the old address redirects.

= 0.10.16 =
* A chapter page lists thematic essays that share a tag with the notes on it.

= 0.10.15 =
* The site is light only; the light and dark switch is off by default.
* People who may edit can edit a commentary note, or add one for a chapter, from the front of the site in a drawer that uses WordPress's own block editor.

= 0.10.14 =
* The Ethiopian books show the church's own names and short notes, credited on the Credits page.

= 0.10.13 =
* The canon lists are checked and completed, and a new section names the early Christian writings once read as scripture.

= 0.10.12 =
* The readme says where the browser icon goes on a site in a subfolder: a copy of favicon.ico in the domain root.

= 0.10.11 =
* The browser icon set is complete: a 192px icon, a maskable icon and a web app manifest join the brand icons, and the touch icon sits on a solid background. The icons show on the login screen and in the admin too, and the error pages show the mark in the tab. A Site Icon you set still wins.

= 0.10.10 =
* The FTP update steps send the theme's .htaccess files first, so its private files stay closed while the rest uploads.

= 0.10.9 =
* The theme is now licensed under the GNU General Public License, version 3 or later. The full text is in the LICENSE file.

= 0.10.8 =
* Each commentary entry's page gains a breadcrumb, the excerpt under the title, the dates and reading time, an "In short" box, a contents list, a notes and sources section, a next step ("Read the passage") and related entries on the same book.
* Tables in an entry scroll on a phone and carry their caption. A FAQ style for Details blocks, with a pattern.
* Known phrases in an entry link to the pages that treat them. A new Commentary pages tab sets all of this.

= 0.10.7 =
* The theme's documents are complete: this readme, the facts file, the upgrade notes and the roadmap.

= 0.10.6 =
* The theme reads its own folder name, so the TBE folder works everywhere.
* Stylesheets, scripts and fonts no longer go missing for visitors while an upload is running.
* The sitemap answers even while search engines are discouraged, and robots.txt names it.
* Scanner requests for files such as .env or phpinfo.php get a tiny "not found" reply.

The full history is in CHANGELOG.md.

== Upgrade Notice ==

= 0.12.1 =
Section XXXIII of the Diatessaron. Clear any page cache after uploading.

= 0.12.0 =
New pages at /reading-plans/ and /notebook/. Open an admin screen once after the update, and add a sentence on the notebook to your Privacy page. The notebook can be switched off on the General tab.

= 0.11.2 =
The Latin of the Epistle to the Laodiceans. Clear any page cache after uploading.

= 0.11.1 =
New text on the Lost Books page. Nothing to do by hand.

= 0.11.0 =
A round of design and usability changes. Clear any page cache after uploading. Web Vitals is off until you turn it on.

= 0.10.87 =
New text on the Second Temple and canon pages. Nothing to do by hand.

= 0.10.86 =
New text on the Second Temple and canon pages. Nothing to do by hand.

= 0.10.85 =
Verse numbers and links for the books outside the canon. Nothing to do by hand.

= 0.10.84 =
New typeface and note styles. If you use a caching plugin or CDN, clear it after the upload.

= 0.10.83 =
Adds six translations, about 26 MB. Open an admin screen once after the upload.

= 0.10.82 =
Nothing to do by hand.

= 0.10.81 =
Nothing to do by hand. Torah chapters now open in the Samaritan Hebrew.

= 0.10.80 =
Nothing to do by hand. A new book, the Diatessaron, is under Books once read as scripture.
= 0.10.79 =
A wider home page. Nothing to do by hand.

= 0.10.78 =
New pages at /graph/ and /research-api/. The API is on; switch it off on the General tab. Open an admin screen once after the update.

= 0.10.77 =
New pages at /atlas/, /genealogy/ and /chronology/. Open an admin screen once after the update.

= 0.10.76 =
Pictures over the titles and on the home page tiles. Upload the new folder assets/img/featured/ with the rest.

= 0.10.75 =
New pages at /who-wrote-the-bible/, /canon-of-scripture/ and /second-temple-judaism/. Open an admin screen once after the upload.

= 0.10.74 =
New pages at /patristic-library/. Open an admin screen once after the upload.

= 0.10.73 =
New pages at /history-of-doctrine/, /councils/, /creeds/ and /early-christian-movements/. Open an admin screen once after the upload.

= 0.10.72 =
New pages at /worship/, /lost-books/ and under /theology-proper/. Open an admin screen once after the upload.

= 0.10.71 =
New pages at /prophecies/ and under /prophetology/. Open an admin screen once after the upload.

= 0.10.70 =
New pages in the Gospel parallels and the Manuscripts section. Open an admin screen once after the upload.

= 0.10.69 =
New pages at /difficulties/ and /manuscripts/hebrew/. Open an admin screen once after the upload.

= 0.10.68 =
Adds 316 data files, about 10 MB. Open an admin screen once after the upload.

= 0.10.67 =
Adds three translations, about 13 MB. Open an admin screen once after the upload.

= 0.10.66 =
Corrects the Samaritan comparison in thirteen chapters.

= 0.10.65 =
Read the 25 propositions at /evidence/ before you share them.

= 0.10.64 =
Read the 20 studies at /biblical-ethics/ and the notes at /words-of-jesus/ before you share them.

= 0.10.63 =
Read the ten new subjects under /theological-studies/ before you share them.

= 0.10.62 =
Read the new studies at /peccatism/ and /saviourism/ before you share them.

= 0.10.61 =
Nothing to do. Live editing is on for anyone who can write posts; turn any part off under Appearance, TBE, Live editing.

= 0.10.60 =
If you imported "The text examined", the three new notes arrive as drafts with the next sync. If not, import the pack from Appearance, TBE, Starter commentary.

= 0.10.59 =
Optional: import the new Canon lists and critical editions pack from Appearance, TBE, Starter commentary.

= 0.10.58 =
Nothing to do by hand.

= 0.10.57 =
Nothing to do by hand. Reset a saved Front page template to see the new sections.

= 0.10.56 =
Nothing to do by hand.

= 0.10.55 =
Nothing to do by hand. Reset a saved Front page template to see the new note.

= 0.10.54 =
Nothing to do by hand. If you saved your own copy of the Front page template in the Site Editor, reset it to see the new home page.

= 0.10.53 =
Nothing to do by hand. The update tags the theme's commentary entries and site update posts.

= 0.10.52 =
If you used separate plugins for justified text, footnotes, Wikipedia previews or a hidden login address, deactivate them after updating. Your login address carries over; bookmark it before you deactivate.

= 0.10.51 =
Nothing to do by hand.

= 0.10.50 =
Posts and commentary entries now show a citation box; turn it off under Appearance, TBE, Citations if you do not want it. If you used separate plugins for these, deactivate them after updating and check both tabs.

= 0.10.49 =
Nothing to do by hand. Read the seventeen notes at /parallels/ (each passage marked Differs) before you share the section.

= 0.10.48 =
If you use the ReOrder Posts within Categories plugin, deactivate it after updating. Your orders carry over.

= 0.10.29 =
Nothing to do by hand.

= 0.10.28 =
Nothing to do by hand: the theme refreshes its addresses itself when its version changes.

= 0.10.27 =
Nothing to do by hand. The new networks appear empty under Appearance, TBE, Profile links.

= 0.10.26 =
The theme now needs PHP 8.4 or later. Check the PHP version with your host before updating. If you use the WP TOC plugin, you can deactivate it: the theme now does the same. The new books answer at addresses the reader already serves, so the permalinks need no refresh.

= 0.10.25 =
Entries imported by an earlier version have no record of their original text, so they count as edited and are listed under Starter commentary for you to decide.

= 0.10.24 =
A new starter commentary pack is waiting under Appearance, TBE, Starter commentary. Import it there when you have read it.

= 0.10.23 =
Settings page redesign only. Nothing to do by hand.

= 0.10.22 =
Nothing to do by hand.

= 0.10.21 =
Nothing to do by hand.

= 0.10.20 =
Nothing to do by hand.

= 0.10.19 =
Nothing to do by hand.

= 0.10.18 =
Nothing to do by hand. The first page load after the update adds the /manuscripts/ addresses.

= 0.10.17 =
Nothing to do by hand. The first page load after the update refreshes the address rules.

= 0.10.16 =
Nothing to do by hand.

= 0.10.15 =
Nothing to do by hand.

= 0.10.14 =
Nothing to do by hand.

= 0.10.13 =
Nothing to do by hand.

= 0.10.12 =
Upload the whole theme folder. On a site in a subfolder, also put a copy of assets/img/brand/favicon.ico in the domain root folder (or, with a Site Icon set, that icon converted to an ICO file named favicon.ico); otherwise nothing to do.

= 0.10.11 =
Nothing to do by hand. The next admin page writes the error pages again with the icon.

= 0.10.10 =
Nothing to do by hand. The FTP update steps now send the .htaccess files first.

= 0.10.9 =
Nothing to do by hand. The licence is now GPL version 3 or later.

= 0.10.8 =
Nothing to do by hand. If you saved the commentary template in the Site Editor, reset it to get the new layout.

= 0.10.7 =
Nothing to do by hand.

= 0.10.6 =
If your .htaccess has error-page lines that point into the theme folder, replace them with the lines on Appearance, TBE, Error pages. Untick "Discourage search engines" under Settings, Reading when the site should be found.

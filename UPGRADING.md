# Upgrading TBE

How to move a site from one version to the next, and where the theme is going. CHANGELOG.md says what changed; this file says what you do about it.

## Updating an existing site

1. Back up the database and `wp-content/`.
2. In the FTP program, turn on "show hidden files" (FileZilla: Server, Force showing hidden files), so `.htaccess` and `tools/.htaccess` go up.
3. Upload the new version to a temporary folder beside the old one, for example `wp-content/themes/TBE-new/`. Send its `.htaccess` files first, the theme folder's and then `tools/.htaccess`, so on Apache the paths they refuse stay closed while the rest arrives. On Nginx, which ignores them, add the lines under "Nginx" in `README.md` before the first FTP update; they cover `TBE-new` and `TBE-old` too.
4. Rename the old folder to `TBE-old` and, straight after, `TBE-new` to `TBE`, with the admin closed from before the first rename until the second is done: while no folder is named `TBE`, an admin page can switch the site to another theme. The live folder is `TBE`, upper case.
5. Open any admin screen once. The theme flushes its rewrite rules, refreshes the error pages in `wp-content/` and removes `.git`, `.claude` and `tools/` from a live site (keep them with `define( 'TBE_KEEP_DOTFILES', true );` in `wp-config.php`).
6. Read the note for each version you pass below, and do what it asks.
7. Delete `TBE-old` once the site looks right.

The temporary folder and rename is the safe way. Uploading straight over the old folder is riskier. While a file in `inc/` is missing or half-written, visitors get the static 503 page with `Retry-After: 300`, the owner can still log in, and every asset address keeps its old version until its own file is in place. But the guard lives in `functions.php`, so it cannot cover `functions.php` itself: while that file is half-written, a visitor can get a PHP parse error. Upload `functions.php` last if you overwrite in place.

Never upload WordPress core without `wp-config.php` in place, or the site starts its installer.

## Version notes

Only the versions that need something done by hand are listed.

### To 0.12.1

- Clear any page cache or CDN, so the Diatessaron's sections from XXXIII on show their new numbers.

### To 0.12.0

- Open any admin screen once, so that `/reading-plans/` and `/notebook/` answer. If the site already has a WordPress page at either address, rename that page first.
- Your Privacy page already exists, so the update does not change it. Add a sentence to it: "If you use the notebook, the pages you save, your notes, your collections and your place in the reading plans are kept in your own browser, and are not sent to the site. A link that shares a collection carries the list in the link itself: anyone who has the link can read it."
- If you saved the footer or the home page in the Site Editor, reset them there to get the new links.
- To do without the notebook, clear its box under Appearance, TBE Settings, General.
- Clear any page cache or CDN.

### To 0.11.2

- Clear any page cache or CDN.

### To 0.11.1

Nothing to do by hand.

### To 0.11.0

- Clear any page cache or CDN.
- Upload the whole theme, including the new folder `assets/js/lib/`.
- If you saved the header or footer in the Site Editor, reset them to take the new footer columns.
- Web Vitals is off. Turn it on under Appearance → Web Vitals if you want the figures; it makes one database table.

### To 0.10.87

Nothing to do by hand.

### To 0.10.86

Nothing to do by hand.

### To 0.10.85

Nothing to do by hand. A saved link to a chapter of the Testament of Abraham still opens it; its verses are now numbered.

### To 0.10.84

Clear any page cache or CDN after the upload, so pages ask for the new stylesheets. Custom colours saved under Appearance, TBE are kept; fonts chosen in the Site Editor override the new typeface.

### To 0.10.83

The upload is larger: `data/en/` adds 396 files, about 26 MB. Open an admin screen once so the cached lists refresh. Nothing else to do by hand; the search still reads the ESV, KJV, ASV and WEB.

### To 0.10.82

Nothing to do by hand. Only the development tools changed; run `npm ci` if you lint locally.

### To 0.10.81

Nothing to do by hand. Torah chapters open in the Samaritan Hebrew; a visitor who chose ESV or JPS before is not carried over and can choose again.

### To 0.10.80

Nothing to do by hand. A new book, the Diatessaron, appears under "Once read as scripture" on the book list.
### To 0.10.79

Nothing to do by hand. The wider home page is in the stylesheet, so it also applies when the home page has been edited in the Site Editor. If a page cache is in use, clear it once.

### To 0.10.78

Open an admin screen once, so the new addresses work. A WordPress page with the address `/graph/` or `/research-api/` would be hidden: rename it first. The research API is on from the start: read `/research-api/#licence`, and if you do not want to offer the data, switch it off under Appearance, TBE, General. A page cache or a firewall must let `/wp-json/tbe/v1/` through. If the footer or the home page has been edited in the Site Editor, the new links do not show there until you add them or reset the template.

### To 0.10.77

Open an admin screen once, so the new addresses work. A WordPress page with the address `/atlas/`, `/genealogy/` or `/chronology/` would be hidden: rename it first. If the footer or the home page has been edited in the Site Editor, the new links do not show there until you add them or reset the template.

### To 0.10.76

Upload `assets/img/featured/` with the rest: 144 files, about 9 MB. If the commentary, commentary list or index template has been edited in the Site Editor, add the `tbe/featured` block there, or clear the customisation. The pictures can be switched off on the Appearance tab.

### To 0.10.75

Open an admin screen once, so the new addresses work. A WordPress page with the address `/who-wrote-the-bible/`, `/canon-of-scripture/` or `/second-temple-judaism/` would be hidden: rename it first. If the footer or the home page has been edited in the Site Editor, the new links do not show there until you add them or reset the template.

### To 0.10.74

Open an admin screen once, so the new addresses work. A WordPress page with the address `/patristic-library/` would be hidden: rename it first. If the footer or the home page has been edited in the Site Editor, the new links do not show there until you add them or reset the template.

### To 0.10.73

Open an admin screen once, so the new addresses work. A WordPress page with the address `/councils/`, `/creeds/`, `/early-christian-movements/` or `/history-of-doctrine/` would be hidden: rename it first. If the footer or the home page has been edited in the Site Editor, the new links do not show there until you add them or reset the template.

### To 0.10.72

Open an admin screen once, so the new addresses work. A WordPress page with the address `/worship/` or `/lost-books/` would be hidden: rename it first. If the footer or the home page has been edited in the Site Editor, add the two links there by hand. The 23 new studies and the 33 lost books are marked `review: pending` in their data files; read them before you point readers to them.

### To 0.10.71

Open an admin screen once, so the new addresses work. A WordPress page with the address `/prophecies/` would be hidden: rename it first. If the footer or the home page has been edited in the Site Editor, add the link there by hand. The 32 prophecies and the 19 studies of Prophetology are marked `review: pending` in their data files; read them before you point readers to them.

### To 0.10.70

Open an admin screen once, so the new addresses work. If you come from a version before 0.10.69, read the note on it below as well. The two comparisons of the Gospel narratives and the 31 manuscripts are marked `review: pending` in their data files; read them before you point readers to them.

### To 0.10.69

Open an admin screen once, so the new addresses work. A WordPress page with the address `/difficulties/` would be hidden: rename it first. If the footer or the home page has been edited in the Site Editor, add the link there by hand. The difficulties, the readings and the comparisons are marked `review: pending` in their data files; read them before you point readers to them.

### To 0.10.68

`data/concordance/` and `data/encyclopedia/` add 316 files, about 10 MB. Open an admin screen once, so the new addresses work. WordPress pages with the addresses `/concordance/`, `/word-frequency/` or `/encyclopedia/` would be hidden: rename them first. If the footer or the home page has been edited in the Site Editor, add the three links there by hand. The 224 descriptions in the encyclopedia are in `data/encyclopedia/descriptions.json`; read them before you point readers to them.

### To 0.10.67

The upload is larger: `data/en/` adds 198 files, about 13 MB. Open an admin screen once, so the new addresses work. If you have saved Appearance, TBE, Citations before, tick SBL there to offer it on articles.

### To 0.10.66

Nothing to do by hand. If you have quoted the site's Samaritan differences for Genesis 31 or 32, Exodus 8 or 22, Leviticus 6, Numbers 16, 17, 26 or 30, or Deuteronomy 12, 13, 23 or 29, check them again: some were compared with the wrong verse before this version. The same goes for the old totals (3,300 of meaning, 4,535 of spelling), which are now 3,007 and 4,676.

### To 0.10.65

Read the 25 propositions at `/evidence/` before you point readers to them; they are in `data/evidence/propositions.json`, marked `"review": "pending"`, which does not show on the pages. The addresses answer once the update has run. WordPress pages with the addresses `/evidence/` or `/questions/` would be hidden: rename them first. The update gives the commentary entries that come with the theme their types; choose the types of your own entries in the editor, and the evidence and reception labels wherever you want them. If the footer or the home page has been edited in the Site Editor, add the two links there by hand.

### To 0.10.64

Read the 20 studies at `/biblical-ethics/` and the notes on 30 passages at `/words-of-jesus/` before you point readers to them. The studies are in `data/hubs/biblical-ethics.json` and the notes in `data/gospels/words.json`, both marked `"review": "pending"`; the mark does not show on the pages. The addresses answer once the update has run. A WordPress page with the address `/words-of-jesus/` would be hidden: rename it first. If the footer or the home page has been edited in the Site Editor, add the link to the Words of Jesus there by hand.

### To 0.10.63

Read the ten new subjects under `/theological-studies/` before you point readers to them: forty questions, written for the site and marked `"review": "pending"` in `data/hubs/`. The mark does not show on the pages. The addresses answer once the update has run. WordPress pages with one of these addresses (for example `/christology/`) would be hidden by them: rename such a page first. If the header, the footer or the home page has been edited in the Site Editor, add the new links there by hand.

### To 0.10.62

Read the 32 studies at `/peccatism/` and `/saviourism/` before you point readers to them. They are written for the site and marked `"review": "pending"` in `data/hubs/peccatism.json` and `data/hubs/saviourism.json`; change the text there. The addresses answer once the update has run, because the theme refreshes its permalinks when its version changes. If the home page or footer has been edited in the Site Editor, the saved copy stands and the new links must be added there by hand.

### To 0.10.61

Nothing to do by hand. Live editing is on for every user who can write posts. To turn off private notes, the home page form or the shortcuts, open Appearance, TBE, Live editing.

### To 0.10.60

Optional. If "The text examined" is imported, the three new notes arrive as drafts with the next sync: read and publish them. If it is not, import it from Appearance, TBE, Starter commentary.

### To 0.10.59

Optional: open Appearance, TBE, Starter commentary and import the Canon lists and critical editions pack. It is marked `manual`, so it is not imported by itself.

### To 0.10.58

Nothing to do by hand.

### To 0.10.57

Nothing to do by hand. Reset a saved Front page template to see the new sections.

### To 0.10.56

Nothing to do by hand.

### To 0.10.55

Nothing to do by hand. A saved Front page template keeps its own layout: reset it to see the note.

### To 0.10.54

Nothing to do by hand. A Front page template saved in the Site Editor keeps its own layout: reset it (Appearance, Editor, Templates, Front page, Reset) to see the new home page.

### To 0.10.53

Nothing to do by hand. The update step "Tag the commentary entries and site update posts" runs once and replaces the old capitalised tags with the new lower-case ones. Posts you wrote yourself keep their tags.

### To 0.10.52

Justified text is on after the update on posts, pages and commentary entries; turn it off under Appearance, TBE, Text if you prefer ragged text. Link previews and inline notes are on and act only where an entry has a Wikipedia link or text in double brackets.

If separate plugins provided these tools, deactivate them after updating. A login address set in such a plugin carries over to Appearance, TBE, Login screen the first time an administrator opens the admin after the plugin is deactivated: bookmark the address first. If you are locked out, add `define( 'TBE_LOGIN_ADDRESS_OFF', true );` to wp-config.php. Clear the page cache.

### To 0.10.51

Nothing to do on the site. In the repository, add a secret named `SECURITY_GATE_TOKEN` (Settings, Secrets and variables, Actions): a fine-grained token for this repository with read access to Dependabot alerts and secret scanning alerts. Without it, the gate checks code scanning alerts only. Turn on Dependabot alerts under Settings, Code security.

### To 0.10.50

Citations and Closing marks are new tabs under Appearance, TBE. After the update, posts and commentary entries show a "Cite this article" box at the end; turn this off there if you do not want it. Closing marks and counting are off. Clear the page cache so the boxes appear.

If a separate plugin provides either feature, update TBE first and then deactivate that plugin. Open Appearance, TBE as an administrator. Check the settings, an older post, one entry with a hidden mark and the citation report. Clear the page cache. The theme reads earlier blocks and shortcodes without rewriting posts.

Keep the old plugins installed but inactive while checking the transfer. Their uninstall routines can delete the original settings, counts and entry overrides. The theme copies up to 100 hidden mark overrides per administrator visit and reads any remaining ones in place. A developer can check `tbe_mark_imported` for completion and `tbe_citation_history` if there was an earlier event table.

### To 0.10.49
Nothing to do by hand. The new addresses `/parallels/` answer once the update has run (the theme refreshes its permalinks when its version changes). Read the seventeen notes on where the Gospels differ before you share the section: they are drafts, in `data/gospels/notes.json`. New files: `inc/gospels.php`, `assets/css/gospels.css`, `data/gospels/`.

### To 0.10.48
If the ReOrder Posts within Categories plugin is active, deactivate it once the update has run: while it is active, the theme leaves the ordering to it. Your orders carry over, and the update copies the plugin's choices into Appearance, TBE, Post order. Check that tab. If you did not use the plugin, nothing to do; tick a post type there to start ordering. New files: `inc/post-order.php`, `inc/post-order-admin.php`, `assets/js/post-order.js`, `assets/css/post-order.css`.

### To 0.10.47
Nothing to do by hand.

### To 0.10.46
Nothing to do by hand. Images in your posts that link to their own file, or are not linked, now open in the lightbox; to keep an image linked to a page, link it to that page.

### To 0.10.45
Nothing to do by hand. If you imported "The text examined" in 0.10.44, the 175 new notes arrive as drafts with the next sync, and your edits to the first 92 are kept; if not, import it from the Starter commentary tab.

### To 0.10.44
Nothing to do by hand unless you want the new notes. Appearance, TBE, Starter commentary lists "The text examined" (92 notes); import it there, as drafts to read first or published.

### To 0.10.43
After the update runs, Pages has four drafts and Posts six. Read each one, fill in the parts in square brackets (the contact address on Contact and corrections, anything else your site collects on Privacy Policy), and publish. Add the pages to the footer menu if you want them there. An item you do not want can be deleted; it will not come back.

### To 0.10.42
Nothing to do by hand. The theme writes its joined stylesheet to `wp-content/uploads/tbe-css/` on the first page view; that folder must be writable, as uploads already are. If a caching plugin also combines stylesheets, turn one of them off. After updating, clear any page cache so pages ask for the new file.

### To 0.10.41
Nothing to do by hand. The caching rules live in the theme folder's `.htaccess` and work on Apache and LiteSpeed; on nginx, ask the host for the same. For the page itself, turn on compression (gzip or Brotli) and HTTP/2 or HTTP/3 in the hosting panel or a caching plugin: the theme cannot set those.

### To 0.10.40
Nothing to do by hand: `/sitemap/` is added when the theme's rewrite rules refresh on the version change. If a page already uses the slug `sitemap`, the theme's site map takes the address; rename the page. In Search Console, the sitemap index you submitted now includes the theme's five parts; nothing needs resubmitting.

### To 0.10.39
Nothing to do by hand. With Rank Math active, the descriptions and titles you wrote there stay; to see what the theme fills in, open a post that has none and view the page source. Search Console may list the reader pages again under their new titles and canonicals over the following weeks.

### To 0.10.38
Nothing to do by hand. The browser console may now list "Content Security Policy (report only)" messages: they block nothing, and README.md, Hardening, says how to act on them.

### To 0.10.37
Nothing to do by hand. After the upload, the admin shows "The theme has update steps to run"; open it, or leave it: the progress page can be closed and the run finishes on the server. Coming from 0.10.35 or earlier, links you wrote to Ezra Sutu'el 5:36-70 are moved to 5:106-140; Appearance, TBE, Updates lists each post changed and can undo it.

### To 0.10.36
Nothing to do by hand: the new `/septuagint/` addresses are added when the theme's rewrite rules refresh on the version change (`tbe_rewrite_version`). If a page or post already uses the slug `septuagint`, the reader takes the address; rename the page. Verses 36 to 70 of Ezra Sutu'el chapter 5 (2 Esdras 7) are now 106 to 140; update any link you made by hand to one of them.

### To 0.10.35
Nothing to do by hand.

### To 0.10.34
Nothing to do by hand. The sweep needs WP-Cron: with `DISABLE_WP_CRON` set, run `wp-cron.php` from the server's own cron at least hourly, or the clean-up stays at once per version.

### To 0.10.33
Nothing to do by hand. With Rank Math's Redirections module on, the first request after the update adds `credits` to `/sources/` (301) to Rank Math's list; after that it is yours to edit. With a physical `robots.txt` file in the site root, copy the `Disallow: /*/null$` line into it.

### To 0.10.32
Nothing to do by hand. If the site has a physical `robots.txt` file in its root, WordPress does not serve its own and the delay does not appear: delete the file, or copy the `Crawl-delay` groups into it.

### To 0.10.31
Nothing to do by hand.

### To 0.10.30
Nothing to do by hand.

### To 0.10.29
Nothing to do by hand.

### To 0.10.28
Nothing to do by hand: the theme flushes its rewrite rules when `TBE_VERSION` changes, so `/which-bible/` answers at once. The graphic is in the theme at `assets/img/which-bible.png`; to change it, edit `tools/build_which_bible_graphic.js` and run it with Node.

### To 0.10.27
Nothing to do by hand. Profile links offer 33 more networks, empty until an address is set. Print a chapter once to check the page: the browser's print window offers Save as PDF.

### To 0.10.26
The theme now requires **PHP 8.4 or later**. Check the PHP version under Tools, Site Health, Info, Server before updating, and ask the host to upgrade if it is older; on older PHP the theme keeps working but every admin screen shows a notice until it is upgraded. The contents now cover pages, posts and glossary terms, nest level-three headings and read `[wp_toc]`. If the WP TOC plugin is installed, it can be deactivated: the theme does the same. While it stays active, the theme leaves posts and pages to it. Nothing to do by hand. The new books (the KJV deuterocanon, 1 Enoch, Laodiceans and these) (Jubilees, 1 to 3 Meqabyan, Hermas, the Apocalypse of Peter) answer at addresses the reader already serves, so the permalinks need no refresh.

### To 0.10.25

Entries imported by an earlier version carry no `tbe_pack_body` fingerprint, so the sync treats them all as edited. After this update the Starter commentary tab lists every one whose text differs from the bundle under "Newer version available". Choose "Take the bundled text" for the ones you never edited, or "Keep mine". From then on an untouched entry updates by itself. Nothing is overwritten or trashed without your choice, and a dropped untouched entry goes to the Trash, never deleted.

### To 0.10.24

The new pack is marked `manual` in its JSON: the automatic sync never first-imports it, because its notes need a human check. Import it from Appearance, TBE, Starter commentary, as drafts or published. Packs already imported are kept in step as before (the `2-peter-3-16` entry takes its new line, and the canon notes change at once). The page references to Davidson, and the Sources entry, need a human check against the book. Modern works (Barton, Beckwith) named in the plan are not cited.

### To 0.10.23

Drop-in update. The settings page is redrawn; option keys, sanitisers and saved values are untouched. Checked at 1280, 782 and 375 px: no horizontal scroll, every control labelled, tabs reachable by keyboard.

### To 0.10.22

Drop-in update, no settings change. WCAG 2.2 AA register (scratch WordPress, `WP_DEBUG` on with an empty log; axe-core with wcag2a, wcag2aa, wcag21a, wcag21aa, wcag22aa and best-practice tags at 1280 and 375 px on 22 templates; keyboard walk, 320 px reflow, text-spacing override):

| Id | Severity | WCAG | Component | Finding | Status |
|---|---|---|---|---|---|
| TB-01 | Serious | 1.4.3 | Interlinear page | Outside-verse words dimmed to 3.77:1 | Fixed |
| TB-02 | Major | 1.4.13 | Tooltips | Not hoverable | Fixed |

Everything else passed. Manual review still open: a screen-reader pass of the interlinear word grid and the manuscripts tables. Code audit: no unescaped output found, no remote assets, licences in `SSOT.md` and `assets/fonts/`. Folder name: tests and docs use `/wp-content/themes/TBE/`; no code requires it; nothing renamed. The text domain is `tbe-child`, not the folder name; it is unchanged because changing it would break translations.

### To 0.10.21
Upload the whole theme folder, as `TBE`. The new file is `assets/css/mobile-first.css`. Nothing else to do; clear any page cache. Audit: scratch WordPress with seeded long titles, URLs, a wide table, code, an embed, a gallery and comments; Playwright at 320, 360, 375, 390, 414, 480, 768, 1024 and 1280 px over 18 page types (home, post, archive, search, 404, login, page, reader, interlinear, Bible search, lexicon and its entry, manuscripts, commentary, glossary, section); axe-core 4.

| Id | Severity | Risk of fix | Finding | Status |
|---|---|---|---|---|
| MF-01 | High | Low | Long words, links and images in post text, comments and commentary widened six page types (scrollWidth 1044 to 1888), every width | Fixed |
| MF-02 | High | Medium | Bare tables and code blocks: no scroll box, no keyboard access | Fixed (filter and CSS) |
| MF-03 | Medium | Low | Targets under 24 px: post title and author links, pagination, seek bar | Fixed |
| MF-04 | Low | None | 25 verse-number links of 12 px in the reader, and cross-reference links | Left: inline in text, exempt under WCAG 2.5.8 |
| MF-05 | Medium | Medium | Interlinear page: layout shift 0.054 and one colour-contrast failure on the highlighted word | Manual review |
| MF-06 | Low | Medium | Small print (eyebrows, credits, copyright, chips at 12 to 14 px) | Manual review, design choice |
| MF-07 | Low | Medium | wp-login.php: no `main` landmark (core markup) | Manual review |

Overflow count per width before and after: 6 to 0 at every one of the nine widths. axe: `scrollable-region-focusable` gone, nothing new. Reader, interlinear, lexicon, Bible index and manuscripts pages are pixel-identical at 1024 and 1280 px. Pages that carried an overflowing word now wrap it, so they grow taller.

Remaining risks: the filter changes the markup of tables in the main text; `overflow-wrap: anywhere` could split an unbroken string in a narrow card. Follow-up: interlinear shift and contrast, small print.


### To 0.10.20
Nothing to do. Clear any page cache so the home page shows the centred menu.

### To 0.10.19
Nothing to do. If a page cache sits in front of the site, clear it so the home page shows the new header.

### To 0.10.18
Nothing to do. The theme refreshes its address rules on the first load after the update, which adds `/manuscripts/` and `/lexicon/`. New files: `inc/lexicon.php`, `data/lexicon/`, `tools/build_lexicon.py`, `tools/build_metzger.py`, `tools/test_lexicon.php`, `inc/manuscripts.php`, `data/manuscripts/`, `assets/img/manuscripts/`, `tools/build_manuscripts.py`, `tools/commons_api.py`, `tools/fetch_manuscript_images.py`, `tools/test_manuscripts.php`. To rebuild the data after CNTR publishes a new release, run `python3 tools/build_manuscripts.py` on a copy with the tools folder.

### To 0.10.17
Nothing to do. The theme refreshes its address rules on the first load after the update. If a page cache sits in front of the site, clear it so the footer shows "Sources".

### To 0.10.16
Nothing to do. To use the new strip, write a commentary entry with no passage (an essay) and give it the same tags as the notes on the chapters it relates to.

### To 0.10.15
Nothing to do. Dark mode is gone: a site that had chosen the Night study scheme falls back to its custom colours (check Appearance, TBE). `assets/js/theme.js` is deleted, so remove it from the server when uploading. New files: `inc/frontend-edit.php`, `assets/js/frontend-edit.js`, `assets/css/frontend-edit.css`.

### To 0.10.14
Nothing to do. The change is data and one Credits paragraph.

### To 0.10.13
Nothing to do. The canon lists are data only.

### To 0.10.12
Nothing to do on a site at the domain root. On a site in a subfolder, put a copy of `assets/img/brand/favicon.ico` in the domain root (or, with a Site Icon set, that icon converted to an ICO file named `favicon.ico`), since browsers ask for `/favicon.ico` there.


### To 0.10.11
Nothing to do. The new files are `icon-192.png`, `icon-maskable-512.png` and `site.webmanifest` in `assets/img/brand/`. The next admin page writes the error pages again with the icon. If a `favicon.ico` file sits in the site root, the web server sends it and the theme never answers.

### To 0.10.10
Nothing to do. The FTP steps above now send the `.htaccess` files first.

### To 0.10.9
Nothing to do. The licence is now GPL version 3 or later; the full text is in `LICENSE`.

### To 0.10.8
- Nothing to do by hand. If the commentary template was saved in the Site Editor (Appearance, Editor, Templates, Single item: Commentary entry), reset it to take the new layout.
- The Commentary pages tab under Appearance, TBE has the new settings. The defaults show everything except the one-line next step in the middle of an entry.

### To 0.10.7
Nothing to do. The new documents (`readme.txt`, `SSOT.md`, this file) ship in the theme folder; the web server refuses the Markdown ones.

### To 0.10.6
- If the site's `.htaccess` has `ErrorDocument` lines that name `/wp-content/themes/tbe/errors/`, replace them with the lines from Appearance, TBE, Error pages. Those name `/wp-content/tbe-errors/`, which carry the real theme folder.
- Untick Settings, Reading, "Discourage search engines from indexing this site" when the site should be found. While it is ticked, every page says `noindex, nofollow`. WordPress's sitemap at `/wp-sitemap.xml` stays open either way; while an SEO plugin serves its own, the sitemap is at the plugin's address instead.
- Asset addresses change once, to file hashes. Nothing to clear.

### To 0.10.5
- Upload with hidden files shown, so `.htaccess` and `tools/.htaccess` go up. The first page load afterwards removes `.git`, `.gitignore` and `tools/` from the server; add `define( 'TBE_KEEP_DOTFILES', true );` to `wp-config.php` first to keep them.
- Paste the lines from Appearance, TBE, Error pages, "Requests the web server should refuse", into the site's `.htaccess`, after the WordPress section.
- If Jetpack is not active and a mobile app needs XML-RPC, add `define( 'TBE_ALLOW_XMLRPC', true );` to `wp-config.php`.

### To 0.10.3
- Paste the `ErrorDocument` lines from Appearance, TBE, Error pages into `.htaccess`. They name the copies in `wp-content/tbe-errors/`, which work in a subfolder too.

### To 0.8.0
- The theme now does the work of four plugins. While Reading Progress Bar, Unlist Posts & Pages or Pretty Search Permalinks is active, the theme's own version steps aside. The Minimalist Social Icons Pack is not detected, so deactivate it once the Profile links tab is filled in, so the site does not carry two rows of icons.

## Roadmap

These are plans, not promises. An item leaves this list when it ships, and CHANGELOG.md records it.

### Next
- Untick "Discourage search engines" on the live site. Why: thebible.exposed serves `noindex, nofollow` on its home page and a 67-byte `robots.txt` (checked 5 November 2026), so nothing is indexed. This is the owner's step; the theme only reminds.
- Decide where the large data and media live. Why: `data/` is 89 MB in about 3,200 JSON files and `assets/` holds 24 MB of recordings, PDFs and scans, so every upload and every clone carries them. Git LFS would break a theme downloaded as a GitHub zip, so the choices are the uploads folder or a separate data plugin; either needs a one-time move on the live site. The owner chooses.
- Turn on `declare( strict_types = 1 );` file by file. Why: PHP then refuses a wrong type instead of converting it. Every self-test passes with it on in every file of `inc/`, but the tests stub WordPress, and a value from the database of the wrong type would stop a page with a fatal error, so each file needs a check on a staging site first.
- Enforce the Content Security Policy. Why: it is sent as report-only since 0.10.38; once a week of browsing shows no report, rename the header in the `tbe_security_headers` filter.
- Test the Nginx lines in README.md on a real Nginx. Why: they are written from the Apache rules and marked untested.
- Settle the Qur'an cross-references. Why: the owner's rule that nothing Islamic goes on the site for now (restated 7 November 2026) meets references still shown on entry pages, in the reader, in the structured data and in link tips, and SSOT.md still calls the position "Islamic-leaning". The owner decides whether the public pages hide them; the admin field keeps what is saved.
- Remove the ReOrder Posts within Categories plugin from the live site. Why: 0.10.48 does its work and reads its orders. Delete it from Plugins once the orders look right on the site. Its uninstall leaves its data in place; before that, do not save its own settings page, which deletes the orders of every taxonomy left unticked there, and never tick its "delete data" box.
- The owner reads the 25 propositions of the evidence database. Why: 0.10.65 adds them; the quotations and links are checked by a test, but which side a passage stands on and the assessments are the site's own judgement.
- The owner reads the 20 studies of Biblical Ethics and the notes in the Words of Jesus. Why: 0.10.64 adds them; every scripture quotation is checked against the ESV, but the readings, history and assessments are the site's own words and need the owner's eye.
- The owner reads the ten subjects of Theological Studies. Why: 0.10.63 adds forty questions with an assessment each; the quotations are checked by a test, but the argument is the owner's to approve.
- The owner reads the Peccatism and Saviourism studies. Why: 0.10.62 adds 32, written for the site; every scripture quotation is checked by a test, but the argument is the owner's to approve. The Talmud and Abelard are paraphrased, not quoted, because their texts could not be reached to check.
- The owner reads the notes on the Gospel parallels. Why: 0.10.49 adds seventeen notes, written for the site, on where the Gospels differ; each quotation is checked against the ESV, but the argument is the owner's to approve. More notes can follow in the same file.
- More passages in the manuscripts section, and a per-book table of every place the editions differ. Why: 0.10.18 has twenty-two passages; the interlinear data records about 4,100 Greek words outside NA28 and about 3,850 variant readings, and `tools/build_manuscripts.py` takes a new passage in one line.

### Later
- More recorded readings. Why: only Genesis 1 (Hebrew) and Matthew 1 (Greek) have audio; `tools/align_audio.py` is ready for more, but each needs a recording with a licence, which the owner supplies.
- Other scrolls in the Dead Sea Scrolls comparison (1QIsa-b, the Psalms Scroll, the Qumran Deuteronomy and Samuel scrolls). Why: Isaiah is compared with 1QIsa-a whole since 0.10.29; `tools/build_dss_variants.py --scroll` takes any scroll, and each needs its spelling differences spot-checked.
- The JPS 1917 parallel beyond the Torah. Why: Genesis to Deuteronomy have it since 0.10.29; `tools/fetch_jps.py --books` adds a book at a time and `tools/build_jps_versification.py` maps its verse numbers, but Psalms (the titles are verse 1 in Hebrew) and Joel and Malachi need checking by eye.
- Zëna Ayhud and the Ethiopian New Testament church books (Sinodos, the Book of the Covenant, Ethiopic Clement, the Ethiopic Didascalia). Why: they are the books of the prepared sections still marked "Not on the site yet"; the Ethiopic church books need a source.
- A proofreading of 1 Enoch, Jubilees and the Greek of 4 Baruch against the page images. Why: all three are read from OCR; in 4 Baruch nine places where the scan lost a margin number hold two verses (labelled "6–7"). In 1 Enoch a few of Laurence's footnotes may remain in the text.
- A check of 1 to 3 Meqabyan against a printed translation. Why: the Wikisource translation is a working one, its wording is uneven (1 Meqabyan reads "JAH", "irie" and "I-man"), it lacks 2 Meqabyan 16:9 and 21:9, and its pages were proposed for deletion in November 2026.
- The Ge'ez texts of the Ethiopian books. Why: the Ge'ez font is bundled and unused, and the texts need a licensed source. The owner asks the Ethiopian Orthodox Tewahedo Church first, since its permission so far covers names and notes from its site.
- The Greek Old Testament manuscripts in the Freer collection (Deuteronomy, Joshua, Psalms). Why: Henry A. Sanders, "The Old Testament Manuscripts in the Freer Collection" (University of Michigan, 1917, public domain) describes and collates them, but the scanned copy's Greek text is too poorly read by machine to use without checking by hand. Its plates are public domain too.
- Swanson's other volumes (Mark, Luke, John) for the passages outside Matthew. Why: the Matthew volume covers four of the twenty-two passages; the others list the same kind of evidence.
- More manuscript photographs. Why: Codex Bezae now shows on every passage it holds, but the papyri and Sinaiticus, Vaticanus and Alexandrinus are on few pages. The public-domain facsimiles of Bezae and Washingtonianus on the Internet Archive cover every passage those manuscripts hold, and each page needs only its leaf found by the plate caption, checked by eye and added to `data/manuscripts/images.json`. Alexandrinus at Mark 16 waits on Wikimedia.
- A Syriac interlinear. Why: the Estrangela font is bundled and unused, waiting on an open Syriac dataset. The owner has said not to build it yet.

### Ideas
- A spam check for comments and posts. Why: the theme has no spam filter of its own, and would need one before comments open.
- An image sitemap, named in `robots.txt`. Why: the reader and the brand pages carry images that `/wp-sitemap.xml` does not list.
- Links from glossary terms and scripture references to the commentary that treats them. Why: 0.10.8 links phrases from the shared map, and the glossary already marks the terms in each note; a term's link to its main note would close the loop.
- Phrases for this site in the shared link map. Why: the map has no entries for thebible.exposed yet, so links to it come only from the lines on the Commentary pages tab.
- A share row under each note. Why: the commentary is the part readers quote.
- Updates pulled from GitHub with Git Updater. Why: it replaces the FTP upload that caused the asset 404s and the half-uploaded theme seen in the November logs.

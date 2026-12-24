Early Greek manuscripts of the New Testament

passages.json: for each passage on the site's Manuscripts pages, what each early Greek manuscript has there, its
own text of the passage and of the verses either side, what the printed editions print, and the English wording.

Built by tools/build_manuscripts.py from:
- Center for New Testament Restoration (CNTR), Electronic Transcriptions, by Alan Bunning.
  https://github.com/Center-for-New-Testament-Restoration/transcriptions
  Licensed CC BY-SA 4.0 (https://creativecommons.org/licenses/by-sa/4.0/). passages.json is built from it and is
  shared under the same licence, with this credit: Alan Bunning and the Center for New Testament Restoration.
- The English translations on CNTR's translation pages (https://greekcntr.org/translation/), public domain only:
  King James Version 1769 (Pure Cambridge Edition), World English Bible 2020, Berean Standard Bible 2023 (CC0).

readings.json and old-testament.json (0.10.69) are written for the site: what is said of the places where the
Greek copies have different words, and the verses of the Old Testament compared in the Hebrew, Samaritan, Greek and
Dead Sea texts. Their sources are ids of data/hubs/sources.json. tools/test_difficulties.php checks both.

witnesses.json (0.10.70) is written for the site: what each manuscript is, where it was found and is kept, and how it
is dated. images.json lists the photographs; tools/fetch_manuscript_images.py downloads them from Wikimedia Commons
and records the licence. tools/test_witnesses.php checks both.

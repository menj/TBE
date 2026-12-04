#!/usr/bin/env python3
"""Build the Septuagint (data/lxx/) from Sir Lancelot Brenton's Greek text and English translation.

Sources, both public domain, from eBible.org's USFM files:
  Greek:   The Greek Septuagint with Apocrypha, compiled by Sir Lancelot C. L. Brenton
           (https://ebible.org/Scriptures/grcbrent_usfm.zip)
  English: Brenton's translation of the Greek Septuagint (1844, reprinted 1851)
           (https://ebible.org/Scriptures/eng-Brenton_usfm.zip)
The script downloads them once into tools/.cache/lxx/ (git-ignored).

Each book keeps the Septuagint's own order, names and numbering: the Psalms are numbered as in the Greek (Psalm 22
is the Hebrew 23), Jeremiah has the Greek order of chapters, Ezra and Nehemiah are one book (2 Esdras), and the
books of Samuel and Kings are 1 to 4 Kingdoms. Each verse has the English in "t" and the Greek in "o". The two
editions number their verses alike, with two exceptions: in 1 Kingdoms 17 Brenton translates verses 12 to 31 and
55 to 58 from Codex Alexandrinus, which his Greek (Codex Vaticanus) lacks, so those verses have no Greek; and the
Greek of Sirach 7:17 comes in three lines numbered 17, which are joined. Footnotes, cross references and Brenton's
italics marks are left out.

Writes data/lxx/index.json (the books, their sections and names, and how a chapter of the ESV finds its Greek
chapter) and data/lxx/{slug}.json for each book.

Usage:  python3 tools/build_lxx.py
"""
import json, os, re, sys, urllib.request, zipfile

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from build_kjva import chapters_of  # noqa: E402  the same USFM reader as the KJV Apocrypha

ROOT = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..")
CACHE = os.path.join(ROOT, "tools", ".cache", "lxx")
OUT = os.path.join(ROOT, "data", "lxx")
EDITIONS = {"grc": "grcbrent", "eng": "eng-Brenton"}
UA = "thebible.exposed-importer/1.0 (https://thebible.exposed/)"

SECTIONS = [
    ("law", "The Law"),
    ("history", "The Histories"),
    ("poetry", "The Poetic Books"),
    ("prophets", "The Prophets"),
]
# USFM code, slug, section, name on the site, Greek title, ESV slug (chapters alike) or None, other names.
BOOKS = [
    ("GEN", "genesis", "law", "Genesis", "Γένεσις", "genesis", []),
    ("EXO", "exodus", "law", "Exodus", "Ἔξοδος", "exodus", []),
    ("LEV", "leviticus", "law", "Leviticus", "Λευϊτικόν", "leviticus", []),
    ("NUM", "numbers", "law", "Numbers", "Ἀριθμοί", "numbers", []),
    ("DEU", "deuteronomy", "law", "Deuteronomy", "Δευτερονόμιον", "deuteronomy", []),
    ("JOS", "joshua", "history", "Joshua", "Ἰησοῦς Ναυῆ", "joshua", ["Jesus Nave (Brenton's Greek title)"]),
    ("JDG", "judges", "history", "Judges", "Κριταί", "judges", []),
    ("RUT", "ruth", "history", "Ruth", "Ῥούθ", "ruth", []),
    ("1SA", "1-kingdoms", "history", "1 Kingdoms (1 Samuel)", "Βασιλειῶν Αʹ", "1-samuel",
     ["1 Samuel (Hebrew and English Bibles)", "1 Kings (the Latin Vulgate and the Douay-Rheims)", "1 Reigns"]),
    ("2SA", "2-kingdoms", "history", "2 Kingdoms (2 Samuel)", "Βασιλειῶν Βʹ", "2-samuel",
     ["2 Samuel (Hebrew and English Bibles)", "2 Kings (the Latin Vulgate and the Douay-Rheims)", "2 Reigns"]),
    ("1KI", "3-kingdoms", "history", "3 Kingdoms (1 Kings)", "Βασιλειῶν Γʹ", "1-kings",
     ["1 Kings (Hebrew and English Bibles)", "3 Kings (the Latin Vulgate and the Douay-Rheims)", "3 Reigns"]),
    ("2KI", "4-kingdoms", "history", "4 Kingdoms (2 Kings)", "Βασιλειῶν Δʹ", "2-kings",
     ["2 Kings (Hebrew and English Bibles)", "4 Kings (the Latin Vulgate and the Douay-Rheims)", "4 Reigns"]),
    ("1CH", "1-chronicles", "history", "1 Chronicles", "Παραλειπομένων Αʹ", "1-chronicles",
     ["1 Paralipomenon (the Greek title, and the Vulgate's)"]),
    ("2CH", "2-chronicles", "history", "2 Chronicles", "Παραλειπομένων Βʹ", "2-chronicles",
     ["2 Paralipomenon (the Greek title, and the Vulgate's)"]),
    ("1ES", "1-esdras", "history", "1 Esdras", "Ἔσδρας Αʹ", None,
     ["Esdras A (the Septuagint)", "3 Esdras (the Latin Vulgate's appendix)", "2 Esdras (Slavonic Bibles)",
      "Ezra Kali (the Ethiopian Bible)"]),
    ("EZR", "2-esdras", "history", "2 Esdras (Ezra and Nehemiah)", "Ἔσδρας Βʹ", None,
     ["Ezra and Nehemiah (Hebrew and English Bibles): chapters 1 to 10 are Ezra, 11 to 23 Nehemiah",
      "1 and 2 Esdras (the Latin Vulgate)", "Esdras B (the Septuagint)",
      "Not the 2 Esdras of English Bibles, which is 4, 5 and 6 Ezra"]),
    ("ESG", "esther", "history", "Esther (with the Greek additions)", "Ἐσθήρ", "esther", []),
    ("JDT", "judith", "history", "Judith", "Ἰουδίθ", None, []),
    ("TOB", "tobit", "history", "Tobit", "Τωβίτ", None, ["Tobias (the Douay-Rheims)"]),
    ("1MA", "1-maccabees", "history", "1 Maccabees", "Μακκαβαίων Αʹ", None, []),
    ("2MA", "2-maccabees", "history", "2 Maccabees", "Μακκαβαίων Βʹ", None, []),
    ("3MA", "3-maccabees", "history", "3 Maccabees", "Μακκαβαίων Γʹ", None, []),
    ("4MA", "4-maccabees", "history", "4 Maccabees", "Μακκαβαίων Δʹ", None, []),
    ("PSA", "psalms", "poetry", "Psalms", "Ψαλμοί", "psalms",
     ["The Greek numbering, which the Latin Vulgate follows: Psalms 10 to 147 run one behind the Hebrew and English"]),
    ("MAN", "prayer-of-manasseh", "poetry", "Prayer of Manasseh", "Προσευχὴ Μανασσῆ", None,
     ["One of the Odes printed after the Psalms in Greek Bibles"]),
    ("PRO", "proverbs", "poetry", "Proverbs", "Παροιμίαι", "proverbs", []),
    ("ECC", "ecclesiastes", "poetry", "Ecclesiastes", "Ἐκκλησιαστής", "ecclesiastes", ["Qoheleth (the Hebrew title)"]),
    ("SNG", "song-of-songs", "poetry", "Song of Songs", "Ἆισμα ᾈσμάτων", "song-of-solomon",
     ["Song of Solomon (the King James Version)", "Canticle of Canticles (the Douay-Rheims)"]),
    ("JOB", "job", "poetry", "Job", "Ἰώβ", "job", []),
    ("WIS", "wisdom", "poetry", "Wisdom of Solomon", "Σοφία Σαλωμῶνος", None, []),
    ("SIR", "sirach", "poetry", "Sirach", "Σοφία Σειράχ", None, ["Ecclesiasticus (the Latin Vulgate)", "Ben Sira"]),
    ("HOS", "hosea", "prophets", "Hosea", "Ὡσηέ", "hosea", ["Osee (the Douay-Rheims)"]),
    ("AMO", "amos", "prophets", "Amos", "Ἀμώς", "amos", []),
    ("MIC", "micah", "prophets", "Micah", "Μιχαίας", "micah", ["Michaeas (the Douay-Rheims)"]),
    ("JOL", "joel", "prophets", "Joel", "Ἰωήλ", None, []),
    ("OBA", "obadiah", "prophets", "Obadiah", "Ἀβδιού", "obadiah", ["Abdias (the Douay-Rheims)"]),
    ("JON", "jonah", "prophets", "Jonah", "Ἰωνᾶς", "jonah", ["Jonas (the Douay-Rheims)"]),
    ("NAM", "nahum", "prophets", "Nahum", "Ναούμ", "nahum", []),
    ("HAB", "habakkuk", "prophets", "Habakkuk", "Ἀμβακούμ", "habakkuk", ["Habacuc (the Douay-Rheims)"]),
    ("ZEP", "zephaniah", "prophets", "Zephaniah", "Σοφονίας", "zephaniah", ["Sophonias (the Douay-Rheims)"]),
    ("HAG", "haggai", "prophets", "Haggai", "Ἀγγαῖος", "haggai", ["Aggeus (the Douay-Rheims)"]),
    ("ZEC", "zechariah", "prophets", "Zechariah", "Ζαχαρίας", "zechariah", []),
    ("MAL", "malachi", "prophets", "Malachi", "Μαλαχίας", None, []),
    ("ISA", "isaiah", "prophets", "Isaiah", "Ἠσαΐας", "isaiah", ["Esaias (Brenton and the King James New Testament)"]),
    ("JER", "jeremiah", "prophets", "Jeremiah", "Ἱερεμίας", None,
     ["The Greek order of chapters: the oracles on the nations (Hebrew 46 to 51) are chapters 26 to 31, and Hebrew 26 to 45 are 33 to 51"]),
    ("BAR", "baruch", "prophets", "Baruch", "Βαρούχ", None, []),
    ("LAM", "lamentations", "prophets", "Lamentations", "Θρῆνοι", "lamentations", []),
    ("LJE", "letter-of-jeremiah", "prophets", "Letter of Jeremiah", "Ἐπιστολὴ Ἰερεμίου", None,
     ["Baruch 6 (the Latin Vulgate and the King James Version)"]),
    ("EZK", "ezekiel", "prophets", "Ezekiel", "Ἰεζεκιήλ", "ezekiel", []),
    ("SUS", "susanna", "prophets", "Susanna", "Σουσάννα", None, ["Daniel 13 (the Latin Vulgate)"]),
    ("DAG", "daniel", "prophets", "Daniel (with the Song of the Three)", "Δανιήλ", "daniel", []),
    ("BEL", "bel-and-the-dragon", "prophets", "Bel and the Dragon", "Βὴλ καὶ Δράκων", None, ["Daniel 14 (the Latin Vulgate)"]),
]


def esv_map():
    """How an ESV chapter finds its Greek chapter where the numbering differs: {ESV slug: [[LXX slug, {ESV chapter: LXX chapter}]]}."""
    psalms = {}
    for n in range(1, 151):
        if n <= 8 or n >= 148:
            psalms[n] = n
        elif n in (9, 10):
            psalms[n] = 9
        elif n in (114, 115):
            psalms[n] = 113
        elif n == 116:
            psalms[n] = 114  # 116:1-9 is Greek 114, 116:10-19 Greek 115
        elif n == 147:
            psalms[n] = 146  # 147:1-11 is Greek 146, 147:12-20 Greek 147
        else:
            psalms[n] = n - 1
    jer = {n: n for n in range(1, 26)}
    jer.update({n: n + 7 for n in range(26, 44)})  # Hebrew 26 to 43 are Greek 33 to 50
    jer.update({44: 51, 45: 51, 46: 26, 47: 29, 48: 31, 49: 30, 50: 27, 51: 28, 52: 52})
    return {
        "psalms": ["psalms", psalms],
        "jeremiah": ["jeremiah", jer],
        "joel": ["joel", {1: 1, 2: 2, 3: 4}],  # the ESV's 2:28-32 is Greek chapter 3, its chapter 3 Greek 4
        "malachi": ["malachi", {1: 1, 2: 2, 3: 3, 4: 3}],  # the ESV's chapter 4 is Greek 3:19-24
        "ezra": ["2-esdras", {n: n for n in range(1, 11)}],
        "nehemiah": ["2-esdras", {n: n + 10 for n in range(1, 14)}],
    }


def usfm(edition):
    tag = EDITIONS[edition]
    path = os.path.join(CACHE, tag + ".zip")
    if not os.path.exists(path):
        os.makedirs(CACHE, exist_ok=True)
        url = "https://ebible.org/Scriptures/%s_usfm.zip" % tag
        with urllib.request.urlopen(urllib.request.Request(url, headers={"User-Agent": UA}), timeout=300) as r:
            open(path, "wb").write(r.read())
    files = {}
    z = zipfile.ZipFile(path)
    for name in z.namelist():
        m = re.match(r"\d+-([0-9A-Z]{3})" + re.escape(tag) + r"\.usfm$", os.path.basename(name))
        if m:
            files[m.group(1)] = chapters_of(z.read(name).decode("utf-8-sig"))
    return files


def tidy(text):
    """Brenton's brackets round the Greek additions come with a space inside them: "[ In the second year"."""
    return re.sub(r"\[\s+", "[", re.sub(r"\s+\]", "]", text))


def merge(eng, grc):
    """One chapter's verses: the English with the Greek of the same number; repeated Greek numbers are joined."""
    greek = {}
    for v, t in grc:
        greek[v] = (greek[v] + " " + t) if v in greek else t
    out, seen = [], set()
    for v, t in eng:
        if v in seen:
            out[-1]["t"] += " " + t
            continue
        seen.add(v)
        verse = {"n": v, "t": tidy(t)}
        if v in greek:
            verse["o"] = greek[v]
        out.append(verse)
    missing = sorted(set(greek) - seen)
    return out, missing


def main():
    grc, eng = usfm("grc"), usfm("eng")
    os.makedirs(OUT, exist_ok=True)
    index = {"sections": [], "books": [], "esv": esv_map(), "esv_same": {}}
    for sid, title in SECTIONS:
        index["sections"].append({"id": sid, "title": title})
    total = 0
    for code, slug, section, name, greek_name, esv, also in BOOKS:
        chapters = []
        for c in sorted(eng[code]):
            verses, missing = merge(eng[code][c], grc[code].get(c, []))
            assert not missing, "%s %d: Greek verses with no English: %s" % (code, c, missing)
            chapters.append({"n": c, "verses": verses})
        bare = sum(1 for ch in chapters for v in ch["verses"] if "o" not in v)
        with open(os.path.join(OUT, slug + ".json"), "w", encoding="utf-8") as f:
            json.dump({"slug": slug, "name": name, "greek": greek_name, "chapters": chapters}, f, ensure_ascii=False, separators=(",", ":"))
            f.write("\n")
        index["books"].append({"slug": slug, "section": section, "name": name, "greek": greek_name, "chapters": len(chapters), "also_called": also})
        if esv:
            index["esv_same"][esv] = slug
        count = sum(len(ch["verses"]) for ch in chapters)
        total += count
        print("%-36s %3d chapters %5d verses%s" % (name, len(chapters), count, ("  (%d without Greek)" % bare) if bare else ""))
    for esv in index["esv"]:
        index["esv_same"].pop(esv, None)
    with open(os.path.join(OUT, "index.json"), "w", encoding="utf-8") as f:
        json.dump(index, f, ensure_ascii=False, indent=1)
        f.write("\n")
    print("%d books, %d verses" % (len(BOOKS), total))
    return 0


if __name__ == "__main__":
    sys.exit(main())

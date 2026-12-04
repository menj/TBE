#!/usr/bin/env python3
"""Build the deuterocanonical books and Ezra Sutu'el from the King James Version Apocrypha (data/further/).

Source: the King James Version with the Apocrypha (1769 Oxford text), public domain, in the USFM files of
eBible.org (https://ebible.org/Scriptures/eng-kjv_usfm.zip). The script downloads them once into
tools/.cache/kjva/ (git-ignored).

Each book of the prepared sections of data/canons.json that the KJV Apocrypha has is written as
data/further/{slug}.json. Two are put together from parts: the Additions to Daniel (the Song of the Three, Susanna,
Bel and the Dragon, each a titled chapter) and the three parts of 2 Esdras: 5 Ezra (chapters 1 and 2), Ezra Sutu'el, which is chapters 3 to 14 of 2 Esdras (4 Ezra), the
book the Ethiopian church reads, and 6 Ezra (chapters 15 and 16); their chapters keep their 2 Esdras numbers as titles. Footnotes and the KJV's
italics marks are left out; the words are the KJV's.

The KJV lacks 2 Esdras 7:36-105, the passage cut from the main Latin manuscripts and found again by R. L. Bensly
(1875). Ezra Sutu'el takes it from the English Revised Version Apocrypha (1895), public domain, from eBible.org
(https://ebible.org/eng-rv/2ES07.htm, kept in tools/.cache/kjva/), and the KJV's 7:36-70 become 7:106-140, as in
the Revised Version and modern editions. The Revised Version's notes are left out.

Usage:  python3 tools/build_kjva.py
"""
import json, os, re, sys, urllib.request, zipfile

ROOT = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..")
CACHE = os.path.join(ROOT, "tools", ".cache", "kjva")
OUT = os.path.join(ROOT, "data", "further")
URL = "https://ebible.org/Scriptures/eng-kjv_usfm.zip"
RV_URL = "https://ebible.org/eng-rv/2ES07.htm"
UA = "thebible.exposed-importer/1.0 (https://thebible.exposed/)"
# slug: (name, [(USFM code, title or None, first chapter, last chapter)])
BOOKS = {
    "tobit": ("Tobit", [("TOB", None, 1, 99)]),
    "judith": ("Judith", [("JDT", None, 1, 99)]),
    "wisdom": ("Wisdom of Solomon", [("WIS", None, 1, 99)]),
    "sirach": ("Sirach (Ecclesiasticus)", [("SIR", None, 1, 99)]),
    "baruch": ("Baruch, with the Letter of Jeremiah", [("BAR", None, 1, 99)]),
    "1-maccabees": ("1 Maccabees", [("1MA", None, 1, 99)]),
    "2-maccabees": ("2 Maccabees", [("2MA", None, 1, 99)]),
    "esther-additions": ("Additions to Esther", [("ESG", "chapters", 1, 99)]),
    "daniel-additions": ("Additions to Daniel", [("S3Y", "The Song of the Three Holy Children", 1, 99), ("SUS", "Susanna", 1, 99), ("BEL", "Bel and the Dragon", 1, 99)]),
    "1-esdras": ("1 Esdras", [("1ES", None, 1, 99)]),
    "prayer-of-manasseh": ("Prayer of Manasseh", [("MAN", None, 1, 99)]),
    "4-ezra": ("Ezra Sutu'el (4 Ezra, 2 Esdras 3–14)", [("2ES", "2 Esdras", 3, 14)]),
    "5-ezra": ("5 Ezra (2 Esdras 1–2)", [("2ES", "2 Esdras", 1, 2)]),
    "6-ezra": ("6 Ezra (2 Esdras 15–16)", [("2ES", "2 Esdras", 15, 16)]),
}


def usfm():
    path = os.path.join(CACHE, "eng-kjv_usfm.zip")
    if not os.path.exists(path):
        os.makedirs(CACHE, exist_ok=True)
        with urllib.request.urlopen(urllib.request.Request(URL, headers={"User-Agent": UA}), timeout=300) as r:
            open(path, "wb").write(r.read())
    z = zipfile.ZipFile(path)
    files = {}
    for name in z.namelist():
        m = re.match(r"\d+-([0-9A-Z]{3})eng-kjv\.usfm$", os.path.basename(name))
        if m:
            files[m.group(1)] = z.read(name).decode("utf-8-sig")
    return files


def clean(text):
    text = re.sub(r"\\f .*?\\f\*", "", text)  # footnotes
    text = re.sub(r"\\x .*?\\x\*", "", text)  # cross references
    text = re.sub(r"\\w ([^|\\]*)\|[^\\]*\\w\*", r"\1", text)
    text = re.sub(r"\\\+?[a-z]+\d?\*?", "", text)  # character markers (\add, \nd, \wj ...), opening and closing
    return re.sub(r"\s+", " ", text).strip()


def chapters_of(src):
    """{chapter: [(verse, text)]} from a USFM book."""
    out, ch = {}, 0
    for line in src.splitlines():
        m = re.match(r"\\c (\d+)", line)
        if m:
            ch = int(m.group(1))
            out[ch] = []
            continue
        if not ch:
            continue
        for part in re.split(r"(?=\\v \d+)", line):
            m = re.match(r"\\v (\d+)\S* ?(.*)", part)
            if m:
                out[ch].append([int(m.group(1)), m.group(2)])
            elif out[ch] and not re.match(r"\\(c|s\d?|ms|mt\d?|h|toc\d|id|ide|d|r)\b", part):
                out[ch][-1][1] += " " + re.sub(r"^\\(p|q\d?|m|pi\d?|nb|b|li\d?)\b", "", part)
    return {c: [(v, clean(t)) for v, t in vs if clean(t)] for c, vs in out.items()}


def fragment():
    """2 Esdras 7:36-105 from the English Revised Version (1895), as {verse: text}."""
    import html
    path = os.path.join(CACHE, "eng-rv-2ES07.htm")
    if not os.path.exists(path):
        os.makedirs(CACHE, exist_ok=True)
        req = urllib.request.Request(RV_URL, headers={"User-Agent": UA})
        with urllib.request.urlopen(req) as r, open(path, "wb") as f:
            f.write(r.read())
    s = open(path, encoding="utf-8").read()
    s = re.sub(r'<a [^>]*class="notemark".*?</a>', "", s, flags=re.S)
    s = re.split(r'class="footnote', s)[0]
    s = re.sub(r'<span class="verse" id="V(\d+)">.*?</span>', r"\n@@\1 ", s)
    s = html.unescape(re.sub(r"<[^>]+>", " ", s))
    out = {}
    for n, t in re.findall(r"@@(\d+) ([^@]*)", s):
        if 36 <= int(n) <= 105:
            t = re.sub(r"\s+", " ", t).strip()
            out[int(n)] = re.sub(r" ([,.;:?!])", r"\1", t)
    assert sorted(out) == list(range(36, 106)), "the Revised Version page lacks some of 7:36-105"
    return out


def main():
    files = usfm()
    for slug, (name, parts) in BOOKS.items():
        chapters = []
        for code, title, lo, hi in parts:
            src = chapters_of(files[code])
            for c in sorted(src):
                if lo <= c <= hi:
                    ch = {"n": len(chapters) + 1, "heading": "", "verses": [{"n": v, "t": t} for v, t in src[c]]}
                    if title == "2 Esdras":
                        ch["title"] = "2 Esdras %d" % c
                        if c == 7:
                            rv = fragment()
                            kjv = ch["verses"]
                            assert len(kjv) == 70, "2 Esdras 7 in the KJV should have 70 verses"
                            ch["verses"] = kjv[:35] + [{"n": n, "t": rv[n]} for n in range(36, 106)] + [
                                {"n": v["n"] + 70, "t": v["t"]} for v in kjv[35:]]
                    elif title == "chapters":
                        ch["title"] = "Chapter %d" % c
                    elif title:
                        ch["title"] = title + ("" if len(src) == 1 else " %d" % c)
                    chapters.append(ch)
        if any("title" in c for c in chapters):
            for c in chapters:
                c.setdefault("title", "Chapter %d" % c["n"])
        note = "The King James Version of 1611 in the Oxford text of 1769, from eBible.org."
        if slug == "4-ezra":
            note = "Ezra Sutu'el is chapters 3 to 14 of 2 Esdras (4 Ezra); the KJV translates the Latin, while the Ethiopian church reads the Ge'ez. " + note + (
                " The KJV lacks 2 Esdras 7:36-105, recovered by R. L. Bensly in 1875; those verses are the English Revised"
                " Version Apocrypha (1895), public domain, from eBible.org, and the KJV's 7:36-70 are numbered 7:106-140.")
        if slug == "5-ezra":
            note = "5 Ezra is chapters 1 and 2 of 2 Esdras, a Christian writing of the second century put before 4 Ezra in the Latin Bible; it is not in the Ge'ez book. " + note
        if slug == "6-ezra":
            note = "6 Ezra is chapters 15 and 16 of 2 Esdras, a Christian writing of the third century put after 4 Ezra in the Latin Bible; it is not in the Ge'ez book. " + note
        data = {
            "slug": slug,
            "name": name,
            "language": {"4-ezra": "Latin (translated); Ge'ez in the Ethiopian church", "5-ezra": "Latin",
                         "6-ezra": "Latin (a few verses also in Greek)"}.get(slug, "Greek"),
            "translation": "King James Version",
            "source": {
                "title": "King James Version with the Apocrypha (eBible.org)",
                "url": "https://ebible.org/kjv/",
                "credit": "The King James Version",
                "short": "King James Version",
                "note": note,
                "licence": "Public domain",
                "licence_url": "",
                "translator": {"type": "Organization", "name": "The King James Version translators", "url": ""},
            },
            "chapters": chapters,
        }
        with open(os.path.join(OUT, slug + ".json"), "w", encoding="utf-8") as f:
            json.dump(data, f, ensure_ascii=False, indent=1)
            f.write("\n")
        print("%s: %d chapters, %d verses" % (name, len(chapters), sum(len(c["verses"]) for c in chapters)))
    return 0


if __name__ == "__main__":
    sys.exit(main())

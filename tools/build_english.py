#!/usr/bin/env python3
"""
Build data/en/{kjv,asv,web,bsb,rv,ylt,dby,wbt,bbe}/{book}.json: nine English translations in the public domain,
from the USFM files of eBible.org (the first three 0.10.67, the others 0.10.83). One file a book: {"chapters": [{"1": "text", "2": "..."}, ...]}, numbered as printed, which is
the ESV's numbering. The World English Bible prints Romans 16:25-27 as 14:24-26; it is filed here under the usual numbers.
A verse the translation leaves out, such as Acts 8:37 in the ASV, has no entry.

    python3 -I tools/build_english.py <folder>

<folder> holds the three unpacked archives, each in a folder of its own name:
    https://ebible.org/Scriptures/eng-kjv2006_usfm.zip    King James Version, the standard text of 1769
    https://ebible.org/Scriptures/eng-asv_usfm.zip        American Standard Version, 1901
    https://ebible.org/Scriptures/engwebp_usfm.zip        World English Bible
    https://ebible.org/Scriptures/engbsb_usfm.zip         Berean Standard Bible, 2023
    https://ebible.org/Scriptures/eng-rv_usfm.zip         Revised Version, 1885
    https://ebible.org/Scriptures/engylt_usfm.zip         Young's Literal Translation, 1898
    https://ebible.org/Scriptures/engDBY_usfm.zip         Darby Translation, 1890
    https://ebible.org/Scriptures/engwebster_usfm.zip     Webster Bible, 1833
    https://ebible.org/Scriptures/engBBE_usfm.zip         Bible in Basic English, 1949

The Douay-Rheims (engDRA) and Geneva (enggnv) Bibles were tried and left out: their Psalms, Esther, Job and Daniel are
numbered differently from the ESV, which this script's check against the ESV's verses reports.

The words are not changed: the World English Bible may be copied freely, but its name may not be used for a text that
has been altered. Footnotes, headings, psalm titles and Strong's numbers are left out.
"""
import collections
import glob
import json
import os
import re
import sys

ROOT = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..")
SOURCES = {
    "kjv": "eng-kjv2006", "asv": "eng-asv", "web": "engwebp",
    "bsb": "engbsb", "ylt": "engylt", "dby": "engDBY", "rv": "eng-rv", "wbt": "engwebster",
    "bbe": "engBBE",
}
CODES = ("GEN EXO LEV NUM DEU JOS JDG RUT 1SA 2SA 1KI 2KI 1CH 2CH EZR NEH EST JOB PSA PRO ECC SNG ISA JER LAM EZK DAN "
         "HOS JOL AMO OBA JON MIC NAM HAB ZEP HAG ZEC MAL MAT MRK LUK JHN ACT ROM 1CO 2CO GAL EPH PHP COL 1TH 2TH 1TI "
         "2TI TIT PHM HEB JAS 1PE 2PE 1JN 2JN 3JN JUD REV").split()
# Whole lines that are not the text of a verse.
SKIP = {"id", "ide", "h", "toc1", "toc2", "toc3", "mt1", "mt2", "mt3", "mt4", "ip", "is1", "ib", "s1", "ms1", "d", "sp", "cl", "qc", "ili", "b", "r", "s2", "mr", "qa", "ms2"}
KNOWN = {"p", "m", "nb", "q1", "q2", "q3", "pi1", "mi", "li1", "li2", "pmo", "pc", "qr", "v", "c"}
INLINE = "w wj add nd qs k bk tl sc it bd wh".split()


def clean(text):
    """The words of a line: no notes, no Strong's numbers, no markers."""
    text = re.sub(r"\\(f|x)\b.*?\\\1\*", "", text)
    text = re.sub(r"\\\+?w ([^|\\]*)\|[^\\]*\\\+?w\*", r"\1", text)
    text = re.sub(r"\\\+?(?:" + "|".join(INLINE) + r")(?:\*| )", "", text)
    text = text.replace("¶", " ")
    text = re.sub(r"\[Selah(?!\])", "[Selah]", text)  # the ASV file leaves the bracket open
    text = re.sub(r"\s+", " ", text).strip()
    if "\\" in text or "|" in text:
        sys.exit("a marker is left in: " + text[:200])
    return text


def book(path):
    chapters, verse = [], 0
    raw = open(path, encoding="utf-8-sig").read()
    raw = re.sub(r"\\(f|x)\b.*?\\\1\*", "", raw, flags=re.S)
    for line in raw.split("\n"):
        line = line.strip()
        if not line:
            continue
        m = re.match(r"\\([a-z0-9]+)(?:\s+(.*))?$", line)
        tag, rest = (m.group(1), m.group(2) or "") if m else ("", line)
        if tag in INLINE:  # a line that opens with a marked word
            tag, rest = "", line
        if tag == "c":
            chapters.append(collections.OrderedDict())
            verse = 0
            continue
        if tag in SKIP:
            continue
        if tag and tag not in KNOWN:
            sys.exit(f"{path}: unknown marker {tag}")
        if tag == "v":
            n, _, rest = rest.partition(" ")
            if not n.isdigit() or n in chapters[-1]:
                sys.exit(f"{path}: verse {n} in chapter {len(chapters)}")
            verse = int(n)
            chapters[-1][str(verse)] = ""
        text = clean(rest)
        if text and verse:
            chapters[-1][str(verse)] = (chapters[-1][str(verse)] + " " + text).strip()
        elif text:
            sys.exit(f"{path}: words outside a verse in chapter {len(chapters)}: {text[:80]}")
    return chapters


def main():
    if len(sys.argv) != 2:
        sys.exit(__doc__)
    books = json.load(open(os.path.join(ROOT, "data/books.json"), encoding="utf-8"))
    for name, folder in SOURCES.items():
        out = os.path.join(ROOT, "data/en", name)
        os.makedirs(out, exist_ok=True)
        verses = 0
        for code, meta in zip(CODES, books):
            found = glob.glob(os.path.join(sys.argv[1], folder, "*-" + code + "*.usfm"))
            if len(found) != 1:
                sys.exit(f"{name} {code}: {len(found)} files")
            chapters = book(found[0])
            if len(chapters) != meta["chapters"]:
                sys.exit(f"{name} {code}: {len(chapters)} chapters")
            if name == "web" and code == "ROM":
                for old, new in ((24, 25), (25, 26), (26, 27)):
                    chapters[15][str(new)] = chapters[13].pop(str(old))
            for i, chapter in enumerate(chapters):
                chapters[i] = {n: text for n, text in chapter.items() if text}
            own = set()
            for i, chapter in enumerate(chapters, 1):
                verses += len(chapter)
                own |= {(i, int(n)) for n in chapter}
            esv = set()
            for i in range(1, meta["chapters"] + 1):
                data = json.load(open(os.path.join(ROOT, "data/esv", meta["slug"], f"{i}.json"), encoding="utf-8"))
                esv |= {(i, v["n"]) for v in data["verses"]}
            if esv - own or own - esv:
                print(f"  {name} {meta['name']}: only here {sorted(own - esv)}, only in the ESV {sorted(esv - own)}")
            with open(os.path.join(out, meta["slug"] + ".json"), "w", encoding="utf-8") as f:
                json.dump({"chapters": chapters}, f, ensure_ascii=False, separators=(",", ":"))
                f.write("\n")
        print(name, verses, "verses")


main()

#!/usr/bin/env python3
"""Build the Epistle to the Laodiceans (data/further/laodiceans.json) from M. R. James's translation.

Source: M. R. James, The Apocryphal New Testament (Oxford: Clarendon Press, 1924), translated from the Latin,
supplied by the site owner; the copy is kept in tools/.cache/laodiceans/laodiceans-james.txt (git-ignored). James's
introduction is kept as the chapter's heading; the twenty verses follow. Not reworded. Without that copy the English
already in the pack is kept.

The Latin beside it is J. B. Lightfoot's text (St. Paul's Epistles to the Colossians and to Philemon, "Ad Laodicenses"),
from the proofread Project Gutenberg edition: https://www.gutenberg.org/cache/epub/50857/pg50857.txt, saved as
tools/.cache/laodiceans/lightfoot-50857.txt. Lightfoot has no verse 17: he prints "et erit vobis pax" at the end of
verse 16. James numbers those words 17, and the Latin follows James here so that the verses stand side by side.

Usage:  python3 tools/build_laodiceans.py
"""
import json, os, re, sys

ROOT = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..")
SRC = os.path.join(ROOT, "tools", ".cache", "laodiceans", "laodiceans-james.txt")
LATIN = os.path.join(ROOT, "tools", ".cache", "laodiceans", "lightfoot-50857.txt")
OUT = os.path.join(ROOT, "data", "further", "laodiceans.json")


def latin():
    """Lightfoot's Latin by verse number, in James's numbering."""
    text = open(LATIN, encoding="utf-8").read()
    text = text[text.index("Paulus Apostolus non ab hominibus"):text.index("Inc. ad laodicenses F;")]
    text = re.sub(r"#\^\{13\}\w+#", "^{13}", text)  # the Gutenberg link target on verse 13
    parts = re.split(r"\^\{?(\d+)\}?", "^1" + re.sub(r"\s+", " ", text))[1:]
    verses = {int(n): t.strip() for n, t in zip(parts[::2], parts[1::2])}
    peace = "; et erit vobis pax."
    if 17 in verses or not verses[16].endswith(peace):
        raise SystemExit("Lightfoot's verse 16 is not as expected")
    verses[16] = verses[16][: -len(peace)] + ";"
    verses[17] = peace[2:]
    return verses


def english():
    """James's introduction and verses, from his text, or from the pack when that copy is not here."""
    if not os.path.exists(SRC):
        chapter = json.load(open(OUT, encoding="utf-8"))["chapters"][0]
        return chapter["heading"], [{"n": v["n"], "t": v["t"]} for v in chapter["verses"]]
    lines = [l.strip() for l in open(SRC, encoding="utf-8") if l.strip()][1:]  # the title line goes
    intro, verses = [], []
    for line in lines:
        m = re.match(r"^(\d+)\s+(.*)$", line)
        if m:
            verses.append({"n": int(m.group(1)), "t": m.group(2)})
        elif verses:
            verses[-1]["t"] += " " + line
        else:
            intro.append(line)
    return " ".join(intro), verses


def main():
    heading, verses = english()
    original = latin()
    if [v["n"] for v in verses] != sorted(original):
        raise SystemExit("the Latin and the English do not have the same verses")
    for v in verses:
        v["o"] = original[v["n"]]
    data = {
        "slug": "laodiceans",
        "name": "Epistle to the Laodiceans",
        "language": "Latin",
        "translation": "M. R. James, 1924",
        "source": {
            "title": "M. R. James, The Apocryphal New Testament (1924)",
            "url": "https://archive.org/details/JAMESApocryphalNewTestament1924",
            "credit": "The translation from Latin by M. R. James, The Apocryphal New Testament (Oxford: Clarendon Press, 1924)",
            "short": "M. R. James, 1924",
            "note": "The text above the verses is James's introduction.",
            "licence": "Public domain",
            "licence_url": "",
            "translator": {"type": "Person", "name": "M. R. James", "url": "https://en.wikipedia.org/wiki/M._R._James"},
        },
        "original": {
            "lang": "la",
            "name": "Latin",
            "title": "J. B. Lightfoot, St. Paul's Epistles to the Colossians and to Philemon",
            "url": "https://www.gutenberg.org/ebooks/50857",
            "licence": "Public domain",
            "note": "Lightfoot printed “et erit vobis pax” at the end of verse 16 and left out verse 17; it is numbered 17 here, as James numbers it. The word in square brackets is his own, for one he thought had dropped out.",
        },
        "chapters": [{"n": 1, "heading": heading, "verses": verses}],
    }
    with open(OUT, "w", encoding="utf-8") as f:
        json.dump(data, f, ensure_ascii=False, indent=1)
        f.write("\n")
    print("Laodiceans: %d verses" % len(verses))
    return 0


if __name__ == "__main__":
    sys.exit(main())

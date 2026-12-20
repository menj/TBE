#!/usr/bin/env python3
"""Build the Diatessaron (data/further/diatessaron.json) from Hope W. Hogg's translation of the Arabic.

Source: Tatian's Diatessaron, translated from the Arabic by Hope W. Hogg, in The Ante-Nicene Fathers, vol. 9
(ed. Allan Menzies; Edinburgh: T. & T. Clark / New York: Christian Literature Publishing Co., 1896), as transcribed
on earlychristianwritings.com ("The Diatessaron (translation Roberts-Donaldson)"). Public domain. The owner supplied
the page; its text is kept in tools/.cache/diatessaron/diatessaron-hogg.txt (git-ignored).

The text is in sections (chapters here; the copy has fifty-four, with no Section XXXIII). The numbers inside it are
the print's line numbers, not verses, and split sentences, so they are dropped; the page also carries the marker
"Arabic." or "Arabic," where Hogg's footnote named the Arabic word (the footnotes are not in the copy), a gap marked
with x's, and words broken at the end of a line ("com- mands"). The script drops the numbers and markers, joins
broken words, and cuts each section into paragraphs at the print's short lines. Each paragraph is numbered 1, 2, 3
in its section. Not reworded.

Usage:  python3 tools/build_diatessaron.py
"""
import json, os, re, sys

ROOT = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..")
SRC = os.path.join(ROOT, "tools", ".cache", "diatessaron", "diatessaron-hogg.txt")
OUT = os.path.join(ROOT, "data", "further", "diatessaron.json")


def roman(s):
    vals = {"I": 1, "V": 5, "X": 10, "L": 50, "C": 100}
    n = 0
    for a, b in zip(s, s[1:] + " "):
        n += -vals[a] if b in vals and vals[b] > vals[a] else vals[a]
    return n


def main():
    text = open(SRC, encoding="utf-8").read()
    text, _, subs = text.partition("\nSUBSCRIPTIONS")
    parts = re.split(r"\n(SECTION [IVXLC]+)\.\s*\n", text)
    sections = [(roman(h.split()[1]), body, h.split()[1]) for h, body in zip(parts[1::2], parts[2::2])]
    # hyphens the page really has (a word spelled with one elsewhere is kept with it)
    whole = " ".join(b for _, b, _ in sections)
    keep = set(re.findall(r"\b([A-Za-z]+-[a-z]+)\b", whole.replace("-\n", "~")))

    def clean(t):
        t = re.sub(r"\bArabic\b[.,]?\s*", "", t)  # the footnote marks (the word is in no verse of the text itself)
        t = re.sub(r"\bx{4,}\s*", "[\u2026] ", t)  # a gap the copy marks with x's
        t = re.sub(r"(?<!\w)\d{1,3}[.,]?(?!\w)", " ", t)  # the print's line numbers; the text has no other digits

        def join(m):  # a word broken at a line end: "com- mands" -> "commands" unless the hyphen belongs to the word
            w = m.group(1) + "-" + m.group(2)
            return w if w in keep else m.group(1) + m.group(2)
        t = re.sub(r"([A-Za-z]+)-\s+([a-z]+)", join, t)
        t = re.sub(r"\s+", " ", t).strip()
        return t.replace("trou-bled", "troubled")  # a line-end hyphen the check above keeps because the print breaks the word the same way elsewhere

    problems, chapters, total = [], [], 0
    for num, body, numeral in sections:
        # a paragraph ends at a short line: the print's lines are about 80 characters wide
        paras, cur = [], []
        for line in body.strip().split("\n"):
            cur.append(line.strip())
            if len(line.rstrip()) < 62:
                paras.append(" ".join(cur))
                cur = []
        if cur:
            paras.append(" ".join(cur))
        verses = [{"n": k + 1, "t": t} for k, t in enumerate(clean(x) for x in paras) if t]
        if not verses or re.search(r"\d", " ".join(v["t"] for v in verses)):
            problems.append("section %s: digits left or empty" % numeral)
        total += len(verses)
        chapters.append({"n": len(chapters) + 1, "title": "Section %s" % numeral, "heading": "", "verses": verses})
    # the two subscriptions at the end of the manuscripts
    sub = [re.sub(r"\s+", " ", x).strip() for x in re.split(r"\n\s*\d\.\s*IN [A-Z ]+MS\.?\s*\n|\n\s*I\.\s*IN BORGIAN MS\s*\n", subs) if x.strip()]
    chapters.append({"n": len(chapters) + 1, "title": "Subscriptions", "heading": "How the two manuscripts end.", "verses": [{"n": i + 1, "t": t} for i, t in enumerate(sub)]})
    data = {
        "slug": "diatessaron",
        "name": "Diatessaron (Tatian)",
        "language": "Syriac (read here in the Arabic translation)",
        "translation": "Hope W. Hogg, 1896",
        "source": {
            "title": "Tatian's Diatessaron, translated by Hope W. Hogg, The Ante-Nicene Fathers, vol. 9 (1896)",
            "url": "https://www.earlychristianwritings.com/text/diatessaron.html",
            "credit": "The translation from the Arabic by Hope W. Hogg, in The Ante-Nicene Fathers, vol. 9, ed. Allan Menzies (Edinburgh: T. & T. Clark; New York: Christian Literature Publishing Co., 1896), as transcribed on earlychristianwritings.com",
            "short": "Hope W. Hogg, 1896",
            "note": "The copy this text is taken from has no Section XXXIII and one gap (marked [\u2026]). The numbers beside each paragraph are counted here; the print's own line numbers are left out, as are Hogg's footnotes, which gave the Arabic words behind some readings.",
            "licence": "Public domain",
            "licence_url": "",
            "translator": {"type": "Person", "name": "Hope W. Hogg", "url": "https://en.wikipedia.org/wiki/Hope_W._Hogg"},
        },
        "chapters": chapters,
    }
    with open(OUT, "w", encoding="utf-8") as f:
        json.dump(data, f, ensure_ascii=False, indent=1)
        f.write("\n")
    print("Diatessaron: %d sections, %d verses" % (len(chapters) - 1, total))
    for p in problems:
        print("CHECK", p)
    return 0


if __name__ == "__main__":
    sys.exit(main())

#!/usr/bin/env python3
"""Build the concordance (data/concordance/) from the interlinear and the lexicon in this repository.

Writes:
  {h|g}/{n}.json     for Strong's numbers n*100 to n*100+99: {number: {grammar code: {book: "3.16.4 3.17.2"}}}.
                     A place is chapter.verse.word, the word counted from 0 in the interlinear's verse.
  books/{slug}.json  {"n": words in the book, "w": {number: [times used, kind]}}. The kind is one letter:
                     n noun, p proper name, v verb, a adjective or number, r pronoun, t article, e preposition,
                     c conjunction, d adverb, o other.
  books/hebrew.json  the same for the whole Old Testament, and books/greek.json for the whole New Testament
  find.json          [number, word without accents or points, transliteration in plain letters, gloss, times used]
                     for every number the text uses, to find a word by what a reader types.

Words are counted as tools/build_lexicon.py counts them: every Strong's number the interlinear gives, so the
Greek counts include the words that only the later Greek text has, which the interlinear marks.

Usage:  python3 tools/build_concordance.py
"""
import collections, json, os, re, shutil, unicodedata

ROOT = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..")
OUT = os.path.join(ROOT, "data", "concordance")


def load(*path):
    with open(os.path.join(ROOT, *path), encoding="utf8") as f:
        return json.load(f)


def save(data, *path):
    path = os.path.join(OUT, *path)
    os.makedirs(os.path.dirname(path), exist_ok=True)
    with open(path, "w", encoding="utf8") as f:
        json.dump(data, f, ensure_ascii=False, separators=(",", ":"))


def main_segment(code):
    """The part of a Hebrew code that describes the word itself: 'HC/Td/Ncmpa/Sp3ms' -> 'Ncmpa'. As in inc/grammar.php."""
    parts = [p for p in re.sub(r"^[HA]", "", code).split("/") if p]
    while len(parts) > 1 and (parts[-1][0] == "S" or parts[-1] in ("Ta", "Td")):
        parts.pop()
    return parts[-1] if parts else ""


def kind(code, hebrew):
    if hebrew:
        s = main_segment(code)
        if s[:1] == "N":
            return "p" if s[1:2] in ("p", "g") else "n"
        if s[:2] in ("Td", "d"):
            return "t"
        return {"V": "v", "A": "a", "P": "r", "R": "e", "r": "e", "C": "c", "c": "c", "D": "d"}.get(s[:1], "o")
    parts = code.split("-")
    if parts[0] == "N":
        return "p" if parts[-1] in ("P", "L") and len(parts) > 2 or parts[1:2] == ["PRI"] else "n"
    if parts[0] in ("P", "R", "C", "D", "K", "I", "X", "Q", "F"):
        return "r"
    return {"V": "v", "A": "a", "S": "a", "T": "t", "PREP": "e", "CONJ": "c", "COND": "c", "ADV": "d"}.get(parts[0], "o")


def fold(word):
    word = unicodedata.normalize("NFD", word)
    word = "".join(c for c in word if not unicodedata.combining(c)).lower().translate(str.maketrans("ςךםןףץ", "σכמנפצ"))
    return re.sub(r"[^\w ]+", "", word).strip()


def main():
    shutil.rmtree(OUT, ignore_errors=True)
    places = collections.defaultdict(lambda: collections.defaultdict(lambda: collections.defaultdict(list)))
    totals = collections.Counter()
    count = collections.Counter()
    whole = collections.defaultdict(collections.Counter)
    for book in load("data", "books.json"):
        slug = book["slug"]
        folder = os.path.join(ROOT, "data", "interlinear", slug)
        words, kinds = collections.Counter(), collections.defaultdict(collections.Counter)
        for ch in sorted(int(f[:-5]) for f in os.listdir(folder) if f.endswith(".json")):
            data = load("data", "interlinear", slug, "%d.json" % ch)
            hebrew = data["lang"] != "gr"
            for v in sorted(data["v"], key=int):
                for i, w in enumerate(data["v"][v]):
                    # "CONJ + G1565=D": a word made of two, each with its own number and grammar.
                    codes = [c.split("=")[-1].strip() for c in w[4].split(" + ")]
                    for j, num in enumerate(re.findall(r"[GH]\d{4}", w[3])):
                        code = codes[min(j, len(codes) - 1)]
                        places[num][code][slug].append("%d.%s.%d" % (ch, v, i))
                        words[num] += 1
                        kinds[num][kind(code, hebrew)] += 1
        total = sum(words.values())
        totals["hebrew" if hebrew else "greek"] += total
        count.update(words)
        for n in kinds:
            whole[n].update(kinds[n])
        save({"n": total, "w": {n: [c, kinds[n].most_common(1)[0][0]] for n, c in words.most_common()}}, "books", slug + ".json")

    # The two testaments whole, to compare a book or chapter with.
    for lang, letter in (("hebrew", "H"), ("greek", "G")):
        save({"n": totals[lang], "w": {n: [c, whole[n].most_common(1)[0][0]] for n, c in count.most_common() if n[0] == letter}}, "books", lang + ".json")

    shards = collections.defaultdict(dict)
    for num, codes in places.items():
        shards[num[0].lower(), int(num[1:]) // 100][num] = {
            code: {slug: " ".join(at) for slug, at in books.items()} for code, books in codes.items()
        }
    for (lang, n), shard in shards.items():
        save(shard, lang, "%d.json" % n)

    find = []
    for lang in "hg":
        for num, word, gloss, _ in load("data", "lexicon", lang + "-index.json"):
            if count[num]:
                entry = load_entry(num)
                find.append([num, fold(word), fold(entry["s"][0]["t"]), gloss, count[num]])
    save(find, "find.json")
    print("%d Hebrew and %d Greek words, %d numbers" % (totals["hebrew"], totals["greek"], len(places)))


CACHE = {}


def load_entry(num):
    key = "%s/%d.json" % (num[0].lower(), int(num[1:]) // 100)
    if key not in CACHE:
        CACHE[key] = load("data", "lexicon", key)
    return CACHE[key][num]


if __name__ == "__main__":
    main()

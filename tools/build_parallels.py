#!/usr/bin/env python3
"""Build data/gospels/parallels.json, the Gospel parallels (0.10.49).

The order of the passages, their titles and the verses each Gospel gives them come from the owner's two synopsis
tables (sections 1 to 8, then 9 to 18), saved as HTML pages. The pages are not kept in the theme, and the site
names no source for them (owner decision, 18 December 2026).

For every passage the script adds, from the theme's own data:
- each Gospel's word count in Greek, from the STEPBible interlinear in data/interlinear/;
- for every pair of Gospels, how many of those words they share, counted by dictionary form (lemma), each word
  as often as both use it (the size of the multiset intersection), articles and particles included.

Every reference is checked against the verse counts of the bundled ESV: the script stops on one it cannot read
or that runs past the end of a chapter.

Run: python3 -I tools/build_parallels.py SYNOPTIC.html JOHN.html
"""
import html
import json
import os
import re
import sys
from collections import Counter

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
BOOKS = ['matthew', 'mark', 'luke', 'john']

# Titles as the tables print them, with only their typing slips put right.
TITLE_FIXES = {
    'The Time of the Coming. the Parable of the Fig Tree': 'The Time of the Coming. The Parable of the Fig Tree',
    'The Appendix to John. Jesus at the Sea of Tiberias:': 'The Appendix to John. Jesus at the Sea of Tiberias',
    'What Defiles a Person - Traditional and Real': 'What Defiles a Person, Traditional and Real',
}

# A slip put right in the title only: the passage's address was published with it and does not change (0.10.64).
SHOWN_FIXES = {'Capernaurn': 'Capernaum'}


def clean(text):
    return re.sub(r'\s+', ' ', html.unescape(re.sub(r'<[^>]+>', ' ', text))).strip()


def shown(title):
    for slip, right in SHOWN_FIXES.items():
        title = title.replace(slip, right)
    return title


def slug(text):
    text = re.sub(r'[\u2018\u2019\u201c\u201d\'"]', '', text.lower())
    return re.sub(r'[^a-z0-9]+', '-', text).strip('-')


def verse_counts():
    counts = {}
    for book in BOOKS:
        folder = os.path.join(ROOT, 'data', 'esv', book)
        for name in os.listdir(folder):
            with open(os.path.join(folder, name), encoding='utf-8') as fh:
                data = json.load(fh)
            counts[(book, int(data['chapter']))] = max(v['n'] for v in data['verses'])
    return counts


def parse_cell(cell, book, counts, where):
    """'18:24-30 22:28-30' or '16:15, 19' -> [[c1, v1, c2, v2], ...]. 'See Note' -> []."""
    if cell.lower().startswith('see note'):
        return []
    ranges = []
    chapter = None
    for tok in re.split(r'[;,]?\s+', cell.strip()):
        if not tok:
            continue
        m = re.fullmatch(r'(?:(\d+):)?(\d+)[a-d]?(?:-(?:(\d+):)?(\d+)[a-d]?)?', tok)
        if not m or (m[1] is None and chapter is None):
            sys.exit(f'cannot read "{tok}" in {book} "{cell}" ({where})')
        chapter = int(m[1]) if m[1] else chapter
        c1, v1 = chapter, int(m[2])
        c2 = int(m[3]) if m[3] else c1
        v2 = int(m[4]) if m[4] else v1
        for c, v in ((c1, v1), (c2, v2)):
            if v > counts.get((book, c), 0):
                sys.exit(f'{book} {c}:{v} is not in the ESV ({where})')
        if (c2, v2) < (c1, v1):
            sys.exit(f'{book} {cell} runs backwards ({where})')
        ranges.append([c1, v1, c2, v2])
        chapter = c2
    return ranges


def lemmas(book, ranges, cache):
    out = []
    for c1, v1, c2, v2 in ranges:
        for c in range(c1, c2 + 1):
            if (book, c) not in cache:
                with open(os.path.join(ROOT, 'data', 'interlinear', book, f'{c}.json'), encoding='utf-8') as fh:
                    cache[(book, c)] = json.load(fh)['v']
            for v, words in cache[(book, c)].items():
                if (c1, v1) <= (c, int(v)) <= (c2, v2):
                    out += [w[5] for w in words if len(w) > 5 and isinstance(w[5], str) and w[5]]
    return out


def read_table(path):
    with open(path, encoding='utf-8', errors='replace') as fh:
        page = fh.read()
    page = re.sub(r'(?is)<(script|style)[^>]*>.*?</\1>', '', page)
    section, rows = None, []
    for m in re.finditer(r'(?is)<h[1-4][^>]*>(.*?)</h[1-4]>|<tr[^>]*>(.*?)</tr>', page):
        if m[1] is not None:
            section = clean(m[1])
            continue
        cells = [clean(c) for c in re.findall(r'(?is)<t[dh][^>]*>(.*?)</t[dh]>', m[2])]
        if len(cells) == 5 and cells[0] != 'Pericope':
            rows.append((section, cells))
    return rows


def main():
    if len(sys.argv) != 3:
        sys.exit(__doc__)
    counts = verse_counts()
    cache = {}
    sections, passages, seen = [], [], {}
    for path in sys.argv[1:]:
        for section, cells in read_table(path):
            m = re.fullmatch(r'(\d+)\.\s*(.+)', section or '')
            if not m:
                sys.exit(f'no numbered section above "{cells[0]}"')
            if not sections or sections[-1]['n'] != int(m[1]):
                sections.append({'n': int(m[1]), 'title': m[2]})
            title = TITLE_FIXES.get(cells[0], cells[0])
            n = len(passages) + 1
            item = {'id': f'{n}-{slug(title)}', 'n': n, 'section': int(m[1]), 'title': shown(title), 'refs': {}}
            for book, cell in zip(BOOKS, cells[1:]):
                if cell:
                    item['refs'][book] = {'label': cell, 'ranges': parse_cell(cell, book, counts, title)}
            words = {b: lemmas(b, r['ranges'], cache) for b, r in item['refs'].items()}
            item['words'] = {b: len(w) for b, w in words.items()}
            item['shared'] = {}
            present = [b for b in BOOKS if words.get(b)]
            for i, a in enumerate(present):
                for b in present[i + 1:]:
                    item['shared'][f'{a}-{b}'] = sum((Counter(words[a]) & Counter(words[b])).values())
            seen.setdefault(slug(title), []).append(item['id'])
            passages.append(item)
    for item in passages:
        others = [i for i in seen[item['id'].split('-', 1)[1]] if i != item['id']]
        if others:
            item['also'] = others
    out = {
        'method': 'shared Greek words counted by lemma, as a multiset intersection, from the STEPBible interlinear',
        'sections': sections,
        'passages': passages,
    }
    target = os.path.join(ROOT, 'data', 'gospels', 'parallels.json')
    os.makedirs(os.path.dirname(target), exist_ok=True)
    with open(target, 'w', encoding='utf-8') as fh:
        json.dump(out, fh, ensure_ascii=False, separators=(',', ':'))
        fh.write('\n')
    print(f'{len(passages)} passages in {len(sections)} sections -> {target}')


if __name__ == '__main__':
    main()

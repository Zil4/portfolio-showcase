"""Mine category pairs from synthetic daily baskets."""

import re
from collections import Counter, defaultdict
from datetime import datetime
from itertools import combinations
from math import ceil
from pathlib import Path

from database.prepare_library import MONTHS, require

OUTPUT = Path(__file__).resolve().parents[1] / "resources" / "library-associations.json"
MIN_SUPPORT = 2


class Node:
    def __init__(self, item=None, parent=None):
        self.item = item
        self.parent = parent
        self.count = 0
        self.children = {}


def mine(paths, minimum, suffix=()):
    """Grow frequent sets by mining weighted prefix paths of each suffix."""
    counts = Counter()
    for items, weight in paths:
        for item in items:
            counts[item] += weight

    root = Node()
    header = defaultdict(list)
    for items, weight in paths:
        node = root
        frequent = (item for item in items if counts[item] >= minimum)
        for item in sorted(frequent, key=lambda x: (-counts[x], x)):
            if item not in node.children:
                node.children[item] = Node(item, node)
                header[item].append(node.children[item])
            node = node.children[item]
            node.count += weight

    result = {}
    for item, nodes in header.items():
        pattern = tuple(sorted((*suffix, item)))
        result[pattern] = counts[item]
        conditional = []
        for node in nodes:
            prefix = []
            ancestor = node.parent
            while ancestor.item is not None:
                prefix.append(ancestor.item)
                ancestor = ancestor.parent
            if prefix:
                conditional.append((prefix, node.count))
        if conditional:
            result.update(mine(conditional, minimum, pattern))
    return result


def classify(catalog):
    # Accept only a class number on the final catalog line, never a title or year.
    _, separator, number = catalog.rpartition("\n")
    match = re.match(r"^(?:DDC\s*21[,\s]+)?(?:[KD]\.?\s*)?([0-9]{3})(?!\d)", number.strip(), re.I)
    return match[1][0] + "00" if separator and match else None


def summarize(rows):
    baskets = defaultdict(set)
    unknown = Counter()
    for row in rows:
        require(len(row) == 6 and bool(row[2].strip()), "Kolom laporan atau nomor anggota tidak lengkap.")
        try:
            day = datetime.fromisoformat(row[1]).date()
        except ValueError:
            raise ValueError("Tanggal pinjam tidak valid.") from None
        require(day.strftime("%Y-%m") in MONTHS, "Periode di luar triwulan I 2026.")
        key = (row[2].strip(), day)
        basket = baskets[key]
        category = classify(row[5])
        if category:
            basket.add(category)
        else:
            unknown[key] += 1

    require({day.strftime("%Y-%m") for _, day in baskets} == set(MONTHS), "Periode tidak lengkap.")
    minimum = ceil(len(baskets) * MIN_SUPPORT / 100)
    require(minimum >= 5, "Sampel terlalu kecil untuk batas publikasi lima kelompok.")
    patterns = mine([(items, 1) for items in baskets.values()], minimum)
    direct = Counter(pattern for items in baskets.values()
                     for size in range(1, len(items) + 1)
                     for pattern in combinations(sorted(items), size))
    require(patterns == {key: n for key, n in direct.items() if n >= minimum},
            "Hasil FP-Growth berbeda dari penghitungan langsung.")
    pairs = [{"left": key[0], "right": key[1], "count": n}
             for key, n in sorted(patterns.items(), key=lambda x: (-x[1], x[0])) if len(key) == 2]
    require(bool(pairs), "Belum ada pasangan yang memenuhi batas publikasi.")
    return {
        "rows": len(rows), "members": len({member for member, _ in baskets}),
        "groups": len(baskets), "unclassified": unknown.total(),
        "empty": sum(not items for items in baskets.values()),
        "partial": sum(bool(baskets[key]) for key in unknown),
        "multiple": sum(len(items) > 1 for items in baskets.values()),
        "supportFloor": MIN_SUPPORT,
        "categories": {key[0]: n for key, n in sorted(patterns.items()) if len(key) == 1},
        "pairs": pairs,
    }

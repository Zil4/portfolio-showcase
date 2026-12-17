import json
import tempfile
import unittest
from pathlib import Path

from database.mine_associations import classify, mine, summarize
from database.prepare_library import ReportTable


class AssociationMiningTest(unittest.TestCase):
    def test_weighted_prefixes_and_frequent_triples(self):
        paths = [({"a", "b", "c"}, 3), ({"a", "b"}, 2), ({"b", "c", "d"}, 1), (set(), 1)]
        self.assertEqual(mine(paths, 3), {
            ("a",): 5, ("b",): 6, ("c",): 4, ("a", "b"): 5,
            ("a", "c"): 3, ("b", "c"): 4, ("a", "b", "c"): 3,
        })

    def test_classification_uses_only_the_last_catalog_line(self):
        with tempfile.TemporaryDirectory() as folder:
            path = Path(folder) / "table.xls"
            path.write_text("<table><tr><td>1</td><td>100 judul<br><br/>DDC21 K.813</td></tr></table>",
                            encoding="utf-8")
            self.assertEqual(classify(ReportTable(path, keep_breaks=True).rows[0][1]), "800")
            self.assertNotIn("\n", ReportTable(path).rows[0][1])
        self.assertEqual(classify("Buku\nk 912.51"), "900")
        self.assertEqual(classify("Buku\nD 013 [23]"), "000")
        for invalid in ["", "813 judul", "Buku\n2026", "Buku\nK 92", "Buku\nRom-K"]:
            self.assertIsNone(classify(invalid))

    def test_grouping_deduplicates_classes_and_only_exports_aggregates(self):
        rows = []
        for member in range(74):
            for month in range(1, 4):
                for code in ["K 813", "K 812", "K 700"] if member else ["unknown"]:
                    rows.append(("1", f"2026-0{month}-02", f"ID-{member}", "PRIVATE", "INV", f"Title\n{code}"))
        result = summarize(rows)
        self.assertEqual(result["groups"], 222)
        self.assertEqual(result["empty"], 3)
        self.assertEqual(result["categories"], {"800": 219, "700": 219})
        self.assertEqual(result["pairs"], [{"left": "700", "right": "800", "count": 219}])
        for field in ["ID-", "PRIVATE", "INV", "Title", "2026-"]:
            self.assertNotIn(field, json.dumps(result))

    def test_incomplete_members_or_dates_are_rejected(self):
        for member, day in [("", "2026-02-01"), ("x", "2026-04-01"), ("x", "invalid")]:
            with self.assertRaises(ValueError):
                summarize([("1", day, member, "name", "inv", "title\nK 813")])

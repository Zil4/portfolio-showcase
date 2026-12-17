import csv
import json
import tempfile
import unittest
from pathlib import Path

from database.prepare_library import HEADERS, clean_csv, summarize


class LibraryPreparationTest(unittest.TestCase):
    def setUp(self):
        folder = tempfile.TemporaryDirectory()
        self.addCleanup(folder.cleanup)
        self.path = Path(folder.name) / "test.csv"
        self.rows = [
            ["1", "1/2/2026 0:00", "1/4/2026 0:00", "1/3/2026 0:00", "1", "INV01", "Atlas / Penulis", "000 - Karya Umum"],
            ["", "", "", "", "", "", "Cetakan kedua", ""],
            ["2", "2/1/2026 0:00", "2/3/2026 0:00", "2/3/2026 0:00", "0", "INV02", " ATLAS/Penulis", ""],
            ["3", "3/30/2026 0:00", "3/31/2026 0:00", "4/2/2026 0:00", "-2", "", "", "800 - Kesusasteraan"],
        ]

    def read(self):
        with self.path.open("w", encoding="utf-8-sig", newline="") as stream:
            writer = csv.writer(stream)
            writer.writerow(["Laporan Detail Data Bulanan"])
            writer.writerow([*HEADERS, "Nomor Anggota", "Nama Anggota"])
            for row in self.rows:
                writer.writerow([*row, "ID-PRIVAT", "NAMA-PRIVAT"] if row[0] else [*row, "", ""])
        return clean_csv(self.path)

    def test_early_on_time_and_late_returns_use_the_loan_month(self):
        result = summarize(self.read())
        self.assertEqual(result["months"], {
            "2026-01": {"loans": 1, "late": 0},
            "2026-02": {"loans": 1, "late": 0},
            "2026-03": {"loans": 1, "late": 1},
        })
        self.assertEqual(result["periods"]["semua"]["books"], {"Atlas": 2})
        self.assertEqual(result["periods"]["semua"]["titles"], 1)
        self.assertEqual(result["quality"], {"withoutTitle": 1, "withoutClass": 1, "withoutInventory": 1})
        for private in ["PRIVAT", "INV01", "INV02", "Penulis", "Cetakan kedua"]:
            self.assertNotIn(private, json.dumps(result))

    def test_unexpected_sign_or_sequence_stops_processing(self):
        self.rows[-1][4] = "2"
        with self.assertRaisesRegex(ValueError, "Selisih tanggal"):
            self.read()
        self.rows[-1][4] = "-2"
        self.rows[-1][0] = "2"
        with self.assertRaisesRegex(ValueError, "Nomor urut"):
            self.read()

    def test_unexpected_period_is_not_published(self):
        self.rows[-1][1] = "3/30/2025 0:00"
        with self.assertRaisesRegex(ValueError, "Periode"):
            self.read()

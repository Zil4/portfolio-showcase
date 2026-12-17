"""Validate tabular input and summarize synthetic circulation records."""

import csv
import io
import re
from collections import Counter
from datetime import datetime
from html.parser import HTMLParser
from pathlib import Path

OUTPUT = Path(__file__).resolve().parents[1] / "resources" / "library-research.json"
MONTHS = ("2026-01", "2026-02", "2026-03")
HEADERS = ["No.", "Tanggal Pinjam", "Tanggal Jatuh Tempo", "Tanggal Dikembalikan",
           "Jumlah Hari Telat", "Nomor Induk", "Data Bibliografis", "Nomor Klass"]


def require(condition, message):
    if not condition:
        raise ValueError(message)


def text(value):
    return " ".join(value.split())


def clean_csv(path):
    try:
        source = path.read_text(encoding="utf-8-sig")
    except UnicodeDecodeError:
        source = path.read_text(encoding="cp1252")
    rows = csv.reader(io.StringIO(source), strict=True)
    header = next((row for row in rows if row[:8] == HEADERS), None)
    require(header is not None, "Header CSV sirkulasi tidak ditemukan.")
    loans = []
    for row in rows:
        if not any(row):
            continue
        require(len(row) == len(header), f"Kolom CSV tidak lengkap pada baris {rows.line_num}.")
        # Descriptions continue on separate lines in the bibliographic column.
        if not row[0] and not any(row[:6] + row[7:]):
            continue
        require(row[0] == str(len(loans) + 1), f"Nomor urut tidak sesuai pada baris {rows.line_num}.")
        try:
            start, due, returned = (datetime.strptime(x, "%m/%d/%Y %H:%M").date() for x in row[1:4])
            days = int(row[4])
        except ValueError:
            raise ValueError(f"Tanggal atau selisih tidak valid pada baris {rows.line_num}.") from None
        require(start <= due and start <= returned, f"Urutan tanggal salah pada baris {rows.line_num}.")
        require(days == (due - returned).days, f"Selisih tanggal berubah pada baris {rows.line_num}.")
        month = start.strftime("%Y-%m")
        require(month in MONTHS, "Periode di luar triwulan I 2026.")
        category = text(row[7])
        require(not category or re.fullmatch(r"[0-9]00 - [\w ]+", category), "Format DDC tidak dikenal.")
        loans.append({
            "dates": (start, due, returned), "days": days, "month": month,
            "title": text(row[6].partition("/")[0]), "category": category,
            "inventory": row[5].strip(),
        })
    require(set(r["month"] for r in loans) == set(MONTHS), "Ada bulan yang tidak tercakup.")
    return loans


class ReportTable(HTMLParser):
    """The .xls exports are HTML tables. Only retain numbered rows in memory."""

    def __init__(self, path, *, keep_breaks=False):
        super().__init__()
        self.keep_breaks = keep_breaks
        self.rows = []
        self.cell = None
        self.feed(path.read_text(encoding="utf-8-sig"))
        self.close()
        require(bool(self.rows), f"Tidak ada baris data di {path.name}.")

    def handle_starttag(self, tag, attrs):
        if tag == "tr":
            self.row = []
        elif tag in ("td", "th"):
            self.cell = []
        elif tag == "br" and self.keep_breaks and self.cell is not None:
            self.cell.append("\n")

    def handle_data(self, data):
        if self.cell is not None:
            self.cell.append(data)

    def handle_endtag(self, tag):
        if tag in ("td", "th") and self.cell is not None:
            self.row.append("".join(self.cell).strip())
            self.cell = None
        if tag == "tr" and self.row and self.row[0].isdigit():
            require(int(self.row[0]) == len(self.rows) + 1, "Urutan laporan tidak lengkap.")
            self.rows.append(tuple(self.row))


def summarize(loans):
    months = {month: {"loans": 0, "late": 0} for month in MONTHS}
    categories = Counter()
    titles = Counter()
    labels = {}
    for loan in loans:
        month = months[loan["month"]]
        month["loans"] += 1
        month["late"] += int(loan["dates"][2] > loan["dates"][1])
        categories[loan["category"] or "Tanpa klasifikasi"] += 1
        if loan["title"]:
            key = loan["title"].casefold()
            labels.setdefault(key, loan["title"])
            titles[key] += 1

    top = sorted(titles, key=lambda key: (-titles[key], key))[:5]
    summary = {
        "titles": len(titles),
        "categories": dict(categories.most_common()),
        "books": {labels[key]: titles[key] for key in top},
    }
    quality = {
        "withoutTitle": len(loans) - titles.total(),
        "withoutClass": categories["Tanpa klasifikasi"],
        "withoutInventory": sum(not loan["inventory"] for loan in loans),
    }
    return {"months": months, "periods": {"semua": summary}, "quality": quality}

"""Generate the showcase's synthetic data. No input files or network access."""

import argparse
import json
from collections import Counter
from pathlib import Path

from database.mine_associations import summarize as mine_baskets
from database.prepare_library import summarize as circulation

ROOT = Path(__file__).resolve().parents[1] / 'resources'
TITLES = ['Atlas Hujan', 'Ruang Tumbuh', 'Bahasa dan Ingatan', 'Logika Data',
          'Jejak Kota Lama', 'Bumi Setelah Senja']


def quarter():
    """Preserve intentionally missing values to demonstrate quality reporting."""
    loans = []
    for month, count in enumerate([24, 36, 30], 1):
        for i in range(count):
            loans.append({
                'month': f'2026-{month:02}',
                'dates': (1, 8, 9 if i % 4 == 3 else 7),
                'inventory': '' if i == 2 else f'INV-{month}-{i}',
                'title': '' if i == 1 else TITLES[i % len(TITLES)],
                'category': '' if i < 2 else ['800 - Sastra', '500 - Ilmu Murni', '300 - Ilmu Sosial'][i % 3],
            })
    return circulation(loans)


def monthly():
    """Build a separate two-year series. A missing month is not a zero."""
    months = {}
    periods = {}
    for year, start, end in [(2024, 4, 12), (2025, 1, 12), (2026, 1, 3)]:
        for month in range(start, end + 1):
            key = f'{year}-{month:02}'
            months[key] = None if year == 2025 and month >= 9 else {'loans': 8, 'late': 2}
    for year in ['semua', '2024', '2025', '2026']:
        n = sum(bool(m) for k, m in months.items() if year == 'semua' or k.startswith(year))
        counts = Counter(TITLES[i % len(TITLES)] for i in range(n * 8))
        periods[year] = {'titles': len(counts), 'books': dict(counts.most_common(5)),
                         'categories': {'Sastra': n * 4, 'Bahasa': n * 3, 'Ilmu Murni': n}}
    return {'months': months, 'periods': periods}


def associations():
    """Twenty-four fictional members borrow on ten different dates."""
    rows = []
    baskets = ([(500, 800)] * 36 + [(500,)] * 24 + [(800,)] * 60
               + [(300, 600)] * 12 + [(300,)] * 28 + [(600,)] * 44
               + [(900,)] * 36)
    for i, basket in enumerate(baskets):
        day, member = divmod(i, 24)
        for category in basket:
            rows.append(('', f'2026-{1 + day % 3:02}-{day + 1:02}', f'M{member:02}', '', '', f'Demo\n{category}'))
    return mine_baskets(rows)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--check', action='store_true', help='fail if a checked-in file differs')
    args = parser.parse_args()
    for name, data in [('research', quarter()), ('analytics', monthly()), ('associations', associations())]:
        destination = ROOT / f'library-{name}.json'
        contents = json.dumps(data, indent=2, ensure_ascii=False) + '\n'
        if args.check:
            if destination.read_text(encoding='utf-8') != contents:
                raise SystemExit(f'Unexpected content in {destination.name}')
        else:
            destination.write_text(contents, encoding='utf-8', newline='\n')
        print(destination.name)


if __name__ == '__main__':
    main()

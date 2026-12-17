# Portfolio Studio & Data Lab

[![Verify showcase](https://github.com/Zil4/portfolio-showcase/actions/workflows/verify.yml/badge.svg?branch=main)](https://github.com/Zil4/portfolio-showcase/actions/workflows/verify.yml)

I’m **Delan Fauzi**, an Information Systems graduate. I built this Laravel portfolio so I could publish projects from a private editor and let visitors experiment with the analysis behind them. The interface is in Indonesian.

[My live portfolio](https://delan-fauzi.up.railway.app) · [Download the demo video (WebM)](https://raw.githubusercontent.com/Zil4/portfolio-showcase/main/.github/media/walkthrough.webm) · [Run locally](#run-locally)

![Two overlapping circles show how often science and literature appear in the same borrowing group](public/portfolio/rekomendasi.png)

## A question you can test

**If readers borrow science books, how often do they also borrow literature?** In the demo, a borrowing group contains the books one reader borrowed on one day. Of 240 groups, 60 include science (*Ilmu Murni*), 96 include literature (*Sastra*), and 36 include both.

| Metric | Calculation | Result |
| --- | --- | --- |
| Support for the pair | 36 / 240 | 15% |
| Confidence given science | 36 / 60 | 60% |
| Confidence given literature | 36 / 96 | 37.5% |
| Lift | 60% / (96 / 240) | 1.5 |

Open `/data-lab/fp-growth` locally. The initial 20% support threshold hides this pair. Lower it to **15%** and keep confidence at **50%**. Only the science-first rule passes. Lower confidence to **37%** and the reverse rule appears too. Changing the direction changes the denominator.

The [Python miner](database/mine_associations.py) computes the patterns offline. The [Laravel controller](app/Http/Controllers/AssociationController.php) and [browser controls](resources/js/associations.js) filter them using counts so rounding a displayed percentage cannot change the decision.

## Explore the application

| Local path | What to try |
| --- | --- |
| `/` and `/projects` | Browse the fictional profile and open a case study. |
| `/data-lab` | Pick two categories and check the result against the [40 example transactions](public/portfolio/peminjaman-simulasi.csv). |
| `/data-lab/topsis` | Increase the weight of borrowing frequency. Compare the six titles and see how the other weights rebalance to keep the total at 100%. |
| `/data-lab/perpustakaan` | Inspect the four missing months in the two-year series. Gaps stay distinct from months with zero loans. |
| `/admin/login` | Sign in with a local account, edit a project and check the public page. |

The [TOPSIS calculation](app/BookRanking.php) treats shorter loan duration as preferable. It converts publication year into a freshness score and measures how close each book is to the ideal combination of criteria. The ranking depends on those choices.

| Public portfolio | Admin studio |
| --- | --- |
| ![Demo profile for Dara Fajar](.github/media/portfolio.png) | ![Dashboard with visitor and content summaries](.github/media/studio.png) |
| **Library analytics** | **Book ranking** |
| ![Circulation and missing periods](.github/media/analytics.png) | ![Interactive TOPSIS weight controls and ranking](public/portfolio/ranking.png) |

[View the project editor](.github/media/editor.png)

## Architecture

```mermaid
flowchart LR
    Browser[Browser] --- Views[Blade views and JavaScript]
    Views --- Web[Laravel routes and controllers]
    Web --- CMS[Eloquent and SQLite]
    Web --- Rank[TOPSIS in PHP]
    Web --- Data[Aggregate JSON files]
    Data --- Python[Offline Python generator and FP-Growth]
```

- **Frontend** uses Blade, Tailwind CSS 4, JavaScript and Vite. The [TOPSIS controls](resources/js/topsis.js) request updated results from PHP and cancel stale requests.
- **Backend** handles [routing and access controls](routes/web.php), session authentication, content editing, contact messages and private file handling. The studio supports [authenticator codes and recovery codes](app/Http/AdminTwoFactor.php).
- **Data** comes from separate synthetic examples. The quarterly sample, monthly series and association groups answer different questions. Their totals should not be combined. [The generator](database/showcase.py) produces the three JSON files without a network connection. The web server needs no Python runtime.

## Run locally

Use PHP 8.3 with PDO SQLite, mbstring, XML, GD, intl and ZIP, Composer 2, Node.js 24 and npm. Python 3.12 is only needed to regenerate or test the data.

```sh
git clone https://github.com/Zil4/portfolio-showcase.git
cd portfolio-showcase
composer install
php -r "file_exists('.env') || copy('.env.example', '.env');"
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
php artisan key:generate
php artisan migrate --seed
npm ci --ignore-scripts
npm run build
php artisan serve --host=127.0.0.1 --port=8000
```

Open [localhost on port 8000](http://127.0.0.1:8000). The seeds create a fictional profile named **Dara Fajar** and sample projects. The live site has its own content. All screenshots and the video were captured from the local demo.

To try the editor, open a second terminal in the same directory and run `php artisan admin:create`. Enter a local test email and a unique password of at least 12 characters and at most 72 bytes. Then open `/admin/login`. No administrator is seeded. Keep this local setup on the loopback interface.

## Verify the results

```sh
php vendor/bin/phpunit
python -B -m database.showcase --check
python -B -m unittest discover -s tests/Unit -p "test_*.py"
```

The check compares the committed JSON with freshly generated data in memory. Run `python -B -m database.showcase` to regenerate the files after changing a fixture.

[GitHub Actions](.github/workflows/verify.yml) checks tracked files for common secret patterns, audits locked dependencies, builds the frontend and runs the tests. The workflow has read-only repository access and no deployment step.

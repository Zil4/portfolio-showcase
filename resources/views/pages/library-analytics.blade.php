<x-layouts.public title="Library Analytics" description="Telusuri tren peminjaman, ketepatan pengembalian, kategori, dan judul terpopuler dari data simulasi.">
    <article class="wrap lab library" data-library>
        <x-lab-tabs />
        <header class="library-header">
            <div>
                <p class="eyebrow">Data Lab · 03</p>
                <h1>Library <em>Analytics</em></h1>
                @if ($research)
                    <p>Saya mengolah laporan sirkulasi perpustakaan simulasi untuk melihat buku yang paling sering dipinjam dan seberapa sering buku kembali tepat waktu.</p>
                @else
                    <p>Simulasi peminjaman untuk April 2024 hingga Maret 2026. Cakupannya berbeda dari contoh triwulan.</p>
                @endif
            </div>
            <div class="loan-ticket">
                <span>{{ $research ? 'Jan–Mar 2026' : ($year === 'semua' ? 'Semua periode' : $year) }}</span>
                <strong>{{ $loans }}</strong>
                <span>peminjaman · {{ $titles }} judul</span>
            </div>
        </header>

        <div class="library-filter" id="periode">
            <nav aria-label="Sumber data">
                <a href="{{ route('data-lab.library') }}" @if ($research) aria-current="page" @endif>Simulasi triwulan</a>
                <a href="{{ route('data-lab.library', ['sumber' => 'aplikasi']) }}" @if (! $research) aria-current="page" @endif>Simulasi tahunan</a>
            </nav>
            <p>{{ reset($months)['label'] }} – {{ end($months)['label'] }} · {{ $recorded }} bulan tercatat</p>
            @unless ($research)
                <nav class="library-years" aria-label="Tahun peminjaman">
                    @foreach ($years as $option)
                        <a href="{{ route('data-lab.library', ['sumber' => 'aplikasi', 'tahun' => $option]) }}#periode"
                           @if ($option === $year) aria-current="page" @endif>{{ $option === 'semua' ? 'Semua' : $option }}</a>
                    @endforeach
                </nav>
            @endunless
        </div>

        <div class="library-charts">
            <section aria-labelledby="trend-title" class="loan-trend">
                <h2 id="trend-title">Peminjaman per bulan</h2>
                <p>Puncak bulanan mencapai <strong>{{ $peak['loans'] }} peminjaman</strong> pada {{ $peakMonths }}. Pilih bulan untuk melihat detail.</p>
                <div class="loan-graph">
                    <div class="loan-axis" aria-hidden="true">
                        @foreach (range(4, 0) as $tick)
                            <span>{{ $tick * $step }}</span>
                        @endforeach
                    </div>
                    <div class="loan-scroll">
                        <div class="loan-bars">
                            @foreach ($months as $key => $month)
                                @php($selected = $month['label'] === $peak['label'])
                                <button type="button" data-month="{{ $key }}" aria-pressed="{{ $selected ? 'true' : 'false' }}"
                                    aria-label="{{ $month['label'] }} · {{ is_null($month['loans']) ? 'Tidak ada catatan' : $month['loans'].' peminjaman · '.$month['late'].' terlambat' }}">
                                    <span class="loan-column" aria-hidden="true">
                                        @if (is_null($month['loans']))
                                            <i class="loan-gap"></i>
                                        @else
                                            <i style="height: {{ 100 * $month['loans'] / ($step * 4) }}%"><b>{{ $month['loans'] }}</b></i>
                                        @endif
                                    </span>
                                    <span class="loan-month" aria-hidden="true">
                                        @if (count($months) <= 12 || $loop->index % 3 === 0)
                                            {{ $month['short'] }}
                                            @if ($loop->first || str_ends_with($key, '-01'))
                                                <small>{{ substr($key, 0, 4) }}</small>
                                            @endif
                                        @endif
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>
                <output class="loan-detail">{{ $peak['label'] }} · {{ $peak['loans'] }} peminjaman · {{ $peak['late'] }} terlambat</output>
                @if ($recorded < count($months))
                    <p class="gap-note">Arsir menandai September–Desember 2025. Tidak ada catatan untuk keempat bulan ini.</p>
                @endif
            </section>

            <section class="loan-returns" aria-labelledby="return-title">
                <h2 id="return-title">Pengembalian</h2>
                <div class="return-ring">
                    <svg viewBox="0 0 128 128" aria-hidden="true">
                        <circle cx="64" cy="64" r="56"/>
                        <circle cx="64" cy="64" r="56" pathLength="100" stroke-dasharray="{{ $onTime }} 100"/>
                    </svg>
                    <div><strong>{{ number_format($onTime, 1, ',', '.') }}%</strong>tepat waktu</div>
                </div>
                <dl>
                    <div><dt>Tepat waktu</dt><dd>{{ $loans - $late }}</dd></div>
                    <div><dt>Terlambat</dt><dd>{{ $late }}</dd></div>
                </dl>
            </section>
        </div>

        <div class="library-breakdown">
            <section>
                <h2>Peminjaman per kategori</h2>
                <p>Persentase dari {{ $loans }} peminjaman pada periode terpilih.</p>
                <dl>
                    @foreach ($categories as $category => $count)
                        <div @class(['unclassified' => $category === 'Tanpa klasifikasi'])>
                            <dt>{{ $category }}</dt>
                            <dd>{{ $count }} <span>({{ number_format(100 * $count / $loans, 1, ',', '.') }}%)</span></dd>
                            <dd class="category-meter" aria-hidden="true"><i style="width: {{ 100 * $count / $loans }}%"></i></dd>
                        </div>
                    @endforeach
                </dl>
            </section>
            <section>
                <h2>Lima judul teratas</h2>
                <p>Diurutkan berdasarkan jumlah peminjaman, lalu abjad jika sama.</p>
                <ol>
                    @foreach ($books as $book => $count)
                        <li><span>{{ $book }}</span><b>{{ $count }} kali</b></li>
                    @endforeach
                </ol>
                @if ($research)
                    <section class="library-quality" aria-labelledby="quality-title">
                        <h3 id="quality-title">Kualitas data simulasi</h3>
                        <p>Dari {{ $loans }} catatan, {{ $loans - $quality['withoutClass'] }} memiliki nomor klasifikasi DDC. Kolom kosong tetap dicatat agar total peminjaman tidak berubah.</p>
                        <ul>
                            <li>Tanpa nomor klasifikasi <b>{{ $quality['withoutClass'] }}</b></li>
                            <li>Tanpa nomor induk koleksi <b>{{ $quality['withoutInventory'] }}</b></li>
                            <li>Tanpa judul <b>{{ $quality['withoutTitle'] }}</b></li>
                        </ul>
                        <p>Satu catatan bisa memiliki beberapa kolom kosong.</p>
                    </section>
                @endif
            </section>
        </div>

        <details class="library-data">
            <summary>Metode dan tabel bulanan</summary>
            @if ($research)
                <p>Python membentuk contoh tiga bulan dengan beberapa kolom yang sengaja dikosongkan untuk memperlihatkan cara mengukur kelengkapan data.</p>
                <p>Saya mengambil teks sebelum tanda garis miring pertama pada data bibliografis, lalu menyamakan spasi dan kapitalisasi. Hasilnya {{ $titles }} label judul unik dari {{ $loans - $quality['withoutTitle'] }} baris berjudul. Edisi berbeda bisa memiliki judul yang sama.</p>
                <p>Peminjaman dianggap terlambat jika tanggal kembali melewati jatuh tempo.</p>
            @else
                <p>Data sintetis dibuat ulang dengan Python. Total judul unik dihitung ulang untuk setiap periode. Cakupan bulan tiap tahun berbeda, sehingga total tahunan tidak langsung sebanding.</p>
            @endif
            <p>Setiap catatan peminjaman dihitung sekali berdasarkan bulan pinjam. Semua buku dalam rekap sudah dikembalikan. Pengembalian setelah tanggal jatuh tempo dihitung terlambat.</p>
            <table>
                <caption class="sr-only">Peminjaman berdasarkan bulan pinjam</caption>
                <thead><tr><th>Bulan</th><th>Pinjam</th><th>Tepat waktu</th><th>Terlambat</th></tr></thead>
                <tbody>
                    @foreach ($months as $key => $month)
                        <tr data-period="{{ $key }}">
                            <th scope="row">{{ $month['label'] }}</th>
                            @if (is_null($month['loans']))
                                <td colspan="3">Tidak ada catatan</td>
                            @else
                                <td>{{ $month['loans'] }}</td>
                                <td>{{ $month['loans'] - $month['late'] }}</td>
                                <td>{{ $month['late'] }}</td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <a class="action" download="peminjaman-{{ $research ? 'penelitian-2026-Q1' : 'aplikasi-'.$year }}.csv" hidden>Unduh rekap CSV</a>
        </details>
    </article>
</x-layouts.public>

<x-layouts.public title="Simulator TOPSIS" description="Uji lima bobot untuk menyusun peringkat enam buku simulasi dengan metode TOPSIS.">
    <article class="wrap lab topsis" data-topsis>
        <x-lab-tabs />
        <header class="topsis-intro">
            <div>
                <p class="eyebrow">Data Lab · 02</p>
                <h1>Buku mana yang <em>unggul?</em></h1>
                <p>Ubah prioritas untuk melihat bagaimana TOPSIS mengurutkan enam buku fiktif. Semua nilai di sini merupakan <strong>data simulasi</strong>.</p>
            </div>
            <div class="book-fan" aria-hidden="true">
                <span>Logika<br>Data</span><span>Atlas<br>Hujan</span><span>Jejak Kota<br>Lama</span>
            </div>
        </header>

        <div class="topsis-grid">
            <form action="{{ route('data-lab.topsis', [], false) }}" method="get" data-results="{{ route('data-lab.results', [], false) }}">
                <div class="weight-heading">
                    <h2>Bobot kriteria</h2>
                    <a href="{{ route('data-lab.topsis', [], false) }}" data-reset>Atur ulang</a>
                </div>
                <p data-instructions>Pastikan total bobot 100% sebelum menghitung.</p>
                @foreach ($criteria as $code => $criterion)
                    <label class="weight-control">
                        <span><small>{{ $code }}</small> {{ $criterion['name'] }}</span>
                        <output>{{ $weights[$code] }}%</output>
                        <input type="range" name="bobot[{{ $code }}]" value="{{ $weights[$code] }}"
                               data-default="{{ $criterion['weight'] }}" min="0" max="100" step="1"
                               aria-label="{{ $criterion['name'] }}">
                    </label>
                @endforeach
                <div class="weight-total">
                    <span>Total bobot</span>
                    <b>100%</b>
                </div>
                <p class="compact-winner" hidden>Teratas <strong>{{ $books[array_key_first($ranking)]['title'] }}</strong></p>
                <button class="action mt-4" type="submit">Hitung peringkat</button>
            </form>

            <div class="ranking-area">
                <p role="status" class="simulation-status">{{ $invalid ? 'Bobot tidak valid. Bobot awal digunakan kembali.' : '' }}</p>
                <div id="ranking">
                    @include('components.topsis-results')
                </div>
            </div>
        </div>

        <section class="compare-books">
            <div>
                <p class="eyebrow">Data awal</p>
                <h2>Bandingkan buku</h2>
                <p>Empat kriteria pertama mengutamakan nilai tinggi. Untuk durasi pinjam, waktu yang lebih singkat mendapat prioritas.</p>
            </div>
            <div class="comparison-table">
                <div class="comparison-selects" hidden>
                    @foreach (['Buku pertama', 'Buku kedua'] as $label)
                        <label>{{ $label }}
                            <select>
                                @foreach ($books as $id => $book)
                                    <option value="{{ $id }}" @selected($id === array_keys($ranking)[$loop->parent->index])>{{ $book['title'] }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endforeach
                </div>
                <div class="matrix-scroll">
                    <table>
                        <caption class="sr-only">Nilai awal setiap kriteria sebelum normalisasi</caption>
                        <thead>
                            <tr>
                                <th>Kriteria</th>
                                @foreach ($books as $id => $book)
                                    <th data-book="{{ $id }}">{{ $book['title'] }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($criteria as $code => $criterion)
                                <tr>
                                    <th scope="row">{{ $criterion['name'] }}</th>
                                    @foreach ($books as $id => $book)
                                        <td data-book="{{ $id }}">{{ str_replace('.', ',', (string) $book[$code]) }} {{ $criterion['unit'] }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </article>
</x-layouts.public>

<x-layouts.public title="Data Lab" description="Eksplorasi pola peminjaman buku dengan data simulasi. Pilih dua kategori untuk melihat support dan confidence.">
    @php
        $count = $pairs[$category][$other];
        $support = 100 * $count / $total;
        $confidence = 100 * $count / $totals[$category];
    @endphp
    <article class="wrap lab" data-total="{{ $total }}">
        <x-lab-tabs />
        <header class="lab-intro">
            <div>
                <p class="eyebrow">Data Lab · 01</p>
                <h1>Buku apa yang sering<br> dipinjam <em>bersama?</em></h1>
                <p>Pilih dua kategori buku untuk melihat seberapa sering keduanya dipinjam bersama. Semua {{ $total }} transaksi di sini adalah <strong>data simulasi</strong>.</p>
            </div>
            <div class="lab-shelf" role="group" aria-label="Pilih kategori dari rak buku">
                @foreach (array_keys($pairs) as $name)
                    <a href="{{ route('data-lab', ['kategori' => $name]) }}#analisis" data-start="{{ $name }}"
                       aria-current="{{ $category === $name ? 'true' : 'false' }}">
                        <b aria-hidden="true">{{ sprintf('%02d', $loop->iteration) }}</b>{{ $name }}
                    </a>
                @endforeach
            </div>
        </header>

        <section aria-labelledby="choose-category" id="analisis">
            <div class="lab-picker">
                <h2 id="choose-category">Kategori awal</h2>
                <div>
                    @foreach ($totals as $name => $amount)
                        <a href="{{ route('data-lab', ['kategori' => $name]) }}#analisis" data-start="{{ $name }}"
                           aria-current="{{ $category === $name ? 'true' : 'false' }}">{{ $name }}</a>
                    @endforeach
                </div>
            </div>

            <div class="lab-grid">
                <div class="lab-plot">
                    <h2>Dipinjam bersama <span data-category>{{ $category }}</span></h2>
                    <p>Pilih satu baris untuk melihat perhitungannya.</p>
                    @foreach ($pairs as $base => $matches)
                        <table data-base="{{ $base }}" data-amount="{{ $totals[$base] }}" @if ($category !== $base) hidden @endif>
                            <caption class="sr-only">Peminjaman bersama {{ $base }} dalam {{ $totals[$base] }} transaksi</caption>
                            <thead><tr><th>Kategori</th><th>Transaksi</th><th>Confidence</th></tr></thead>
                            <tbody>
                                @foreach ($matches as $name => $amount)
                                    <tr data-pair="{{ $name }}" data-count="{{ $amount }}">
                                        <th scope="row">
                                            <a href="{{ route('data-lab', ['kategori' => $base, 'pasangan' => $name]) }}#hasil"
                                               aria-current="{{ $base === $category && $other === $name ? 'true' : 'false' }}">{{ $name }}</a>
                                        </th>
                                        <td>{{ $amount }}</td>
                                        <td>
                                            <span class="lab-track" aria-hidden="true"><i style="width: {{ 100 * $amount / $totals[$base] }}%"></i></span>
                                            {{ number_format(100 * $amount / $totals[$base], 1, ',', '.') }}%
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endforeach
                    <p class="lab-note">Satu transaksi dapat mencakup beberapa kategori. Persentase tiap baris dihitung terpisah.</p>
                </div>

                <section id="hasil" class="lab-result" aria-labelledby="lab-result-title">
                    <h2 id="lab-result-title">Hasil simulasi</h2>
                    <div aria-live="polite" aria-atomic="true">
                        <p><strong><span data-count>{{ $count }}</span> dari <span data-base-count>{{ $totals[$category] }}</span></strong>
                            transaksi <span data-category>{{ $category }}</span> juga mencakup <span data-other>{{ $other }}</span>.</p>
                        <dl>
                            <div><dt>Support</dt><dd data-support>{{ number_format($support, 1, ',', '.') }}%</dd></div>
                            <div><dt>Confidence</dt><dd data-confidence>{{ number_format($confidence, 1, ',', '.') }}%</dd></div>
                        </dl>
                        <p class="lab-verdict">{{ $support >= 20 && $confidence >= 50 ? 'Memenuhi kedua ambang' : 'Belum memenuhi kedua ambang' }}</p>
                    </div>
                    <form hidden>
                        <div class="flex items-center justify-between">
                            <h3>Uji ambang minimum</h3>
                            <button type="reset">Atur ulang</button>
                        </div>
                        @foreach (['support' => 20, 'confidence' => 50] as $metric => $value)
                            <label>{{ ucfirst($metric) }}
                                <input type="range" name="{{ $metric }}" min="0" max="100" value="{{ $value }}">
                                <output>{{ $value }}%</output>
                            </label>
                        @endforeach
                    </form>
                </section>
            </div>
        </section>

        <section class="lab-method">
            <h2>Cara membaca hasil</h2>
            <div>
                <p><strong>Support</strong> menghitung seberapa sering kedua kategori muncul bersama dari seluruh {{ $total }} transaksi. <strong>Confidence</strong> hanya memakai transaksi yang memuat kategori awal sebagai pembagi.</p>
                <p>Coba pilih Teknologi dan Sains, lalu tukar kategori awalnya. Keduanya muncul bersama 12 kali. Confidence berubah dari 60% (12 dari 20 transaksi Teknologi) menjadi 66,7% (12 dari 18 transaksi Sains).</p>
                <p>Ambang awal untuk support adalah 20% dan untuk confidence 50%. Simulasi ini menghitung pasangan kategori secara langsung. Di CSV, angka 1 berarti kategori hadir dan 0 berarti tidak.</p>
                <div class="flex flex-wrap items-center gap-5">
                    <a class="action" href="{{ asset($source) }}" download>Unduh data CSV</a>
                    @if ($project)
                        <a class="py-3 font-semibold text-brand hover:underline" href="{{ route('projects.show', $project->slug) }}">Baca studi kasus</a>
                    @endif
                </div>
            </div>
        </section>
    </article>
</x-layouts.public>

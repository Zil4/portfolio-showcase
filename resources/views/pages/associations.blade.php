<x-layouts.public title="FP-Growth" description="Eksplorasi pola peminjaman bersama dari data simulasi, Januari hingga Maret 2026.">
    <article class="wrap lab fp" data-associations data-groups="{{ $groups }}" data-peak="{{ $top['count'] }}">
        <x-lab-tabs />
        <header class="lab-intro">
            <div>
                <p class="eyebrow">Data Lab · 04 &nbsp; / &nbsp; FP-Growth</p>
                <h1>Dipinjam pada<br><em>hari yang sama.</em></h1>
                <p>Dalam {{ $groups }} kelompok pinjaman harian, <strong>{{ $top['from'] }}</strong> dan <strong>{{ $top['to'] }}</strong> paling sering muncul bersama. Keduanya tercatat di {{ $top['count'] }} kelompok atau {{ number_format($top['support'], 2, ',', '.') }}% dari sampel peminjam aktif perpustakaan simulasi.</p>
            </div>
            <figure class="fp-overlap">
                <svg viewBox="0 0 450 224" role="img" aria-label="{{ $top['from'] }} tanpa {{ $top['to'] }} sebanyak {{ $top['base'] - $top['count'] }} kelompok, keduanya {{ $top['count'] }}, {{ $top['to'] }} tanpa {{ $top['from'] }} sebanyak {{ $top['target'] - $top['count'] }}.">
                    <defs><clipPath id="fp-left"><circle cx="148" cy="112" r="108"/></clipPath></defs>
                    <circle cx="148" cy="112" r="108" fill="#ffe1e6"/>
                    <circle cx="302" cy="112" r="108" fill="#10141c"/>
                    <circle cx="302" cy="112" r="108" fill="var(--red)" clip-path="url(#fp-left)"/>
                    <g text-anchor="middle" font-size="36" font-weight="700" fill="white">
                        <text x="118" y="124" fill="#10141c">{{ $top['base'] - $top['count'] }}</text>
                        <text x="225" y="124">{{ $top['count'] }}</text>
                        <text x="332" y="124">{{ $top['target'] - $top['count'] }}</text>
                    </g>
                </svg>
                <figcaption><span>{{ $top['from'] }}</span><span>{{ $top['to'] }}</span></figcaption>
            </figure>
        </header>
        <section class="fp-lab" id="aturan" aria-label="Eksplorasi aturan asosiasi">
            <form class="fp-controls" action="{{ route('data-lab.associations') }}#aturan" method="get">
                <h2>Atur batas minimum</h2>
                <label for="fp-support">Support <output for="fp-support">{{ $support }}%</output></label>
                <input id="fp-support" name="support" type="range" min="{{ $data['supportFloor'] }}" max="100" value="{{ $support }}" aria-describedby="fp-support-help">
                <p id="fp-support-help">Kedua kategori muncul bersama di sedikitnya <b data-needed>{{ ceil($support * $groups / 100) }}</b> dari {{ $groups }} kelompok.</p>
                <label for="fp-confidence">Confidence <output for="fp-confidence">{{ $confidence }}%</output></label>
                <input id="fp-confidence" name="confidence" type="range" min="0" max="100" value="{{ $confidence }}" aria-describedby="fp-confidence-help">
                <p id="fp-confidence-help">Persentase kelompok dengan kategori awal yang juga memuat kategori kedua.</p>
                <button class="action" type="submit">Terapkan batas</button>
                <div class="fp-presets">
                    <a href="{{ route('data-lab.associations', ['support' => 2, 'confidence' => 30]) }}#aturan" class="action" data-preset>Coba 2% dan 30%</a>
                    <a href="{{ route('data-lab.associations') }}#aturan" data-preset>Atur ulang</a>
                </div>
            </form>
            <div class="fp-results">
                <p class="eyebrow">Januari – Maret 2026</p>
                <h2 role="status"><span data-matches>{{ $matches }}</span> aturan memenuhi batas</h2>
                <div data-empty @if ($matches) hidden @endif>
                    <p data-reason @if (100 * $top['count'] >= $support * $groups) hidden @endif>Pasangan teratas muncul di {{ $top['count'] }} kelompok. Batas support saat ini memerlukan setidaknya <b data-needed>{{ ceil($support * $groups / 100) }}</b> kelompok.</p>
                    <p data-confidence-reason @if (100 * $top['count'] < $support * $groups) hidden @endif>Ada pasangan yang memenuhi support, tetapi belum ada yang mencapai confidence pilihanmu.</p>
                    <p>Coba turunkan batas untuk melihat pola yang lebih jarang muncul.</p>
                </div>
                <p data-hint @if (! $matches) hidden @endif>Diurutkan berdasarkan confidence. Pilih aturan untuk melihat perhitungannya.</p>
                @foreach ($rules as $rule)
                    <details data-count="{{ $rule['count'] }}" data-base="{{ $rule['base'] }}" @if (! $rule['visible']) hidden @endif>
                        <summary>
                            <span><small>Jika ada</small> {{ $rule['from'] }}<small>, juga ada</small> {{ $rule['to'] }}</span>
                            <span class="fp-metrics">
                                <span>Support <b>{{ number_format($rule['support'], 2, ',', '.') }}%</b></span>
                                <span>Confidence <b>{{ number_format($rule['confidence'], 2, ',', '.') }}%</b></span>
                                <span>Lift <b>{{ number_format($rule['lift'], 2, ',', '.') }}</b></span>
                            </span>
                        </summary>
                        <p>Dari {{ $rule['base'] }} kelompok yang memuat {{ $rule['from'] }}, ada {{ $rule['count'] }} yang juga memuat {{ $rule['to'] }}. Confidence dihitung dari {{ $rule['count'] }} dibagi {{ $rule['base'] }}. Untuk support, bagi {{ $rule['count'] }} dengan semua {{ $groups }} kelompok.</p>
                        <p>Lift membandingkan confidence dengan frekuensi {{ $rule['to'] }} di seluruh sampel ({{ $rule['target'] }} dari {{ $groups }}). Nilai di atas 1 berarti lebih sering muncul bersama daripada jika kedua kategori independen. Nilai di bawah 1 berarti lebih jarang.</p>
                    </details>
                @endforeach
            </div>
        </section>
        <section class="fp-notes" aria-labelledby="fp-method">
            <h2 id="fp-method">Cara membaca sampel</h2>
            <div>
                <p><strong>Sumber.</strong> Python membuat {{ $data['rows'] }} baris dari {{ $data['members'] }} anggota fiktif. Data simulasi ini terpisah dari contoh di Library Analytics.</p>
                <p><strong>Kelompok harian.</strong> Pinjaman anggota yang sama pada tanggal yang sama dihitung sebagai satu kelompok. Beberapa kunjungan bisa tergabung karena nomor transaksi tidak tersedia.</p>
                <p><strong>Klasifikasi.</strong> Setiap kelas utama Dewey (DDC) dihitung sekali per kelompok. Ada {{ $data['unclassified'] }} baris tanpa kelas yang bisa dibaca. Sebanyak {{ $data['partial'] }} kelompok memiliki kelas yang terbaca sebagian dan {{ $data['empty'] }} sama sekali tidak terbaca. Semua tetap masuk penyebut support.</p>
                <p><strong>FP-Growth.</strong> Sebanyak {{ $data['multiple'] }} kelompok memuat lebih dari satu kelas terbaca. Algoritma menemukan {{ count($data['pairs']) }} pasangan dengan support minimal {{ $data['supportFloor'] }}%. Setiap pasangan diuji dalam dua arah. Pola ini bersifat eksploratif dan tidak membuktikan sebab akibat.</p>
            </div>
        </section>
    </article>
</x-layouts.public>

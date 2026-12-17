@php($winner = reset($ranking))
<section class="ranked-books" aria-labelledby="ranking-title">
    <div class="rank-heading">
        <h2 id="ranking-title">Peringkat buku</h2>
        <span>Skor TOPSIS</span>
    </div>
    <ol>
        @foreach ($ranking as $id => $row)
            <li data-id="{{ $id }}">
                <span class="rank-number">{{ sprintf('%02d', $loop->iteration) }}</span>
                <span aria-hidden="true" class="book-spine">{{ $id }}</span>
                <strong>{{ $books[$id]['title'] }}</strong>
                <span class="rank-meter" aria-hidden="true"><i style="width: {{ $row['score'] * 100 }}%"></i></span>
                <b>{{ number_format($row['score'], 4, ',', '.') }}</b>
            </li>
        @endforeach
    </ol>
    <p class="rank-summary" aria-live="polite">
        <strong>{{ $books[array_key_first($ranking)]['title'] }}</strong> mendapat skor tertinggi.
        Setelah pembobotan, {{ strtolower($criteria[$strongest]['name']) }}
        ({{ str_replace('.', ',', (string) $books[array_key_first($ranking)][$strongest]) }} {{ $criteria[$strongest]['unit'] }})
        memberi kontribusi terbesar pada jaraknya dari kondisi terburuk.
    </p>
</section>
<details class="calculation">
    <summary>Lihat tahapan perhitungan</summary>
    <h3>1. Normalisasi nilai</h3>
    <p>Frekuensi mencakup semua peminjaman. Skor tahun terbit dimulai dari 10 untuk tahun {{ $year }}, berkurang 0,5 per tahun usia buku, dengan batas bawah 0. Tiap nilai dibagi akar jumlah kuadrat pada kolomnya.</p>
    @foreach (['normalized' => 'Matriks normalisasi', 'weighted' => 'Matriks berbobot'] as $key => $label)
        @if ($key === 'weighted')
            <h3>2. Pembobotan dan nilai ideal</h3>
            <p>Setiap kolom dikalikan bobotnya. Nilai ideal terbaik (A+) memakai nilai terbesar untuk C1 sampai C4 dan terkecil untuk C5. A− memakai kebalikannya.</p>
        @endif
        <div class="matrix-scroll" role="region" aria-label="{{ $label }}" tabindex="0">
            <table>
                <caption class="sr-only">{{ $label }}</caption>
                <thead><tr><th>Buku</th>
                    @foreach ($criteria as $code => $criterion)
                        <th title="{{ $criterion['name'] }}">{{ $code }}</th>
                    @endforeach
                </tr></thead>
                <tbody>
                    @foreach ($ranking as $id => $row)
                        <tr>
                            <th scope="row">{{ $id }}</th>
                            @foreach ($row[$key] as $value)
                                <td>{{ number_format($value, 4, ',', '.') }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                    @if ($key === 'weighted')
                        @foreach (['A+' => $positive, 'A−' => $negative] as $name => $values)
                            <tr>
                                <th scope="row">{{ $name }}</th>
                                @foreach ($values as $value)
                                    <td>{{ number_format($value, 4, ',', '.') }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    @endif
                </tbody>
            </table>
        </div>
    @endforeach
    <h3>3. Jarak dan skor akhir</h3>
    <p>Untuk tiap buku, hitung jarak Euclidean ke A+ dan A−. Skor = D− / (D+ + D−). Semakin mendekati 1, semakin tinggi peringkatnya. Angka ditampilkan hingga empat desimal.</p>
    <div class="matrix-scroll">
        <table>
            <thead><tr><th>Buku</th><th>D+</th><th>D−</th><th>Skor</th></tr></thead>
            <tbody>
                @foreach ($ranking as $id => $row)
                    <tr>
                        <th scope="row">{{ $id }}</th>
                        @foreach (['best', 'worst', 'score'] as $key)
                            <td>{{ number_format($row[$key], 4, ',', '.') }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</details>

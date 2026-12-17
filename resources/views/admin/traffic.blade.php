<section id="traffic" class="panel traffic" aria-labelledby="traffic-heading">
    <div class="row">
        <div>
            <h2 id="traffic-heading">Statistik kunjungan</h2>
            <p>{{ $traffic['range'] }} · WIB</p>
        </div>
        <div class="periods" role="group" aria-label="Periode grafik">
            @foreach ($periods as $key => $label)
                <a href="{{ route('admin.dashboard', ['period' => $key]) }}#traffic"
                   @if ($traffic['period'] === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </div>
    </div>
    <div class="traffic-grid">
        <div class="traffic-chart">
            <dl class="metrics">
                <div><dt>Kunjungan</dt><dd>{{ number_format($traffic['visits'], 0, ',', '.') }}</dd></div>
                <div><dt>Tayangan halaman</dt><dd>{{ number_format($traffic['views'], 0, ',', '.') }}</dd></div>
            </dl>
            @php($peak = max(1, max(array_column($traffic['series'], 'views'))))
            @if ($traffic['views'] === 0)
                <p class="no-traffic">Belum ada kunjungan pada periode ini.</p>
            @else
                <div class="plot-scroll">
                    <div class="plot" role="group" aria-label="Rincian kunjungan per periode">
                        @foreach ($traffic['series'] as $point)
                            @php($range = $point['from'] === $point['to'] ? $point['from'] : $point['from'].' – '.$point['to'])
                            <button type="button" aria-pressed="{{ $loop->last ? 'true' : 'false' }}"
                                    aria-label="{{ $range }} · {{ $point['visits'] }} kunjungan · {{ $point['views'] }} tayangan">
                                <span class="bars" aria-hidden="true">
                                    @foreach (['visits', 'views'] as $metric)
                                        <span style="height: {{ 100 * $point[$metric] / $peak }}%"></span>
                                    @endforeach
                                </span>
                                <span>{{ $point['label'] }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
                <output id="traffic-detail">{{ $range }} · {{ $point['visits'] }} kunjungan · {{ $point['views'] }} tayangan</output>
            @endif
        </div>
        <div class="ranking">
            <h3>Proyek paling dilihat</h3>
            <p>Tayangan halaman detail</p>
            <ol>
                @forelse ($topProjects as $project)
                    <li>
                        <a href="{{ route('projects.show', $project->slug) }}">{{ $project->title }}</a>
                        <strong>{{ number_format($traffic['ranking']['project:'.$project->id], 0, ',', '.') }}</strong>
                    </li>
                @empty
                    <li>Belum ada tayangan proyek terbit pada periode ini.</li>
                @endforelse
            </ol>
        </div>
    </div>
    <p class="traffic-note">Kunjungan baru dimulai setelah 30 menit tanpa aktivitas. Memuat ulang halaman menambah tayangan. Aktivitas admin yang sedang login tidak dihitung.</p>
</section>

<x-layouts.admin title="Dashboard">
    @php($percent = $projects->isEmpty() ? 0 : round(100 * $published / $projects->count()))
    <section class="summary-grid" aria-label="Ringkasan portofolio">
        <div class="panel publication">
            <h2><svg aria-hidden="true" class="glyph"><use href="#icon-projects"/></svg> Proyek terbit</h2>
            <p class="total"><strong>{{ $published }}</strong> dari {{ $projects->count() }} proyek</p>
            <a href="{{ route('admin.projects.index') }}">{{ $projects->count() - $published }} proyek dalam draf</a>
            <div class="dial">
                <svg viewBox="0 0 120 120" aria-hidden="true">
                    <circle cx="60" cy="60" r="53"/>
                    <circle cx="60" cy="60" r="53" pathLength="100" stroke-dasharray="{{ $percent }} 100"/>
                </svg>
                <b>{{ $percent }}%</b>
                @foreach ($projects->where('is_published', true)->filter(fn ($project) => $project->image)->take(2) as $project)
                    <img src="{{ $project->imageUrl() }}" alt="" width="34" height="34">
                @endforeach
            </div>
        </div>
        <div class="panel">
            <h2><svg aria-hidden="true" class="glyph"><use href="#icon-messages"/></svg> Pesan masuk</h2>
            <p class="total"><strong>{{ $unreadCount }}</strong> pesan belum dibaca</p>
            <a href="{{ route('admin.messages.index') }}">Buka kotak masuk</a>
        </div>
        <div class="panel">
            <h2><svg aria-hidden="true" class="glyph"><use href="#icon-skills"/></svg> Keahlian</h2>
            <p class="total"><strong>{{ $skills->count() }}</strong> alat dan teknologi</p>
            <div class="skill-strip">
                @foreach ($skills->take(5) as $skill)
                    <img src="{{ $skill->iconUrl() }}" alt="{{ $skill->name }}" title="{{ $skill->name }}" width="28" height="28">
                @endforeach
            </div>
            <a href="{{ route('admin.skills.index') }}">Kelola keahlian</a>
        </div>
    </section>
    @include('admin.traffic')
    <section class="panel">
        <div class="row">
            <h2>Daftar proyek</h2>
            <a href="{{ route('admin.projects.index') }}">Kelola proyek</a>
        </div>
        <x-admin.project-list :$projects editable />
    </section>
</x-layouts.admin>

<x-layouts.public title="Semua karya">
    <section class="wrap gallery py-12">
        <p class="eyebrow">Portofolio</p>
        <h1>Semua karya</h1>
        <nav aria-label="Filter bidang" class="mt-8 flex flex-wrap gap-2">
            @foreach (['' => 'Semua'] + $fields as $key => $label)
                <a href="{{ route('projects.index', $key ? ['bidang' => $key] : []) }}"
                   @class(['action', 'secondary' => $filter !== $key])
                   @if ($filter === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <div class="cases">
            @forelse ($projects as $slug => $project)
                <x-project-card :$project :$slug />
            @empty
                <p>Belum ada karya di bidang ini. <a class="underline" href="{{ route('projects.index') }}">Lihat semua</a></p>
            @endforelse
        </div>
    </section>
</x-layouts.public>

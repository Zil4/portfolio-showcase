<x-layouts.public :title="$project['title']" :description="$project->field" :image="$project->image ? $project->imageUrl() : null">
    <article class="wrap study py-12">
        <a class="inline-block pb-8 text-brand" href="{{ route('projects.index') }}">Semua karya</a>
        <p class="eyebrow">{{ $project['field'] }}</p>
        <h1>{{ $project['title'] }}</h1>
        <div @class(['mt-10 grid items-start gap-10', 'lg:grid-cols-2' => $project->image, 'max-w-3xl' => ! $project->image])>
            @if ($project->image)
                <figure class="study-image">
                    <a href="{{ $project->imageUrl() }}" id="open-preview" aria-haspopup="dialog">
                        <img src="{{ $project->imageUrl() }}" alt="Tampilan {{ $project->title }}">
                        <span>Perbesar gambar</span>
                    </a>
                </figure>
                <dialog id="preview" aria-label="Pratinjau {{ $project->title }}">
                    <form method="dialog">
                        <button type="button" id="zoom" aria-pressed="false" aria-controls="preview-image">Zoom 2×</button>
                        <button class="action" autofocus>Tutup</button>
                    </form>
                    <div id="preview-image" tabindex="0" role="region" aria-label="Area gambar yang bisa digulir">
                        <img src="{{ $project->imageUrl() }}" alt="Tampilan {{ $project->title }}">
                    </div>
                </dialog>
            @endif
            <div class="space-y-8 narrative">
                @foreach ($project['sections'] as $section)
                    <section>
                        <h2 class="text-2xl">{{ $section['heading'] }}</h2>
                        <p class="mt-3 whitespace-pre-line leading-relaxed">{{ $section['text'] }}</p>
                    </section>
                @endforeach
                @if ($project->slug === 'rekomendasi-buku')
                    <div class="flex flex-wrap gap-3">
                        <a href="{{ route('data-lab') }}" class="action">Coba simulasi di Data Lab</a>
                        <a href="{{ route('data-lab.topsis') }}" class="action secondary">Simulator TOPSIS</a>
                        <a href="{{ route('data-lab.library') }}" class="action secondary">Library Analytics</a>
                    </div>
                @endif
            </div>
        </div>
    </article>
</x-layouts.public>

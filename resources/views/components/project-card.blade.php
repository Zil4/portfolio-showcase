@props(['project', 'slug'])

<a href="{{ route('projects.show', $slug) }}" class="project-card group block">
    <div class="project-stage">
        @if ($project->image)
            <div class="project-screen">
                <img src="{{ $project->imageUrl() }}" alt="" loading="lazy">
            </div>
        @else
            <span class="text-4xl font-bold text-brand" aria-hidden="true">{{ Str::limit($project->title, 24) }}</span>
        @endif
        <span class="case-label">Baca studi kasus</span>
    </div>
    <h3>{{ $project->title }}</h3>
    <p>{{ $project->field }}</p>
</a>

@props(['projects', 'editable' => false])

<ul id="projects">
    @forelse ($projects as $project)
        <li>
            @if ($project->image)
                <img src="{{ $project->imageUrl() }}" alt="" width="100" height="64">
            @endif
            <div class="description">
                <h3>{{ $project->title }}</h3>
                <p>{{ $project->field }}</p>
            </div>
            <span @class(['status', 'live' => $project->is_published])>{{ $project->is_published ? 'Terbit' : 'Draf' }}</span>
            @if ($editable)
                <a href="{{ route('admin.projects.edit', $project) }}" aria-label="Edit {{ $project->title }}">Edit</a>
            @endif
        </li>
    @empty
        <li>Belum ada proyek.</li>
    @endforelse
</ul>

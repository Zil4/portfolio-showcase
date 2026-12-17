<x-layouts.public title="Portofolio" :$profile>
    <div class="opening">
        <section class="wrap hero">
            <div class="intro">
                <p class="eyebrow">Halo, saya</p>
                <h1>{{ Str::before($profile->display_name, ' ') }}@if (str_contains($profile->display_name, ' ')) <em>{{ Str::after($profile->display_name, ' ') }}</em>@endif</h1>
                <p class="role">{{ $profile->headline }}</p>
                <div class="disciplines" aria-label="Pilih bidang" role="group">
                    @foreach (config('portfolio.fields') as $key => $label)
                        <button type="button" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                                data-link="{{ route('projects.index', ['bidang' => $key]) }}"
                                aria-controls="bio-{{ $key }}">{{ $label }}</button>
                    @endforeach
                </div>
                <div aria-live="polite" class="bio">
                    <p id="bio-data">{{ $profile->bio_data }}</p>
                    <p id="bio-web" hidden>{{ $profile->bio_web }}</p>
                    <p id="bio-design" hidden>{{ $profile->bio_design }}</p>
                </div>
                <div class="actions">
                    <a class="action" id="field-work" href="{{ route('projects.index', ['bidang' => 'data']) }}">Lihat karya</a>
                    <a class="action secondary" href="#about">Tentang saya</a>
                    @if ($profile->cv_path)
                        <a class="action secondary" href="{{ route('profile.cv') }}">Unduh CV</a>
                    @endif
                </div>
            </div>
            <figure class="photo">
                <svg class="contours" viewBox="0 0 600 560" aria-hidden="true" focusable="false">
                    @for ($line = 0; $line < 24; $line++)
                        <ellipse cx="300" cy="280" rx="{{ 198 + $line * 5 }}" ry="{{ 146 + $line * 4 }}"
                                 transform="rotate({{ -55 + $line * 1.6 }} 300 280)"/>
                    @endfor
                </svg>
                <img @class(['uploaded' => $profile->photo_path]) src="{{ $profile->photoUrl() }}" alt="Monogram {{ $profile->display_name }}" fetchpriority="high">
                <span class="note">{{ $profile->location_short }}</span>
            </figure>
        </section>
    </div>

    <section id="skills" class="wrap skills">
        <div>
            <p class="eyebrow">Keahlian</p>
            <h2>Teknologi</h2>
            <p class="mt-3">{{ $skills->isEmpty() ? 'Belum ada keahlian yang ditampilkan.' : 'Pilih logo untuk melihat cara saya menggunakannya.' }}</p>
        </div>
        <div>
            <div class="tools" role="group" aria-label="Teknologi dan alat">
                @foreach ($skills as $skill)
                    <button type="button" aria-controls="tool-info" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                            data-description="{{ $skill->description }}">
                        <img src="{{ $skill->iconUrl() }}" width="36" height="36" alt="">
                        {{ $skill->name }}
                    </button>
                @endforeach
            </div>
            <p id="tool-info" aria-live="polite">{{ $skills->first()?->description }}</p>
        </div>
    </section>

    <section id="work" class="wrap work" aria-labelledby="work-title">
        <div class="work-panel">
            <div class="work-heading">
                <div>
                    <p class="eyebrow">Studi kasus</p>
                    <h2 id="work-title">Karya pilihan</h2>
                </div>
                <a class="py-3 font-semibold text-brand underline-offset-4 hover:underline" href="{{ route('projects.index') }}">Semua karya</a>
            </div>
            @if ($projects->count() > 1)
                <div class="work-controls" role="group" aria-label="Pilih karya" hidden>
                    @foreach ($projects as $project)
                        <button type="button" aria-controls="work-list" aria-label="Tampilkan {{ $project->title }}">
                            {{ sprintf('%02d', $loop->iteration) }}
                        </button>
                    @endforeach
                    <span class="work-progress" aria-hidden="true"></span>
                </div>
            @endif
            <div class="cases" id="work-list">
                @forelse ($projects as $slug => $project)
                    <x-project-card :$project :$slug />
                @empty
                    <p>Belum ada karya yang diterbitkan.</p>
                @endforelse
            </div>
        </div>
    </section>

    <div class="pale" id="about">
        <section class="wrap about">
            <div>
                <p class="eyebrow">Tentang saya</p>
                <h2>{{ $profile->about_title }}</h2>
                <p class="whitespace-pre-line">{{ $profile->about }}</p>
                <dl class="flex flex-wrap gap-x-8 gap-y-4">
                    @foreach (array_filter(['IPK' => $gpa, 'Proyek IT' => '2+', 'Pelatihan & sertifikat' => $certificates->count()]) as $label => $value)
                        <div class="flex flex-col-reverse">
                            <dt class="text-sm">{{ $label }}</dt>
                            <dd class="text-2xl font-bold">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
            <div class="history">
                @foreach ($kinds as $key => $label)
                    @if ($history->has($key))
                        <details @if ($key === 'work' || ! $history->has('work')) open @endif>
                            <summary>{{ $label }}</summary>
                            @foreach ($history->get($key) as $entry)
                                <div class="milestone">
                                    <small>{{ $entry->period }}</small>
                                    <h3>{{ $entry->organization }}</h3>
                                    <strong>{{ $entry->title }}</strong>
                                    <p class="whitespace-pre-line">{{ $entry->description }}</p>
                                </div>
                            @endforeach
                        </details>
                    @endif
                @endforeach
                @if ($certificates->isNotEmpty())
                    <details>
                        <summary>Pelatihan dan sertifikat</summary>
                        @foreach ($certificates->groupBy('issuer') as $issuer => $entries)
                            <div class="border-t border-gray-200 py-4">
                                <h3>
                                    <a class="flex items-center justify-between gap-3 wrap-anywhere hover:text-brand"
                                       href="{{ route('certificates.index', ['penerbit' => $issuer]) }}">
                                        {{ $issuer }}
                                        <span class="shrink-0 rounded-full bg-red-50 px-3 py-1 text-sm text-brand">
                                            {{ $entries->count() }} sertifikat
                                        </span>
                                    </a>
                                </h3>
                                <ul class="mt-2 list-disc space-y-1 pl-5 text-base wrap-anywhere text-gray-600 marker:text-brand">
                                    @foreach ($entries as $certificate)
                                        <li>{{ $certificate->title }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </details>
                    <a class="action secondary mt-5" href="{{ route('certificates.index') }}">Lihat galeri sertifikat</a>
                @endif
            </div>
        </section>
    </div>

    <section class="contact" id="contact">
        <div>
            <p class="mb-3 text-gray-200">{{ $profile->location }}</p>
            <h2>Mari bekerja sama</h2>
            <p class="text-gray-200">{{ $profile->availability }}</p>
            <div class="contact-options">
                <div class="email-line">
                    <a href="mailto:{{ $profile->email }}">{{ $profile->email }}</a>
                    <button type="button" id="copy-email" hidden aria-live="polite">Salin</button>
                </div>
                <div class="actions">
                    <a class="action secondary border-white text-white" href="mailto:{{ $profile->email }}">Kirim email</a>
                    <a class="action secondary border-white text-white" href="https://wa.me/{{ $profile->whatsapp }}">WhatsApp</a>
                </div>
            </div>
        </div>
        @if (Route::has('contact.store'))
            <form id="contact-form" method="POST" action="{{ route('contact.store') }}" data-trail="hide">
                @csrf
                <h3>Kirim pesan langsung</h3>
                @if (session('contact_status'))
                    <p role="status">{{ session('contact_status') }}</p>
                @endif
                @error('contact') <p role="alert">{{ $message }}</p> @enderror
                <div class="contact-fields">
                    <label>Nama
                        <input name="name" autocomplete="name" maxlength="100" value="{{ old('name') }}" required>
                        @error('name') <span role="alert">{{ $message }}</span> @enderror
                    </label>
                    <label>Email
                        <input name="email" type="email" autocomplete="email" maxlength="255" value="{{ old('email') }}" required>
                        @error('email') <span role="alert">{{ $message }}</span> @enderror
                    </label>
                </div>
                <label>Pesan
                    <textarea name="message" rows="4" maxlength="2000" placeholder="Apa yang ingin Anda diskusikan?" required>{{ old('message') }}</textarea>
                    @error('message') <span role="alert">{{ $message }}</span> @enderror
                </label>
                <p>Pesan tersimpan di kotak masuk saya. Saya dapat membalas lewat email yang Anda tulis.</p>
                <button class="action" type="submit">Kirim pesan</button>
            </form>
        @endif
    </section>
</x-layouts.public>

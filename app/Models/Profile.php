<?php

namespace App\Models;

use Database\Factories\ProfileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Profile extends Model
{
    /** @use HasFactory<ProfileFactory> */
    use HasFactory;

    public const SOCIALS = [
        'linkedin' => 'LinkedIn', 'github' => 'GitHub',
        'instagram' => 'Instagram', 'behance' => 'Behance',
    ];

    protected $fillable = [
        'site_title', 'meta_description', 'social_links',
        'display_name', 'headline', 'subtitle', 'bio_data', 'bio_web', 'bio_design', 'about_title', 'about', 'location', 'location_short', 'email', 'whatsapp', 'availability',
    ];

    protected $attributes = [
        'id' => 1,
        'display_name' => 'Dara Fajar',
        'headline' => 'Data & IT Specialist',
        'subtitle' => 'Sistem Informasi',
        'bio_data' => 'Saya membuat alat untuk menjelajahi pola peminjaman dan menguji rekomendasi buku dengan data simulasi.',
        'bio_web' => 'Saya membangun aplikasi Laravel dari rancangan tabel sampai pengujian alur publikasi.',
        'bio_design' => 'Saya merancang grafik yang tetap mudah dibaca ketika data tidak lengkap.',
        'about_title' => 'Dari satu pertanyaan ke Data Lab',
        'about' => 'Buku apa yang sering dipinjam bersama? Dalam proyek demo ini saya menelusuri hubungan antarbidang dan mencoba berbagai cara untuk menyajikan hasilnya.',
        'location' => 'Indonesia',
        'location_short' => 'Profil demo',
        'email' => 'hello@example.test',
        'whatsapp' => '12025550142',
        'availability' => 'Profil dan riwayat di halaman ini adalah contoh untuk demonstrasi aplikasi.',
    ];

    protected function casts(): array
    {
        return ['social_links' => 'array'];
    }

    public function faviconUrl(): string
    {
        return $this->favicon_path
            ? route('site.asset', ['asset' => 'favicon', 'v' => basename($this->favicon_path)])
            : asset('portfolio/df.svg');
    }

    public function shareImageUrl(): string
    {
        return $this->share_image_path
            ? route('site.asset', ['asset' => 'share', 'v' => basename($this->share_image_path)])
            : $this->photoUrl();
    }

    public function defaultTitle(): string
    {
        return 'Portofolio · '.$this->display_name;
    }

    public function defaultDescription(): string
    {
        return $this->display_name.' · '.$this->headline.'. '.str($this->bio_data)->limit(155);
    }

    public static function current(): self
    {
        return self::find(1) ?? new self;
    }

    public function historyEntries(): HasMany
    {
        return $this->hasMany(HistoryEntry::class)->orderBy('sort_order')->orderBy('id');
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class)->orderByDesc('year')->orderBy('id');
    }

    public function photoUrl(): string
    {
        return $this->photo_path ? route('profile.photo') : asset('portfolio/df.svg');
    }

    public function initials(): string
    {
        return collect(explode(' ', $this->display_name))->filter()->take(2)
            ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
    }
}

<?php

namespace App\Models;

use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    protected $fillable = [
        'slug', 'title', 'field', 'image', 'disciplines', 'sections', 'sort_order', 'is_published',
    ];

    protected function casts(): array
    {
        return [
            'disciplines' => 'array',
            'sections' => 'array',
            'is_published' => 'boolean',
        ];
    }

    public function imageUrl(): string
    {
        return str_starts_with($this->image, 'projects/')
            ? route('projects.image', $this->slug)
            : asset($this->image);
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true)->orderBy('sort_order')->orderBy('id');
    }
}

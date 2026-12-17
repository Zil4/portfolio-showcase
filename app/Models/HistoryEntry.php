<?php

namespace App\Models;

use Database\Factories\HistoryEntryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistoryEntry extends Model
{
    /** @use HasFactory<HistoryEntryFactory> */
    use HasFactory;

    public const KINDS = ['work' => 'Pengalaman kerja', 'education' => 'Pendidikan'];

    protected $fillable = [
        'kind', 'organization', 'title', 'period', 'description', 'gpa', 'sort_order', 'is_visible',
    ];

    protected function casts(): array
    {
        return ['is_visible' => 'boolean', 'gpa' => 'decimal:2'];
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }
}

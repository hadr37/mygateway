<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable(['user_id', 'device_id', 'keyword', 'match_type', 'reply', 'media_path', 'filename', 'only_private', 'is_active'])]
class Autoreply extends Model
{
    public const MATCH_TYPES = [
        'exact' => 'Sama persis',
        'contains' => 'Mengandung',
        'starts_with' => 'Diawali',
        'any' => 'Semua pesan',
    ];

    protected function casts(): array
    {
        return ['only_private' => 'boolean', 'is_active' => 'boolean'];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function matches(string $text): bool
    {
        $text = Str::lower(trim($text));
        $keywords = collect(explode('|', Str::lower((string) $this->keyword)))->map(fn ($k) => trim($k))->filter();

        return match ($this->match_type) {
            'any' => true,
            'contains' => $keywords->contains(fn ($k) => Str::contains($text, $k)),
            'starts_with' => $keywords->contains(fn ($k) => Str::startsWith($text, $k)),
            default => $keywords->contains($text),
        };
    }
}

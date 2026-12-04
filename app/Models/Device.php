<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['user_id', 'name', 'gowa_id', 'gowa_secret', 'token', 'phone', 'status', 'webhook_url', 'autoreply_enabled', 'forward_group_messages', 'connected_at'])]
#[Hidden(['gowa_secret', 'token'])]
class Device extends Model
{
    protected function casts(): array
    {
        return [
            'autoreply_enabled' => 'boolean',
            'forward_group_messages' => 'boolean',
            'connected_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Device $device) {
            $device->gowa_id ??= 'dev-'.Str::lower(Str::random(12));
            $device->gowa_secret ??= Str::random(48);
            $device->token ??= static::newToken();
        });
    }

    public static function newToken(): string
    {
        return Str::random(32);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function isConnected(): bool
    {
        return $this->status === 'connected';
    }
}

<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

#[Fillable(['name', 'email', 'password', 'role', 'package_id', 'quota', 'package_expires_at', 'account_token', 'is_active'])]
#[Hidden(['password', 'remember_token', 'account_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'package_expires_at' => 'datetime',
            'is_active' => 'boolean',
            'quota' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            $user->account_token ??= Str::random(40);
        });
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }

    public function broadcasts(): HasMany
    {
        return $this->hasMany(Broadcast::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function autoreplies(): HasMany
    {
        return $this->hasMany(Autoreply::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function packageExpired(): bool
    {
        return ! $this->isAdmin() && ($this->package_expires_at === null || $this->package_expires_at->isPast());
    }

    public function maxDevices(): int
    {
        if ($this->isAdmin()) {
            return PHP_INT_MAX;
        }

        return $this->package?->max_devices ?? 1;
    }

    /** Reason this account cannot send right now, or null when it can. */
    public function sendBlockReason(int $needed = 1): ?string
    {
        if (! $this->is_active) {
            return 'account disabled';
        }
        if ($this->isAdmin()) {
            return null;
        }
        if ($this->packageExpired()) {
            return 'package expired';
        }
        if ($this->quota < $needed) {
            return 'quota not enough';
        }

        return null;
    }

    /** Atomically take one message from the quota. Admins are unlimited. */
    public function consumeQuota(): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return static::whereKey($this->id)->where('quota', '>', 0)->decrement('quota') > 0;
    }

    /** Give back quota taken for a message that then failed. */
    public function refundQuota(): void
    {
        if (! $this->isAdmin()) {
            static::whereKey($this->id)->increment('quota');
        }
    }
}

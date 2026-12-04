<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'device_id', 'name', 'message', 'media_path', 'filename', 'delay_min', 'delay_max', 'status', 'total', 'sent', 'failed', 'starts_at'])]
class Broadcast extends Model
{
    protected function casts(): array
    {
        return ['starts_at' => 'datetime'];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /** Mark the broadcast done once no recipient is still waiting. */
    public function refreshProgress(): void
    {
        $counts = $this->messages()->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
        $failed = (int) ($counts['failed'] ?? 0);
        $waiting = (int) ($counts['pending'] ?? 0) + (int) ($counts['processing'] ?? 0);
        $sent = $counts->except(['failed', 'pending', 'processing', 'cancelled'])->sum();

        $this->forceFill([
            'sent' => $sent,
            'failed' => $failed,
            'status' => $this->status === 'cancelled' ? 'cancelled' : ($waiting === 0 ? 'done' : 'running'),
        ])->save();
    }
}

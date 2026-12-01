<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Event extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'event_type',
        'location',
        'meeting_link',
        'start_datetime',
        'end_datetime',
        'organizer_id',
        'max_participants',
    ];

    protected $casts = [
        'start_datetime' => 'datetime',
        'end_datetime' => 'datetime',
    ];

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }

    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'event_participants', 'event_id', 'user_id')
            ->withPivot('registration_date', 'attendance_status');
    }

    public function scopeUpcoming($query)
    {
        return $query->where('start_datetime', '>', now())
            ->orderBy('start_datetime', 'asc');
    }

    public function scopePast($query)
    {
        return $query->where('end_datetime', '<', now())
            ->orderBy('start_datetime', 'desc');
    }

    public function getAvailableSpotsAttribute(): ?int
    {
        if (!$this->max_participants) {
            return null;
        }

        return max(0, $this->max_participants - $this->participants_count);
    }

    public function isFull(): bool
    {
        if (!$this->max_participants) {
            return false;
        }

        return $this->participants_count >= $this->max_participants;
    }

    public function getParticipantsCountAttribute(): int
    {
        if (array_key_exists('participants_count', $this->attributes)) {
            return (int) $this->attributes['participants_count'];
        }

        return $this->relationLoaded('participants')
            ? $this->participants->count()
            : 0;
    }
}
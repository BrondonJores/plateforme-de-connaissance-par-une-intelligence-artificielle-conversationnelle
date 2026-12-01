<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PollOption extends Model
{
    use HasFactory;

    protected $fillable = [
        'poll_id',
        'option_text',
        'votes_count',
    ];

   // Relation: Une option appartient à un sondage
    public function poll(): BelongsTo
    {
        return $this->belongsTo(Poll::class);
    }

    // Relation: Une option a plusieurs votes
    public function votes(): HasMany
    {
        return $this->hasMany(PollVote::class, 'option_id');
    }

    // Helper: Pourcentage de votes
    public function getPercentageAttribute(): float
    {
        $total = $this->resolvePollTotalVotes();
        if ($total === 0) {
            return 0;
        }

        return round(($this->votes_count / $total) * 100, 1);
    }

    private function resolvePollTotalVotes(): int
    {
        if (array_key_exists('poll_total_votes', $this->attributes)) {
            return (int) $this->attributes['poll_total_votes'];
        }

        return $this->relationLoaded('poll')
            ? (int) ($this->poll?->total_votes ?? 0)
            : 0;
    }
}
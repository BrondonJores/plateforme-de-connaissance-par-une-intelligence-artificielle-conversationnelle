<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PollVote extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'poll_id',
        'option_id',
        'user_id',
    ];

    protected $casts = [
        'voted_at' => 'datetime',
    ];

    // Relation: Un vote appartient à un sondage
    public function poll(): BelongsTo
    {
        return $this->belongsTo(Poll::class);
    }

    // Relation: Un vote appartient à une option
    public function option(): BelongsTo
    {
        return $this->belongsTo(PollOption::class);
    }

    // Relation: Un vote appartient à un utilisateur
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

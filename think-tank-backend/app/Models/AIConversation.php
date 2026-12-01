<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AIConversation extends Model
{
    use HasFactory;

    protected $table = 'ai_conversations';
    protected $fillable = [
        'user_id',
        'session_id',
        'message',
        'response',
        'context',
    ];

    protected $casts = [
        'context' => 'array',
    ];

    // Relation: Une conversation appartient à un utilisateur
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Scope: Conversations par session
    public function scopeBySession($query, $sessionId)
    {
        return $query->where('session_id', $sessionId)->orderBy('created_at', 'asc');
    }
}

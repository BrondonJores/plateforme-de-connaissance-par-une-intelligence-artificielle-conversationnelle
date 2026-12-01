<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'type',
        'title',
        'message',
        'related_url',
        'is_read',
    ];

    protected $casts = [
        'is_read' => 'boolean',
    ];

    // Relation: Une notification appartient à un utilisateur
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Scope: Notifications non lues
    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }

    // Helper: Marquer comme lu
    public function markAsRead(): void
    {
        $this->update(['is_read' => true]);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Comment extends Model
{
    use HasFactory;

    protected $fillable = [
        'publication_id',
        'user_id',
        'parent_id',
        'contenu',
    ];

    // Relation : Un commentaire appartient à une publication
    public function publication(): BelongsTo
    {
        return $this->belongsTo(Publication::class);
    }

    // Relation : Un commentaire appartient à un utilisateur
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Relation : Commentaire parent (pour les réponses)
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Comment::class, 'parent_id');
    }

    // Relation : Réponses à ce commentaire
    public function replies(): HasMany
    {
        return $this->hasMany(Comment::class, 'parent_id');
    }
}

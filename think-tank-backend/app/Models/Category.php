<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'parent_id',
    ];

    // Relation: Une catégorie a plusieurs publications
    public function publications(): HasMany
    {
        return $this->hasMany(Publication::class);
    }

    // Relation: Une catégorie a plusieurs topics de forum
    public function forumTopics(): HasMany
    {
        return $this->hasMany(ForumTopic::class);
    }

    // Relation: Catégorie parente
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    // Relation: Sous-catégories
    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id');
    }
}

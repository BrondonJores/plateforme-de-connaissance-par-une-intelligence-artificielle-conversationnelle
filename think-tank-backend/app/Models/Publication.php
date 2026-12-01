<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Publication extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'abstract',
        'content',
        'author_id',
        'category_id',
        'status',
        'publish_date',
        'cover_image',
        'file_attachment',
        'views_count',
        'ai_summary',
        'ai_keywords',
    ];

    protected $casts = [
        'publish_date' => 'datetime',
        'ai_keywords' => 'array',
    ];

    // Relation: Une publication appartient à un auteur
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    // Relation: Une publication appartient à une catégorie
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    // Relation: Une publication a plusieurs co-auteurs
    public function coAuthors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'co_authors');
    }

    // Relation: Une publication a plusieurs tags
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'publication_tags');
    }

    // Relation: Une publication a plusieurs commentaires
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    // Relation: Une publication a plusieurs analyses IA
    public function aiAnalyses(): HasMany
    {
        return $this->hasMany(AIAnalysis::class);
    }

    // Relation: Une publication a plusieurs analytics
    public function analytics(): HasMany
    {
        return $this->hasMany(PublicationAnalytic::class);
    }

    // Scope: Publications publiées seulement
    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    // Scope: Publications récentes
    public function scopeRecent($query, $days = 30)
    {
        return $query->where('publish_date', '>=', now()->subDays($days));
    }

    // Helper: Incrémenter les vues
    public function incrementViews(): void
    {
        $this->increment('views_count');
    }
}

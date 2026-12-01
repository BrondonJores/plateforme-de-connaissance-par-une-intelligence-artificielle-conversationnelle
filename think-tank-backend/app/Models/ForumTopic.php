<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ForumTopic extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'created_by',
        'category_id',
        'is_pinned',
        'views_count',
    ];

    protected $casts = [
        'is_pinned' => 'boolean',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function replies(): HasMany
    {
        return $this->hasMany(ForumReply::class, 'topic_id');
    }

    public function lastReply(): HasOne
    {
        return $this->hasOne(ForumReply::class, 'topic_id')->latestOfMany();
    }

    public function getRepliesCountAttribute(): int
    {
        if (array_key_exists('replies_count', $this->attributes)) {
            return (int) $this->attributes['replies_count'];
        }

        return $this->relationLoaded('replies')
            ? $this->replies->count()
            : $this->replies()->count();
    }
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Tag extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
    ];

    // Relation : Un tag est lié à plusieurs publications
    public function publications(): BelongsToMany
    {
        return $this->belongsToMany(Publication::class, 'publication_tags');
    }
}

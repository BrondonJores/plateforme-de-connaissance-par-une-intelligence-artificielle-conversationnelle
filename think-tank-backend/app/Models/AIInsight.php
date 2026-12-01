<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AIInsight extends Model
{
    use HasFactory;

    protected $table = 'ai_insights';
    protected $fillable = [
        'insight_type',
        'title',
        'description',
        'related_publications',
        'generated_at',
        'is_validated',
    ];

    protected $casts = [
        'related_publications' => 'array',
        'generated_at' => 'datetime',
        'is_validated' => 'boolean',
    ];

    // Scope: Insights validés
    public function scopeValidated($query)
    {
        return $query->where('is_validated', true);
    }

    // Scope: Insights par type
    public function scopeByType($query, $type)
    {
        return $query->where('insight_type', $type);
    }
}

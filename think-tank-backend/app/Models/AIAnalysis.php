<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AIAnalysis extends Model
{
    use HasFactory;

    protected $table = 'ai_analyses';
    protected $fillable = [
        'publication_id',
        'user_id',
        'analysis_type',
        'input_data',
        'ai_response',
        'summary',
        'confidence_score',
    ];

    protected $casts = [
        'input_data' => 'array',
        'ai_response' => 'array',
        'confidence_score' => 'decimal:2',
    ];

    // Relation: Une analyse appartient à une publication
    public function publication(): BelongsTo
    {
        return $this->belongsTo(Publication::class);
    }

    // Relation: Une analyse appartient à un utilisateur
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

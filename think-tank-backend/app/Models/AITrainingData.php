<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AITrainingData extends Model
{
    use HasFactory;

    protected $table = 'ai_training_data';

    protected $fillable = [
        'query',
        'expected_response',
        'actual_response',
        'user_feedback',
    ];

    // Scope: Feedback positif
    public function scopePositive($query)
    {
        return $query->where('user_feedback', 'positive');
    }
}

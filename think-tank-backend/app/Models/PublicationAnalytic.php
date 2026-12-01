<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PublicationAnalytic extends Model
{
    use HasFactory;

    protected $fillable = [
        'publication_id',
        'date',
        'views',
        'shares',
        'average_read_time',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    // Relation: Une analytic appartient à une publication
    public function publication(): BelongsTo
    {
        return $this->belongsTo(Publication::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ResearchProject extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'objectives',
        'status',
        'start_date',
        'end_date',
        'coordinator_id',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    // Relation: Un projet appartient à un coordinateur
    public function coordinator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'coordinator_id');
    }

    // Relation: Un projet a plusieurs membres
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_members', 'project_id', 'user_id')
            ->withPivot('role', 'joined_at');
    }

    // Relation: Un projet a plusieurs milestones
    public function milestones(): HasMany
    {
        return $this->hasMany(ProjectMilestone::class, 'project_id');
    }

    // Scope: Projets actifs
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    // Helper: Progression du projet (%)
    public function getProgressAttribute(): int
    {
        if (array_key_exists('milestones_count', $this->attributes)) {
            $total = (int) $this->attributes['milestones_count'];
            $completed = (int) ($this->attributes['completed_milestones_count'] ?? 0);

            if ($total === 0) {
                return 0;
            }

            return (int) round(($completed / $total) * 100);
        }

        if ($this->relationLoaded('milestones')) {
            $total = $this->milestones->count();

            if ($total === 0) {
                return 0;
            }

            $completed = $this->milestones->where('status', 'completed')->count();

            return (int) round(($completed / $total) * 100);
        }

        $total = $this->milestones()->count();
        if ($total === 0) {
            return 0;
        }

        $completed = $this->milestones()->where('status', 'completed')->count();

        return (int) round(($completed / $total) * 100);
    }
}
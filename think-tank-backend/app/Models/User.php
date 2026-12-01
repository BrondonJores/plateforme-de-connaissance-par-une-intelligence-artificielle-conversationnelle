<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser, HasName
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    protected $fillable = [
        'username',
        'email',
        'password',
        'first_name',
        'last_name',
        'profile_picture',
        'bio',
        'specialization',
        'role_id',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    public function getFilamentName(): string
    {
        return $this->full_name ?? $this->username ?? $this->email;
    }

    public function getFilamentAvatarUrl(): ?string
    {
        return $this->profile_picture
            ? asset('storage/' . $this->profile_picture)
            : null;
    }

    // Relation: Un utilisateur appartient à un rôle
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    // Relation: Un utilisateur a plusieurs publications (en tant qu'auteur)
    public function publications(): HasMany
    {
        return $this->hasMany(Publication::class, 'author_id');
    }

    // Relation: Un utilisateur peut être co-auteur de plusieurs publications
    public function coAuthoredPublications(): BelongsToMany
    {
        return $this->belongsToMany(Publication::class, 'co_authors');
    }

    // Relation: Un utilisateur a plusieurs commentaires
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    // Relation: Un utilisateur a créé plusieurs topics de forum
    public function forumTopics(): HasMany
    {
        return $this->hasMany(ForumTopic::class, 'created_by');
    }

    // Relation: Un utilisateur a plusieurs réponses de forum
    public function forumReplies(): HasMany
    {
        return $this->hasMany(ForumReply::class);
    }

    // Relation: Un utilisateur coordonne plusieurs projets
    public function coordinatedProjects(): HasMany
    {
        return $this->hasMany(ResearchProject::class, 'coordinator_id');
    }

    // Relation: Un utilisateur est membre de plusieurs projets
    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(ResearchProject::class, 'project_members', 'user_id', 'project_id')
            ->withPivot('role', 'joined_at');
    }

    // Relation: Un utilisateur organise plusieurs événements
    public function organizedEvents(): HasMany
    {
        return $this->hasMany(Event::class, 'organizer_id');
    }

    // Relation: Un utilisateur participe à plusieurs événements
    public function events(): BelongsToMany
    {
        return $this->belongsToMany(Event::class, 'event_participants', 'user_id', 'event_id')
            ->withPivot('registration_date', 'attendance_status');
    }

    // Relation: Un utilisateur a plusieurs analyses IA
    public function aiAnalyses(): HasMany
    {
        return $this->hasMany(AIAnalysis::class);
    }

    // Relation: Un utilisateur a plusieurs conversations IA
    public function aiConversations(): HasMany
    {
        return $this->hasMany(AIConversation::class);
    }

    // Relation: Un utilisateur a plusieurs notifications
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    // Relation: Un utilisateur a plusieurs logs d'activité
    public function activityLogs(): HasMany
    {
        return $this->hasMany(UserActivityLog::class);
    }

    // Helper: Vérifier si admin
    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    // Helper: Vérifier si moderator
    public function isModerator(): bool
    {
        return $this->hasRole('moderator');
    }

    // Helper: Nom complet
    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->hasRole(['admin', 'moderator']);
    }
}

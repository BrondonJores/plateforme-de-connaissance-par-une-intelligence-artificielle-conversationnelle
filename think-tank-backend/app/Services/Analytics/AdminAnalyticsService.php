<?php

namespace App\Services\Analytics;

use App\Contracts\Analytics\AdminAnalyticsServiceContract;
use App\Models\Comment;
use App\Models\Event;
use App\Models\ForumTopic;
use App\Models\Publication;
use App\Models\ResearchProject;
use App\Models\User;
use App\Models\UserActivityLog;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AdminAnalyticsService implements AdminAnalyticsServiceContract
{
    private const DASHBOARD_CACHE_KEY = 'analytics:dashboard:v2';
    private const EVENTS_CACHE_KEY = 'analytics:events:v2';

    public function dashboard(): array
    {
        return Cache::remember(self::DASHBOARD_CACHE_KEY, now()->addMinutes(5), function (): array {
            $roleTable = config('permission.table_names.roles', 'roles');
            $modelHasRolesTable = config('permission.table_names.model_has_roles', 'model_has_roles');
            $recentThreshold = now()->subDays(30);

            return [
                'total_users' => User::count(),
                'total_publications' => Publication::count(),
                'total_events' => Event::count(),
                'total_projects' => ResearchProject::count(),
                'total_comments' => Comment::count(),
                'total_forum_topics' => ForumTopic::count(),
                'recent' => [
                    'new_users' => User::where('created_at', '>=', $recentThreshold)->count(),
                    'new_publications' => Publication::where('created_at', '>=', $recentThreshold)->count(),
                    'new_events' => Event::where('created_at', '>=', $recentThreshold)->count(),
                ],
                'publications_by_status' => $this->publicationCountsByStatus(),
                'publications_by_category' => $this->publicationCountsByCategory(),
                'events_by_type' => $this->eventCountsByType(),
                'projects_by_status' => $this->projectCountsByStatus(),
                'users_by_role' => $this->userCountsByRole($roleTable, $modelHasRolesTable),
                'top_publications' => $this->topPublications(),
                'top_contributors' => $this->topContributors(),
            ];
        });
    }

    public function publications(int $period): array
    {
        return Cache::remember("analytics:publications:v2:{$period}", now()->addMinutes(5), function () use ($period): array {
            return [
                'publications_by_day' => $this->publicationCountsByDay($period),
                'total_views' => (int) Publication::sum('views_count'),
                'most_viewed' => $this->topPublications(),
            ];
        });
    }

    public function activity(int $period): array
    {
        return Cache::remember("analytics:activity:v2:{$period}", now()->addMinutes(2), function () use ($period): array {
            $threshold = CarbonImmutable::today()->subDays($period - 1)->startOfDay();

            return [
                'activity_by_day' => $this->activityCountsByDay($period),
                'activity_by_type' => DB::table('user_activity_logs')
                    ->select('action_type', DB::raw('count(*) as count'))
                    ->where('created_at', '>=', $threshold)
                    ->groupBy('action_type')
                    ->orderBy('action_type')
                    ->get()
                    ->map(fn ($row): array => [
                        'action_type' => (string) $row->action_type,
                        'count' => (int) $row->count,
                    ])
                    ->all(),
                'recent_activity' => $this->recentActivity(),
            ];
        });
    }

    public function events(): array
    {
        return Cache::remember(self::EVENTS_CACHE_KEY, now()->addMinutes(5), function (): array {
            return [
                'upcoming_events' => Event::upcoming()->count(),
                'past_events' => Event::past()->count(),
                'total_participants' => DB::table('event_participants')->count(),
                'events_by_type' => $this->eventCountsByType(),
                'most_popular_events' => $this->mostPopularEvents(),
            ];
        });
    }

    private function publicationCountsByStatus(): array
    {
        return DB::table('publications')
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->orderBy('status')
            ->get()
            ->map(fn ($row): array => [
                'status' => (string) $row->status,
                'count' => (int) $row->count,
            ])
            ->all();
    }

    private function publicationCountsByCategory(): array
    {
        return DB::table('publications')
            ->leftJoin('categories', 'publications.category_id', '=', 'categories.id')
            ->selectRaw("COALESCE(categories.name, 'Sans catégorie') as name, count(*) as count")
            ->groupBy('categories.name')
            ->orderBy('name')
            ->get()
            ->map(fn ($row): array => [
                'name' => (string) $row->name,
                'count' => (int) $row->count,
            ])
            ->all();
    }

    private function eventCountsByType(): array
    {
        return DB::table('events')
            ->select('event_type', DB::raw('count(*) as count'))
            ->groupBy('event_type')
            ->orderBy('event_type')
            ->get()
            ->map(fn ($row): array => [
                'event_type' => (string) $row->event_type,
                'count' => (int) $row->count,
            ])
            ->all();
    }

    private function projectCountsByStatus(): array
    {
        return DB::table('research_projects')
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->orderBy('status')
            ->get()
            ->map(fn ($row): array => [
                'status' => (string) $row->status,
                'count' => (int) $row->count,
            ])
            ->all();
    }

    private function userCountsByRole(string $roleTable, string $modelHasRolesTable): array
    {
        return DB::table($roleTable)
            ->select("{$roleTable}.name", DB::raw('count(*) as count'))
            ->join($modelHasRolesTable, "{$roleTable}.id", '=', "{$modelHasRolesTable}.role_id")
            ->where("{$modelHasRolesTable}.model_type", User::class)
            ->groupBy("{$roleTable}.id", "{$roleTable}.name")
            ->orderBy("{$roleTable}.name")
            ->get()
            ->map(fn ($row): array => [
                'name' => (string) $row->name,
                'count' => (int) $row->count,
            ])
            ->all();
    }

    private function topPublications(int $limit = 10): array
    {
        return Publication::query()
            ->with([
                'author:id,username,first_name,last_name',
                'category:id,name,slug',
            ])
            ->orderByDesc('views_count')
            ->limit($limit)
            ->get(['id', 'title', 'slug', 'views_count', 'publish_date', 'author_id', 'category_id'])
            ->map(fn (Publication $publication): array => [
                'id' => $publication->id,
                'title' => $publication->title,
                'slug' => $publication->slug,
                'views_count' => (int) $publication->views_count,
                'publish_date' => $publication->publish_date?->format('Y-m-d H:i:s'),
                'author' => $this->userSummary($publication->author),
                'category' => $publication->category === null ? null : [
                    'id' => $publication->category->id,
                    'name' => $publication->category->name,
                    'slug' => $publication->category->slug,
                ],
            ])
            ->all();
    }

    private function topContributors(int $limit = 10): array
    {
        return User::query()
            ->withCount(['publications', 'comments', 'forumTopics'])
            ->orderByRaw('(publications_count + comments_count + forum_topics_count) desc')
            ->orderBy('id')
            ->limit($limit)
            ->get(['id', 'username', 'first_name', 'last_name'])
            ->map(function (User $user): array {
                $totalContributions = (int) $user->publications_count + (int) $user->comments_count + (int) $user->forum_topics_count;

                return [
                    'id' => $user->id,
                    'username' => $user->username,
                    'first_name' => $user->first_name,
                    'last_name' => $user->last_name,
                    'publications_count' => (int) $user->publications_count,
                    'comments_count' => (int) $user->comments_count,
                    'forum_topics_count' => (int) $user->forum_topics_count,
                    'total_contributions_count' => $totalContributions,
                ];
            })
            ->all();
    }

    private function publicationCountsByDay(int $period): array
    {
        $start = CarbonImmutable::today()->subDays($period - 1);
        $counts = DB::table('publications')
            ->selectRaw('DATE(created_at) as date, count(*) as count')
            ->where('created_at', '>=', $start->startOfDay())
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('count', 'date');

        return $this->fillDailyBuckets($start, $period, $counts);
    }

    private function activityCountsByDay(int $period): array
    {
        $start = CarbonImmutable::today()->subDays($period - 1);
        $counts = DB::table('user_activity_logs')
            ->selectRaw('DATE(created_at) as date, count(*) as count')
            ->where('created_at', '>=', $start->startOfDay())
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('count', 'date');

        return $this->fillDailyBuckets($start, $period, $counts);
    }

    private function fillDailyBuckets(CarbonImmutable $start, int $period, Collection $counts): array
    {
        return collect(range(0, $period - 1))
            ->map(function (int $offset) use ($start, $counts): array {
                $date = $start->addDays($offset)->toDateString();

                return [
                    'date' => $date,
                    'count' => (int) ($counts->get($date) ?? 0),
                ];
            })
            ->all();
    }

    private function recentActivity(int $limit = 50): array
    {
        return UserActivityLog::query()
            ->with('user:id,username,first_name,last_name')
            ->latest()
            ->limit($limit)
            ->get(['id', 'user_id', 'action_type', 'target_type', 'target_id', 'created_at'])
            ->map(fn (UserActivityLog $log): array => [
                'id' => $log->id,
                'action_type' => $log->action_type,
                'target_type' => $log->target_type,
                'target_id' => $log->target_id,
                'created_at' => $log->created_at->format('Y-m-d H:i:s'),
                'user' => $this->userSummary($log->user),
            ])
            ->all();
    }

    private function mostPopularEvents(int $limit = 10): array
    {
        return Event::query()
            ->with(['organizer:id,username,first_name,last_name'])
            ->withCount('participants')
            ->orderByDesc('participants_count')
            ->orderBy('id')
            ->limit($limit)
            ->get(['id', 'title', 'event_type', 'location', 'start_datetime', 'end_datetime', 'organizer_id', 'max_participants'])
            ->map(fn (Event $event): array => [
                'id' => $event->id,
                'title' => $event->title,
                'event_type' => $event->event_type,
                'location' => $event->location,
                'start_datetime' => $event->start_datetime->format('Y-m-d H:i:s'),
                'end_datetime' => $event->end_datetime->format('Y-m-d H:i:s'),
                'max_participants' => $event->max_participants,
                'participants_count' => (int) $event->participants_count,
                'organizer' => $this->userSummary($event->organizer),
            ])
            ->all();
    }

    private function userSummary(?User $user): ?array
    {
        if ($user === null) {
            return null;
        }

        return [
            'id' => $user->id,
            'username' => $user->username,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
        ];
    }
}
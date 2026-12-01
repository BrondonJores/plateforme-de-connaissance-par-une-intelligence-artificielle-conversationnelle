<?php

namespace App\Providers;

use App\Contracts\Admin\SystemStatsServiceContract;
use App\Contracts\AI\AIAnalyticsServiceContract;
use App\Contracts\AI\AIConversationServiceContract;
use App\Contracts\AI\AssistantKnowledgeServiceContract;
use App\Contracts\AI\ChatGenerationServiceContract;
use App\Contracts\AI\ContentAssistantServiceContract;
use App\Contracts\AI\PublicationAnalysisServiceContract;
use App\Contracts\AI\PublicationSummaryServiceContract;
use App\Contracts\AI\RealtimeVoiceSessionServiceContract;
use App\Contracts\AI\StreamChatGenerationServiceContract;
use App\Contracts\AI\VoiceAssistantServiceContract;
use App\Contracts\AI\WebSearchServiceContract;
use App\Contracts\Analytics\AdminAnalyticsServiceContract;
use App\Contracts\Auth\AuthenticationServiceContract;
use App\Contracts\Auth\ProfileServiceContract;
use App\Contracts\Categories\CategoryManagementServiceContract;
use App\Contracts\Categories\CategoryQueryServiceContract;
use App\Contracts\Comments\CommentManagementServiceContract;
use App\Contracts\Comments\CommentQueryServiceContract;
use App\Contracts\Events\EventManagementServiceContract;
use App\Contracts\Events\EventQueryServiceContract;
use App\Contracts\Forums\ForumReplyManagementServiceContract;
use App\Contracts\Forums\ForumReplyQueryServiceContract;
use App\Contracts\Forums\ForumTopicManagementServiceContract;
use App\Contracts\Forums\ForumTopicQueryServiceContract;
use App\Contracts\Notifications\NotificationManagementServiceContract;
use App\Contracts\Notifications\NotificationQueryServiceContract;
use App\Contracts\Polls\PollManagementServiceContract;
use App\Contracts\Polls\PollQueryServiceContract;
use App\Contracts\Projects\ProjectManagementServiceContract;
use App\Contracts\Projects\ProjectQueryServiceContract;
use App\Contracts\Publications\PublicationManagementServiceContract;
use App\Contracts\Publications\PublicationQueryServiceContract;
use App\Contracts\Search\SiteSearchServiceContract;
use App\Contracts\Tags\TagManagementServiceContract;
use App\Contracts\Tags\TagQueryServiceContract;
use App\Contracts\TextGenerationService;
use App\Contracts\Users\UserDirectoryServiceContract;
use App\Contracts\Users\UserManagementServiceContract;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Event;
use App\Models\ForumReply;
use App\Models\ForumTopic;
use App\Models\Notification;
use App\Models\Publication;
use App\Models\Poll;
use App\Models\ResearchProject;
use App\Models\Tag;
use App\Models\User;
use App\Observers\TracksUserActivity;
use App\Observers\PublicationObserver;
use App\Services\Admin\SystemStatsService;
use App\Services\AI\AIAnalyticsService;
use App\Services\AI\AIConversationService;
use App\Services\AI\AssistantKnowledgeService;
use App\Services\AI\ContentAssistantService;
use App\Services\AI\HaystackChatService;
use App\Services\AI\HaystackVoiceAssistantService;
use App\Services\AI\LiveKitRealtimeVoiceSessionService;
use App\Services\AI\OpenAIRealtimeVoiceSessionService;
use App\Services\AI\PipecatRealtimeVoiceSessionService;
use App\Services\AI\PublicationAnalysisService;
use App\Services\AI\PublicationSummaryService;
use App\Services\AI\SearxngWebSearchService;
use App\Services\Analytics\AdminAnalyticsService;
use App\Services\Auth\AuthenticationService;
use App\Services\Auth\ProfileService;
use App\Services\Categories\CategoryManagementService;
use App\Services\Categories\CategoryQueryService;
use App\Services\Comments\CommentManagementService;
use App\Services\Comments\CommentQueryService;
use App\Services\Events\EventManagementService;
use App\Services\Events\EventQueryService;
use App\Services\Forums\ForumReplyManagementService;
use App\Services\Forums\ForumReplyQueryService;
use App\Services\Forums\ForumTopicManagementService;
use App\Services\Forums\ForumTopicQueryService;
use App\Services\Notifications\NotificationManagementService;
use App\Services\Notifications\NotificationQueryService;
use App\Services\Polls\PollManagementService;
use App\Services\Polls\PollQueryService;
use App\Services\Projects\ProjectManagementService;
use App\Services\Projects\ProjectQueryService;
use App\Services\Publications\PublicationManagementService;
use App\Services\Publications\PublicationQueryService;
use App\Services\Search\SiteSearchService;
use App\Services\Tags\TagManagementService;
use App\Services\Tags\TagQueryService;
use App\Services\Users\UserDirectoryService;
use App\Services\Users\UserManagementService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $bindings = [
            TextGenerationService::class => HaystackChatService::class,
            ChatGenerationServiceContract::class => HaystackChatService::class,
            StreamChatGenerationServiceContract::class => HaystackChatService::class,
            VoiceAssistantServiceContract::class => HaystackVoiceAssistantService::class,
            WebSearchServiceContract::class => SearxngWebSearchService::class,
            ContentAssistantServiceContract::class => ContentAssistantService::class,
            PublicationAnalysisServiceContract::class => PublicationAnalysisService::class,
            SystemStatsServiceContract::class => SystemStatsService::class,
            AIAnalyticsServiceContract::class => AIAnalyticsService::class,
            AIConversationServiceContract::class => AIConversationService::class,
            AssistantKnowledgeServiceContract::class => AssistantKnowledgeService::class,
            PublicationSummaryServiceContract::class => PublicationSummaryService::class,
            AdminAnalyticsServiceContract::class => AdminAnalyticsService::class,
            AuthenticationServiceContract::class => AuthenticationService::class,
            ProfileServiceContract::class => ProfileService::class,
            CategoryManagementServiceContract::class => CategoryManagementService::class,
            CategoryQueryServiceContract::class => CategoryQueryService::class,
            CommentManagementServiceContract::class => CommentManagementService::class,
            CommentQueryServiceContract::class => CommentQueryService::class,
            EventManagementServiceContract::class => EventManagementService::class,
            EventQueryServiceContract::class => EventQueryService::class,
            ForumReplyManagementServiceContract::class => ForumReplyManagementService::class,
            ForumReplyQueryServiceContract::class => ForumReplyQueryService::class,
            ForumTopicManagementServiceContract::class => ForumTopicManagementService::class,
            ForumTopicQueryServiceContract::class => ForumTopicQueryService::class,
            NotificationManagementServiceContract::class => NotificationManagementService::class,
            NotificationQueryServiceContract::class => NotificationQueryService::class,
            PollManagementServiceContract::class => PollManagementService::class,
            PollQueryServiceContract::class => PollQueryService::class,
            ProjectManagementServiceContract::class => ProjectManagementService::class,
            ProjectQueryServiceContract::class => ProjectQueryService::class,
            PublicationManagementServiceContract::class => PublicationManagementService::class,
            PublicationQueryServiceContract::class => PublicationQueryService::class,
            SiteSearchServiceContract::class => SiteSearchService::class,
            TagManagementServiceContract::class => TagManagementService::class,
            TagQueryServiceContract::class => TagQueryService::class,
            UserDirectoryServiceContract::class => UserDirectoryService::class,
            UserManagementServiceContract::class => UserManagementService::class,
        ];

        foreach ($bindings as $abstract => $concrete) {
            $this->app->bind($abstract, $concrete);
        }

        $this->app->bind(RealtimeVoiceSessionServiceContract::class, function (): RealtimeVoiceSessionServiceContract {
            $provider = (string) config('services.voice.realtime.provider', 'auto');
            $openAiKey = trim((string) env('OPENAI_API_KEY', ''));
            $pipecatEnabled = (bool) config('services.voice.realtime.pipecat.enabled', false);

            if ($provider === 'auto') {
                $provider = $openAiKey !== ''
                    ? 'openai'
                    : ($pipecatEnabled ? 'pipecat-local' : 'livekit-local');
            }

            return match ($provider) {
                'pipecat-local' => new PipecatRealtimeVoiceSessionService(),
                'livekit-local' => new LiveKitRealtimeVoiceSessionService(),
                default => new OpenAIRealtimeVoiceSessionService(),
            };
        });
    }

    public function boot(): void
    {
        Publication::observe(PublicationObserver::class);
        Publication::observe(TracksUserActivity::class);
        Event::observe(TracksUserActivity::class);
        Comment::observe(TracksUserActivity::class);
        Category::observe(TracksUserActivity::class);
        Tag::observe(TracksUserActivity::class);
        Poll::observe(TracksUserActivity::class);
        User::observe(TracksUserActivity::class);
        ResearchProject::observe(TracksUserActivity::class);
        ForumTopic::observe(TracksUserActivity::class);
        ForumReply::observe(TracksUserActivity::class);
        Notification::observe(TracksUserActivity::class);

        RateLimiter::for('auth', function (Request $request) {
            $email = Str::lower((string) $request->input('email'));
            $key = $email !== '' ? $email . '|' . $request->ip() : $request->ip();

            return Limit::perMinute(5)->by($key);
        });

        RateLimiter::for('ai', function (Request $request) {
            return Limit::perMinute(12)->by((string) ($request->user()?->id ?? $request->ip()));
        });

        RateLimiter::for('ai-stream', function (Request $request) {
            return Limit::perMinute(12)->by((string) ($request->user()?->id ?? $request->ip()));
        });

        RateLimiter::for('ai-stream-metadata', function (Request $request) {
            return Limit::perMinute(60)->by((string) ($request->user()?->id ?? $request->ip()));
        });

        RateLimiter::for('ai-voice', function (Request $request) {
            return Limit::perMinute(30)->by((string) ($request->user()?->id ?? $request->ip()));
        });
    }
}

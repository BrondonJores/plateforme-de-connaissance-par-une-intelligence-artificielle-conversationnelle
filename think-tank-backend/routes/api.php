<?php

use App\Http\Controllers\API\Admin\SystemStatsController;
use App\Http\Controllers\API\AssistantVoiceController;
use App\Http\Controllers\API\AIController;
use App\Http\Controllers\AIStreamController;
use App\Http\Controllers\API\AnalyticsController;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\CategoryController;
use App\Http\Controllers\API\CommentController;
use App\Http\Controllers\API\EventController;
use App\Http\Controllers\API\ForumReplyController;
use App\Http\Controllers\API\ForumTopicController;
use App\Http\Controllers\API\NotificationController;
use App\Http\Controllers\API\PollController;
use App\Http\Controllers\API\ProjectController;
use App\Http\Controllers\API\PublicationController;
use App\Http\Controllers\API\PublicationMediaController;
use App\Http\Controllers\API\SearchController;
use App\Http\Controllers\API\TagController;
use App\Http\Controllers\API\UserAvatarController;
use App\Http\Controllers\API\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:auth');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth');
    });

    Route::prefix('publications')->group(function () {
        Route::get('/', [PublicationController::class, 'index']);
        Route::get('/{publication}/cover', [PublicationMediaController::class, 'cover']);
        Route::get('/{publication}/attachment', [PublicationMediaController::class, 'attachment']);
        Route::get('/category/{slug}', [PublicationController::class, 'byCategory']);
        Route::get('/tag/{name}', [PublicationController::class, 'byTag']);
        Route::get('/{slug}', [PublicationController::class, 'show']);
    });

    Route::prefix('events')->group(function () {
        Route::get('/', [EventController::class, 'index']);
        Route::get('/upcoming', [EventController::class, 'upcoming']);
        Route::get('/{event}', [EventController::class, 'show']);
    });

    Route::get('/projects', [ProjectController::class, 'index']);
    Route::get('/projects/{project}', [ProjectController::class, 'show']);

    Route::prefix('forum')->group(function () {
        Route::get('/topics', [ForumTopicController::class, 'index']);
        Route::get('/topics/{topic}', [ForumTopicController::class, 'show']);
        Route::get('/topics/{topic}/replies', [ForumReplyController::class, 'index']);
    });

    Route::get('/polls', [PollController::class, 'index']);
    Route::get('/polls/{poll}', [PollController::class, 'show']);
    Route::get('/polls/{poll}/results', [PollController::class, 'results']);

    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/categories/{category}', [CategoryController::class, 'show']);
    Route::get('/tags', [TagController::class, 'index']);
    Route::get('/tags/popular', [TagController::class, 'popular']);
    Route::get('/tags/{tag}', [TagController::class, 'show']);

    Route::get('/experts', [UserController::class, 'experts']);
    Route::get('/experts/filters', [UserController::class, 'expertFilters']);
    Route::get('/experts/{user}/avatar', [UserAvatarController::class, 'expert']);
    Route::get('/experts/{user}', [UserController::class, 'expert']);

    Route::get('/search', [PublicationController::class, 'search']);
    Route::get('/search/global', SearchController::class);

    Route::prefix('comments')->group(function () {
        Route::get('/publication/{publicationId}', [CommentController::class, 'index']);
    });

    Route::post('/assistant/stream', [AIStreamController::class, 'stream'])
        ->middleware(['auth:sanctum', 'permission:use ai assistant', 'throttle:ai-stream']);
    Route::get('/assistant/stream/{requestId}/metadata', [AIStreamController::class, 'metadata'])
        ->middleware(['auth:sanctum', 'permission:use ai assistant', 'throttle:ai-stream-metadata']);
    Route::get('/assistant/voice/capabilities', [AssistantVoiceController::class, 'capabilities'])
        ->middleware('throttle:ai-voice');
    Route::post('/assistant/voice/realtime/session', [AssistantVoiceController::class, 'createRealtimeSession'])
        ->middleware('throttle:ai-voice');
    Route::post('/assistant/voice/transcribe', [AssistantVoiceController::class, 'transcribe'])
        ->middleware('throttle:ai-voice');
    Route::post('/assistant/voice/synthesize', [AssistantVoiceController::class, 'synthesize'])
        ->middleware('throttle:ai-voice');

    Route::middleware('auth:sanctum')->group(function () {
        Route::prefix('auth')->group(function () {
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::get('/user', [AuthController::class, 'user']);
            Route::put('/profile', [AuthController::class, 'updateProfile']);
            Route::put('/password', [AuthController::class, 'updatePassword']);
        });

        Route::prefix('publications')->group(function () {
            Route::post('/', [PublicationController::class, 'store']);
            Route::put('/{publication}', [PublicationController::class, 'update']);
            Route::delete('/{publication}', [PublicationController::class, 'destroy']);
        });

        Route::prefix('comments')->group(function () {
            Route::post('/', [CommentController::class, 'store']);
            Route::put('/{comment}', [CommentController::class, 'update']);
            Route::delete('/{comment}', [CommentController::class, 'destroy']);
        });

        Route::prefix('events')->group(function () {
            Route::post('/', [EventController::class, 'store']);
            Route::put('/{event}', [EventController::class, 'update']);
            Route::delete('/{event}', [EventController::class, 'destroy']);
            Route::post('/{event}/register', [EventController::class, 'register']);
            Route::delete('/{event}/unregister', [EventController::class, 'unregister']);
        });

        Route::prefix('projects')->group(function () {
            Route::post('/', [ProjectController::class, 'store']);
            Route::put('/{project}', [ProjectController::class, 'update']);
            Route::delete('/{project}', [ProjectController::class, 'destroy']);
            Route::post('/{project}/members', [ProjectController::class, 'addMember']);
            Route::delete('/{project}/members/{userId}', [ProjectController::class, 'removeMember']);
        });

        Route::prefix('forum')->group(function () {
            Route::post('/topics', [ForumTopicController::class, 'store']);
            Route::put('/topics/{topic}', [ForumTopicController::class, 'update']);
            Route::delete('/topics/{topic}', [ForumTopicController::class, 'destroy']);
            Route::post('/topics/{topic}/pin', [ForumTopicController::class, 'togglePin']);

            Route::post('/replies', [ForumReplyController::class, 'store']);
            Route::put('/replies/{reply}', [ForumReplyController::class, 'update']);
            Route::delete('/replies/{reply}', [ForumReplyController::class, 'destroy']);
        });

        Route::prefix('polls')->group(function () {
            Route::post('/', [PollController::class, 'store']);
            Route::delete('/{poll}', [PollController::class, 'destroy']);
            Route::post('/{poll}/vote', [PollController::class, 'vote']);
        });

        Route::prefix('ai')->middleware('throttle:ai')->group(function () {
            Route::get('/capabilities', [AIController::class, 'capabilities']);
            Route::post('/generate-summary', [AIController::class, 'generateSummary']);
            Route::post('/chat', [AIController::class, 'chat']);
            Route::get('/conversation/{sessionId}', [AIController::class, 'getConversation']);
            Route::get('/analytics', [AIController::class, 'analytics'])
                ->middleware('permission:view ai analytics');
        });

        Route::prefix('users')->group(function () {
            Route::get('/', [UserController::class, 'index'])
                ->middleware('permission:view users');
            Route::get('/{user}', [UserController::class, 'show']);
            Route::get('/{user}/avatar', [UserAvatarController::class, 'user']);
            Route::get('/{user}/stats', [UserController::class, 'stats']);
            Route::put('/{user}', [UserController::class, 'update']);
            Route::delete('/{user}', [UserController::class, 'destroy']);
        });

        Route::prefix('notifications')->group(function () {
            Route::get('/', [NotificationController::class, 'index']);
            Route::post('/read-all', [NotificationController::class, 'markAllAsRead']);
            Route::delete('/all', [NotificationController::class, 'destroyAll']);
            Route::post('/{notification}/read', [NotificationController::class, 'markAsRead']);
            Route::delete('/{notification}', [NotificationController::class, 'destroy']);
        });
    });

    Route::middleware(['auth:sanctum'])->prefix('admin')->group(function () {
        Route::get('/stats', SystemStatsController::class)
            ->middleware('permission:view analytics');

        Route::prefix('categories')->group(function () {
            Route::post('/', [CategoryController::class, 'store']);
            Route::put('/{category}', [CategoryController::class, 'update']);
            Route::delete('/{category}', [CategoryController::class, 'destroy']);
        });

        Route::prefix('tags')->group(function () {
            Route::post('/', [TagController::class, 'store']);
            Route::put('/{tag}', [TagController::class, 'update']);
            Route::delete('/{tag}', [TagController::class, 'destroy']);
        });

        Route::prefix('polls')->group(function () {
            Route::get('/', [PollController::class, 'index'])
                ->middleware('permission:view polls');
            Route::get('/{poll}', [PollController::class, 'show'])
                ->middleware('permission:view polls');
            Route::get('/{poll}/results', [PollController::class, 'results'])
                ->middleware('permission:view polls');
            Route::post('/', [PollController::class, 'store'])
                ->middleware('permission:create polls');
            Route::delete('/{poll}', [PollController::class, 'destroy'])
                ->middleware('permission:delete polls');
        });

        Route::prefix('users')->group(function () {
            Route::post('/', [UserController::class, 'store'])
                ->middleware('permission:create users');
            Route::get('/', [UserController::class, 'index'])
                ->middleware('permission:view users');
            Route::put('/{user}', [UserController::class, 'update'])
                ->middleware('permission:edit users');
            Route::delete('/{user}', [UserController::class, 'destroy'])
                ->middleware('permission:delete users');
        });

        Route::prefix('analytics')->group(function () {
            Route::get('/dashboard', [AnalyticsController::class, 'dashboard']);
            Route::get('/publications', [AnalyticsController::class, 'publications']);
            Route::get('/activity', [AnalyticsController::class, 'activity']);
            Route::get('/events', [AnalyticsController::class, 'events']);
        });
    });
});

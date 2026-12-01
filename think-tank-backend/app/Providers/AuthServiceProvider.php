<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Event;
use App\Models\ForumReply;
use App\Models\ForumTopic;
use App\Models\Notification;
use App\Models\Poll;
use App\Models\Publication;
use App\Models\ResearchProject;
use App\Models\Tag;
use App\Models\User;
use App\Policies\CategoryPolicy;
use App\Policies\CommentPolicy;
use App\Policies\EventPolicy;
use App\Policies\ForumReplyPolicy;
use App\Policies\ForumTopicPolicy;
use App\Policies\NotificationPolicy;
use App\Policies\PollPolicy;
use App\Policies\PublicationPolicy;
use App\Policies\ResearchProjectPolicy;
use App\Policies\TagPolicy;
use App\Policies\UserPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * Les mappings policy → model
     */
    protected $policies = [
        Publication::class => PublicationPolicy::class,
        Comment::class => CommentPolicy::class,
        Event::class => EventPolicy::class,
        ResearchProject::class => ResearchProjectPolicy::class,
        ForumTopic::class => ForumTopicPolicy::class,
        ForumReply::class => ForumReplyPolicy::class,
        Poll::class => PollPolicy::class,
        Category::class => CategoryPolicy::class,
        Tag::class => TagPolicy::class,
        Notification::class => NotificationPolicy::class,
        User::class => UserPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();
    }
}
<?php

namespace App\Observers;

use App\Contracts\TextGenerationService;
use App\Jobs\GenerateAIAnalysis;
use App\Models\Publication;
use Illuminate\Support\Str;

class PublicationObserver
{
    /**
     * Handle the Publication "created" event.
     */
    public function created(Publication $publication): void
    {
        if ($this->shouldDispatchAiAnalysis()) {
            GenerateAIAnalysis::dispatch($publication);
        }
    }

    /**
     * Handle the Publication "updated" event.
     */
    public function updated(Publication $publication): void
    {
        if (($publication->wasChanged('content') || $publication->wasChanged('abstract')) && $this->shouldDispatchAiAnalysis()) {
            GenerateAIAnalysis::dispatch($publication);
        }
    }

    /**
     * Handle the Publication "saving" event (avant sauvegarde).
     */
    public function saving(Publication $publication): void
    {
        if (empty($publication->slug) && ! empty($publication->title)) {
            $publication->slug = Str::slug($publication->title) . '-' . time();
        }
    }

    protected function shouldDispatchAiAnalysis(): bool
    {
        return app(TextGenerationService::class)->isEnabled() && ! app()->runningUnitTests();
    }
}

<section class="tt-empty-state">
    <div class="tt-empty-mark">AI</div>
    <p class="tt-empty-kicker">Nora prête</p>
    <h3 class="tt-empty-title">Comment puis-je vous aider ?</h3>
    <p class="tt-empty-copy">Pose une question libre, demande une vérification récente, ou lance une recherche structurée avec sources. L’historique reste disponible dans la colonne de gauche.</p>

    <div class="tt-empty-grid">
        @foreach ($quickPrompts as $prompt)
            <button
                type="button"
                wire:click='usePrompt(@js($prompt["message"]))'
                class="tt-empty-card"
            >
                <span>{{ $prompt['label'] }}</span>
                <p>{{ $prompt['message'] }}</p>
            </button>
        @endforeach
    </div>
</section>

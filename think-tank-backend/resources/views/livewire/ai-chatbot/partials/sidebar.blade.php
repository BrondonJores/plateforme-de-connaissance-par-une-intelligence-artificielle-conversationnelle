@php use Illuminate\Support\Str; @endphp

<aside class="tt-sidebar">
    <div class="tt-sidebar-top">
        <div class="tt-brand-row">
            <div class="tt-brand-mark">N</div>
            <div>
                <p class="tt-sidebar-kicker">Nora</p>
                <h2 class="tt-sidebar-title">Chat</h2>
                <p class="tt-sidebar-copy">Historique local, recherche web contrôlée et réponses sourcées.</p>
            </div>
        </div>

        <button
            wire:click="startNewConversation"
            @disabled($isLoading)
            class="tt-primary-button"
            type="button"
        >
            Nouveau chat
        </button>
    </div>

    <section class="tt-sidebar-section">
        <div class="tt-sidebar-section-head">
            <span>Conversations</span>
            <span class="tt-sidebar-count">{{ count($recentSessions) }}</span>
        </div>

        <div class="tt-session-list">
            @forelse ($recentSessions as $session)
                <button
                    type="button"
                    wire:click="switchSession('{{ $session['session_id'] }}')"
                    class="tt-session-card {{ $session['is_active'] ? 'is-active' : '' }}"
                >
                    <div class="tt-session-row">
                        <p class="tt-session-title">{{ $session['title'] }}</p>
                        @if ($session['web_search_used'])
                            <span class="tt-session-pill">Web</span>
                        @endif
                    </div>
                    <p class="tt-session-preview">{{ $session['preview'] !== '' ? $session['preview'] : 'Conversation locale enregistrée.' }}</p>
                    <div class="tt-session-meta">
                        <span>{{ $session['updated_at'] }}</span>
                        <span>{{ $session['turn_count'] }} tour{{ $session['turn_count'] > 1 ? 's' : '' }}</span>
                    </div>
                </button>
            @empty
                <div class="tt-sidebar-empty">
                    <p>Aucune conversation enregistrée pour l’instant.</p>
                    <p>Lance un premier échange et il apparaîtra ici.</p>
                </div>
            @endforelse
        </div>
    </section>

    <section class="tt-sidebar-section tt-sidebar-status">
        <div class="tt-sidebar-section-head">
            <span>Session active</span>
            <span class="tt-sidebar-count">{{ Str::upper(Str::substr($sessionId, 0, 8)) }}</span>
        </div>

        <div class="tt-stat-grid">
            <div class="tt-stat-card">
                <span class="tt-stat-label">Moteur</span>
                <strong>{{ $modelLabel }}</strong>
                <p>Inférence locale via Ollama.</p>
            </div>
            <div class="tt-stat-card">
                <span class="tt-stat-label">Recherche</span>
                <strong>{{ $useWebSearch ? 'Web + local' : 'Local pur' }}</strong>
                <p>{{ $this->webSearchStatusLabel }}</p>
            </div>
            <div class="tt-stat-card">
                <span class="tt-stat-label">Échanges</span>
                <strong>{{ $this->exchangeCount }}</strong>
                <p>{{ $this->messageCount }} messages dans la vue courante.</p>
            </div>
        </div>

        <div class="tt-sidebar-actions">
            <button
                type="button"
                wire:click="refreshWebSearchStatus"
                @disabled($isLoading)
                class="tt-secondary-button"
            >
                Vérifier SearXNG
            </button>
            <button
                type="button"
                wire:click="clearChat"
                @disabled($isLoading)
                class="tt-danger-button"
            >
                Effacer cette conversation
            </button>
        </div>
    </section>

    <div class="tt-user-card">
        <div class="tt-user-avatar">{{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}</div>
        <div class="tt-user-meta">
            <p>{{ auth()->user()->name ?? 'Utilisateur' }}</p>
            <span>Panneau Filament connecté</span>
        </div>
    </div>
</aside>

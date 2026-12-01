<div class="tt-composer-shell">
    <div class="tt-prompt-strip">
        @foreach ($quickPrompts as $prompt)
            <button
                type="button"
                wire:click='usePrompt(@js($prompt["message"]))'
                class="tt-prompt-chip"
            >
                {{ $prompt['label'] }}
            </button>
        @endforeach
    </div>

    <form wire:submit="send" class="tt-composer-card">
        <div class="tt-composer-toolbar">
            <button
                type="button"
                wire:click="toggleWebSearch"
                @disabled(!$webSearchAvailable || $isLoading)
                class="tt-tool-chip {{ $useWebSearch ? 'is-active' : '' }}"
            >
                {{ $useWebSearch ? 'Recherche web activé' : 'Recherche web désactivée' }}
            </button>

            <button
                type="button"
                wire:click="refreshWebSearchStatus"
                @disabled($isLoading)
                class="tt-tool-chip"
            >
                Vérifier SearXNG
            </button>

            <label class="tt-tool-select {{ !$webSearchAvailable ? 'is-disabled' : '' }}">
                <span>Sources</span>
                <select
                    wire:model.live="searchMaxResults"
                    @disabled(!$webSearchAvailable || $isLoading)
                >
                    @for ($results = 1; $results <= 10; $results++)
                        <option value="{{ $results }}">{{ $results }}</option>
                    @endfor
                </select>
            </label>
        </div>

        <div class="tt-composer-body">
            <textarea
                id="chat-composer"
                wire:model="message"
                placeholder="Écris ta demande, lance une recherche en ligne, ou demande une vérification récente…"
                rows="1"
                @disabled($isLoading)
                class="tt-composer-input"
                x-data
                x-on:input="$el.style.height = 'auto'; $el.style.height = Math.min($el.scrollHeight, 280) + 'px'"
                x-on:keydown.enter.prevent="if (!$event.shiftKey && !$wire.isLoading) $wire.send()"
            ></textarea>

            <button
                type="submit"
                @disabled($isLoading)
                class="tt-send-button"
                aria-label="Envoyer"
            >
                @if ($isLoading)
                    <svg class="h-5 w-5 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                @else
                    <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M3.4 20.4l17.3-8.4L3.4 3.6l.1 6.2 12.1 2.2-12.1 2.2z" />
                    </svg>
                @endif
            </button>
        </div>

        <div class="tt-composer-footer">
            <span>{{ $this->webSearchStatusLabel }}</span>
            <span>Entrée pour envoyer · Maj + Entrée pour une nouvelle ligne</span>
        </div>
    </form>
</div>

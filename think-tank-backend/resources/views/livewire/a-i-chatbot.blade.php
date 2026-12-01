@php
    $quickPrompts = [
        ['label' => "Résumé exécutif", 'message' => "Rédige un résumé exécutif clair et structuré de ce sujet."],
        ['label' => "Veille récente", 'message' => "Fais une veille récente et compare les sources les plus crédibles sur ce sujet."],
        ['label' => "Plan de recherche", 'message' => "Propose un plan de recherche rigoureux avec étapes, risques et livrables."],
        ['label' => "Contre-arguments", 'message' => "Donne-moi les principaux contre-arguments et points de vigilance sur cette idée."],
    ];
@endphp

<div class="tt-chat-shell">
    @include('livewire.ai-chatbot.partials.sidebar', ['quickPrompts' => $quickPrompts])

    <section class="tt-chat-stage">
        @include('livewire.ai-chatbot.partials.header')

        <div id="chat-box" class="tt-chat-feed">
            <div class="tt-chat-feed-inner">
                @forelse ($messages as $index => $msg)
                    @include('livewire.ai-chatbot.partials.message-card', ['index' => $index, 'msg' => $msg])
                @empty
                    @include('livewire.ai-chatbot.partials.empty-state', ['quickPrompts' => $quickPrompts])
                @endforelse

                @if ($isLoading && (empty($messages) || empty(end($messages)['streaming'])))
                    <article class="tt-message tt-message-assistant">
                        <div class="tt-avatar tt-avatar-assistant">
                            <span>N</span>
                        </div>
                        <div class="tt-message-body tt-message-panel">
                            <div class="tt-message-meta-row">
                                <span class="tt-message-author">Nora</span>
                                <span class="tt-message-timestamp">{{ now()->format('H:i') }}</span>
                                <span class="tt-message-pill is-live">En cours</span>
                            </div>
                            <div class="tt-typing-row" aria-label="Génération en cours">
                                <span></span>
                                <span></span>
                                <span></span>
                            </div>
                            <p class="tt-typing-copy">Le modèle prépare la réponse, relit le contexte et consolide les sources disponibles.</p>
                        </div>
                    </article>
                @endif
            </div>
        </div>

        @include('livewire.ai-chatbot.partials.composer', ['quickPrompts' => $quickPrompts])
    </section>
</div>

@script
<script>
    if (typeof window.isMetadataHeaderLine !== 'function') {
        window.isMetadataHeaderLine = function isMetadataHeaderLine() {
            return false;
        };
    }

    let fullText = '';

    function getStreamingTarget(index) {
        if (!Number.isInteger(index)) {
            return null;
        }

        return document.querySelector(`[data-chat-stream-preview="${index}"]`)
            ?? document.querySelector(`[data-chat-message-content="${index}"]`);
    }

    async function waitForStreamingTarget(index) {
        for (let attempt = 0; attempt < 24; attempt++) {
            const target = getStreamingTarget(index);
            if (target) {
                return target;
            }

            await new Promise((resolve) => requestAnimationFrame(resolve));
        }

        return null;
    }

    function renderStreamingPreview(index, content) {
        const target = getStreamingTarget(index);
        if (!target) {
            return false;
        }

        target.textContent = content;
        return true;
    }

    $wire.on('start-streaming', async (data) => {
        const { message, history, assistantIndex, requestId, searchWeb, searchMaxResults } = data;
        fullText = '';

        await waitForStreamingTarget(assistantIndex);
        renderStreamingPreview(assistantIndex, '');
        scrollToBottom();

        try {
            const response = await fetch('{{ route("ai.stream") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                },
                body: JSON.stringify({
                    message,
                    history,
                    request_id: requestId,
                    search_web: !!searchWeb,
                    search_max_results: searchMaxResults,
                }),
            });

            if (!response.ok) {
                const payload = await response.json().catch(() => null);

                $wire.dispatch('finish-stream', {
                    userMessage: message,
                    fullResponse: payload?.message ?? 'Erreur de connexion avec le serveur.',
                    requestId,
                });

                return;
            }

            if (!response.body) {
                throw new Error('Le flux de réponse est indisponible.');
            }

            const reader = response.body.getReader();
            const decoder = new TextDecoder();

            while (true) {
                const { value, done } = await reader.read();
                if (done) {
                    break;
                }

                fullText += decoder.decode(value, { stream: true });
                renderStreamingPreview(assistantIndex, fullText);
                scrollToBottom();
            }

            fullText += decoder.decode();
            renderStreamingPreview(assistantIndex, fullText);

            $wire.dispatch('finish-stream', {
                userMessage: message,
                fullResponse: fullText,
                requestId,
            });
        } catch (error) {
            $wire.dispatch('finish-stream', {
                userMessage: message,
                fullResponse: 'Erreur : ' + error.message,
                requestId,
            });
        }
    });

    function scrollToBottom() {
        const box = document.getElementById('chat-box');

        if (box) {
            requestAnimationFrame(() => {
                box.scrollTop = box.scrollHeight;
            });
        }
    }

    $wire.on('message-sent', scrollToBottom);
    $wire.on('message-complete', scrollToBottom);
    $wire.on('focus-composer', () => {
        requestAnimationFrame(() => document.getElementById('chat-composer')?.focus());
    });

    requestAnimationFrame(scrollToBottom);
</script>
@endscript

@php
    use Illuminate\Support\Str;

    $isUser = $msg['role'] === 'user';
    $assistantRequestedWebSearch = (bool) ($msg['web_search_requested'] ?? $msg['web_search'] ?? false);
    $assistantUsedWebSearch = (bool) ($msg['web_search_used'] ?? false);
    $sources = array_values((array) ($msg['sources'] ?? []));
    $sourcesCount = (int) ($msg['sources_count'] ?? count($sources));
@endphp

<article
    wire:key="chat-message-{{ $index }}-{{ $msg['role'] }}"
    class="tt-message {{ $isUser ? 'tt-message-user' : 'tt-message-assistant' }}"
    data-chat-message-index="{{ $index }}"
    data-chat-message-role="{{ $msg['role'] }}"
>
    @if ($isUser)
        <div class="tt-message-body tt-user-bubble">
            <div class="tt-message-meta-row">
                <span class="tt-message-author">Vous</span>
                <span class="tt-message-timestamp">{{ $msg['timestamp'] ?? '' }}</span>
            </div>
            <p class="tt-user-copy">{{ $msg['content'] }}</p>
        </div>
    @else
        <div class="tt-avatar tt-avatar-assistant">
            <span>N</span>
        </div>

        <div class="tt-message-body tt-message-panel">
            <div class="tt-message-meta-row">
                <span class="tt-message-author">Nora</span>
                <span class="tt-message-timestamp">{{ $msg['timestamp'] ?? '' }}</span>
                <span class="tt-message-pill">{{ $msg['model'] ?? $modelLabel }}</span>
                @if ($assistantRequestedWebSearch)
                    <span class="tt-message-pill {{ $assistantUsedWebSearch ? 'is-ready' : 'is-muted' }}">
                        {{ $assistantUsedWebSearch ? 'Recherche web utilisée' : 'Recherche web demandée' }}
                    </span>
                @endif
                @if ($sourcesCount > 0)
                    <span class="tt-message-pill is-muted">{{ $sourcesCount }} source{{ $sourcesCount > 1 ? 's' : '' }}</span>
                @endif
                @if (!empty($msg['streaming']))
                    <span class="tt-message-pill is-live">En cours</span>
                @endif
            </div>

            @if (!empty($msg['streaming']))
                <div
                    class="tt-stream-preview"
                    data-chat-stream-preview="{{ $index }}"
                    aria-live="polite"
                    aria-atomic="false"
                ></div>
            @endif

            <div
                class="tt-markdown prose prose-invert prose-sm max-w-none [&_a]:text-[#7dd3c0] [&_a]:underline [&_blockquote]:border-l-2 [&_blockquote]:border-white/10 [&_blockquote]:pl-4 [&_code]:rounded-md [&_code]:bg-white/5 [&_code]:px-1.5 [&_code]:py-0.5 [&_pre]:rounded-2xl [&_pre]:border [&_pre]:border-white/10 [&_pre]:bg-[#111111] [&_pre]:p-4{{ !empty($msg['streaming']) ? ' tt-markdown-hidden' : '' }}"
                data-chat-message-content="{{ $index }}"
            >
                {!! Str::markdown($msg['content'] ?: '') !!}
            </div>

            @if (!empty($msg['streaming']))
                <span class="tt-stream-caret"></span>
            @endif

            @if ($sources !== [])
                <div class="tt-sources-grid">
                    @foreach (array_slice($sources, 0, 4) as $source)
                        @php
                            $sourceUrl = (string) ($source['url'] ?? '');
                            $sourceHost = parse_url($sourceUrl, PHP_URL_HOST) ?? 'source';
                            $sourceTitle = (string) ($source['page_title'] ?? $source['title'] ?? 'Source web');
                            $sourceCopy = trim((string) ($source['page_excerpt'] ?? $source['snippet'] ?? ''));
                        @endphp
                        <a
                            href="{{ $sourceUrl }}"
                            target="_blank"
                            rel="noreferrer noopener"
                            class="tt-source-card"
                        >
                            <div class="tt-source-head">
                                <p>{{ $sourceTitle }}</p>
                                <span>{{ $sourceHost }}</span>
                            </div>
                            @if ($sourceCopy !== '')
                                <p class="tt-source-copy">{{ Str::limit($sourceCopy, 190) }}</p>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endif

            @if (empty($msg['streaming']) && !empty($msg['content']))
                <div class="tt-message-actions">
                    <button
                        type="button"
                        x-data="{}"
                        x-on:click="navigator.clipboard.writeText(@js($msg['content']))"
                        class="tt-inline-action"
                    >
                        Copier
                    </button>
                </div>
            @endif
        </div>
    @endif
</article>

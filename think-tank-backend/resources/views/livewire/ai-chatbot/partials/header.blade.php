@php use Illuminate\Support\Str; @endphp

<header class="tt-chat-header">
    <div class="tt-chat-header-main">
        <p class="tt-chat-kicker">Conversation active</p>
        <h1 class="tt-chat-title">{{ $this->conversationPreview }}</h1>
        <p class="tt-chat-subtitle">
            {{ $useWebSearch ? 'Recherche web activée pour ce chat.' : 'Mode local uniquement pour ce chat.' }}
        </p>
    </div>

    <div class="tt-header-pills">
        <span class="tt-header-pill">{{ $modelLabel }}</span>
        <span class="tt-header-pill {{ $webSearchAvailable ? 'is-ready' : 'is-muted' }}">{{ $this->webSearchStatusLabel }}</span>
        <span class="tt-header-pill is-muted">Session {{ Str::upper(Str::substr($sessionId, 0, 8)) }}</span>
        <span class="tt-header-pill is-muted">Référence {{ $referenceTimestamp }}</span>
    </div>
</header>

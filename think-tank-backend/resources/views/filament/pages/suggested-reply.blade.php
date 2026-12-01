@php
    $topic = $topic ?? null;
@endphp

@if (! $topic || empty($reply ?? null))
    @include('filament.pages.no-analysis', [
        'title' => 'Suggestion indisponible',
        'description' => 'L’IA n’a pas pu proposer de réponse exploitable pour cette discussion.',
    ])
@else
    <div class="space-y-6">
        <section class="rounded-[28px] border border-emerald-200 bg-gradient-to-br from-emerald-50 via-white to-emerald-100 p-6 shadow-sm dark:border-emerald-900/40 dark:from-emerald-950/20 dark:via-slate-900 dark:to-slate-900">
            <p class="text-xs font-semibold uppercase tracking-[0.28em] text-emerald-500 dark:text-emerald-300">Réponse suggérée</p>
            <h3 class="mt-3 text-2xl font-semibold text-slate-900 dark:text-slate-100">{{ $topic->title }}</h3>
            @if($topic->description)
                <p class="mt-3 text-sm leading-7 text-slate-600 dark:text-slate-400">{{ $topic->description }}</p>
            @endif
        </section>

        <section class="rounded-[26px] border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="prose prose-sm max-w-none text-slate-800 dark:prose-invert dark:text-slate-100">{!! \Illuminate\Support\Str::markdown($reply) !!}</div>
        </section>
    </div>
@endif

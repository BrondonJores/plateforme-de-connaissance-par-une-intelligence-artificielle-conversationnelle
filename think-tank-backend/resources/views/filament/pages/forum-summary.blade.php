@php
    $topic = $topic ?? null;
@endphp

@if (! $topic || empty($summary ?? null))
    @include('filament.pages.no-analysis', [
        'title' => 'Résumé indisponible',
        'description' => 'L’IA n’a pas pu produire un résumé exploitable pour cette discussion.',
    ])
@else
    <div class="space-y-6">
        <section class="rounded-[28px] border border-blue-200 bg-gradient-to-br from-blue-50 via-white to-blue-100 p-6 shadow-sm dark:border-blue-900/40 dark:from-blue-950/20 dark:via-slate-900 dark:to-slate-900">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="max-w-3xl">
                    <p class="text-xs font-semibold uppercase tracking-[0.28em] text-blue-500 dark:text-blue-300">Résumé de discussion</p>
                    <h3 class="mt-3 text-2xl font-semibold text-slate-900 dark:text-slate-100">{{ $topic->title }}</h3>
                    @if($topic->description)
                        <p class="mt-3 text-sm leading-7 text-slate-600 dark:text-slate-400">{{ $topic->description }}</p>
                    @endif
                </div>
                <div class="rounded-2xl bg-white/80 px-4 py-3 shadow-sm dark:bg-slate-800/80">
                    <p class="text-xs uppercase tracking-[0.2em] text-slate-400">Réponses</p>
                    <p class="mt-2 text-2xl font-semibold text-slate-900 dark:text-slate-100">{{ $topic->replies->count() }}</p>
                </div>
            </div>
        </section>

        <section class="rounded-[26px] border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="prose prose-sm max-w-none text-slate-800 dark:prose-invert dark:text-slate-100">{!! \Illuminate\Support\Str::markdown($summary) !!}</div>
        </section>
    </div>
@endif

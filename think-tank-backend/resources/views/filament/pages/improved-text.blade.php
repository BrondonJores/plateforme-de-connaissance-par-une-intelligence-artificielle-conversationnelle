@php
    $publication = $publication ?? null;
    $originalText = $publication ? trim(strip_tags((string) $publication->content)) : '';
@endphp

@if (! $publication || empty($improvedText ?? null))
    @include('filament.pages.no-analysis', [
        'title' => 'Texte amélioré indisponible',
        'description' => 'L’IA n’a pas fourni de proposition d’amélioration exploitable.',
    ])
@else
    <div class="space-y-6">
        <section class="rounded-[28px] border border-amber-200 bg-gradient-to-br from-amber-50 via-white to-amber-100 p-6 shadow-sm dark:border-amber-900/40 dark:from-amber-950/20 dark:via-slate-900 dark:to-slate-900">
            <p class="text-xs font-semibold uppercase tracking-[0.28em] text-amber-500 dark:text-amber-300">Amélioration éditoriale</p>
            <h3 class="mt-3 text-2xl font-semibold text-slate-900 dark:text-slate-100">{{ $publication->title }}</h3>
            <p class="mt-3 max-w-3xl text-sm leading-7 text-slate-600 dark:text-slate-400">
                Proposition générée à partir du contenu actuel. Le bloc de droite contient la version retravaillée, plus claire et plus exploitable.
            </p>
        </section>

        <div class="grid gap-4 xl:grid-cols-2">
            <section class="rounded-[26px] border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">Version actuelle</p>
                <div class="mt-4 max-h-[28rem] overflow-auto rounded-2xl bg-slate-50 p-4 text-sm leading-7 text-slate-700 dark:bg-slate-950/60 dark:text-slate-300">{{ $originalText !== '' ? $originalText : 'Le contenu source est vide.' }}</div>
            </section>

            <section class="rounded-[26px] border border-emerald-200 bg-white p-5 shadow-sm dark:border-emerald-900/40 dark:bg-slate-900">
                <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-500 dark:text-emerald-300">Proposition IA</p>
                <div class="prose prose-sm mt-4 max-h-[28rem] max-w-none overflow-auto rounded-2xl bg-emerald-50 p-4 text-slate-800 dark:prose-invert dark:bg-emerald-950/20 dark:text-slate-100">{!! \Illuminate\Support\Str::markdown($improvedText) !!}</div>
            </section>
        </div>
    </div>
@endif

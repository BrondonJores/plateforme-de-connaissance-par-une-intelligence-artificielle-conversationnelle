@php
    $project = $project ?? null;
@endphp

@if (! $project || empty($plan ?? null))
    @include('filament.pages.no-analysis', [
        'title' => 'Plan indisponible',
        'description' => 'L’IA n’a pas pu générer de plan de recherche exploitable pour ce projet.',
    ])
@else
    <div class="space-y-6">
        <section class="rounded-[28px] border border-indigo-200 bg-gradient-to-br from-indigo-50 via-white to-indigo-100 p-6 shadow-sm dark:border-indigo-900/40 dark:from-indigo-950/20 dark:via-slate-900 dark:to-slate-900">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="max-w-3xl">
                    <p class="text-xs font-semibold uppercase tracking-[0.28em] text-indigo-500 dark:text-indigo-300">Plan de recherche</p>
                    <h3 class="mt-3 text-2xl font-semibold text-slate-900 dark:text-slate-100">{{ $project->title }}</h3>
                    <p class="mt-3 text-sm leading-7 text-slate-600 dark:text-slate-400">Synthèse opérationnelle générée à partir de la description, des objectifs et du statut courant du projet.</p>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="rounded-2xl bg-white/80 px-4 py-3 shadow-sm dark:bg-slate-800/80">
                        <p class="text-xs uppercase tracking-[0.2em] text-slate-400">Statut</p>
                        <p class="mt-2 text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $project->status }}</p>
                    </div>
                    <div class="rounded-2xl bg-white/80 px-4 py-3 shadow-sm dark:bg-slate-800/80">
                        <p class="text-xs uppercase tracking-[0.2em] text-slate-400">Coordinateur</p>
                        <p class="mt-2 text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $project->coordinator?->full_name ?: $project->coordinator?->username ?: 'Non renseigné' }}</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="rounded-[26px] border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="prose prose-sm max-w-none text-slate-800 dark:prose-invert dark:text-slate-100">{!! \Illuminate\Support\Str::markdown($plan) !!}</div>
        </section>
    </div>
@endif

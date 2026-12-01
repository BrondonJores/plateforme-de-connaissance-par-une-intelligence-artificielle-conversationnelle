@php
    $publication = $publication ?? null;
    $publications = $publications ?? collect();
@endphp

@if ($publications->isEmpty())
    @include('filament.pages.no-analysis', [
        'title' => 'Aucune publication similaire trouvée',
        'description' => 'L’IA n’a pas identifié de recommandation suffisamment pertinente à partir du corpus actuel.',
    ])
@else
    <div class="space-y-6">
        @if($publication)
            <section class="rounded-[28px] border border-cyan-200 bg-gradient-to-br from-cyan-50 via-white to-cyan-100 p-6 shadow-sm dark:border-cyan-900/40 dark:from-cyan-950/20 dark:via-slate-900 dark:to-slate-900">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="max-w-3xl">
                        <p class="text-xs font-semibold uppercase tracking-[0.28em] text-cyan-500 dark:text-cyan-300">Recommandations IA</p>
                        <h3 class="mt-3 text-2xl font-semibold text-slate-900 dark:text-slate-100">{{ $publication->title }}</h3>
                        <p class="mt-3 text-sm leading-7 text-slate-600 dark:text-slate-400">Sélection priorisée à partir du titre, du résumé, de la catégorie et des tags déjà associés.</p>
                    </div>
                    <div class="rounded-2xl bg-white/80 px-4 py-3 text-right shadow-sm dark:bg-slate-800/80">
                        <p class="text-xs uppercase tracking-[0.2em] text-slate-400">Résultats</p>
                        <p class="mt-2 text-2xl font-semibold text-slate-900 dark:text-slate-100">{{ $publications->count() }}</p>
                    </div>
                </div>
            </section>
        @endif

        <div class="grid gap-4 lg:grid-cols-2">
            @foreach($publications as $item)
                <article class="rounded-[26px] border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex flex-wrap items-center gap-3 text-[11px] font-semibold uppercase tracking-[0.24em] text-slate-400">
                        @if($item->category?->name)
                            <span>{{ $item->category->name }}</span>
                        @endif
                        @if($item->publish_date)
                            <span>{{ $item->publish_date->format('d/m/Y') }}</span>
                        @endif
                    </div>

                    <h4 class="mt-3 text-lg font-semibold text-slate-900 dark:text-slate-100">{{ $item->title }}</h4>
                    <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">{{ $item->author?->full_name ?: $item->author?->username ?: 'Auteur inconnu' }}</p>
                    <p class="mt-4 text-sm leading-7 text-slate-700 dark:text-slate-300">{{ \Illuminate\Support\Str::limit($item->abstract ?: strip_tags((string) $item->content), 240) }}</p>

                    @if($item->tags->isNotEmpty())
                        <div class="mt-4 flex flex-wrap gap-2">
                            @foreach($item->tags as $tag)
                                <span class="inline-flex items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700 dark:bg-slate-800 dark:text-slate-200">{{ $tag->name }}</span>
                            @endforeach
                        </div>
                    @endif
                </article>
            @endforeach
        </div>
    </div>
@endif

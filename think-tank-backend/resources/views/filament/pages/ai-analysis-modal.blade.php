@php
    $publication = $publication ?? null;
    $analysisCollection = $analyses instanceof \Illuminate\Support\Collection ? $analyses : collect($analyses ?? []);
@endphp

@if (! $publication)
    @include('filament.pages.no-analysis', [
        'title' => 'Analyse introuvable',
        'description' => 'Impossible d’afficher cette analyse IA sans publication associée.',
    ])
@else
    @php
        $authorName = $publication->author?->full_name ?: $publication->author?->username ?: $publication->author?->email ?: 'Auteur inconnu';

        $normalizeKeywords = function ($value): array {
            if (is_array($value)) {
                return collect($value)->map(fn ($item) => trim((string) $item))->filter()->values()->all();
            }

            if (is_string($value) && $value !== '') {
                $decoded = json_decode($value, true);
                if (is_array($decoded)) {
                    return collect($decoded)->map(fn ($item) => trim((string) $item))->filter()->values()->all();
                }

                return collect(preg_split('/[,;\n]+/u', $value) ?: [])
                    ->map(fn ($item) => trim((string) $item))
                    ->filter()
                    ->values()
                    ->all();
            }

            return [];
        };

        $analysisMeta = [
            'summarization' => [
                'label' => 'Résumé',
                'accent' => 'blue',
                'badge_classes' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/60 dark:text-blue-100',
                'panel_classes' => 'border-blue-200 dark:border-blue-900/40',
            ],
            'topic_extraction' => [
                'label' => 'Mots-clés',
                'accent' => 'emerald',
                'badge_classes' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-100',
                'panel_classes' => 'border-emerald-200 dark:border-emerald-900/40',
            ],
            'sentiment' => [
                'label' => 'Sentiment',
                'accent' => 'amber',
                'badge_classes' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/60 dark:text-amber-100',
                'panel_classes' => 'border-amber-200 dark:border-amber-900/40',
            ],
            'text_improvement' => [
                'label' => 'Texte amélioré',
                'accent' => 'violet',
                'badge_classes' => 'bg-violet-100 text-violet-700 dark:bg-violet-900/60 dark:text-violet-100',
                'panel_classes' => 'border-violet-200 dark:border-violet-900/40',
            ],
        ];

        $latestByType = $analysisCollection
            ->sortByDesc(fn ($analysis) => $analysis->created_at?->timestamp ?? 0)
            ->groupBy('analysis_type')
            ->map(fn ($items) => $items->first())
            ->values();

        $latestIds = $latestByType->pluck('id')->filter()->all();
        $olderAnalyses = $analysisCollection
            ->sortByDesc(fn ($analysis) => $analysis->created_at?->timestamp ?? 0)
            ->reject(fn ($analysis) => in_array($analysis->id, $latestIds, true))
            ->values();

        $displaySummary = function ($analysis) use ($normalizeKeywords): string {
            $summary = trim((string) $analysis->summary);
            $response = is_array($analysis->ai_response) ? $analysis->ai_response : [];

            return match ($analysis->analysis_type) {
                'summarization' => trim((string) ($response['summary'] ?? '')) !== ''
                    ? trim((string) $response['summary'])
                    : ($summary !== '' && ! str_contains(mb_strtolower($summary), 'automatique généré') ? $summary : 'Aucun résumé détaillé disponible.'),
                'topic_extraction' => ($keywords = $normalizeKeywords($response['keywords'] ?? [])) !== []
                    ? 'Mots-clés identifiés : ' . implode(', ', $keywords)
                    : ($summary !== '' ? $summary : 'Aucun mot-clé exploitable extrait.'),
                'sentiment' => 'Tonalité globale : ' . ucfirst((string) ($response['sentiment'] ?? 'neutre')),
                'text_improvement' => \Illuminate\Support\Str::limit((string) ($response['improved_text'] ?? $summary), 220),
                default => $summary !== '' ? $summary : 'Analyse disponible sans résumé détaillé.',
            };
        };

        $detailRows = function ($analysis) use ($normalizeKeywords): array {
            $response = is_array($analysis->ai_response) ? $analysis->ai_response : [];
            $rows = [];

            if ($analysis->analysis_type === 'sentiment') {
                $rows['Sentiment'] = ucfirst((string) ($response['sentiment'] ?? 'neutre'));
                if (isset($response['confidence'])) {
                    $rows['Confiance du modèle'] = number_format((float) $response['confidence'], 1) . '%';
                }
            }

            if ($analysis->analysis_type === 'topic_extraction') {
                $keywords = $normalizeKeywords($response['keywords'] ?? []);
                if ($keywords !== []) {
                    $rows['Nombre de mots-clés'] = (string) count($keywords);
                }

                $suggestedTags = $normalizeKeywords($response['suggested_tags'] ?? []);
                if ($suggestedTags !== []) {
                    $rows['Tags suggérés'] = implode(', ', $suggestedTags);
                }
            }

            if ($analysis->analysis_type === 'summarization') {
                $summaryText = trim((string) ($response['summary'] ?? ''));
                if ($summaryText !== '') {
                    $rows['Longueur du résumé'] = mb_strlen($summaryText) . ' caractères';
                }
            }

            return $rows;
        };

        $detailBadges = function ($analysis) use ($normalizeKeywords): array {
            $response = is_array($analysis->ai_response) ? $analysis->ai_response : [];

            return match ($analysis->analysis_type) {
                'topic_extraction' => $normalizeKeywords($response['keywords'] ?? []),
                default => [],
            };
        };

        $latestSummary = $latestByType->firstWhere('analysis_type', 'summarization');
        $latestTopics = $latestByType->firstWhere('analysis_type', 'topic_extraction');
        $latestSentiment = $latestByType->firstWhere('analysis_type', 'sentiment');

        $summaryText = $latestSummary ? $displaySummary($latestSummary) : ($publication->ai_summary ?: 'Aucun résumé principal n’a encore été enregistré pour cette publication.');
        $topKeywords = $latestTopics ? $detailBadges($latestTopics) : $normalizeKeywords($publication->ai_keywords);
        $topicRows = $latestTopics ? $detailRows($latestTopics) : [];
        $sentimentRows = $latestSentiment ? $detailRows($latestSentiment) : [];
        $latestTimestamp = $analysisCollection->sortByDesc(fn ($analysis) => $analysis->created_at?->timestamp ?? 0)->first()?->created_at;
        $averageConfidence = $latestByType->isNotEmpty()
            ? round($latestByType->avg(function ($analysis) {
                $confidence = (float) $analysis->confidence_score;
                return $confidence > 1 ? $confidence : $confidence * 100;
            }), 1)
            : null;
        $sentimentValue = $latestSentiment && is_array($latestSentiment->ai_response)
            ? ucfirst((string) ($latestSentiment->ai_response['sentiment'] ?? 'neutre'))
            : null;
        $sentimentToneClasses = match (mb_strtolower((string) $sentimentValue)) {
            'positif' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-100',
            'négatif', 'negatif' => 'bg-rose-100 text-rose-700 dark:bg-rose-900/60 dark:text-rose-100',
            default => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-100',
        };
    @endphp

    <div class="space-y-6">
        <section class="overflow-hidden rounded-[30px] border border-slate-200 bg-gradient-to-br from-slate-950 via-slate-900 to-slate-800 p-6 text-white shadow-xl dark:border-slate-700">
            <div class="grid gap-6 xl:grid-cols-[1.45fr_0.95fr]">
                <div class="space-y-5">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.32em] text-cyan-300/90">Analyses IA</p>
                        <h3 class="mt-3 text-2xl font-semibold leading-tight text-white">{{ $publication->title }}</h3>
                        <div class="mt-4 flex flex-wrap items-center gap-3 text-sm text-slate-300">
                            <span>{{ $authorName }}</span>
                            <span>•</span>
                            <span>{{ $publication->created_at?->format('d/m/Y H:i') }}</span>
                            @if($publication->category?->name)
                                <span>•</span>
                                <span>{{ $publication->category->name }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <span class="inline-flex items-center rounded-full bg-white/10 px-3 py-1 text-xs font-medium text-slate-100 ring-1 ring-white/10">{{ $analysisCollection->count() }} analyse(s) chargée(s)</span>
                        <span class="inline-flex items-center rounded-full bg-white/10 px-3 py-1 text-xs font-medium text-slate-100 ring-1 ring-white/10">{{ $latestByType->count() }} type(s) consolidé(s)</span>
                        @if($averageConfidence !== null)
                            <span class="inline-flex items-center rounded-full bg-white/10 px-3 py-1 text-xs font-medium text-slate-100 ring-1 ring-white/10">Confiance moyenne : {{ number_format($averageConfidence, 1) }}%</span>
                        @endif
                        @if($latestTimestamp)
                            <span class="inline-flex items-center rounded-full bg-white/10 px-3 py-1 text-xs font-medium text-slate-100 ring-1 ring-white/10">Mise à jour {{ $latestTimestamp->diffForHumans() }}</span>
                        @endif
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-1">
                    <div class="rounded-2xl border border-white/10 bg-white/10 p-4 backdrop-blur">
                        <p class="text-xs uppercase tracking-[0.22em] text-slate-300">Résumé principal</p>
                        <p class="mt-2 line-clamp-4 text-sm leading-7 text-slate-100">{{ \Illuminate\Support\Str::limit($summaryText, 180) }}</p>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/10 p-4 backdrop-blur">
                        <div class="flex items-center justify-between gap-3">
                            <p class="text-xs uppercase tracking-[0.22em] text-slate-300">Sentiment</p>
                            @if($sentimentValue)
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $sentimentToneClasses }}">{{ $sentimentValue }}</span>
                            @endif
                        </div>
                        @if($topKeywords !== [])
                            <div class="mt-3 flex flex-wrap gap-2">
                                @foreach(array_slice($topKeywords, 0, 4) as $keyword)
                                    <span class="inline-flex items-center rounded-full bg-white/10 px-2.5 py-1 text-[11px] font-medium text-slate-100">{{ $keyword }}</span>
                                @endforeach
                            </div>
                        @else
                            <p class="mt-2 text-sm text-slate-200">Aucun mot-clé principal n’a encore été enregistré.</p>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        <section class="grid gap-4 xl:grid-cols-3">
            <article class="rounded-[26px] border border-blue-200 bg-white p-6 shadow-sm dark:border-blue-900/40 dark:bg-slate-900">
                <div class="flex items-center gap-3">
                    <span class="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-blue-100 text-blue-700 dark:bg-blue-900/50 dark:text-blue-100">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </span>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.22em] text-blue-500 dark:text-blue-300">Vue d’ensemble</p>
                        <h4 class="text-lg font-semibold text-slate-900 dark:text-slate-100">Résumé IA</h4>
                    </div>
                </div>
                <p class="mt-5 text-sm leading-8 text-slate-700 dark:text-slate-300">{{ $summaryText }}</p>
            </article>

            <article class="rounded-[26px] border border-emerald-200 bg-white p-6 shadow-sm dark:border-emerald-900/40 dark:bg-slate-900">
                <div class="flex items-center gap-3">
                    <span class="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-100">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                        </svg>
                    </span>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.22em] text-emerald-500 dark:text-emerald-300">Extraction</p>
                        <h4 class="text-lg font-semibold text-slate-900 dark:text-slate-100">Mots-clés dominants</h4>
                    </div>
                </div>

                @if($topKeywords !== [])
                    <div class="mt-5 flex flex-wrap gap-2">
                        @foreach($topKeywords as $keyword)
                            <span class="inline-flex items-center rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800 dark:bg-emerald-900/70 dark:text-emerald-100">{{ $keyword }}</span>
                        @endforeach
                    </div>
                @else
                    <p class="mt-5 text-sm leading-7 text-slate-600 dark:text-slate-400">Aucun mot-clé principal n’a encore été enregistré.</p>
                @endif

                @if(! empty($topicRows['Tags suggérés']))
                    <div class="mt-5 rounded-2xl bg-emerald-50 px-4 py-3 text-sm text-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-100">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-emerald-500 dark:text-emerald-300">Tags suggérés</p>
                        <p class="mt-2 leading-7">{{ $topicRows['Tags suggérés'] }}</p>
                    </div>
                @endif
            </article>

            <article class="rounded-[26px] border border-amber-200 bg-white p-6 shadow-sm dark:border-amber-900/40 dark:bg-slate-900">
                <div class="flex items-center gap-3">
                    <span class="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-amber-100 text-amber-700 dark:bg-amber-900/50 dark:text-amber-100">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.022 3.148a1 1 0 00.95.69h3.31c.969 0 1.371 1.24.588 1.81l-2.678 1.946a1 1 0 00-.364 1.118l1.023 3.147c.3.922-.755 1.688-1.539 1.118l-2.678-1.945a1 1 0 00-1.175 0l-2.678 1.945c-.783.57-1.838-.196-1.539-1.118l1.023-3.147a1 1 0 00-.364-1.118L2.23 8.575c-.783-.57-.38-1.81.588-1.81h3.31a1 1 0 00.95-.69l1.022-3.148z" />
                        </svg>
                    </span>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.22em] text-amber-500 dark:text-amber-300">Signal</p>
                        <h4 class="text-lg font-semibold text-slate-900 dark:text-slate-100">Sentiment détecté</h4>
                    </div>
                </div>

                <div class="mt-5 space-y-3">
                    <div class="flex items-center justify-between gap-3 rounded-2xl bg-slate-50 px-4 py-3 dark:bg-slate-950/70">
                        <span class="text-sm font-medium text-slate-600 dark:text-slate-300">Tonalité globale</span>
                        <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $sentimentToneClasses }}">{{ $sentimentValue ?: 'Neutre' }}</span>
                    </div>
                    @foreach($sentimentRows as $label => $value)
                        <div class="rounded-2xl bg-slate-50 px-4 py-3 dark:bg-slate-950/70">
                            <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-slate-400">{{ $label }}</p>
                            <p class="mt-2 text-sm text-slate-700 dark:text-slate-300">{{ $value }}</p>
                        </div>
                    @endforeach
                </div>
            </article>
        </section>

        <section class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">Historique consolidé</p>
                    <h4 class="mt-1 text-lg font-semibold text-slate-900 dark:text-slate-100">Dernière analyse par type</h4>
                </div>
                @if($olderAnalyses->isNotEmpty())
                    <span class="inline-flex items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300">{{ $olderAnalyses->count() }} analyse(s) plus ancienne(s)</span>
                @endif
            </div>

            @forelse($latestByType as $analysis)
                @php
                    $meta = $analysisMeta[$analysis->analysis_type] ?? [
                        'label' => $analysis->analysis_type,
                        'accent' => 'slate',
                        'badge_classes' => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-100',
                        'panel_classes' => 'border-slate-200 dark:border-slate-800',
                    ];
                    $confidence = (float) $analysis->confidence_score;
                    $confidence = $confidence > 1 ? $confidence : $confidence * 100;
                    $rows = $detailRows($analysis);
                    $badges = $detailBadges($analysis);
                @endphp

                <article class="rounded-[26px] border {{ $meta['panel_classes'] }} bg-white p-5 shadow-sm transition hover:shadow-md dark:bg-slate-900">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="flex items-start gap-4">
                            <span class="mt-1 inline-flex h-11 w-11 items-center justify-center rounded-2xl {{ $meta['badge_classes'] }}">
                                <span class="h-2.5 w-2.5 rounded-full bg-current"></span>
                            </span>
                            <div class="space-y-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $meta['badge_classes'] }}">{{ $meta['label'] }}</span>
                                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Confiance : {{ number_format($confidence, 1) }}%</span>
                                </div>
                                <p class="text-sm leading-7 text-slate-700 dark:text-slate-300">{{ $displaySummary($analysis) }}</p>
                            </div>
                        </div>
                        <div class="text-right text-xs text-slate-500 dark:text-slate-400">
                            <p>{{ $analysis->created_at?->diffForHumans() }}</p>
                            <p class="mt-1">{{ $analysis->created_at?->format('d/m/Y à H:i') }}</p>
                        </div>
                    </div>

                    @if($badges !== [])
                        <div class="mt-4 flex flex-wrap gap-2 pl-[3.75rem]">
                            @foreach($badges as $badge)
                                <span class="inline-flex items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700 dark:bg-slate-800 dark:text-slate-200">{{ $badge }}</span>
                            @endforeach
                        </div>
                    @endif

                    @if($rows !== [])
                        <dl class="mt-4 grid gap-3 pl-[3.75rem] sm:grid-cols-2 xl:grid-cols-3">
                            @foreach($rows as $label => $value)
                                <div class="rounded-2xl bg-slate-50 px-4 py-3 dark:bg-slate-950/70">
                                    <dt class="text-[11px] font-semibold uppercase tracking-[0.2em] text-slate-400">{{ $label }}</dt>
                                    <dd class="mt-2 text-sm text-slate-700 dark:text-slate-300">{{ $value }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    @endif

                    @if($analysis->ai_response)
                        <details class="mt-4 rounded-2xl border border-dashed border-slate-200 bg-slate-50 px-4 py-3 text-xs text-slate-600 dark:border-slate-800 dark:bg-slate-950/70 dark:text-slate-300">
                            <summary class="cursor-pointer font-medium text-primary-600 dark:text-primary-400">Voir le JSON brut</summary>
                            <pre class="mt-3 overflow-x-auto whitespace-pre-wrap">{{ json_encode($analysis->ai_response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                        </details>
                    @endif
                </article>
            @empty
                @include('filament.pages.no-analysis', [
                    'title' => 'Aucune analyse disponible',
                    'description' => 'Cette publication n’a pas encore d’historique d’analyse IA.',
                ])
            @endforelse

            @if($olderAnalyses->isNotEmpty())
                <details class="rounded-[24px] border border-dashed border-slate-300 bg-white px-5 py-4 shadow-sm dark:border-slate-700 dark:bg-slate-900">
                    <summary class="cursor-pointer text-sm font-semibold text-slate-700 dark:text-slate-200">Voir les analyses plus anciennes</summary>
                    <div class="mt-4 space-y-3">
                        @foreach($olderAnalyses as $analysis)
                            <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-slate-50 px-4 py-3 text-sm dark:bg-slate-950/60">
                                <div>
                                    <p class="font-medium text-slate-800 dark:text-slate-100">{{ $analysisMeta[$analysis->analysis_type]['label'] ?? $analysis->analysis_type }}</p>
                                    <p class="mt-1 text-slate-500 dark:text-slate-400">{{ \Illuminate\Support\Str::limit($displaySummary($analysis), 160) }}</p>
                                </div>
                                <span class="text-xs text-slate-500 dark:text-slate-400">{{ $analysis->created_at?->format('d/m/Y H:i') }}</span>
                            </div>
                        @endforeach
                    </div>
                </details>
            @endif
        </section>
    </div>
@endif

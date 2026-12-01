<?php

namespace App\Services\AI;

use App\Contracts\AI\AssistantKnowledgeServiceContract;
use App\Contracts\AI\ChatGenerationServiceContract;
use App\Contracts\Events\EventQueryServiceContract;
use App\Contracts\Publications\PublicationQueryServiceContract;
use App\Contracts\Users\UserDirectoryServiceContract;
use App\Models\Event;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Support\Str;
use Throwable;

class AssistantKnowledgeService implements AssistantKnowledgeServiceContract
{
    private const ACTIONS = [
        'publications',
        'events',
        'experts',
        'none',
    ];

    public function __construct(
        private readonly ChatGenerationServiceContract $generator,
        private readonly PublicationQueryServiceContract $publications,
        private readonly EventQueryServiceContract $events,
        private readonly UserDirectoryServiceContract $experts,
    ) {
    }

    public function buildContext(
        string $message,
        array $history = [],
        array $assistantContext = [],
    ): string {
        $route = $this->resolveRoute(
            $message,
            $history,
            $assistantContext,
        );

        return match ($route['action']) {
            'publication', 'publications' => $this->publicationContext(
                $route['query'],
                $route['resource_id'],
            ),
            'event', 'events' => $this->eventContext(
                $route['query'],
                $route['resource_id'],
            ),
            'expert', 'experts' => $this->expertContext(
                $route['query'],
                $route['resource_id'],
            ),
            default => '',
        };
    }

    public function shouldUseWebSearch(
        string $message,
        array $history = [],
        array $assistantContext = [],
        bool $requested = false,
    ): bool {
        if ($requested) {
            return true;
        }

        if (!$this->generator->supportsWebSearch()) {
            return false;
        }

        if ($this->targetsInternalData($assistantContext)) {
            return false;
        }

        $query = mb_strtolower($this->currentMessageText($message));

        if ($query === '') {
            return false;
        }

        if ($this->requiresFreshExternalVerification($query)) {
            return true;
        }

        return false;
    }

    public function buildDirectReply(
        string $message,
        array $history = [],
        array $assistantContext = [],
    ): ?string {
        $platformReply = $this->platformOwnershipDirectReply($message, $history);
        if ($platformReply !== null) {
            return $platformReply;
        }

        $route = $this->resolveRoute(
            $message,
            $history,
            $assistantContext,
        );

        if (($route['resource_id'] ?? null) === null) {
            return null;
        }

        return match ($route['action']) {
            'publication', 'publications' => $this->publicationDirectReply($route['resource_id']),
            'event', 'events' => $this->eventDirectReply($route['resource_id']),
            'expert', 'experts' => $this->expertDirectReply($route['resource_id']),
            default => null,
        };
    }

    private function platformOwnershipDirectReply(string $message, array $history): ?string
    {
        $query = mb_strtolower($this->currentMessageText($message));

        if ($query === '') {
            return null;
        }

        $asksAboutPlatform = $this->containsAny($query, [
            'plateforme',
            'platforme',
            'site',
            'site web',
            'site internet',
            'application',
            'app',
        ]);

        $asksAboutOwnershipOrCreation = $this->containsAny($query, [
            'propriétaire',
            'proprietaire',
            'owner',
            'possède',
            'possede',
            'appartient',
            'concepteur',
            'créateur',
            'createur',
            'créé',
            'cree',
            'créée',
            'developpeur',
            'développeur',
            'développé',
            'developpé',
            'développée',
            'fondateur',
            'réalisé',
            'realise',
            'réalisée',
        ]);

        if (!$asksAboutPlatform || !$asksAboutOwnershipOrCreation) {
            return null;
        }

        return implode(PHP_EOL, [
            'Selon nos informations internes, le concepteur, développeur et propriétaire de la plateforme est Brondon Jores.',
            'Site officiel : https://brondonjores.me',
            'Contact : contact@brondonjores.me',
        ]);
    }

    private function resolveRoute(
        string $message,
        array $history,
        array $assistantContext,
    ): array {
        $query = $this->currentMessageText($message);
        $kind = is_string($assistantContext['kind'] ?? null)
            ? trim($assistantContext['kind'])
            : '';
        $resourceId = isset($assistantContext['resourceId'])
            ? (int) $assistantContext['resourceId']
            : null;

        if ($kind !== '') {
            return [
                'action' => $resourceId
                    ? $kind
                    : match ($kind) {
                        'publication' => 'publications',
                        'event' => 'events',
                        'expert' => 'experts',
                        default => $kind,
                    },
                'query' => $query,
                'resource_id' => $resourceId ?: null,
            ];
        }

        if ($query === '' || !$this->shouldRouteInternally($query)) {
            return [
                'action' => 'none',
                'query' => $query,
                'resource_id' => null,
            ];
        }

        return [
            'action' => $this->actionFromModel($query, $history)
                ?? $this->actionFromHeuristics($query),
            'query' => $query,
            'resource_id' => null,
        ];
    }

    private function shouldRouteInternally(string $query): bool
    {
        $normalized = mb_strtolower(trim($query));

        if ($normalized === '') {
            return false;
        }

        return $this->containsAny($normalized, [
            'publication',
            'publications',
            'rapport',
            'rapports',
            'note',
            'notes',
            'analyse',
            'analyses',
            'article',
            'articles',
            'étude',
            'études',
            'etude',
            'etudes',
            'contenu',
            'contenus',
            'événement',
            'événements',
            'evenement',
            'evenements',
            'agenda',
            'webinaire',
            'webinar',
            'atelier',
            'sommet',
            'débat',
            'debat',
            'expert',
            'experts',
            'chercheur',
            'chercheurs',
            'analyste',
            'analystes',
            'profil',
            'profils',
            'annuaire',
            'institut',
            'think tank',
            'plateforme',
            'platforme',
            'site',
            'cet expert',
            'cette experte',
            'nos experts',
            'vos experts',
            'nos événements',
            'nos evenements',
            'nos publications',
        ]);
    }

    private function targetsInternalData(array $assistantContext): bool
    {
        $kind = is_string($assistantContext['kind'] ?? null)
            ? trim($assistantContext['kind'])
            : '';

        return in_array($kind, [
            'publication',
            'publications',
            'event',
            'events',
            'expert',
            'experts',
        ], true);
    }

    private function requiresFreshExternalVerification(string $query): bool
    {
        $hasTemporalMarker = $this->containsAny($query, [
            'aujourd\'hui',
            'aujourdhui',
            'en ce moment',
            'en 2025',
            'en 2026',
            'cette année',
            'cette annee',
            'maintenant',
            'latest',
            'current',
            'today',
            'most recent',
            'récent',
            'récente',
            'récentes',
            'récentes',
            'dernier',
            'dernière',
            'derniere',
            'nouveau',
            'nouvelle',
        ]);

        $asksExactHolder = $this->containsAny($query, [
            'président',
            'president',
            'premier ministre',
            'prime minister',
            'roi',
            'king',
            'reine',
            'queen',
            'chef d\'état',
            'chef d\'etat',
            'head of state',
            'ceo',
            'pdg',
            'directeur général',
            'directeur general',
            'ministre',
            'governor',
            'gouverneur',
            'maire',
            'mayor',
            'capitale',
            'capital',
        ]);

        $asksIdentityOrValue = $this->containsAny($query, [
            'qui est',
            'c’est qui',
            'cest qui',
            'c\'est quoi',
            'cest quoi',
            'c\'est qui',
            'who is',
            'quel est',
            'quelle est',
            'what is',
            'combien',
            'how much',
            'how many',
        ]);

        $mentionsExternalEntity = $this->containsAny($query, [
            'cameroun',
            'cameroon',
            'france',
            'maroc',
            'morocco',
            'senegal',
            'rwanda',
            'openai',
            'google',
            'microsoft',
            'tesla',
            'apple',
            'amazon',
            'meta',
        ]);

        return $asksExactHolder
            || ($asksIdentityOrValue && $mentionsExternalEntity)
            || ($hasTemporalMarker && $mentionsExternalEntity);
    }

    private function actionFromModel(string $query, array $history): ?string
    {
        if (!$this->generator->isEnabled()) {
            return null;
        }

        try {
            $response = $this->generator->generateChatResponse(
                [[
                    'role' => 'user',
                    'content' => $this->conversationSnippet($query, $history),
                ]],
                'Classify the request into one internal public data action. Return only compact JSON with an action key and one of publications, events, experts, none.',
                80,
            );
        } catch (Throwable) {
            return null;
        }

        $action = $this->decodeAction((string) ($response['text'] ?? ''));

        return in_array($action, self::ACTIONS, true)
            ? $action
            : null;
    }

    private function actionFromHeuristics(string $query): string
    {
        $normalized = mb_strtolower($query);

        if ($this->containsAny($normalized, [
            'event', 'events', 'événement', 'événements',
            'evenement', 'evenements', 'agenda',
            'conférence', 'conference', 'webinaire',
            'webinar', 'atelier', 'sommet',
            'débat', 'debat', 'rendez-vous',
            'rendez vous', 'participer', 'assister',
        ])) {
            return 'events';
        }

        if ($this->containsAny($normalized, [
            'expert', 'experts', 'chercheur',
            'chercheurs', 'analyste', 'analystes',
            'auteur', 'autrice', 'profil', 'profils',
            'spécialiste', 'spécialistes',
            'specialiste', 'specialistes',
            'annuaire', 'connecter', 'connexion',
            'joindre', 'contacter', 'collaborer',
        ])) {
            return 'experts';
        }

        return $this->containsAny($normalized, [
            'publication', 'publications', 'rapport',
            'rapports', 'note', 'notes', 'analyse',
            'analyses', 'article', 'articles',
            'étude', 'études', 'etude', 'etudes',
            'dossier', 'dossiers', 'travail',
            'travaux', 'contenu', 'contenus',
            'corpus', 'catalogue', 'lecture',
            'lectures',
        ]) ? 'publications' : 'none';
    }

    private function publicationContext(
        string $query,
        ?int $publicationId,
    ): string {
        if ($publicationId) {
            $publication = Publication::query()
                ->with(['author', 'category', 'tags'])
                ->published()
                ->find($publicationId);

            return $publication instanceof Publication
                ? 'Publications publiques autorisées :' . PHP_EOL
                    . $this->publicationLine($publication, true)
                : '';
        }

        if ($this->isPublicationOrientationRequest($query)) {
            return $this->publicationOverviewContext();
        }

        $results = trim($query) !== ''
            ? $this->publications->searchPublished($query, 4)
            : $this->publications->paginatePublished([], 4);

        if ($results->total() === 0) {
            return $this->publicationOverviewContext();
        }

        return $this->listBlock(
            trim($query) !== ''
                ? 'Publications publiques pertinentes pour ' . $query . ' :'
                : 'Publications publiques récentes :',
            array_map(
                fn (mixed $publication): ?string => $publication instanceof Publication
                    ? $this->publicationLine($publication)
                    : null,
                $results->items(),
            ),
        );
    }

    private function publicationOverviewContext(): string
    {
        $recentPublications = $this->publications->paginatePublished([], 4);
        $categories = $this->publications->categories()
            ->filter(fn ($category) => (int) ($category->publications_count ?? 0) > 0)
            ->sortByDesc('publications_count')
            ->take(4)
            ->values();

        $categoryNames = $categories
            ->map(fn ($category) => $category->name)
            ->filter(fn ($name) => is_string($name) && trim($name) !== '')
            ->implode(' ; ');

        $parts = [
            'Orientation dans nos publications :',
            'Utilise uniquement les titres, catégories, dates et résumés ci-dessous pour guider l’utilisateur. Ne propose aucun lien, placeholder ou procédure inventée.',
            $this->listBlock(
                'Publications récentes à proposer en priorité :',
                array_map(
                    fn (mixed $publication): ?string => $publication instanceof Publication
                        ? $this->publicationLine($publication)
                        : null,
                    $recentPublications->items(),
                ),
            ),
            $categoryNames !== ''
                ? 'Catégories publiques disponibles : ' . $categoryNames . '.'
                : null,
            'Réponse attendue : commence par une phrase d’orientation claire, puis cite 2 à 4 publications ou catégories réelles de la plateforme pour aider l’utilisateur à commencer.',
        ];

        return implode(PHP_EOL, array_values(array_filter($parts)));
    }

    private function publicationDirectReply(int $publicationId): ?string
    {
        $publication = Publication::query()
            ->with(['author', 'category', 'tags'])
            ->published()
            ->find($publicationId);

        if (!$publication instanceof Publication) {
            return null;
        }

        $publishDate = optional($publication->publish_date)->format('d/m/Y');
        $author = trim(
            ($publication->author?->first_name ?? '') . ' '
            . ($publication->author?->last_name ?? ''),
        );
        $summary = trim((string) ($publication->ai_summary ?: $publication->abstract));
        $parts = [
            'Voici cette publication issue de nos données internes.',
            'Titre : ' . $publication->title . '.',
            $publication->category?->name
                ? 'Catégorie : ' . $publication->category->name . '.'
                : null,
            $publishDate
                ? 'Date : ' . $publishDate . '.'
                : null,
            'Auteur : ' . ($author !== ''
                ? $author
                : ($publication->author?->username ?? 'Auteur non précisé')) . '.',
            $summary !== '' ? 'Résumé : ' . Str::limit($summary, 320) : null,
        ];

        return implode(PHP_EOL, array_values(array_filter($parts)));
    }

    private function eventOverviewContext(): string
    {
        $upcomingEvents = $this->events->upcoming(4, null);
        $eventTypes = collect($upcomingEvents->items())
            ->filter(fn ($event) => $event instanceof Event)
            ->map(fn (Event $event): ?string => $this->eventTypeLabel($event->event_type))
            ->filter(fn (?string $label): bool => $label !== null && trim($label) !== '')
            ->unique()
            ->values()
            ->implode(' ; ');

        $parts = [
            'Orientation dans nos événements :',
            'Utilise uniquement les titres, dates, formats, lieux et résumés ci-dessous pour guider l’utilisateur. Ne propose aucun lien, placeholder ou procédure inventée.',
            $this->listBlock(
                'Rendez-vous publics à proposer en priorité :',
                array_map(
                    fn (mixed $event): ?string => $event instanceof Event
                        ? $this->eventLine($event)
                        : null,
                    $upcomingEvents->items(),
                ),
            ),
            $eventTypes !== ''
                ? 'Formats visibles dans l’agenda public : ' . $eventTypes . '.'
                : null,
            'Réponse attendue : commence par une phrase d’orientation claire, puis cite 2 à 4 rendez-vous ou formats réels de la plateforme. Si aucun accès direct n’est visible, oriente simplement vers l’agenda public et les fiches événements visibles.',
        ];

        return implode(PHP_EOL, array_values(array_filter($parts)));
    }

    private function eventContext(
        string $query,
        ?int $eventId,
    ): string {
        if ($eventId) {
            $event = Event::query()->find($eventId);

            return $event instanceof Event
                ? 'Événements publics autorisés :' . PHP_EOL
                    . $this->eventLine(
                        $this->events->findForDisplay($event, null),
                        true,
                    )
                : '';
        }

        if ($this->isEventOrientationRequest($query)) {
            return $this->eventOverviewContext();
        }

        $results = trim($query) !== ''
            ? $this->events->searchPublic($query, 4)
            : $this->events->upcoming(4, null);

        if ($results->total() === 0) {
            return $this->eventOverviewContext();
        }

        return $this->listBlock(
            trim($query) !== ''
                ? 'Événements publics pertinents pour ' . $query . ' :'
                : 'Événements publics à venir :',
            array_map(
                fn (mixed $event): ?string => $event instanceof Event
                    ? $this->eventLine($event)
                    : null,
                $results->items(),
            ),
        );
    }

    private function eventDirectReply(int $eventId): ?string
    {
        $event = Event::query()->find($eventId);

        if (!$event instanceof Event) {
            return null;
        }

        $event = $this->events->findForDisplay($event, null);
        $startDate = optional($event->start_datetime)
            ->timezone(config('app.timezone'))
            ->format('d/m/Y H:i');
        $organizer = trim(
            ($event->organizer?->first_name ?? '') . ' '
            . ($event->organizer?->last_name ?? ''),
        );
        $summary = trim((string) $event->description);
        $parts = [
            'Voici cet événement issu de nos données internes.',
            'Titre : ' . $event->title . '.',
            $startDate
                ? 'Date : ' . $startDate . '.'
                : 'Date : à confirmer.',
            $this->eventTypeLabel($event->event_type)
                ? 'Format : ' . $this->eventTypeLabel($event->event_type) . '.'
                : null,
            $event->location ? 'Lieu : ' . $event->location . '.' : null,
            'Organisateur : ' . ($organizer !== ''
                ? $organizer
                : ($event->organizer?->username ?? 'Organisation non précisée')) . '.',
            $summary !== '' ? 'Résumé : ' . Str::limit($summary, 320) : null,
        ];

        return implode(PHP_EOL, array_values(array_filter($parts)));
    }

    private function expertContext(
        string $query,
        ?int $expertId,
    ): string {
        if ($expertId) {
            $expert = User::query()
                ->with('role')
                ->find($expertId);

            return $expert instanceof User && $this->experts->isPublicExpert($expert)
                ? 'Experts publics autorisés :' . PHP_EOL
                    . $this->expertLine(
                        $this->experts->loadPublicExpert($expert),
                        true,
                    )
                : '';
        }

        if ($this->isExpertOrientationRequest($query)) {
            return $this->expertOverviewContext();
        }

        $results = $this->experts->paginatePublicExperts(
            trim($query) !== '' ? ['search' => $query] : [],
            4,
        );

        if ($results->total() === 0) {
            return $this->expertOverviewContext();
        }

        return $this->listBlock(
            trim($query) !== ''
                ? 'Experts publics pertinents pour ' . $query . ' :'
                : 'Experts publics disponibles :',
            array_map(
                fn (mixed $expert): ?string => $expert instanceof User
                    ? $this->expertLine($expert)
                    : null,
                $results->items(),
            ),
        );
    }

    private function expertOverviewContext(): string
    {
        $publicExperts = $this->experts->paginatePublicExperts([], 4);
        $specializations = collect($publicExperts->items())
            ->filter(fn ($expert) => $expert instanceof User)
            ->map(fn (User $expert): string => trim((string) $expert->specialization))
            ->filter(fn (string $specialization): bool => $specialization !== '')
            ->unique()
            ->values()
            ->implode(' ; ');

        $parts = [
            'Orientation dans nos experts :',
            'Utilise uniquement les noms, expertises, présentations, publications récentes et événements liés ci-dessous pour guider l’utilisateur. Ne propose aucun lien, placeholder ou procédure inventée.',
            $this->listBlock(
                'Experts publics à proposer en priorité :',
                array_map(
                    fn (mixed $expert): ?string => $expert instanceof User
                        ? $this->expertLine($expert)
                        : null,
                    $publicExperts->items(),
                ),
            ),
            $specializations !== ''
                ? 'Expertises visibles dans l’annuaire public : ' . $specializations . '.'
                : null,
            'Réponse attendue : commence par une phrase d’orientation claire, puis cite 2 à 4 experts ou expertises réels de la plateforme. Si l’utilisateur cherche à se connecter à nos experts, oriente-le vers l’annuaire public, les fiches experts et les événements visibles, sans inventer de contact direct.',
        ];

        return implode(PHP_EOL, array_values(array_filter($parts)));
    }

    private function expertDirectReply(int $expertId): ?string
    {
        $expert = User::query()
            ->with('role')
            ->find($expertId);

        if (!$expert instanceof User || !$this->experts->isPublicExpert($expert)) {
            return null;
        }

        $expert = $this->experts->loadPublicExpert($expert);
        $expert = $this->loadExpertPublicRelations($expert, true);
        $name = trim(
            ($expert->first_name ?? '') . ' '
            . ($expert->last_name ?? ''),
        ) ?: ($expert->username ?? 'Profil sans nom');
        $bio = trim((string) $expert->bio);
        $recentPublications = $this->joinTitles(
            $expert->publications,
            fn (Publication $publication): string => $publication->title,
            2,
        );
        $upcomingEvents = $this->joinTitles(
            $expert->organizedEvents,
            fn (Event $event): string => $event->title,
            2,
        );

        $parts = [
            'Voici cet expert issu de nos données internes.',
            'Nom : ' . $name . '.',
            $expert->specialization
                ? 'Expertise : ' . $expert->specialization . '.'
                : null,
            $bio !== '' ? 'Présentation : ' . Str::limit($bio, 320) : null,
            $recentPublications !== ''
                ? 'Publications récentes : ' . $recentPublications . '.'
                : null,
            $upcomingEvents !== ''
                ? 'Événements à venir : ' . $upcomingEvents . '.'
                : null,
        ];

        return implode(PHP_EOL, array_values(array_filter($parts)));
    }

    private function publicationLine(
        Publication $publication,
        bool $detailed = false,
    ): string {
        $author = trim(
            ($publication->author?->first_name ?? '') . ' '
            . ($publication->author?->last_name ?? ''),
        );
        $summary = trim((string) ($publication->ai_summary ?: $publication->abstract));

        return $this->bullet([
            $publication->title,
            optional($publication->publish_date)->format('d/m/Y'),
            $publication->category?->name
                ? 'Catégorie : ' . $publication->category->name
                : null,
            'Auteur : ' . ($author !== ''
                ? $author
                : ($publication->author?->username ?? 'Auteur non précisé')),
            $summary !== '' ? 'Résumé : ' . Str::limit($summary, $detailed ? 220 : 180) : null,
        ]);
    }

    private function eventLine(
        Event $event,
        bool $detailed = false,
    ): string {
        $organizer = trim(
            ($event->organizer?->first_name ?? '') . ' '
            . ($event->organizer?->last_name ?? ''),
        );
        $summary = trim((string) $event->description);

        return $this->bullet([
            $event->title,
            optional($event->start_datetime)
                ->timezone(config('app.timezone'))
                ->format('d/m/Y H:i') ?? 'Date à confirmer',
            $this->eventTypeLabel($event->event_type),
            $event->location,
            'Organisateur : ' . ($organizer !== ''
                ? $organizer
                : ($event->organizer?->username ?? 'Organisation non précisée')),
            $event->participants_count
                ? 'Inscriptions : ' . $event->participants_count
                : null,
            $summary !== '' ? 'Résumé : ' . Str::limit($summary, $detailed ? 220 : 180) : null,
        ]);
    }

    private function expertLine(
        User $expert,
        bool $detailed = false,
    ): string {
        $expert = $this->loadExpertPublicRelations($expert, $detailed);
        $name = trim(
            ($expert->first_name ?? '') . ' '
            . ($expert->last_name ?? ''),
        ) ?: ($expert->username ?? 'Profil sans nom');
        $bio = trim((string) $expert->bio);
        $recentPublications = $this->joinTitles(
            $expert->publications,
            fn (Publication $publication): string => $publication->title,
            $detailed ? 2 : 1,
        );
        $upcomingEvents = $this->joinTitles(
            $expert->organizedEvents,
            fn (Event $event): string => $event->title,
            $detailed ? 2 : 1,
        );

        return $this->bullet([
            $name,
            $expert->specialization
                ? 'Expertise : ' . $expert->specialization
                : null,
            $bio !== '' ? 'Présentation : ' . Str::limit($bio, $detailed ? 220 : 160) : null,
            $recentPublications !== ''
                ? 'Publications récentes : ' . $recentPublications
                : null,
            $upcomingEvents !== ''
                ? 'Événements à venir : ' . $upcomingEvents
                : null,
        ]);
    }

    private function loadExpertPublicRelations(User $expert, bool $detailed): User
    {
        $limit = $detailed ? 2 : 1;

        return $expert->loadMissing([
            'publications' => fn ($query) => $query
                ->published()
                ->orderByDesc('publish_date')
                ->limit($limit),
            'organizedEvents' => fn ($query) => $query
                ->where('start_datetime', '>=', now()->subDay())
                ->orderBy('start_datetime')
                ->limit($limit),
        ]);
    }

    private function joinTitles(iterable $items, callable $resolver, int $limit): string
    {
        $titles = [];

        foreach ($items as $item) {
            $title = trim((string) $resolver($item));
            if ($title === '') {
                continue;
            }

            $titles[] = $title;
            if (count($titles) >= $limit) {
                break;
            }
        }

        return implode(' ; ', $titles);
    }

    private function eventTypeLabel(?string $eventType): ?string
    {
        return match ($eventType) {
            'conference' => 'Conférence',
            'workshop' => 'Atelier',
            'debate' => 'Débat',
            'webinar' => 'Webinaire',
            default => null,
        };
    }

    private function listBlock(string $heading, array $items): string
    {
        $lines = array_values(array_filter(
            $items,
            fn (?string $line): bool => $line !== null && $line !== '',
        ));

        return $lines === []
            ? ''
            : $heading . PHP_EOL . implode(PHP_EOL, $lines);
    }

    private function bullet(array $parts): string
    {
        return '- ' . implode(
            ' | ',
            array_values(array_filter(
                $parts,
                fn (mixed $part): bool => $part !== null && $part !== '',
            )),
        );
    }

    private function searchText(string $message, array $history): string
    {
        $parts = [];

        foreach ($history as $item) {
            if (!is_array($item) || ($item['role'] ?? null) !== 'user') {
                continue;
            }

            $content = $this->normalizeHistoryContent($item['content'] ?? '');
            if ($content !== '') {
                $parts[] = $content;
            }
        }

        if (trim($message) !== '') {
            $parts[] = trim($message);
        }

        return trim(implode(' ', array_slice($parts, -4)));
    }

    private function currentMessageText(string $message): string
    {
        return trim($message);
    }

    private function normalizeHistoryContent(mixed $content): string
    {
        if (is_string($content)) {
            return trim($content);
        }

        if (!is_array($content)) {
            return '';
        }

        $parts = [];
        foreach ($content as $block) {
            if (is_array($block) && isset($block['text']) && is_string($block['text'])) {
                $text = trim($block['text']);
                if ($text !== '') {
                    $parts[] = $text;
                }
            }
        }

        return trim(implode(PHP_EOL, $parts));
    }

    private function conversationSnippet(string $query, array $history): string
    {
        $lines = ['Demande actuelle : ' . $query];

        foreach (array_slice(array_values(array_filter($history, 'is_array')), -4) as $message) {
            $content = $this->normalizeHistoryContent($message['content'] ?? '');
            if ($content === '') {
                continue;
            }

            $lines[] = strtoupper((string) ($message['role'] ?? 'user'))
                . ' : ' . $content;
        }

        return implode(PHP_EOL, $lines);
    }

    private function decodeAction(string $text): string
    {
        $decoded = json_decode(trim($text), true);

        return is_array($decoded) && is_string($decoded['action'] ?? null)
            ? trim($decoded['action'])
            : '';
    }

    private function containsAny(string $haystack, array $needles): bool
    {
        foreach ($needles as $needle) {
            if (str_contains($haystack, $needle)) {
                return true;
            }
        }

        return false;
    }

    private function isPublicationOrientationRequest(string $query): bool
    {
        $normalized = mb_strtolower($query);

        return $this->containsAny($normalized, [
            'oriente',
            'orienter',
            'orientation',
            'guide',
            'guider',
            'repère',
            'repere',
            'repères',
            'reperes',
            'par où commencer',
            'par ou commencer',
            'où commencer',
            'ou commencer',
            'institut',
            'corpus',
            'catalogue',
        ]);
    }

    private function isEventOrientationRequest(string $query): bool
    {
        $normalized = mb_strtolower($query);

        return $this->containsAny($normalized, [
            'oriente',
            'orienter',
            'orientation',
            'agenda',
            'rendez-vous',
            'rendez vous',
            'calendrier',
            'à venir',
            'a venir',
            'participer',
            'assister',
            'nos événements',
            'nos evenements',
            'événements de l’institut',
            'evenements de l\'institut',
        ]);
    }

    private function isExpertOrientationRequest(string $query): bool
    {
        $normalized = mb_strtolower($query);

        return $this->containsAny($normalized, [
            'oriente',
            'orienter',
            'orientation',
            'annuaire',
            'vos experts',
            'nos experts',
            'cet expert',
            'cette experte',
            'se connecter',
            'connecter',
            'connexion',
            'joindre',
            'contacter',
            'collaborer',
            'parcours',
        ]);
    }
}

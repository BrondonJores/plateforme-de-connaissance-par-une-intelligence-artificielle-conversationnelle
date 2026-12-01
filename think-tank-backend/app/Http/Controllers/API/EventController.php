<?php

namespace App\Http\Controllers\API;

use App\Contracts\Events\EventManagementServiceContract as EventManagementService;
use App\Contracts\Events\EventQueryServiceContract as EventQueryService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Event\StoreEventRequest;
use App\Http\Requests\Event\UpdateEventRequest;
use App\Http\Resources\EventCollection;
use App\Http\Resources\EventResource;
use App\Models\Event;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

class EventController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request, EventQueryService $events): JsonResponse
    {
        $items = $events->paginate(
            $request->only(['type', 'filter', 'search']),
            $request->integer('per_page', 10),
            $this->resolveViewerId($request),
        );

        return response()->json(new EventCollection($items));
    }

    public function store(StoreEventRequest $request, EventManagementService $management): JsonResponse
    {
        $event = $management->create($request->validated(), (int) $request->user()->id);

        return response()->json([
            'message' => 'Événement créé',
            'event' => new EventResource($event),
        ], 201);
    }

    public function show(Request $request, Event $event, EventQueryService $events): JsonResponse
    {
        return response()->json([
            'event' => new EventResource($events->findForDisplay($event, $this->resolveViewerId($request))),
        ]);
    }

    public function update(UpdateEventRequest $request, Event $event, EventManagementService $management): JsonResponse
    {
        $event = $management->update($event, $request->validated());

        return response()->json([
            'message' => 'Événement mis à jour',
            'event' => new EventResource($event),
        ]);
    }

    public function destroy(Event $event): JsonResponse
    {
        $this->authorize('delete', $event);
        $event->delete();

        return response()->json([
            'message' => 'Événement supprimé',
        ]);
    }

    public function register(Request $request, Event $event, EventManagementService $management): JsonResponse
    {
        $event->loadCount('participants');
        $this->authorize('register', $event);

        $event = $management->register($event, (int) $request->user()->id);

        return response()->json([
            'message' => 'Inscription réussie',
            'event' => new EventResource($event),
        ]);
    }

    public function unregister(Request $request, Event $event, EventManagementService $management): JsonResponse
    {
        $management->unregister($event, (int) $request->user()->id);

        return response()->json([
            'message' => 'Désinscription réussie',
        ]);
    }

    public function upcoming(Request $request, EventQueryService $events): JsonResponse
    {
        $items = $events->upcoming(
            $request->integer('per_page', 10),
            $this->resolveViewerId($request),
        );

        return response()->json(new EventCollection($items));
    }
    private function resolveViewerId(Request $request): ?int
    {
        $viewer = $request->user() ?? auth('sanctum')->user();

        if ($viewer !== null) {
            return (int) $viewer->getKey();
        }

        $token = $request->bearerToken();

        if (!is_string($token) || trim($token) === '') {
            return null;
        }

        $accessToken = PersonalAccessToken::findToken($token);
        $tokenable = $accessToken?->tokenable;

        return $tokenable ? (int) $tokenable->getKey() : null;
    }
}

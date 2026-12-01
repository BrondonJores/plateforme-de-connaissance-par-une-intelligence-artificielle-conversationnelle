<?php

namespace App\Http\Controllers\API;

use App\Exceptions\DuplicatePollVoteException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Poll\StorePollRequest;
use App\Http\Requests\Poll\VotePollRequest;
use App\Http\Resources\PollCollection;
use App\Http\Resources\PollOptionResource;
use App\Http\Resources\PollResource;
use App\Models\Poll;
use App\Contracts\Polls\PollManagementServiceContract as PollManagementService;
use App\Contracts\Polls\PollQueryServiceContract as PollQueryService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

class PollController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request, PollQueryService $polls): JsonResponse
    {
        $items = $polls->paginate(
            $this->resolveViewerId($request),
            $request->only(['filter']),
            $request->integer('per_page', 15),
        );

        return response()->json(new PollCollection($items));
    }

    public function store(StorePollRequest $request, PollManagementService $management): JsonResponse
    {
        $poll = $management->create($request->validated(), (int) $request->user()->id);

        return response()->json([
            'message' => 'Sondage créé',
            'poll' => new PollResource($poll),
        ], 201);
    }

    public function show(Request $request, Poll $poll, PollQueryService $polls): JsonResponse
    {
        return response()->json([
            'poll' => new PollResource($polls->findForDisplay($poll, $this->resolveViewerId($request))),
        ]);
    }

    public function vote(VotePollRequest $request, Poll $poll, PollManagementService $management): JsonResponse
    {
        try {
            $poll = $management->vote($poll, $request->integer('option_id'), (int) $request->user()->id);
        } catch (DuplicatePollVoteException $exception) {
            return response()->json([
                'message' => 'Vote déjà enregistré pour ce sondage',
            ], 409);
        }

        return response()->json([
            'message' => 'Vote enregistré',
            'poll' => new PollResource($poll),
        ]);
    }

    public function destroy(Poll $poll): JsonResponse
    {
        $this->authorize('delete', $poll);
        $poll->delete();

        return response()->json([
            'message' => 'Sondage supprimé',
        ]);
    }

    public function results(Poll $poll, PollQueryService $polls): JsonResponse
    {
        $poll = $polls->loadResults($poll);

        return response()->json([
            'poll' => new PollResource($poll),
            'total_votes' => $poll->votes_count,
            'options' => PollOptionResource::collection($poll->options),
        ]);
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

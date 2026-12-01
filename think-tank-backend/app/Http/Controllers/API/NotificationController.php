<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationCollection;
use App\Models\Notification;
use App\Contracts\Notifications\NotificationManagementServiceContract as NotificationManagementService;
use App\Contracts\Notifications\NotificationQueryServiceContract as NotificationQueryService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    use AuthorizesRequests;

    /**
     * Get user's notifications
     */
    public function index(Request $request, NotificationQueryService $notifications): JsonResponse
    {
        $result = $notifications->paginateForUser(
            (int) $request->user()->id,
            $request->get('filter'),
            $request->integer('per_page', 20),
        );

        return response()->json(
            new NotificationCollection($result['notifications'], $result['unread_count']),
        );
    }

    /**
     * Mark notification as read
     */
    public function markAsRead(Notification $notification, NotificationManagementService $management): JsonResponse
    {
        $this->authorize('update', $notification);
        $management->markAsRead($notification);

        return response()->json([
            'message' => 'Notification marquée comme lue',
        ]);
    }

    /**
     * Mark all as read
     */
    public function markAllAsRead(Request $request, NotificationManagementService $management): JsonResponse
    {
        $management->markAllAsRead((int) $request->user()->id);

        return response()->json([
            'message' => 'Toutes les notifications ont été marquées comme lues',
        ]);
    }

    /**
     * Delete notification
     */
    public function destroy(Notification $notification, NotificationManagementService $management): JsonResponse
    {
        $this->authorize('delete', $notification);
        $management->delete($notification);

        return response()->json([
            'message' => 'Notification supprimée',
        ]);
    }

    /**
     * Delete all notifications
     */
    public function destroyAll(Request $request, NotificationManagementService $management): JsonResponse
    {
        $management->deleteAll((int) $request->user()->id);

        return response()->json([
            'message' => 'Toutes les notifications ont été supprimées',
        ]);
    }
}
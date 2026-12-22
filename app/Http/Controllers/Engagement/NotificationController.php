<?php

namespace App\Http\Controllers\Engagement;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    private const PER_PAGE = 15;

    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $unreadOnly = $request->query('filter') === 'unread';

        $paginator = ($unreadOnly ? $user->unreadNotifications() : $user->notifications())
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $paginator->through(fn (DatabaseNotification $notification): array => $this->present($notification));

        return Inertia::render('dashboard/notifications/index', [
            'notifications' => $paginator,
            'filter' => $unreadOnly ? 'unread' : 'all',
        ]);
    }

    /**
     * Only the owner's own notifications can be found, so someone else's id is a 404.
     */
    public function read(Request $request, string $id): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $user->notifications()->whereKey($id)->firstOrFail()->markAsRead();

        return $request->expectsJson()
            ? response()->json(['read' => true])
            : back();
    }

    public function readAll(Request $request): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $user->unreadNotifications()->update(['read_at' => now()]);

        return $request->expectsJson()
            ? response()->json(['read' => true])
            : back();
    }

    /**
     * Expose only the known payload keys; `url` must be a same-site path.
     *
     * @return array<string, mixed>
     */
    private function present(DatabaseNotification $notification): array
    {
        $data = $notification->data;
        $url = $data['url'] ?? null;
        $params = $data['params'] ?? [];

        return [
            'id' => $notification->getKey(),
            'type' => $data['type'] ?? $notification->type,
            'title_key' => is_string($data['title_key'] ?? null) ? $data['title_key'] : null,
            'body_key' => is_string($data['body_key'] ?? null) ? $data['body_key'] : null,
            'params' => is_array($params) ? array_filter($params, 'is_scalar') : [],
            'url' => is_string($url) && str_starts_with($url, '/') && ! str_starts_with($url, '//') ? $url : null,
            'read_at' => $notification->read_at?->toIso8601String(),
            'created_at' => $notification->created_at?->toIso8601String(),
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppAnnouncement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AppAnnouncementApiController extends Controller
{
    /**
     * List app announcements with optional filters.
     */
    public function index(Request $request): JsonResponse
    {
        $query = AppAnnouncement::query();

        if ($request->has('is_active')) {
            $isActive = filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($isActive !== null) {
                $query->where('is_active', $isActive);
            }
        }

        if ($request->filled('type')) {
            $query->where('type', (string) $request->query('type'));
        }

        if ($request->filled('target_platform')) {
            $query->where('target_platform', (string) $request->query('target_platform'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where(function (Builder $q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('message', 'like', "%{$search}%")
                    ->orWhere('firestore_id', 'like', "%{$search}%");
            });
        }

        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);
        $paginator = $query->latest('id')->paginate($perPage);

        $items = collect($paginator->items())->map(fn (AppAnnouncement $announcement): array => $this->transformAnnouncement($announcement));

        return response()->json([
            'success' => true,
            'data' => $items,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    /**
     * Create a new app announcement.
     * Always saved as unpublished (is_active = false) pending review and publication by the administrator.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'message' => ['nullable', 'string'],
            'type' => ['nullable', 'string', 'in:info,warning,success,promo,ad'],
            'target_platform' => ['nullable', 'string', 'in:all,android,ios'],
            'image_url' => ['nullable', 'string', 'max:2048'],
            'action_type' => ['nullable', 'string', 'in:unified,platform_specific'],
            'action_text' => ['nullable', 'string', 'max:255'],
            'action_url' => ['nullable', 'string', 'max:2048'],
            'action_text_android' => ['nullable', 'string', 'max:255'],
            'action_url_android' => ['nullable', 'string', 'max:2048'],
            'action_text_ios' => ['nullable', 'string', 'max:255'],
            'action_url_ios' => ['nullable', 'string', 'max:2048'],
            'hide_for_pro' => ['nullable', 'boolean'],
            'firestore_id' => ['nullable', 'string', 'max:100'],
        ]);

        $type = $validated['type'] ?? AppAnnouncement::TYPE_INFO;
        $hideForPro = isset($validated['hide_for_pro'])
            ? (bool) $validated['hide_for_pro']
            : ($type === AppAnnouncement::TYPE_AD);

        $announcement = new AppAnnouncement;
        $announcement->title = trim($validated['title']);
        $announcement->message = isset($validated['message']) && filled($validated['message']) ? trim($validated['message']) : null;
        $announcement->type = $type;
        $announcement->target_platform = $validated['target_platform'] ?? AppAnnouncement::PLATFORM_ALL;
        $announcement->image_url = isset($validated['image_url']) && filled($validated['image_url']) ? trim($validated['image_url']) : null;
        $announcement->action_type = $validated['action_type'] ?? AppAnnouncement::ACTION_TYPE_UNIFIED;
        $announcement->action_text = isset($validated['action_text']) && filled($validated['action_text']) ? trim($validated['action_text']) : null;
        $announcement->action_url = isset($validated['action_url']) && filled($validated['action_url']) ? trim($validated['action_url']) : null;
        $announcement->action_text_android = isset($validated['action_text_android']) && filled($validated['action_text_android']) ? trim($validated['action_text_android']) : null;
        $announcement->action_url_android = isset($validated['action_url_android']) && filled($validated['action_url_android']) ? trim($validated['action_url_android']) : null;
        $announcement->action_text_ios = isset($validated['action_text_ios']) && filled($validated['action_text_ios']) ? trim($validated['action_text_ios']) : null;
        $announcement->action_url_ios = isset($validated['action_url_ios']) && filled($validated['action_url_ios']) ? trim($validated['action_url_ios']) : null;
        $announcement->hide_for_pro = $hideForPro;

        if (isset($validated['firestore_id']) && filled($validated['firestore_id'])) {
            $announcement->firestore_id = trim($validated['firestore_id']);
        } else {
            $announcement->firestore_id = $announcement->getOrGenerateFirestoreId();
        }

        // Must remain unpublished (despublicado) so the administrator reviews and publishes it in the panel
        $announcement->is_active = false;
        $announcement->save();

        // Sync to Firestore in disabled (enabled: false) state
        $announcement->syncToFirestore();

        return response()->json([
            'success' => true,
            'message' => 'Aviso en app creado correctamente. Ha quedado despublicado (inactivo) preparado para que el administrador lo revise y lo publique.',
            'data' => $this->transformAnnouncement($announcement),
        ], Response::HTTP_CREATED);
    }

    /**
     * Get announcement details.
     */
    public function show(int $id): JsonResponse
    {
        $announcement = AppAnnouncement::find($id);

        if (! $announcement) {
            return response()->json([
                'success' => false,
                'message' => 'Aviso en app no encontrado.',
            ], Response::HTTP_NOT_FOUND);
        }

        return response()->json([
            'success' => true,
            'data' => $this->transformAnnouncement($announcement),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function transformAnnouncement(AppAnnouncement $announcement): array
    {
        return [
            'id' => $announcement->id,
            'firestore_id' => $announcement->firestore_id,
            'title' => $announcement->title,
            'message' => $announcement->message,
            'type' => $announcement->type,
            'target_platform' => $announcement->target_platform,
            'image_url' => $announcement->image_url,
            'action_type' => $announcement->action_type,
            'action_text' => $announcement->action_text,
            'action_url' => $announcement->action_url,
            'action_text_android' => $announcement->action_text_android,
            'action_url_android' => $announcement->action_url_android,
            'action_text_ios' => $announcement->action_text_ios,
            'action_url_ios' => $announcement->action_url_ios,
            'effective_action_text' => $announcement->getEffectiveActionText(),
            'effective_action_url' => $announcement->getEffectiveActionUrl(),
            'hide_for_pro' => $announcement->hide_for_pro,
            'is_active' => $announcement->is_active,
            'synced_to_firestore_at' => $announcement->synced_to_firestore_at?->toIso8601String(),
            'created_at' => $announcement->created_at?->toIso8601String(),
            'updated_at' => $announcement->updated_at?->toIso8601String(),
        ];
    }
}

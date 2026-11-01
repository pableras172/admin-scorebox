<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MarketingCampaign;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MarketingCampaignApiController extends Controller
{
    /**
     * List campaigns.
     */
    public function index(Request $request): JsonResponse
    {
        $query = MarketingCampaign::query();

        if ($request->filled('status')) {
            $query->where('status', (string) $request->query('status'));
        }

        if ($request->filled('campaign_type')) {
            $query->where('campaign_type', (string) $request->query('campaign_type'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where(function (Builder $q) use ($search): void {
                $q->where('subject', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%");
            });
        }

        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);
        $paginator = $query->latest('id')->paginate($perPage);

        $items = collect($paginator->items())->map(fn (MarketingCampaign $campaign): array => $this->transformCampaign($campaign));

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
     * Create a new marketing campaign ready for administrator review and dispatch.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'campaign_type' => ['nullable', 'string', 'in:standard,promotional_code'],
            'target_segment' => ['nullable', 'string', 'in:all,free,premium'],
            'target_platform' => ['nullable', 'string', 'in:all,android,ios'],
            'target_trial_status' => ['nullable', 'string', 'in:all,trial_active,trial_expired,pro,free'],
            'target_instrument' => ['nullable', 'string', 'max:255'],
            'exclude_previous_promo_recipients' => ['nullable', 'boolean'],
            'is_test' => ['nullable', 'boolean'],
            'scheduled_at' => ['nullable', 'date'],
        ]);

        $campaign = new MarketingCampaign;
        $campaign->subject = trim($validated['subject']);
        $campaign->content = $validated['content'];
        $campaign->campaign_type = $validated['campaign_type'] ?? MarketingCampaign::TYPE_STANDARD;
        $campaign->target_segment = $validated['target_segment'] ?? MarketingCampaign::SEGMENT_ALL;
        $campaign->target_platform = $validated['target_platform'] ?? MarketingCampaign::PLATFORM_ALL;
        $campaign->target_trial_status = $validated['target_trial_status'] ?? MarketingCampaign::TRIAL_STATUS_ALL;
        $campaign->target_instrument = isset($validated['target_instrument']) && filled($validated['target_instrument']) ? trim($validated['target_instrument']) : null;
        $campaign->exclude_previous_promo_recipients = (bool) ($validated['exclude_previous_promo_recipients'] ?? true);
        $campaign->is_test = (bool) ($validated['is_test'] ?? false);
        $campaign->scheduled_at = isset($validated['scheduled_at']) && filled($validated['scheduled_at']) ? $validated['scheduled_at'] : null;

        // The campaign is prepared in draft state for admin review and approval before sending
        $campaign->status = MarketingCampaign::STATUS_DRAFT;
        $campaign->recipients_count = 0;
        $campaign->sent_count = 0;
        $campaign->failed_count = 0;
        $campaign->sent_at = null;
        $campaign->save();

        return response()->json([
            'success' => true,
            'message' => 'Campaña creada correctamente en estado borrador. Ha quedado preparada para que el administrador la revise y la envíe.',
            'data' => $this->transformCampaign($campaign),
        ], Response::HTTP_CREATED);
    }

    /**
     * Get campaign details.
     */
    public function show(int $id): JsonResponse
    {
        $campaign = MarketingCampaign::find($id);

        if (! $campaign) {
            return response()->json([
                'success' => false,
                'message' => 'Campaña de marketing no encontrada.',
            ], Response::HTTP_NOT_FOUND);
        }

        return response()->json([
            'success' => true,
            'data' => $this->transformCampaign($campaign),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function transformCampaign(MarketingCampaign $campaign): array
    {
        return [
            'id' => $campaign->id,
            'subject' => $campaign->subject,
            'content' => $campaign->content,
            'status' => $campaign->status,
            'campaign_type' => $campaign->campaign_type,
            'target_segment' => $campaign->target_segment,
            'target_platform' => $campaign->target_platform,
            'target_trial_status' => $campaign->target_trial_status,
            'target_instrument' => $campaign->target_instrument,
            'exclude_previous_promo_recipients' => $campaign->exclude_previous_promo_recipients,
            'is_test' => $campaign->is_test,
            'recipients_count' => $campaign->recipients_count,
            'sent_count' => $campaign->sent_count,
            'failed_count' => $campaign->failed_count,
            'scheduled_at' => $campaign->scheduled_at?->toIso8601String(),
            'sent_at' => $campaign->sent_at?->toIso8601String(),
            'created_at' => $campaign->created_at?->toIso8601String(),
            'updated_at' => $campaign->updated_at?->toIso8601String(),
        ];
    }
}

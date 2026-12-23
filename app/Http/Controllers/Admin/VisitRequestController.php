<?php

namespace App\Http\Controllers\Admin;

use App\Enums\VisitStatus;
use App\Http\Controllers\Controller;
use App\Models\VisitRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Read-only overview of every visit request for admins. Admins can see who
 * asked whom about which listing and where it stands; they never see phone
 * numbers or messages and cannot change a request.
 */
class VisitRequestController extends Controller
{
    private const PER_PAGE = 15;

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', VisitRequest::class);

        $validated = $request->validate([
            'status' => ['nullable', 'in:all,'.implode(',', array_column(VisitStatus::cases(), 'value'))],
        ]);

        $status = $validated['status'] ?? 'all';

        $paginator = VisitRequest::query()
            ->with([
                'property' => fn ($query) => $query->withTrashed(),
                'buyer:id,name',
                'seller:id,name',
            ])
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->latest()
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $paginator->through(fn (VisitRequest $visit): array => [
            'id' => $visit->getKey(),
            'status' => $visit->status->value,
            'preferred_date' => $visit->preferred_date->toDateString(),
            'preferred_time' => $visit->preferred_time,
            'suggested_date' => $visit->suggested_date?->toDateString(),
            'suggested_time' => $visit->suggested_time,
            'created_at' => $visit->created_at?->toIso8601String(),
            'buyer_name' => $visit->buyer->name,
            'seller_name' => $visit->seller->name,
            'property' => [
                'id' => $visit->property->getKey(),
                'title' => $visit->property->title,
            ],
        ]);

        $counts = VisitRequest::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return Inertia::render('admin/visits/index', [
            'visits' => $paginator,
            'filters' => ['status' => $status],
            'statuses' => array_column(VisitStatus::cases(), 'value'),
            'counts' => collect(VisitStatus::cases())
                ->mapWithKeys(fn (VisitStatus $case): array => [$case->value => (int) ($counts[$case->value] ?? 0)])
                ->all(),
        ]);
    }
}

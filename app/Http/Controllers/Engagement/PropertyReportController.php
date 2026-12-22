<?php

namespace App\Http\Controllers\Engagement;

use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Engagement\StoreReportRequest;
use App\Models\Property;
use App\Models\PropertyReport;
use App\Models\User;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class PropertyReportController extends Controller
{
    private const DAY_IN_SECONDS = 86400;

    /**
     * Report a public listing. A report never hides the listing by itself.
     */
    public function store(StoreReportRequest $request, Property $property, RateLimiter $limiter): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $visible = Property::query()->publiclyVisible()->whereKey($property->getKey())->exists();
        abort_unless($visible, 404);

        Gate::authorize('create', [PropertyReport::class, $property]);

        $lock = Cache::lock("report:user:{$user->getKey()}", 10);

        if (! $lock->get()) {
            throw new TooManyRequestsHttpException(2, __('engagement.contact.busy'));
        }

        try {
            $this->createReport($request, $property, $user, $limiter);
        } finally {
            $lock->release();
        }

        if ($request->expectsJson()) {
            return response()->json(['reported' => true, 'message' => __('engagement.report.submitted')], 201);
        }

        return back()->with('success', __('engagement.report.submitted'));
    }

    private function createReport(StoreReportRequest $request, Property $property, User $user, RateLimiter $limiter): void
    {
        $alreadyOpen = PropertyReport::query()
            ->where('property_id', $property->getKey())
            ->where('reporter_id', $user->getKey())
            ->whereIn('status', [ReportStatus::Open->value, ReportStatus::Reviewing->value])
            ->exists();

        if ($alreadyOpen) {
            throw ValidationException::withMessages(['reason' => __('engagement.report.duplicate')]);
        }

        $key = "reports:{$user->getKey()}";

        if ($limiter->tooManyAttempts($key, (int) config('varatiya.rate_limits.reports_per_day'))) {
            throw new TooManyRequestsHttpException($limiter->availableIn($key), __('engagement.report.rate_limited'));
        }

        PropertyReport::query()->create([
            'property_id' => $property->getKey(),
            'reporter_id' => $user->getKey(),
            'reason' => $request->reason(),
            'details' => $request->validated('details'),
            'status' => ReportStatus::Open,
        ]);

        $limiter->hit($key, self::DAY_IN_SECONDS);
    }
}

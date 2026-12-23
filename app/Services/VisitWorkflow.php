<?php

namespace App\Services;

use App\Enums\VisitStatus;
use App\Models\Property;
use App\Models\User;
use App\Models\VisitRequest;
use App\Notifications\VisitRequestNotification;
use App\Support\ActivityLogger;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

/**
 * Creates visit requests and moves them through their lifecycle (SRS 12).
 *
 * Who may do what is decided by {@see VisitStatus::canTransition()} (and the
 * policy that asks it); this class re-checks that under a row lock so two
 * simultaneous clicks cannot both win, then records, logs and notifies.
 * It never books, charges or agrees anything.
 */
class VisitWorkflow
{
    public const REQUESTS_PER_HOUR = 10;

    public const WINDOW_DAYS = 30;

    public const EARLIEST_TIME = '08:00';

    public const LATEST_TIME = '21:00';

    private const HOUR_IN_SECONDS = 3600;

    private const TIMEZONE = 'Asia/Dhaka';

    public function __construct(private readonly RateLimiter $limiter) {}

    /**
     * Today's date in Bangladesh, which is what visit dates are counted in
     * (the app clock itself runs on UTC).
     */
    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::now(self::TIMEZONE)->startOfDay();
    }

    /**
     * Whether a date and time fall inside what a visit may be booked for:
     * today up to {@see self::WINDOW_DAYS} days ahead, between
     * {@see self::EARLIEST_TIME} and {@see self::LATEST_TIME}, and not already past.
     */
    public static function isBookableSlot(string $date, string $time): bool
    {
        $now = CarbonImmutable::now(self::TIMEZONE);
        $today = $now->toDateString();

        return $date >= $today
            && $date <= $now->addDays(self::WINDOW_DAYS)->toDateString()
            && $time >= self::EARLIEST_TIME
            && $time <= self::LATEST_TIME
            && ($date > $today || $time > $now->format('H:i'));
    }

    /**
     * Ask the owner of a publicly visible listing for a visit.
     *
     * @param  array{preferred_date: string, preferred_time: string, message?: string|null, buyer_phone?: string|null}  $data
     */
    public function request(User $buyer, Property $property, array $data): VisitRequest
    {
        $visible = Property::query()->publiclyVisible()->whereKey($property->getKey())->exists();

        if (! $visible) {
            throw new NotFoundHttpException;
        }

        $lock = Cache::lock("visit-request:user:{$buyer->getKey()}", 10);

        if (! $lock->get()) {
            throw new TooManyRequestsHttpException(2, __('visits.errors.busy'));
        }

        try {
            return $this->create($buyer, $property, $data);
        } finally {
            $lock->release();
        }
    }

    /**
     * @param  array{preferred_date: string, preferred_time: string, message?: string|null, buyer_phone?: string|null}  $data
     */
    private function create(User $buyer, Property $property, array $data): VisitRequest
    {
        $alreadyActive = VisitRequest::query()
            ->where('buyer_id', $buyer->getKey())
            ->where('property_id', $property->getKey())
            ->whereIn('status', array_map(fn (VisitStatus $status): string => $status->value, VisitStatus::active()))
            ->exists();

        if ($alreadyActive) {
            throw ValidationException::withMessages(['preferred_date' => __('visits.errors.duplicate')]);
        }

        $key = "visit-requests:{$buyer->getKey()}";

        if ($this->limiter->tooManyAttempts($key, self::REQUESTS_PER_HOUR)) {
            throw new TooManyRequestsHttpException($this->limiter->availableIn($key), __('visits.errors.rate_limited'));
        }

        $visit = DB::transaction(fn (): VisitRequest => VisitRequest::query()->create([
            'property_id' => $property->getKey(),
            'buyer_id' => $buyer->getKey(),
            'seller_id' => $property->user_id,
            'preferred_date' => $data['preferred_date'],
            'preferred_time' => $data['preferred_time'],
            'message' => $data['message'] ?? null,
            'buyer_phone' => $data['buyer_phone'] ?? null,
            'status' => VisitStatus::Pending,
        ]));

        $this->limiter->hit($key, self::HOUR_IN_SECONDS);

        ActivityLogger::log($buyer, 'visit.requested', $visit, ['property_id' => $property->getKey()]);

        $property->owner->notify(new VisitRequestNotification(
            'requested',
            $this->firstName($buyer->name),
            $property->title,
            $data['preferred_date'],
            $data['preferred_time'],
        ));

        return $visit;
    }

    public function accept(VisitRequest $visit, User $seller): VisitRequest
    {
        return $this->move($visit, $seller, VisitStatus::Accepted, [
            'responded_at' => now(),
        ], 'accepted');
    }

    public function reject(VisitRequest $visit, User $seller, ?string $note): VisitRequest
    {
        return $this->move($visit, $seller, VisitStatus::Rejected, [
            'seller_note' => $note,
            'responded_at' => now(),
        ], 'rejected');
    }

    /**
     * Suggest another date and time. The buyer must accept or cancel.
     */
    public function reschedule(VisitRequest $visit, User $seller, string $date, string $time, ?string $note): VisitRequest
    {
        return $this->move($visit, $seller, VisitStatus::Rescheduled, [
            'suggested_date' => $date,
            'suggested_time' => $time,
            'seller_note' => $note,
            'responded_at' => now(),
        ], 'rescheduled');
    }

    /**
     * Close an accepted visit as done. Only on or after the visit date.
     */
    public function complete(VisitRequest $visit, User $seller): VisitRequest
    {
        return $this->move($visit, $seller, VisitStatus::Completed, [
            'completed_at' => now(),
        ], 'completed');
    }

    public function cancel(VisitRequest $visit, User $buyer): VisitRequest
    {
        return $this->move($visit, $buyer, VisitStatus::Cancelled, [
            'cancelled_at' => now(),
        ], 'cancelled');
    }

    /**
     * The buyer takes the owner's suggested date and time, which become the
     * visit's date and time.
     */
    public function acceptReschedule(VisitRequest $visit, User $buyer): VisitRequest
    {
        return $this->move($visit, $buyer, VisitStatus::Accepted, [], 'reschedule_accepted');
    }

    /**
     * Whether the visit date has been reached (so it may be marked completed).
     */
    public function dateReached(VisitRequest $visit): bool
    {
        return $visit->preferred_date->toDateString() <= self::today()->toDateString();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function move(VisitRequest $visit, User $actor, VisitStatus $to, array $attributes, string $event): VisitRequest
    {
        $moved = DB::transaction(function () use ($visit, $actor, $to, $attributes, &$event): VisitRequest {
            $locked = VisitRequest::query()->whereKey($visit->getKey())->lockForUpdate()->firstOrFail();
            $party = $locked->partyOf($actor);

            if ($party === null || ! $locked->status->canTransition($party, $to)) {
                throw ValidationException::withMessages(['status' => __('visits.errors.invalid_transition')]);
            }

            if ($to === VisitStatus::Completed && ! $this->dateReached($locked)) {
                throw ValidationException::withMessages(['status' => __('visits.errors.too_early')]);
            }

            if ($locked->status === VisitStatus::Rescheduled && $to === VisitStatus::Accepted) {
                $event = 'reschedule_accepted';
                $attributes = [
                    'preferred_date' => $locked->suggested_date?->toDateString(),
                    'preferred_time' => $locked->suggested_time,
                    'suggested_date' => null,
                    'suggested_time' => null,
                    'responded_at' => now(),
                ];
            }

            if ($to === VisitStatus::Accepted && $event === 'reschedule_accepted' && $locked->status !== VisitStatus::Rescheduled) {
                $event = 'accepted';
            }

            $locked->forceFill([...$attributes, 'status' => $to])->save();

            return $locked;
        });

        $this->afterMove($moved, $actor, $event);

        return $moved;
    }

    private function afterMove(VisitRequest $visit, User $actor, string $event): void
    {
        ActivityLogger::log($actor, 'visit.'.$event, $visit, ['property_id' => $visit->property_id]);

        $toSeller = in_array($event, VisitRequestNotification::SELLER_EVENTS, true);
        $recipient = $toSeller ? $visit->seller : $visit->buyer;
        $title = Property::query()->withTrashed()->whereKey($visit->property_id)->value('title');

        $recipient->notify(new VisitRequestNotification(
            $event,
            $this->firstName($actor->name),
            (string) $title,
            $event === 'rescheduled' ? $visit->suggested_date?->toDateString() : $visit->preferred_date->toDateString(),
            $event === 'rescheduled' ? $visit->suggested_time : $visit->preferred_time,
        ));
    }

    private function firstName(string $name): string
    {
        $first = explode(' ', trim($name))[0];

        return $first === '' ? $name : $first;
    }
}

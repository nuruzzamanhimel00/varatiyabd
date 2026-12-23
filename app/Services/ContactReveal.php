<?php

namespace App\Services;

use App\Enums\InquiryContactType;
use App\Enums\InquiryStatus;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\User;
use App\Notifications\InquiryReceived;
use App\Support\ActivityLogger;
use Carbon\CarbonInterface;
use Illuminate\Cache\RateLimiter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

/**
 * The only place an owner's phone / WhatsApp number leaves the backend.
 *
 * Contacting an owner always creates an `Inquiry` (SRS 10.2), except that a
 * repeat call/WhatsApp reveal by the same user for the same property within a
 * day returns the number again without a second row. The number is returned
 * to the requester only: never share it through page props, notifications,
 * emails or logs.
 */
class ContactReveal
{
    private const HOUR_IN_SECONDS = 3600;

    private const DAY_IN_SECONDS = 86400;

    public function __construct(private readonly RateLimiter $limiter) {}

    /**
     * Contact methods the owner makes available for a listing.
     *
     * @return list<InquiryContactType>
     */
    public function availableTypes(Property $property): array
    {
        $types = [];

        if ($this->phoneNumber($property) !== null) {
            $types[] = InquiryContactType::Call;
        }

        if ($this->whatsappNumber($property) !== null) {
            $types[] = InquiryContactType::Whatsapp;
        }

        $types[] = InquiryContactType::Form;

        return $types;
    }

    /**
     * Contact the owner of a publicly visible listing.
     *
     * @return array{inquiry: Inquiry, created: bool, number: string|null, whatsapp_url: string|null}
     */
    public function request(User $buyer, Property $property, InquiryContactType $type, ?string $message = null): array
    {
        $this->assertContactable($buyer, $property);

        $number = match ($type) {
            InquiryContactType::Call => $this->phoneNumber($property),
            InquiryContactType::Whatsapp => $this->whatsappNumber($property),
            InquiryContactType::Form => null,
        };

        if ($type !== InquiryContactType::Form && $number === null) {
            throw ValidationException::withMessages([
                'contact_type' => __('engagement.contact.unavailable'),
            ]);
        }

        $lock = Cache::lock("contact-reveal:user:{$buyer->getKey()}", 10);

        if (! $lock->get()) {
            throw new TooManyRequestsHttpException(2, __('engagement.contact.busy'));
        }

        try {
            return $this->createOrReuse($buyer, $property, $type, $number, $message);
        } finally {
            $lock->release();
        }
    }

    /**
     * @return array{inquiry: Inquiry, created: bool, number: string|null, whatsapp_url: string|null}
     */
    private function createOrReuse(User $buyer, Property $property, InquiryContactType $type, ?string $number, ?string $message): array
    {
        $isReveal = $type !== InquiryContactType::Form;
        $perPropertyPerDay = (int) config('varatiya.rate_limits.inquiries_per_property_per_day');

        $recent = Inquiry::query()
            ->where('buyer_id', $buyer->getKey())
            ->where('property_id', $property->getKey())
            ->where('created_at', '>=', now()->subDay())
            ->when(
                $isReveal,
                fn ($query) => $query->whereIn('contact_type', [InquiryContactType::Call->value, InquiryContactType::Whatsapp->value]),
                fn ($query) => $query->where('contact_type', InquiryContactType::Form->value),
            )
            ->oldest()
            ->get();

        if ($recent->count() >= $perPropertyPerDay) {
            if ($isReveal) {
                /** @var Inquiry $latest */
                $latest = $recent->last();

                return $this->result($latest, false, $number, $type);
            }

            throw new TooManyRequestsHttpException(
                $this->secondsUntilFree($recent->first()?->created_at, self::DAY_IN_SECONDS),
                __('engagement.contact.already_messaged'),
            );
        }

        $hourlyKey = "inquiries:{$buyer->getKey()}";

        if ($this->limiter->tooManyAttempts($hourlyKey, (int) config('varatiya.rate_limits.inquiries_per_hour'))) {
            throw new TooManyRequestsHttpException(
                $this->limiter->availableIn($hourlyKey),
                __('engagement.contact.rate_limited'),
            );
        }

        $inquiry = DB::transaction(fn (): Inquiry => Inquiry::query()->create([
            'property_id' => $property->getKey(),
            'buyer_id' => $buyer->getKey(),
            'seller_id' => $property->user_id,
            'contact_type' => $type,
            'message' => $type === InquiryContactType::Form ? $message : null,
            'status' => InquiryStatus::New,
        ]));

        $this->limiter->hit($hourlyKey, self::HOUR_IN_SECONDS);

        if ($isReveal) {
            ActivityLogger::log($buyer, 'inquiry.contact_revealed', $inquiry, [
                'property_id' => $property->getKey(),
                'contact_type' => $type->value,
            ]);
        }

        $property->owner->notify(new InquiryReceived(
            senderFirstName: $this->firstName($buyer->name),
            propertyTitle: $property->title,
        ));

        return $this->result($inquiry, true, $number, $type);
    }

    /**
     * @return array{inquiry: Inquiry, created: bool, number: string|null, whatsapp_url: string|null}
     */
    private function result(Inquiry $inquiry, bool $created, ?string $number, InquiryContactType $requested): array
    {
        $whatsappUrl = $number !== null && $requested === InquiryContactType::Whatsapp
            ? $this->whatsappUrl($number)
            : null;

        return [
            'inquiry' => $inquiry,
            'created' => $created,
            'number' => $number,
            'whatsapp_url' => $whatsappUrl,
        ];
    }

    /**
     * The listing must be publicly visible and not the requester's own.
     */
    private function assertContactable(User $buyer, Property $property): void
    {
        $visible = Property::query()->publiclyVisible()->whereKey($property->getKey())->exists();

        if (! $visible) {
            throw new NotFoundHttpException;
        }

        if ($property->user_id === $buyer->getKey()) {
            throw new AccessDeniedHttpException(__('engagement.contact.own_listing'));
        }
    }

    /**
     * The number the owner shares for calls, or null when they hide it.
     * Only reveal it to a user the owner has agreed to be reached by.
     */
    public function phoneNumber(Property $property): ?string
    {
        if (! $property->show_phone) {
            return null;
        }

        return $this->clean($property->contact_phone) ?? $this->clean($property->owner->phone);
    }

    private function whatsappNumber(Property $property): ?string
    {
        return $this->clean($property->whatsapp_number) ?? $this->phoneNumber($property);
    }

    private function clean(?string $number): ?string
    {
        $number = trim((string) $number);

        return $number === '' ? null : $number;
    }

    /**
     * `wa.me` wants digits only with the country code (Bangladesh: 880).
     */
    private function whatsappUrl(string $number): string
    {
        $digits = preg_replace('/\D+/', '', $number) ?? '';

        if (str_starts_with($digits, '0')) {
            $digits = '880'.substr($digits, 1);
        }

        return 'https://wa.me/'.$digits;
    }

    private function firstName(string $name): string
    {
        $first = explode(' ', trim($name))[0];

        return $first === '' ? $name : $first;
    }

    private function secondsUntilFree(?CarbonInterface $firstAttempt, int $window): int
    {
        if ($firstAttempt === null) {
            return $window;
        }

        return max(1, (int) now()->diffInSeconds($firstAttempt->addSeconds($window), false));
    }
}

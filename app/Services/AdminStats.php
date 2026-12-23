<?php

namespace App\Services;

use App\Enums\ContactMessageStatus;
use App\Enums\PropertyStatus;
use App\Enums\ReportStatus;
use App\Enums\TicketStatus;
use App\Enums\UserStatus;
use App\Enums\VisitStatus;
use App\Models\ContactMessage;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\PropertyReport;
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\VisitRequest;
use Illuminate\Support\Facades\Cache;

/**
 * Platform-wide numbers for the admin overview. Plain integer counts only
 * (no personal data), cached briefly so refreshing the page stays cheap.
 *
 * Property counts include soft-deleted rows so that each number matches the
 * moderation list it links to (that list also shows them).
 */
class AdminStats
{
    public const CACHE_KEY = 'admin.dashboard.stats';

    public const CACHE_SECONDS = 60;

    public const RECENT_DAYS = 7;

    public const MONTH_DAYS = 30;

    /**
     * @return array{
     *     users: array{total: int, new_7d: int, by_status: array<string, int>},
     *     properties: array{total: int, new_7d: int, by_status: array<string, int>},
     *     reports: array{open: int, reviewing: int},
     *     inquiries: array{last_7d: int, last_30d: int},
     *     support: array{open_tickets: int, new_messages: int, pending_visits: int}
     * }
     */
    public static function summary(): array
    {
        /** @var array{users: array{total: int, new_7d: int, by_status: array<string, int>}, properties: array{total: int, new_7d: int, by_status: array<string, int>}, reports: array{open: int, reviewing: int}, inquiries: array{last_7d: int, last_30d: int}, support: array{open_tickets: int, new_messages: int, pending_visits: int}} */
        return Cache::remember(self::CACHE_KEY, self::CACHE_SECONDS, fn (): array => self::compute());
    }

    /**
     * Drop the cached numbers (used by tests and after bulk changes).
     */
    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array{
     *     users: array{total: int, new_7d: int, by_status: array<string, int>},
     *     properties: array{total: int, new_7d: int, by_status: array<string, int>},
     *     reports: array{open: int, reviewing: int},
     *     inquiries: array{last_7d: int, last_30d: int},
     *     support: array{open_tickets: int, new_messages: int, pending_visits: int}
     * }
     */
    private static function compute(): array
    {
        $week = now()->subDays(self::RECENT_DAYS);
        $month = now()->subDays(self::MONTH_DAYS);

        $userCounts = User::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $propertyCounts = Property::withTrashed()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $reportCounts = PropertyReport::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $userByStatus = [];
        foreach (UserStatus::cases() as $status) {
            $userByStatus[$status->value] = (int) ($userCounts[$status->value] ?? 0);
        }

        $propertyByStatus = [];
        foreach (PropertyStatus::cases() as $status) {
            $propertyByStatus[$status->value] = (int) ($propertyCounts[$status->value] ?? 0);
        }

        return [
            'users' => [
                'total' => array_sum($userByStatus),
                'new_7d' => User::query()->where('created_at', '>=', $week)->count(),
                'by_status' => $userByStatus,
            ],
            'properties' => [
                'total' => array_sum($propertyByStatus),
                'new_7d' => Property::withTrashed()->where('created_at', '>=', $week)->count(),
                'by_status' => $propertyByStatus,
            ],
            'reports' => [
                'open' => (int) ($reportCounts[ReportStatus::Open->value] ?? 0),
                'reviewing' => (int) ($reportCounts[ReportStatus::Reviewing->value] ?? 0),
            ],
            'inquiries' => [
                'last_7d' => Inquiry::query()->where('created_at', '>=', $week)->count(),
                'last_30d' => Inquiry::query()->where('created_at', '>=', $month)->count(),
            ],
            'support' => [
                'open_tickets' => SupportTicket::query()->where('status', TicketStatus::Open->value)->count(),
                'new_messages' => ContactMessage::query()->where('status', ContactMessageStatus::New->value)->count(),
                'pending_visits' => VisitRequest::query()->where('status', VisitStatus::Pending->value)->count(),
            ],
        ];
    }
}

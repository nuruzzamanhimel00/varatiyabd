<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EmailLogStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Email\IndexEmailLogsRequest;
use App\Models\EmailLog;
use App\Support\Email\EmailTemplateCatalog;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Admin view of the outgoing email delivery log (SRS 14.5).
 */
class EmailLogController extends Controller
{
    private const PER_PAGE = 25;

    public function index(IndexEmailLogsRequest $request): Response
    {
        $filters = [
            'status' => (string) ($request->validated('status') ?? 'all'),
            'type' => (string) ($request->validated('type') ?? ''),
            'q' => trim(str_replace(['%', '_'], '', (string) ($request->validated('q') ?? ''))),
            'from' => (string) ($request->validated('from') ?? ''),
            'to' => (string) ($request->validated('to') ?? ''),
        ];

        $paginator = EmailLog::query()
            ->when($filters['status'] !== 'all', fn ($query) => $query->where('status', $filters['status']))
            ->when($filters['type'] !== '', fn ($query) => $query->where('type', $filters['type']))
            ->when($filters['q'] !== '', fn ($query) => $query->where('recipient', 'like', "%{$filters['q']}%"))
            ->when($filters['from'] !== '', fn ($query) => $query->where('created_at', '>=', $filters['from'].' 00:00:00'))
            ->when($filters['to'] !== '', fn ($query) => $query->where('created_at', '<=', $filters['to'].' 23:59:59'))
            ->latest()
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $paginator->through(fn (EmailLog $log): array => [
            'id' => $log->getKey(),
            'recipient' => $log->recipient,
            'type' => $log->type,
            'subject' => $log->subject,
            'locale' => $log->locale,
            'status' => $log->status->value,
            'error' => $log->error,
            'sent_at' => $log->sent_at?->toIso8601String(),
            'created_at' => $log->created_at?->toIso8601String(),
        ]);

        $counts = EmailLog::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return Inertia::render('admin/email-logs/index', [
            'logs' => $paginator,
            'filters' => $filters,
            'counts' => collect(EmailLogStatus::cases())
                ->mapWithKeys(fn (EmailLogStatus $case): array => [$case->value => (int) ($counts[$case->value] ?? 0)])
                ->all(),
            'statuses' => array_column(EmailLogStatus::cases(), 'value'),
            'types' => array_values(array_unique([
                ...EmailTemplateCatalog::types(),
                'account.verify_email',
                'account.reset_password',
            ])),
        ]);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Support\AdminReplyRequest;
use App\Http\Requests\Support\AssignTicketRequest;
use App\Http\Requests\Support\ChangeTicketStatusRequest;
use App\Http\Requests\Support\InternalNoteRequest;
use App\Http\Requests\Support\SetTicketPriorityRequest;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\Support\SupportTicketService;
use App\Services\Support\TicketPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Admin support desk (SRS 13.3, 13.4): the ticket queue, the full thread
 * including internal notes, and every admin action on a ticket.
 */
class SupportTicketController extends Controller
{
    public function __construct(
        private readonly SupportTicketService $tickets,
        private readonly TicketPresenter $presenter,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', SupportTicket::class);

        /** @var User $admin */
        $admin = $request->user();

        $validated = $request->validate([
            'status' => ['nullable', 'in:all,'.implode(',', array_column(TicketStatus::cases(), 'value'))],
            'priority' => ['nullable', 'in:'.implode(',', array_column(TicketPriority::cases(), 'value'))],
            'category' => ['nullable', 'in:'.implode(',', array_column(TicketCategory::cases(), 'value'))],
            'assignee' => ['nullable', 'regex:/^(me|none|\d+)$/'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $status = $validated['status'] ?? 'all';
        $priority = $validated['priority'] ?? null;
        $category = $validated['category'] ?? null;
        $assignee = $validated['assignee'] ?? null;
        $search = trim(str_replace(['%', '_'], '', (string) ($validated['q'] ?? '')));

        $paginator = SupportTicket::query()
            ->with(['user:id,name', 'assignee:id,name'])
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($priority !== null, fn ($query) => $query->where('priority', $priority))
            ->when($category !== null, fn ($query) => $query->where('category', $category))
            ->when($assignee === 'me', fn ($query) => $query->where('assigned_admin_id', $admin->getKey()))
            ->when($assignee === 'none', fn ($query) => $query->whereNull('assigned_admin_id'))
            ->when(is_string($assignee) && ctype_digit($assignee), fn ($query) => $query->where('assigned_admin_id', (int) $assignee))
            ->when($search !== '', function ($query) use ($search): void {
                $like = "%{$search}%";

                $query->where(fn ($inner) => $inner
                    ->where('number', 'like', $like)
                    ->orWhere('subject', 'like', $like));
            })
            ->orderByDesc('last_reply_at')
            ->orderByDesc('id')
            ->paginate((int) config('support.tickets.per_page'))
            ->withQueryString();

        $paginator->through(fn (SupportTicket $ticket): array => $this->presenter->summary($ticket, true));

        $counts = SupportTicket::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return Inertia::render('admin/support/index', [
            'tickets' => $paginator,
            'filters' => [
                'status' => $status,
                'priority' => $priority,
                'category' => $category,
                'assignee' => $assignee,
                'q' => $search,
            ],
            'counts' => collect(TicketStatus::cases())
                ->mapWithKeys(fn (TicketStatus $case): array => [$case->value => (int) ($counts[$case->value] ?? 0)])
                ->all(),
            'statuses' => array_column(TicketStatus::cases(), 'value'),
            'priorities' => array_column(TicketPriority::cases(), 'value'),
            'categories' => array_column(TicketCategory::cases(), 'value'),
            'admins' => $this->adminOptions(),
        ]);
    }

    public function show(SupportTicket $ticket): Response
    {
        Gate::authorize('manage', $ticket);

        $ticket->load(['attachments', 'property', 'user', 'assignee']);

        return Inertia::render('admin/support/show', [
            'ticket' => $this->presenter->detail($ticket, true),
            'messages' => $this->presenter->thread($ticket, true),
            'admins' => $this->adminOptions(),
            'statuses' => array_column(TicketStatus::cases(), 'value'),
            'reply_statuses' => array_map(fn (TicketStatus $status): string => $status->value, TicketStatus::adminReplyChoices()),
            'priorities' => array_column(TicketPriority::cases(), 'value'),
            'limits' => [
                'body_max' => (int) config('support.tickets.message_max'),
                'attachment_max_kb' => (int) config('support.attachments.max_kb'),
                'attachment_max_count' => (int) config('support.attachments.max_per_message'),
            ],
        ]);
    }

    public function reply(AdminReplyRequest $request, SupportTicket $ticket): RedirectResponse
    {
        Gate::authorize('manage', $ticket);
        Gate::authorize('reply', $ticket);

        /** @var User $admin */
        $admin = $request->user();

        $this->tickets->adminReply(
            $ticket,
            $admin,
            (string) $request->validated('body'),
            $request->status(),
            $request->uploadedAttachments(),
        );

        return back()->with('success', __('support.flash.replied'));
    }

    public function note(InternalNoteRequest $request, SupportTicket $ticket): RedirectResponse
    {
        Gate::authorize('manage', $ticket);

        /** @var User $admin */
        $admin = $request->user();

        $this->tickets->addInternalNote($ticket, $admin, (string) $request->validated('body'));

        return back()->with('success', __('support.flash.note_added'));
    }

    public function assign(AssignTicketRequest $request, SupportTicket $ticket): RedirectResponse
    {
        Gate::authorize('manage', $ticket);

        /** @var User $admin */
        $admin = $request->user();

        $this->tickets->assign($ticket, $admin, $request->assignee());

        return back()->with('success', __('support.flash.assigned'));
    }

    public function priority(SetTicketPriorityRequest $request, SupportTicket $ticket): RedirectResponse
    {
        Gate::authorize('manage', $ticket);

        /** @var User $admin */
        $admin = $request->user();

        $this->tickets->setPriority($ticket, $admin, $request->priority());

        return back()->with('success', __('support.flash.priority_changed'));
    }

    public function status(ChangeTicketStatusRequest $request, SupportTicket $ticket): RedirectResponse
    {
        Gate::authorize('manage', $ticket);

        /** @var User $admin */
        $admin = $request->user();

        $this->tickets->changeStatus($ticket, $admin, $request->status());

        return back()->with('success', __('support.flash.status_changed'));
    }

    /**
     * Admins a ticket can be assigned to.
     *
     * @return list<array{id: int, name: string}>
     */
    private function adminOptions(): array
    {
        return array_values(SupportTicketService::activeAdmins()
            ->sortBy('name')
            ->map(fn (User $admin): array => ['id' => $admin->id, 'name' => $admin->name])
            ->all());
    }
}

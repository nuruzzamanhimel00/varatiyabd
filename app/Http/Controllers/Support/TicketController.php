<?php

namespace App\Http\Controllers\Support;

use App\Enums\TicketCategory;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Support\ReplyTicketRequest;
use App\Http\Requests\Support\StoreTicketRequest;
use App\Models\Property;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\Support\SupportTicketService;
use App\Services\Support\TicketPresenter;
use App\Support\Locale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A member's own support tickets (SRS 13.2). Every action is limited to the
 * signed-in owner; someone else's ticket is a 404.
 */
class TicketController extends Controller
{
    public function __construct(
        private readonly SupportTicketService $tickets,
        private readonly TicketPresenter $presenter,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', SupportTicket::class);

        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'status' => ['nullable', 'in:all,'.implode(',', array_column(TicketStatus::cases(), 'value'))],
        ]);
        $status = $validated['status'] ?? 'all';

        $paginator = SupportTicket::query()
            ->where('user_id', $user->getKey())
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->orderByDesc('last_reply_at')
            ->orderByDesc('id')
            ->paginate((int) config('support.tickets.per_page'))
            ->withQueryString();

        $paginator->through(fn (SupportTicket $ticket): array => $this->presenter->summary($ticket));

        $openCount = SupportTicket::query()->where('user_id', $user->getKey())->active()->count();

        return Inertia::render('dashboard/support/index', [
            'tickets' => $paginator,
            'filters' => ['status' => $status],
            'statuses' => array_column(TicketStatus::cases(), 'value'),
            'open_count' => $openCount,
            'max_open' => (int) config('support.tickets.max_open_per_user'),
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', SupportTicket::class);

        /** @var User $user */
        $user = $request->user();

        return Inertia::render('dashboard/support/create', [
            'categories' => array_column(TicketCategory::cases(), 'value'),
            'property' => $this->referencedProperty($request, $user),
            'limits' => [
                'subject_max' => (int) config('support.tickets.subject_max'),
                'description_max' => (int) config('support.tickets.description_max'),
                'attachment_max_kb' => (int) config('support.attachments.max_kb'),
                'attachment_max_count' => (int) config('support.attachments.max_per_message'),
            ],
            'open_count' => SupportTicket::query()->where('user_id', $user->getKey())->active()->count(),
            'max_open' => (int) config('support.tickets.max_open_per_user'),
        ]);
    }

    public function store(StoreTicketRequest $request): RedirectResponse
    {
        Gate::authorize('create', SupportTicket::class);

        /** @var User $user */
        $user = $request->user();

        $ticket = $this->tickets->open(
            $user,
            $request->category(),
            (string) $request->validated('subject'),
            (string) $request->validated('description'),
            $request->propertyId(),
            $request->uploadedAttachments(),
        );

        return redirect(Locale::route('support.show', ['ticket' => $ticket->getKey()], false))
            ->with('success', __('support.flash.created', ['number' => $ticket->number]));
    }

    public function show(Request $request, SupportTicket $ticket): Response
    {
        Gate::authorize('view', $ticket);

        $ticket->load(['attachments', 'property', 'user']);

        return Inertia::render('dashboard/support/show', [
            'ticket' => [
                ...$this->presenter->detail($ticket, false),
                'can_close' => $ticket->status->acceptsReplies(),
            ],
            'messages' => $this->presenter->thread($ticket, false),
            'limits' => [
                'body_max' => (int) config('support.tickets.message_max'),
                'attachment_max_kb' => (int) config('support.attachments.max_kb'),
                'attachment_max_count' => (int) config('support.attachments.max_per_message'),
            ],
        ]);
    }

    public function reply(ReplyTicketRequest $request, SupportTicket $ticket): RedirectResponse
    {
        Gate::authorize('reply', $ticket);

        /** @var User $user */
        $user = $request->user();

        $this->tickets->userReply($ticket, $user, (string) $request->validated('body'), $request->uploadedAttachments());

        return back()->with('success', __('support.flash.replied'));
    }

    public function close(Request $request, SupportTicket $ticket): RedirectResponse
    {
        Gate::authorize('close', $ticket);

        /** @var User $user */
        $user = $request->user();

        $this->tickets->close($ticket, $user);

        return back()->with('success', __('support.flash.closed'));
    }

    /**
     * The listing a ticket is being opened about (`?property=ID`), only when
     * it is public or the member's own.
     *
     * @return array{id: int, title: string}|null
     */
    private function referencedProperty(Request $request, User $user): ?array
    {
        $id = $request->integer('property');

        if ($id < 1) {
            return null;
        }

        $property = Property::query()->whereKey($id)->first();

        if ($property === null) {
            return null;
        }

        $visible = Property::query()->publiclyVisible()->whereKey($id)->exists();

        return $visible || $property->user_id === $user->getKey()
            ? ['id' => $property->getKey(), 'title' => $property->title]
            : null;
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContactMessageStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Support\UpdateContactMessageRequest;
use App\Models\ContactMessage;
use App\Models\User;
use App\Services\Support\AttachmentStorage;
use App\Support\ActivityLogger;
use App\Support\Locale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin inbox for the public Contact Us form (SRS 13.1).
 */
class ContactMessageController extends Controller
{
    private const PER_PAGE = 15;

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', ContactMessage::class);

        $validated = $request->validate([
            'status' => ['nullable', 'in:all,'.implode(',', array_column(ContactMessageStatus::cases(), 'value'))],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $status = $validated['status'] ?? 'all';
        $search = trim(str_replace(['%', '_'], '', (string) ($validated['q'] ?? '')));

        $paginator = ContactMessage::query()
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search): void {
                $like = "%{$search}%";

                $query->where(fn ($inner) => $inner
                    ->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('subject', 'like', $like));
            })
            ->latest()
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $paginator->through(fn (ContactMessage $message): array => [
            'id' => $message->getKey(),
            'name' => $message->name,
            'email' => $message->email,
            'subject' => $message->subject,
            'excerpt' => str($message->message)->limit(140)->toString(),
            'status' => $message->status->value,
            'has_attachment' => $message->hasAttachment(),
            'created_at' => $message->created_at?->toIso8601String(),
        ]);

        $counts = ContactMessage::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return Inertia::render('admin/contact-messages/index', [
            'messages' => $paginator,
            'filters' => ['status' => $status, 'q' => $search],
            'counts' => collect(ContactMessageStatus::cases())
                ->mapWithKeys(fn (ContactMessageStatus $case): array => [$case->value => (int) ($counts[$case->value] ?? 0)])
                ->all(),
            'statuses' => array_column(ContactMessageStatus::cases(), 'value'),
        ]);
    }

    /**
     * Opening a new message marks it as read.
     */
    public function show(Request $request, ContactMessage $contactMessage): Response
    {
        Gate::authorize('view', $contactMessage);

        /** @var User $admin */
        $admin = $request->user();

        if ($contactMessage->status === ContactMessageStatus::New) {
            $this->setStatus($contactMessage, ContactMessageStatus::Read, $admin);
        }

        $contactMessage->load(['user:id,name', 'handler:id,name']);

        return Inertia::render('admin/contact-messages/show', [
            'message' => [
                'id' => $contactMessage->getKey(),
                'name' => $contactMessage->name,
                'email' => $contactMessage->email,
                'phone' => $contactMessage->phone,
                'subject' => $contactMessage->subject,
                'message' => $contactMessage->message,
                'status' => $contactMessage->status->value,
                'created_at' => $contactMessage->created_at?->toIso8601String(),
                'handled_at' => $contactMessage->handled_at?->toIso8601String(),
                'handled_by' => $contactMessage->handler?->name,
                'member' => $contactMessage->user === null ? null : [
                    'id' => $contactMessage->user->getKey(),
                    'name' => $contactMessage->user->name,
                ],
                'attachment' => $contactMessage->hasAttachment() ? [
                    'name' => $contactMessage->attachment_name,
                    'mime' => $contactMessage->attachment_mime,
                    'size' => $contactMessage->attachment_size,
                    'url' => Locale::route('admin.contact-messages.attachment', ['contactMessage' => $contactMessage->getKey()], false),
                ] : null,
            ],
            'statuses' => array_column(ContactMessageStatus::cases(), 'value'),
        ]);
    }

    public function update(UpdateContactMessageRequest $request, ContactMessage $contactMessage): RedirectResponse
    {
        Gate::authorize('update', $contactMessage);

        /** @var User $admin */
        $admin = $request->user();

        $this->setStatus($contactMessage, $request->status(), $admin);

        return back()->with('success', __('support.admin.contact.status_updated'));
    }

    public function attachment(ContactMessage $contactMessage, AttachmentStorage $storage): StreamedResponse
    {
        Gate::authorize('download', $contactMessage);

        abort_unless($contactMessage->hasAttachment(), 404);

        return $storage->download(
            AttachmentStorage::diskName(),
            (string) $contactMessage->attachment_path,
            (string) $contactMessage->attachment_name,
            (string) $contactMessage->attachment_mime,
        );
    }

    private function setStatus(ContactMessage $message, ContactMessageStatus $status, User $admin): void
    {
        if ($message->status === $status) {
            return;
        }

        $previous = $message->status;

        DB::transaction(function () use ($message, $status, $admin): void {
            $message->forceFill([
                'status' => $status,
                'handled_by' => $admin->getKey(),
                'handled_at' => now(),
            ])->save();
        });

        ActivityLogger::log($admin, 'contact_message.status_changed', $message, [
            'from' => $previous->value,
            'to' => $status->value,
        ]);
    }
}

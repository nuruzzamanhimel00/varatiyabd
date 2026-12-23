<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\StatusReasonRequest;
use App\Http\Resources\Public\SellerProfileResource;
use App\Models\ActivityLog;
use App\Models\User;
use App\Models\UserRoleAssignment;
use App\Notifications\AccountStatusNotification;
use App\Policies\UserPolicy;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Admin account moderation: the approval queue and every status change.
 */
class UserController extends Controller
{
    private const PER_PAGE = 15;

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);

        $status = UserStatus::tryFrom($request->string('status')->toString());
        $search = trim($request->string('q')->toString());

        $users = User::query()
            ->with('roles')
            ->when($status !== null, fn ($query) => $query->where('status', $status?->value))
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.addcslashes($search, '\\%_').'%';

                $query->where(fn ($inner) => $inner
                    ->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone', 'like', $like));
            })
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $counts = User::query()
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        return Inertia::render('admin/users/index', [
            'users' => $users->through(fn (User $user): array => $this->summary($user)),
            'filters' => [
                'status' => $status?->value,
                'q' => $search,
            ],
            'counts' => collect(UserStatus::cases())
                ->mapWithKeys(fn (UserStatus $case): array => [$case->value => (int) ($counts[$case->value] ?? 0)])
                ->all(),
            'statuses' => array_map(fn (UserStatus $case): string => $case->value, UserStatus::cases()),
        ]);
    }

    public function show(User $user): Response
    {
        Gate::authorize('view', $user);

        $user->load(['roles', 'approver']);

        $history = ActivityLog::query()
            ->with('user')
            ->where('subject_type', $user->getMorphClass())
            ->where('subject_id', $user->getKey())
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(fn (ActivityLog $log): array => [
                'id' => $log->id,
                'action' => $log->action,
                'reason' => $log->properties['reason'] ?? null,
                'actor' => $log->user?->name,
                'at' => $log->created_at?->toIso8601String(),
            ])
            ->all();

        return Inertia::render('admin/users/show', [
            'account' => [
                ...$this->summary($user),
                'bio' => $user->bio,
                'address' => $user->address,
                'locale' => $user->locale,
                'reason' => $user->status_reason,
                'phone_verified' => $user->phone_verified_at !== null,
                'admin_verified' => $user->isAdminVerified(),
                'approved_at' => $user->approved_at?->toIso8601String(),
                'approved_by' => $user->approver?->name,
                'properties_count' => $user->properties()->count(),
            ],
            'abilities' => collect(array_keys(UserPolicy::TRANSITIONS))
                ->mapWithKeys(fn (string $action): array => [
                    $action => Gate::allows($action, $user) && UserPolicy::canTransition($action, $user),
                ])
                ->all(),
            'verification' => [
                ...SellerProfileResource::verification($user),
                'can_verify' => Gate::allows('verify', $user),
                'can_unverify' => Gate::allows('unverify', $user),
            ],
            'history' => $history,
            'reasonMax' => StatusReasonRequest::MAX_LENGTH,
        ]);
    }

    public function approve(Request $request, User $user): RedirectResponse
    {
        return $this->transition($request, $user, 'approve', 'approved');
    }

    public function reject(StatusReasonRequest $request, User $user): RedirectResponse
    {
        return $this->transition($request, $user, 'reject', 'rejected', $request->string('reason')->toString());
    }

    public function suspend(StatusReasonRequest $request, User $user): RedirectResponse
    {
        return $this->transition($request, $user, 'suspend', 'suspended', $request->string('reason')->toString());
    }

    public function block(StatusReasonRequest $request, User $user): RedirectResponse
    {
        return $this->transition($request, $user, 'block', 'blocked', $request->string('reason')->toString());
    }

    public function reactivate(Request $request, User $user): RedirectResponse
    {
        return $this->transition($request, $user, 'reactivate', 'reactivated');
    }

    /**
     * The single place where an account changes status: authorise, check the
     * move is legal for the current status (under a row lock), apply it,
     * audit it and tell the user. Swap the rules in {@see UserPolicy}.
     */
    private function transition(Request $request, User $user, string $action, string $event, ?string $reason = null): RedirectResponse
    {
        Gate::authorize($action, $user);

        /** @var User $actor */
        $actor = $request->user();
        $rule = UserPolicy::TRANSITIONS[$action];

        $changed = DB::transaction(function () use ($user, $actor, $action, $rule, $reason): bool {
            $fresh = User::query()->lockForUpdate()->whereKey($user->getKey())->firstOrFail();

            if (! UserPolicy::canTransition($action, $fresh)) {
                return false;
            }

            $from = $fresh->status;
            $becomesApproved = $rule['to'] === UserStatus::Approved;

            $fresh->forceFill([
                'status' => $rule['to'],
                'status_reason' => $becomesApproved ? null : $reason,
                'approved_at' => $becomesApproved ? ($fresh->approved_at ?? now()) : ($action === 'reject' ? null : $fresh->approved_at),
                'approved_by' => $becomesApproved ? $actor->getKey() : $fresh->approved_by,
            ])->save();

            ActivityLogger::log($actor, 'user.'.$this->eventName($action), $fresh, array_filter([
                'from' => $from->value,
                'to' => $rule['to']->value,
                'reason' => $reason,
            ], fn ($value): bool => $value !== null));

            return true;
        });

        if (! $changed) {
            return back()->with('error', __('account.admin.invalid_transition'));
        }

        $user->refresh()->notify(new AccountStatusNotification($event, $reason));

        return back()->with('success', __('account.admin.done.'.$event, ['name' => $user->name]));
    }

    private function eventName(string $action): string
    {
        return match ($action) {
            'approve' => 'approved',
            'reject' => 'rejected',
            'suspend' => 'suspended',
            'block' => 'blocked',
            default => 'reactivated',
        };
    }

    /**
     * Admin-only list/detail fields. Never includes the password hash or tokens.
     *
     * @return array<string, mixed>
     */
    private function summary(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'status' => $user->status->value,
            'roles' => $user->roles
                ->map(fn (UserRoleAssignment $assignment): string => $assignment->role->value)
                ->values()
                ->all(),
            'email_verified' => $user->hasVerifiedEmail(),
            'created_at' => $user->created_at?->toIso8601String(),
        ];
    }
}

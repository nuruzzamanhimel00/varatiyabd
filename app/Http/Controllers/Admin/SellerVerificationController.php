<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\AccountVerifiedNotification;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Admin "Verified by VaratiyaBD admin" badge (SRS 4.4, 15): an identity and
 * contact check by an admin. It says nothing about property ownership.
 * Both actions are audited; granting it tells the user.
 */
class SellerVerificationController extends Controller
{
    public function store(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('verify', $user);

        /** @var User $actor */
        $actor = $request->user();

        $changed = DB::transaction(function () use ($user, $actor): bool {
            $fresh = User::query()->lockForUpdate()->whereKey($user->getKey())->firstOrFail();

            if ($fresh->isAdminVerified() || ! $fresh->isApproved()) {
                return false;
            }

            $fresh->forceFill(['admin_verified_at' => now()])->save();

            ActivityLogger::log($actor, 'user.admin_verified', $fresh);

            return true;
        });

        if (! $changed) {
            return back()->with('error', __('sellers.admin.invalid'));
        }

        $user->refresh()->notify(new AccountVerifiedNotification);

        return back()->with('success', __('sellers.admin.verified', ['name' => $user->name]));
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('unverify', $user);

        /** @var User $actor */
        $actor = $request->user();

        $changed = DB::transaction(function () use ($user, $actor): bool {
            $fresh = User::query()->lockForUpdate()->whereKey($user->getKey())->firstOrFail();

            if (! $fresh->isAdminVerified()) {
                return false;
            }

            $fresh->forceFill(['admin_verified_at' => null])->save();

            ActivityLogger::log($actor, 'user.admin_unverified', $fresh);

            return true;
        });

        if (! $changed) {
            return back()->with('error', __('sellers.admin.invalid'));
        }

        return back()->with('success', __('sellers.admin.unverified', ['name' => $user->name]));
    }
}

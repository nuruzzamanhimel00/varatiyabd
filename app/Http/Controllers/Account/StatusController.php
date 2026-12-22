<?php

namespace App\Http\Controllers\Account;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Locale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The one screen every non-approved account can reach. Must NOT sit behind
 * the `approved` middleware (that middleware redirects here).
 */
class StatusController extends Controller
{
    public function show(Request $request): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->status === UserStatus::Approved) {
            return redirect(Locale::route('dashboard'));
        }

        if ($user->status === UserStatus::Blocked) {
            $home = Locale::route('login');

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect($home)->with('error', __('account.status.blocked_logout'));
        }

        return Inertia::render('account/status', [
            'status' => $user->status->value,
            'reason' => in_array($user->status, [UserStatus::Rejected, UserStatus::Suspended], true)
                ? $user->status_reason
                : null,
            'emailVerified' => $user->hasVerifiedEmail(),
            'email' => $user->email,
        ]);
    }
}

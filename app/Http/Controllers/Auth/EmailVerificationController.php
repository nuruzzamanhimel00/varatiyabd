<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Locale;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EmailVerificationController extends Controller
{
    public function notice(Request $request): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect(Locale::route($user->landingRouteName()));
        }

        return Inertia::render('auth/verify-email', [
            'email' => $user->email,
        ]);
    }

    /**
     * Signed link from the email. The request class checks the id and hash
     * belong to the signed-in user, so a tampered link is a 403.
     */
    public function verify(EmailVerificationRequest $request): RedirectResponse
    {
        $request->fulfill();

        /** @var User $user */
        $user = $request->user();

        return redirect(Locale::route($user->landingRouteName()))
            ->with('success', __('account.verify.done'));
    }

    public function send(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect(Locale::route($user->landingRouteName()));
        }

        $user->sendEmailVerificationNotification();

        return back()->with('success', __('account.verify.sent'));
    }
}

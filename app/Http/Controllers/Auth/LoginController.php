<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Support\Locale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class LoginController extends Controller
{
    public function create(Request $request): Response
    {
        $this->rememberRedirectTarget($request);

        return Inertia::render('auth/login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        /** @var User $user */
        $user = $request->user();

        // Only approved accounts may continue to where they were headed.
        if (! $user->isApproved()) {
            $request->session()->forget('url.intended');
        }

        return redirect()->intended(Locale::route($user->landingRouteName()));
    }

    /**
     * Keep a same-site relative `?redirect=` target so the guest lands there after signing in.
     */
    private function rememberRedirectTarget(Request $request): void
    {
        $target = $request->query('redirect');

        if (! is_string($target) || ! preg_match('#^/(?![/\\\\])[^\\r\\n]*$#', $target)) {
            return;
        }

        $request->session()->put('url.intended', url($target));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $home = Locale::route('home');

        Auth::guard('web')->logout();
        Inertia::clearHistory();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect($home);
    }
}

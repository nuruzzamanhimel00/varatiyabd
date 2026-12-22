<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\AdminLoginRequest;
use App\Models\User;
use App\Support\Locale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

class AdminLoginController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('auth/admin-login');
    }

    public function store(AdminLoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        /** @var User $user */
        $user = $request->user();

        if (! $user->isApproved()) {
            $request->session()->forget('url.intended');

            return redirect(Locale::route('account.status'));
        }

        $fallback = Route::has('admin.dashboard') ? 'admin.dashboard' : 'admin.users.index';

        return redirect()->intended(Locale::route($fallback));
    }
}

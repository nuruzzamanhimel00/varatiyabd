<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\UpdateSettingsRequest;
use App\Models\User;
use App\Services\EmailPreferences;
use App\Support\Locale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function edit(Request $request, EmailPreferences $emailPreferences): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('dashboard/settings', [
            'settings' => ['locale' => $user->locale],
            'emailPreferences' => $emailPreferences->forUser($user),
        ]);
    }

    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $locale = $request->string('locale')->toString();

        $user->update(['locale' => $locale]);

        return redirect(Locale::route('settings.edit', locale: $locale))
            ->with('success', __('dashboard.settings.saved', [], $locale));
    }
}

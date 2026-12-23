<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Email\UpdateEmailPreferencesRequest;
use App\Models\User;
use App\Services\EmailPreferences;
use Illuminate\Http\RedirectResponse;

/**
 * A user's own optional email categories (SRS 14.6), shown on the settings page.
 */
class EmailPreferenceController extends Controller
{
    public function update(UpdateEmailPreferencesRequest $request, EmailPreferences $preferences): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $preferences->update($user, $request->choices());

        return back()->with('success', __('email.preferences.saved'));
    }
}

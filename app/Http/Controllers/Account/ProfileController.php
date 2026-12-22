<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\ProfileUpdateRequest;
use App\Models\User;
use App\Support\Locale;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;
use Throwable;

class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('dashboard/profile', [
            'profile' => [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'bio' => $user->bio,
                'locale' => $user->locale,
                'avatar_url' => $user->avatar_path === null ? null : $this->disk()->url($user->avatar_path),
                'email_verified' => $user->hasVerifiedEmail(),
                'admin_verified' => $user->isAdminVerified(),
            ],
        ]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->safe()->only(['name', 'phone', 'bio', 'locale']);

        $user->fill($data);

        if ($user->isDirty('phone')) {
            $user->phone_verified_at = null;
        }

        if ($request->hasFile('avatar')) {
            $previous = $user->avatar_path;
            $user->avatar_path = $this->storeAvatar($request->file('avatar'));
            $this->deleteAvatar($previous);
        } elseif ($request->boolean('remove_avatar')) {
            $this->deleteAvatar($user->avatar_path);
            $user->avatar_path = null;
        }

        $user->save();

        return redirect(Locale::route('profile.edit'))->with('success', __('account.profile.updated'));
    }

    /**
     * Re-encode the upload as a 320px square JPEG: strips EXIF/GPS and any
     * embedded payload, and the stored name is random, never the client's.
     */
    private function storeAvatar(UploadedFile $file): string
    {
        $path = 'avatars/'.Str::random(40).'.jpg';

        try {
            $encoded = ImageManager::usingDriver(Driver::class)
                ->decodePath($file->getRealPath())
                ->orient()
                ->cover(320, 320)
                ->encodeUsingFormat(Format::JPEG, quality: 85)
                ->toString();
        } catch (Throwable) {
            abort(422, __('account.profile.avatar_failed'));
        }

        $this->disk()->put($path, $encoded);

        return $path;
    }

    private function deleteAvatar(?string $path): void
    {
        if ($path !== null && str_starts_with($path, 'avatars/')) {
            $this->disk()->delete($path);
        }
    }

    private function disk(): Filesystem
    {
        return Storage::disk(config('varatiya.uploads.disk'));
    }
}

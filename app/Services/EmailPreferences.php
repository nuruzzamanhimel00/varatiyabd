<?php

namespace App\Services;

use App\Enums\EmailCategory;
use App\Models\EmailPreference;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\DB;

/**
 * Per-user email preferences (SRS 14.6). Every optional category defaults to
 * on; only a stored row can switch it off. Mandatory mail is never gated.
 */
final class EmailPreferences
{
    /**
     * Whether an email of this category may be sent to the notifiable.
     */
    public function allows(object $notifiable, EmailCategory $category): bool
    {
        if (! $category->isOptional() || ! $notifiable instanceof User || ! $notifiable->exists) {
            return true;
        }

        return EmailPreference::query()
            ->where('user_id', $notifiable->getKey())
            ->where('category', $category->value)
            ->where('enabled', false)
            ->doesntExist();
    }

    /**
     * Effective choice per optional category.
     *
     * @return array<string, bool>
     */
    public function forUser(User $user): array
    {
        $disabled = EmailPreference::query()
            ->where('user_id', $user->getKey())
            ->where('enabled', false)
            ->pluck('category')
            ->all();

        $values = [];

        foreach (EmailCategory::optional() as $category) {
            $values[$category->value] = ! in_array($category->value, $disabled, true);
        }

        return $values;
    }

    /**
     * Store the choices for the given optional categories; others are untouched.
     *
     * @param  array<string, bool>  $values  Category value => enabled.
     * @return array<string, bool> The choices that actually changed.
     */
    public function update(User $user, array $values): array
    {
        $current = $this->forUser($user);

        $changes = DB::transaction(function () use ($user, $values, $current): array {
            $changes = [];

            foreach ($values as $category => $enabled) {
                $case = EmailCategory::tryFrom((string) $category);

                if ($case === null || ! $case->isOptional() || $current[$case->value] === $enabled) {
                    continue;
                }

                EmailPreference::query()->updateOrCreate(
                    ['user_id' => $user->getKey(), 'category' => $case->value],
                    ['enabled' => $enabled],
                );

                $changes[$case->value] = $enabled;
            }

            return $changes;
        });

        if ($changes !== []) {
            ActivityLogger::log($user, 'email_preferences.updated', $user, ['changes' => $changes]);
        }

        return $changes;
    }
}

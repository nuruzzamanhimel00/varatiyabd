<?php

namespace App\Services;

use App\Models\SystemSetting;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\Settings\SettingDefinition;
use App\Support\Settings\SettingsRegistry;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Throwable;

/**
 * Typed access to the admin-editable settings (SRS 34.18).
 *
 * Reads never throw: when the table or cache is unavailable the registry
 * defaults are used. Writes only accept keys declared in the registry, validate
 * them all first, and run in one transaction.
 */
final class Settings
{
    public const CACHE_KEY = 'settings.overrides';

    /** @var array<string, string>|null */
    private ?array $overrides = null;

    public function get(string $group, string $key): string|int|bool|null
    {
        $definition = SettingsRegistry::find($group, $key)
            ?? throw new InvalidArgumentException("Unknown setting {$group}.{$key}");

        return $this->value($definition);
    }

    public function string(string $group, string $key): ?string
    {
        $value = $this->get($group, $key);

        return $value === null ? null : (string) $value;
    }

    public function bool(string $group, string $key): bool
    {
        return (bool) $this->get($group, $key);
    }

    public function int(string $group, string $key): ?int
    {
        $value = $this->get($group, $key);

        return $value === null ? null : (int) $value;
    }

    /**
     * Whether an admin has stored a value (as opposed to the default applying).
     */
    public function isOverridden(string $group, string $key): bool
    {
        return array_key_exists($group.'.'.$key, $this->overrides());
    }

    /**
     * Effective values of one group, keyed by setting key. Sensitive values are left out.
     *
     * @return array<string, string|int|bool|null>
     */
    public function group(string $group): array
    {
        $values = [];

        foreach (SettingsRegistry::group($group) ?? [] as $definition) {
            if (! $definition->sensitive) {
                $values[$definition->key] = $this->value($definition);
            }
        }

        return $values;
    }

    /**
     * Settings explicitly marked public, safe to share with every browser.
     *
     * @return array<string, array<string, string|int|bool|null>>
     */
    public function publicSettings(): array
    {
        $public = [];

        foreach (SettingsRegistry::groups() as $group => $definitions) {
            foreach ($definitions as $definition) {
                if ($definition->public && ! $definition->sensitive) {
                    $public[$group][$definition->key] = $this->value($definition);
                }
            }
        }

        return $public;
    }

    /**
     * Validate and store a group's values. A blank value removes the override
     * (the default applies again); a blank sensitive value keeps what is stored.
     *
     * @param  array<string, mixed>  $input
     * @return list<string> Keys whose stored value changed.
     *
     * @throws ValidationException
     */
    public function update(string $group, array $input, ?User $actor = null): array
    {
        $definitions = SettingsRegistry::group($group)
            ?? throw new InvalidArgumentException("Unknown settings group {$group}");

        $byKey = [];
        foreach ($definitions as $definition) {
            $byKey[$definition->key] = $definition;
        }

        $unknown = array_diff(array_keys($input), array_keys($byKey));
        if ($unknown !== []) {
            throw ValidationException::withMessages(
                array_combine($unknown, array_fill(0, count($unknown), [__('validation.prohibited', ['attribute' => 'key'])])),
            );
        }

        $rules = [];
        foreach (array_keys($input) as $key) {
            $rules[$key] = ['nullable', ...$this->typeRules($byKey[$key]), ...$byKey[$key]->rules];
        }

        Validator::make($input, $rules, [], $this->attributeNames($group, array_keys($input)))->validate();

        $changes = DB::transaction(function () use ($group, $input, $byKey): array {
            $changes = [];

            foreach ($input as $key => $raw) {
                $definition = $byKey[$key];
                $new = $this->normalise($raw);

                if ($definition->sensitive && $new === null) {
                    continue;
                }

                $row = SystemSetting::query()->where(['group' => $group, 'key' => $key])->first();
                $old = $row?->value;
                $stored = $new === null ? null : ($definition->sensitive ? Crypt::encryptString($new) : $new);

                if ($stored === null) {
                    if ($row === null) {
                        continue;
                    }

                    $row->delete();
                } elseif ($row === null) {
                    SystemSetting::query()->create(['group' => $group, 'key' => $key, 'value' => $stored]);
                } else {
                    if (! $definition->sensitive && $old === $stored) {
                        continue;
                    }

                    $row->update(['value' => $stored]);
                }

                $changes[$key] = $definition->sensitive
                    ? ['old' => $old === null ? null : '••••', 'new' => '••••']
                    : ['old' => $old, 'new' => $new];
            }

            return $changes;
        });

        if ($changes !== []) {
            $this->forget();
            ActivityLogger::log($actor, 'settings.updated', null, ['group' => $group, 'changes' => $changes]);
        }

        return array_keys($changes);
    }

    /**
     * Drop the cached overrides. A failing cache never blocks a save.
     */
    public function forget(): void
    {
        $this->overrides = null;

        try {
            Cache::forget(self::CACHE_KEY);
        } catch (Throwable $exception) {
            Log::warning('Settings cache could not be cleared', ['error' => $exception->getMessage()]);
        }
    }

    private function value(SettingDefinition $definition): string|int|bool|null
    {
        $stored = $this->overrides()[$definition->path()] ?? null;

        if ($stored === null) {
            return $definition->default;
        }

        if ($definition->sensitive) {
            try {
                $stored = Crypt::decryptString($stored);
            } catch (DecryptException) {
                return $definition->default;
            }
        }

        return match ($definition->type) {
            'bool' => $stored === '1',
            'int' => (int) $stored,
            default => $stored,
        };
    }

    /**
     * @return array<string, string> `group.key` => raw stored value
     */
    private function overrides(): array
    {
        if ($this->overrides !== null) {
            return $this->overrides;
        }

        try {
            /** @var array<string, string> $rows */
            $rows = Cache::rememberForever(self::CACHE_KEY, fn (): array => SystemSetting::query()
                ->whereNotNull('value')
                ->get(['group', 'key', 'value'])
                ->mapWithKeys(fn (SystemSetting $row): array => [$row->group.'.'.$row->key => (string) $row->value])
                ->all());
        } catch (Throwable $exception) {
            Log::warning('Settings fell back to defaults', ['error' => $exception->getMessage()]);
            $rows = [];
        }

        return $this->overrides = $rows;
    }

    /**
     * @return list<string>
     */
    private function typeRules(SettingDefinition $definition): array
    {
        return match ($definition->type) {
            'int' => ['integer'],
            'bool' => ['boolean'],
            'url' => ['url:http,https', 'max:500'],
            'email' => ['email', 'max:190'],
            'text' => ['string', 'max:5000'],
            default => ['string', 'max:500'],
        };
    }

    /**
     * Human field names for validation messages (`settings.attributes.<group>.<key>`).
     *
     * @param  list<int|string>  $keys
     * @return array<string, string>
     */
    private function attributeNames(string $group, array $keys): array
    {
        $names = [];

        foreach ($keys as $key) {
            $translationKey = 'settings.attributes.'.$group.'.'.$key;

            if (Lang::has($translationKey)) {
                $names[(string) $key] = (string) __($translationKey);
            }
        }

        return $names;
    }

    private function normalise(mixed $raw): ?string
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        if (is_bool($raw)) {
            return $raw ? '1' : '0';
        }

        return is_scalar($raw) ? trim((string) $raw) : null;
    }
}

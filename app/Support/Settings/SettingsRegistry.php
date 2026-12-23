<?php

namespace App\Support\Settings;

use InvalidArgumentException;

/**
 * The allowlist of every setting. Groups are discovered from
 * `app/Support/Settings/Groups`, sorted by file name, so modules add a class
 * and never edit a shared file.
 */
final class SettingsRegistry
{
    /** @var array<string, list<SettingDefinition>>|null */
    private static ?array $groups = null;

    /**
     * @return array<string, list<SettingDefinition>> Definitions by group key.
     */
    public static function groups(): array
    {
        if (self::$groups !== null) {
            return self::$groups;
        }

        $groups = [];
        $files = glob(__DIR__.'/Groups/*.php') ?: [];
        sort($files);

        // General always comes first, so it is the page /admin/settings opens on.
        usort($files, static fn (string $a, string $b): int => (basename($b) === 'GeneralGroup.php') <=> (basename($a) === 'GeneralGroup.php'));

        foreach ($files as $file) {
            $class = __NAMESPACE__.'\\Groups\\'.basename($file, '.php');

            if (! is_subclass_of($class, SettingGroup::class)) {
                throw new InvalidArgumentException("{$class} must implement ".SettingGroup::class);
            }

            $groups[$class::key()] = $class::definitions();
        }

        return self::$groups = $groups;
    }

    public static function find(string $group, string $key): ?SettingDefinition
    {
        foreach (self::groups()[$group] ?? [] as $definition) {
            if ($definition->key === $key) {
                return $definition;
            }
        }

        return null;
    }

    /**
     * @return list<SettingDefinition>|null
     */
    public static function group(string $group): ?array
    {
        return self::groups()[$group] ?? null;
    }
}

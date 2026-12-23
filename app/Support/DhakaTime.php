<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Bangladesh calendar days on top of UTC storage.
 *
 * Timestamps are stored in UTC and Bangladesh has a fixed +06:00 offset (no
 * daylight saving), so a Dhaka calendar day is the stored value shifted by six
 * hours. The grouping expression exists once per database driver.
 */
final class DhakaTime
{
    public const TIMEZONE = 'Asia/Dhaka';

    public const OFFSET_HOURS = 6;

    /**
     * SQL that turns a UTC timestamp column into its Dhaka calendar day
     * (`Y-m-d`). Pass a plain column name written in code (never user input).
     *
     * @param  literal-string  $column
     * @return literal-string
     */
    public static function dayExpression(string $column): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => "date({$column}, '+".self::OFFSET_HOURS." hours')",
            'pgsql' => "(({$column} + interval '".self::OFFSET_HOURS." hours')::date)",
            'sqlsrv' => 'convert(char(10), dateadd(hour, '.self::OFFSET_HOURS.", {$column}), 23)",
            default => "date(date_add({$column}, interval ".self::OFFSET_HOURS.' hour))',
        };
    }

    /**
     * Midnight at the start of today in Dhaka.
     */
    public static function startOfToday(): CarbonImmutable
    {
        return CarbonImmutable::now(self::TIMEZONE)->startOfDay();
    }
}

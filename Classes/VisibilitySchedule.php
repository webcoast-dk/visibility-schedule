<?php

declare(strict_types=1);

namespace WEBcoast\VisibilitySchedule;

/**
 * Public API to enable the visibility schedule for a table.
 *
 * Call this in `Configuration/TCA/Overrides/<table>.php`:
 *
 *     \WEBcoast\VisibilitySchedule\VisibilitySchedule::enable('tt_content');
 */
final class VisibilitySchedule
{
    /** Key in `ctrl.enablecolumns`, which can also be used to ignore the schedule in queries */
    public const ENABLE_COLUMN = 'visibility_schedule';
    public const FIELD_MODE = 'tx_visibilityschedule_mode';
    public const FIELD_PERIODS = 'tx_visibilityschedule_periods';
    public const PERIOD_TABLE = 'tx_visibilityschedule_period';

    /** Hide the record during the periods */
    public const MODE_HIDE = 0;
    /** Show the record only during the periods */
    public const MODE_SHOW_ONLY = 1;

    public static function enable(string $table): void
    {
        // Tables of optional extensions may be missing
        if (!isset($GLOBALS['TCA'][$table]['ctrl'])) {
            return;
        }
        $GLOBALS['TCA'][$table]['ctrl']['enablecolumns'][self::ENABLE_COLUMN] = self::FIELD_PERIODS;
    }

    public static function isEnabled(string $table): bool
    {
        return isset($GLOBALS['TCA'][$table]['ctrl']['enablecolumns'][self::ENABLE_COLUMN]);
    }

    /**
     * @return list<string>
     */
    public static function getEnabledTables(): array
    {
        return array_values(array_filter(array_map(strval(...), array_keys($GLOBALS['TCA'] ?? [])), self::isEnabled(...)));
    }
}

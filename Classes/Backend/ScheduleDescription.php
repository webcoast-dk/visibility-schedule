<?php

declare(strict_types=1);

namespace WEBcoast\VisibilitySchedule\Backend;

use TYPO3\CMS\Core\Localization\LanguageService;
use WEBcoast\VisibilitySchedule\Domain\Schedule;

/**
 * Explains the current state of a schedule in a short text, which is shown in the tooltip of icons
 */
final readonly class ScheduleDescription
{
    private const LABELS = 'LLL:EXT:visibility_schedule/Resources/Private/Language/locallang_db.xlf:';

    public function __construct(private PeriodLabel $periodLabel) {}

    /**
     * Returns null, if the record is visible and no change is planned
     */
    public function describe(Schedule $schedule, int $timestamp): ?string
    {
        $next = $schedule->getNextChange($timestamp);
        if (!$schedule->isVisible($timestamp)) {
            return $next === null
                ? $this->translate('description.hidden')
                : $this->translate('description.hiddenUntil', $next);
        }
        if ($next === null) {
            return null;
        }
        $end = $schedule->getNextChange($next);

        return $end === null
            ? $this->translate('description.hiddenFrom', $next)
            : $this->translate('description.hiddenFromTo', $next, $end);
    }

    private function translate(string $key, int ...$timestamps): string
    {
        $languageService = $GLOBALS['LANG'] ?? null;
        $label = $languageService instanceof LanguageService ? $languageService->sL(self::LABELS . $key) : $key;

        return vsprintf($label, array_map($this->periodLabel->format(...), $timestamps));
    }
}

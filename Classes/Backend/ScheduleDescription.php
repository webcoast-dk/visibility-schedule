<?php

declare(strict_types=1);

namespace WEBcoast\VisibilitySchedule\Backend;

use TYPO3\CMS\Core\Localization\LanguageService;
use WEBcoast\VisibilitySchedule\Domain\Schedule;

/**
 * Explains the current state of a schedule in a short text
 */
final readonly class ScheduleDescription
{
    private const LABELS = 'LLL:EXT:visibility_schedule/Resources/Private/Language/locallang_db.xlf:';

    public function __construct(private PeriodLabel $periodLabel) {}

    /**
     * Returns a complete sentence for tooltips, or null, if the record is visible and no change is planned
     */
    public function describe(Schedule $schedule, int $timestamp): ?string
    {
        return $this->build('description', $schedule, $timestamp);
    }

    /**
     * Same as describe(), but shorter to be used next to a label
     */
    public function summarize(Schedule $schedule, int $timestamp): ?string
    {
        return $this->build('summary', $schedule, $timestamp);
    }

    public function getLabel(): string
    {
        return $this->translate('palette.visibility_schedule');
    }

    private function build(string $prefix, Schedule $schedule, int $timestamp): ?string
    {
        $next = $schedule->getNextChange($timestamp);
        if (!$schedule->isVisible($timestamp)) {
            return $next === null
                ? $this->translate($prefix . '.hidden')
                : $this->translate($prefix . '.hiddenUntil', $next);
        }
        if ($next === null) {
            return null;
        }
        $end = $schedule->getNextChange($next);

        return $end === null
            ? $this->translate($prefix . '.hiddenFrom', $next)
            : $this->translate($prefix . '.hiddenFromTo', $next, $end);
    }

    private function translate(string $key, int ...$timestamps): string
    {
        $languageService = $GLOBALS['LANG'] ?? null;
        $label = $languageService instanceof LanguageService ? $languageService->sL(self::LABELS . $key) : $key;

        return vsprintf($label, array_map($this->periodLabel->format(...), $timestamps));
    }
}

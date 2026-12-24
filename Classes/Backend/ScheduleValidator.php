<?php

declare(strict_types=1);

namespace WEBcoast\VisibilitySchedule\Backend;

use TYPO3\CMS\Core\Localization\LanguageService;
use WEBcoast\VisibilitySchedule\Domain\Period;
use WEBcoast\VisibilitySchedule\Domain\Schedule;

/**
 * Finds periods, which are probably not intended
 */
final readonly class ScheduleValidator
{
    private const LABELS = 'LLL:EXT:visibility_schedule/Resources/Private/Language/locallang_db.xlf:';

    public function __construct(private PeriodLabel $periodLabel) {}

    /**
     * @return list<string> Translated descriptions of the issues
     */
    public function validate(Schedule $schedule): array
    {
        $issues = [];
        foreach ($schedule->periods as $index => $period) {
            if ($period->isUnlimited()) {
                $issues[] = $this->translate('warning.unlimited');
            } elseif ($period->isEmpty()) {
                $issues[] = $this->translate('warning.empty', $period);
            }
            foreach (array_slice($schedule->periods, $index + 1) as $other) {
                if ($period->overlaps($other)) {
                    $issues[] = $this->translate('warning.overlap', $period, $other);
                }
            }
        }

        return array_values(array_unique($issues));
    }

    private function translate(string $key, Period ...$periods): string
    {
        $languageService = $GLOBALS['LANG'] ?? null;
        $label = $languageService instanceof LanguageService ? $languageService->sL(self::LABELS . $key) : $key;

        return vsprintf($label, array_map($this->periodLabel->getLabel(...), $periods));
    }
}

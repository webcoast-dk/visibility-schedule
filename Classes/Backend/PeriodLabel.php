<?php

declare(strict_types=1);

namespace WEBcoast\VisibilitySchedule\Backend;

use TYPO3\CMS\Core\Localization\LanguageService;
use WEBcoast\VisibilitySchedule\Domain\Period;

/**
 * Renders the title of a period, e.g. "25-12-26 00:00 – 27-12-26 00:00"
 */
final class PeriodLabel
{
    private const LABELS = 'LLL:EXT:visibility_schedule/Resources/Private/Language/locallang_db.xlf:';

    /**
     * Used as `label_userFunc`
     */
    public function render(array &$parameters): void
    {
        $parameters['title'] = $this->getLabel(new Period(
            $this->getTimestamp($parameters['row']['date_from'] ?? 0),
            $this->getTimestamp($parameters['row']['date_to'] ?? 0)
        ));
    }

    public function getLabel(Period $period): string
    {
        return match (true) {
            $period->isUnlimited() => $this->translate('period.label.unlimited'),
            $period->to === 0 => sprintf($this->translate('period.label.from'), $this->format($period->from)),
            $period->from === 0 => sprintf($this->translate('period.label.until'), $this->format($period->to)),
            default => $this->format($period->from) . ' – ' . $this->format($period->to),
        };
    }

    private function getTimestamp(mixed $value): int
    {
        return match (true) {
            $value instanceof \DateTimeInterface => $value->getTimestamp(),
            is_numeric($value) => (int)$value,
            default => (int)strtotime((string)$value),
        };
    }

    private function format(int $timestamp): string
    {
        return date($GLOBALS['TYPO3_CONF_VARS']['SYS']['ddmmyy'] . ' ' . $GLOBALS['TYPO3_CONF_VARS']['SYS']['hhmm'], $timestamp);
    }

    private function translate(string $key): string
    {
        $languageService = $GLOBALS['LANG'] ?? null;

        return $languageService instanceof LanguageService ? $languageService->sL(self::LABELS . $key) : '%s';
    }
}

<?php

declare(strict_types=1);

namespace WEBcoast\VisibilitySchedule\Backend;

use TYPO3\CMS\Core\Localization\LanguageService;

/**
 * Renders the title of a period, e.g. "25-12-26 00:00 – 27-12-26 00:00"
 */
final class PeriodLabel
{
    private const LABELS = 'LLL:EXT:visibility_schedule/Resources/Private/Language/locallang_db.xlf:';

    public function render(array &$parameters): void
    {
        $from = $this->format($parameters['row']['date_from'] ?? 0);
        $to = $this->format($parameters['row']['date_to'] ?? 0);

        $parameters['title'] = match (true) {
            $from !== '' && $to !== '' => $from . ' – ' . $to,
            $from !== '' => sprintf($this->translate('period.label.from'), $from),
            $to !== '' => sprintf($this->translate('period.label.until'), $to),
            default => $this->translate('period.label.unlimited'),
        };
    }

    private function format(mixed $value): string
    {
        if ($value instanceof \DateTimeInterface) {
            $timestamp = $value->getTimestamp();
        } elseif (is_numeric($value)) {
            $timestamp = (int)$value;
        } else {
            $timestamp = (int)strtotime((string)$value);
        }
        if ($timestamp === 0) {
            return '';
        }

        return date($GLOBALS['TYPO3_CONF_VARS']['SYS']['ddmmyy'] . ' ' . $GLOBALS['TYPO3_CONF_VARS']['SYS']['hhmm'], $timestamp);
    }

    private function translate(string $key): string
    {
        $languageService = $GLOBALS['LANG'] ?? null;

        return $languageService instanceof LanguageService ? $languageService->sL(self::LABELS . $key) : '%s';
    }
}

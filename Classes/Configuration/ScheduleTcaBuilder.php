<?php

declare(strict_types=1);

namespace WEBcoast\VisibilitySchedule\Configuration;

use TYPO3\CMS\Core\Utility\GeneralUtility;
use WEBcoast\VisibilitySchedule\VisibilitySchedule;

/**
 * Adds the schedule fields to all tables, which have the enable column set
 */
final class ScheduleTcaBuilder
{
    private const LABELS = 'LLL:EXT:visibility_schedule/Resources/Private/Language/locallang_db.xlf:';
    private const PALETTE = 'visibility_schedule';
    private const PALETTE_ITEM = '--palette--;;' . self::PALETTE;
    private const ACCESS_TAB = '--div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:access';

    public function build(array $tca): array
    {
        foreach ($tca as $table => $configuration) {
            if (isset($configuration['ctrl']['enablecolumns'][VisibilitySchedule::ENABLE_COLUMN])) {
                $tca[$table] = $this->extendTable($configuration);
            }
        }

        return $tca;
    }

    private function extendTable(array $configuration): array
    {
        $configuration['columns'][VisibilitySchedule::FIELD_MODE] = $this->getModeColumn();
        $configuration['columns'][VisibilitySchedule::FIELD_PERIODS] = $this->getPeriodsColumn();
        $configuration['palettes'][self::PALETTE] = [
            'label' => self::LABELS . 'palette.visibility_schedule',
            'showitem' => VisibilitySchedule::FIELD_MODE . ', --linebreak--, ' . VisibilitySchedule::FIELD_PERIODS,
        ];

        foreach ($configuration['types'] ?? [] as $type => $typeConfiguration) {
            if (isset($typeConfiguration['showitem'])) {
                $configuration['types'][$type]['showitem'] = $this->addPalette(
                    $typeConfiguration['showitem'],
                    $configuration
                );
            }
        }

        return $configuration;
    }

    /**
     * Adds the palette directly after the access palette. Without such a palette it is added
     * to the end of the access tab, which is created if necessary.
     */
    private function addPalette(string $showItem, array $configuration): string
    {
        $items = GeneralUtility::trimExplode(',', $showItem, true);
        $enableColumns = $configuration['ctrl']['enablecolumns'];
        $accessFields = array_filter([
            $enableColumns['starttime'] ?? null,
            $enableColumns['endtime'] ?? null,
            $enableColumns['fe_group'] ?? null,
        ]);

        $afterPalette = null;
        $tabEnd = null;
        $isAccessTab = false;
        foreach ($items as $index => $item) {
            $parts = GeneralUtility::trimExplode(';', $item);
            if ($parts[0] === '--div--') {
                $isAccessTab = preg_match('/[:.]access$/', $parts[1] ?? '') === 1;
            } elseif ($parts[0] === '--palette--') {
                $palette = $parts[2] ?? '';
                if ($palette === self::PALETTE) {
                    return $showItem;
                }
                if (array_intersect($accessFields, $this->getFieldNames($configuration['palettes'][$palette]['showitem'] ?? '')) !== []) {
                    $afterPalette = $index + 1;
                }
            } elseif (in_array($parts[0], $accessFields, true)) {
                $isAccessTab = true;
            }
            if ($isAccessTab) {
                $tabEnd = $index + 1;
            }
        }

        $position = $afterPalette ?? $tabEnd;
        if ($position === null) {
            array_push($items, self::ACCESS_TAB, self::PALETTE_ITEM);
        } else {
            array_splice($items, $position, 0, [self::PALETTE_ITEM]);
        }

        return implode(', ', $items);
    }

    /**
     * @return string[]
     */
    private function getFieldNames(string $showItem): array
    {
        return array_map(
            static fn(string $item): string => trim(explode(';', $item)[0]),
            GeneralUtility::trimExplode(',', $showItem, true)
        );
    }

    private function getModeColumn(): array
    {
        return [
            'label' => self::LABELS . 'mode',
            'exclude' => true,
            // Translations always use the schedule of the default language
            'l10n_mode' => 'exclude',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [
                    ['label' => self::LABELS . 'mode.hide', 'value' => VisibilitySchedule::MODE_HIDE],
                    ['label' => self::LABELS . 'mode.show_only', 'value' => VisibilitySchedule::MODE_SHOW_ONLY],
                ],
                'default' => VisibilitySchedule::MODE_HIDE,
            ],
        ];
    }

    private function getPeriodsColumn(): array
    {
        return [
            'label' => self::LABELS . 'periods',
            'exclude' => true,
            'l10n_mode' => 'exclude',
            'config' => [
                'type' => 'inline',
                'foreign_table' => VisibilitySchedule::PERIOD_TABLE,
                'foreign_field' => 'record_uid',
                'foreign_table_field' => 'record_table',
                'foreign_default_sortby' => 'date_from ASC, date_to ASC',
                'appearance' => [
                    'collapseAll' => true,
                    'expandSingle' => true,
                    'useSortable' => false,
                    'enabledControls' => [
                        'info' => false,
                        'dragdrop' => false,
                        'sort' => false,
                        'hide' => false,
                    ],
                ],
            ],
        ];
    }
}

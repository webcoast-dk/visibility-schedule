<?php

declare(strict_types=1);

use WEBcoast\VisibilitySchedule\Backend\PeriodLabel;

$labels = 'LLL:EXT:visibility_schedule/Resources/Private/Language/locallang_db.xlf:';

return [
    'ctrl' => [
        'title' => $labels . 'tx_visibilityschedule_period',
        'label' => 'date_from',
        'label_userFunc' => PeriodLabel::class . '->render',
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'delete' => 'deleted',
        'default_sortby' => 'date_from ASC, date_to ASC',
        'versioningWS' => true,
        // Required to synchronize changed dates to the periods of translated records
        'languageField' => 'sys_language_uid',
        'transOrigPointerField' => 'l10n_parent',
        'transOrigDiffSourceField' => 'l10n_diffsource',
        'translationSource' => 'l10n_source',
        'hideTable' => true,
        'typeicon_classes' => [
            'default' => 'tx-visibilityschedule-period',
        ],
        'security' => [
            'ignorePageTypeRestriction' => true,
        ],
    ],
    'columns' => [
        'date_from' => [
            'label' => $labels . 'period.date_from',
            'l10n_mode' => 'exclude',
            'description' => $labels . 'period.date_from.description',
            'config' => [
                'type' => 'datetime',
                'default' => 0,
            ],
        ],
        'date_to' => [
            'label' => $labels . 'period.date_to',
            'l10n_mode' => 'exclude',
            'description' => $labels . 'period.date_to.description',
            'config' => [
                'type' => 'datetime',
                'default' => 0,
            ],
        ],
        'record_table' => [
            'config' => [
                'type' => 'passthrough',
            ],
        ],
        'record_uid' => [
            'config' => [
                'type' => 'passthrough',
            ],
        ],
    ],
    'palettes' => [
        'period' => [
            'showitem' => 'date_from, date_to',
        ],
    ],
    'types' => [
        '0' => [
            'showitem' => '--palette--;;period',
        ],
    ],
];

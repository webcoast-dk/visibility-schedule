<?php

declare(strict_types=1);

use WEBcoast\VisibilitySchedule\Middleware\AddPreviewMessage;
use WEBcoast\VisibilitySchedule\Middleware\PreviewScheduledPage;

return [
    'frontend' => [
        'webcoast/visibility-schedule/preview-scheduled-page' => [
            'target' => PreviewScheduledPage::class,
            'after' => [
                'typo3/cms-frontend/page-resolver',
                'typo3/cms-frontend/preview-simulator',
                'typo3/cms-adminpanel/initiator',
            ],
            'before' => [
                // Only exists in TYPO3 13
                'typo3/cms-frontend/tsfe',
                'typo3/cms-frontend/prepare-tsfe-rendering',
            ],
        ],
        'webcoast/visibility-schedule/add-preview-message' => [
            'target' => AddPreviewMessage::class,
            'after' => [
                'typo3/cms-frontend/prepare-tsfe-rendering',
            ],
        ],
    ],
];

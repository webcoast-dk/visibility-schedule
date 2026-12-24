<?php

declare(strict_types=1);

return [
    'ctrl' => [
        'title' => 'Item',
        'label' => 'title',
        'delete' => 'deleted',
        'enablecolumns' => [
            'disabled' => 'hidden',
            'visibility_schedule' => 'tx_visibilityschedule_periods',
        ],
    ],
    'columns' => [
        'title' => [
            'label' => 'Title',
            'config' => ['type' => 'input'],
        ],
        'content' => [
            'label' => 'Content',
            'config' => ['type' => 'number'],
        ],
    ],
    'types' => [
        '0' => ['showitem' => 'title, content'],
    ],
];

<?php

$EM_CONF[$_EXTKEY] = [
    'title' => 'Visibility Schedule',
    'description' => 'Hide or show TYPO3 records during any number of fixed date ranges',
    'category' => 'fe',
    'state' => 'stable',
    'author' => 'Thorben Nissen',
    'version' => '1.0.0',
    'constraints' => [
        'depends' => [
            'typo3' => '13.4.0-14.3.99',
        ],
    ],
];

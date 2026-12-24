<?php

declare(strict_types=1);

use TYPO3\CMS\Backend\Form\FormDataProvider\TcaColumnsRemoveUnused;
use WEBcoast\VisibilitySchedule\Backend\Form\ScheduleWarnings;
use WEBcoast\VisibilitySchedule\Database\Query\Restriction\VisibilityScheduleRestriction;

defined('TYPO3') or die();

$GLOBALS['TYPO3_CONF_VARS']['DB']['additionalQueryRestrictions'][VisibilityScheduleRestriction::class] ??= [];

$GLOBALS['TYPO3_CONF_VARS']['SYS']['formEngine']['formDataGroup']['tcaDatabaseRecord'][ScheduleWarnings::class] = [
    'depends' => [TcaColumnsRemoveUnused::class],
];

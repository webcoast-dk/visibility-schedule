<?php

declare(strict_types=1);

use TYPO3\CMS\Backend\Form\FormDataProvider\TcaColumnsRemoveUnused;
use WEBcoast\VisibilitySchedule\Backend\DataHandlerHook;
use WEBcoast\VisibilitySchedule\Backend\Form\ScheduleWarnings;
use WEBcoast\VisibilitySchedule\Database\Query\Restriction\VisibilityScheduleRestriction;

defined('TYPO3') or die();

$GLOBALS['TYPO3_CONF_VARS']['DB']['additionalQueryRestrictions'][VisibilityScheduleRestriction::class] ??= [];

$GLOBALS['TYPO3_CONF_VARS']['SYS']['formEngine']['formDataGroup']['tcaDatabaseRecord'][ScheduleWarnings::class] = [
    'depends' => [TcaColumnsRemoveUnused::class],
];

$GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processDatamapClass']['visibility_schedule'] = DataHandlerHook::class;
$GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processCmdmapClass']['visibility_schedule'] = DataHandlerHook::class;

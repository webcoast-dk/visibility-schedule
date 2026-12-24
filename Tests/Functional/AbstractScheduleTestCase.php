<?php

declare(strict_types=1);

namespace WEBcoast\VisibilitySchedule\Tests\Functional;

use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\DateTimeAspect;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;
use WEBcoast\VisibilitySchedule\VisibilitySchedule;

abstract class AbstractScheduleTestCase extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = ['typo3/cms-frontend'];

    protected array $testExtensionsToLoad = [
        'webcoast/visibility-schedule',
        __DIR__ . '/Fixtures/Extensions/test_schedule',
    ];

    protected const NOW = 1800000000;

    /**
     * Inserts records, which cover all cases: The title says, if the record is visible
     */
    protected function insertScheduledRecords(string $table, string $titleField, array $defaults = [], int $now = self::NOW): void
    {
        $hour = 3600;
        $cases = [
            'visible: no periods' => [VisibilitySchedule::MODE_HIDE, []],
            'visible: show only without periods' => [VisibilitySchedule::MODE_SHOW_ONLY, []],
            'hidden: hide now' => [VisibilitySchedule::MODE_HIDE, [[$now - $hour, $now + $hour]]],
            'hidden: hide now, open end' => [VisibilitySchedule::MODE_HIDE, [[$now - $hour, 0]]],
            'hidden: second period' => [VisibilitySchedule::MODE_HIDE, [[$now - 5 * $hour, $now - 4 * $hour], [$now - $hour, $now + $hour]]],
            'visible: hide later and before' => [VisibilitySchedule::MODE_HIDE, [[$now - 5 * $hour, $now - $hour], [$now + $hour, $now + 2 * $hour]]],
            'visible: show only now' => [VisibilitySchedule::MODE_SHOW_ONLY, [[$now - $hour, $now + $hour]]],
            'hidden: show only later' => [VisibilitySchedule::MODE_SHOW_ONLY, [[$now + $hour, $now + 2 * $hour]]],
            'hidden: disabled, show only now' => [VisibilitySchedule::MODE_SHOW_ONLY, [[$now - $hour, $now + $hour]], ['hidden' => 1]],
        ];
        $uid = 100;
        foreach ($cases as $title => $case) {
            $this->insertRecord($table, ++$uid, $case[0], $case[1], [$titleField => $title] + ($case[2] ?? []) + $defaults);
        }
    }

    protected function insertRecord(string $table, int $uid, int $mode, array $periods, array $fields): void
    {
        $connectionPool = $this->get(ConnectionPool::class);
        $connectionPool->getConnectionForTable($table)->insert($table, [
            'uid' => $uid,
            VisibilitySchedule::FIELD_MODE => $mode,
            VisibilitySchedule::FIELD_PERIODS => count($periods),
        ] + $fields);
        foreach ($periods as [$from, $to]) {
            $connectionPool->getConnectionForTable(VisibilitySchedule::PERIOD_TABLE)->insert(VisibilitySchedule::PERIOD_TABLE, [
                'pid' => $fields['pid'] ?? 0,
                'record_table' => $table,
                'record_uid' => $uid,
                'date_from' => $from,
                'date_to' => $to,
            ]);
        }
    }

    protected const VISIBLE = [
        'visible: hide later and before',
        'visible: no periods',
        'visible: show only now',
        'visible: show only without periods',
    ];

    /**
     * Simulates a frontend or backend request at a fixed time
     */
    protected function setUpRequest(int $applicationType): void
    {
        $GLOBALS['TYPO3_REQUEST'] = (new ServerRequest('https://example.com/'))->withAttribute('applicationType', $applicationType);
        $GLOBALS['SIM_ACCESS_TIME'] = self::NOW;
        $this->get(Context::class)->setAspect('date', new DateTimeAspect(new \DateTimeImmutable('@' . self::NOW)));
    }

    protected function setUpBackend(): void
    {
        $this->importCSVDataSet(__DIR__ . '/Fixtures/base.csv');
        $backendUser = $this->setUpBackendUser(1);
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($backendUser);
    }
}

<?php

declare(strict_types=1);

namespace WEBcoast\VisibilitySchedule\Tests\Functional;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use WEBcoast\VisibilitySchedule\VisibilitySchedule;

final class DataHandlerTest extends AbstractScheduleTestCase
{
    private const FIRST = [1798153200, 1798326000];
    private const SECOND = [1798671600, 1798758000];

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpBackend();
        $this->importCSVDataSet(__DIR__ . '/Fixtures/content.csv');
    }

    private function process(array $data, array $commands = []): DataHandler
    {
        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start($data, $commands);
        $dataHandler->process_datamap();
        $dataHandler->process_cmdmap();
        self::assertSame([], $dataHandler->errorLog);

        return $dataHandler;
    }

    private function addPeriods(): void
    {
        $this->process([
            'tt_content' => [1 => [VisibilitySchedule::FIELD_MODE => VisibilitySchedule::MODE_SHOW_ONLY, VisibilitySchedule::FIELD_PERIODS => 'NEW1,NEW2']],
            VisibilitySchedule::PERIOD_TABLE => [
                'NEW1' => ['pid' => 2, 'date_from' => self::FIRST[0], 'date_to' => self::FIRST[1]],
                'NEW2' => ['pid' => 2, 'date_from' => self::SECOND[0], 'date_to' => self::SECOND[1]],
            ],
        ]);
    }

    private function getContent(int $uid): array
    {
        return $this->get(ConnectionPool::class)->getConnectionForTable('tt_content')
            ->select(['*'], 'tt_content', ['uid' => $uid])->fetchAssociative();
    }

    private function getPeriods(int $uid): array
    {
        $rows = $this->get(ConnectionPool::class)->getConnectionForTable(VisibilitySchedule::PERIOD_TABLE)
            ->select(['date_from', 'date_to'], VisibilitySchedule::PERIOD_TABLE, ['record_table' => 'tt_content', 'record_uid' => $uid, 'deleted' => 0], [], ['date_from' => 'ASC'])
            ->fetchAllAssociative();

        return array_map(static fn(array $row): array => [(int)$row['date_from'], (int)$row['date_to']], $rows);
    }

    #[Test]
    public function severalPeriodsAreStored(): void
    {
        $this->addPeriods();

        self::assertSame([self::FIRST, self::SECOND], $this->getPeriods(1));
        self::assertSame(2, (int)$this->getContent(1)[VisibilitySchedule::FIELD_PERIODS]);
        self::assertSame(VisibilitySchedule::MODE_SHOW_ONLY, (int)$this->getContent(1)[VisibilitySchedule::FIELD_MODE]);
    }

    #[Test]
    public function translationsUseTheScheduleOfTheDefaultLanguage(): void
    {
        $this->addPeriods();

        self::assertSame([self::FIRST, self::SECOND], $this->getPeriods(2));
        self::assertSame(2, (int)$this->getContent(2)[VisibilitySchedule::FIELD_PERIODS]);
        self::assertSame(VisibilitySchedule::MODE_SHOW_ONLY, (int)$this->getContent(2)[VisibilitySchedule::FIELD_MODE]);
    }

    #[Test]
    public function changedPeriodsAreSynchronizedToTranslations(): void
    {
        $this->addPeriods();
        $periods = $this->get(ConnectionPool::class)->getConnectionForTable(VisibilitySchedule::PERIOD_TABLE)
            ->select(['uid'], VisibilitySchedule::PERIOD_TABLE, ['record_uid' => 1, 'deleted' => 0], [], ['date_from' => 'ASC'])->fetchFirstColumn();

        $this->process([
            'tt_content' => [1 => [VisibilitySchedule::FIELD_PERIODS => implode(',', $periods)]],
            VisibilitySchedule::PERIOD_TABLE => [$periods[0] => ['date_to' => self::FIRST[1] + 3600]],
        ]);

        $expected = [[self::FIRST[0], self::FIRST[1] + 3600], self::SECOND];
        self::assertSame($expected, $this->getPeriods(1));
        self::assertSame($expected, $this->getPeriods(2));
    }

    #[Test]
    public function periodsAreCopiedWithTheRecord(): void
    {
        $this->addPeriods();
        $dataHandler = $this->process([], ['tt_content' => [1 => ['copy' => 2]]]);
        $uid = (int)($dataHandler->copyMappingArray_merged['tt_content'][1] ?? 0);

        self::assertGreaterThan(2, $uid);
        self::assertSame([self::FIRST, self::SECOND], $this->getPeriods($uid));
        self::assertSame([self::FIRST, self::SECOND], $this->getPeriods(1));
    }

    #[Test]
    public function periodsAreDeletedWithTheRecord(): void
    {
        $this->addPeriods();
        $this->process([], ['tt_content' => [1 => ['delete' => 1]]]);

        self::assertSame([], $this->getPeriods(1));
        self::assertSame([], $this->getPeriods(2));
    }
}

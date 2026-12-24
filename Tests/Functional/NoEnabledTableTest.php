<?php

declare(strict_types=1);

namespace WEBcoast\VisibilitySchedule\Tests\Functional;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;
use WEBcoast\VisibilitySchedule\Domain\ScheduleRepository;
use WEBcoast\VisibilitySchedule\VisibilitySchedule;

/**
 * TYPO3 only creates the fields for the relation in the period table, if at least one table is enabled
 */
final class NoEnabledTableTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = ['webcoast/visibility-schedule'];

    #[Test]
    public function extensionWorksWithoutEnabledTables(): void
    {
        $connection = $this->get(ConnectionPool::class)->getConnectionForTable(VisibilitySchedule::PERIOD_TABLE);
        $scheduleRepository = $this->get(ScheduleRepository::class);
        $connection->insert('pages', ['uid' => 1, 'title' => 'Page']);

        self::assertSame([], VisibilitySchedule::getEnabledTables());
        self::assertSame(0, $connection->count('*', VisibilitySchedule::PERIOD_TABLE, []));
        self::assertNull($scheduleRepository->findNextChange(1));
        self::assertSame([], $scheduleRepository->findAllForTable('pages'));
        self::assertTrue($scheduleRepository->findForRecord('pages', ['uid' => 1])->isVisible(1));
        self::assertSame(1, $this->get(ConnectionPool::class)->getQueryBuilderForTable('pages')->count('*')->from('pages')->executeQuery()->fetchOne());
    }
}

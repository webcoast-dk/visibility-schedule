<?php

declare(strict_types=1);

namespace WEBcoast\VisibilitySchedule\Tests\Functional;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\VisibilityAspect;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\FrontendRestrictionContainer;
use TYPO3\CMS\Core\Domain\Access\RecordAccessVoter;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use TYPO3\CMS\Core\TypoScript\AST\Node\RootNode;
use TYPO3\CMS\Core\TypoScript\FrontendTypoScript;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Persistence\QueryInterface;
use WEBcoast\TestSchedule\Domain\Repository\ItemRepository;

final class QueryTest extends AbstractScheduleTestCase
{
    private const TABLE = 'tx_testschedule_item';

    protected function setUp(): void
    {
        parent::setUp();
        $this->insertScheduledRecords(self::TABLE, 'title');
        $this->setUpRequest(SystemEnvironmentBuilder::REQUESTTYPE_FE);
    }

    #[Test]
    public function queryBuilderOnlyReturnsVisibleRecords(): void
    {
        $queryBuilder = $this->get(ConnectionPool::class)->getQueryBuilderForTable(self::TABLE);
        $titles = $queryBuilder->select('title')->from(self::TABLE)->orderBy('title')->executeQuery()->fetchFirstColumn();

        self::assertSame(self::VISIBLE, $titles);
    }

    #[Test]
    public function queryBuilderSupportsAliasesParametersAndFrontendRestrictions(): void
    {
        $queryBuilder = $this->get(ConnectionPool::class)->getQueryBuilderForTable(self::TABLE);
        $queryBuilder->setRestrictions(GeneralUtility::makeInstance(FrontendRestrictionContainer::class));
        $titles = $queryBuilder->select('item.title')->from(self::TABLE, 'item')
            ->where($queryBuilder->expr()->like('item.title', $queryBuilder->createNamedParameter('%: %')))
            ->orderBy('item.title')->executeQuery()->fetchFirstColumn();

        self::assertSame(self::VISIBLE, $titles);
    }

    #[Test]
    public function queryBuilderAppliesTheScheduleToJoinedTables(): void
    {
        // 101 has no periods, 103 is hidden
        foreach ([1 => 101, 2 => 103] as $uid => $content) {
            $this->get(ConnectionPool::class)->getConnectionForTable('pages')->insert('pages', ['uid' => $uid, 'title' => 'Page ' . $uid, 'sorting' => $content]);
        }
        $fetch = function (string $join): array {
            $queryBuilder = $this->get(ConnectionPool::class)->getQueryBuilderForTable('pages');
            return $queryBuilder->select('page.uid', 'item.title')->from('pages', 'page')
                ->$join('page', self::TABLE, 'item', $queryBuilder->expr()->eq('item.uid', $queryBuilder->quoteIdentifier('page.sorting')))
                ->orderBy('page.uid')->executeQuery()->fetchAllKeyValue();
        };

        self::assertSame([1 => 'visible: no periods'], $fetch('join'));
        self::assertSame([1 => 'visible: no periods', 2 => null], $fetch('leftJoin'));
    }

    #[Test]
    public function queryBuilderReturnsAllRecordsInTheBackend(): void
    {
        $this->setUpRequest(SystemEnvironmentBuilder::REQUESTTYPE_BE);
        $queryBuilder = $this->get(ConnectionPool::class)->getQueryBuilderForTable(self::TABLE);

        // All records except the disabled one
        self::assertSame(8, (int)$queryBuilder->count('uid')->from(self::TABLE)->executeQuery()->fetchOne());
    }

    #[Test]
    public function commandLineCanBeConfigured(): void
    {
        unset($GLOBALS['TYPO3_REQUEST']);
        $count = fn(): int => (int)$this->get(ConnectionPool::class)->getQueryBuilderForTable(self::TABLE)->count('uid')->from(self::TABLE)->executeQuery()->fetchOne();

        self::assertSame(8, $count());
        $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['visibility_schedule']['applyOnCli'] = '1';
        self::assertSame(4, $count());
    }

    #[Test]
    public function scheduledRecordsCanBeIncluded(): void
    {
        $this->get(Context::class)->setAspect('visibility', new VisibilityAspect(false, false, false, true));
        $queryBuilder = $this->get(ConnectionPool::class)->getQueryBuilderForTable(self::TABLE);

        self::assertSame(8, (int)$queryBuilder->count('uid')->from(self::TABLE)->executeQuery()->fetchOne());
    }

    /**
     * Extbase requires TypoScript in the frontend
     */
    private function setUpTypoScript(): void
    {
        $typoScript = new FrontendTypoScript(new RootNode(), [], [], []);
        $typoScript->setSetupArray([]);
        $GLOBALS['TYPO3_REQUEST'] = $GLOBALS['TYPO3_REQUEST']->withAttribute('frontend.typoscript', $typoScript);
    }

    private function getExtbaseTitles(?array $ignoredFields = null): array
    {
        $this->setUpTypoScript();
        $query = $this->get(ItemRepository::class)->createQuery();
        $query->getQuerySettings()->setRespectStoragePage(false);
        if ($ignoredFields !== null) {
            $query->getQuerySettings()->setIgnoreEnableFields(true)->setEnableFieldsToBeIgnored($ignoredFields);
        }
        $query->setOrderings(['title' => QueryInterface::ORDER_ASCENDING]);

        return array_map(static fn($item): string => $item->getTitle(), $query->execute()->toArray());
    }

    #[Test]
    public function extbaseOnlyReturnsVisibleRecords(): void
    {
        self::assertSame(self::VISIBLE, $this->getExtbaseTitles());
    }

    #[Test]
    public function extbaseCanIgnoreTheScheduleByName(): void
    {
        self::assertCount(8, $this->getExtbaseTitles(['visibility_schedule']));
    }

    #[Test]
    public function extbaseFindByUidRespectsTheSchedule(): void
    {
        $this->setUpTypoScript();
        self::assertNotNull($this->get(ItemRepository::class)->findByUid(101));
        self::assertNull($this->get(ItemRepository::class)->findByUid(103));
    }

    #[Test]
    public function defaultConstraintsContainTheSchedule(): void
    {
        self::assertArrayHasKey('visibility_schedule', $this->get(PageRepository::class)->getDefaultConstraints(self::TABLE));
        self::assertArrayNotHasKey('visibility_schedule', $this->get(PageRepository::class)->getDefaultConstraints(self::TABLE, ['visibility_schedule']));
        self::assertArrayNotHasKey('visibility_schedule', $this->get(PageRepository::class)->getDefaultConstraints('sys_category'));
    }

    #[Test]
    public function recordAccessIsDeniedButNeverGranted(): void
    {
        $queryBuilder = $this->get(ConnectionPool::class)->getQueryBuilderForTable(self::TABLE);
        $queryBuilder->getRestrictions()->removeAll();
        $rows = $queryBuilder->select('*')->from(self::TABLE)->executeQuery()->fetchAllAssociative();
        self::assertCount(9, $rows);
        foreach ($rows as $row) {
            self::assertSame(
                str_starts_with($row['title'], 'visible'),
                $this->get(RecordAccessVoter::class)->accessGranted(self::TABLE, $row, $this->get(Context::class)),
                $row['title']
            );
        }
        // Records, which are only partly loaded
        self::assertFalse($this->get(RecordAccessVoter::class)->accessGranted(self::TABLE, ['uid' => 103], $this->get(Context::class)));
    }
}

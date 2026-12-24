<?php

declare(strict_types=1);

namespace WEBcoast\VisibilitySchedule\Tests\Functional;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use WEBcoast\VisibilitySchedule\VisibilitySchedule;

final class FrontendTest extends AbstractScheduleTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $connection = $this->get(ConnectionPool::class)->getConnectionForTable('pages');
        $connection->insert('pages', ['uid' => 1, 'pid' => 0, 'title' => 'Root', 'slug' => '/', 'is_siteroot' => 1, 'doktype' => 1]);
        $connection->insert('pages', ['uid' => 3, 'pid' => 1, 'title' => 'Storage', 'slug' => '/storage', 'doktype' => 1, 'nav_hide' => 1]);
        $this->get(SiteWriter::class)->createNewBasicSite('main', 1, 'https://example.com/');
        $this->setUpFrontendRootPage(1, ['setup' => ['EXT:test_schedule/Configuration/TypoScript/setup.typoscript']]);
    }

    private function request(string $path = '/'): ResponseInterface
    {
        return $this->executeFrontendSubRequest(new InternalRequest('https://example.com' . $path));
    }

    /**
     * @return array<string, list<string>> Titles by content object
     */
    private function getTitles(): array
    {
        $response = $this->request();
        self::assertSame(200, $response->getStatusCode());
        $titles = [];
        preg_match_all('/<(content|records|menu)>(.*?)<\/\1>/', (string)$response->getBody(), $matches, PREG_SET_ORDER);
        foreach ($matches as [, $type, $title]) {
            $titles[$type][] = html_entity_decode($title);
        }

        return array_map(static function (array $list): array {
            sort($list);
            return $list;
        }, $titles);
    }

    #[Test]
    public function contentAndRecordsOnlyRenderVisibleElements(): void
    {
        $this->insertScheduledRecords('tt_content', 'header', ['pid' => 1, 'CType' => 'header'], time());
        $titles = $this->getTitles();

        self::assertSame(self::VISIBLE, $titles['content']);
        self::assertSame(self::VISIBLE, $titles['records']);
    }

    #[Test]
    public function menuAndDirectAccessRespectTheScheduleOfPages(): void
    {
        $this->insertScheduledRecords('pages', 'title', ['pid' => 1, 'doktype' => 1], time());
        foreach (range(101, 109) as $uid) {
            $this->get(ConnectionPool::class)->getConnectionForTable('pages')->update('pages', ['slug' => '/page-' . $uid], ['uid' => $uid]);
        }

        self::assertSame(self::VISIBLE, $this->getTitles()['menu']);
        self::assertSame(200, $this->request('/page-101')->getStatusCode());
        self::assertSame(404, $this->request('/page-103')->getStatusCode());
        self::assertSame(200, $this->request('/page-107')->getStatusCode());
        self::assertSame(404, $this->request('/page-108')->getStatusCode());
    }

    #[Test]
    public function subpagesAreOnlyHiddenWithExtendToSubpages(): void
    {
        $period = [[time() - 3600, time() + 3600]];
        $this->insertRecord('pages', 10, VisibilitySchedule::MODE_HIDE, $period, ['pid' => 1, 'title' => 'A', 'slug' => '/a', 'doktype' => 1]);
        $this->insertRecord('pages', 11, VisibilitySchedule::MODE_HIDE, [], ['pid' => 10, 'title' => 'A1', 'slug' => '/a/1', 'doktype' => 1]);
        $this->insertRecord('pages', 20, VisibilitySchedule::MODE_HIDE, $period, ['pid' => 1, 'title' => 'B', 'slug' => '/b', 'doktype' => 1, 'extendToSubpages' => 1]);
        $this->insertRecord('pages', 21, VisibilitySchedule::MODE_HIDE, [], ['pid' => 20, 'title' => 'B1', 'slug' => '/b/1', 'doktype' => 1]);

        self::assertSame(200, $this->request('/a/1')->getStatusCode());
        self::assertSame(403, $this->request('/b/1')->getStatusCode());
    }

    #[Test]
    public function pageCacheExpiresWithTheNextChangeOfAnyRecord(): void
    {
        $this->insertRecord('tt_content', 1, VisibilitySchedule::MODE_HIDE, [[time() - 7200, time() + 600], [time() + 3600, 0]], ['pid' => 3, 'header' => 'Other page', 'CType' => 'header']);

        self::assertSame(1, preg_match('/max-age=(\d+)/', $this->request()->getHeaderLine('Cache-Control'), $match));
        self::assertEqualsWithDelta(600, (int)$match[1], 10);
    }

    public static function christmas(): iterable
    {
        yield '24 December, 23:59' => ['2026-12-24 23:59', true];
        yield '25 December, 00:00' => ['2026-12-25 00:00', false];
        yield '26 December, 23:59' => ['2026-12-26 23:59', false];
        yield '27 December, 00:00' => ['2026-12-27 00:00', true];
        yield '30 December, 23:59' => ['2026-12-30 23:59', true];
        yield '31 December, 00:00' => ['2026-12-31 00:00', false];
        yield '31 December, 23:59' => ['2026-12-31 23:59', false];
        yield '1 January, 00:00' => ['2027-01-01 00:00', true];
    }

    /**
     * The menu of a restaurant is not available on 25, 26 and 31 December
     */
    #[Test]
    #[DataProvider('christmas')]
    public function menuIsHiddenOnHolidays(string $date, bool $isVisible): void
    {
        // Move the periods instead of the clock, because sub requests always use the current time
        $now = time() - time() % 60;
        $offset = $now - strtotime($date);
        $periods = array_map(static fn(array $period): array => [strtotime($period[0]) + $offset, strtotime($period[1]) + $offset], [
            ['2026-12-25 00:00', '2026-12-27 00:00'],
            ['2026-12-31 00:00', '2027-01-01 00:00'],
        ]);
        $this->insertRecord('pages', 10, VisibilitySchedule::MODE_HIDE, $periods, ['pid' => 1, 'title' => 'Speisekarte', 'slug' => '/speisekarte', 'doktype' => 1]);

        self::assertSame($isVisible ? 200 : 404, $this->request('/speisekarte')->getStatusCode());
        self::assertSame($isVisible ? ['Speisekarte'] : [], $this->getTitles()['menu'] ?? []);
    }
}

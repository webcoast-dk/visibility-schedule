<?php

declare(strict_types=1);

namespace WEBcoast\VisibilitySchedule\Tests\Functional;

use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequestContext;
use WEBcoast\VisibilitySchedule\VisibilitySchedule;

final class PreviewTest extends AbstractScheduleTestCase
{
    private const ADMIN = 1;
    private const EDITOR_WITHOUT_ACCESS = 2;
    private const MESSAGE = 'because of the visibility schedule';

    protected function setUp(): void
    {
        parent::setUp();
        $connectionPool = $this->get(ConnectionPool::class);
        $connectionPool->getConnectionForTable('be_users')->insert('be_users', ['uid' => self::ADMIN, 'username' => 'admin', 'admin' => 1]);
        $connectionPool->getConnectionForTable('be_users')->insert('be_users', ['uid' => self::EDITOR_WITHOUT_ACCESS, 'username' => 'editor', 'admin' => 0]);
        $connectionPool->getConnectionForTable('pages')->insert('pages', ['uid' => 1, 'pid' => 0, 'title' => 'Root', 'slug' => '/', 'is_siteroot' => 1, 'doktype' => 1]);
        $language = ['navigationTitle' => '', 'flag' => 'global', 'hreflang' => ''];
        $this->get(SiteWriter::class)->write('main', [
            'rootPageId' => 1,
            'base' => 'https://example.com/',
            'languages' => [
                ['languageId' => 0, 'title' => 'English', 'base' => '/', 'locale' => 'en_US.UTF-8'] + $language,
                ['languageId' => 1, 'title' => 'German', 'base' => '/de/', 'locale' => 'de_DE.UTF-8', 'fallbackType' => 'strict'] + $language,
            ],
        ]);
        $this->setUpFrontendRootPage(1, ['setup' => ['EXT:test_schedule/Configuration/TypoScript/setup.typoscript']]);
    }

    private function request(string $path, ?int $backendUser = null, ?int $simulatedTime = null): ResponseInterface
    {
        $request = new InternalRequest('https://example.com' . $path);
        if ($simulatedTime !== null) {
            $request = $request->withQueryParameter('ADMCMD_simTime', $simulatedTime);
        }

        return $this->executeFrontendSubRequest(
            $request,
            $backendUser === null ? null : (new InternalRequestContext())->withBackendUserId($backendUser)->withWorkspaceId(0)
        );
    }

    private function insertPage(int $uid, string $slug, array $period, array $fields = []): void
    {
        $this->insertRecord('pages', $uid, VisibilitySchedule::MODE_HIDE, $period === [] ? [] : [$period], $fields + [
            'pid' => 1,
            'title' => 'Page ' . $uid,
            'slug' => $slug,
            'doktype' => 1,
        ]);
    }

    private static function assertPreview(ResponseInterface $response): void
    {
        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString(self::MESSAGE, (string)$response->getBody());
    }

    private static function assertNoPreview(ResponseInterface $response): void
    {
        self::assertSame(200, $response->getStatusCode());
        self::assertStringNotContainsString(self::MESSAGE, (string)$response->getBody());
    }

    #[Test]
    public function hiddenPageIsOnlyShownToBackendUsers(): void
    {
        $this->insertPage(10, '/page', [time() - 3600, time() + 3600]);

        self::assertPreview($this->request('/page', self::ADMIN));
        // The preview must not be cached
        self::assertSame(404, $this->request('/page')->getStatusCode());
    }

    #[Test]
    public function pageIsShownWhenSimulatingADateInsideThePeriod(): void
    {
        $this->insertPage(10, '/page', [time() + 86400, time() + 2 * 86400]);
        $simulatedTime = time() + 90000;
        $response = $this->request('/page', self::ADMIN, $simulatedTime);

        self::assertPreview($response);
        self::assertStringContainsString(date('Y-m-d H:i', $simulatedTime), (string)$response->getBody());
        // The menu shows the state of the simulated date
        self::assertStringNotContainsString('<menu>', (string)$response->getBody());
        self::assertNoPreview($this->request('/page'));
    }

    #[Test]
    public function messageIsNotShownWhenSimulatingADateOutsideThePeriod(): void
    {
        $this->insertPage(10, '/page', [time() - 3600, time() + 3600]);

        self::assertNoPreview($this->request('/page', self::ADMIN, time() + 7200));
    }

    #[Test]
    public function visitorsCanNotSimulateDates(): void
    {
        $this->insertPage(10, '/page', [time() - 3600, time() + 3600]);

        self::assertSame(404, $this->request('/page', null, time() + 7200)->getStatusCode());
    }

    #[Test]
    public function backendUsersNeedAccessToThePage(): void
    {
        $this->insertPage(10, '/page', [time() - 3600, time() + 3600]);

        self::assertSame(404, $this->request('/page', self::EDITOR_WITHOUT_ACCESS)->getStatusCode());
    }

    #[Test]
    public function otherRestrictionsStillApply(): void
    {
        $period = [time() - 3600, time() + 3600];
        $this->insertPage(10, '/expired', $period, ['endtime' => time() - 7200]);
        $this->insertPage(11, '/group', $period, ['fe_group' => '5']);

        self::assertSame(404, $this->request('/expired', self::ADMIN)->getStatusCode());
        self::assertSame(403, $this->request('/group', self::ADMIN)->getStatusCode());
    }

    #[Test]
    public function subpagesOfHiddenPagesAreShown(): void
    {
        $this->insertPage(10, '/page', [time() - 3600, time() + 3600], ['extendToSubpages' => 1]);
        $this->insertPage(11, '/page/sub', [], ['pid' => 10]);

        self::assertPreview($this->request('/page/sub', self::ADMIN));
        self::assertSame(403, $this->request('/page/sub')->getStatusCode());
    }

    #[Test]
    public function translationsAreShown(): void
    {
        $period = [time() - 3600, time() + 3600];
        $this->insertPage(2, '/', [], ['pid' => 0, 'sys_language_uid' => 1, 'l10n_parent' => 1]);
        $this->insertPage(10, '/page', $period);
        $this->insertPage(11, '/seite', $period, ['sys_language_uid' => 1, 'l10n_parent' => 10]);

        self::assertPreview($this->request('/de/seite', self::ADMIN));
        self::assertSame(404, $this->request('/de/seite')->getStatusCode());
    }
}

<?php

declare(strict_types=1);

namespace WEBcoast\VisibilitySchedule\Tests\Functional;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Backend\Controller\Page\TreeController;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Core\Imaging\IconFactory;
use TYPO3\CMS\Core\Imaging\IconSize;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use WEBcoast\VisibilitySchedule\VisibilitySchedule;

final class IconTest extends AbstractScheduleTestCase
{
    private const HIDDEN_NOW = 'overlay-endtime';
    private const CHANGE_PLANNED = 'overlay-scheduled';

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpBackend();
        $this->setUpRequest(SystemEnvironmentBuilder::REQUESTTYPE_BE);
        // TYPO3 14 requires this to build the URLs of icons
        $GLOBALS['TYPO3_REQUEST'] = $GLOBALS['TYPO3_REQUEST']
            ->withAttribute('normalizedParams', NormalizedParams::createFromServerParams($_SERVER));
        $GLOBALS['EXEC_TIME'] = self::NOW;
    }

    private function getOverlay(array $row, string $table = 'pages'): ?string
    {
        return $this->get(IconFactory::class)->getIconForRecord($table, $row, IconSize::SMALL)->getOverlayIcon()?->getIdentifier();
    }

    public static function schedules(): iterable
    {
        $hide = VisibilitySchedule::MODE_HIDE;
        $showOnly = VisibilitySchedule::MODE_SHOW_ONLY;
        $past = [self::NOW - 200, self::NOW - 100];
        $current = [self::NOW - 100, self::NOW + 100];
        $future = [self::NOW + 100, self::NOW + 200];

        yield 'no periods' => [$hide, [], [], null];
        yield 'hide, past' => [$hide, [$past], [], null];
        yield 'hide, current' => [$hide, [$current], [], self::HIDDEN_NOW];
        yield 'hide, future' => [$hide, [$past, $future], [], self::CHANGE_PLANNED];
        yield 'show only, past' => [$showOnly, [$past], [], self::HIDDEN_NOW];
        yield 'show only, current' => [$showOnly, [$current], [], self::CHANGE_PLANNED];
        yield 'show only, open end' => [$showOnly, [[self::NOW - 100, 0]], [], null];
        yield 'show only, future' => [$showOnly, [$future], [], self::HIDDEN_NOW];
        yield 'hidden record' => [$hide, [$current], ['hidden' => 1], 'overlay-hidden'];
        yield 'hidden by start time' => [$hide, [$current], ['starttime' => self::NOW + 500], 'overlay-scheduled'];
        yield 'planned end time' => [$hide, [$current], ['endtime' => self::NOW + 500], self::HIDDEN_NOW];
        yield 'user group' => [$hide, [$future], ['fe_group' => '1'], self::CHANGE_PLANNED];
        yield 'user group without periods' => [$hide, [], ['fe_group' => '1'], 'overlay-restricted'];
    }

    #[Test]
    #[DataProvider('schedules')]
    public function overlayShowsTheStateOfTheSchedule(int $mode, array $periods, array $fields, ?string $expected): void
    {
        $this->insertRecord('pages', 10, $mode, $periods, ['pid' => 1, 'title' => 'Test', 'doktype' => 1] + $fields);

        // The page tree does not load the fields of the schedule
        self::assertSame($expected, $this->getOverlay(['uid' => 10, 'doktype' => 1] + $fields));
    }

    public static function descriptions(): iterable
    {
        $hide = VisibilitySchedule::MODE_HIDE;
        $showOnly = VisibilitySchedule::MODE_SHOW_ONLY;
        $from = self::NOW + 3600;
        $to = self::NOW + 7200;
        $text = ' by the visibility schedule';

        yield 'hide, past' => [$hide, [[self::NOW - 200, self::NOW - 100]], null];
        yield 'hide, current' => [$hide, [[self::NOW - 100, $to]], 'Hidden' . $text . ' until ' . self::formatDate($to)];
        yield 'hide, current, open end' => [$hide, [[self::NOW - 100, 0]], 'Hidden' . $text . ', no further period planned'];
        yield 'hide, future' => [$hide, [[$from, $to]], 'Will be hidden' . $text . ' from ' . self::formatDate($from) . ' to ' . self::formatDate($to)];
        yield 'hide, future, open end' => [$hide, [[$from, 0]], 'Will be hidden' . $text . ' from ' . self::formatDate($from)];
        yield 'show only, past' => [$showOnly, [[self::NOW - 200, self::NOW - 100]], 'Hidden' . $text . ', no further period planned'];
        yield 'show only, current' => [$showOnly, [[self::NOW - 100, $from]], 'Will be hidden' . $text . ' from ' . self::formatDate($from)];
        yield 'show only, future' => [$showOnly, [[$from, $to]], 'Hidden' . $text . ' until ' . self::formatDate($from)];
    }

    private static function formatDate(int $timestamp): string
    {
        // Default of TYPO3
        return date('Y-m-d H:i', $timestamp);
    }

    #[Test]
    #[DataProvider('descriptions')]
    public function tooltipsExplainTheSchedule(int $mode, array $periods, ?string $expected): void
    {
        $this->insertRecord('pages', 10, $mode, $periods, ['pid' => 1, 'title' => 'Test', 'doktype' => 1]);

        // Page tree
        $items = $this->get(TreeController::class)->fetchDataAction(
            $GLOBALS['TYPO3_REQUEST']->withQueryParams(['parent' => 1, 'depth' => 1])
        );
        $tooltips = array_column(json_decode((string)$items->getBody(), true), 'tooltip', 'identifier');
        self::assertSame('id=10 - Test' . ($expected === null ? '' : ' - ' . $expected), $tooltips['10'] ?? null);

        // Lists and page module
        $pageRenderer = $this->get(PageRenderer::class);
        $pageRenderer->getJavaScriptRenderer()->addGlobalAssignment(['TYPO3' => []]);
        $this->getOverlay(['uid' => 10, 'doktype' => 1, 'hidden' => 1]);
        $javaScript = json_encode($pageRenderer->getJavaScriptRenderer()->toArray(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        if ($expected === null) {
            self::assertStringNotContainsString('record-state.js', $javaScript);
        } else {
            self::assertStringContainsString('"args":["pages",10,{"tooltip":"' . $expected . '","label":"Visibility schedule"', $javaScript);
            // The summary is the same text without the reference to the schedule
            self::assertStringContainsString('"summary":"' . str_replace(' by the visibility schedule', '', $expected) . '"', $javaScript);
            self::assertStringContainsString('"isHidden":' . (str_starts_with($expected, 'Hidden') ? 'true' : 'false'), $javaScript);
        }
    }

    #[Test]
    public function tablesAreNotMixedUp(): void
    {
        $this->insertRecord('pages', 10, VisibilitySchedule::MODE_HIDE, [[self::NOW - 100, self::NOW + 100]], ['pid' => 1, 'doktype' => 1]);

        self::assertNull($this->getOverlay(['uid' => 10, 'CType' => 'text'], 'tt_content'));
        self::assertNull($this->getOverlay(['uid' => 10], 'sys_category'));
        self::assertNull($this->getOverlay([]));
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

    #[Test]
    public function savingAScheduleUpdatesIconAndPageTree(): void
    {
        self::assertNull($this->getOverlay(['uid' => 2, 'doktype' => 1]));

        $dataHandler = $this->process([
            'pages' => [2 => [VisibilitySchedule::FIELD_PERIODS => 'NEW1']],
            VisibilitySchedule::PERIOD_TABLE => ['NEW1' => ['pid' => 2, 'date_from' => self::NOW - 100, 'date_to' => self::NOW + 100]],
        ]);
        self::assertTrue($dataHandler->pagetreeNeedsRefresh);
        self::assertSame(self::HIDDEN_NOW, $this->getOverlay(['uid' => 2, 'doktype' => 1]));

        $period = (int)$dataHandler->substNEWwithIDs['NEW1'];
        $dataHandler = $this->process([VisibilitySchedule::PERIOD_TABLE => [$period => ['date_from' => self::NOW + 50]]]);
        self::assertTrue($dataHandler->pagetreeNeedsRefresh);
        self::assertSame(self::CHANGE_PLANNED, $this->getOverlay(['uid' => 2, 'doktype' => 1]));

        $dataHandler = $this->process([], [VisibilitySchedule::PERIOD_TABLE => [$period => ['delete' => 1]]]);
        self::assertTrue($dataHandler->pagetreeNeedsRefresh);
        self::assertNull($this->getOverlay(['uid' => 2, 'doktype' => 1]));
    }
}

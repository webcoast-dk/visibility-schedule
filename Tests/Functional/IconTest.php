<?php

declare(strict_types=1);

namespace WEBcoast\VisibilitySchedule\Tests\Functional;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Core\Imaging\IconFactory;
use TYPO3\CMS\Core\Imaging\IconSize;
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

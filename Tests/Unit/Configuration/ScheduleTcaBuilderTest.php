<?php

declare(strict_types=1);

namespace WEBcoast\VisibilitySchedule\Tests\Unit\Configuration;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;
use WEBcoast\VisibilitySchedule\Configuration\ScheduleTcaBuilder;
use WEBcoast\VisibilitySchedule\VisibilitySchedule;

final class ScheduleTcaBuilderTest extends UnitTestCase
{
    private const TAB = '--div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:access';

    #[Test]
    public function tablesWithoutEnableColumnAreNotChanged(): void
    {
        $tca = ['tx_table' => ['ctrl' => ['enablecolumns' => ['disabled' => 'hidden']], 'types' => ['0' => ['showitem' => 'title']]]];

        self::assertSame($tca, (new ScheduleTcaBuilder())->build($tca));
    }

    public static function positions(): iterable
    {
        yield 'after the access palette' => [
            'title, --div--;x:access, --palette--;;hidden, --palette--;;access, --div--;Notes, note',
            'title, --div--;x:access, --palette--;;hidden, --palette--;;access, --palette--;;visibility_schedule, --div--;Notes, note',
        ];
        yield 'end of the access tab without palette' => [
            'title, --div--;x:access, hidden, starttime, endtime, editlock, --div--;Notes, note',
            'title, --div--;x:access, hidden, starttime, endtime, editlock, --palette--;;visibility_schedule, --div--;Notes, note',
        ];
        yield 'end of the tab with the access fields' => [
            'title, --div--;Publishing, starttime, note, --div--;Notes, text',
            'title, --div--;Publishing, starttime, note, --palette--;;visibility_schedule, --div--;Notes, text',
        ];
        yield 'new access tab' => [
            'title, hidden',
            'title, hidden, ' . self::TAB . ', --palette--;;visibility_schedule',
        ];
        yield 'already added' => [
            '--palette--;;visibility_schedule, title',
            '--palette--;;visibility_schedule, title',
        ];
    }

    #[Test]
    #[DataProvider('positions')]
    public function paletteIsAddedToTheRightPosition(string $showItem, string $expected): void
    {
        $tca = [
            'tx_table' => [
                'ctrl' => [
                    'enablecolumns' => [
                        'disabled' => 'hidden',
                        'starttime' => 'starttime',
                        'endtime' => 'endtime',
                        VisibilitySchedule::ENABLE_COLUMN => VisibilitySchedule::FIELD_PERIODS,
                    ],
                ],
                'palettes' => [
                    'hidden' => ['showitem' => 'hidden'],
                    'access' => ['showitem' => 'starttime;Start, endtime;End, --linebreak--, fe_group'],
                ],
                'types' => ['0' => ['showitem' => $showItem]],
            ],
        ];

        $result = (new ScheduleTcaBuilder())->build($tca)['tx_table'];

        self::assertSame($expected, $result['types']['0']['showitem']);
        self::assertSame($tca['tx_table']['palettes']['access'], $result['palettes']['access']);
        self::assertArrayHasKey(VisibilitySchedule::FIELD_MODE, $result['columns']);
        self::assertArrayHasKey(VisibilitySchedule::FIELD_PERIODS, $result['columns']);
    }
}

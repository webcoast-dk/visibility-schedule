<?php

declare(strict_types=1);

namespace WEBcoast\VisibilitySchedule\Tests\Unit\Domain;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;
use WEBcoast\VisibilitySchedule\Domain\Period;
use WEBcoast\VisibilitySchedule\Domain\Schedule;
use WEBcoast\VisibilitySchedule\VisibilitySchedule;

final class ScheduleTest extends UnitTestCase
{
    public static function periods(): iterable
    {
        yield 'before' => [100, 200, 99, false];
        yield 'at the start' => [100, 200, 100, true];
        yield 'inside' => [100, 200, 150, true];
        yield 'last second' => [100, 200, 199, true];
        yield 'at the end' => [100, 200, 200, false];
        yield 'open start' => [0, 200, 1, true];
        yield 'open end' => [100, 0, 999, true];
        yield 'open end, before' => [100, 0, 99, false];
        yield 'unlimited' => [0, 0, 150, true];
        yield 'reversed' => [200, 100, 150, false];
        yield 'without duration' => [100, 100, 100, false];
    }

    #[Test]
    #[DataProvider('periods')]
    public function modesAreOpposite(int $from, int $to, int $timestamp, bool $isActive): void
    {
        $periods = [new Period($from, $to)];

        self::assertSame(!$isActive, (new Schedule(VisibilitySchedule::MODE_HIDE, $periods))->isVisible($timestamp));
        self::assertSame($isActive, (new Schedule(VisibilitySchedule::MODE_SHOW_ONLY, $periods))->isVisible($timestamp));
    }

    #[Test]
    public function schedulesWithoutPeriodsHaveNoEffect(): void
    {
        self::assertTrue((new Schedule(VisibilitySchedule::MODE_HIDE))->isVisible(100));
        self::assertTrue((new Schedule(VisibilitySchedule::MODE_SHOW_ONLY))->isVisible(100));
    }

    public static function nextChanges(): iterable
    {
        yield 'no periods' => [[], 100, null];
        yield 'before' => [[[200, 300]], 100, 200];
        yield 'inside' => [[[200, 300]], 200, 300];
        yield 'after' => [[[200, 300]], 300, null];
        yield 'open end' => [[[200, 0]], 250, null];
        yield 'following periods' => [[[200, 300], [300, 400]], 250, 400];
        yield 'overlapping periods, unsorted' => [[[250, 500], [200, 300]], 210, 500];
        yield 'period without effect' => [[[300, 200]], 100, null];
    }

    #[Test]
    #[DataProvider('nextChanges')]
    public function nextChangeIsTheNextTimeTheVisibilityChanges(array $periods, int $timestamp, ?int $expected): void
    {
        $periods = array_map(static fn(array $period): Period => new Period(...$period), $periods);

        self::assertSame($expected, (new Schedule(VisibilitySchedule::MODE_HIDE, $periods))->getNextChange($timestamp));
        self::assertSame($expected, (new Schedule(VisibilitySchedule::MODE_SHOW_ONLY, $periods))->getNextChange($timestamp));
    }

    public static function overlaps(): iterable
    {
        yield 'separate' => [[100, 200], [300, 400], false];
        yield 'touching' => [[100, 200], [200, 300], false];
        yield 'partly' => [[100, 200], [199, 300], true];
        yield 'contained' => [[100, 400], [200, 300], true];
        yield 'identical' => [[100, 200], [100, 200], true];
        yield 'open end' => [[100, 0], [500, 600], true];
        yield 'open end after' => [[100, 200], [200, 0], false];
        yield 'open start' => [[0, 200], [100, 300], true];
        yield 'empty period' => [[300, 100], [100, 400], false];
    }

    #[Test]
    #[DataProvider('overlaps')]
    public function overlappingPeriodsAreDetected(array $first, array $second, bool $expected): void
    {
        self::assertSame($expected, (new Period(...$first))->overlaps(new Period(...$second)));
        self::assertSame($expected, (new Period(...$second))->overlaps(new Period(...$first)));
    }
}

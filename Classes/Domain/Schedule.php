<?php

declare(strict_types=1);

namespace WEBcoast\VisibilitySchedule\Domain;

use WEBcoast\VisibilitySchedule\VisibilitySchedule;

/**
 * The mode and the periods of a record
 */
final readonly class Schedule
{
    /**
     * @param list<Period> $periods
     */
    public function __construct(
        public int $mode = VisibilitySchedule::MODE_HIDE,
        public array $periods = [],
    ) {}

    public function isVisible(int $timestamp): bool
    {
        if ($this->periods === []) {
            return true;
        }

        $isActive = false;
        foreach ($this->periods as $period) {
            $isActive = $isActive || $period->isActive($timestamp);
        }

        return $this->mode === VisibilitySchedule::MODE_SHOW_ONLY ? $isActive : !$isActive;
    }

    /**
     * Returns the next time, when the record appears or disappears. The start or end of a period
     * does not necessarily change the visibility, because periods can follow each other or overlap.
     */
    public function getNextChange(int $timestamp): ?int
    {
        $boundaries = array_filter(
            array_merge(array_column($this->periods, 'from'), array_column($this->periods, 'to')),
            static fn(int $boundary): bool => $boundary > $timestamp
        );
        sort($boundaries);
        foreach ($boundaries as $boundary) {
            if ($this->isVisible($boundary) !== $this->isVisible($timestamp)) {
                return $boundary;
            }
        }

        return null;
    }
}

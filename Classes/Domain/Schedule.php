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
}

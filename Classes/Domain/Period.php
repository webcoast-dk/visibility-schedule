<?php

declare(strict_types=1);

namespace WEBcoast\VisibilitySchedule\Domain;

/**
 * A date range. The start is included, the end is not. 0 means, that the period is open to this side.
 */
final readonly class Period
{
    public function __construct(
        public int $from,
        public int $to,
    ) {}

    public function isActive(int $timestamp): bool
    {
        return $this->from <= $timestamp && ($this->to === 0 || $this->to > $timestamp);
    }

    public function isUnlimited(): bool
    {
        return $this->from === 0 && $this->to === 0;
    }

    /**
     * A period, that ends before or when it starts, is never active
     */
    public function isEmpty(): bool
    {
        return $this->to !== 0 && $this->to <= $this->from;
    }

    public function overlaps(self $other): bool
    {
        return !$this->isEmpty()
            && !$other->isEmpty()
            && ($other->to === 0 || $this->from < $other->to)
            && ($this->to === 0 || $other->from < $this->to);
    }
}

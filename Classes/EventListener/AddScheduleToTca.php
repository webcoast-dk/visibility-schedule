<?php

declare(strict_types=1);

namespace WEBcoast\VisibilitySchedule\EventListener;

use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Configuration\Event\AfterTcaCompilationEvent;
use WEBcoast\VisibilitySchedule\Configuration\ScheduleTcaBuilder;

/**
 * Runs after all TCA overrides, so tables can be enabled by any extension regardless of the loading order
 */
#[AsEventListener(identifier: 'visibility-schedule/add-schedule-to-tca')]
final readonly class AddScheduleToTca
{
    public function __construct(private ScheduleTcaBuilder $scheduleTcaBuilder) {}

    public function __invoke(AfterTcaCompilationEvent $event): void
    {
        $event->setTca($this->scheduleTcaBuilder->build($event->getTca()));
    }
}

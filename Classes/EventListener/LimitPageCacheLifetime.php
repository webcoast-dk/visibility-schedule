<?php

declare(strict_types=1);

namespace WEBcoast\VisibilitySchedule\EventListener;

use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Frontend\Event\ModifyCacheLifetimeForPageEvent;
use WEBcoast\VisibilitySchedule\Domain\ScheduleRepository;

/**
 * Lets cached pages expire, when the next scheduled record appears or disappears.
 *
 * This includes records on other pages, because they can be part of menus, plugins or references.
 */
#[AsEventListener(identifier: 'visibility-schedule/limit-page-cache-lifetime')]
final readonly class LimitPageCacheLifetime
{
    public function __construct(private ScheduleRepository $scheduleRepository) {}

    public function __invoke(ModifyCacheLifetimeForPageEvent $event): void
    {
        $timestamp = (int)$event->getContext()->getPropertyFromAspect('date', 'timestamp', 0);
        $nextChange = $this->scheduleRepository->findNextChange($timestamp);
        if ($nextChange !== null) {
            $event->setCacheLifetime(min($event->getCacheLifetime(), $nextChange - $timestamp));
        }
    }
}

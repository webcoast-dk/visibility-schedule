<?php

declare(strict_types=1);

namespace WEBcoast\VisibilitySchedule\EventListener;

use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Domain\Access\RecordAccessGrantedEvent;
use WEBcoast\VisibilitySchedule\Context\SchedulePreviewAspect;
use WEBcoast\VisibilitySchedule\Domain\ScheduleRepository;
use WEBcoast\VisibilitySchedule\VisibilitySchedule;

/**
 * Applies the schedule to records, which are checked after loading, e.g. pages with "extend to subpages"
 */
#[AsEventListener(identifier: 'visibility-schedule/check-schedule-on-record-access')]
final readonly class CheckScheduleOnRecordAccess
{
    public function __construct(private ScheduleRepository $scheduleRepository) {}

    public function __invoke(RecordAccessGrantedEvent $event): void
    {
        $context = $event->getContext();
        if (!VisibilitySchedule::isEnabled($event->getTable())
            || $context->getPropertyFromAspect('visibility', 'includeScheduledRecords', false)
            || $context->getPropertyFromAspect('workspace', 'id', 0) !== 0
            || ($event->getTable() === 'pages'
                && SchedulePreviewAspect::fromContext($context)->includesPage((int)($event->getRecord()['uid'] ?? 0)))
        ) {
            return;
        }

        $schedule = $this->scheduleRepository->findForRecord($event->getTable(), $event->getRecord());
        if (!$schedule->isVisible((int)$context->getPropertyFromAspect('date', 'accessTime', 0))) {
            // Never grant access here, because this would skip the checks of TYPO3
            $event->setAccessGranted(false);
        }
    }
}

<?php

declare(strict_types=1);

namespace WEBcoast\VisibilitySchedule\EventListener;

use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Imaging\Event\ModifyRecordOverlayIconIdentifierEvent;
use WEBcoast\VisibilitySchedule\Backend\ScheduleOverview;
use WEBcoast\VisibilitySchedule\VisibilitySchedule;

/**
 * Shows the state of the schedule in record icons, with the same overlays as for the start and end time
 */
#[AsEventListener(identifier: 'visibility-schedule/add-schedule-to-record-icon')]
final readonly class AddScheduleToRecordIcon
{
    private const OVERLAY_HIDDEN_NOW = 'overlay-endtime';
    private const OVERLAY_CHANGE_PLANNED = 'overlay-scheduled';

    public function __construct(private ScheduleOverview $scheduleOverview) {}

    public function __invoke(ModifyRecordOverlayIconIdentifierEvent $event): void
    {
        $uid = (int)($event->getRow()['uid'] ?? 0);
        $status = $event->getStatus();
        if ($uid === 0
            || !VisibilitySchedule::isEnabled($event->getTable())
            // The record is not visible for another reason, which is already shown
            || $status['deleted'] || $status['hidden'] || $status['starttime'] || $status['endtime']
        ) {
            return;
        }

        $now = (int)$GLOBALS['EXEC_TIME'];
        $schedule = $this->scheduleOverview->get($event->getTable(), $uid);
        if ($schedule === null) {
            return;
        }
        if (!$schedule->isVisible($now)) {
            $event->setOverlayIconIdentifier(self::OVERLAY_HIDDEN_NOW);
        } elseif ($schedule->getNextChange($now) !== null) {
            $event->setOverlayIconIdentifier(self::OVERLAY_CHANGE_PLANNED);
        }
    }
}

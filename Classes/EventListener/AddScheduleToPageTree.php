<?php

declare(strict_types=1);

namespace WEBcoast\VisibilitySchedule\EventListener;

use TYPO3\CMS\Backend\Controller\Event\AfterPageTreeItemsPreparedEvent;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use WEBcoast\VisibilitySchedule\Backend\ScheduleDescription;
use WEBcoast\VisibilitySchedule\Backend\ScheduleOverview;
use WEBcoast\VisibilitySchedule\VisibilitySchedule;

/**
 * Explains the schedule in the tooltips of the page tree
 */
#[AsEventListener(identifier: 'visibility-schedule/add-schedule-to-page-tree')]
final readonly class AddScheduleToPageTree
{
    public function __construct(
        private ScheduleOverview $scheduleOverview,
        private ScheduleDescription $scheduleDescription,
    ) {}

    public function __invoke(AfterPageTreeItemsPreparedEvent $event): void
    {
        if (!VisibilitySchedule::isEnabled('pages')) {
            return;
        }

        $items = $event->getItems();
        foreach ($items as &$item) {
            $schedule = $this->scheduleOverview->get('pages', (int)($item['_page']['uid'] ?? 0));
            $description = $schedule === null
                ? null
                : $this->scheduleDescription->describe($schedule, (int)$GLOBALS['EXEC_TIME']);
            if ($description !== null) {
                $item['tooltip'] = ($item['tooltip'] ?? '') . ' - ' . $description;
            }
        }
        unset($item);
        $event->setItems($items);
    }
}

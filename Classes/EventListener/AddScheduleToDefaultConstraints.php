<?php

declare(strict_types=1);

namespace WEBcoast\VisibilitySchedule\EventListener;

use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Domain\Event\ModifyDefaultConstraintsForDatabaseQueryEvent;
use WEBcoast\VisibilitySchedule\Database\ScheduleConstraint;
use WEBcoast\VisibilitySchedule\VisibilitySchedule;

/**
 * Applies the schedule to CONTENT, RECORDS, menus and Extbase queries in the frontend
 */
#[AsEventListener(identifier: 'visibility-schedule/add-schedule-to-default-constraints')]
final readonly class AddScheduleToDefaultConstraints
{
    public function __construct(private ScheduleConstraint $scheduleConstraint) {}

    public function __invoke(ModifyDefaultConstraintsForDatabaseQueryEvent $event): void
    {
        if (in_array(VisibilitySchedule::ENABLE_COLUMN, $event->getEnableFieldsToIgnore(), true)) {
            return;
        }
        $constraint = $this->scheduleConstraint->build(
            $event->getTable(),
            $event->getTableAlias(),
            $event->getExpressionBuilder(),
            $event->getContext()
        );
        if ($constraint !== null) {
            $event->setConstraints([...$event->getConstraints(), VisibilitySchedule::ENABLE_COLUMN => $constraint]);
        }
    }
}

<?php

declare(strict_types=1);

namespace WEBcoast\VisibilitySchedule\EventListener;

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Http\ApplicationType;
use TYPO3\CMS\Core\Imaging\Event\ModifyRecordOverlayIconIdentifierEvent;
use TYPO3\CMS\Core\Information\Typo3Version;
use TYPO3\CMS\Core\Page\JavaScriptModuleInstruction;
use TYPO3\CMS\Core\Page\PageRenderer;
use WEBcoast\VisibilitySchedule\Backend\ScheduleDescription;
use WEBcoast\VisibilitySchedule\Backend\ScheduleOverview;
use WEBcoast\VisibilitySchedule\Domain\Schedule;
use WEBcoast\VisibilitySchedule\VisibilitySchedule;

/**
 * Shows the state of the schedule in record icons, with the same overlays as for the start and end time
 */
#[AsEventListener(identifier: 'visibility-schedule/add-schedule-to-record-icon')]
final readonly class AddScheduleToRecordIcon
{
    private const OVERLAY_HIDDEN_NOW = 'overlay-endtime';
    private const OVERLAY_CHANGE_PLANNED = 'overlay-scheduled';

    public function __construct(
        private ScheduleOverview $scheduleOverview,
        private ScheduleDescription $scheduleDescription,
        private PageRenderer $pageRenderer,
    ) {}

    public function __invoke(ModifyRecordOverlayIconIdentifierEvent $event): void
    {
        $uid = (int)($event->getRow()['uid'] ?? 0);
        if ($uid === 0 || !VisibilitySchedule::isEnabled($event->getTable())) {
            return;
        }
        $schedule = $this->scheduleOverview->get($event->getTable(), $uid);
        if ($schedule === null) {
            return;
        }

        $now = (int)$GLOBALS['EXEC_TIME'];
        $this->addDescription($event->getTable(), $uid, $schedule, $now);

        $status = $event->getStatus();
        if ($status['deleted'] || $status['hidden'] || $status['starttime'] || $status['endtime']) {
            // The record is not visible for another reason, which is already shown
            return;
        }
        if (!$schedule->isVisible($now)) {
            $event->setOverlayIconIdentifier(self::OVERLAY_HIDDEN_NOW);
        } elseif ($schedule->getNextChange($now) !== null) {
            $event->setOverlayIconIdentifier(self::OVERLAY_CHANGE_PLANNED);
        }
    }

    /**
     * TYPO3 provides no event for the tooltips in lists and in the page module, for the footer of content
     * elements and for their state, so they are extended by JavaScript
     */
    private function addDescription(string $table, int $uid, Schedule $schedule, int $now): void
    {
        $request = $GLOBALS['TYPO3_REQUEST'] ?? null;
        $description = $this->scheduleDescription->describe($schedule, $now);
        if ($description === null
            || !$request instanceof ServerRequestInterface
            || !ApplicationType::fromRequest($request)->isBackend()
        ) {
            return;
        }

        $this->pageRenderer->getJavaScriptRenderer()->addJavaScriptModuleInstruction(
            JavaScriptModuleInstruction::create('@webcoast/visibility-schedule/record-state.js')->invoke('add', $table, $uid, [
                'tooltip' => $description,
                'label' => $this->scheduleDescription->getLabel(),
                'summary' => $this->scheduleDescription->summarize($schedule, $now),
                'isHidden' => !$schedule->isVisible($now),
                // TYPO3 14 renders the labels in the footer as "Label: Value"
                'hasBoldLabel' => (new Typo3Version())->getMajorVersion() < 14,
            ])
        );
    }
}

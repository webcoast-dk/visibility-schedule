<?php

declare(strict_types=1);

namespace WEBcoast\VisibilitySchedule\EventListener;

use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Context\VisibilityAspect;
use TYPO3\CMS\Core\Domain\Access\RecordAccessVoter;
use TYPO3\CMS\Core\Domain\Event\BeforePageIsRetrievedEvent;
use TYPO3\CMS\Core\Domain\Page;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use WEBcoast\VisibilitySchedule\Context\SchedulePreviewAspect;

/**
 * Loads the previewed page.
 *
 * TYPO3 builds and caches the constraints for pages, before the requested page is known. That is why
 * the previewed page can not be excluded from the constraints and has to be loaded separately.
 */
#[AsEventListener(identifier: 'visibility-schedule/retrieve-previewed-page')]
final readonly class RetrievePreviewedPage
{
    public function __construct(private RecordAccessVoter $recordAccessVoter) {}

    public function __invoke(BeforePageIsRetrievedEvent $event): void
    {
        $context = $event->getContext();
        $visibility = $context->getAspect('visibility');
        if ($event->hasPage()
            || !$visibility instanceof VisibilityAspect
            // This is also the case for the query below
            || $visibility->includeScheduledRecords()
            || !SchedulePreviewAspect::fromContext($context)->includesPage($event->getPageId())
        ) {
            return;
        }

        $previewContext = clone $context;
        $previewContext->setAspect('visibility', new VisibilityAspect(
            $visibility->includeHiddenPages(),
            $visibility->includeHiddenContent(),
            $visibility->includeDeletedRecords(),
            true
        ));
        $page = GeneralUtility::makeInstance(PageRepository::class, $previewContext)
            ->getPage($event->getPageId(), $event->isGroupAccessCheckSkipped());

        // The query ignores the start and end time as well, so they have to be checked here.
        // User groups have already been checked, if necessary.
        if ($page !== [] && $this->recordAccessVoter->accessGranted('pages', ['fe_group' => ''] + $page, $context)) {
            $event->setPage(new Page($page));
        }
    }
}

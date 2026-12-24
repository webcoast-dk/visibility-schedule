<?php

declare(strict_types=1);

namespace WEBcoast\VisibilitySchedule\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Routing\PageArguments;
use TYPO3\CMS\Core\Type\Bitmask\Permission;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\RootlineUtility;
use TYPO3\CMS\Frontend\Aspect\PreviewAspect;
use WEBcoast\VisibilitySchedule\Context\SchedulePreviewAspect;
use WEBcoast\VisibilitySchedule\Domain\ScheduleRepository;
use WEBcoast\VisibilitySchedule\VisibilitySchedule;

/**
 * Shows pages, which are hidden by their schedule, as a preview to backend users.
 *
 * This only affects the requested page. Menus and content still respect the schedule.
 */
final readonly class PreviewScheduledPage implements MiddlewareInterface
{
    public function __construct(
        private Context $context,
        private ConnectionPool $connectionPool,
        private ScheduleRepository $scheduleRepository,
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $pageArguments = $request->getAttribute('routing');
        $backendUser = $GLOBALS['BE_USER'] ?? null;
        if ($pageArguments instanceof PageArguments
            && $backendUser instanceof BackendUserAuthentication
            && VisibilitySchedule::isEnabled('pages')
            && $this->context->getPropertyFromAspect('backend.user', 'isLoggedIn', false)
            && $this->context->getPropertyFromAspect('workspace', 'id', 0) === 0
            && !$this->context->getPropertyFromAspect('visibility', 'includeScheduledRecords', false)
        ) {
            $this->enablePreview($pageArguments->getPageId(), $backendUser);
        }

        return $handler->handle($request);
    }

    private function enablePreview(int $pageId, BackendUserAuthentication $backendUser): void
    {
        $page = $this->findPages('uid', $pageId)[0] ?? null;
        if ($page === null) {
            return;
        }
        $hiddenPageIds = array_values(array_filter(
            [$pageId, ...$this->findParentsExtendedToSubpages($pageId)],
            $this->isHidden(...)
        ));
        if ($hiddenPageIds === [] || !$backendUser->doesUserHaveAccess($page, Permission::PAGE_SHOW)) {
            return;
        }

        $this->context->setAspect(SchedulePreviewAspect::NAME, new SchedulePreviewAspect(
            $hiddenPageIds,
            array_map(intval(...), array_column($this->findPages('l10n_parent', $pageId), 'uid'))
        ));
        // Disables the page cache, so visitors never see the preview
        $this->context->setAspect('frontend.preview', new PreviewAspect(true));
    }

    private function isHidden(int $pageId): bool
    {
        return !$this->scheduleRepository->findForRecord('pages', ['uid' => $pageId])
            ->isVisible((int)$this->context->getPropertyFromAspect('date', 'accessTime', 0));
    }

    /**
     * @return list<int>
     */
    private function findParentsExtendedToSubpages(int $pageId): array
    {
        try {
            $rootLine = GeneralUtility::makeInstance(RootlineUtility::class, $pageId, '', $this->context)->get();
        } catch (\RuntimeException) {
            // TYPO3 handles broken root lines later
            return [];
        }
        $parents = array_filter(
            $rootLine,
            static fn(array $page): bool => (int)$page['uid'] !== $pageId && ($page['extendToSubpages'] ?? false)
        );

        return array_map(intval(...), array_values(array_column($parents, 'uid')));
    }

    private function findPages(string $field, int $value): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('pages');
        $queryBuilder->getRestrictions()->removeAll();

        return $queryBuilder
            ->select('*')
            ->from('pages')
            ->where(
                $queryBuilder->expr()->eq($field, $queryBuilder->createNamedParameter($value, Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('deleted', 0),
                $queryBuilder->expr()->eq('t3ver_wsid', 0),
            )
            ->executeQuery()
            ->fetchAllAssociative();
    }
}

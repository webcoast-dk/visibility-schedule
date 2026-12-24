<?php

declare(strict_types=1);

namespace WEBcoast\VisibilitySchedule\Context;

use TYPO3\CMS\Core\Context\AspectInterface;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\Exception\AspectPropertyNotFoundException;

/**
 * Contains the pages, which are shown to a backend user, although they are hidden by their schedule
 */
final readonly class SchedulePreviewAspect implements AspectInterface
{
    public const NAME = 'visibility_schedule.preview';

    /**
     * @param list<int> $pageIds The requested page and its parent pages
     * @param list<int> $translationIds
     */
    public function __construct(
        private array $pageIds = [],
        private array $translationIds = [],
    ) {}

    public static function fromContext(Context $context): self
    {
        $aspect = $context->hasAspect(self::NAME) ? $context->getAspect(self::NAME) : null;

        return $aspect instanceof self ? $aspect : new self();
    }

    public function get(string $name): array
    {
        return match ($name) {
            'pageIds' => $this->pageIds,
            'translationIds' => $this->translationIds,
            default => throw new AspectPropertyNotFoundException('Property "' . $name . '" not found in Aspect "' . self::class . '".', 1798149600),
        };
    }

    public function isActive(): bool
    {
        return $this->pageIds !== [];
    }

    public function includesPage(int $pageId): bool
    {
        return in_array($pageId, $this->pageIds, true) || in_array($pageId, $this->translationIds, true);
    }
}

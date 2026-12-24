<?php

declare(strict_types=1);

namespace WEBcoast\VisibilitySchedule\Backend;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use TYPO3\CMS\Core\Cache\Frontend\FrontendInterface;
use WEBcoast\VisibilitySchedule\Domain\Schedule;
use WEBcoast\VisibilitySchedule\Domain\ScheduleRepository;
use WEBcoast\VisibilitySchedule\VisibilitySchedule;

/**
 * Provides the schedules for record icons.
 *
 * The page tree and lists render many icons and do not load the fields of the schedule.
 * That is why all schedules of a table are loaded once per request.
 */
final readonly class ScheduleOverview
{
    private const CACHE_IDENTIFIER = 'visibility_schedule_overview_';

    public function __construct(
        private ScheduleRepository $scheduleRepository,
        #[Autowire(service: 'cache.runtime')]
        private FrontendInterface $runtimeCache,
    ) {}

    public function get(string $table, int $uid): ?Schedule
    {
        $schedules = $this->runtimeCache->get(self::CACHE_IDENTIFIER . $table);
        if (!is_array($schedules)) {
            $schedules = $this->scheduleRepository->findAllForTable($table);
            $this->runtimeCache->set(self::CACHE_IDENTIFIER . $table, $schedules);
        }

        return $schedules[$uid] ?? null;
    }

    public function reset(): void
    {
        foreach (VisibilitySchedule::getEnabledTables() as $table) {
            $this->runtimeCache->remove(self::CACHE_IDENTIFIER . $table);
        }
    }
}

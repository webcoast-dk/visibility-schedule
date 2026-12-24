<?php

declare(strict_types=1);

namespace WEBcoast\VisibilitySchedule\Backend;

use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use WEBcoast\VisibilitySchedule\VisibilitySchedule;

/**
 * Updates the icons in the page tree, when a schedule has been changed
 */
#[Autoconfigure(public: true)]
final readonly class DataHandlerHook
{
    public function __construct(private ScheduleOverview $scheduleOverview) {}

    public function processDatamap_afterDatabaseOperations(string $status, string $table, string|int $id, array $fieldArray, DataHandler $dataHandler): void
    {
        $fields = $table === VisibilitySchedule::PERIOD_TABLE
            ? ['date_from', 'date_to']
            : [VisibilitySchedule::FIELD_MODE, VisibilitySchedule::FIELD_PERIODS];
        if (array_intersect($fields, array_keys($fieldArray)) !== []) {
            $this->refresh($table, $dataHandler);
        }
    }

    public function processCmdmap_postProcess(string $command, string $table, string|int $id, mixed $value, DataHandler $dataHandler): void
    {
        if ($table === VisibilitySchedule::PERIOD_TABLE) {
            $this->refresh($table, $dataHandler);
        }
    }

    private function refresh(string $table, DataHandler $dataHandler): void
    {
        $this->scheduleOverview->reset();
        if (in_array($table, ['pages', VisibilitySchedule::PERIOD_TABLE], true) && VisibilitySchedule::isEnabled('pages')) {
            $dataHandler->pagetreeNeedsRefresh = true;
        }
    }
}

<?php

declare(strict_types=1);

namespace WEBcoast\VisibilitySchedule\Tests\Functional;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Database\ConnectionPool;
use WEBcoast\VisibilitySchedule\VisibilitySchedule;

final class SchemaTest extends AbstractScheduleTestCase
{
    /**
     * @return string[]
     */
    private function getColumnNames(string $table): array
    {
        $columns = $this->get(ConnectionPool::class)->getConnectionForTable($table)->createSchemaManager()->listTableColumns($table);

        return array_values(array_map(static fn($column): string => $column->getName(), $columns));
    }

    #[Test]
    public function onlyEnabledTablesAreExtended(): void
    {
        $fields = [VisibilitySchedule::FIELD_MODE, VisibilitySchedule::FIELD_PERIODS];

        self::assertSame($fields, array_values(array_intersect($fields, $this->getColumnNames('tt_content'))));
        self::assertSame([], array_intersect($fields, $this->getColumnNames('sys_category')));
        self::assertArrayHasKey(VisibilitySchedule::FIELD_PERIODS, $GLOBALS['TCA']['tt_content']['columns']);
        self::assertArrayNotHasKey(VisibilitySchedule::FIELD_PERIODS, $GLOBALS['TCA']['sys_category']['columns']);
        self::assertArrayNotHasKey('tx_not_installed', $GLOBALS['TCA']);
    }

    #[Test]
    public function periodTableHasAllColumns(): void
    {
        $expected = ['date_from', 'date_to', 'record_table', 'record_uid'];

        self::assertSame([], array_diff($expected, $this->getColumnNames(VisibilitySchedule::PERIOD_TABLE)));
    }

    #[Test]
    public function paletteFollowsTheAccessPaletteInAllContentTypes(): void
    {
        $types = $GLOBALS['TCA']['tt_content']['types'];
        self::assertNotEmpty($types);
        foreach ($types as $type => $configuration) {
            self::assertMatchesRegularExpression(
                '/--palette--;[^;,]*;access,\s*--palette--;;visibility_schedule/',
                $configuration['showitem'],
                'Type ' . $type
            );
        }
    }
}

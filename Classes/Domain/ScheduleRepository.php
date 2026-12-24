<?php

declare(strict_types=1);

namespace WEBcoast\VisibilitySchedule\Domain;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use WEBcoast\VisibilitySchedule\VisibilitySchedule;

final readonly class ScheduleRepository
{
    public function __construct(private ConnectionPool $connectionPool) {}

    public function findForRecord(string $table, array $record): Schedule
    {
        $uid = (int)($record['uid'] ?? 0);
        if (!VisibilitySchedule::isEnabled($table) || $uid === 0) {
            return new Schedule();
        }
        if (($record[VisibilitySchedule::FIELD_PERIODS] ?? '') === '' || !isset($record[VisibilitySchedule::FIELD_MODE])) {
            // The record has not been loaded with all fields, or it is part of a root line. There, TYPO3 replaces
            // the number of periods by a list from the reference index, which is empty, if the index is outdated.
            // All restrictions must be removed, otherwise currently not visible records would not be found.
            $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
            $queryBuilder->getRestrictions()->removeAll();
            $record = $queryBuilder
                ->select(VisibilitySchedule::FIELD_PERIODS, VisibilitySchedule::FIELD_MODE)
                ->from($table)
                ->where($queryBuilder->expr()->eq('uid', $queryBuilder->createNamedParameter($uid, Connection::PARAM_INT)))
                ->executeQuery()
                ->fetchAssociative() ?: [];
        }
        if ((int)($record[VisibilitySchedule::FIELD_PERIODS] ?? 0) === 0) {
            return new Schedule();
        }

        $rows = $this->connectionPool->getConnectionForTable(VisibilitySchedule::PERIOD_TABLE)
            ->select(
                ['date_from', 'date_to'],
                VisibilitySchedule::PERIOD_TABLE,
                ['record_table' => $table, 'record_uid' => $uid, 'deleted' => 0],
                [],
                ['date_from' => 'ASC', 'date_to' => 'ASC']
            )
            ->fetchAllAssociative();

        return new Schedule(
            (int)$record[VisibilitySchedule::FIELD_MODE],
            array_map(static fn(array $row): Period => new Period((int)$row['date_from'], (int)$row['date_to']), $rows)
        );
    }

    /**
     * Loads the schedules of all records with one query
     *
     * @return array<int, Schedule> Schedules by the uid of the record. Records without periods are missing.
     */
    public function findAllForTable(string $table): array
    {
        if (!VisibilitySchedule::isEnabled($table)) {
            return [];
        }

        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(VisibilitySchedule::PERIOD_TABLE);
        $queryBuilder->getRestrictions()->removeAll();
        $result = $queryBuilder
            ->select('record.uid', 'record.' . VisibilitySchedule::FIELD_MODE, 'period.date_from', 'period.date_to')
            ->from(VisibilitySchedule::PERIOD_TABLE, 'period')
            ->join('period', $table, 'record', $queryBuilder->expr()->eq('record.uid', $queryBuilder->quoteIdentifier('period.record_uid')))
            ->where(
                $queryBuilder->expr()->eq('period.record_table', $queryBuilder->createNamedParameter($table)),
                $queryBuilder->expr()->eq('period.deleted', 0),
                $queryBuilder->expr()->eq('period.t3ver_wsid', 0),
                $queryBuilder->expr()->gt('record.' . VisibilitySchedule::FIELD_PERIODS, 0),
            )
            ->executeQuery();

        $modes = [];
        $periods = [];
        $schedules = [];
        while ($row = $result->fetchAssociative()) {
            $uid = (int)$row['uid'];
            $modes[$uid] = (int)$row[VisibilitySchedule::FIELD_MODE];
            $periods[$uid][] = new Period((int)$row['date_from'], (int)$row['date_to']);
        }

        foreach ($modes as $uid => $mode) {
            $schedules[$uid] = new Schedule($mode, $periods[$uid]);
        }

        return $schedules;
    }

    /**
     * Returns the next time, when any scheduled record appears or disappears
     */
    public function findNextChange(int $timestamp): ?int
    {
        $tables = VisibilitySchedule::getEnabledTables();
        if ($tables === []) {
            return null;
        }

        $next = null;
        foreach (['date_from', 'date_to'] as $field) {
            $queryBuilder = $this->connectionPool->getQueryBuilderForTable(VisibilitySchedule::PERIOD_TABLE);
            $queryBuilder->getRestrictions()->removeAll();
            $value = $queryBuilder
                ->selectLiteral($queryBuilder->expr()->min($field))
                ->from(VisibilitySchedule::PERIOD_TABLE)
                ->where(
                    $queryBuilder->expr()->gt($field, $queryBuilder->createNamedParameter($timestamp, Connection::PARAM_INT)),
                    $queryBuilder->expr()->in('record_table', $queryBuilder->createNamedParameter($tables, Connection::PARAM_STR_ARRAY)),
                    $queryBuilder->expr()->eq('deleted', 0),
                    $queryBuilder->expr()->eq('t3ver_wsid', 0),
                )
                ->executeQuery()
                ->fetchOne();
            if ($value) {
                $next = min($next ?? PHP_INT_MAX, (int)$value);
            }
        }

        return $next;
    }
}

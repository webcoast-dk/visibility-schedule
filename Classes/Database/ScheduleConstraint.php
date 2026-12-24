<?php

declare(strict_types=1);

namespace WEBcoast\VisibilitySchedule\Database;

use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Expression\CompositeExpression;
use TYPO3\CMS\Core\Database\Query\Expression\ExpressionBuilder;
use WEBcoast\VisibilitySchedule\Context\SchedulePreviewAspect;
use WEBcoast\VisibilitySchedule\VisibilitySchedule;

/**
 * Builds the SQL condition, which only matches currently visible records
 */
final readonly class ScheduleConstraint
{
    private const ALIAS = 'visibility_period';

    public function __construct(private ConnectionPool $connectionPool) {}

    public function build(string $table, string $tableAlias, ExpressionBuilder $expressionBuilder, Context $context): ?CompositeExpression
    {
        if (!VisibilitySchedule::isEnabled($table)
            || $context->getPropertyFromAspect('visibility', 'includeScheduledRecords', false)
            // Like the other enable fields, the schedule is ignored in workspace previews
            || ($context->getPropertyFromAspect('workspace', 'id', 0) !== 0 && !empty($GLOBALS['TCA'][$table]['ctrl']['versioningWS']))
        ) {
            return null;
        }

        $activePeriod = $this->getActivePeriodQuery($table, $tableAlias, (int)$context->getPropertyFromAspect('date', 'accessTime', 0));
        $mode = $tableAlias . '.' . VisibilitySchedule::FIELD_MODE;

        // Translations of a previewed page are loaded with the restrictions of the query builder
        $previewedIds = $table === 'pages' ? SchedulePreviewAspect::fromContext($context)->get('translationIds') : [];

        return $expressionBuilder->or(
            $previewedIds === [] ? null : $expressionBuilder->in($tableAlias . '.uid', $previewedIds),
            // Most records have no periods, so the database does not need to evaluate the sub query
            $expressionBuilder->eq($tableAlias . '.' . VisibilitySchedule::FIELD_PERIODS, 0),
            $expressionBuilder->and(
                $expressionBuilder->neq($mode, VisibilitySchedule::MODE_SHOW_ONLY),
                'NOT EXISTS (' . $activePeriod . ')'
            ),
            $expressionBuilder->and(
                $expressionBuilder->eq($mode, VisibilitySchedule::MODE_SHOW_ONLY),
                'EXISTS (' . $activePeriod . ')'
            )
        );
    }

    /**
     * Contains no named parameters, because the condition becomes part of any other query
     */
    private function getActivePeriodQuery(string $table, string $tableAlias, int $timestamp): string
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(VisibilitySchedule::PERIOD_TABLE);
        $queryBuilder->getRestrictions()->removeAll();
        $expression = $queryBuilder->expr();

        return $queryBuilder
            ->selectLiteral('1')
            ->from(VisibilitySchedule::PERIOD_TABLE, self::ALIAS)
            ->where(
                $expression->eq(self::ALIAS . '.record_uid', $queryBuilder->quoteIdentifier($tableAlias . '.uid')),
                $expression->eq(self::ALIAS . '.record_table', $expression->literal($table)),
                $expression->eq(self::ALIAS . '.deleted', 0),
                $expression->eq(self::ALIAS . '.t3ver_wsid', 0),
                $expression->lte(self::ALIAS . '.date_from', $timestamp),
                $expression->or(
                    $expression->eq(self::ALIAS . '.date_to', 0),
                    $expression->gt(self::ALIAS . '.date_to', $timestamp)
                )
            )
            ->getSQL();
    }
}

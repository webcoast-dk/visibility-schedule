<?php

declare(strict_types=1);

namespace WEBcoast\VisibilitySchedule\Database\Query\Restriction;

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\Query\Expression\CompositeExpression;
use TYPO3\CMS\Core\Database\Query\Expression\ExpressionBuilder;
use TYPO3\CMS\Core\Database\Query\Restriction\QueryRestrictionInterface;
use TYPO3\CMS\Core\Http\ApplicationType;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use WEBcoast\VisibilitySchedule\Database\ScheduleConstraint;
use WEBcoast\VisibilitySchedule\VisibilitySchedule;

/**
 * Applies the schedule to all queries of the query builder in the frontend.
 *
 * The backend is excluded, because TYPO3 only removes its own time restrictions there.
 * Editors would no longer be able to find records, which are currently not visible.
 */
final class VisibilityScheduleRestriction implements QueryRestrictionInterface
{
    public function buildExpression(array $queriedTables, ExpressionBuilder $expressionBuilder): CompositeExpression
    {
        $constraints = [];
        $tables = array_filter($queriedTables, VisibilitySchedule::isEnabled(...));
        if ($tables !== [] && $this->isApplicable()) {
            $context = GeneralUtility::makeInstance(Context::class);
            $scheduleConstraint = GeneralUtility::makeInstance(ScheduleConstraint::class);
            foreach ($tables as $tableAlias => $table) {
                $constraints[] = $scheduleConstraint->build($table, (string)$tableAlias, $expressionBuilder, $context);
            }
        }

        return $expressionBuilder->and(...array_filter($constraints));
    }

    private function isApplicable(): bool
    {
        $request = $GLOBALS['TYPO3_REQUEST'] ?? null;
        if ($request instanceof ServerRequestInterface && $request->getAttribute('applicationType') !== null) {
            return ApplicationType::fromRequest($request)->isFrontend();
        }
        if (Environment::isCli()) {
            return (bool)($GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['visibility_schedule']['applyOnCli'] ?? false);
        }

        // The frontend sets the global request late, so queries of its middlewares end up here
        return true;
    }
}

<?php

declare(strict_types=1);

namespace WEBcoast\VisibilitySchedule\Tests\Functional;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Backend\Form\FormDataCompiler;
use TYPO3\CMS\Backend\Form\FormDataGroup\TcaDatabaseRecord;
use TYPO3\CMS\Backend\Form\NodeFactory;
use TYPO3\CMS\Backend\Routing\Route;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Messaging\FlashMessage;
use TYPO3\CMS\Core\Messaging\FlashMessageService;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;
use WEBcoast\VisibilitySchedule\VisibilitySchedule;

final class FormTest extends AbstractScheduleTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpBackend();
        $this->importCSVDataSet(__DIR__ . '/Fixtures/content.csv');
        $this->importCSVDataSet(__DIR__ . '/Fixtures/periods.csv');
    }

    #[Test]
    public function formContainsModeAndPeriodsAfterTheAccessFields(): void
    {
        $request = (new ServerRequest('https://example.com/typo3/record/edit'))
            ->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_BE)
            ->withAttribute('route', new Route('/record/edit', ['packageName' => 'typo3/cms-backend']))
            ->withAttribute('normalizedParams', NormalizedParams::createFromServerParams($_SERVER));
        $GLOBALS['TYPO3_REQUEST'] = $request;

        $formData = $this->get(FormDataCompiler::class)->compile([
            'request' => $request,
            'command' => 'edit',
            'tableName' => 'tt_content',
            'vanillaUid' => 1,
        ], $this->get(TcaDatabaseRecord::class));
        $formData['renderType'] = 'fullRecordContainer';
        $html = $this->get(NodeFactory::class)->create($formData)->render()['html'];

        $endTime = strpos($html, 'data[tt_content][1][endtime]');
        $mode = strpos($html, 'data[tt_content][1][' . VisibilitySchedule::FIELD_MODE . ']');
        self::assertNotFalse($endTime);
        self::assertNotFalse($mode);
        self::assertGreaterThan($endTime, $mode);
        self::assertStringContainsString('Hide during these periods', $html);
        self::assertStringContainsString('Show only during these periods', $html);
        self::assertStringContainsString($this->formatDate(1798153200) . ' – ' . $this->formatDate(1798326000), $html);
    }

    #[Test]
    public function openPeriodsHaveReadableTitles(): void
    {
        $table = VisibilitySchedule::PERIOD_TABLE;

        self::assertSame('From ' . $this->formatDate(1798153200), BackendUtility::getRecordTitle($table, ['uid' => 9, 'date_from' => 1798153200, 'date_to' => 0]));
        self::assertSame('Until ' . $this->formatDate(1798326000), BackendUtility::getRecordTitle($table, ['uid' => 9, 'date_from' => 0, 'date_to' => 1798326000]));
        self::assertSame('No dates set', BackendUtility::getRecordTitle($table, ['uid' => 9, 'date_from' => 0, 'date_to' => 0]));
    }

    /**
     * @return list<string>
     */
    private function getWarnings(array $periods): array
    {
        $this->insertRecord('tt_content', 50, VisibilitySchedule::MODE_HIDE, $periods, ['pid' => 2, 'CType' => 'text', 'header' => 'Test']);
        $request = (new ServerRequest('https://example.com/typo3/record/edit'))->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_BE);
        $GLOBALS['TYPO3_REQUEST'] = $request;
        $this->get(FormDataCompiler::class)->compile([
            'request' => $request,
            'command' => 'edit',
            'tableName' => 'tt_content',
            'vanillaUid' => 50,
        ], $this->get(TcaDatabaseRecord::class));

        $messages = $this->get(FlashMessageService::class)->getMessageQueueByIdentifier()->getAllMessagesAndFlush(ContextualFeedbackSeverity::WARNING);
        return array_values(array_map(static fn(FlashMessage $message): string => $message->getMessage(), $messages));
    }

    #[Test]
    public function validPeriodsShowNoWarning(): void
    {
        self::assertSame([], $this->getWarnings([[1000000, 2000000], [2000000, 3000000]]));
    }

    #[Test]
    public function issuesAreShownInOneWarning(): void
    {
        $label = fn(int $from, int $to): string => $this->formatDate($from) . ' – ' . $this->formatDate($to);
        $warnings = $this->getWarnings([[1000000, 2000000], [1500000, 3000000], [5000000, 4000000]]);

        self::assertCount(1, $warnings);
        self::assertStringContainsString('The periods "' . $label(1000000, 2000000) . '" and "' . $label(1500000, 3000000) . '" overlap.', $warnings[0]);
        self::assertStringContainsString('The period "' . $label(5000000, 4000000) . '" has no effect', $warnings[0]);
    }

    private function formatDate(int $timestamp): string
    {
        return date($GLOBALS['TYPO3_CONF_VARS']['SYS']['ddmmyy'] . ' ' . $GLOBALS['TYPO3_CONF_VARS']['SYS']['hhmm'], $timestamp);
    }
}

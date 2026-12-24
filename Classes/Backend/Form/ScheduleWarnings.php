<?php

declare(strict_types=1);

namespace WEBcoast\VisibilitySchedule\Backend\Form;

use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Backend\Form\FormDataProviderInterface;
use TYPO3\CMS\Core\Localization\LanguageService;
use TYPO3\CMS\Core\Messaging\FlashMessage;
use TYPO3\CMS\Core\Messaging\FlashMessageService;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;
use WEBcoast\VisibilitySchedule\Backend\ScheduleValidator;
use WEBcoast\VisibilitySchedule\Domain\ScheduleRepository;
use WEBcoast\VisibilitySchedule\VisibilitySchedule;

/**
 * Shows a warning above the form, if there is an issue with the periods of the record.
 *
 * This does not prevent saving, because all entered data would be lost.
 */
#[Autoconfigure(public: true)]
final readonly class ScheduleWarnings implements FormDataProviderInterface
{
    public function __construct(
        private ScheduleRepository $scheduleRepository,
        private ScheduleValidator $scheduleValidator,
        private FlashMessageService $flashMessageService,
    ) {}

    public function addData(array $result): array
    {
        if ($result['command'] !== 'edit'
            || $result['isInlineChild']
            // Editors without access to the field can not fix the issues
            || !isset($result['processedTca']['columns'][VisibilitySchedule::FIELD_PERIODS])
        ) {
            return $result;
        }

        $issues = $this->scheduleValidator->validate(
            $this->scheduleRepository->findForRecord($result['tableName'], ['uid' => $result['vanillaUid']])
        );
        if ($issues !== []) {
            $languageService = $GLOBALS['LANG'] ?? null;
            $title = $languageService instanceof LanguageService
                ? $languageService->sL('LLL:EXT:visibility_schedule/Resources/Private/Language/locallang_db.xlf:warning.title')
                : '';
            $this->flashMessageService->getMessageQueueByIdentifier()->enqueue(
                new FlashMessage(implode(' ', $issues), $title, ContextualFeedbackSeverity::WARNING)
            );
        }

        return $result;
    }
}

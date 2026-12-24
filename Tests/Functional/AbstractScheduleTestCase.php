<?php

declare(strict_types=1);

namespace WEBcoast\VisibilitySchedule\Tests\Functional;

use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

abstract class AbstractScheduleTestCase extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = ['typo3/cms-frontend'];

    protected array $testExtensionsToLoad = [
        'webcoast/visibility-schedule',
        __DIR__ . '/Fixtures/Extensions/test_schedule',
    ];

    protected function setUpBackend(): void
    {
        $this->importCSVDataSet(__DIR__ . '/Fixtures/base.csv');
        $backendUser = $this->setUpBackendUser(1);
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($backendUser);
    }
}

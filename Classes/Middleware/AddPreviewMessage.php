<?php

declare(strict_types=1);

namespace WEBcoast\VisibilitySchedule\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\TypoScript\FrontendTypoScript;
use WEBcoast\VisibilitySchedule\Context\SchedulePreviewAspect;

/**
 * Replaces the preview message of TYPO3 to explain, why the page is a preview
 */
final readonly class AddPreviewMessage implements MiddlewareInterface
{
    private const STYLE = 'position:fixed;top:15px;right:15px;max-width:320px;padding:8px 18px;background:#fff3cd;'
        . 'border:1px solid #ffeeba;border-radius:2px;color:#856404;font:bold 14px sans-serif;text-align:center;'
        . 'z-index:20000;user-select:none;pointer-events:none';

    public function __construct(
        private Context $context,
        private LanguageServiceFactory $languageServiceFactory,
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $typoScript = $request->getAttribute('frontend.typoscript');
        if ($typoScript instanceof FrontendTypoScript && SchedulePreviewAspect::fromContext($this->context)->isActive()) {
            $config = $typoScript->getConfigArray();
            // Keep the message of the integrator
            if (($config['message_preview'] ?? '') === '') {
                $config['message_preview'] = $this->render();
                $typoScript->setConfigArray($config);
            }
        }

        return $handler->handle($request);
    }

    private function render(): string
    {
        $label = $this->languageServiceFactory->createFromUserPreferences($GLOBALS['BE_USER'] ?? null)
            ->sL('LLL:EXT:visibility_schedule/Resources/Private/Language/locallang_db.xlf:preview.hidden');
        $date = date(
            $GLOBALS['TYPO3_CONF_VARS']['SYS']['ddmmyy'] . ' ' . $GLOBALS['TYPO3_CONF_VARS']['SYS']['hhmm'],
            (int)$this->context->getPropertyFromAspect('date', 'timestamp', 0)
        );

        return '<div id="typo3-preview-info" style="' . self::STYLE . '">' . htmlspecialchars(sprintf($label, $date)) . '</div>';
    }
}

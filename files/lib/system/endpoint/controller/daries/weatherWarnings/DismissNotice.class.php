<?php

namespace wcf\system\endpoint\controller\daries\weatherWarnings;

use Laminas\Diactoros\Response\JsonResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use wcf\http\Helper;
use wcf\system\endpoint\IController;
use wcf\system\endpoint\PostRequest;
use wcf\system\exception\IllegalLinkException;
use wcf\system\weather\warning\UserWeatherWarningHandler;

/**
 * Hides the weather warning notice of the current user until a new warning is added to it.
 *
 * @author Marco Daries, Alexander Langer (Source of ideas)
 * @copyright 2020-2026 Daries.info
 * @license Daries.info - Free License <https://daries.info/license/free.html>
 * @since 2.1.2
 */
#[PostRequest('/daries/weather-warnings/notice/dismiss')]
final class DismissNotice implements IController
{
    #[\Override]
    public function __invoke(ServerRequestInterface $request, array $variables): ResponseInterface
    {
        if (!MODULE_WEATHER_WARNING) {
            throw new IllegalLinkException();
        }

        $parameters = Helper::mapApiParameters($request, DismissNoticeParameters::class);

        UserWeatherWarningHandler::getInstance()->dismissNotice($parameters->fingerprints);

        return new JsonResponse([]);
    }
}

/** @internal */
final class DismissNoticeParameters
{
    public function __construct(
        /** @var list<non-empty-string> */
        public readonly array $fingerprints,
    ) {
    }
}

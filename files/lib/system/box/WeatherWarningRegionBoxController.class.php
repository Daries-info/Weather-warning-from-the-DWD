<?php

namespace wcf\system\box;

use wcf\data\box\Box;
use wcf\system\WCF;
use wcf\system\weather\warning\UserWeatherWarningHandler;
use wcf\system\weather\warning\WeatherWarningHandler;

/**
 * Box that shows the region warning weather information.
 *
 * @author Marco Daries, Alexander Langer (Source of ideas)
 * @copyright 2020-2026 Daries.info
 * @license Daries.info - Free License <https://daries.info/license/free.html>
 */
final class WeatherWarningRegionBoxController extends AbstractBoxController implements IConditionBoxController
{
    protected bool $showWithoutWarnings = true;

    #[\Override]
    protected function getAdditionalData(): array
    {
        return [
            'showWithoutWarnings' => $this->showWithoutWarnings,
        ];
    }

    #[\Override]
    public function getConditionDefinition(): string
    {
        return '';
    }

    #[\Override]
    public function getConditionObjectTypes(): array
    {
        return [];
    }

    #[\Override]
    public function getConditionsTemplate(): string
    {
        return WCF::getTPL()->render('wcf', 'boxWeatherWarningRegionConditions', [
            'showWithoutWarnings' => $this->showWithoutWarnings,
        ]);
    }

    #[\Override]
    protected function loadContent(): void
    {
        if (!MODULE_WEATHER_WARNING) {
            return;
        }

        $user = WCF::getUser();
        if (
            $user->userID
            && !$user->getUserOption('weatherWarningRegionEnable')
        ) {
            return;
        }

        $weatherWarningHandler = UserWeatherWarningHandler::getInstance();
        $region = $weatherWarningHandler->getRegion();
        if ($region === '' && !$user->userID) {
            return;
        }

        $warnings = $weatherWarningHandler->getWarnings();

        // Users without a region are still asked to set one in their profile.
        if ($warnings === [] && $region !== '' && !$this->showWithoutWarnings) {
            return;
        }

        $warningTime = WeatherWarningHandler::getInstance()->getWeatherWarningTime();

        $this->content = WCF::getTPL()->render(
            'wcf',
            'boxWeatherWarningRegion',
            [
                'region' => $region,
                'warnings' => $warnings,
                'warningTime' => $warningTime,
            ]
        );
    }

    #[\Override]
    public function readConditions(): void
    {
        $this->showWithoutWarnings = (int)($_POST['showWithoutWarnings'] ?? 0) === 1;
    }

    #[\Override]
    public function setBox(Box $box, bool $setConditionData = true): void
    {
        parent::setBox($box);

        if ($setConditionData) {
            $this->showWithoutWarnings = (int)($this->box->additionalData['showWithoutWarnings'] ?? 1) === 1;
        }
    }

    #[\Override]
    public function validateConditions(): void
    {
    }
}

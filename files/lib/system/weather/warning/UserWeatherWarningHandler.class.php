<?php

namespace wcf\system\weather\warning;

use wcf\data\weather\warning\WeatherWarning;
use wcf\system\event\EventHandler;
use wcf\system\SingletonFactory;
use wcf\system\WCF;

/**
 * Weather warning handler for the current user.
 *
 * @author Marco Daries, Alexander Langer (Source of ideas)
 * @copyright 2020-2026 Daries.info
 * @license Daries.info - Free License <https://daries.info/license/free.html>
 */
final class UserWeatherWarningHandler extends SingletonFactory
{
    /**
     * region
     */
    private string $region = '';

    /**
     * True if the region is taken from the profile of the user.
     */
    private bool $isUserRegion = false;

    /**
     * All weather warnings from DWD.
     *
     * @var array<string, WeatherWarning[]>
     */
    private array $warnings = [];

    /**
     * Returns the current region.
     */
    public function getRegion(): string
    {
        return $this->region;
    }

    /**
     * Returns the weather warnings for the current region.
     *
     * @return WeatherWarning[]
     */
    public function getWarnings(): array
    {
        return $this->warnings[$this->getRegion()] ?? [];
    }

    /**
     * Returns false if has no warnings.
     */
    public function hasWarnings(): bool
    {
        return $this->getWarnings() !== [];
    }

    /**
     * Returns the highest warning level of the current region that reaches the minimum warning level
     * of the notice, or 0 if there is none. A preliminary information counts as the warning it announces,
     * unless preliminary information is excluded from the notice.
     *
     * @since 2.1.2
     */
    public function getNoticeLevel(): int
    {
        $noticeLevel = 0;
        foreach ($this->getWarnings() as $warning) {
            if ($warning->isPreliminary() && !WEATHER_WARNING_NOTICE_PRELIMINARY) {
                continue;
            }

            $level = $warning->getSeverityLevel();
            if ($level >= (int)WEATHER_WARNING_NOTICE_MIN_LEVEL) {
                $noticeLevel = \max($noticeLevel, $level);
            }
        }

        return $noticeLevel;
    }

    #[\Override]
    protected function init(): void
    {
        if (!MODULE_WEATHER_WARNING) {
            return;
        }

        $this->warnings = WeatherWarningHandler::getInstance()->getWeatherWarning();

        $this->setRegion(WEATHER_WARNING_DEFAULT_REGION);

        $user = WCF::getUser();
        if ($user->userID) {
            $userRegion = $user->getUserOption('weatherWarningRegion');

            if ($userRegion !== null && $userRegion !== '') {
                $this->setRegion($userRegion);
                $this->isUserRegion = true;
            }
        }

        EventHandler::getInstance()->fireAction($this, 'init');
    }

    /**
     * Returns true if the region is not taken from the profile of the user, but set by the administrator.
     *
     * @since 2.1
     */
    public function isDefaultRegion(): bool
    {
        return !$this->isUserRegion;
    }

    /**
     * Sets the region
     */
    public function setRegion(string $region): void
    {
        $this->region = $region;
    }
}

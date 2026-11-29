<?php

namespace wcf\system\weather\warning;

use wcf\data\weather\warning\WeatherWarning;
use wcf\system\event\EventHandler;
use wcf\system\SingletonFactory;
use wcf\system\user\storage\UserStorageHandler;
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
     * Key of the fingerprints of the dismissed notice, in the user storage for users and in the session for guests.
     */
    private const DISMISSED_NOTICE_STORAGE_KEY = 'weatherWarningDismissedNotice';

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
     * Returns the highest warning level of the warnings shown in the notice, or 0 if there is none.
     *
     * @since 2.1.2
     */
    public function getNoticeLevel(): int
    {
        $noticeLevel = 0;
        foreach ($this->getNoticeWarnings() as $warning) {
            $noticeLevel = \max($noticeLevel, $warning->getSeverityLevel());
        }

        return $noticeLevel;
    }

    /**
     * Returns the fingerprints of the warnings shown in the notice.
     *
     * @return list<string>
     * @since 2.1.2
     */
    public function getNoticeFingerprints(): array
    {
        return \array_values(\array_unique(\array_map(
            static fn(WeatherWarning $warning): string => $warning->getFingerprint(),
            $this->getNoticeWarnings()
        )));
    }

    /**
     * Returns true if the notice has been dismissed and no warning has been added to it since.
     *
     * @since 2.1.2
     */
    public function isNoticeDismissed(): bool
    {
        $fingerprints = $this->getNoticeFingerprints();
        if ($fingerprints === []) {
            return false;
        }

        return \array_diff($fingerprints, $this->getDismissedNoticeFingerprints()) === [];
    }

    /**
     * Dismisses the notice for the warnings with the given fingerprints. Fingerprints of warnings
     * that are not shown in the notice are ignored, so that a warning added in the meantime is still shown.
     *
     * @param string[] $fingerprints
     * @since 2.1.2
     */
    public function dismissNotice(array $fingerprints): void
    {
        $value = \implode(',', \array_intersect($this->getNoticeFingerprints(), $fingerprints));

        $userID = WCF::getUser()->userID;
        if ($userID) {
            UserStorageHandler::getInstance()->update($userID, self::DISMISSED_NOTICE_STORAGE_KEY, $value);
        } else {
            WCF::getSession()->register(self::DISMISSED_NOTICE_STORAGE_KEY, $value);
        }
    }

    /**
     * @return list<string>
     */
    private function getDismissedNoticeFingerprints(): array
    {
        $value = WCF::getUser()->userID
            ? UserStorageHandler::getInstance()->getField(self::DISMISSED_NOTICE_STORAGE_KEY)
            : WCF::getSession()->getVar(self::DISMISSED_NOTICE_STORAGE_KEY);

        if (!\is_string($value) || $value === '') {
            return [];
        }

        return \explode(',', $value);
    }

    /**
     * Returns the warnings of the current region that reach the minimum warning level of the notice.
     * A preliminary information counts as the warning it announces, unless preliminary information
     * is excluded from the notice.
     *
     * @return WeatherWarning[]
     */
    private function getNoticeWarnings(): array
    {
        return \array_filter(
            $this->getWarnings(),
            static function (WeatherWarning $warning): bool {
                if ($warning->isPreliminary() && !WEATHER_WARNING_NOTICE_PRELIMINARY) {
                    return false;
                }

                return $warning->getSeverityLevel() >= (int)WEATHER_WARNING_NOTICE_MIN_LEVEL;
            }
        );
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

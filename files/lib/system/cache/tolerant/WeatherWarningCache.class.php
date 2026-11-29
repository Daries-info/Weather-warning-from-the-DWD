<?php

namespace wcf\system\cache\tolerant;

use GuzzleHttp\ClientInterface;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Promise\Utils;
use GuzzleHttp\Psr7\Request;
use Psr\Http\Message\ResponseInterface;
use wcf\data\box\BoxList;
use wcf\data\object\type\ObjectTypeCache;
use wcf\data\weather\warning\WeatherWarning;
use wcf\system\cache\tolerant\data\WeatherWarningCacheData;
use wcf\system\io\AtomicWriter;
use wcf\system\io\HttpFactory;
use wcf\util\FileUtil;

use function wcf\functions\exception\logThrowable;

/**
 * Tolerant cache implementation for DWD weather warnings, warning maps and fire indices.
 *
 * @author Marco Daries, Alexander Langer (Source of ideas)
 * @copyright 2020-2026 Daries.info
 * @license Daries.info - Free License <https://daries.info/license/free.html>
 * @since 2.0.1
 *
 * @extends AbstractTolerantCache<WeatherWarningCacheData>
 */
final class WeatherWarningCache extends AbstractTolerantCache
{
    /**
     * URL to the forest fire hazard index in Germany.
     */
    public const GERMANY_FORESTFIREHAZARDINDEXWBI_URL = 'https://www.dwd.de/DWD/warnungen/agrar/wbx/wbx_stationen.png';

    /**
     * URL to grassland fire index in Germany.
     */
    public const GERMANY_GRASSLANDFIREINDEX_URL = 'https://www.dwd.de/DWD/warnungen/agrar/glfi/glfi_stationen.png';

    /**
     * URL for regional weather warnings in Germany.
     */
    public const GERMANY_REGION_URL = 'https://www.dwd.de/DWD/warnungen/warnapp/json/warnings.json';

    /**
     * URLs for various warning cards in Germany.
     *
     * @var array<string, string>
     */
    public const GERMANY_MAP_URLS = [
        'blackIce' => 'https://www.dwd.de/DWD/warnungen/warnapp_gemeinden/json/warnungen_gemeinde_map_de_glatteis.png',
        'frost' => 'https://www.dwd.de/DWD/warnungen/warnapp_gemeinden/json/warnungen_gemeinde_map_de_frost.png',
        'fog' => 'https://www.dwd.de/DWD/warnungen/warnapp_gemeinden/json/warnungen_gemeinde_map_de_nebel.png',
        'heat' => 'https://www.dwd.de/DWD/warnungen/warnapp_gemeinden/json/warnungen_gemeinde_map_de_hitze.png',
        'map' => 'https://www.dwd.de/DWD/warnungen/warnapp_gemeinden/json/warnungen_gemeinde_map_de.png',
        'rain' => 'https://www.dwd.de/DWD/warnungen/warnapp_gemeinden/json/warnungen_gemeinde_map_de_regen.png',
        'snow' => 'https://www.dwd.de/DWD/warnungen/warnapp_gemeinden/json/warnungen_gemeinde_map_de_schnee.png',
        'storm' => 'https://www.dwd.de/DWD/warnungen/warnapp_gemeinden/json/warnungen_gemeinde_map_de_sturm.png',
        'thaw' => 'https://www.dwd.de/DWD/warnungen/warnapp_gemeinden/json/warnungen_gemeinde_map_de_tauwetter.png',
        'thunder' => 'https://www.dwd.de/DWD/warnungen/warnapp_gemeinden/json/warnungen_gemeinde_map_de_gewitter.png',
        'uv' => 'https://www.dwd.de/DWD/warnungen/warnapp_gemeinden/json/warnungen_gemeinde_map_de_uv.png',
    ];

    /**
     * Directory relative to `WCF_DIR` that holds the downloaded maps and fire indices.
     *
     * @since 2.1
     */
    public const IMAGE_DIRECTORY = '_data/public/weatherWarning/';

    /**
     * Rebuilds no more often than every 15 minutes, matching the DWD's own update cadence.
     */
    private const LIFETIME = 900;

    /**
     * Maximum total transfer duration per request in seconds. Requests run concurrently,
     * so this is also the upper bound for a complete rebuild.
     */
    private const HTTP_TIMEOUT = 10;

    private ClientInterface $httpClient;

    #[\Override]
    public function getLifetime(): int
    {
        return self::LIFETIME;
    }

    /**
     * Fetches all warnings, maps and fire indices from the DWD.
     *
     * All resources are requested concurrently. If the warnings cannot be loaded, the whole rebuild
     * is aborted and the previously cached (now merely stale) data continues to be served, instead
     * of overwriting good data with an empty result. Only the maps chosen in the enabled Germany boxes
     * are requested. Maps and fire indices are stored in `IMAGE_DIRECTORY`, those that cannot be loaded
     * are left empty, so that the boxes showing them are hidden until the next rebuild.
     */
    #[\Override]
    protected function rebuildCacheData(): WeatherWarningCacheData
    {
        FileUtil::makePath(WCF_DIR . self::IMAGE_DIRECTORY);

        $forestFireHazardIndexWBI = WEATHER_WARNING_ENABLE_FOREST_FIRE_HAZARD_INDEX_WBI
            ? $this->requestImage('forestFireHazardIndexWBI', self::GERMANY_FORESTFIREHAZARDINDEXWBI_URL)
            : Create::promiseFor('');
        $grasslandFireIndex = WEATHER_WARNING_ENABLE_GRASSLAND_FIRE_INDEX
            ? $this->requestImage('grasslandFireIndex', self::GERMANY_GRASSLANDFIREINDEX_URL)
            : Create::promiseFor('');
        $germanyMaps = [];
        foreach ($this->getRequiredGermanyMaps() as $key) {
            $germanyMaps[$key] = $this->requestImage($key, self::GERMANY_MAP_URLS[$key]);
        }

        [$forestFireHazardIndexWBI, $grasslandFireIndex, $germanyMaps, [$warnings, $time]] = Utils::all([
            $forestFireHazardIndexWBI,
            $grasslandFireIndex,
            Utils::all($germanyMaps),
            $this->requestWeatherWarnings(),
        ])->wait();

        return new WeatherWarningCacheData($warnings, $time, $forestFireHazardIndexWBI, $grasslandFireIndex, $germanyMaps);
    }

    /**
     * Returns the keys of the maps that are chosen in the enabled Germany boxes.
     *
     * @return list<string>
     */
    private function getRequiredGermanyMaps(): array
    {
        $objectTypeID = ObjectTypeCache::getInstance()->getObjectTypeIDByName(
            'com.woltlab.wcf.boxController',
            'dev.daries.weatherWarning.germany'
        );
        if ($objectTypeID === null) {
            return [];
        }

        $boxList = new BoxList();
        $boxList->getConditionBuilder()->add('box.objectTypeID = ?', [$objectTypeID]);
        $boxList->getConditionBuilder()->add('box.isDisabled = ?', [0]);
        $boxList->readObjects();

        $maps = [];
        foreach ($boxList as $box) {
            $map = $box->additionalData['map'] ?? '';
            if ($map === '') {
                $map = 'map';
            }

            if (isset(self::GERMANY_MAP_URLS[$map])) {
                $maps[$map] = $map;
            }
        }

        return \array_values($maps);
    }

    /**
     * Creates and configures an HTTP client with a timeout setting of 10 seconds per request.
     */
    private function getHttpClient(): ClientInterface
    {
        if (!isset($this->httpClient)) {
            $this->httpClient = HttpFactory::makeClientWithTimeout(self::HTTP_TIMEOUT);
        }

        return $this->httpClient;
    }

    /**
     * Requests an image from the given URL and stores it as `{$name}.png` in `IMAGE_DIRECTORY`,
     * resolving to the filename with a version derived from its content.
     *
     * If the image cannot be loaded or stored, the failure is logged and the promise resolves to an empty string,
     * so that a single missing image does not prevent the warnings from being updated.
     */
    private function requestImage(string $name, string $url): PromiseInterface
    {
        $request = new Request('GET', $url, ['accept' => 'image/*']);

        return $this->getHttpClient()->sendAsync($request)->then(
            static function (ResponseInterface $response) use ($name, $url): string {
                $dataString = (string)$response->getBody();
                if ($dataString === '') {
                    throw new \RuntimeException(\sprintf("Received an empty weather warning image from '%s'.", $url));
                }

                $filename = \sprintf('%s.png', $name);
                $file = new AtomicWriter(
                    \sprintf(
                        '%s%s%s',
                        WCF_DIR,
                        self::IMAGE_DIRECTORY,
                        $filename
                    )
                );
                $file->write($dataString);
                $file->flush();

                return \sprintf('%s?v=%s', $filename, \hash('xxh3', $dataString));
            }
        )->otherwise(
            static function (mixed $reason) use ($url): string {
                logThrowable(new \RuntimeException(
                    \sprintf("Failed to load or store the weather warning image from '%s'.", $url),
                    previous: $reason instanceof \Throwable ? $reason : null
                ));

                return '';
            }
        );
    }

    /**
     * Requests the regional weather warnings, resolving to the parsed warnings and their time.
     *
     * The returned promise is rejected with a `\RuntimeException` if the warnings could not be loaded or parsed.
     */
    private function requestWeatherWarnings(): PromiseInterface
    {
        $request = new Request('GET', self::GERMANY_REGION_URL, [
            'accept' => 'application/json',
        ]);

        return $this->getHttpClient()->sendAsync($request)->then(
            fn(ResponseInterface $response): array => $this->parseWeatherWarnings((string)$response->getBody()),
            static function (mixed $reason): never {
                throw new \RuntimeException(
                    'Failed to load weather warnings from the DWD.',
                    previous: $reason instanceof \Throwable ? $reason : null
                );
            }
        );
    }

    /**
     * Parses the regional weather warnings.
     *
     * @return array{0: array<string, WeatherWarning[]>, 1: int}
     * @throws \RuntimeException if the warnings could not be parsed.
     */
    private function parseWeatherWarnings(string $parsed): array
    {
        \preg_match('/warnWetter\.loadWarnings\((\{.*\})\);/', $parsed, $matches);
        $parsed = $matches[1] ?? '{}';

        try {
            $weatherWarning = \json_decode($parsed, true, flags: \JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new \RuntimeException('Failed to parse weather warnings from the DWD.', previous: $e);
        }

        if ($weatherWarning === []) {
            throw new \RuntimeException('Received no weather warning data from the DWD.');
        }

        $warnings = \array_merge_recursive(
            $this->readWeatherWarning($weatherWarning['warnings'] ?? [], 'warning'),
            $this->readWeatherWarning($weatherWarning['vorabInformation'] ?? [], 'preliminary')
        );

        $this->sortWeatherWarnings($warnings);

        return [$warnings, (int)(($weatherWarning['time'] ?? 0) / 1000)];
    }

    /**
     * Reads weather warnings and sorts by region.
     *
     * @param array<string, array<int, array<string, mixed>>> $weatherWarning
     * @return array<string, WeatherWarning[]>
     */
    private function readWeatherWarning(array $weatherWarning, string $sourcePrefix): array
    {
        $list = [];
        if ($weatherWarning === []) {
            return $list;
        }

        $tempID = 0;
        $knownWarnings = [];
        foreach ($weatherWarning as $infos) {
            foreach ($infos as $info) {
                // Combined areas ("Kreis und Stadt …") are delivered under two warn cells with identical warnings.
                $fingerprint = \md5(\serialize($info));
                if (isset($knownWarnings[$fingerprint])) {
                    continue;
                }
                $knownWarnings[$fingerprint] = true;

                $info['warningID'] = \sprintf('temp-%s-%d', $sourcePrefix, $tempID++);

                $weatherWarningObject = WeatherWarning::createWarning($info);
                $list[$weatherWarningObject->getRegionName()] ??= [];
                $list[$weatherWarningObject->getRegionName()][] = $weatherWarningObject;
            }
        }

        return $list;
    }

    /**
     * Sorts an array of WeatherWarning objects by region name and within each region by start time.
     *
     * @param array<string, WeatherWarning[]> $weatherWarnings
     */
    private function sortWeatherWarnings(array &$weatherWarnings): void
    {
        \ksort($weatherWarnings);

        foreach ($weatherWarnings as &$warnings) {
            \usort($warnings, static fn($a, $b) => $a->getStart() <=> $b->getStart());
        }
    }
}

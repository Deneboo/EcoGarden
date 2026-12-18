<?php

namespace App\Services;

use App\DTO\Location;
use App\DTO\Weather;
use App\Exception\LocationNotFoundException;
use App\Exception\WeatherProviderException;
use App\Interface\LocationProviderInterface;
use App\Interface\WeatherProviderInterface;
use App\Utils\LocationTypeDetector;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

class WeatherService
{
    public function __construct(
        private readonly LocationProviderInterface $locationProvider,
        private readonly WeatherProviderInterface $weatherProvider,
        private readonly TagAwareCacheInterface $cache,
        private readonly LocationTypeDetector $locationTypeDetector
    ) {}

    /**
     * Get the weather for a given location and with optional cache refresh.
     *
     * @param string $location is the postcode or city to get the weather for.
     * @param bool $forceRefresh Whether to force a refresh of the cached data.
     *
     * @return Weather The weather data for the given location.
     *
     * @throws LocationNotFoundException If the location for the given location cannot be found.
     * @throws WeatherProviderException If there is an error retrieving the weather data.
     */
    public function getWeather(string $location, bool $forceRefresh = false): Weather
    {
        $tag = "weather_{$location}";
        
        if ($forceRefresh) {
            $this->cache->invalidateTags([$tag]);
        }

        return $this->cache->get(
            $tag,
            function (ItemInterface $item) use ($location, $tag): Weather {
                $item->tag([$tag]);
                $item->expiresAfter(900); // 15 minutes

                return $this->fetchWeather($location);
            }
        );
    }

    /**
     * Fetch the weather data for a given location.
     *
     * @param string $location The location to fetch weather data for.
     *
     * @return Weather The weather data for the given postcode or city.
     *
     * @throws LocationNotFoundException If the location for the given postcode cannot be found.
     * @throws WeatherProviderException If there is an error retrieving the weather data.
     */
    private function fetchWeather(string $location): Weather
    {
        try {
            $geoLocation = $this->locationProvider->getLocation($location);
            $isPostCode = $this->locationTypeDetector->isPostCode($location);

            if ($geoLocation === null) {
                $isPostCode ?
                throw new LocationNotFoundException(
                    'Localisation introuvable pour ce code postal.'
                ) :
                throw new LocationNotFoundException(
                    'Localisation introuvable pour cette ville.'
                );
            }

            $gpsLocation = new Location(
                latitude: $geoLocation->getLatitude(),
                longitude: $geoLocation->getLongitude()
            );
            return $this->weatherProvider->getWeather($gpsLocation, $location);

        } catch (LocationNotFoundException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new WeatherProviderException(
                'Impossible de récupérer les données météo.',
                previous: $e
            );
        }
    }
}

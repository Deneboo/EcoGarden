<?php

namespace App\Services;

use App\DTO\Location;
use App\DTO\Weather;
use App\Exception\LocationNotFoundException;
use App\Exception\WeatherProviderException;
use App\Interface\LocationProviderInterface;
use App\Interface\WeatherProviderInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

class WeatherService
{
    public function __construct(
        private readonly LocationProviderInterface $locationProvider,
        private readonly WeatherProviderInterface $weatherProvider,
        private readonly TagAwareCacheInterface $cache,
    ) {}

    /**
     * Get the weather for a given postcode and with optional cache refresh.
     *
     * @param string $postCode The postcode to get the weather for.
     * @param bool $forceRefresh Whether to force a refresh of the cached data.
     *
     * @return Weather The weather data for the given postcode.
     *
     * @throws LocationNotFoundException If the location for the given postcode cannot be found.
     * @throws WeatherProviderException If there is an error retrieving the weather data.
     */
    public function getWeather(string $postCode, bool $forceRefresh = false): Weather
    {
        if ($forceRefresh) {
            $this->cache->invalidateTags(['weather']);
        }

        return $this->cache->get(
            "weather_{$postCode}",
            function (ItemInterface $item) use ($postCode): Weather {
                $item->tag(['weather']);
                $item->expiresAfter(900); // 15 minutes

                return $this->fetchWeather($postCode);
            }
        );
    }

    /**
     * Fetch the weather data for a given postcode.
     *
     * @param string $postCode The postcode to fetch weather data for.
     *
     * @return Weather The weather data for the given postcode.
     *
     * @throws LocationNotFoundException If the location for the given postcode cannot be found.
     * @throws WeatherProviderException If there is an error retrieving the weather data.
     */
    private function fetchWeather(string $postCode): Weather
    {
        try {
            $geoLocation = $this->locationProvider->getLocation($postCode);
            if ($geoLocation === null) {
                throw new LocationNotFoundException(
                    'Localisation introuvable pour ce code postal.'
                );
            }

            $location = new Location(
                latitude: $geoLocation->getLatitude(),
                longitude: $geoLocation->getLongitude()
            );

            return $this->weatherProvider->getWeather($location);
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
